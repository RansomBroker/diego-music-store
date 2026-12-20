<?php

namespace App\Actions\Procurement;

use App\Models\PurchaseTransaction;
use App\Models\PurchaseTransactionDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CreatePurchaseTransaction
{
    /**
     * Execute the action to create a Purchase Transaction.
     *
     * @param  array<string, mixed>  $data
     * @return PurchaseTransaction
     */
    public function execute(array $data): PurchaseTransaction
    {
        return DB::transaction(function () use ($data) {
            $enableTax = (bool)($data['enable_tax'] ?? false);
            $enableItemDisc = true;
            $itemDiscTypeGlobal = $data['item_discount_type'] ?? 'fixed';
            $items = $data['items'] ?? [];
            $globalTaxRate = $enableTax ? intval($data['tax_rate'] ?? 0) : 0;

            $transactionNo = $data['transaction_no'] ?? null;
            if (empty($transactionNo)) {
                $transactionNo = PurchaseTransaction::generateTransactionNo();
            }

            $paymentAccountId = ($data['purchase_type'] ?? null) === PurchaseTransaction::TYPE_TUNAI && ! empty($data['payment_account_id'])
                ? (int) $data['payment_account_id']
                : null;
            if ($paymentAccountId !== null) {
                $validPaymentAccount = \App\Helpers\AccountHelper::cashAndBankQuery((int) $data['branch_id'])
                    ->where('id', $paymentAccountId)
                    ->exists();
                if (! $validPaymentAccount) {
                    throw new \InvalidArgumentException('Akun Kas/Bank pembayaran tidak valid untuk cabang yang dipilih.');
                }
            }

            // 1. Create the base record
            $pt = PurchaseTransaction::create([
                'transaction_no' => $transactionNo,
                'transaction_date' => $data['transaction_date'],
                'po_id' => $data['po_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'],
                'warehouse_id' => $data['warehouse_id'] ?? $data['branch_id'], // fallback to branch if warehouse is empty
                'purchase_type' => $data['purchase_type'],
                'payment_account_id' => $paymentAccountId,
                'invoice_number' => $data['invoice_number'] ?? null,
                'delivery_note_number' => $data['delivery_note_number'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? null,
                'due_date' => ($data['purchase_type'] ?? null) === PurchaseTransaction::TYPE_KREDIT ? ($data['due_date'] ?? null) : null,
                'status' => 'draft', // always create as draft first
                'created_by' => Auth::id(),
                'enable_tax' => $enableTax,
                'enable_item_discount' => $enableItemDisc,
                'item_discount_type' => $itemDiscTypeGlobal,
                'shipping_borne_by' => $data['shipping_borne_by'] ?? 'self_direct',
                'shipping_carrier_name' => $data['shipping_carrier_name'] ?? null,
                'shipping_payment_account_id' => $data['shipping_payment_account_id'] ?? null,
                'shipping_cost' => intval($data['shipping_cost'] ?? 0),
                'down_payment_amount' => intval($data['down_payment_amount'] ?? 0),
            ]);

            $subtotal = 0;
            $taxAmount = 0;

            // 2. Add details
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
            $pphAmount = $enableTax ? intval($data['pph_amount'] ?? 0) : 0; // PPh amount is passed or calculated
            $shippingBorneBy = $data['shipping_borne_by'] ?? 'self_direct';
            $shippingVendorId = $shippingBorneBy === 'third_party' ? ($data['shipping_vendor_id'] ?? null) : null;
            $shippingCarrierName = $shippingBorneBy === 'third_party' ? ($data['shipping_carrier_name'] ?? null) : null;
            $shippingReceiptNo = $shippingBorneBy !== 'supplier' ? (trim((string) ($data['shipping_receipt_no'] ?? '')) ?: null) : null;
            $shippingPaymentAccountId = $shippingBorneBy === 'third_party' ? ($data['shipping_payment_account_id'] ?? null) : null;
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

            $downPaymentAmount = max(0, intval($data['down_payment_amount'] ?? 0));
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

            // 4. Trigger posting if status was set to posted in input
            if (($data['status'] ?? 'draft') === 'posted') {
                app(PostPurchaseTransaction::class)->execute($pt);
            }

            return $pt;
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
