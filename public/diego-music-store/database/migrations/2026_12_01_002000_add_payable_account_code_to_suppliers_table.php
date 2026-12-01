<?php

use App\Models\Supplier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('suppliers', 'payable_account_code')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->string('payable_account_code', 20)->nullable()->after('status');
            });
        }

        // Backfill existing VENDOR records to default Hutang Lain-Lain (211601001)
        DB::table('suppliers')
            ->whereRaw('UPPER(status) = ?', [Supplier::STATUS_VENDOR])
            ->whereNull('payable_account_code')
            ->update(['payable_account_code' => Supplier::PAYABLE_CODE_OTHER]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('suppliers', 'payable_account_code')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->dropColumn('payable_account_code');
            });
        }
    }
};

