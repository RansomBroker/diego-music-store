<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_orders') && ! Schema::hasColumn('purchase_orders', 'shipping_receipt_no')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->string('shipping_receipt_no', 100)->nullable()->after('shipping_carrier_name')->index();
            });
        }

        if (Schema::hasTable('purchase_transactions') && ! Schema::hasColumn('purchase_transactions', 'shipping_receipt_no')) {
            Schema::table('purchase_transactions', function (Blueprint $table) {
                $table->string('shipping_receipt_no', 100)->nullable()->after('shipping_carrier_name')->index();
            });
        }

        if (Schema::hasTable('supplier_payment_items')) {
            Schema::table('supplier_payment_items', function (Blueprint $table) {
                if (! Schema::hasColumn('supplier_payment_items', 'adjustment_amount')) {
                    $table->bigInteger('adjustment_amount')->default(0)->after('amount_paid');
                }
                if (! Schema::hasColumn('supplier_payment_items', 'is_final_settlement')) {
                    $table->boolean('is_final_settlement')->default(false)->after('adjustment_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_payment_items')) {
            Schema::table('supplier_payment_items', function (Blueprint $table) {
                if (Schema::hasColumn('supplier_payment_items', 'is_final_settlement')) {
                    $table->dropColumn('is_final_settlement');
                }
                if (Schema::hasColumn('supplier_payment_items', 'adjustment_amount')) {
                    $table->dropColumn('adjustment_amount');
                }
            });
        }

        if (Schema::hasTable('purchase_transactions') && Schema::hasColumn('purchase_transactions', 'shipping_receipt_no')) {
            Schema::table('purchase_transactions', function (Blueprint $table) {
                $table->dropIndex(['shipping_receipt_no']);
                $table->dropColumn('shipping_receipt_no');
            });
        }

        if (Schema::hasTable('purchase_orders') && Schema::hasColumn('purchase_orders', 'shipping_receipt_no')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropIndex(['shipping_receipt_no']);
                $table->dropColumn('shipping_receipt_no');
            });
        }
    }
};

