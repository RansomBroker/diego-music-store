<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_branch_prices') && ! Schema::hasColumn('product_branch_prices', 'allow_manual_discount')) {
            Schema::table('product_branch_prices', function (Blueprint $table) {
                $table->boolean('allow_manual_discount')->default(true)->after('tax_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_branch_prices') && Schema::hasColumn('product_branch_prices', 'allow_manual_discount')) {
            Schema::table('product_branch_prices', function (Blueprint $table) {
                $table->dropColumn('allow_manual_discount');
            });
        }
    }
};

