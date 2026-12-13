<?php

use App\Actions\Inventory\ReplayInventoryFifoLayers;
use App\Models\StockMovement;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (StockMovement::query()->exists()) {
            app(ReplayInventoryFifoLayers::class)->execute(reconcileJournals: true);
        }
    }

    public function down(): void
    {
        // Schema rollback handled by 2026_12_13_000100_create_inventory_fifo_tables
    }
};

