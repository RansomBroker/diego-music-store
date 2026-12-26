<?php

namespace App\Actions\Product;

use App\Models\ProductBranchPrice;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BulkSetManualDiscount
{
    /**
     * Set allow_manual_discount for the given product variants strictly within the target branch.
     *
     * @param  iterable<int, ProductVariant>  $variants
     */
    public function execute(iterable $variants, int $branchId, bool $allow = false): int
    {
        if ($branchId <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($variants, $branchId, $allow): int {
            $updated = 0;

            foreach ($variants as $variant) {
                if (! $variant instanceof ProductVariant) {
                    continue;
                }

                $this->applyForVariant($variant, $branchId, $allow);
                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Set allow_manual_discount for all product variants matched by the query strictly within the target branch.
     */
    public function executeForQuery(Builder $query, int $branchId, bool $allow = false): int
    {
        if ($branchId <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($query, $branchId, $allow): int {
            $updated = 0;

            (clone $query)
                ->reorder()
                ->chunkById(200, function ($variants) use ($branchId, $allow, &$updated): void {
                    foreach ($variants as $variant) {
                        if (! $variant instanceof ProductVariant) {
                            continue;
                        }

                        $this->applyForVariant($variant, $branchId, $allow);
                        $updated++;
                    }
                });

            return $updated;
        });
    }

    private function applyForVariant(ProductVariant $variant, int $branchId, bool $allow): void
    {
        $pricing = $variant->getBranchPricing($branchId);

        ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ],
            [
                'price' => (int) $pricing['price'],
                'cost_price' => (int) $pricing['cost_price'],
                'hpp' => (int) $pricing['hpp'],
                'discount_value' => (float) $pricing['discount_value'],
                'discount_type' => $pricing['discount_type'] ?: 'fixed',
                'tax_value' => (float) $pricing['tax_value'],
                'tax_type' => $pricing['tax_type'] ?: 'percent',
                'allow_manual_discount' => $allow,
            ]
        );
    }
}

