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
        if (! Schema::hasColumn('sale_categories', 'branch_id')) {
            Schema::table('sale_categories', function (Blueprint $table) {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('branches')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('sale_categories', 'show_in_sales_report_default')) {
            $afterColumn = Schema::hasColumn('sale_categories', 'is_default') ? 'is_default' : 'name';
            Schema::table('sale_categories', function (Blueprint $table) use ($afterColumn) {
                $table->boolean('show_in_sales_report_default')
                    ->default(false)
                    ->after($afterColumn);
            });
        }

        try {
            Schema::table('sale_categories', function (Blueprint $table) {
                $table->dropUnique('sale_categories_name_unique');
            });
        } catch (\Throwable) {
            try {
                Schema::table('sale_categories', function (Blueprint $table) {
                    $table->dropUnique(['name']);
                });
            } catch (\Throwable) {
                // Global unique constraint already removed or absent
            }
        }

        $this->backfillSaleCategoriesPerBranch();

        try {
            Schema::table('sale_categories', function (Blueprint $table) {
                $table->unique(['branch_id', 'name'], 'sale_categories_branch_name_unique');
            });
        } catch (\Throwable) {
            // Composite unique index already exists
        }
    }

    /**
     * Isolate existing global sale_categories per branch and remap relational references safely.
     */
    protected function backfillSaleCategoriesPerBranch(): void
    {
        if (! Schema::hasTable('branches') || ! Schema::hasTable('sale_categories')) {
            return;
        }

        $branches = DB::table('branches')->orderBy('id')->get(['id']);
        if ($branches->isEmpty()) {
            return;
        }

        $primaryBranchId = (int) (DB::table('branches')->where('is_active', true)->orderBy('id')->value('id') ?? $branches->first()->id);
        $now = now();

        DB::table('sale_categories')
            ->whereNull('branch_id')
            ->update(['branch_id' => $primaryBranchId, 'updated_at' => $now]);

        $primaryCategories = DB::table('sale_categories')
            ->where('branch_id', $primaryBranchId)
            ->orderBy('id')
            ->get();

        if ($primaryCategories->isEmpty()) {
            return;
        }

        $hasCensorColumn = Schema::hasColumn('sale_categories', 'censor_prices');
        $otherBranches = $branches->filter(fn ($b) => (int) $b->id !== $primaryBranchId);

        foreach ($otherBranches as $otherBranch) {
            $targetBranchId = (int) $otherBranch->id;
            $categoryIdMap = [];

            foreach ($primaryCategories as $category) {
                $existing = DB::table('sale_categories')
                    ->where('branch_id', $targetBranchId)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $category->name)])
                    ->first();

                if ($existing) {
                    $categoryIdMap[(int) $category->id] = (int) $existing->id;
                    continue;
                }

                $insertPayload = [
                    'branch_id' => $targetBranchId,
                    'name' => $category->name,
                    'prefix' => $category->prefix ?? null,
                    'start_alphabet' => $category->start_alphabet ?? 'A',
                    'end_alphabet' => $category->end_alphabet ?? 'Z',
                    'digit_length' => (int) ($category->digit_length ?? 4),
                    'is_default' => (bool) ($category->is_default ?? false),
                    'show_in_sales_report_default' => (bool) ($category->show_in_sales_report_default ?? false),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($hasCensorColumn) {
                    $insertPayload['censor_prices'] = (bool) ($category->censor_prices ?? false);
                }

                $clonedId = DB::table('sale_categories')->insertGetId($insertPayload);
                $categoryIdMap[(int) $category->id] = (int) $clonedId;
            }

            if ($categoryIdMap === []) {
                continue;
            }

            // Remap sales.sale_category_id for transactions in this branch
            if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'sale_category_id')) {
                foreach ($categoryIdMap as $oldId => $newId) {
                    DB::table('sales')
                        ->where('branch_id', $targetBranchId)
                        ->where('sale_category_id', $oldId)
                        ->update(['sale_category_id' => $newId]);
                }

                $branchCategoriesByName = DB::table('sale_categories')
                    ->where('branch_id', $targetBranchId)
                    ->get(['id', 'name']);

                foreach ($branchCategoriesByName as $bCat) {
                    DB::table('sales')
                        ->where('branch_id', $targetBranchId)
                        ->whereNull('sale_category_id')
                        ->whereRaw('LOWER(TRIM(sale_category)) = ?', [mb_strtolower(trim((string) $bCat->name))])
                        ->update(['sale_category_id' => (int) $bCat->id]);
                }
            }

            // Remap commission_schemes.target_sale_category_id scoped to this branch
            if (Schema::hasTable('commission_schemes') && Schema::hasColumn('commission_schemes', 'target_sale_category_id')) {
                foreach ($categoryIdMap as $oldId => $newId) {
                    DB::table('commission_schemes')
                        ->where('branch_id', $targetBranchId)
                        ->where('target_sale_category_id', $oldId)
                        ->update(['target_sale_category_id' => $newId]);
                }
            }

            // Remap customers who exclusively transacted in this branch
            if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'sale_category_id') && Schema::hasTable('sales')) {
                $primaryCustomerIds = DB::table('sales')
                    ->where('branch_id', $primaryBranchId)
                    ->whereNotNull('customer_id')
                    ->distinct()
                    ->pluck('customer_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $branchOnlyCustomers = DB::table('customers')
                    ->whereIn('sale_category_id', array_keys($categoryIdMap))
                    ->whereIn('id', function ($q) use ($targetBranchId) {
                        $q->select('customer_id')
                            ->from('sales')
                            ->where('branch_id', $targetBranchId)
                            ->whereNotNull('customer_id');
                    })
                    ->when($primaryCustomerIds !== [], fn ($q) => $q->whereNotIn('id', $primaryCustomerIds))
                    ->get(['id', 'sale_category_id']);

                foreach ($branchOnlyCustomers as $cust) {
                    $newCatId = $categoryIdMap[(int) $cust->sale_category_id] ?? null;
                    if ($newCatId) {
                        DB::table('customers')
                            ->where('id', $cust->id)
                            ->update(['sale_category_id' => $newCatId]);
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
        if (Schema::hasColumn('sale_categories', 'branch_id')) {
            try {
                Schema::table('sale_categories', function (Blueprint $table) {
                    $table->dropUnique('sale_categories_branch_name_unique');
                });
            } catch (\Throwable) {
                // Ignore if index does not exist
            }

            Schema::table('sale_categories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }

        if (Schema::hasColumn('sale_categories', 'show_in_sales_report_default')) {
            Schema::table('sale_categories', function (Blueprint $table) {
                $table->dropColumn('show_in_sales_report_default');
            });
        }

        try {
            Schema::table('sale_categories', function (Blueprint $table) {
                $table->unique('name', 'sale_categories_name_unique');
            });
        } catch (\Throwable) {
            // Ignore duplicate names on rollback if multiple branches already exist
        }
    }
};

