<?php

namespace App\Actions\Procurement;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CreatePurchaseOrder
{
    /**
     * Execute the action to create a Purchase Order.
     *
     * @param  array<string, mixed>  $data
     * @return PurchaseOrder
     */
    public function execute(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $enableTax = (bool)($data['enable_tax'] ?? false);
            $enableItemDisc = true;
            $itemDiscTypeGlobal = $data['item_discount_type'] ?? 'fixed';
            $items = $data['items'] ?? [];
            $taxMode = 'GLOBAL';
            $globalTaxRate = $enableTax ? intval($data['tax_rate'] ?? 0) : 0;
            
            $poNumber = $data['po_number'] ?? null;
            if (empty($poNumber)) {
                $poNumber = PurchaseOrder::generatePoNumber();
            }

            // 1. First, create the PO with empty totals so we get the ID
            $po = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'created_by_id' => Auth::id(), // set current logged in user as creator
                'po_number' => $poNumber,
                'currency' => $data['currency'] ?? 'IDR',
                'payment_term' => $data['payment_term'] ?? null,
                'order_date' => $data['order_date'],
                'eta_date' => $data['eta_date'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'notes' => $data['notes'] ?? null,
                'enable_tax' => $enableTax,
                'enable_item_discount' => $enableItemDisc,
                'item_discount_type' => $itemDiscTypeGlobal,
                'shipping_borne_by' => $data['shipping_borne_by'] ?? 'self_direct',
                'shipping_carrier_name' => $data['shipping_carrier_name'] ?? null,
                'shipping_payment_account_id' => $data['shipping_payment_account_id'] ?? null,
            ]);

            // 2. Loop through items, calculate subtotal and tax, and create items
            $totalAmount = 0; // Subtotal header
            $totalTaxAmount = 0;

            foreach ($items as $item) {
                $qty = intval($item['quantity'] ?? 0);
                $price = intval($item['price'] ?? 0);
                $itemDiscType = $enableItemDisc ? $itemDiscTypeGlobal : 'fixed';
                $itemDiscVal = $enableItemDisc ? intval($item['discount_value'] ?? 0) : 0;
                $discItem = $itemDiscType === 'percent' ? (int) round(($qty * $price) * ($itemDiscVal / 100)) : $itemDiscVal;
                
                // Subtotal before tax
                $subtotalBeforeTax = ($qty * $price) - $discItem;
                
                // Tax rate selection
                $itemTaxRate = $globalTaxRate;
                $itemTaxAmount = (int) round($subtotalBeforeTax * ($itemTaxRate / 100));
                
                $itemSubtotal = $subtotalBeforeTax + $itemTaxAmount;

                $variant = \App\Models\ProductVariant::find($item['product_variant_id']);
                $unitId = $item['unit_id'] ?? ($variant?->product?->unit_id);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'product_variant_id' => $item['product_variant_id'],
                    'unit_id' => $unitId,
                    'quantity' => $qty,
                    'price' => $price,
                    'discount_amount' => $discItem,
                    'discount_type' => $itemDiscType,
                    'discount_value' => $itemDiscVal,
                    'tax_rate' => $itemTaxRate,
                    'tax_amount' => $itemTaxAmount,
                    'subtotal' => $itemSubtotal,
                    'notes' => $item['notes'] ?? null,
                ]);

                $totalAmount += $subtotalBeforeTax;
                $totalTaxAmount += $itemTaxAmount;
            }

            // 3. Calculate grand total and update PO
            $discHeaderType = $data['discount_type'] ?? 'fixed';
            $discHeaderVal = intval($data['discount_value'] ?? 0);
            $discHeader = $discHeaderType === 'percent' ? (int) round($totalAmount * ($discHeaderVal / 100)) : $discHeaderVal;
            $otherCost = intval($data['other_cost'] ?? 0); // Ongkir / biaya lain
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
                    !empty($data['branch_id']) ? (int) $data['branch_id'] : null
                );
            }

            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $otherCost : 0;
            $grandTotal = $totalAmount - $discHeader + $totalTaxAmount + $shippingCostInGrandTotal;

            $dpAmount = max(0, intval($data['dp_amount'] ?? 0));
            if ($dpAmount > $grandTotal) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'dp_amount' => "Nominal DP (Rp " . number_format($dpAmount, 0, ',', '.') . ") tidak boleh melebihi Grand Total PO (Rp " . number_format($grandTotal, 0, ',', '.') . ").",
                ]);
            }

            $po->update([
                'total_amount' => $totalAmount,
                'discount_amount' => $discHeader,
                'discount_type' => $discHeaderType,
                'discount_value' => $discHeaderVal,
                'other_cost' => $otherCost,
                'shipping_borne_by' => $shippingBorneBy,
                'shipping_vendor_id' => $shippingVendorId,
                'shipping_carrier_name' => $shippingCarrierName,
                'shipping_receipt_no' => $shippingReceiptNo,
                'shipping_payment_account_id' => $shippingPaymentAccountId,
                'tax_mode' => $taxMode,
                'tax_rate' => $taxMode === 'GLOBAL' ? $globalTaxRate : 0,
                'tax_amount' => $totalTaxAmount,
                'grand_total' => $grandTotal,
                'dp_amount' => $dpAmount,
                'dp_account_id' => $dpAmount > 0 ? ($data['dp_account_id'] ?? null) : null,
                'dp_paid_at' => $dpAmount > 0 ? ($data['dp_paid_at'] ?? null) : null,
                'dp_reference_no' => $dpAmount > 0 ? (trim((string) ($data['dp_reference_no'] ?? '')) ?: null) : null,
                'dp_notes' => $dpAmount > 0 ? (trim((string) ($data['dp_notes'] ?? '')) ?: null) : null,
            ]);

            if ($po->status === 'approved' && $dpAmount > 0) {
                $po = app(PayPurchaseOrderDownPayment::class)->execute($po, [
                    'dp_amount' => $dpAmount,
                    'dp_account_id' => $data['dp_account_id'] ?? null,
                    'dp_paid_at' => $data['dp_paid_at'] ?? $po->order_date?->format('Y-m-d'),
                    'dp_reference_no' => $data['dp_reference_no'] ?? null,
                    'dp_notes' => $data['dp_notes'] ?? null,
                ], Auth::id());
            }

            return $po;
        });
    }
}
