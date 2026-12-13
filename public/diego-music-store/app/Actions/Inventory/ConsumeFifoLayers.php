<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use Illuminate\Database\Eloquent\Builder;

class ConsumeFifoLayers
{
    /**
     * Query layer FIFO aktif untuk cabang dan varian tertentu dengan urutan tertua atau terbaru.
     */
    private function queryActiveLayers(int $branchId, int $variantId, bool $latestFirst): Builder
    {
        $query = InventoryFifoLayer::query()
            ->where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->where('qty_remaining', '>', 0);

        return $latestFirst
            ? $query->orderByDesc('received_at')->orderByDesc('id')
            : $query->orderBy('received_at')->orderBy('id');
    }

    /**
     * Preview konsumsi FIFO (tanpa mengubah database), mis. untuk kalkulasi estimasi biaya Transfer Antar Cabang di UI.
     *
     * @return array{
     *     total_cost: int,
     *     effective_unit_cost: int,
     *     allocations: list<array{fifo_layer_id: ?int, quantity: int, unit_cost: int, total_cost: int}>
     * }
     */
    public function preview(int $branchId, int $variantId, int $qty, int $fallbackUnitCost = 0, bool $latestFirst = false): array
    {
        if ($qty <= 0) {
            return [
                'total_cost' => 0,
                'effective_unit_cost' => max(0, $fallbackUnitCost),
                'allocations' => [],
            ];
        }

        $layers = $this->queryActiveLayers($branchId, $variantId, $latestFirst)->get();

        $stock = ProductBranchStock::where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->first();

        $resolvedFallback = $fallbackUnitCost > 0
            ? $fallbackUnitCost
            : (int) ($stock?->hpp ?? 0);

        $need = $qty;
        $totalCost = 0;
        $allocations = [];

        foreach ($layers as $layer) {
            if ($need <= 0) {
                break;
            }
            $take = min($need, (int) $layer->qty_remaining);
            if ($take <= 0) {
                continue;
            }
            $lineCost = $take * (int) $layer->unit_cost;
            $allocations[] = [
                'fifo_layer_id' => (int) $layer->id,
                'quantity' => $take,
                'unit_cost' => (int) $layer->unit_cost,
                'total_cost' => $lineCost,
            ];
            $totalCost += $lineCost;
            $need -= $take;
        }

        if ($need > 0) {
            $fallbackLine = $need * max(0, $resolvedFallback);
            $allocations[] = [
                'fifo_layer_id' => null,
                'quantity' => $need,
                'unit_cost' => max(0, $resolvedFallback),
                'total_cost' => $fallbackLine,
            ];
            $totalCost += $fallbackLine;
        }

        $effectiveUnitCost = (int) round($totalCost / $qty);

        return [
            'total_cost' => $totalCost,
            'effective_unit_cost' => $effectiveUnitCost,
            'allocations' => $allocations,
        ];
    }

    /**
     * Konsumsi layer FIFO tertua (received_at ASC, id ASC) atau terbaru (jika $latestFirst=true) secara atomik dan catat alokasinya.
     *
     * @return array{
     *     total_cost: int,
     *     effective_unit_cost: int,
     *     allocations: list<array{fifo_layer_id: ?int, quantity: int, unit_cost: int, total_cost: int}>
     * }
     */
    public function execute(
        int $branchId,
        int $variantId,
        int $qty,
        int $fallbackUnitCost = 0,
        ?int $stockBeforeDeduction = null,
        ?StockMovement $stockMovement = null,
        bool $latestFirst = false,
    ): array {
        if ($qty <= 0) {
            return [
                'total_cost' => 0,
                'effective_unit_cost' => max(0, $fallbackUnitCost),
                'allocations' => [],
            ];
        }

        $stock = ProductBranchStock::where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->first();

        $resolvedFallback = $fallbackUnitCost > 0
            ? $fallbackUnitCost
            : (int) ($stock?->hpp ?? 0);

        if ($stockBeforeDeduction !== null && $stockBeforeDeduction > 0) {
            RecordFifoLayer::ensureBaselineLayer(
                $branchId,
                $variantId,
                $stockBeforeDeduction,
                $resolvedFallback
            );
        }

        $layers = $this->queryActiveLayers($branchId, $variantId, $latestFirst)
            ->lockForUpdate()
            ->get();

        $need = $qty;
        $totalCost = 0;
        $allocations = [];

        foreach ($layers as $layer) {
            if ($need <= 0) {
                break;
            }

            $available = (int) $layer->qty_remaining;
            if ($available <= 0) {
                continue;
            }

            $take = min($need, $available);
            $unitCost = (int) $layer->unit_cost;
            $lineCost = $take * $unitCost;

            $layer->update([
                'qty_remaining' => $available - $take,
            ]);

            if ($stockMovement) {
                StockMovementFifoAllocation::create([
                    'stock_movement_id' => $stockMovement->id,
                    'fifo_layer_id' => $layer->id,
                    'branch_id' => $branchId,
                    'product_variant_id' => $variantId,
                    'quantity' => $take,
                    'unit_cost' => $unitCost,
                    'total_cost' => $lineCost,
                ]);
            }

            $allocations[] = [
                'fifo_layer_id' => (int) $layer->id,
                'quantity' => $take,
                'unit_cost' => $unitCost,
                'total_cost' => $lineCost,
            ];

            $totalCost += $lineCost;
            $need -= $take;
        }

        if ($need > 0) {
            $latestLayerCost = (int) (InventoryFifoLayer::query()
                ->where('branch_id', $branchId)
                ->where('product_variant_id', $variantId)
                ->orderByDesc('received_at')
                ->orderByDesc('id')
                ->value('unit_cost') ?? 0);

            $residualCost = $resolvedFallback > 0 ? $resolvedFallback : $latestLayerCost;
            $lineCost = $need * max(0, $residualCost);

            $allocations[] = [
                'fifo_layer_id' => null,
                'quantity' => $need,
                'unit_cost' => max(0, $residualCost),
                'total_cost' => $lineCost,
            ];
            $totalCost += $lineCost;
        }

        $effectiveUnitCost = (int) round($totalCost / $qty);

        if ($stockMovement) {
            $stockMovement->update([
                'unit_cost' => $effectiveUnitCost,
                'hpp' => $effectiveUnitCost,
            ]);
        }

        return [
            'total_cost' => $totalCost,
            'effective_unit_cost' => $effectiveUnitCost,
            'allocations' => $allocations,
        ];
    }

    /**
     * Pasangkan alokasi konsumsi ke StockMovement keluar yang baru dibuat setelah konsumsi berjalan.
     *
     * @param  list<array{fifo_layer_id: ?int, quantity: int, unit_cost: int, total_cost: int}>  $allocations
     */
    public function attachAllocations(StockMovement $stockMovement, array $allocations): void
    {
        foreach ($allocations as $alloc) {
            if (empty($alloc['fifo_layer_id']) || (int) $alloc['quantity'] <= 0) {
                continue;
            }

            StockMovementFifoAllocation::create([
                'stock_movement_id' => $stockMovement->id,
                'fifo_layer_id' => (int) $alloc['fifo_layer_id'],
                'branch_id' => (int) $stockMovement->branch_id,
                'product_variant_id' => (int) $stockMovement->product_variant_id,
                'quantity' => (int) $alloc['quantity'],
                'unit_cost' => (int) $alloc['unit_cost'],
                'total_cost' => (int) $alloc['total_cost'],
            ]);
        }
    }
}

