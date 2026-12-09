<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pricing_tiers') || ! Schema::hasColumn('pricing_tiers', 'pricing_mode')) {
            return;
        }

        DB::table('pricing_tiers')
            ->where('pricing_mode', 'follow_base_price')
            ->update([
                'pricing_mode' => 'follow_hpp',
                'price_follows_hpp' => true,
            ]);
    }

    public function down(): void
    {
        // Intentional no-op: follow_base_price mode has been consolidated into follow_hpp
    }
};

