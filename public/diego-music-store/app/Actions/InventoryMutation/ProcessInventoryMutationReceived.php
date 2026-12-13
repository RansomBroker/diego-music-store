<?php

namespace App\Actions\InventoryMutation;

use App\Actions\Inventory\RecordFifoLayer;
use App\Models\InventoryMutation;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProcessInventoryMutationReceived
{
    /**
     * Execute the transition to set a mutation to Received.
     * Adds stock to receiving branch and records in stock movement.
     *
     * @param  InventoryMutation  $mutation
     * @return void
     */
    public function execute(InventoryMutation $mutation): void
    {
        DB::transaction(function () use ($mutation) {
            // Guard clause: status must be transit
            if ($mutation->status !== 'transit') {
                throw new InvalidArgumentException('Hanya mutasi dengan status transit yang dapat diterima.');
            }

            // Process each item
            $recordFifo = app(RecordFifoLayer::class);
            foreach ($mutation->items as $item) {
                $senderStock = ProductBranchStock::where([
                    'branch_id' => $mutation->sender_branch_id,
                    'product_variant_id' => $item->product_variant_id,
                ])->first();

                $fallbackSenderHpp = (int) ($senderStock?->hpp ?: ($item->productVariant->hpp ?? 0));

                // Ambil rincian batch FIFO yang keluar dari cabang pengirim jika tersedia
                $outMovement = StockMovement::query()
                    ->where('reference_type', 'Mutation')
                    ->where('reference_id', $mutation->id)
                    ->where('branch_id', $mutation->sender_branch_id)
                    ->where('product_variant_id', $item->product_variant_id)
                    ->where('type', 'out')
                    ->first();

                $slices = [];
                if ($outMovement) {
                    $allocs = StockMovementFifoAllocation::where('stock_movement_id', $outMovement->id)
                        ->orderBy('id')
                        ->get();
                    foreach ($allocs as $alloc) {
                        $slices[] = ['quantity' => (int) $alloc->quantity, 'unit_cost' => (int) $alloc->unit_cost];
                    }
                }
                if ($slices === []) {
                    $slices[] = [
                        'quantity' => (int) $item->quantity,
                        'unit_cost' => (int) ($outMovement?->unit_cost ?: $fallbackSenderHpp),
                    ];
                }

                $totalValue = array_sum(array_map(fn ($s) => $s['quantity'] * $s['unit_cost'], $slices));
                $effectiveCost = $item->quantity > 0 ? (int) round($totalValue / $item->quantity) : $fallbackSenderHpp;
                $lastSliceCost = $slices[count($slices) - 1]['unit_cost'];

                // Find or create product branch stock record for the receiver branch
                $receiverStock = ProductBranchStock::firstOrCreate([
                    'branch_id' => $mutation->receiver_branch_id,
                    'product_variant_id' => $item->product_variant_id,
                ], [
                    'stock' => 0,
                    'hpp' => $lastSliceCost,
                ]);

                $oldStock = (int) $receiverStock->stock;
                $oldHpp = (int) $receiverStock->hpp;
                $newStockQty = $oldStock + (int) $item->quantity;

                // Update stock in receiver branch (display HPP disinkronkan oleh RecordFifoLayer)
                $receiverStock->update([
                    'stock' => $newStockQty,
                ]);

                // Create StockMovement in record
                $inMovement = StockMovement::create([
                    'product_variant_id' => $item->product_variant_id,
                    'branch_id' => $mutation->receiver_branch_id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'unit_cost' => $effectiveCost,
                    'hpp' => $lastSliceCost,
                    'reference_type' => 'Mutation',
                    'reference_id' => $mutation->id,
                ]);

                $anchor = now();
                foreach ($slices as $idx => $slice) {
                    $recordFifo->execute(
                        branchId: (int) $mutation->receiver_branch_id,
                        variantId: (int) $item->product_variant_id,
                        qty: (int) $slice['quantity'],
                        unitCost: (int) $slice['unit_cost'],
                        sourceType: 'Mutation',
                        sourceId: (int) $mutation->id,
                        stockMovementId: (int) $inMovement->id,
                        receivedAt: $anchor,
                        stockBeforeAdd: $idx === 0 ? $oldStock : null,
                        fallbackExistingHpp: $idx === 0 ? $oldHpp : null,
                        updatePricingTiers: false,
                        notes: "Mutasi masuk #{$mutation->id}",
                    );
                }
            }

            // Update mutation status
            $mutation->update([
                'status' => 'received',
            ]);
        });
    }
}
