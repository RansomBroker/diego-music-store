<?php

namespace App\Actions\DiscountEvent;

use App\Helpers\FormatHelper;
use App\Models\DiscountEvent;
use App\Models\ProductVariant;

class CalculateVariantEventDiscount
{
    /**
     * Calculate effective branch static product discount for a given selling price.
     *
     * @param  array<string, mixed>  $branchPricing
     * @return array{
     *     has_discount: bool,
     *     discount_type: string,
     *     discount_value: float,
     *     discount_amount: int,
     *     net_price: int,
     *     badge_label: string
     * }
     */
    public static function calculateStaticDiscount(array $branchPricing, int $basePrice): array
    {
        $safeBasePrice = max(0, $basePrice);
        $rawValue = max(0.0, (float) ($branchPricing['discount_value'] ?? 0));
        $discountType = ($branchPricing['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';

        if ($safeBasePrice <= 0 || $rawValue <= 0.0) {
            return [
                'has_discount' => false,
                'discount_type' => $discountType,
                'discount_value' => 0.0,
                'discount_amount' => 0,
                'net_price' => $safeBasePrice,
                'badge_label' => '',
            ];
        }

        if ($discountType === 'percent') {
            $effectivePercent = min(100.0, $rawValue);
            $discountAmount = min($safeBasePrice, (int) round($safeBasePrice * ($effectivePercent / 100.0)));
            $percentStr = fmod($effectivePercent, 1.0) === 0.0
                ? (string) (int) $effectivePercent
                : rtrim(rtrim(number_format($effectivePercent, 2, ',', '.'), '0'), ',');
            $badgeLabel = "-{$percentStr}%";
            $normalizedValue = $effectivePercent;
        } else {
            $discountAmount = min($safeBasePrice, (int) round($rawValue));
            $badgeLabel = '-' . FormatHelper::rupiah($discountAmount);
            $normalizedValue = $rawValue;
        }

        $hasDiscount = $discountAmount > 0;
        $netPrice = max(0, $safeBasePrice - $discountAmount);

        return [
            'has_discount' => $hasDiscount,
            'discount_type' => $discountType,
            'discount_value' => $hasDiscount ? $normalizedValue : 0.0,
            'discount_amount' => $hasDiscount ? $discountAmount : 0,
            'net_price' => $hasDiscount ? $netPrice : $safeBasePrice,
            'badge_label' => $hasDiscount ? $badgeLabel : '',
        ];
    }

    /**
     * Calculate dynamic event discount for a product variant in a specific branch
     * using Margin on Net Selling Price:
     *   minSellingPrice = hpp / (1 - min_margin_percent / 100)
     *
     * @return array{
     *     has_discount: bool,
     *     event_id: ?int,
     *     event_name: ?string,
     *     base_price: int,
     *     hpp: int,
     *     min_selling_price: float,
     *     raw_max_discount_percent: float,
     *     discount_type: string,
     *     discount_percent: int,
     *     discount_amount: int,
     *     is_amount_capped: bool,
     *     skipped_by_static_discount: bool,
     *     net_price: int,
     *     actual_margin_percent: float
     * }
     */
    public static function execute(
        ProductVariant $variant,
        ?int $branchId,
        ?int $sellingPrice = null,
        ?DiscountEvent $event = null,
        ?string $saleCategory = null
    ): array {
        $resolvedEvent = $event ?? ($branchId ? DiscountEvent::activeForBranch($branchId) : null);
        $branchPricing = $variant->getBranchPricing($branchId);
        $basePrice = max(0, (int) ($sellingPrice ?? ($branchPricing['price'] ?? 0)));
        $hppValue = (int) ($branchPricing['hpp'] ?? 0);
        $costValue = (int) ($branchPricing['cost_price'] ?? 0);
        $hpp = $hppValue > 0 ? $hppValue : max(0, $costValue);

        $emptyResult = [
            'has_discount' => false,
            'event_id' => $resolvedEvent?->id,
            'event_name' => $resolvedEvent?->name,
            'base_price' => $basePrice,
            'hpp' => $hpp,
            'min_selling_price' => 0.0,
            'raw_max_discount_percent' => 0.0,
            'discount_type' => 'percent',
            'discount_percent' => 0,
            'discount_amount' => 0,
            'is_amount_capped' => false,
            'skipped_by_static_discount' => false,
            'net_price' => $basePrice,
            'actual_margin_percent' => $basePrice > 0 ? round((($basePrice - $hpp) / $basePrice) * 100, 2) : 0.0,
        ];

        if (! $resolvedEvent) {
            return $emptyResult;
        }

        $product = $variant->relationLoaded('product') ? $variant->product : $variant->product()->first();
        if ($product && $product->isService()) {
            return $emptyResult;
        }

        if (! $resolvedEvent->matchesProductCategory($product?->category)) {
            return $emptyResult;
        }

        if (! $resolvedEvent->matchesSaleCategory($saleCategory)) {
            return $emptyResult;
        }

        if (! $resolvedEvent->matchesProductPrice($basePrice)) {
            return $emptyResult;
        }

        $minMarginPercent = (float) $resolvedEvent->min_margin_percent;
        $maxDiscountPercent = min(100.0, max(0.0, (float) $resolvedEvent->max_discount_percent));

        if ($hpp <= 0 || $basePrice <= 0 || $minMarginPercent >= 100.0 || $maxDiscountPercent <= 0.0) {
            return $emptyResult;
        }

        $minMarginFactor = 1.0 - max(0.0, $minMarginPercent) / 100.0;
        if ($minMarginFactor <= 0.0) {
            return $emptyResult;
        }

        $minSellingPrice = $hpp / $minMarginFactor;
        $emptyResult['min_selling_price'] = round($minSellingPrice, 2);

        if ($basePrice <= $minSellingPrice) {
            return $emptyResult;
        }

        $rawMaxDiscountPercent = (($basePrice - $minSellingPrice) / $basePrice) * 100.0;
        $cappedPercent = min($rawMaxDiscountPercent, $maxDiscountPercent);
        $discountPercent = (int) floor($cappedPercent + 1e-9);

        if ($discountPercent <= 0) {
            $emptyResult['raw_max_discount_percent'] = round($rawMaxDiscountPercent, 4);
            return $emptyResult;
        }

        $discountAmount = (int) round($basePrice * ($discountPercent / 100));
        $netPrice = max(0, $basePrice - $discountAmount);

        while ($discountPercent > 0 && $netPrice < ($minSellingPrice - 1e-6)) {
            $discountPercent--;
            $discountAmount = $discountPercent > 0 ? (int) round($basePrice * ($discountPercent / 100)) : 0;
            $netPrice = max(0, $basePrice - $discountAmount);
        }

        $isAmountCapped = false;
        $discountType = 'percent';
        $maxDiscountAmount = $resolvedEvent->max_discount_amount !== null
            ? (int) $resolvedEvent->max_discount_amount
            : null;

        if ($discountAmount > 0 && $maxDiscountAmount !== null && $maxDiscountAmount > 0 && $discountAmount > $maxDiscountAmount) {
            $discountAmount = min($basePrice, $maxDiscountAmount);
            $netPrice = max(0, $basePrice - $discountAmount);
            $discountPercent = $basePrice > 0 ? (int) floor(($discountAmount / $basePrice) * 100 + 1e-9) : 0;
            $isAmountCapped = true;
            $discountType = 'fixed';
        }

        $hasDiscount = $discountAmount > 0 && ($isAmountCapped || $discountPercent > 0);
        $staticDiscount = self::calculateStaticDiscount($branchPricing, $basePrice);
        $skippedByStaticDiscount = $hasDiscount
            && $staticDiscount['has_discount']
            && $discountAmount <= $staticDiscount['discount_amount'];

        if ($skippedByStaticDiscount) {
            $hasDiscount = false;
            $isAmountCapped = false;
            $discountType = 'percent';
            $discountPercent = 0;
            $discountAmount = 0;
            $netPrice = $basePrice;
        }

        $actualMarginPercent = $netPrice > 0 ? round((($netPrice - $hpp) / $netPrice) * 100, 2) : 0.0;

        return [
            'has_discount' => $hasDiscount,
            'event_id' => $resolvedEvent->id,
            'event_name' => $hasDiscount ? $resolvedEvent->name : null,
            'base_price' => $basePrice,
            'hpp' => $hpp,
            'min_selling_price' => round($minSellingPrice, 2),
            'raw_max_discount_percent' => round($rawMaxDiscountPercent, 4),
            'discount_type' => $hasDiscount ? $discountType : 'percent',
            'discount_percent' => $hasDiscount ? $discountPercent : 0,
            'discount_amount' => $hasDiscount ? $discountAmount : 0,
            'is_amount_capped' => $hasDiscount && $isAmountCapped,
            'skipped_by_static_discount' => $skippedByStaticDiscount,
            'net_price' => $hasDiscount ? $netPrice : $basePrice,
            'actual_margin_percent' => $actualMarginPercent,
        ];
    }
}

