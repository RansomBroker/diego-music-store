<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_branch_loyalties') && Schema::hasTable('loyalty_point_transactions')) {
            // Hapus record auto-backfill yang belum punya saldo poin dan belum punya transaksi poin
            $usedLoyaltyIds = DB::table('loyalty_point_transactions')
                ->pluck('customer_branch_loyalty_id')
                ->all();

            $deleteQuery = DB::table('customer_branch_loyalties')
                ->where('points_balance', '<=', 0);

            if ($usedLoyaltyIds !== []) {
                $deleteQuery->whereNotIn('id', $usedLoyaltyIds);
            }

            $deleteQuery->delete();

            // Pastikan seluruh sisa record (yang sudah memiliki saldo/histori) diset nonaktif secara default
            DB::table('customer_branch_loyalties')->update(['is_active' => false]);
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'is_loyalty_member')) {
            DB::table('customers')->update(['is_loyalty_member' => false]);
        }
    }

    public function down(): void
    {
        // Tidak memaksa mengaktifkan kembali seluruh customer secara otomatis.
    }
};

