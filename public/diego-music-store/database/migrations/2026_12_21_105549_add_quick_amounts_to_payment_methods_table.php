<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->json('quick_amounts')->nullable()->after('is_default');
        });

        DB::table('payment_methods')
            ->whereRaw('LOWER(code) = ?', ['cash'])
            ->whereNull('quick_amounts')
            ->update(['quick_amounts' => json_encode([10000, 20000, 50000, 100000])]);
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('quick_amounts');
        });
    }
};
