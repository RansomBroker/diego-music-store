<?php

namespace App\Actions\Product;

use App\Helpers\BranchHelper;
use App\Helpers\PricingTierHelper;
use App\Models\PricingTier;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateProductVariantTierPrices
{
    /**
     * Perbarui harga jual Pricing Tiers untuk satu varian produk pada cabang target.
     * Pricing tier dengan flag censor_prices = true secara ketat diabaikan/tidak dapat diubah dari aksi ini.
     *
     * @param  int  $productVariantId
     * @param  array<int, array{pricing_tier_id?: int|string, new_price?: int|float|string}>  $tierPrices
     * @param  int|null  $branchId
     */
    public function execute(int $productVariantId, array $tierPrices, ?int $branchId = null): ProductVariant
    {
        $variant = ProductVariant::find($productVariantId);
        if (! $variant) {
            throw new InvalidArgumentException('Varian produk tidak ditemukan.');
        }

        if ($branchId === null && auth()->check()) {
            try {
                $branchId = BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $branchId = null;
            }
        }

        $allowedTiers = PricingTier::query()
            ->when($branchId, fn ($q) => $q->forBranch($branchId))
            ->where('censor_prices', false)
            ->get()
            ->keyBy('id');

        $basePrice = $branchId ? $variant->priceForBranch($branchId) : (int) $variant->price;
        $hpp = $branchId ? $variant->hppForBranch($branchId) : (int) $variant->hpp;

        return DB::transaction(function () use ($variant, $tierPrices, $allowedTiers, $basePrice, $hpp): ProductVariant {
            foreach ($tierPrices as $row) {
                $tierId = isset($row['pricing_tier_id']) ? (int) $row['pricing_tier_id'] : 0;
                $tier = $tierId > 0 ? $allowedTiers->get($tierId) : null;
                if (! $tier) {
                    continue;
                }

                $newPrice = max(0, (int) round(\App\Helpers\FormatHelper::parseRupiah($row['new_price'] ?? 0)));
                $isOverride = $tier->isBasePricePercentageMode()
                    && $newPrice !== PricingTierHelper::calculatePrice($tier, $basePrice, $hpp);

                ProductTierPrice::updateOrCreate(
                    [
                        'product_variant_id' => $variant->id,
                        'pricing_tier_id' => $tierId,
                    ],
                    [
                        'price' => $newPrice,
                        'is_manual_override' => $isOverride,
                    ]
                );
            }

            return $variant->fresh(['tierPrices']);
        });
    }
}

