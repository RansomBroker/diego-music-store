<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_transfer_items', 'resolved_destination_variant_id')) {
                $table->unsignedBigInteger('resolved_destination_variant_id')->nullable()->after('resolved_branch_sku');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            if (Schema::hasColumn('stock_transfer_items', 'resolved_destination_variant_id')) {
                $table->dropColumn('resolved_destination_variant_id');
            }
        });
    }
};

