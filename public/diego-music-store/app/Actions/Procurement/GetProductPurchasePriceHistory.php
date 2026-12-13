<?php

namespace App\Actions\Procurement;

use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\PurchaseTransactionDetail;
use Illuminate\Support\Carbon;

class GetProductPurchasePriceHistory
{
    /**
     * Fetch chronological purchase price history (newest first) and net unit cost breakdown
     * for a specific product variant, strictly isolated by branch access.
     *
     * @param  array<int, int>|null  $allowedBranchIds
     * @return array<string, mixed>
     */
    public function execute(
        int $productVariantId,
        ?int $branchId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?int $supplierId = null,
        ?array $allowedBranchIds = null
    ): array {
        $emptyPayload = [
            'variant' => null,
            'history' => [],
            'summary' => [],
        ];

        $normalizedAllowed = $allowedBranchIds !== null
            ? array_values(array_map('intval', $allowedBranchIds))
            : null;

        if ($normalizedAllowed !== null) {
            if ($normalizedAllowed === []) {
                return $emptyPayload;
            }
            if ($branchId !== null && ! in_array($branchId, $normalizedAllowed, true)) {
                return $emptyPayload;
            }
        }

        $variant = ProductVariant::with(['product.unit', 'branchStocks.branch', 'branchPrices'])
            ->find($productVariantId);

        if (! $variant || ! $variant->product) {
            return $emptyPayload;
        }

        if (! $this->variantAccessibleInBranches($variant, $branchId, $normalizedAllowed)) {
            return $emptyPayload;
        }

        $detailsQuery = PurchaseTransactionDetail::query()
            ->select('purchase_transaction_details.*')
            ->join('purchase_transactions', 'purchase_transactions.id', '=', 'purchase_transaction_details.purchase_transaction_id')
            ->where('purchase_transaction_details.product_variant_id', $productVariantId)
            ->where('purchase_transactions.status', 'posted')
            ->whereRaw('(purchase_transaction_details.qty_received + COALESCE(purchase_transaction_details.qty_bonus, 0)) > 0')
            ->with([
                'purchaseTransaction.supplier',
                'purchaseTransaction.branch',
                'purchaseTransaction.warehouse',
                'purchaseTransaction.details',
                'unit',
            ]);

        if ($branchId !== null) {
            $detailsQuery->whereRaw('COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) = ?', [$branchId]);
        } elseif ($normalizedAllowed !== null) {
            $placeholders = implode(',', array_fill(0, count($normalizedAllowed), '?'));
            $detailsQuery->whereRaw("COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) IN ({$placeholders})", $normalizedAllowed);
        }

        if ($supplierId !== null) {
            $detailsQuery->where('purchase_transactions.supplier_id', $supplierId);
        }

        if ($fromDate) {
            $detailsQuery->whereDate('purchase_transactions.transaction_date', '>=', $fromDate);
        }

        if ($toDate) {
            $detailsQuery->whereDate('purchase_transactions.transaction_date', '<=', $toDate);
        }

        $details = $detailsQuery
            ->orderBy('purchase_transactions.transaction_date', 'asc')
            ->orderBy('purchase_transactions.id', 'asc')
            ->orderBy('purchase_transaction_details.id', 'asc')
            ->get();

        $baseUnitName = $variant->product->unit?->name ?? 'Pcs';
        $historyAsc = [];
        $previousNetCost = null;
        $totalBaseQty = 0;
        $minNetCost = null;
        $maxNetCost = null;
        $firstPurchaseDate = null;
        $lastPurchaseDate = null;

        foreach ($details as $detail) {
            $pt = $detail->purchaseTransaction;
            if (! $pt) {
                continue;
            }

            $metrics = static::resolveDetailMetrics($pt, $detail, $baseUnitName);
            if (! $metrics) {
                continue;
            }

            $netUnitCost = $metrics['net_unit_cost'];
            if ($previousNetCost === null) {
                $priceChange = 0;
                $priceChangePercent = 0.0;
                $trend = 'initial';
            } else {
                $priceChange = $netUnitCost - $previousNetCost;
                $priceChangePercent = $previousNetCost > 0
                    ? round(($priceChange / $previousNetCost) * 100, 2)
                    : 0.0;
                $trend = $priceChange > 0 ? 'up' : ($priceChange < 0 ? 'down' : 'same');
            }

            $metrics['price_change'] = $priceChange;
            $metrics['price_change_percent'] = $priceChangePercent;
            $metrics['trend'] = $trend;

            $historyAsc[] = $metrics;
            $previousNetCost = $netUnitCost;

            $totalBaseQty += $metrics['base_qty'];
            $minNetCost = $minNetCost === null ? $netUnitCost : min($minNetCost, $netUnitCost);
            $maxNetCost = $maxNetCost === null ? $netUnitCost : max($maxNetCost, $netUnitCost);
            $firstPurchaseDate = $firstPurchaseDate ?? $metrics['date'];
            $lastPurchaseDate = $metrics['date'];
        }

        $historyDesc = array_reverse($historyAsc);
        $latestEntry = $historyDesc[0] ?? null;
        $secondLatestEntry = $historyDesc[1] ?? null;

        $pricing = $this->resolveBranchPricingForScope($variant, $branchId, $normalizedAllowed);
        $stockQty = $this->resolveStockForScope($variant, $branchId, $normalizedAllowed);

        $product = $variant->product;
        $fullName = $product->name . ($variant->name && $variant->name !== 'Standard' ? " ({$variant->name})" : '');

        return [
            'variant' => [
                'id' => $variant->id,
                'sku' => $variant->sku ?: '-',
                'barcode' => $variant->barcode ?: '-',
                'name' => $variant->name ?: 'Standard',
                'product_name' => $product->name,
                'full_name' => $fullName,
                'category' => $product->category ?: 'Umum',
                'brand' => $product->brand ?: '-',
                'unit' => $baseUnitName,
                'cost_price' => (int) ($pricing['cost_price'] ?: ($pricing['hpp'] ?: 0)),
                'hpp' => (int) ($pricing['hpp'] ?: ($pricing['cost_price'] ?: 0)),
                'stock' => $stockQty,
            ],
            'history' => $historyDesc,
            'summary' => [
                'purchase_count' => count($historyDesc),
                'total_qty_purchased' => $totalBaseQty,
                'min_net_cost' => $minNetCost,
                'max_net_cost' => $maxNetCost,
                'latest_net_cost' => $latestEntry['net_unit_cost'] ?? null,
                'previous_net_cost' => $secondLatestEntry['net_unit_cost'] ?? null,
                'latest_change' => $latestEntry['price_change'] ?? 0,
                'latest_change_percent' => $latestEntry['price_change_percent'] ?? 0.0,
                'latest_trend' => $latestEntry['trend'] ?? 'none',
                'first_purchase_date' => $firstPurchaseDate,
                'last_purchase_date' => $lastPurchaseDate,
            ],
        ];
    }

