<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pricing_tiers', 'pricing_mode')) {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->string('pricing_mode', 40)
                    ->default('manual')
                    ->after('price_follows_hpp');
            });
        }

        if (! Schema::hasColumn('pricing_tiers', 'percentage_markup')) {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->decimal('percentage_markup', 8, 2)
                    ->nullable()
                    ->default(0)
                    ->after('pricing_mode');
            });
        }

        if (! Schema::hasColumn('product_tier_prices', 'is_manual_override')) {
            Schema::table('product_tier_prices', function (Blueprint $table) {
                $table->boolean('is_manual_override')
                    ->default(false)
                    ->after('price');
            });
        }

        // Backfill existing records cleanly
        DB::table('pricing_tiers')
            ->where('price_follows_hpp', true)
            ->update(['pricing_mode' => 'follow_hpp']);

        DB::table('pricing_tiers')
            ->where(function ($q) {
                $q->whereNull('pricing_mode')->orWhere('pricing_mode', '');
            })
            ->update(['pricing_mode' => 'manual']);

        DB::table('pricing_tiers')
            ->whereNull('percentage_markup')
            ->update(['percentage_markup' => 0]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_tier_prices', 'is_manual_override')) {
            Schema::table('product_tier_prices', function (Blueprint $table) {
                $table->dropColumn('is_manual_override');
            });
        }

        if (Schema::hasColumn('pricing_tiers', 'percentage_markup')) {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->dropColumn('percentage_markup');
            });
        }

        if (Schema::hasColumn('pricing_tiers', 'pricing_mode')) {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->dropColumn('pricing_mode');
            });
        }
    }
};

