<?php

namespace App\Actions\Inventory;

use App\Helpers\PricingTierHelper;
use App\Models\PricingTier;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;

class SyncBranchDisplayHpp
{
    /**
     * Sinkronkan display HPP cabang (ProductBranchStock, ProductBranchPrice, dan ProductVariant non-shared)
     * menggunakan harga batch masuk terbaru tanpa membocorkan perubahan ke cabang lain.
     */
    public function execute(
        int $branchId,
        int $variantId,
        int $unitCost,
        bool $updatePricingTiers = false,
        bool $forceZero = false
    ): int {
        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant) {
            return max(0, $unitCost);
        }

        $isService = (bool) ($variant->product?->isService() ?? false);
        if ($isService) {
            $unitCost = 0;
            $forceZero = true;
        }

        $stock = ProductBranchStock::where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->first();

        $existingPrice = ProductBranchPrice::where('product_variant_id', $variantId)
            ->where('branch_id', $branchId)
            ->first();

        $currentDisplayHpp = (int) ($existingPrice?->hpp ?: ($stock?->hpp ?? 0));
        $resolvedHpp = ($unitCost > 0 || $forceZero)
            ? max(0, $unitCost)
            : max(0, $currentDisplayHpp);

        if ($stock && (int) $stock->hpp !== $resolvedHpp) {
            $stock->update(['hpp' => $resolvedHpp]);
        }

        ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $variantId,
                'branch_id' => $branchId,
            ],
            [
                'price' => $existingPrice ? (int) $existingPrice->price : (int) $variant->price,
                'cost_price' => $existingPrice ? (int) $existingPrice->cost_price : (int) $variant->cost_price,
                'hpp' => $resolvedHpp,
                'discount_value' => $existingPrice ? (float) $existingPrice->discount_value : (float) $variant->discount_value,
                'discount_type' => $existingPrice?->discount_type ?: ($variant->discount_type ?: 'fixed'),
                'tax_value' => $existingPrice ? (float) $existingPrice->tax_value : (float) $variant->tax_value,
                'tax_type' => $existingPrice?->tax_type ?: ($variant->tax_type ?: 'percent'),
            ]
        );

        $isSharedWithOtherBranch = ProductBranchStock::where('product_variant_id', $variantId)
            ->where('branch_id', '!=', $branchId)
            ->exists()
            || ProductBranchPrice::where('product_variant_id', $variantId)
                ->where('branch_id', '!=', $branchId)
                ->exists();

        if (! $isSharedWithOtherBranch && (int) $variant->hpp !== $resolvedHpp) {
            $variant->update(['hpp' => $resolvedHpp]);
        }

        if ($updatePricingTiers && ! $isService) {
            $basePrice = $existingPrice ? (int) $existingPrice->price : (int) $variant->price;
            $this->syncFollowingTiers($branchId, $variantId, $basePrice, $resolvedHpp);
        }

        return $resolvedHpp;
    }

    private function syncFollowingTiers(int $branchId, int $variantId, int $basePrice, int $hpp): void
    {
        $followingTiers = PricingTier::query()
            ->forBranch($branchId)
            ->where(function ($q): void {
                $q->where('pricing_mode', PricingTier::MODE_FOLLOW_HPP)
                    ->orWhere('pricing_mode', PricingTier::MODE_BASE_PRICE_PERCENTAGE)
                    ->orWhere('price_follows_hpp', true);
            })
            ->get();

        foreach ($followingTiers as $tier) {
            $tierPrice = ProductTierPrice::firstOrCreate(
                [
                    'product_variant_id' => $variantId,
                    'pricing_tier_id' => $tier->id,
                ],
                [
                    'price' => 0,
                    'is_manual_override' => false,
                ]
            );

            if ($tier->isBasePricePercentageMode()) {
                if (! $tierPrice->is_manual_override) {
                    $tierPrice->update([
                        'price' => PricingTierHelper::calculatePrice($tier, $basePrice, $hpp),
                        'is_manual_override' => false,
                    ]);
                }
            } else {
                $tierPrice->update([
                    'price' => $hpp,
                    'is_manual_override' => false,
                ]);
            }
        }
    }
}

