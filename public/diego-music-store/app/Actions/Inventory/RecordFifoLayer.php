<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\ProductBranchStock;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class RecordFifoLayer
{
    public function __construct(
        private readonly SyncBranchDisplayHpp $syncBranchDisplayHpp,
    ) {}

    /**
     * Pastikan stok awal cabang yang belum punya layer FIFO (mis. seeding langsung di test/legacy)
     * tercatat sebagai layer baseline sebelum mutasi baru masuk atau keluar.
     */
    public static function ensureBaselineLayer(
        int $branchId,
        int $variantId,
        ?int $expectedExistingStock,
        int $fallbackUnitCost = 0,
        DateTimeInterface|string|null $beforeTimestamp = null,
    ): void {
        if ($expectedExistingStock === null || $expectedExistingStock <= 0) {
            return;
        }

        $activeLayerQty = (int) InventoryFifoLayer::query()
            ->where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->where('qty_remaining', '>', 0)
            ->lockForUpdate()
            ->sum('qty_remaining');

        $missingQty = $expectedExistingStock - $activeLayerQty;
        if ($missingQty <= 0) {
            return;
        }

        $stock = ProductBranchStock::where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->first();

        $baselineCost = $fallbackUnitCost > 0
            ? $fallbackUnitCost
            : (int) ($stock?->hpp ?? 0);

        $anchorTime = $beforeTimestamp
            ? Carbon::parse($beforeTimestamp)->subSecond()
            : ($stock?->created_at ? Carbon::parse($stock->created_at) : now()->subSecond());

        InventoryFifoLayer::create([
            'branch_id' => $branchId,
            'product_variant_id' => $variantId,
            'qty_initial' => $missingQty,
            'qty_remaining' => $missingQty,
            'unit_cost' => max(0, $baselineCost),
            'received_at' => $anchorTime,
            'source_type' => 'BaselineStock',
            'source_id' => $stock?->id,
            'notes' => 'Auto-seeded baseline FIFO layer from existing branch stock',
        ]);
    }

    /**
     * Catat layer FIFO baru untuk mutasi stok masuk di cabang tertentu
     * dan perbarui display HPP cabang ke harga batch masuk terbaru.
     */
    public function execute(
        int $branchId,
        int $variantId,
        int $qty,
        int $unitCost,
        string $sourceType,
        ?int $sourceId = null,
        ?int $stockMovementId = null,
        DateTimeInterface|string|null $receivedAt = null,
        ?int $stockBeforeAdd = null,
        ?int $fallbackExistingHpp = null,
        bool $updatePricingTiers = false,
        ?string $notes = null,
    ): ?InventoryFifoLayer {
        if ($qty <= 0) {
            return null;
        }

        $resolvedTimestamp = $receivedAt ? Carbon::parse($receivedAt) : now();

        if ($stockBeforeAdd !== null && $stockBeforeAdd > 0) {
            self::ensureBaselineLayer(
                $branchId,
                $variantId,
                $stockBeforeAdd,
                (int) ($fallbackExistingHpp ?? 0),
                $resolvedTimestamp
            );
        }

        $layer = InventoryFifoLayer::create([
            'branch_id' => $branchId,
            'product_variant_id' => $variantId,
            'qty_initial' => $qty,
            'qty_remaining' => $qty,
            'unit_cost' => max(0, $unitCost),
            'received_at' => $resolvedTimestamp,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'stock_movement_id' => $stockMovementId,
            'notes' => $notes,
        ]);

        $this->syncBranchDisplayHpp->execute(
            branchId: $branchId,
            variantId: $variantId,
            unitCost: max(0, $unitCost),
            updatePricingTiers: $updatePricingTiers,
        );

        return $layer;
    }
}