    /**
     * Compute per-line purchase metrics using the exact landed-cost allocation from PostPurchaseTransaction.
     *
     * @return array<string, mixed>|null
     */
    public static function resolveDetailMetrics(
        PurchaseTransaction $pt,
        PurchaseTransactionDetail $detail,
        ?string $fallbackBaseUnitName = null
    ): ?array {
        $qtyReceived = (int) $detail->qty_received;
        $qtyBonus = (int) ($detail->qty_bonus ?? 0);
        $totalQty = $qtyReceived + $qtyBonus;

        if ($totalQty <= 0) {
            return null;
        }

        $unit = $detail->unit;
        $conversionFactor = ($unit && $unit->base_unit_id && (int) $unit->conversion_factor > 0)
            ? (int) $unit->conversion_factor
            : 1;
        $baseQty = $totalQty * $conversionFactor;

        $detailsCollection = $pt->relationLoaded('details') ? $pt->details : $pt->details()->get();
        $totalGoodsSubtotal = (int) $detailsCollection->sum(
            fn ($d) => ((int) $d->qty_received * (int) $d->price) - (int) $d->discount
        );

        $shippingCostToAttribute = (($pt->shipping_borne_by ?? 'self_direct') !== 'supplier')
            ? (int) $pt->shipping_cost
            : 0;
        $headerCostToAttribute = $shippingCostToAttribute + (int) $pt->other_cost - (int) $pt->discount;

        $detailValue = ($qtyReceived * (int) $detail->price) - (int) $detail->discount;
        $attributedHeaderCost = $totalGoodsSubtotal > 0
            ? (int) round(($detailValue / $totalGoodsSubtotal) * $headerCostToAttribute)
            : 0;
        $attributedShippingCost = ($totalGoodsSubtotal > 0 && $shippingCostToAttribute > 0)
            ? (int) round(($detailValue / $totalGoodsSubtotal) * $shippingCostToAttribute)
            : 0;

        $itemNetCost = (int) $detail->subtotal + $attributedHeaderCost;
        $netUnitCost = (int) round($itemNetCost / $baseQty);
        $netUnitCostPurchaseUnit = (int) round($itemNetCost / $totalQty);

        $discType = $detail->discount_type ?: ($pt->item_discount_type ?: 'fixed');
        $discVal = (float) ($detail->discount_value ?? 0);
        $discAmount = (int) ($detail->discount ?? 0);

        if ($discType === 'percent' && $discVal > 0) {
            $formattedPct = rtrim(rtrim(number_format($discVal, 2, ',', '.'), '0'), ',');
            $discountLabel = "{$formattedPct} %";
        } elseif ($discAmount > 0) {
            $discountLabel = 'Rp ' . number_format($discAmount, 0, ',', '.');
        } else {
            $discountLabel = '0 %';
        }

        $unitName = $unit?->name ?? $fallbackBaseUnitName ?? 'Pcs';
        $baseUnitName = $fallbackBaseUnitName ?? $unitName;
        $qtyLabel = number_format($qtyReceived, 0, ',', '.') . ' ' . $unitName;
        if ($qtyBonus > 0) {
            $qtyLabel .= ' (+' . number_format($qtyBonus, 0, ',', '.') . ' bonus)';
        }
        if ($conversionFactor > 1) {
            $qtyLabel .= ' (' . number_format($baseQty, 0, ',', '.') . ' ' . $baseUnitName . ')';
        }

        $invoiceNumber = trim((string) ($pt->invoice_number ?? ''));
        $destinationBranch = $pt->warehouse ?? $pt->branch;
        $txDate = $pt->transaction_date ? Carbon::parse($pt->transaction_date)->format('Y-m-d') : '-';

        return [
            'detail_id' => (int) $detail->id,
            'pt_id' => (int) $pt->id,
            'product_variant_id' => (int) $detail->product_variant_id,
            'date' => $txDate,
            'transaction_no' => $pt->transaction_no,
            'invoice_number' => $invoiceNumber !== '' ? $invoiceNumber : $pt->transaction_no,
            'has_external_invoice' => $invoiceNumber !== '',
            'supplier_id' => $pt->supplier_id ? (int) $pt->supplier_id : null,
            'supplier_name' => $pt->supplier?->name ?? 'Umum',
            'branch_id' => (int) ($pt->warehouse_id ?? $pt->branch_id),
            'branch_name' => $destinationBranch?->name ?? '-',
            'qty_received' => $qtyReceived,
            'qty_bonus' => $qtyBonus,
            'total_qty' => $totalQty,
            'unit_name' => $unitName,
            'conversion_factor' => $conversionFactor,
            'base_qty' => $baseQty,
            'base_unit_name' => $baseUnitName,
            'qty_label' => $qtyLabel,
            'invoice_price' => (int) $detail->price,
            'discount_label' => $discountLabel,
            'discount_amount' => $discAmount,
            'tax_amount' => (int) ($detail->tax_amount ?? 0),
            'header_discount' => (int) ($pt->discount ?? 0),
            'shipping_share' => $attributedShippingCost,
            'header_cost_share' => $attributedHeaderCost,
            'net_unit_cost' => $netUnitCost,
            'net_unit_cost_purchase_unit' => $netUnitCostPurchaseUnit,
            'net_line_total' => $itemNetCost,
        ];
    }

