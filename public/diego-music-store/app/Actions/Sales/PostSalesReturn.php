<?php

namespace App\Actions\Sales;

use App\Actions\Inventory\RecordFifoLayer;
use App\Actions\Loyalty\ClawbackReturnLoyaltyPoints;
use App\Models\InventoryFifoLayer;
use App\Models\SalesReturn;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PostSalesReturn
{
    /**
     * Execute the posting of a draft Sales Return.
     *
     * @param SalesReturn $salesReturn
     * @return SalesReturn
     */
    public function execute(SalesReturn $salesReturn): SalesReturn
    {
        return DB::transaction(function () use ($salesReturn) {
            if ($salesReturn->status === 'posted') {
                throw new \Exception('Retur Penjualan sudah diposting sebelumnya.');
            }

            $sale = $salesReturn->sale;
            $totalReturnedCOGS = 0;

            // 1. Process physical stock increment, FIFO layer restoration, & stock movement in
            $recordFifo = app(RecordFifoLayer::class);
            foreach ($salesReturn->items as $item) {
                $variant = $item->variant ?: ($item->saleItem?->variant);
                if ($variant && ($variant->product?->isPhysical() ?? true)) {
                    $branchStock = ProductBranchStock::firstOrCreate([
                        'product_variant_id' => $variant->id,
                        'branch_id'          => $salesReturn->branch_id,
                    ], [
                        'stock' => 0,
                        'hpp'   => $variant->hppForBranch($salesReturn->branch_id) ?: $variant->cost_price ?: 0,
                    ]);

                    $stockBefore = (int) $branchStock->stock;
                    $branchStock->increment('stock', $item->quantity);

                    $fallbackHpp = (int) ($item->saleItem?->unit_hpp ?: ($branchStock->hpp ?: ($variant->hppForBranch($salesReturn->branch_id) ?: ($variant->cost_price ?: 0))));
                    $returnedQty = (int) $item->quantity;

                    // Kembalikan ke layer FIFO asal penjualan jika tercatat alokasi pada nota POS asal
                    $returnedCost = 0;
                    $unrestoredQty = $returnedQty;
                    if ($sale) {
                        $saleOutMovementIds = StockMovement::query()
                            ->where('reference_type', 'POS')
                            ->where('reference_id', $sale->id)
                            ->where('branch_id', $salesReturn->branch_id)
                            ->where('product_variant_id', $variant->id)
                            ->pluck('id')
                            ->all();

                        if ($saleOutMovementIds !== []) {
                            $allocs = StockMovementFifoAllocation::query()
                                ->whereIn('stock_movement_id', $saleOutMovementIds)
                                ->orderByDesc('id')
                                ->get();

                            foreach ($allocs as $alloc) {
                                if ($unrestoredQty <= 0) {
                                    break;
                                }
                                $layer = InventoryFifoLayer::whereKey($alloc->fifo_layer_id)->lockForUpdate()->first();
                                if (! $layer) {
                                    continue;
                                }
                                $maxReturnableToLayer = max(0, (int) $layer->qty_initial - (int) $layer->qty_remaining);
                                $restoreHere = min($unrestoredQty, (int) $alloc->quantity, $maxReturnableToLayer);
                                if ($restoreHere <= 0) {
                                    continue;
                                }
                                $layer->update(['qty_remaining' => (int) $layer->qty_remaining + $restoreHere]);
                                $returnedCost += $restoreHere * (int) $layer->unit_cost;
                                $unrestoredQty -= $restoreHere;
                            }
                        }
                    }

                    if ($unrestoredQty > 0) {
                        $returnedCost += $unrestoredQty * $fallbackHpp;
                    }

                    $unitReturnedHpp = $returnedQty > 0 ? (int) round($returnedCost / $returnedQty) : $fallbackHpp;
                    $totalReturnedCOGS += $returnedCost;

                    $movement = StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'branch_id'          => $salesReturn->branch_id,
                        'type'               => 'in',
                        'quantity'           => $returnedQty,
                        'unit_cost'          => $unitReturnedHpp,
                        'hpp'                => $unitReturnedHpp,
                        'reference_type'     => 'SalesReturn',
                        'reference_id'       => $salesReturn->id,
                    ]);

                    // Buat layer baru hanya untuk sisa qty yang tidak bisa dikembalikan ke layer asal
                    if ($unrestoredQty > 0) {
                        $recordFifo->execute(
                            branchId: (int) $salesReturn->branch_id,
                            variantId: (int) $variant->id,
                            qty: $unrestoredQty,
                            unitCost: $fallbackHpp,
                            sourceType: 'SalesReturn',
                            sourceId: (int) $salesReturn->id,
                            stockMovementId: (int) $movement->id,
                            receivedAt: now(),
                            stockBeforeAdd: $stockBefore,
                            fallbackExistingHpp: (int) $branchStock->hpp,
                            updatePricingTiers: false,
                            notes: "Retur Penjualan {$salesReturn->return_number}",
                        );
                    }
                }
            }

            // 2. Post Journal Entries
            if ($salesReturn->total_refund > 0 || $totalReturnedCOGS > 0) {
                $journalNo = JournalEntry::generateEntryNo($salesReturn->branch_id);

                $journalEntry = JournalEntry::create([
                    'branch_id'      => $salesReturn->branch_id,
                    'entry_no'       => $journalNo,
                    'date'           => now()->toDateString(),
                    'description'    => "Posting Retur Penjualan: No. Retur {$salesReturn->return_number} (Ref Invoice: {$sale?->invoice_number})",
                    'reference_type' => 'SalesReturn',
                    'reference_id'   => $salesReturn->id,
                    'status'         => 'posted',
                    'created_by'     => Auth::id() ?? $salesReturn->created_by,
                    'posted_at'      => now(),
                    'posted_by'      => Auth::id() ?? $salesReturn->created_by,
                ]);

                $returnBranchId = $salesReturn->branch_id ? (int) $salesReturn->branch_id : null;
                $resolveAccount = function($code, $defaultName, $classification) use ($returnBranchId) {
                    return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $returnBranchId);
                };

                if ($salesReturn->total_refund > 0) {
                    $returAccId = $resolveAccount('411201001', 'RETUR PENJUALAN', 'Revenue');
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id'       => $returAccId,
                        'debit'            => $salesReturn->total_refund,
                        'credit'           => 0,
                        'notes'            => "Pembalikan Pendapatan Retur Penjualan",
                    ]);

                // Check outstanding receivable on original sale
                $currentPiutang = $sale ? max(0, (float) $sale->getPiutangAmount()) : 0;
                $piutangReduction = min((float) $salesReturn->total_refund, $currentPiutang);
                $cashRefund = (float) $salesReturn->total_refund - $piutangReduction;

                // Credit Piutang if there is unpaid receivable on this sale
                if ($piutangReduction > 0) {
                    $piutangAccId = $resolveAccount('111301001', 'PIUTANG DAGANG', 'Asset');
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id'       => $piutangAccId,
                        'debit'            => 0,
                        'credit'           => $piutangReduction,
                        'notes'            => "Pengurangan Piutang Penjualan (Retur #{$salesReturn->return_number})",
                    ]);

                    if ($sale->customer_id && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'outstanding_debt')) {
                        try {
                            $customer = \App\Models\Customer::find($sale->customer_id);
                            if ($customer) {
                                $customer->decrement('outstanding_debt', min($customer->outstanding_debt, $piutangReduction));
                            }
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('Could not decrement customer outstanding_debt on return: ' . $e->getMessage());
                        }
                    }

                    // If remaining piutang is now 0, update sale status to completed
                    if (($currentPiutang - $piutangReduction) <= 0 && $sale->status !== 'completed') {
                        $sale->update(['status' => 'completed']);
                    }
                }

                // Credit Kas/Bank for any remaining refund amount
                if ($cashRefund > 0) {
                    $payMethod = strtolower($sale?->payment_method ?: 'tunai');
                    if (str_contains($payMethod, 'debit') || str_contains($payMethod, 'bank') || str_contains($payMethod, 'transfer')) {
                        $creditAccId = $resolveAccount('111201001', 'BANK BCA', 'Asset');
                        $methodName = 'Bank BCA';
                    } else {
                        $creditAccId = $resolveAccount('111101001', 'KAS', 'Asset');
                        $methodName = 'Kas Utama';
                    }

                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id'       => $creditAccId,
                        'debit'            => 0,
                        'credit'           => $cashRefund,
                        'notes'            => "Pengembalian Dana POS via {$methodName}",
                    ]);
                }
            }

            if ($totalReturnedCOGS > 0) {
                $cogsAccId = $resolveAccount('511501001', 'HARGA POKOK PENJUALAN', 'Expense');
                $inventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($returnBranchId);

                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $inventoryAccId,
                    'debit'            => $totalReturnedCOGS,
                    'credit'           => 0,
                    'notes'            => "Pengembalian Persediaan Retur POS",
                ]);

                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $cogsAccId,
                    'debit'            => 0,
                    'credit'           => $totalReturnedCOGS,
                    'notes'            => "Pembalikan HPP Retur POS",
                ]);
            }
        }

            $salesReturn->update([
                'status' => 'posted',
            ]);

            app(ClawbackReturnLoyaltyPoints::class)->execute($salesReturn->fresh(['sale']));

            return $salesReturn;
        });
    }
}
