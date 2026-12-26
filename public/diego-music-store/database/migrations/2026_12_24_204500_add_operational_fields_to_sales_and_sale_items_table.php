<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'is_operational_only')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->boolean('is_operational_only')->default(false)->index()->after('status');
            });
        }

        if (Schema::hasTable('sale_items') && ! Schema::hasColumn('sale_items', 'operational_type')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->string('operational_type', 32)->nullable()->index()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_items') && Schema::hasColumn('sale_items', 'operational_type')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropIndex(['operational_type']);
                $table->dropColumn('operational_type');
            });
        }

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'is_operational_only')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropIndex(['is_operational_only']);
                $table->dropColumn('is_operational_only');
            });
        }
    }
};

