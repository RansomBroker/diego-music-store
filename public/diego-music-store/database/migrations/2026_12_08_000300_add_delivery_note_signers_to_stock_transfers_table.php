<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_transfers', 'sj_manager_name')) {
                $table->string('sj_manager_name')->nullable()->after('cancelled_at');
            }
            if (! Schema::hasColumn('stock_transfers', 'sj_warehouse_name')) {
                $table->string('sj_warehouse_name')->nullable()->after('sj_manager_name');
            }
            if (! Schema::hasColumn('stock_transfers', 'sj_driver_name')) {
                $table->string('sj_driver_name')->nullable()->after('sj_warehouse_name');
            }
            if (! Schema::hasColumn('stock_transfers', 'sj_receiver_name')) {
                $table->string('sj_receiver_name')->nullable()->after('sj_driver_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            foreach (['sj_manager_name', 'sj_warehouse_name', 'sj_driver_name', 'sj_receiver_name'] as $col) {
                if (Schema::hasColumn('stock_transfers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

