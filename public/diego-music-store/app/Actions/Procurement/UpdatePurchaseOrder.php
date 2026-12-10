<?php

namespace App\Actions\Procurement;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;

class UpdatePurchaseOrder
{
    /**
     * Execute the action to update a Purchase Order.
     *
     * @param  PurchaseOrder  $po
     * @param  array<string, mixed>  $data
     * @return PurchaseOrder
     */
    public function execute(PurchaseOrder $po, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $data) {
            $enableTax = (bool)($data['enable_tax'] ?? false);
            $enableItemDisc = true;
            $itemDiscTypeGlobal = $data['item_discount_type'] ?? 'fixed';
            $items = $data['items'] ?? [];
            $taxMode = 'GLOBAL';
            $globalTaxRate = $enableTax ? intval($data['tax_rate'] ?? 0) : 0;

            // Update main details first
            $po->update([
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'po_number' => $data['po_number'] ?? $po->po_number,
                'currency' => $data['currency'] ?? 'IDR',
                'payment_term' => $data['payment_term'] ?? null,
                'order_date' => $data['order_date'],
                'eta_date' => $data['eta_date'] ?? null,
                'status' => $data['status'] ?? $po->status,
                'notes' => $data['notes'] ?? null,
                'enable_tax' => $enableTax,
                'enable_item_discount' => $enableItemDisc,
                'item_discount_type' => $itemDiscTypeGlobal,
            ]);

            // Sync items (delete existing ones and recreate)
            $po->items()->delete();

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

            // Calculate grand total and update PO
            $discHeaderType = $data['discount_type'] ?? 'fixed';
            $discHeaderVal = intval($data['discount_value'] ?? 0);
            $discHeader = $discHeaderType === 'percent' ? (int) round($totalAmount * ($discHeaderVal / 100)) : $discHeaderVal;
            $otherCost = intval($data['other_cost'] ?? 0); // Ongkir / biaya lain
            $shippingBorneBy = $data['shipping_borne_by'] ?? 'self_direct';
            $shippingVendorId = $shippingBorneBy === 'third_party'
                ? (array_key_exists('shipping_vendor_id', $data) ? $data['shipping_vendor_id'] : $po->shipping_vendor_id)
                : null;
            $shippingCarrierName = $shippingBorneBy === 'third_party' ? ($data['shipping_carrier_name'] ?? $po->shipping_carrier_name) : null;
            $shippingReceiptNo = $shippingBorneBy !== 'supplier'
                ? (array_key_exists('shipping_receipt_no', $data) ? (trim((string) ($data['shipping_receipt_no'] ?? '')) ?: null) : $po->shipping_receipt_no)
                : null;
            $shippingPaymentAccountId = $shippingBorneBy === 'third_party' ? ($data['shipping_payment_account_id'] ?? $po->shipping_payment_account_id) : null;

            if ($shippingBorneBy === 'third_party' && $shippingVendorId && ($vendor = \App\Models\Supplier::find($shippingVendorId))) {
                $shippingCarrierName = $vendor->name;
                $shippingPaymentAccountId = \App\Helpers\AccountHelper::resolveAccountId(
                    $vendor->resolvePayableAccountCode(),
                    $vendor->resolvePayableAccountName(),
                    'liability',
                    !empty($data['branch_id']) ? (int) $data['branch_id'] : ($po->branch_id ? (int) $po->branch_id : null)
                );
            }
            
            $shippingCostInGrandTotal = ($shippingBorneBy === 'self_direct') ? $otherCost : 0;
            $grandTotal = $totalAmount - $discHeader + $totalTaxAmount + $shippingCostInGrandTotal;

            $dpUpdateData = [];
            $shouldPostDp = false;
            $dpPayload = [];

            if (!$po->hasPostedDp()) {
                $dpAmount = array_key_exists('dp_amount', $data)
                    ? max(0, intval($data['dp_amount'] ?? 0))
                    : intval($po->dp_amount ?? 0);

                if ($dpAmount > $grandTotal) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'dp_amount' => "Nominal DP (Rp " . number_format($dpAmount, 0, ',', '.') . ") tidak boleh melebihi Grand Total PO (Rp " . number_format($grandTotal, 0, ',', '.') . ").",
                    ]);
                }

                $dpAccountId = array_key_exists('dp_account_id', $data) ? $data['dp_account_id'] : $po->dp_account_id;
                $dpPaidAt = array_key_exists('dp_paid_at', $data) ? $data['dp_paid_at'] : $po->dp_paid_at?->format('Y-m-d');
                $dpReferenceNo = array_key_exists('dp_reference_no', $data) ? $data['dp_reference_no'] : $po->dp_reference_no;
                $dpNotes = array_key_exists('dp_notes', $data) ? $data['dp_notes'] : $po->dp_notes;

                $dpUpdateData = [
                    'dp_amount' => $dpAmount,
                    'dp_account_id' => $dpAmount > 0 ? $dpAccountId : null,
                    'dp_paid_at' => $dpAmount > 0 ? $dpPaidAt : null,
                    'dp_reference_no' => $dpAmount > 0 ? (trim((string) ($dpReferenceNo ?? '')) ?: null) : null,
                    'dp_notes' => $dpAmount > 0 ? (trim((string) ($dpNotes ?? '')) ?: null) : null,
                ];

                if (($data['status'] ?? $po->status) === 'approved' && $dpAmount > 0) {
                    $shouldPostDp = true;
                    $dpPayload = [
                        'dp_amount' => $dpAmount,
                        'dp_account_id' => $dpAccountId,
                        'dp_paid_at' => $dpPaidAt ?: $po->order_date?->format('Y-m-d'),
                        'dp_reference_no' => $dpReferenceNo,
                        'dp_notes' => $dpNotes,
                    ];
                }
            }

            $po->update(array_merge([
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
            ], $dpUpdateData));

            if ($shouldPostDp) {
                $po = app(PayPurchaseOrderDownPayment::class)->execute(
                    $po->fresh(['supplier']),
                    $dpPayload,
                    \Illuminate\Support\Facades\Auth::id()
                );
            }

            return $po;
        });
    }
}
