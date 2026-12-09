<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opname_presets', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_opname_presets', 'categories')) {
                $table->json('categories')->nullable()->after('description');
            }
        });

        Schema::table('stock_opname_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_opname_assignments', 'categories')) {
                $table->json('categories')->nullable()->after('stock_opname_preset_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_opname_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('stock_opname_assignments', 'categories')) {
                $table->dropColumn('categories');
            }
        });

        Schema::table('stock_opname_presets', function (Blueprint $table) {
            if (Schema::hasColumn('stock_opname_presets', 'categories')) {
                $table->dropColumn('categories');
            }
        });
    }
};

