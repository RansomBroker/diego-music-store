<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;

class GetProductHppHistory
{
    /**
     * Execute fetching chronological stock movement, active FIFO batches, & HPP history for a product variant.
     *
     * @param  int  $productVariantId
     * @param  int|null  $branchId
     * @param  string|null  $asOfDate
     * @return array
     */
    public function execute(int $productVariantId, ?int $branchId = null, ?string $asOfDate = null): array
    {
        $variant = ProductVariant::with(['product.unit'])->find($productVariantId);

        if (! $variant) {
            return [
                'variant' => null,
                'active_batches' => [],
                'history' => [],
                'summary' => [],
            ];
        }

        $product = $variant->product;

        $query = StockMovement::where('product_variant_id', $productVariantId)
            ->with(['branch', 'unit', 'fifoAllocations']);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($asOfDate) {
            $query->whereDate('created_at', '<=', $asOfDate);
        }

        $movements = $query->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Active FIFO batches for audit display
        $activeLayersQuery = InventoryFifoLayer::query()
            ->where('product_variant_id', $productVariantId)
            ->where('qty_remaining', '>', 0)
            ->with(['branch'])
            ->orderBy('received_at', 'asc')
            ->orderBy('id', 'asc');

        if ($branchId) {
            $activeLayersQuery->where('branch_id', $branchId);
        }

        $activeBatches = [];
        $activeLayersTotalVal = 0.0;
        foreach ($activeLayersQuery->get() as $layer) {
            $remVal = (float) ((int) $layer->qty_remaining * (int) $layer->unit_cost);
            $activeLayersTotalVal += $remVal;
            $activeBatches[] = [
                'id' => $layer->id,
                'received_at' => $layer->received_at ? Carbon::parse($layer->received_at)->format('Y-m-d H:i') : '-',
                'branch_name' => $layer->branch?->name ?? '-',
                'source_label' => $layer->notes ?: "{$layer->source_type} #{$layer->source_id}",
                'qty_initial' => (int) $layer->qty_initial,
                'qty_remaining' => (int) $layer->qty_remaining,
                'unit_cost' => (int) $layer->unit_cost,
                'remaining_value' => $remVal,
            ];
        }

        $runningQty = 0;
        $runningValuation = 0.0;
        $fallbackHpp = (float) ($branchId
            ? ($variant->hppForBranch($branchId) ?: $variant->costPriceForBranch($branchId))
            : ($variant->hpp ?: $variant->cost_price ?: 0));
        $history = [];

        $totalInQty = 0;
        $totalOutQty = 0;

        foreach ($movements as $m) {
            $isIn = strtolower((string) $m->type) === 'in';
            $qty = (int) $m->quantity;

            if ($isIn) {
                $unitCost = (float) ($m->unit_cost ?: $m->hpp ?: $fallbackHpp);
                $lineTotalCost = $qty * $unitCost;
                $runningQty += $qty;
                $runningValuation += $lineTotalCost;
                $totalInQty += $qty;
                $fifoDetail = null;
            } else {
                $allocs = $m->fifoAllocations;
                if ($allocs->isNotEmpty()) {
                    $lineTotalCost = (float) $allocs->sum('total_cost');
                    $unitCost = $qty > 0 ? round($lineTotalCost / $qty, 2) : 0.0;
                    $fifoDetail = $allocs->map(
                        fn ($a) => "{$a->quantity}×Rp " . number_format((int) $a->unit_cost, 0, ',', '.')
                    )->implode(' + ');
                } else {
                    $unitCost = (float) ($m->unit_cost ?: $m->hpp ?: $fallbackHpp);
                    $lineTotalCost = $qty * $unitCost;
                    $fifoDetail = null;
                }
                $runningQty -= $qty;
                $runningValuation = max(0.0, $runningValuation - $lineTotalCost);
                $totalOutQty += $qty;
            }

            $runningEffectiveHpp = $runningQty > 0 ? ($runningValuation / $runningQty) : $unitCost;

            $history[] = [
                'id' => $m->id,
                'date' => Carbon::parse($m->created_at)->format('Y-m-d H:i'),
                'branch_name' => $m->branch?->name ?? 'Semua Cabang',
                'type' => $isIn ? 'Masuk' : 'Keluar',
                'type_raw' => $m->type,
                'reference_label' => $m->reference_label,
                'reference_type' => $m->reference_type,
                'fifo_detail' => $fifoDetail,
                'qty_change' => $isIn ? "+{$qty}" : "-{$qty}",
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'running_qty' => $runningQty,
                'running_hpp' => round($runningEffectiveHpp, 2),
                'total_valuation' => round($runningValuation, 2),
            ];
        }

        $currentHpp = (float) ($branchId
            ? ($variant->hppForBranch($branchId) ?: $variant->costPriceForBranch($branchId))
            : ($variant->hpp ?: $variant->cost_price ?: 0));
        $totalStock = $branchId ? $variant->stockForBranch($branchId) : $variant->totalStock();
        $totalValuation = $activeBatches !== [] ? $activeLayersTotalVal : ($totalStock * $currentHpp);

        return [
            'variant' => [
                'id' => $variant->id,
                'sku' => $variant->sku ?: '-',
                'barcode' => $variant->barcode ?: '-',
                'name' => $variant->name ?: 'Standard',
                'product_name' => $product?->name ?? 'Produk',
                'full_name' => ($product?->name ?? '') . ($variant->name && $variant->name !== 'Standard' ? " ({$variant->name})" : ''),
                'category' => $product?->category ?: 'Umum',
                'brand' => $product?->brand ?: '-',
                'unit' => $product?->unit?->name ?? 'Pcs',
                'current_hpp' => $currentHpp,
                'total_stock' => $totalStock,
                'total_valuation' => $totalValuation,
            ],
            'active_batches' => $activeBatches,
            'history' => array_reverse($history), // Latest movements first
            'summary' => [
                'total_movements' => count($movements),
                'total_in_qty' => $totalInQty,
                'total_out_qty' => $totalOutQty,
                'final_running_qty' => $runningQty,
                'final_running_hpp' => $runningQty > 0 ? round($runningValuation / $runningQty, 2) : $currentHpp,
            ],
        ];
    }
}
