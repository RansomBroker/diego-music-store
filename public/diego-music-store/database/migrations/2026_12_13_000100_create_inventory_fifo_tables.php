<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_fifo_layers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedInteger('qty_initial');
            $table->unsignedInteger('qty_remaining');
            $table->bigInteger('unit_cost')->default(0);
            $table->timestamp('received_at')->useCurrent();
            $table->string('source_type', 64);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(
                ['branch_id', 'product_variant_id', 'qty_remaining', 'received_at', 'id'],
                'fifo_layers_consume_idx'
            );
            $table->index(['source_type', 'source_id'], 'fifo_layers_source_idx');
            $table->index(['branch_id', 'product_variant_id', 'received_at', 'id'], 'fifo_layers_latest_idx');
        });

        Schema::create('stock_movement_fifo_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_movement_id')->constrained('stock_movements')->cascadeOnDelete();
            $table->foreignId('fifo_layer_id')->constrained('inventory_fifo_layers')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->bigInteger('unit_cost')->default(0);
            $table->bigInteger('total_cost')->default(0);
            $table->timestamps();

            $table->index(['stock_movement_id'], 'fifo_alloc_movement_idx');
            $table->index(['fifo_layer_id'], 'fifo_alloc_layer_idx');
        });

        Schema::table('sale_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('sale_items', 'unit_hpp')) {
                $table->bigInteger('unit_hpp')->default(0)->after('total_price');
            }
            if (! Schema::hasColumn('sale_items', 'cogs_total')) {
                $table->bigInteger('cogs_total')->default(0)->after('unit_hpp');
            }
        });

        Schema::table('sales_invoice_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('sales_invoice_items', 'unit_hpp')) {
                $table->bigInteger('unit_hpp')->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('sales_invoice_items', 'cogs_total')) {
                $table->bigInteger('cogs_total')->default(0)->after('unit_hpp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_items', function (Blueprint $table): void {
            $cols = array_filter(['unit_hpp', 'cogs_total'], fn (string $c) => Schema::hasColumn('sales_invoice_items', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('sale_items', function (Blueprint $table): void {
            $cols = array_filter(['unit_hpp', 'cogs_total'], fn (string $c) => Schema::hasColumn('sale_items', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('stock_movement_fifo_allocations');
        Schema::dropIfExists('inventory_fifo_layers');
    }
};

