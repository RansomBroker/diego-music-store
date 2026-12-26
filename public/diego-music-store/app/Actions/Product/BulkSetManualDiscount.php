<?php

namespace App\Actions\Product;

use App\Models\ProductBranchPrice;
use App\Models\ProductVariant;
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

                $updated++;
            }

            return $updated;
        });
    }
}

