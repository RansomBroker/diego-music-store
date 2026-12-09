<?php

namespace App\Actions\Product;

use App\Helpers\BranchHelper;
use App\Helpers\ProductHelper;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductBundle;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class DuplicateProduct
{
    /**
     * Duplicate a product, its variants, branch stock link, and all related pricing details.
     *
     * @param  Product  $product
     * @param  int|null  $branchId
     * @return Product
     */
    public function execute(Product $product, ?int $branchId = null, ?string $customName = null): Product
    {
        return DB::transaction(function () use ($product, $branchId, $customName) {
            $targetBranchId = $branchId;
            if (! $targetBranchId && auth()->check()) {
                try {
                    $targetBranchId = BranchHelper::getActiveBranchId();
                } catch (\Throwable $e) {
                    $targetBranchId = null;
                }
            }

            $resolvedName = trim((string) ($customName ?? ''));
            if ($resolvedName === '') {
                $resolvedName = $product->name . ' - Copy';
            }

            // 1. Replicate parent product (starts inactive until reviewed/activated)
            $newProduct = $product->replicate();
            $newProduct->name = $resolvedName;
            $newProduct->is_active = false;
            $newProduct->save();

            // 2. Replicate variants and their relations
            $product->loadMissing(['variants.tierPrices', 'variants.branchPrices']);

            foreach ($product->variants as $variant) {
                $variantBranchId = $targetBranchId
                    ?? ProductBranchStock::where('product_variant_id', $variant->id)->value('branch_id');

                $newSku = ProductHelper::generateUniqueSku(null, $variantBranchId ? (int) $variantBranchId : null);

                $newVariant = $variant->replicate();
                $newVariant->product_id = $newProduct->id;
                $newVariant->sku = $newSku;
                $newVariant->barcode = ProductHelper::generateUniqueBarcode();
                $newVariant->is_active = false;
                $newVariant->save();

                // Ensure strict per-branch catalog visibility by creating branch stock for the active branch
                if ($variantBranchId) {
                    $sourceBranchStock = ProductBranchStock::where('product_variant_id', $variant->id)
                        ->where('branch_id', $variantBranchId)
                        ->first();

                    ProductBranchStock::create([
                        'product_variant_id' => $newVariant->id,
                        'branch_id' => (int) $variantBranchId,
                        'branch_sku' => $newSku,
                        'branch_product_name' => $newProduct->name,
                        'stock' => 0,
                        'hpp' => (int) ($sourceBranchStock?->hpp ?? $variant->hpp ?? $variant->cost_price ?? 0),
                    ]);
                }

                // Replicate tier prices
                foreach ($variant->tierPrices as $tierPrice) {
                    $newTierPrice = $tierPrice->replicate();
                    $newTierPrice->product_variant_id = $newVariant->id;
                    $newTierPrice->save();
                }

                // Replicate branch prices (scoped to target branch if set)
                $branchPrices = $variantBranchId
                    ? $variant->branchPrices->where('branch_id', (int) $variantBranchId)
                    : $variant->branchPrices;

                foreach ($branchPrices as $branchPrice) {
                    $newBranchPrice = $branchPrice->replicate();
                    $newBranchPrice->product_variant_id = $newVariant->id;
                    $newBranchPrice->save();
                }

                // Replicate bundle components if parent variant
                foreach (ProductBundle::where('parent_variant_id', $variant->id)->get() as $bundleItem) {
                    $newBundleItem = $bundleItem->replicate();
                    $newBundleItem->parent_variant_id = $newVariant->id;
                    $newBundleItem->save();
                }
            }

            return $newProduct;
        });
    }
}
