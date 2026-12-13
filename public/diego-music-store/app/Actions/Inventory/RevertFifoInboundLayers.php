<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use InvalidArgumentException;

class RevertFifoInboundLayers
{
    public function __construct(
        private readonly SyncBranchDisplayHpp $syncBranchDisplayHpp,
    ) {}

    /**
     * Validasi bahwa batch FIFO masuk dari sumber tertentu belum pernah terpakai transaksi keluar,
     * hapus batch tersebut, dan pulihkan display HPP cabang ke batch masuk sebelumnya.
     */
    public function execute(
        string $sourceType,
        int $sourceId,
        ?int $branchId = null,
        bool $updatePricingTiers = false,
        string $consumedErrorMessage = 'Batch stok dari transaksi ini sudah terpakai oleh transaksi keluar (penjualan/transfer) sehingga tidak dapat dibatalkan.',
    ): void {
        $query = InventoryFifoLayer::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId);

        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        }

        $layers = $query->lockForUpdate()->get();
        if ($layers->isEmpty()) {
            return;
        }

        foreach ($layers as $layer) {
            if ((int) $layer->qty_remaining < (int) $layer->qty_initial || $layer->allocations()->exists()) {
                throw new InvalidArgumentException($consumedErrorMessage);
            }
        }

        $affectedPairs = $layers->map(fn (InventoryFifoLayer $l) => [
            'branch_id' => (int) $l->branch_id,
            'product_variant_id' => (int) $l->product_variant_id,
        ])->unique(fn (array $pair) => "{$pair['branch_id']}:{$pair['product_variant_id']}")->values();

        InventoryFifoLayer::whereIn('id', $layers->pluck('id')->all())->delete();

        foreach ($affectedPairs as $pair) {
            $previousLayer = InventoryFifoLayer::query()
                ->where('branch_id', $pair['branch_id'])
                ->where('product_variant_id', $pair['product_variant_id'])
                ->orderByDesc('received_at')
                ->orderByDesc('id')
                ->first();

            $this->syncBranchDisplayHpp->execute(
                branchId: $pair['branch_id'],
                variantId: $pair['product_variant_id'],
                unitCost: $previousLayer ? (int) $previousLayer->unit_cost : 0,
                updatePricingTiers: $updatePricingTiers,
                forceZero: $previousLayer === null,
            );
        }
    }
}

