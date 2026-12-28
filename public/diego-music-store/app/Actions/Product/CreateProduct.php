<?php

namespace App\Actions\Product;

use App\Helpers\BranchHelper;
use App\Helpers\PricingTierHelper;
use App\Helpers\ProductHelper;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductTierPrice;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductBundle;
use App\Models\User;
use App\Notifications\NewProductNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CreateProduct
{
    /**
     * Execute the action to create a product.
     *
     * @param  array<string, mixed>  $data
     * @return Product
     */
    public function execute(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            // 1. Create the Product
            $product = Product::create([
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
            $targetBranchId = $this->resolveTargetBranchId($data);
            $createdVariants = [];
            $variantAllowManualDiscount = [];

            // 2. If it's physical with variants, save each variant
            if ($product->isPhysical() && $hasVariants && !empty($data['variants'])) {
                foreach ($data['variants'] as $variantData) {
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
                    $createdVariants[] = $variant;
                    $variantAllowManualDiscount[$variant->id] = array_key_exists('allow_manual_discount', $variantData)
                        ? (bool) $variantData['allow_manual_discount']
                        : true;

                    // Save tier prices (manual + automatic modes + manual override flag)
                    PricingTierHelper::syncVariantTierPrices(
                        variant: $variant,
                        inputTierPrices: $variantData['tier_prices'] ?? [],
                        inputOverrides: $variantData['tier_price_overrides'] ?? [],
                        basePrice: (int) ($variantData['price'] ?? 0),
                        hpp: $product->isService() ? 0 : (int) ($variantData['hpp'] ?? ($variantData['cost_price'] ?? 0)),
                        branchId: $targetBranchId,
                        deleteUnsetManualRows: false,
                    );

                    // Save branch prices
                    if (!empty($variantData['branch_prices'])) {
                        foreach ($variantData['branch_prices'] as $branchId => $price) {
                            if ($price !== null && $price !== '') {
                                ProductBranchPrice::create([
                                    'product_variant_id' => $variant->id,
                                    'branch_id' => $branchId,
                                    'price' => $price,
                                ]);
                            }
                        }
                    }


                }
            } else {
                // 3. Create a single default variant
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => filled($data['sku'] ?? null)
                        ? trim((string) $data['sku'])
                        : ProductHelper::generateUniqueSku(),
                    'barcode' => $data['barcode'] ?? null,
                    'name' => null, // Default variant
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
                $createdVariants[] = $variant;
                $variantAllowManualDiscount[$variant->id] = array_key_exists('allow_manual_discount', $data)
                    ? (bool) $data['allow_manual_discount']
                    : true;

                // Save tier prices (manual + automatic modes + manual override flag)
                PricingTierHelper::syncVariantTierPrices(
                    variant: $variant,
                    inputTierPrices: $data['tier_prices'] ?? [],
                    inputOverrides: $data['tier_price_overrides'] ?? [],
                    basePrice: (int) ($data['price'] ?? 0),
                    hpp: $product->isService() ? (int) ($data['hpp'] ?? 0) : (int) ($data['hpp'] ?? ($data['cost_price'] ?? 0)),
                    branchId: $targetBranchId,
                    deleteUnsetManualRows: false,
                );

                // Save branch prices
                if (!empty($data['branch_prices'])) {
                    foreach ($data['branch_prices'] as $branchId => $price) {
                        if ($price !== null && $price !== '') {
                            ProductBranchPrice::create([
                                'product_variant_id' => $variant->id,
                                'branch_id' => $branchId,
                                'price' => $price,
                            ]);
                        }
                    }
                }



                // Save bundle components (only if bundle)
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

            // Strict per-branch catalog isolation: register all newly created variants (including services with stock=0) only in the target branch.
            if ($targetBranchId !== null) {
                foreach ($createdVariants as $createdVariant) {
                    $resolvedHpp = $product->isService() ? 0 : ($createdVariant->hpp ?: $createdVariant->cost_price ?: 0);

                    ProductBranchStock::firstOrCreate(
                        [
                            'product_variant_id' => $createdVariant->id,
                            'branch_id' => $targetBranchId,
                        ],
                        [
                            'stock' => 0,
                            'hpp' => $resolvedHpp,
                            'branch_sku' => $createdVariant->sku,
                            'branch_product_name' => $product->name,
                        ]
                    );

                    ProductBranchPrice::updateOrCreate(
                        [
                            'product_variant_id' => $createdVariant->id,
                            'branch_id' => $targetBranchId,
                        ],
                        [
                            'price' => (int) ($createdVariant->price ?? 0),
                            'cost_price' => (int) ($createdVariant->cost_price ?? 0),
                            'hpp' => (int) $resolvedHpp,
                            'discount_value' => (float) ($createdVariant->discount_value ?? 0),
                            'discount_type' => $createdVariant->discount_type ?: 'fixed',
                            'tax_value' => (float) ($createdVariant->tax_value ?? 0),
                            'tax_type' => $createdVariant->tax_type ?: 'percent',
                            'allow_manual_discount' => $variantAllowManualDiscount[$createdVariant->id] ?? true,
                        ]
                    );
                }
            }

            // Send notification to active users
            $users = User::where('is_active', true)->get();
            Notification::send($users, new NewProductNotification($product));

            return $product;
        });
    }

    protected function resolveTargetBranchId(array $data): ?int
    {
        if (!empty($data['branch_id'])) {
            return (int) $data['branch_id'];
        }

        if (auth()->check()) {
            try {
                return BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                // Fallback below when user has no active branch context
            }
        }

        $defaultBranchId = Branch::query()->where('is_active', true)->value('id');

        return $defaultBranchId ? (int) $defaultBranchId : null;
    }
}
