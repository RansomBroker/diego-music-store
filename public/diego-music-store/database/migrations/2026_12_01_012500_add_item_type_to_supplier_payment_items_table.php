<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('supplier_payment_items', 'item_type')) {
            Schema::table('supplier_payment_items', function (Blueprint $table) {
                $table->string('item_type', 20)->default('purchase')->after('purchase_transaction_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('supplier_payment_items', 'item_type')) {
            Schema::table('supplier_payment_items', function (Blueprint $table) {
                $table->dropColumn('item_type');
            });
        }
    }
};

