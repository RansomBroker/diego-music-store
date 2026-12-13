<?php

namespace App\Actions\Procurement;

use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\PurchaseTransactionDetail;
use App\Models\Supplier;

class GeneratePurchasePriceMovementReport
{
    /**
     * Generate per-product purchase price & movement summary report scoped by branch and filters.
     *
     * @param  array<int, int>|null  $allowedBranchIds
     * @return array<string, mixed>
     */
    public function execute(
        ?int $branchId = null,
        ?string $category = null,
        ?int $supplierId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        bool $onlyWithPurchases = false,
        ?string $search = null,
        ?array $allowedBranchIds = null
    ): array {
        $normalizedAllowed = $allowedBranchIds !== null
            ? array_values(array_map('intval', $allowedBranchIds))
            : null;

        if ($normalizedAllowed !== null && ($normalizedAllowed === [] || ($branchId !== null && ! in_array($branchId, $normalizedAllowed, true)))) {
            return $this->emptyReportPayload($branchId, $category, $supplierId, $fromDate, $toDate, $onlyWithPurchases, $search);
        }

        $branch = $branchId ? Branch::find($branchId) : null;
        $supplier = $supplierId ? Supplier::find($supplierId) : null;

        // 1. Aggregate posted purchase lines chronologically per variant in one query (zero N+1)
        $purchaseStats = $this->buildPurchaseStatsByVariant(
            $branchId,
            $normalizedAllowed,
            $supplierId,
            $fromDate,
            $toDate
        );

        $purchasedVariantIds = array_keys($purchaseStats);
        $requirePurchaseMatch = $onlyWithPurchases || $supplierId !== null || (bool) $fromDate || (bool) $toDate;

        if ($requirePurchaseMatch && $purchasedVariantIds === []) {
            return $this->emptyReportPayload($branchId, $category, $supplierId, $fromDate, $toDate, $onlyWithPurchases, $search, $branch, $supplier);
        }

        // 2. Fetch active physical variants in the authorized branch scope
        $variantsQuery = ProductVariant::query()
            ->with(['product.unit', 'branchStocks', 'branchPrices'])
            ->whereHas('product', function ($pq) use ($category): void {
                $pq->where('is_active', true)
                    ->where('type', 'physical');
                if ($category) {
                    $pq->where('category', $category);
                }
            });

        if ($branchId !== null) {
            $variantsQuery->where(function ($q) use ($branchId, $purchasedVariantIds): void {
                $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId))
                    ->orWhereHas('branchPrices', fn ($bp) => $bp->where('branch_id', $branchId));
                if ($purchasedVariantIds !== []) {
                    $q->orWhereIn('id', $purchasedVariantIds);
                }
            });
        } elseif ($normalizedAllowed !== null) {
            $variantsQuery->where(function ($q) use ($normalizedAllowed, $purchasedVariantIds): void {
                $q->whereHas('branchStocks', fn ($bs) => $bs->whereIn('branch_id', $normalizedAllowed))
                    ->orWhereHas('branchPrices', fn ($bp) => $bp->whereIn('branch_id', $normalizedAllowed));
                if ($purchasedVariantIds !== []) {
                    $q->orWhereIn('id', $purchasedVariantIds);
                }
            });
        }

        if ($requirePurchaseMatch) {
            $variantsQuery->whereIn('id', $purchasedVariantIds);
        }

        if ($search) {
            $s = trim($search);
            $variantsQuery->where(function ($q) use ($s): void {
                $q->where('sku', 'LIKE', "%{$s}%")
                    ->orWhere('barcode', 'LIKE', "%{$s}%")
                    ->orWhere('name', 'LIKE', "%{$s}%")
                    ->orWhereHas('product', function ($pq) use ($s): void {
                        $pq->where('name', 'LIKE', "%{$s}%")
                            ->orWhere('category', 'LIKE', "%{$s}%")
                            ->orWhere('brand', 'LIKE', "%{$s}%");
                    });
            });
        }

        $variants = $variantsQuery->get();

        $rows = [];
        $variantsWithPurchases = 0;
        $totalPurchaseLines = 0;
        $priceIncreasedCount = 0;
        $priceDecreasedCount = 0;

        foreach ($variants as $variant) {
            $product = $variant->product;
            if (! $product) {
                continue;
            }

            $stockQty = $branchId !== null
                ? $variant->stockForBranch($branchId)
                : ($normalizedAllowed !== null
                    ? (int) $variant->branchStocks->whereIn('branch_id', $normalizedAllowed)->sum('stock')
                    : $variant->totalStock());

            $pricingBranchId = $branchId;
            if ($pricingBranchId === null && $normalizedAllowed !== null) {
                $matchedPrice = $variant->branchPrices->whereIn('branch_id', $normalizedAllowed)->first();
                $pricingBranchId = $matchedPrice ? (int) $matchedPrice->branch_id : null;
            }
            $bp = $variant->getBranchPricing($pricingBranchId);

            $costPrice = (int) ($bp['cost_price'] ?: ($bp['hpp'] ?: 0));
            $hpp = (int) ($bp['hpp'] ?: ($bp['cost_price'] ?: 0));
            $stats = $purchaseStats[$variant->id] ?? null;

            if ($stats !== null) {
                $variantsWithPurchases++;
                $totalPurchaseLines += $stats['purchase_count'];
                if ($stats['trend'] === 'up') {
                    $priceIncreasedCount++;
                } elseif ($stats['trend'] === 'down') {
                    $priceDecreasedCount++;
                }
            }

            $fullName = $product->name . ($variant->name && $variant->name !== 'Standard' ? " ({$variant->name})" : '');

            $rows[] = [
                'id' => (int) $variant->id,
                'sku' => $variant->sku ?: '-',
                'barcode' => $variant->barcode ?: '-',
                'product_name' => $product->name,
                'variant_name' => $variant->name ?: 'Standard',
                'full_name' => $fullName,
                'category' => $product->category ?: 'Umum',
                'brand' => $product->brand ?: '-',
                'unit' => $product->unit?->name ?? 'Pcs',
                'stock' => $stockQty,
                'cost_price' => $costPrice,
                'hpp' => $hpp,
                'purchase_count' => $stats['purchase_count'] ?? 0,
                'last_purchase_date' => $stats['last_purchase_date'] ?? null,
                'last_invoice_number' => $stats['last_invoice_number'] ?? null,
                'last_supplier_name' => $stats['last_supplier_name'] ?? null,
                'last_invoice_price' => $stats['last_invoice_price'] ?? null,
                'last_discount_label' => $stats['last_discount_label'] ?? null,
                'last_net_cost' => $stats['last_net_cost'] ?? null,
                'prev_net_cost' => $stats['prev_net_cost'] ?? null,
                'min_net_cost' => $stats['min_net_cost'] ?? null,
                'max_net_cost' => $stats['max_net_cost'] ?? null,
                'price_change' => $stats['price_change'] ?? 0,
                'price_change_percent' => $stats['price_change_percent'] ?? 0.0,
                'trend' => $stats['trend'] ?? 'none',
            ];
        }

        usort($rows, fn ($a, $b) => strcmp($a['full_name'], $b['full_name']));

        foreach ($rows as $index => &$row) {
            $row['no'] = $index + 1;
        }
        unset($row);

        return [
            'branch_id' => $branchId,
            'branch_name' => $branch ? $branch->name : 'Semua Cabang',
            'category' => $category ?: 'Semua Kategori',
            'supplier_id' => $supplierId,
            'supplier_name' => $supplier ? $supplier->name : 'Semua Supplier',
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'only_with_purchases' => $onlyWithPurchases,
            'search' => $search,
            'rows' => $rows,
            'total_variants' => count($rows),
            'variants_with_purchases' => $variantsWithPurchases,
            'total_purchase_lines' => $totalPurchaseLines,
            'price_increased_count' => $priceIncreasedCount,
            'price_decreased_count' => $priceDecreasedCount,
        ];
    }

    /**
     * Aggregate chronological purchase statistics indexed by product_variant_id.
     *
     * @param  array<int, int>|null  $allowedBranchIds
     * @return array<int, array<string, mixed>>
     */
    private function buildPurchaseStatsByVariant(
        ?int $branchId,
        ?array $allowedBranchIds,
        ?int $supplierId,
        ?string $fromDate,
        ?string $toDate
    ): array {
        $query = PurchaseTransactionDetail::query()
            ->select('purchase_transaction_details.*')
            ->join('purchase_transactions', 'purchase_transactions.id', '=', 'purchase_transaction_details.purchase_transaction_id')
            ->where('purchase_transactions.status', 'posted')
            ->whereRaw('(purchase_transaction_details.qty_received + COALESCE(purchase_transaction_details.qty_bonus, 0)) > 0')
            ->with([
                'purchaseTransaction.supplier',
                'purchaseTransaction.details',
                'unit',
            ]);

        if ($branchId !== null) {
            $query->whereRaw('COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) = ?', [$branchId]);
        } elseif ($allowedBranchIds !== null) {
            $placeholders = implode(',', array_fill(0, count($allowedBranchIds), '?'));
            $query->whereRaw("COALESCE(purchase_transactions.warehouse_id, purchase_transactions.branch_id) IN ({$placeholders})", $allowedBranchIds);
        }

        if ($supplierId !== null) {
            $query->where('purchase_transactions.supplier_id', $supplierId);
        }

        if ($fromDate) {
            $query->whereDate('purchase_transactions.transaction_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('purchase_transactions.transaction_date', '<=', $toDate);
        }

        $details = $query
            ->orderBy('purchase_transactions.transaction_date', 'asc')
            ->orderBy('purchase_transactions.id', 'asc')
            ->orderBy('purchase_transaction_details.id', 'asc')
            ->get();

        $stats = [];

        foreach ($details as $detail) {
            $pt = $detail->purchaseTransaction;
            if (! $pt) {
                continue;
            }

            $metrics = GetProductPurchasePriceHistory::resolveDetailMetrics($pt, $detail);
            if (! $metrics) {
                continue;
            }

            $vid = (int) $detail->product_variant_id;
            $netCost = (int) $metrics['net_unit_cost'];

            if (! isset($stats[$vid])) {
                $stats[$vid] = [
                    'purchase_count' => 1,
                    'prev_net_cost' => null,
                    'last_net_cost' => $netCost,
                    'last_invoice_price' => $metrics['invoice_price'],
                    'last_discount_label' => $metrics['discount_label'],
                    'last_purchase_date' => $metrics['date'],
                    'last_invoice_number' => $metrics['invoice_number'],
                    'last_supplier_name' => $metrics['supplier_name'],
                    'min_net_cost' => $netCost,
                    'max_net_cost' => $netCost,
                    'price_change' => 0,
                    'price_change_percent' => 0.0,
                    'trend' => 'initial',
                ];
                continue;
            }

            $prevNetCost = (int) $stats[$vid]['last_net_cost'];
            $priceChange = $netCost - $prevNetCost;
            $priceChangePercent = $prevNetCost > 0
                ? round(($priceChange / $prevNetCost) * 100, 2)
                : 0.0;
            $trend = $priceChange > 0 ? 'up' : ($priceChange < 0 ? 'down' : 'same');

            $stats[$vid]['purchase_count']++;
            $stats[$vid]['prev_net_cost'] = $prevNetCost;
            $stats[$vid]['last_net_cost'] = $netCost;
            $stats[$vid]['last_invoice_price'] = $metrics['invoice_price'];
            $stats[$vid]['last_discount_label'] = $metrics['discount_label'];
            $stats[$vid]['last_purchase_date'] = $metrics['date'];
            $stats[$vid]['last_invoice_number'] = $metrics['invoice_number'];
            $stats[$vid]['last_supplier_name'] = $metrics['supplier_name'];
            $stats[$vid]['min_net_cost'] = min($stats[$vid]['min_net_cost'], $netCost);
            $stats[$vid]['max_net_cost'] = max($stats[$vid]['max_net_cost'], $netCost);
            $stats[$vid]['price_change'] = $priceChange;
            $stats[$vid]['price_change_percent'] = $priceChangePercent;
            $stats[$vid]['trend'] = $trend;
        }

        return $stats;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyReportPayload(
        ?int $branchId,
        ?string $category,
        ?int $supplierId,
        ?string $fromDate,
        ?string $toDate,
        bool $onlyWithPurchases,
        ?string $search,
        ?Branch $branch = null,
        ?Supplier $supplier = null
    ): array {
        return [
            'branch_id' => $branchId,
            'branch_name' => $branch ? $branch->name : 'Semua Cabang',
            'category' => $category ?: 'Semua Kategori',
            'supplier_id' => $supplierId,
            'supplier_name' => $supplier ? $supplier->name : 'Semua Supplier',
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'only_with_purchases' => $onlyWithPurchases,
            'search' => $search,
            'rows' => [],
            'total_variants' => 0,
            'variants_with_purchases' => 0,
            'total_purchase_lines' => 0,
            'price_increased_count' => 0,
            'price_decreased_count' => 0,
        ];
    }
}

