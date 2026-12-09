<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_transaction_details', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_transaction_details', 'selling_price')) {
                $table->unsignedBigInteger('selling_price')->nullable()->after('price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_transaction_details', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_transaction_details', 'selling_price')) {
                $table->dropColumn('selling_price');
            }
        });
    }
};

