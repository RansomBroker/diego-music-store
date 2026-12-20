<?php

namespace App\Actions\Procurement;

use App\Helpers\PermissionHelper;
use App\Models\PurchaseTransaction;
use App\Models\PurchaseTransactionDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdatePurchaseTransaction
{
    /**
     * Execute the action to update a Purchase Transaction (draft or posted).
     *
     * @param  PurchaseTransaction  $pt
     * @param  array<string, mixed>  $data
     * @return PurchaseTransaction
     */
    public function execute(PurchaseTransaction $pt, array $data): PurchaseTransaction
    {
        return DB::transaction(function () use ($pt, $data) {
            $enableTax = (bool)($data['enable_tax'] ?? false);
            $enableItemDisc = true;
            $itemDiscTypeGlobal = $data['item_discount_type'] ?? 'fixed';
            $globalTaxRate = $enableTax ? intval($data['tax_rate'] ?? 0) : 0;

            if ($pt->status === 'cancelled') {
                throw new InvalidArgumentException('Transaksi Pembelian yang sudah dibatalkan tidak dapat diubah.');
            }

            $wasPosted = $pt->status === 'posted';
            $oldPoId = $pt->po_id;

            if ($wasPosted) {
                if (Auth::check()) {
                    PermissionHelper::enforceActionPermission(Auth::user(), 'bo.purchase_transactions.edit_posted');
                }

                app(RevertPurchaseTransactionPosting::class)->execute($pt);
            } elseif (Auth::check()) {
                PermissionHelper::enforceActionPermission(Auth::user(), 'bo.purchase_transactions.edit');
            }

            $paymentAccountId = ($data['purchase_type'] ?? null) !== PurchaseTransaction::TYPE_TUNAI
                ? null
                : (array_key_exists('payment_account_id', $data)
                    ? (! empty($data['payment_account_id']) ? (int) $data['payment_account_id'] : null)
                    : $pt->payment_account_id);
            if ($paymentAccountId !== null) {
                $validPaymentAccount = \App\Helpers\AccountHelper::cashAndBankQuery((int) $data['branch_id'])
                    ->where('id', $paymentAccountId)
                    ->exists();
                if (! $validPaymentAccount) {
                    throw new InvalidArgumentException('Akun Kas/Bank pembayaran tidak valid untuk cabang yang dipilih.');
                }
            }

            // 1. Update header details
            $pt->update([
                'transaction_no' => $data['transaction_no'] ?? $pt->transaction_no,
                'transaction_date' => $data['transaction_date'],
                'po_id' => $data['po_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'],
                'warehouse_id' => $data['warehouse_id'] ?? $data['branch_id'],
                'purchase_type' => $data['purchase_type'],
                'payment_account_id' => $paymentAccountId,
                'invoice_number' => $data['invoice_number'] ?? null,
                'delivery_note_number' => $data['delivery_note_number'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? null,
                'due_date' => ($data['purchase_type'] ?? null) === PurchaseTransaction::TYPE_KREDIT ? ($data['due_date'] ?? null) : null,
                'tax_invoice_no' => $data['tax_invoice_no'] ?? null,
                'enable_tax' => $enableTax,
                'enable_item_discount' => $enableItemDisc,
                'item_discount_type' => $itemDiscTypeGlobal,
                'shipping_borne_by' => $data['shipping_borne_by'] ?? $pt->shipping_borne_by,
                'shipping_carrier_name' => $data['shipping_carrier_name'] ?? $pt->shipping_carrier_name,
                'shipping_payment_account_id' => $data['shipping_payment_account_id'] ?? $pt->shipping_payment_account_id,
                'shipping_cost' => isset($data['shipping_cost']) ? intval($data['shipping_cost']) : $pt->shipping_cost,
                'down_payment_amount' => isset($data['down_payment_amount']) ? intval($data['down_payment_amount']) : $pt->down_payment_amount,
            ]);

            // 2. Sync details
            $pt->details()->delete();

            $items = $data['items'] ?? [];
            $subtotal = 0;
            $taxAmount = 0;

            foreach ($items as $item) {
                $qtyReceived = intval($item['qty_received'] ?? 0);
                $price = intval($item['price'] ?? 0);
                $itemDiscType = $enableItemDisc ? $itemDiscTypeGlobal : 'fixed';
                $itemDiscVal = $enableItemDisc ? intval($item['discount_value'] ?? 0) : 0;
                $disc = $itemDiscType === 'percent' ? (int) round(($qtyReceived * $price) * ($itemDiscVal / 100)) : $itemDiscVal;
                $taxRate = $globalTaxRate;

                $itemSubtotalBeforeTax = ($qtyReceived * $price) - $disc;
                $itemTaxAmount = (int) round($itemSubtotalBeforeTax * ($taxRate / 100));
                $itemSubtotal = $itemSubtotalBeforeTax + $itemTaxAmount;

                $variant = \App\Models\ProductVariant::find($item['product_variant_id']);
                $unitId = $item['unit_id'] ?? ($variant?->product?->unit_id);
                $sellingPrice = isset($item['selling_price']) ? (int) round(\App\Helpers\FormatHelper::parseRupiah($item['selling_price'])) : null;

                PurchaseTransactionDetail::create([
                    'purchase_transaction_id' => $pt->id,
                    'product_variant_id' => $item['product_variant_id'],
                    'qty_po' => isset($item['qty_po']) ? intval($item['qty_po']) : null,
                    'qty_received' => $qtyReceived,
                    'unit_id' => $unitId,
                    'price' => $price,
                    'selling_price' => ($sellingPrice !== null && $sellingPrice > 0) ? $sellingPrice : null,
                    'discount' => $disc,
                    'discount_type' => $itemDiscType,
                    'discount_value' => $itemDiscVal,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $itemTaxAmount,
                    'subtotal' => $itemSubtotal,
                    'update_cost_price' => (bool)($item['update_cost_price'] ?? false),
                    'qty_bonus' => isset($item['qty_bonus']) ? intval($item['qty_bonus']) : 0,
                ]);

                $updateMaster = (bool) ($item['update_cost_price'] ?? false);
                if ($updateMaster && $variant && $sellingPrice !== null && $sellingPrice > 0 && $pt->branch_id) {
                    $this->syncBranchSellingPrice($variant, (int) $pt->branch_id, $sellingPrice);
                }

                if ($updateMaster && $variant && $pt->branch_id && ! empty($item['pending_tier_prices']) && is_array($item['pending_tier_prices'])) {
                    app(\App\Actions\Product\UpdateProductVariantTierPrices::class)
                        ->execute($variant->id, $item['pending_tier_prices'], (int) $pt->branch_id);
                }

                $subtotal += $itemSubtotalBeforeTax;
                $taxAmount += $itemTaxAmount;
            }

            // 3. Compute totals
            $discHeaderType = $data['discount_type'] ?? 'fixed';
            $discHeaderVal = intval($data['discount_value'] ?? 0);
            $discount = $discHeaderType === 'percent' ? (int) round($subtotal * ($discHeaderVal / 100)) : $discHeaderVal;
            $shippingCost = intval($data['shipping_cost'] ?? 0);
            $otherCost = $enableTax ? intval($data['other_cost'] ?? 0) : 0;
            $pphAmount = $enableTax ? intval($data['pph_amount'] ?? 0) : 0;
            $shippingBorneBy = $data['shipping_borne_by'] ?? 'self_direct';
            $shippingVendorId = $shippingBorneBy === 'third_party'
                ? (array_key_exists('shipping_vendor_id', $data) ? $data['shipping_vendor_id'] : $pt->shipping_vendor_id)
                : null;
            $shippingCarrierName = $shippingBorneBy === 'third_party' ? ($data['shipping_carrier_name'] ?? $pt->shipping_carrier_name) : null;
            $shippingReceiptNo = $shippingBorneBy !== 'supplier'
                ? (array_key_exists('shipping_receipt_no', $data) ? (trim((string) ($data['shipping_receipt_no'] ?? '')) ?: null) : $pt->shipping_receipt_no)
                : null;
            $shippingPaymentAccountId = $shippingBorneBy === 'third_party' ? ($data['shipping_payment_account_id'] ?? $pt->shipping_payment_account_id) : null;
            if ($shippingBorneBy === 'third_party' && $shippingVendorId && ($vendor = \App\Models\Supplier::find($shippingVendorId))) {
                $shippingCarrierName = $vendor->name;
                $shippingPaymentAccountId = \App\Helpers\AccountHelper::resolveAccountId(
                    $vendor->resolvePayableAccountCode(),
                    $vendor->resolvePayableAccountName(),
                    'liability',
                    $pt->branch_id ? (int) $pt->branch_id : null
                );
            }

            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $shippingCost : 0;
            $grandTotal = $subtotal - $discount + $taxAmount + $shippingCostInGrandTotal + $otherCost - $pphAmount;

            $downPaymentAmount = isset($data['down_payment_amount'])
                ? max(0, intval($data['down_payment_amount']))
                : intval($pt->down_payment_amount ?? 0);
            if ($pt->po_id && ($po = \App\Models\PurchaseOrder::find($pt->po_id))) {
                $downPaymentAmount = min($downPaymentAmount, $po->getRemainingDpAmount($pt->id));
            }
            $downPaymentAmount = min($downPaymentAmount, max(0, $grandTotal));

            $pt->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_type' => $discHeaderType,
                'discount_value' => $discHeaderVal,
                'shipping_cost' => $shippingCost,
                'other_cost' => $otherCost,
                'shipping_borne_by' => $shippingBorneBy,
                'shipping_vendor_id' => $shippingVendorId,
                'shipping_carrier_name' => $shippingCarrierName,
                'shipping_receipt_no' => $shippingReceiptNo,
                'shipping_payment_account_id' => $shippingPaymentAccountId,
                'tax_amount' => $taxAmount,
                'pph_amount' => $pphAmount,
                'grand_total' => $grandTotal,
                'down_payment_amount' => $downPaymentAmount,
            ]);

            // 4. Trigger posting if transaction was posted or status transitioned to posted
            $shouldPost = $wasPosted || (($data['status'] ?? 'draft') === 'posted');
            if ($shouldPost) {
                $pt->refresh();
                $pt->load(['details.unit', 'details.productVariant.product', 'supplier', 'purchaseOrder.items.unit']);
                app(PostPurchaseTransaction::class)->execute($pt);
            }

            if ($wasPosted && $oldPoId) {
                app(RevertPurchaseTransactionPosting::class)->syncPurchaseOrderStatus($oldPoId);
            }

            return $pt->fresh();
        });
    }

    private function syncBranchSellingPrice(\App\Models\ProductVariant $variant, int $branchId, int $sellingPrice): void
    {
        $existing = \App\Models\ProductBranchPrice::where('product_variant_id', $variant->id)
            ->where('branch_id', $branchId)
            ->first();
        $current = $variant->getBranchPricing($branchId);

        \App\Models\ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ],
            [
                'price' => $sellingPrice,
                'cost_price' => $existing ? (int) $existing->cost_price : (int) $current['cost_price'],
                'hpp' => $existing ? (int) $existing->hpp : (int) $current['hpp'],
                'discount_value' => $existing ? (float) $existing->discount_value : (float) $current['discount_value'],
                'discount_type' => $existing?->discount_type ?: ($current['discount_type'] ?: 'fixed'),
                'tax_value' => $existing ? (float) $existing->tax_value : (float) $current['tax_value'],
                'tax_type' => $existing?->tax_type ?: ($current['tax_type'] ?: 'percent'),
            ]
        );

        $usedInOtherBranches = \App\Models\ProductBranchStock::where('product_variant_id', $variant->id)
            ->where('branch_id', '!=', $branchId)
            ->exists();
        if (! $usedInOtherBranches) {
            $variant->update(['price' => $sellingPrice]);
        }
    }
}
