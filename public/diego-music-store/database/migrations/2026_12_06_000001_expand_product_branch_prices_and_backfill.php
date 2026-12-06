<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_branch_prices', function (Blueprint $table) {
            if (! Schema::hasColumn('product_branch_prices', 'cost_price')) {
                $table->bigInteger('cost_price')->default(0)->after('price');
            }
            if (! Schema::hasColumn('product_branch_prices', 'hpp')) {
                $table->bigInteger('hpp')->default(0)->after('cost_price');
            }
            if (! Schema::hasColumn('product_branch_prices', 'discount_value')) {
                $table->decimal('discount_value', 15, 2)->default(0)->after('hpp');
            }
            if (! Schema::hasColumn('product_branch_prices', 'discount_type')) {
                $table->string('discount_type', 20)->default('fixed')->after('discount_value');
            }
            if (! Schema::hasColumn('product_branch_prices', 'tax_value')) {
                $table->decimal('tax_value', 15, 2)->default(0)->after('discount_type');
            }
            if (! Schema::hasColumn('product_branch_prices', 'tax_type')) {
                $table->string('tax_type', 20)->default('percent')->after('tax_value');
            }
        });

        // Safe zero-data-loss backfill for every existing (product_variant_id, branch_id) pair in product_branch_stocks.
        if (Schema::hasTable('product_branch_stocks') && Schema::hasTable('product_variants')) {
            $now = now();
            DB::table('product_branch_stocks as pbs')
                ->join('product_variants as pv', 'pv.id', '=', 'pbs.product_variant_id')
                ->select(
                    'pbs.product_variant_id',
                    'pbs.branch_id',
                    'pbs.hpp as branch_hpp',
                    'pv.price',
                    'pv.cost_price',
                    'pv.hpp as variant_hpp',
                    'pv.discount_value',
                    'pv.discount_type',
                    'pv.tax_value',
                    'pv.tax_type'
                )
                ->orderBy('pbs.id')
                ->chunk(500, function ($rows) use ($now) {
                    $payload = [];
                    foreach ($rows as $row) {
                        $resolvedHpp = ((int) ($row->branch_hpp ?? 0)) > 0
                            ? (int) $row->branch_hpp
                            : (int) ($row->variant_hpp ?? 0);

                        $payload[] = [
                            'product_variant_id' => $row->product_variant_id,
                            'branch_id' => $row->branch_id,
                            'price' => (int) ($row->price ?? 0),
                            'cost_price' => (int) ($row->cost_price ?? 0),
                            'hpp' => $resolvedHpp,
                            'discount_value' => (float) ($row->discount_value ?? 0),
                            'discount_type' => $row->discount_type ?: 'fixed',
                            'tax_value' => (float) ($row->tax_value ?? 0),
                            'tax_type' => $row->tax_type ?: 'percent',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($payload !== []) {
                        DB::table('product_branch_prices')->insertOrIgnore($payload);
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_branch_prices', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['cost_price', 'hpp', 'discount_value', 'discount_type', 'tax_value', 'tax_type'],
                fn (string $col) => Schema::hasColumn('product_branch_prices', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

