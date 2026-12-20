<?php

namespace App\Helpers;

use App\Models\PricingTier;
use App\Models\ProductVariant;

class PurchasePriceChangeHelper
{
    /**
     * Evaluate whether a Purchase Transaction item's Buy Price, Base Selling Price,
     * or draft Pricing Tier prices differ from the active branch's master prices.
     *
     * @param  array<string, mixed>  $item
     * @return array{
     *     has_changes: bool,
     *     buy_price_changed: bool,
     *     selling_price_changed: bool,
     *     tier_prices_changed: bool,
     *     changed_labels: array<int, string>,
     *     changed_tier_names: array<int, string>,
     *     message: string|null
     * }
     */
    public static function evaluateItem(array $item, ?int $branchId): array
    {
        $emptyResult = [
            'has_changes' => false,
            'buy_price_changed' => false,
            'selling_price_changed' => false,
            'tier_prices_changed' => false,
            'changed_labels' => [],
            'changed_tier_names' => [],
            'message' => null,
        ];

        $variantId = $item['product_variant_id'] ?? null;
        if (empty($variantId)) {
            return $emptyResult;
        }

        $variant = ProductVariant::find((int) $variantId);
        if (! $variant) {
            return $emptyResult;
        }

        $currentBuyPrice = (int) round(FormatHelper::parseRupiah($item['price'] ?? 0));
        $masterBuyPrice = (int) round($variant->costPriceForBranch($branchId));
        $buyPriceChanged = $currentBuyPrice !== $masterBuyPrice;

        $currentSellingPrice = (int) round(FormatHelper::parseRupiah($item['selling_price'] ?? 0));
        $masterSellingPrice = (int) round($variant->priceForBranch($branchId));
        $sellingPriceChanged = $currentSellingPrice !== $masterSellingPrice;

        $tierPricesChanged = false;
        $changedTierNames = [];

        $pendingTierPrices = $item['pending_tier_prices'] ?? [];
        if (! empty($pendingTierPrices) && is_array($pendingTierPrices)) {
            $allowedTiers = PricingTier::query()
                ->when($branchId, fn ($q) => $q->forBranch($branchId))
                ->where('censor_prices', false)
                ->get()
                ->keyBy('id');

            foreach ($pendingTierPrices as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $tierId = isset($row['pricing_tier_id']) ? (int) $row['pricing_tier_id'] : 0;
                $tier = $tierId > 0 ? $allowedTiers->get($tierId) : null;
                if (! $tier) {
                    continue;
                }

                $newTierPrice = max(0, (int) round(FormatHelper::parseRupiah($row['new_price'] ?? 0)));
                $masterTierPrice = (int) round($variant->priceForTier($tier->id, $branchId));

                if ($newTierPrice !== $masterTierPrice) {
                    $tierPricesChanged = true;
                    $changedTierNames[] = $tier->name;
                }
            }
        }

        $changedLabels = [];
        if ($buyPriceChanged) {
            $changedLabels[] = 'Harga Beli';
        }
        if ($sellingPriceChanged) {
            $changedLabels[] = 'Harga Jual Dasar';
        }
        if ($tierPricesChanged) {
            $changedLabels[] = 'Harga Pricing Tier (' . implode(', ', $changedTierNames) . ')';
        }

        $hasChanges = $changedLabels !== [];
        $message = $hasChanges
            ? implode(', ', $changedLabels) . ' berubah dari harga master cabang, tetapi "Update Master?" belum diaktifkan.'
            : null;

        return [
            'has_changes' => $hasChanges,
            'buy_price_changed' => $buyPriceChanged,
            'selling_price_changed' => $sellingPriceChanged,
            'tier_prices_changed' => $tierPricesChanged,
            'changed_labels' => $changedLabels,
            'changed_tier_names' => $changedTierNames,
            'message' => $message,
        ];
    }
}

