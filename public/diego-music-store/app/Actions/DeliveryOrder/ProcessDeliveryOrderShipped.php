<?php

namespace App\Actions\DeliveryOrder;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Models\DeliveryOrder;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ProcessDeliveryOrderShipped
{
    /**
     * Execute the action to process a shipped/delivered Delivery Order.
     *
     * @param  DeliveryOrder  $deliveryOrder
     * @return void
     */
    public function execute(DeliveryOrder $deliveryOrder): void
    {
        DB::transaction(function () use ($deliveryOrder) {
            $consumeFifo = app(ConsumeFifoLayers::class);
            foreach ($deliveryOrder->items as $item) {
                // Find or create product branch stock record
                $branchStock = ProductBranchStock::firstOrCreate([
                    'product_variant_id' => $item->product_variant_id,
                    'branch_id' => $deliveryOrder->branch_id,
                ], [
                    'stock' => 0,
                    'hpp' => $item->productVariant?->hppForBranch($deliveryOrder->branch_id) ?? 0,
                ]);

                $stockLama = (int) $branchStock->stock;
                $qty = (int) $item->quantity;
                $fallbackHpp = (int) ($branchStock->hpp ?: ($item->productVariant?->hppForBranch($deliveryOrder->branch_id) ?? 0));

                // Update stock (decrease because we are shipping out to customer)
                $branchStock->update([
                    'stock' => $stockLama - $qty,
                ]);

                // Record stock movement & consume FIFO layers
                $movement = StockMovement::create([
                    'product_variant_id' => $item->product_variant_id,
                    'branch_id' => $deliveryOrder->branch_id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'unit_cost' => $fallbackHpp,
                    'hpp' => $fallbackHpp,
                    'reference_type' => 'DO',
                    'reference_id' => $deliveryOrder->id,
                ]);

                $consumeFifo->execute(
                    branchId: (int) $deliveryOrder->branch_id,
                    variantId: (int) $item->product_variant_id,
                    qty: $qty,
                    fallbackUnitCost: $fallbackHpp,
                    stockBeforeDeduction: $stockLama,
                    stockMovement: $movement,
                );
            }
        });
    }
}