    /**
     * Check whether the variant is present or purchased in the requested branch scope.
     *
     * @param  array<int, int>|null  $allowedBranchIds
     */
    private function variantAccessibleInBranches(ProductVariant $variant, ?int $branchId, ?array $allowedBranchIds): bool
    {
        if ($branchId !== null) {
            if ($variant->branchStocks->contains('branch_id', $branchId)
                || $variant->branchPrices->contains('branch_id', $branchId)) {
                return true;
            }

            return PurchaseTransactionDetail::query()
                ->join('purchase_transactions', 'purchase_transactions.id', '=', 'purchase_transaction_details.purchase_transaction_id')
                ->where('purchase_transaction_details.product_variant_id', $variant->id)
                ->where('purchase_transactions.status', 'posted')
                ->whereRaw('COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) = ?', [$branchId])
                ->exists();
        }

        if ($allowedBranchIds === null) {
            return true;
        }

        if ($variant->branchStocks->whereIn('branch_id', $allowedBranchIds)->isNotEmpty()
            || $variant->branchPrices->whereIn('branch_id', $allowedBranchIds)->isNotEmpty()) {
            return true;
        }

        $placeholders = implode(',', array_fill(0, count($allowedBranchIds), '?'));

        return PurchaseTransactionDetail::query()
            ->join('purchase_transactions', 'purchase_transactions.id', '=', 'purchase_transaction_details.purchase_transaction_id')
            ->where('purchase_transaction_details.product_variant_id', $variant->id)
            ->where('purchase_transactions.status', 'posted')
            ->whereRaw("COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) IN ({$placeholders})", $allowedBranchIds)
            ->exists();
    }

    /**
     * @param  array<int, int>|null  $allowedBranchIds
     * @return array{price: int, cost_price: int, hpp: int, discount_value: float, discount_type: string, tax_value: float, tax_type: string}
     */
    private function resolveBranchPricingForScope(ProductVariant $variant, ?int $branchId, ?array $allowedBranchIds): array
    {
        if ($branchId !== null) {
            return $variant->getBranchPricing($branchId);
        }

        if ($allowedBranchIds !== null && $allowedBranchIds !== []) {
            $firstAllowedBranchPrice = $variant->branchPrices->firstWhere('branch_id', $allowedBranchIds[0])
                ?? $variant->branchPrices->whereIn('branch_id', $allowedBranchIds)->first();
            if ($firstAllowedBranchPrice) {
                return $variant->getBranchPricing((int) $firstAllowedBranchPrice->branch_id);
            }
        }

        return $variant->getBranchPricing(null);
    }

    /**
     * @param  array<int, int>|null  $allowedBranchIds
     */
    private function resolveStockForScope(ProductVariant $variant, ?int $branchId, ?array $allowedBranchIds): int
    {
        if ($branchId !== null) {
            return $variant->stockForBranch($branchId);
        }

        if ($allowedBranchIds !== null) {
            return (int) $variant->branchStocks->whereIn('branch_id', $allowedBranchIds)->sum('stock');
        }

        return $variant->totalStock();
    }
}

