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
        if (! Schema::hasColumn('pricing_tiers', 'branch_id')) {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('branches')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('sales', 'pricing_tier_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('pricing_tier_id')
                    ->nullable()
                    ->after('sale_category_id')
                    ->constrained('pricing_tiers')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('sale_items', 'pricing_tier_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->foreignId('pricing_tier_id')
                    ->nullable()
                    ->after('sales_rep_id')
                    ->constrained('pricing_tiers')
                    ->nullOnDelete();
            });
        }

        $this->backfillPricingTiersPerBranch();

        // Add per-branch unique constraint on (branch_id, name) if not already present
        try {
            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->unique(['branch_id', 'name'], 'pricing_tiers_branch_name_unique');
            });
        } catch (\Throwable) {
            // Unique index already exists
        }
    }

    /**
     * Safely isolate existing global pricing_tiers per branch and backfill product_tier_prices & customers.
     */
    protected function backfillPricingTiersPerBranch(): void
    {
        if (! Schema::hasTable('branches') || ! Schema::hasTable('pricing_tiers')) {
            return;
        }

        $branches = DB::table('branches')->orderBy('id')->get(['id']);
        if ($branches->isEmpty()) {
            return;
        }

        $primaryBranchId = (int) $branches->first()->id;
        $now = now();

        // Assign any legacy global tiers (branch_id IS NULL) to the primary branch
        DB::table('pricing_tiers')
            ->whereNull('branch_id')
            ->update(['branch_id' => $primaryBranchId, 'updated_at' => $now]);

        $primaryTiers = DB::table('pricing_tiers')
            ->where('branch_id', $primaryBranchId)
            ->orderBy('id')
            ->get();

        if ($primaryTiers->isEmpty()) {
            return;
        }

        $otherBranches = $branches->slice(1);
        foreach ($otherBranches as $otherBranch) {
            $targetBranchId = (int) $otherBranch->id;
            $tierIdMap = [];

            foreach ($primaryTiers as $tier) {
                $existing = DB::table('pricing_tiers')
                    ->where('branch_id', $targetBranchId)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $tier->name)])
                    ->first();

                if ($existing) {
                    $tierIdMap[(int) $tier->id] = (int) $existing->id;
                    continue;
                }

                $clonedId = DB::table('pricing_tiers')->insertGetId([
                    'branch_id' => $targetBranchId,
                    'name' => $tier->name,
                    'description' => $tier->description,
                    'price_follows_hpp' => (bool) ($tier->price_follows_hpp ?? false),
                    'censor_prices' => (bool) ($tier->censor_prices ?? false),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $tierIdMap[(int) $tier->id] = (int) $clonedId;
            }

            if ($tierIdMap === []) {
                continue;
            }

            // Backfill product_tier_prices for variants belonging to this branch
            if (Schema::hasTable('product_tier_prices')) {
                $branchVariantIds = collect();
                if (Schema::hasTable('product_branch_stocks')) {
                    $branchVariantIds = $branchVariantIds->merge(
                        DB::table('product_branch_stocks')
                            ->where('branch_id', $targetBranchId)
                            ->pluck('product_variant_id')
                    );
                }
                if (Schema::hasTable('product_branch_prices')) {
                    $branchVariantIds = $branchVariantIds->merge(
                        DB::table('product_branch_prices')
                            ->where('branch_id', $targetBranchId)
                            ->pluck('product_variant_id')
                    );
                }
                $branchVariantIds = $branchVariantIds->map(fn ($id) => (int) $id)->unique()->values()->all();

                if ($branchVariantIds !== []) {
                    $primaryTierIds = array_keys($tierIdMap);
                    $existingTierPrices = DB::table('product_tier_prices')
                        ->whereIn('product_variant_id', $branchVariantIds)
                        ->whereIn('pricing_tier_id', $primaryTierIds)
                        ->get();

                    foreach ($existingTierPrices->chunk(500) as $chunk) {
                        $insertPayload = [];
                        foreach ($chunk as $ptp) {
                            $mappedTierId = $tierIdMap[(int) $ptp->pricing_tier_id] ?? null;
                            if (! $mappedTierId) {
                                continue;
                            }
                            $exists = DB::table('product_tier_prices')
                                ->where('product_variant_id', $ptp->product_variant_id)
                                ->where('pricing_tier_id', $mappedTierId)
                                ->exists();
                            if (! $exists) {
                                $insertPayload[] = [
                                    'product_variant_id' => $ptp->product_variant_id,
                                    'pricing_tier_id' => $mappedTierId,
                                    'price' => $ptp->price,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                            }
                        }
                        if ($insertPayload !== []) {
                            DB::table('product_tier_prices')->insert($insertPayload);
                        }
                    }
                }
            }

            // Remap customers who have exclusively transacted in this target branch (and never in primary branch)
            if (Schema::hasTable('customers') && Schema::hasTable('sales')) {
                $primaryCustomerIds = DB::table('sales')
                    ->where('branch_id', $primaryBranchId)
                    ->whereNotNull('customer_id')
                    ->distinct()
                    ->pluck('customer_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $branchOnlyCustomers = DB::table('customers')
                    ->whereIn('pricing_tier_id', array_keys($tierIdMap))
                    ->whereIn('id', function ($q) use ($targetBranchId) {
                        $q->select('customer_id')
                            ->from('sales')
                            ->where('branch_id', $targetBranchId)
                            ->whereNotNull('customer_id');
                    })
                    ->when($primaryCustomerIds !== [], fn ($q) => $q->whereNotIn('id', $primaryCustomerIds))
                    ->get(['id', 'pricing_tier_id']);

                foreach ($branchOnlyCustomers as $cust) {
                    $newTierId = $tierIdMap[(int) $cust->pricing_tier_id] ?? null;
                    if ($newTierId) {
                        DB::table('customers')
                            ->where('id', $cust->id)
                            ->update(['pricing_tier_id' => $newTierId]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'pricing_tier_id')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pricing_tier_id');
            });
        }

        if (Schema::hasColumn('sales', 'pricing_tier_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pricing_tier_id');
            });
        }

        if (Schema::hasColumn('pricing_tiers', 'branch_id')) {
            try {
                Schema::table('pricing_tiers', function (Blueprint $table) {
                    $table->dropUnique('pricing_tiers_branch_name_unique');
                });
            } catch (\Throwable) {
                // Ignore if index does not exist
            }

            Schema::table('pricing_tiers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
    }
};

