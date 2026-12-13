<?php

namespace App\Actions\Purchases;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\RecordFifoLayer;
use App\Models\InventoryFifoLayer;
use App\Models\PurchaseReturn;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PostPurchaseReturn
{
    /**
     * Execute the posting of a draft Purchase Return.
     *
     * @param PurchaseReturn $purchaseReturn
     * @return PurchaseReturn
     */
    public function execute(PurchaseReturn $purchaseReturn): PurchaseReturn
    {
        return DB::transaction(function () use ($purchaseReturn) {
            if ($purchaseReturn->status === 'posted') {
                throw new \Exception('Retur Pembelian sudah diposting sebelumnya.');
            }

            $pt = $purchaseReturn->purchaseTransaction;

            // 1. Process physical stock deduction, FIFO layer consumption, & stock movement out
            $consumeFifo = app(ConsumeFifoLayers::class);
            $recordFifo = app(RecordFifoLayer::class);
            foreach ($purchaseReturn->items as $item) {
                $variant = $item->productVariant;
                if ($variant && $variant->product->isPhysical()) {
                    $branchStock = ProductBranchStock::firstOrCreate([
                        'product_variant_id' => $variant->id,
                        'branch_id'          => $purchaseReturn->branch_id,
                    ], [
                        'stock' => 0,
                        'hpp'   => $variant->cost_price ?: 0,
                    ]);

                    $stockBefore = (int) $branchStock->stock;
                    $branchStock->decrement('stock', $item->quantity);

                    $fallbackHpp = (int) ($branchStock->hpp ?: $item->unit_price);
                    $outMovement = StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'branch_id'          => $purchaseReturn->branch_id,
                        'type'               => 'out',
                        'quantity'           => $item->quantity,
                        'unit_cost'          => $item->unit_price,
                        'hpp'                => $fallbackHpp,
                        'reference_type'     => 'PurchaseReturn',
                        'reference_id'       => $purchaseReturn->id,
                    ]);

                    $need = (int) $item->quantity;
                    $returnedCost = 0;

                    if ($pt) {
                        $ptLayers = InventoryFifoLayer::query()
                            ->where('branch_id', $purchaseReturn->branch_id)
                            ->where('product_variant_id', $variant->id)
                            ->where('source_type', 'Purchase')
                            ->where('source_id', $pt->id)
                            ->where('qty_remaining', '>', 0)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        foreach ($ptLayers as $ptLayer) {
                            if ($need <= 0) {
                                break;
                            }
                            $take = min($need, (int) $ptLayer->qty_remaining);
                            if ($take <= 0) {
                                continue;
                            }
                            $ptLayer->update(['qty_remaining' => (int) $ptLayer->qty_remaining - $take]);
                            $lineCost = $take * (int) $ptLayer->unit_cost;
                            $returnedCost += $lineCost;
                            $need -= $take;

                            StockMovementFifoAllocation::create([
                                'stock_movement_id' => $outMovement->id,
                                'fifo_layer_id' => $ptLayer->id,
                                'branch_id' => (int) $purchaseReturn->branch_id,
                                'product_variant_id' => (int) $variant->id,
                                'quantity' => $take,
                                'unit_cost' => (int) $ptLayer->unit_cost,
                                'total_cost' => $lineCost,
                            ]);
                        }
                    }

                    if ($need > 0) {
                        $fifoExtra = $consumeFifo->execute(
                            branchId: (int) $purchaseReturn->branch_id,
                            variantId: (int) $variant->id,
                            qty: $need,
                            fallbackUnitCost: $fallbackHpp,
                            stockBeforeDeduction: $stockBefore - ((int) $item->quantity - $need),
                            stockMovement: $outMovement,
                        );
                        $returnedCost += (int) $fifoExtra['total_cost'];
                    } else {
                        $eff = (int) round($returnedCost / max(1, (int) $item->quantity));
                        $outMovement->update(['hpp' => $eff]);
                    }

                    // If Tukar Guling (replacement) and replacement items received directly:
                    if ($purchaseReturn->return_type === 'replacement' && $purchaseReturn->replacement_status === 'received') {
                        $stockBeforeRep = (int) $branchStock->fresh()->stock;
                        $branchStock->increment('stock', $item->quantity);

                        $repCost = (int) round($returnedCost / max(1, (int) $item->quantity)) ?: $fallbackHpp;
                        $repMovement = StockMovement::create([
                            'product_variant_id' => $variant->id,
                            'branch_id'          => $purchaseReturn->branch_id,
                            'type'               => 'in',
                            'quantity'           => $item->quantity,
                            'unit_cost'          => $repCost,
                            'hpp'                => $repCost,
                            'reference_type'     => 'PurchaseReturnReplacement',
                            'reference_id'       => $purchaseReturn->id,
                        ]);

                        $recordFifo->execute(
                            branchId: (int) $purchaseReturn->branch_id,
                            variantId: (int) $variant->id,
                            qty: (int) $item->quantity,
                            unitCost: $repCost,
                            sourceType: 'PurchaseReturnReplacement',
                            sourceId: (int) $purchaseReturn->id,
                            stockMovementId: (int) $repMovement->id,
                            receivedAt: now(),
                            stockBeforeAdd: $stockBeforeRep,
                            fallbackExistingHpp: (int) $branchStock->hpp,
                            updatePricingTiers: false,
                            notes: "Tukar guling retur {$purchaseReturn->return_no}",
                        );
                    }
                }
            }

            // 2. Post Journal Entries (only for types with financial impact: invoice_deduction, refund, supplier_credit)
            if ($purchaseReturn->total_amount > 0 && $purchaseReturn->return_type !== 'replacement') {
                $journalNo = JournalEntry::resolveBranchPrefix($purchaseReturn->branch_id ? (int) $purchaseReturn->branch_id : null) . '-PR-' . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                $journalEntry = JournalEntry::create([
                    'branch_id'      => $purchaseReturn->branch_id,
                    'entry_no'       => $journalNo,
                    'date'           => now()->toDateString(),
                    'description'    => "Posting Retur Pembelian Supplier: No. Retur {$purchaseReturn->return_no} (Ref Transaksi: {$pt?->transaction_no})",
                    'reference_type' => 'PurchaseReturn',
                    'reference_id'   => $purchaseReturn->id,
                    'status'         => 'posted',
                    'created_by'     => Auth::id() ?? $purchaseReturn->created_by,
                    'posted_at'      => now(),
                    'posted_by'      => Auth::id() ?? $purchaseReturn->created_by,
                ]);

                $returnBranchId = $purchaseReturn->branch_id ? (int) $purchaseReturn->branch_id : null;
                $resolveAccount = function($code, $defaultName, $classification) use ($returnBranchId) {
                    return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $returnBranchId);
                };

                if ($purchaseReturn->return_type === 'invoice_deduction') {
                    $debitAccId = $resolveAccount('211101001', 'HUTANG DAGANG', 'liability');
                    $notes = "Penyesuaian Faktur: Pengurangan Hutang Supplier (Retur {$purchaseReturn->return_no})";
                } elseif ($purchaseReturn->return_type === 'consignment') {
                    $debitAccId = $resolveAccount('211101002', 'HUTANG KONSINYASI', 'liability');
                    $notes = "Retur Konsinyasi: Pengurangan Hutang Konsinyasi Supplier (Retur {$purchaseReturn->return_no})";
                } elseif ($purchaseReturn->return_type === 'refund') {
                    $debitAccId = \App\Helpers\AccountHelper::resolveAccountForBranch($purchaseReturn->refund_account_id, $returnBranchId)
                        ?: $resolveAccount('111101001', 'KAS', 'asset');
                    $refundAccName = Account::find($debitAccId)?->name ?? 'Kas/Bank';
                    $notes = "Penerimaan Refund Retur Pembelian ke {$refundAccName} (Retur {$purchaseReturn->return_no})";
                } elseif ($purchaseReturn->return_type === 'supplier_credit') {
                    $debitAccId = \App\Helpers\AccountHelper::resolveAccountId(
                        \App\Helpers\AccountHelper::PURCHASE_ADVANCE_CODE,
                        'UANG MUKA PEMBELIAN',
                        'asset',
                        $returnBranchId
                    );
                    $notes = "Pencatatan Saldo Deposit / Kredit Supplier dari Retur Pembelian (Retur {$purchaseReturn->return_no})";
                } else {
                    $debitAccId = $resolveAccount('111101001', 'KAS', 'asset');
                    $notes = "Retur Pembelian Supplier (Retur {$purchaseReturn->return_no})";
                }

                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $debitAccId,
                    'debit'            => $purchaseReturn->total_amount,
                    'credit'           => 0,
                    'notes'            => $notes,
                ]);

                $inventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($returnBranchId);
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $inventoryAccId,
                    'debit'            => 0,
                    'credit'           => $purchaseReturn->total_amount,
                    'notes'            => "Pengurangan Persediaan Barang Retur Supplier",
                ]);

                if ($purchaseReturn->return_type === 'consignment' && $purchaseReturn->supplier) {
                    $currentDebt = max(0, (float) $purchaseReturn->supplier->outstanding_debt);
                    $decrementAmount = min($currentDebt, (float) $purchaseReturn->total_amount);
                    if ($decrementAmount > 0) {
                        $purchaseReturn->supplier->decrement('outstanding_debt', $decrementAmount);
                    }
                }
            }

            $purchaseReturn->update([
                'status' => 'posted',
            ]);

            return $purchaseReturn;
        });
    }
}
