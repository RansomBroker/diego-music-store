<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;

class RestoreFifoAllocations
{
    /**
     * Kembalikan qty yang pernah dikonsumsi oleh mutasi keluar tepat ke batch FIFO asalnya.
     *
     * @param  StockMovement|iterable<int, StockMovement>  $movements
     */
    public function execute(StockMovement|iterable $movements): int
    {
        $movementIds = $movements instanceof StockMovement
            ? [$movements->id]
            : collect($movements)->pluck('id')->filter()->all();

        if ($movementIds === []) {
            return 0;
        }

        $allocations = StockMovementFifoAllocation::query()
            ->whereIn('stock_movement_id', $movementIds)
            ->orderBy('id')
            ->get();

        $totalRestoredCost = 0;

        foreach ($allocations as $allocation) {
            $layer = InventoryFifoLayer::whereKey($allocation->fifo_layer_id)->lockForUpdate()->first();
            if ($layer) {
                $layer->update([
                    'qty_remaining' => (int) $layer->qty_remaining + (int) $allocation->quantity,
                ]);
            }
            $totalRestoredCost += (int) $allocation->total_cost;
        }

        StockMovementFifoAllocation::whereIn('stock_movement_id', $movementIds)->delete();

        return $totalRestoredCost;
    }
}

