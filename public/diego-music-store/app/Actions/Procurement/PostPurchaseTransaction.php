<?php

namespace App\Actions\Procurement;

use App\Models\PurchaseTransaction;
use App\Models\PurchaseTransactionDetail;
use App\Models\ProductBranchStock;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PostPurchaseTransaction
{
    /**
     * Execute the action to post a Purchase Transaction.
     *
     * @param  PurchaseTransaction  $pt
     * @return PurchaseTransaction
     */
    public function execute(PurchaseTransaction $pt): PurchaseTransaction
    {
        return DB::transaction(function () use ($pt) {
            if ($pt->status !== 'draft') {
                throw new InvalidArgumentException('Hanya transaksi draf yang dapat diposting.');
            }

            // 1. Generate Journal Number from JournalEntry using the transaction's branch prefix
            $journalNo = \App\Models\JournalEntry::generateEntryNo($pt->branch_id ? (int) $pt->branch_id : null);

            // Update Transaction Header status
            $pt->update([
                'status' => 'posted',
                'posted_at' => now(),
                'journal_no' => $journalNo,
            ]);

            // 2. Process stock changes and weighted average HPP
            $destinationBranchId = $pt->warehouse_id ?? $pt->branch_id;
            $details = $pt->details;

            // Total goods subtotal (DPP) to distribute header costs proportionally by value
            $totalGoodsSubtotal = $details->sum(fn($d) => ($d->qty_received * $d->price) - $d->discount);
            
            $shippingCostToAttribute = (($pt->shipping_borne_by ?? 'self_direct') !== 'supplier') ? $pt->shipping_cost : 0;
            $headerCostToAttribute = $shippingCostToAttribute + $pt->other_cost - $pt->discount;

            foreach ($details as $detail) {
                $totalQty = $detail->qty_received + ($detail->qty_bonus ?? 0);
                if ($totalQty <= 0) {
                    continue;
                }

                // Fetch conversion factor for chosen unit
                $unit = $detail->unit;
                $conversionFactor = ($unit && $unit->base_unit_id) ? $unit->conversion_factor : 1;
                $baseQtyReceived = $totalQty * $conversionFactor;

                // Find or create branch stock record
                $stock = ProductBranchStock::firstOrCreate(
                    [
                        'branch_id' => $destinationBranchId,
                        'product_variant_id' => $detail->product_variant_id,
                    ],
                    [
                        'stock' => 0,
                        'hpp' => 0,
                    ]
                );

                $oldStock = $stock->stock;
                $oldHpp = $stock->hpp;

                // Attribute header costs proportionally based on value
                $detailValue = ($detail->qty_received * $detail->price) - $detail->discount;
                $attributedHeaderCost = ($totalGoodsSubtotal > 0)
                    ? (int) round(($detailValue / $totalGoodsSubtotal) * $headerCostToAttribute)
                    : 0;

                // Net cost for this line item (inclusive of tax & discount + attributed header cost)
                $itemNetCost = $detail->subtotal + $attributedHeaderCost;
                
                // Unit cost for this transaction line (converted to base unit cost)
                $unitCost = (int) round($itemNetCost / $baseQtyReceived);

                // Compute new weighted average HPP
                $newStockQty = $oldStock + $baseQtyReceived;
                
                if ($newStockQty > 0) {
                    $newHpp = (int) round((($oldStock * $oldHpp) + ($baseQtyReceived * $unitCost)) / $newStockQty);
                } else {
                    $newHpp = $unitCost;
                }

                // Update stock qty and new calculated HPP
                $stock->update([
                    'stock' => $newStockQty,
                    'hpp' => $newHpp,
                ]);

                // Sync HPP & cost_price to destination branch pricing and only mutate global variant when not shared across branches
                $variant = $detail->productVariant;
                $isSharedWithOtherBranch = $destinationBranchId
                    && (ProductBranchStock::where('product_variant_id', $detail->product_variant_id)->where('branch_id', '!=', $destinationBranchId)->exists()
                        || \App\Models\ProductBranchPrice::where('product_variant_id', $detail->product_variant_id)->where('branch_id', '!=', $destinationBranchId)->exists());

                if ($destinationBranchId && $variant) {
                    $existingBranchPrice = \App\Models\ProductBranchPrice::where('product_variant_id', $variant->id)
                        ->where('branch_id', $destinationBranchId)
                        ->first();

                    \App\Models\ProductBranchPrice::updateOrCreate(
                        [
                            'product_variant_id' => $variant->id,
                            'branch_id' => $destinationBranchId,
                        ],
                        [
                            'price' => $existingBranchPrice ? (int) $existingBranchPrice->price : (int) $variant->price,
                            'cost_price' => $detail->update_cost_price
                                ? (int) $detail->price
                                : ($existingBranchPrice ? (int) $existingBranchPrice->cost_price : (int) $variant->cost_price),
                            'hpp' => $newHpp,
                            'discount_value' => $existingBranchPrice ? (float) $existingBranchPrice->discount_value : (float) $variant->discount_value,
                            'discount_type' => $existingBranchPrice?->discount_type ?: ($variant->discount_type ?: 'fixed'),
                            'tax_value' => $existingBranchPrice ? (float) $existingBranchPrice->tax_value : (float) $variant->tax_value,
                            'tax_type' => $existingBranchPrice?->tax_type ?: ($variant->tax_type ?: 'percent'),
                        ]
                    );
                }

                if ($variant && ! $isSharedWithOtherBranch) {
                    $variantUpdates = [
                        'hpp' => $newHpp,
                    ];
                    if ($detail->update_cost_price) {
                        $variantUpdates['cost_price'] = $detail->price;
                    }
                    $variant->update($variantUpdates);
                }

                $followingTiers = \App\Models\PricingTier::query()
                    ->forBranch($destinationBranchId ? (int) $destinationBranchId : null)
                    ->where(function ($q) {
                        $q->where('pricing_mode', \App\Models\PricingTier::MODE_FOLLOW_HPP)
                            ->orWhere('pricing_mode', \App\Models\PricingTier::MODE_BASE_PRICE_PERCENTAGE)
                            ->orWhere('price_follows_hpp', true);
                    })
                    ->get();
                foreach ($followingTiers as $tier) {
                    $tierPrice = \App\Models\ProductTierPrice::firstOrCreate([
                        'product_variant_id' => $detail->product_variant_id,
                        'pricing_tier_id' => $tier->id,
                    ], [
                        'price' => 0,
                        'is_manual_override' => false,
                    ]);
                    if ($tier->isBasePricePercentageMode()) {
                        if (! $tierPrice->is_manual_override) {
                            $tierPrice->update([
                                'price' => \App\Helpers\PricingTierHelper::calculatePrice($tier, (int) ($variant->price ?? 0), (int) $newHpp),
                                'is_manual_override' => false,
                            ]);
                        }
                    } else {
                        $tierPrice->update([
                            'price' => $newHpp,
                            'is_manual_override' => false,
                        ]);
                    }
                }

                // Create StockMovement IN record
                \App\Models\StockMovement::create([
                    'product_variant_id' => $detail->product_variant_id,
                    'branch_id' => $destinationBranchId,
                    'type' => 'in',
                    'quantity' => $baseQtyReceived,
                    'original_quantity' => $totalQty,
                    'unit_id' => $detail->unit_id,
                    'unit_cost' => $unitCost,
                    'hpp' => $newHpp,
                    'reference_type' => 'Purchase',
                    'reference_id' => $pt->id,
                ]);
            }

            // 3. Handle debt creation (jika Kredit atau Konsinyasi)
            if ($pt->isPayableType()) {
                $netDebt = max(0, $pt->grand_total - ($pt->down_payment_amount ?? 0));
                if ($netDebt > 0) {
                    $pt->supplier->increment('outstanding_debt', $netDebt);
                }
            }

            // 3b. Handle third-party shipping vendor debt (Hutang Ongkir / Hutang Lain-Lain)
            if (($pt->shipping_borne_by ?? 'self_direct') === 'third_party' && $pt->shipping_vendor_id && (int) $pt->shipping_cost > 0) {
                $pt->shippingVendor?->increment('outstanding_debt', (int) $pt->shipping_cost);
            }

            // 4. Update parent Purchase Order status if linked
            if ($pt->po_id && ($po = $pt->purchaseOrder)) {
                // Determine if PO is fully received.
                // Sum all qty_received from POSTED transactions for this PO.
                $receivedDetails = PurchaseTransactionDetail::whereHas('purchaseTransaction', function ($query) use ($po) {
                        $query->where('po_id', $po->id)->where('status', 'posted');
                    })->get();

                $receivedBaseQuantities = [];
                foreach ($receivedDetails as $recDetail) {
                    $cFactor = ($recDetail->unit && $recDetail->unit->base_unit_id) ? $recDetail->unit->conversion_factor : 1;
                    $recBaseQty = $recDetail->qty_received * $cFactor;
                    $receivedBaseQuantities[$recDetail->product_variant_id] = ($receivedBaseQuantities[$recDetail->product_variant_id] ?? 0) + $recBaseQty;
                }

                $isFullyReceived = true;
                foreach ($po->items as $item) {
                    $itemCFactor = ($item->unit && $item->unit->base_unit_id) ? $item->unit->conversion_factor : 1;
                    $poItemBaseQty = $item->quantity * $itemCFactor;
                    
                    $receivedBase = $receivedBaseQuantities[$item->product_variant_id] ?? 0;
                    if ($receivedBase < $poItemBaseQty) {
                        $isFullyReceived = false;
                        break;
                    }
                }

                if ($isFullyReceived) {
                    $po->update(['status' => 'closed']);
                }
            }

            // Create automatic journal entry
            $journalEntry = \App\Models\JournalEntry::create([
                'branch_id' => $pt->branch_id,
                'entry_no' => $journalNo,
                'date' => $pt->transaction_date,
                'description' => "Pembelian otomatis: No. Transaksi {$pt->transaction_no}",
                'reference_type' => 'Purchase',
                'reference_id' => $pt->id,
                'status' => 'posted',
                'created_by' => \Illuminate\Support\Facades\Auth::id() ?? $pt->created_by,
                'posted_at' => now(),
                'posted_by' => \Illuminate\Support\Facades\Auth::id() ?? $pt->created_by,
            ]);

            $pt->update(['journal_entry_id' => $journalEntry->id]);

            // Resolve Account IDs helper strictly for the purchase transaction's branch
            $ptBranchId = $pt->branch_id ? (int) $pt->branch_id : null;
            $resolveAccount = function($code, $defaultName = 'Default Account', $classification = 'asset') use ($ptBranchId) {
                return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $ptBranchId);
            };
            $branchInventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($ptBranchId);

            // 1. Debits: Persediaan (last received item absorbs any rounding remainder so Debit === Credit)
            $receivedDetailsForJournal = $details->filter(fn ($d) => $d->qty_received > 0)->values();
            $receivedCount = $receivedDetailsForJournal->count();
            $remainingHeaderCost = (int) $headerCostToAttribute;

            foreach ($receivedDetailsForJournal as $idx => $detail) {
                $inventoryAccId = $branchInventoryAccId;

                $detailBaseCost = ($detail->qty_received * $detail->price) - $detail->discount;
                $detailValue = $detailBaseCost;

                if ($totalGoodsSubtotal > 0) {
                    if ($idx === $receivedCount - 1) {
                        $attributedHeaderCost = $remainingHeaderCost;
                    } else {
                        $attributedHeaderCost = (int) round(($detailValue / $totalGoodsSubtotal) * $headerCostToAttribute);
                        $remainingHeaderCost -= $attributedHeaderCost;
                    }
                } else {
                    $attributedHeaderCost = 0;
                }

                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $inventoryAccId,
                    'debit' => $detailBaseCost + $attributedHeaderCost,
                    'credit' => 0,
                    'notes' => "Persediaan untuk " . $detail->productVariant->sku,
                ]);
            }

            // 2. Debit: Tax (if tax_amount > 0)
            if ($pt->tax_amount > 0) {
                $taxAccId = \App\Helpers\AccountHelper::findByCode('111901001', $pt->branch_id)?->id
                    ?? \App\Models\Account::where('name', 'like', '%PPN%')
                        ->when($pt->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $pt->branch_id)->orWhereNull('branch_id')))
                        ->first()?->id
                    ?? $resolveAccount('111901001', 'PPN DIBAYAR DIMUKA');

                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $taxAccId,
                    'debit' => $pt->tax_amount,
                    'credit' => 0,
                    'notes' => "PPN Masukan Pembelian",
                ]);
            }

            // 3. Credit: COA Vendor (Hutang Ongkir / Hutang Lain-Lain) atau akun pembayaran ongkir pihak ke-3
            if (($pt->shipping_borne_by ?? 'self_direct') === 'third_party' && $pt->shipping_cost > 0) {
                $shippingVendor = $pt->shippingVendor;
                if ($shippingVendor) {
                    $shippingAccId = \App\Helpers\AccountHelper::resolveAccountId(
                        $shippingVendor->resolvePayableAccountCode(),
                        $shippingVendor->resolvePayableAccountName(),
                        'liability',
                        $pt->branch_id ? (int) $pt->branch_id : null
                    );
                    $shippingLabel = $shippingVendor->name . ' - ' . $shippingVendor->resolvePayableAccountName();
                } else {
                    $shippingAccId = $pt->shipping_payment_account_id ?? \App\Helpers\AccountHelper::resolveAccountId(
                        '211601002',
                        'HUTANG ONGKIR',
                        'liability',
                        $pt->branch_id ? (int) $pt->branch_id : null
                    );
                    $shippingLabel = $pt->shipping_carrier_name ?? 'Ekspedisi';
                }

                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $shippingAccId,
                    'debit' => 0,
                    'credit' => $pt->shipping_cost,
                    'notes' => "Ongkir Pihak Ke-3: {$shippingLabel}",
                ]);
            }

            // 4. Credit: PPh amount (if pph_amount > 0)
            if ($pt->pph_amount > 0) {
                $pphAccId = \App\Helpers\AccountHelper::findByCode('211301001', $pt->branch_id)?->id
                    ?? \App\Models\Account::where('name', 'like', '%PPh%')
                        ->when($pt->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $pt->branch_id)->orWhereNull('branch_id')))
                        ->first()?->id
                    ?? $resolveAccount('211301001', 'HUTANG PPH PASAL 21');

                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $pphAccId,
                    'debit' => 0,
                    'credit' => $pt->pph_amount,
                    'notes' => "Hutang PPh Pembelian",
                ]);
            }

            // 5. Credit: Kas/Bank or Hutang Dagang (Net Grand Total) & Deduct Down Payment (Uang Muka)
            $dpAmount = intval($pt->down_payment_amount ?? 0);
            $remainingCredit = max(0, $pt->grand_total - $dpAmount);

            // If down payment exists, credit Uang Muka Pembelian (112301001) to offset the advance asset
            if ($dpAmount > 0) {
                $advanceAccId = \App\Helpers\AccountHelper::resolveAccountId(
                    \App\Helpers\AccountHelper::PURCHASE_ADVANCE_CODE,
                    'UANG MUKA PEMBELIAN',
                    'asset',
                    $pt->branch_id ? (int) $pt->branch_id : null
                );
                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $advanceAccId,
                    'debit'            => 0,
                    'credit'           => $dpAmount,
                    'notes'            => "Alokasi Uang Muka Pembelian (DP) PO #{$pt->purchaseOrder?->po_number}",
                ]);
            }

            // The remaining amount goes to Hutang Konsinyasi, Hutang Dagang, or Kas/Bank
            if ($remainingCredit > 0 || $dpAmount === 0) {
                if ($pt->isConsignment()) {
                    $payAccId = \App\Helpers\AccountHelper::resolveAccountId('211101002', 'HUTANG KONSINYASI', 'liability', $ptBranchId);
                    $payNotes = $dpAmount > 0 ? 'Sisa Hutang Konsinyasi Supplier (Setelah Potong DP)' : 'Hutang Konsinyasi Supplier';
                } elseif ($pt->purchase_type === PurchaseTransaction::TYPE_KREDIT) {
                    $payableCode = $pt->supplier?->resolvePayableAccountCode() ?? \App\Models\Supplier::PAYABLE_CODE_TRADE;
                    $payableName = $pt->supplier?->resolvePayableAccountName() ?? 'HUTANG DAGANG';
                    $payAccId = \App\Helpers\AccountHelper::resolveAccountId(
                        $payableCode,
                        $payableName,
                        'liability',
                        $pt->branch_id ? (int) $pt->branch_id : null
                    );
                    $payNotes = $dpAmount > 0 ? "Sisa {$payableName} (Setelah Potong DP)" : $payableName;
                } else {
                    $payAccId = $resolveAccount('111101001', 'KAS');
                    $payNotes = 'Kas/Bank Tunai';
                }

                \App\Models\JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id'       => $payAccId,
                    'debit'            => 0,
                    'credit'           => $remainingCredit,
                    'notes'            => $payNotes,
                ]);
            }

            return $pt;
        });
    }
}
