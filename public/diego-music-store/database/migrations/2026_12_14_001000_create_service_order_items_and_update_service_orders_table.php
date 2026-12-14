<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_orders') && ! Schema::hasColumn('service_orders', 'technician_name')) {
            Schema::table('service_orders', function (Blueprint $table): void {
                $table->string('technician_name')->nullable()->after('technician_id');
            });
        }

        if (! Schema::hasTable('service_order_items')) {
            Schema::create('service_order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnDelete();
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('item_name');
                $table->integer('quantity')->default(1);
                $table->bigInteger('unit_price')->default(0);
                $table->bigInteger('discount_amount')->default(0);
                $table->bigInteger('subtotal')->default(0);
                $table->string('notes')->nullable();
                $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('technician_name')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_order_items')) {
            Schema::dropIfExists('service_order_items');
        }

        if (Schema::hasTable('service_orders') && Schema::hasColumn('service_orders', 'technician_name')) {
            Schema::table('service_orders', function (Blueprint $table): void {
                $table->dropColumn('technician_name');
            });
        }
    }
};

