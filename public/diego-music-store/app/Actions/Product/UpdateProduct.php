<?php

namespace App\Actions\Product;

use App\Helpers\BranchHelper;
use App\Helpers\PricingTierHelper;
use App\Helpers\ProductHelper;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductBundle;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateProduct
{
    /**
     * Execute the action to update a product.
     *
     * @param  Product  $product
     * @param  array<string, mixed>  $data
     * @param  int|null  $branchId  Active branch context for isolated branch pricing.
     * @return Product
     */
    public function execute(Product $product, array $data, ?int $branchId = null): Product
    {
        $targetBranchId = $this->resolveTargetBranchId($data, $branchId);

        return DB::transaction(function () use ($product, $data, $targetBranchId) {
            $product->update([
                'name' => $data['name'],
                'type' => $data['type'],
                'unit_id' => $data['unit_id'] ?? null,
                'category' => $data['category'] ?? null,
                'brand' => $data['brand'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'description' => $data['description'] ?? null,
                'image_path' => $data['image_path'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'minimum_stock' => $data['minimum_stock'] ?? 0,
            ]);

            $hasVariants = filter_var($data['has_variants'] ?? false, FILTER_VALIDATE_BOOLEAN);

            // If physical with variants enabled
            if ($product->isPhysical() && $hasVariants && !empty($data['variants'])) {
                $formVariantIds = array_filter(array_column($data['variants'], 'id'));

                // Delete variants not in the form safely
                $variantsToDelete = $product->variants()->whereNotIn('id', $formVariantIds)->get();
                foreach ($variantsToDelete as $variantToDelete) {
                    try {
                        $variantToDelete->delete();
                    } catch (\Illuminate\Database\QueryException $e) {
                        if ($e->getCode() == '23000') {
                            $variantToDelete->update(['is_active' => false]);
                        } else {
                            throw $e;
                        }
                    }
                }

                foreach ($data['variants'] as $variantData) {
                    if (!empty($variantData['id'])) {
                        $variant = ProductVariant::find($variantData['id']);
                        $isShared = $targetBranchId !== null && $this->isVariantSharedWithOtherBranch($variant->id, $targetBranchId);

                        $variantUpdateData = [
                            'sku' => filled($variantData['sku'] ?? null)
                                ? trim((string) $variantData['sku'])
                                : ($variant?->sku ?: ProductHelper::generateUniqueSku()),
                            'barcode' => $variantData['barcode'] ?? null,
                            'name' => $variantData['name'],
                            'barcode_name' => filled($variantData['barcode_name'] ?? null)
                                ? mb_substr(trim((string) $variantData['barcode_name']), 0, 120)
                                : null,
                            'is_active' => true,
                        ];

                        // Only update global variant price columns when not shared with another branch.
                        if (! $isShared) {
                            $variantUpdateData['price'] = $variantData['price'] ?? 0;
                            $variantUpdateData['discount_value'] = $variantData['discount_value'] ?? 0;
                            $variantUpdateData['discount_type'] = $variantData['discount_type'] ?? 'fixed';
                            $variantUpdateData['tax_value'] = $variantData['tax_value'] ?? 0;
                            $variantUpdateData['tax_type'] = $variantData['tax_type'] ?? 'percent';
                            if (array_key_exists('cost_price', $variantData)) {
                                $variantUpdateData['cost_price'] = $variantData['cost_price'] ?? 0;
                            }
                            if (array_key_exists('hpp', $variantData)) {
                                $variantUpdateData['hpp'] = $variantData['hpp'] ?? ($variantData['cost_price'] ?? 0);
                            }
                        }
                        $variant->update($variantUpdateData);
                    } else {
                        $variant = ProductVariant::create([
                            'product_id' => $product->id,
                            'sku' => filled($variantData['sku'] ?? null)
                                ? trim((string) $variantData['sku'])
                                : ProductHelper::generateUniqueSku(),
                            'barcode' => $variantData['barcode'] ?? null,
                            'name' => $variantData['name'],
                            'barcode_name' => filled($variantData['barcode_name'] ?? null)
                                ? mb_substr(trim((string) $variantData['barcode_name']), 0, 120)
                                : null,
                            'price' => $variantData['price'] ?? 0,
                            'discount_value' => $variantData['discount_value'] ?? 0,
                            'discount_type' => $variantData['discount_type'] ?? 'fixed',
                            'tax_value' => $variantData['tax_value'] ?? 0,
                            'tax_type' => $variantData['tax_type'] ?? 'percent',
                            'cost_price' => $variantData['cost_price'] ?? 0,
                            'hpp' => $variantData['hpp'] ?? ($variantData['cost_price'] ?? 0),
                            'is_active' => true,
                        ]);
                    }

                    // Persist isolated branch pricing for the active branch
                    if ($targetBranchId !== null) {
                        $this->upsertBranchPricing($variant, $targetBranchId, $variantData, $product->isService());
                    }

                    // Sync Tier Prices (scoped to active branch, preserving manual override flags)
                    PricingTierHelper::syncVariantTierPrices(
                        variant: $variant,
                        inputTierPrices: $variantData['tier_prices'] ?? [],
                        inputOverrides: $variantData['tier_price_overrides'] ?? [],
                        basePrice: (int) ($variantData['price'] ?? $variant->priceForBranch($targetBranchId)),
                        hpp: $product->isService() ? (int) ($variantData['hpp'] ?? 0) : (int) ($variantData['hpp'] ?? $variant->hppForBranch($targetBranchId)),
                        branchId: $targetBranchId,
                        deleteUnsetManualRows: true,
                    );

                    // Upsert explicit Branch Prices without deleting other branches' prices
                    if (!empty($variantData['branch_prices'])) {
                        foreach ($variantData['branch_prices'] as $bpBranchId => $price) {
                            if ($price !== null && $price !== '') {
                                ProductBranchPrice::updateOrCreate(
                                    [
                                        'product_variant_id' => $variant->id,
                                        'branch_id' => (int) $bpBranchId,
                                    ],
                                    ['price' => (int) $price]
                                );
                            }
                        }
                    }
                }
            } else {
                // Single default variant or bundle/service
                $variants = $product->variants;
                $variant = $variants->first();

                // Delete other variants safely if any
                if ($variants->count() > 1) {
                    $variantsToDelete = $product->variants()->where('id', '!=', $variant->id)->get();
                    foreach ($variantsToDelete as $variantToDelete) {
                        try {
                            $variantToDelete->delete();
                        } catch (\Illuminate\Database\QueryException $e) {
                            if ($e->getCode() == '23000') {
                                $variantToDelete->update(['is_active' => false]);
                            } else {
                                throw $e;
                            }
                        }
                    }
                }

                if (!$variant) {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'sku' => filled($data['sku'] ?? null)
                            ? trim((string) $data['sku'])
                            : ProductHelper::generateUniqueSku(),
                        'barcode' => $data['barcode'] ?? null,
                        'name' => null,
                        'barcode_name' => filled($data['barcode_name'] ?? null)
                            ? mb_substr(trim((string) $data['barcode_name']), 0, 120)
                            : null,
                        'price' => $data['price'] ?? 0,
                        'discount_value' => $data['discount_value'] ?? 0,
                        'discount_type' => $data['discount_type'] ?? 'fixed',
                        'tax_value' => $data['tax_value'] ?? 0,
                        'tax_type' => $data['tax_type'] ?? 'percent',
                        'cost_price' => $data['cost_price'] ?? 0,
                        'hpp' => $data['hpp'] ?? ($data['cost_price'] ?? 0),
                        'is_active' => true,
                    ]);
                } else {
                    $isShared = $targetBranchId !== null && $this->isVariantSharedWithOtherBranch($variant->id, $targetBranchId);

                    $singleUpdateData = [
                        'sku' => filled($data['sku'] ?? null)
                            ? trim((string) $data['sku'])
                            : ($variant->sku ?: ProductHelper::generateUniqueSku()),
                        'barcode' => $data['barcode'] ?? null,
                        'name' => null, // ensure it's default
                        'barcode_name' => filled($data['barcode_name'] ?? null)
                            ? mb_substr(trim((string) $data['barcode_name']), 0, 120)
                            : null,
                        'is_active' => true,
                    ];

                    if (! $isShared) {
                        $singleUpdateData['price'] = $data['price'] ?? 0;
                        $singleUpdateData['discount_value'] = $data['discount_value'] ?? 0;
                        $singleUpdateData['discount_type'] = $data['discount_type'] ?? 'fixed';
                        $singleUpdateData['tax_value'] = $data['tax_value'] ?? 0;
                        $singleUpdateData['tax_type'] = $data['tax_type'] ?? 'percent';
                        if (array_key_exists('cost_price', $data)) {
                            $singleUpdateData['cost_price'] = $data['cost_price'] ?? 0;
                        }
                        if (array_key_exists('hpp', $data)) {
                            $singleUpdateData['hpp'] = $data['hpp'] ?? ($data['cost_price'] ?? 0);
                        }
                    }
                    $variant->update($singleUpdateData);
                }

                // Persist isolated branch pricing for the active branch
                if ($targetBranchId !== null) {
                    $this->upsertBranchPricing($variant, $targetBranchId, $data, $product->isService());
                }

                // Sync Tier Prices (scoped to active branch, preserving manual override flags)
                PricingTierHelper::syncVariantTierPrices(
                    variant: $variant,
                    inputTierPrices: $data['tier_prices'] ?? [],
                    inputOverrides: $data['tier_price_overrides'] ?? [],
                    basePrice: (int) ($data['price'] ?? $variant->priceForBranch($targetBranchId)),
                    hpp: $product->isService() ? (int) ($data['hpp'] ?? 0) : (int) ($data['hpp'] ?? $variant->hppForBranch($targetBranchId)),
                    branchId: $targetBranchId,
                    deleteUnsetManualRows: true,
                );

                // Upsert explicit Branch Prices without deleting other branches' prices
                if (!empty($data['branch_prices'])) {
                    foreach ($data['branch_prices'] as $bpBranchId => $price) {
                        if ($price !== null && $price !== '') {
                            ProductBranchPrice::updateOrCreate(
                                [
                                    'product_variant_id' => $variant->id,
                                    'branch_id' => (int) $bpBranchId,
                                ],
                                ['price' => (int) $price]
                            );
                        }
                    }
                }

                // Sync Bundle Components (only if bundle)
                ProductBundle::where('parent_variant_id', $variant->id)->delete();
                if ($product->isBundle() && !empty($data['bundle_items'])) {
                    foreach ($data['bundle_items'] as $item) {
                        if (!empty($item['child_variant_id'])) {
                            ProductBundle::create([
                                'parent_variant_id' => $variant->id,
                                'child_variant_id' => $item['child_variant_id'],
                                'quantity' => $item['quantity'] ?? 1,
                            ]);
                        }
                    }
                }
            }

            return $product;
        });
    }

    protected function resolveTargetBranchId(array $data, ?int $branchId = null): ?int
    {
        if ($branchId !== null && $branchId > 0) {
            return $branchId;
        }

        if (! empty($data['branch_id'])) {
            return (int) $data['branch_id'];
        }

        if (auth()->check()) {
            try {
                return BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    protected function isVariantSharedWithOtherBranch(int $variantId, int $branchId): bool
    {
        if (ProductBranchStock::where('product_variant_id', $variantId)->where('branch_id', '!=', $branchId)->exists()) {
            return true;
        }

        return ProductBranchPrice::where('product_variant_id', $variantId)->where('branch_id', '!=', $branchId)->exists();
    }

    protected function upsertBranchPricing(ProductVariant $variant, int $branchId, array $payload, bool $isService): void
    {
        $existing = ProductBranchPrice::where('product_variant_id', $variant->id)
            ->where('branch_id', $branchId)
            ->first();

        $updateData = [
            'price' => (int) ($payload['price'] ?? ($existing?->price ?? $variant->price ?? 0)),
            'discount_value' => (float) ($payload['discount_value'] ?? ($existing?->discount_value ?? $variant->discount_value ?? 0)),
            'discount_type' => $payload['discount_type'] ?? ($existing?->discount_type ?? $variant->discount_type ?: 'fixed'),
            'tax_value' => (float) ($payload['tax_value'] ?? ($existing?->tax_value ?? $variant->tax_value ?? 0)),
            'tax_type' => $payload['tax_type'] ?? ($existing?->tax_type ?? $variant->tax_type ?: 'percent'),
            'allow_manual_discount' => array_key_exists('allow_manual_discount', $payload)
                ? (bool) $payload['allow_manual_discount']
                : ($existing ? (bool) ($existing->allow_manual_discount ?? true) : true),
        ];

        if (array_key_exists('cost_price', $payload)) {
            $updateData['cost_price'] = (int) ($payload['cost_price'] ?? 0);
        } elseif ($existing) {
            $updateData['cost_price'] = (int) $existing->cost_price;
        } else {
            $updateData['cost_price'] = (int) ($variant->cost_price ?? 0);
        }

        if (array_key_exists('hpp', $payload)) {
            $updateData['hpp'] = $isService ? 0 : (int) ($payload['hpp'] ?? $updateData['cost_price']);
        } elseif ($existing) {
            $updateData['hpp'] = (int) $existing->hpp;
        } else {
            $updateData['hpp'] = $isService ? 0 : (int) ($variant->hpp ?: $updateData['cost_price']);
        }

        ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $variant->id,
                'branch_id' => $branchId,
            ],
            $updateData
        );

        if (! $isService && array_key_exists('hpp', $payload)) {
            ProductBranchStock::where('product_variant_id', $variant->id)
                ->where('branch_id', $branchId)
                ->update(['hpp' => $updateData['hpp']]);
        }
    }
}
