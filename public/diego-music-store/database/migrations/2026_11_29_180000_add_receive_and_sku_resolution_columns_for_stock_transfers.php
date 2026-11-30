<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_branch_stocks', function (Blueprint $table) {
            if (! Schema::hasColumn('product_branch_stocks', 'branch_sku')) {
                $table->string('branch_sku', 64)->nullable()->after('branch_id')->index();
            }
            if (! Schema::hasColumn('product_branch_stocks', 'branch_product_name')) {
                $table->string('branch_product_name', 255)->nullable()->after('branch_sku');
            }
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_transfers', 'in_transit_at')) {
                $table->timestamp('in_transit_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('stock_transfers', 'received_by')) {
                $table->foreignId('received_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_transfer_items', 'qty_received')) {
                $table->integer('qty_received')->nullable()->after('qty');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'discrepancy_qty')) {
                $table->integer('discrepancy_qty')->default(0)->after('qty_received');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'discrepancy_status')) {
                $table->string('discrepancy_status', 32)->nullable()->after('discrepancy_qty');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'discrepancy_note')) {
                $table->string('discrepancy_note', 255)->nullable()->after('discrepancy_status');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'sku_rule_detected')) {
                $table->string('sku_rule_detected', 32)->nullable()->after('discrepancy_note');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'sku_resolution_action')) {
                $table->string('sku_resolution_action', 32)->nullable()->after('sku_rule_detected');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'resolved_branch_sku')) {
                $table->string('resolved_branch_sku', 64)->nullable()->after('sku_resolution_action');
            }
            if (! Schema::hasColumn('stock_transfer_items', 'resolution_note')) {
                $table->text('resolution_note')->nullable()->after('resolved_branch_sku');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $cols = [
                'qty_received',
                'discrepancy_qty',
                'discrepancy_status',
                'discrepancy_note',
                'sku_rule_detected',
                'sku_resolution_action',
                'resolved_branch_sku',
                'resolution_note',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('stock_transfer_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (Schema::hasColumn('stock_transfers', 'received_by')) {
                $table->dropConstrainedForeignId('received_by');
            }
            if (Schema::hasColumn('stock_transfers', 'in_transit_at')) {
                $table->dropColumn('in_transit_at');
            }
        });

        Schema::table('product_branch_stocks', function (Blueprint $table) {
            if (Schema::hasColumn('product_branch_stocks', 'branch_product_name')) {
                $table->dropColumn('branch_product_name');
            }
            if (Schema::hasColumn('product_branch_stocks', 'branch_sku')) {
                $table->dropColumn('branch_sku');
            }
        });
    }
};

