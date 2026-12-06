<?php

namespace App\Helpers;

use App\Models\PricingTier;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Schema;

class PricingTierHelper
{
    /**
     * Format angka persentase agar ringkas (mis. 1.00 -> 1, 2.50 -> 2.5).
     */
    public static function formatPercentage(float|int|string|null $percentage): string
    {
        $val = (float) ($percentage ?? 0);
        if ($val == (int) $val) {
            return (string) (int) $val;
        }

        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    }

    /**
     * Hitung nominal harga tier berdasarkan rumus mode harga yang dipilih.
     */
    public static function calculatePrice(PricingTier $tier, int $basePrice, int $hpp = 0): int
    {
        $mode = $tier->resolvedPricingMode();

        return match ($mode) {
            PricingTier::MODE_FOLLOW_HPP => max(0, $hpp),
            PricingTier::MODE_FOLLOW_BASE_PRICE => max(0, $basePrice),
            PricingTier::MODE_BASE_PRICE_PERCENTAGE => max(0, (int) round(max(0, $basePrice) * (1 + ((float) ($tier->percentage_markup ?? 0) / 100)))),
            default => max(0, $basePrice),
        };
    }

    /**
     * Hitung harga efektif tier untuk transaksi POS / tampilan baca.
     */
    public static function resolveEffectivePrice(PricingTier $tier, int $basePrice, int $hpp, ?ProductTierPrice $tierPrice = null): int
    {
        $mode = $tier->resolvedPricingMode();

        return match ($mode) {
            PricingTier::MODE_FOLLOW_HPP => $hpp > 0
                ? $hpp
                : ($tierPrice !== null ? (int) $tierPrice->price : 0),
            PricingTier::MODE_FOLLOW_BASE_PRICE => max(0, $basePrice),
            PricingTier::MODE_BASE_PRICE_PERCENTAGE => ($tierPrice !== null && (bool) $tierPrice->is_manual_override)
                ? (int) $tierPrice->price
                : self::calculatePrice($tier, $basePrice, $hpp),
            default => $tierPrice !== null ? (int) $tierPrice->price : max(0, $basePrice),
        };
    }

    /**
     * Hitung nominal untuk hidrasi form Edit/Create Produk (nullable untuk manual yang belum diisi).
     */
    public static function resolveFormPrice(PricingTier $tier, int $basePrice, int $hpp, ?ProductTierPrice $tierPrice = null): ?int
    {
        $mode = $tier->resolvedPricingMode();

        return match ($mode) {
            PricingTier::MODE_FOLLOW_HPP => $hpp > 0
                ? $hpp
                : ($tierPrice !== null ? (int) $tierPrice->price : 0),
            PricingTier::MODE_FOLLOW_BASE_PRICE => max(0, $basePrice),
            PricingTier::MODE_BASE_PRICE_PERCENTAGE => ($tierPrice !== null && (bool) $tierPrice->is_manual_override)
                ? (int) $tierPrice->price
                : self::calculatePrice($tier, $basePrice, $hpp),
            default => $tierPrice !== null ? (int) $tierPrice->price : null,
        };
    }

    /**
     * Label teks ringkas mode harga untuk tampilan tabel & modal.
     */
    public static function modeLabel(PricingTier $tier): string
    {
        return match ($tier->resolvedPricingMode()) {
            PricingTier::MODE_FOLLOW_HPP => 'Ikuti HPP',
            PricingTier::MODE_FOLLOW_BASE_PRICE => 'Ikuti Harga Jual Dasar',
            PricingTier::MODE_BASE_PRICE_PERCENTAGE => 'Harga Jual Dasar + ' . self::formatPercentage($tier->percentage_markup) . '%',
            default => 'Manual',
        };
    }

    /**
     * Warna badge Filament untuk kolom Mode Harga pada PricingTiersTable.
     */
    public static function modeBadgeColor(PricingTier $tier): string
    {
        return match ($tier->resolvedPricingMode()) {
            PricingTier::MODE_FOLLOW_HPP => 'warning',
            PricingTier::MODE_FOLLOW_BASE_PRICE => 'info',
            PricingTier::MODE_BASE_PRICE_PERCENTAGE => 'success',
            default => 'gray',
        };
    }

    /**
     * Simpan & sinkronisasi harga Pricing Tiers untuk sebuah varian pada cabang target,
     * mencakup perhitungan mode otomatis dan flag manual override per produk/varian.
     *
     * @param  array<int|string, mixed>  $inputTierPrices
     * @param  array<int|string, mixed>  $inputOverrides
     */
    public static function syncVariantTierPrices(
        ProductVariant $variant,
        array $inputTierPrices,
        array $inputOverrides,
        int $basePrice,
        int $hpp,
        ?int $branchId = null,
        bool $deleteUnsetManualRows = false,
    ): void {
        $hasBranchColumn = Schema::hasColumn('pricing_tiers', 'branch_id');
        $tiersQuery = PricingTier::query()->orderBy('id');
        if ($branchId !== null && $hasBranchColumn) {
            $tiersQuery->where('branch_id', $branchId);
        }

        $tiers = $tiersQuery->get();

        // Fallback when called in tests/seeds where pricing_tiers exist without matching branch_id
        if ($tiers->isEmpty() && $branchId !== null && $hasBranchColumn) {
            $tiers = PricingTier::query()->whereNull('branch_id')->orderBy('id')->get();
        }

        foreach ($tiers as $tier) {
            $mode = $tier->resolvedPricingMode();
            $rawInput = $inputTierPrices[$tier->id] ?? ($inputTierPrices[(string) $tier->id] ?? null);
            $hasInput = ($rawInput !== null && $rawInput !== '');
            $overrideFlag = filter_var(
                $inputOverrides[$tier->id] ?? ($inputOverrides[(string) $tier->id] ?? false),
                FILTER_VALIDATE_BOOLEAN
            );

            if ($mode === PricingTier::MODE_FOLLOW_HPP) {
                if ($hasInput) {
                    $targetPrice = $hpp > 0 ? $hpp : max(0, (int) $rawInput);

                    ProductTierPrice::updateOrCreate(
                        [
                            'product_variant_id' => $variant->id,
                            'pricing_tier_id' => $tier->id,
                        ],
                        [
                            'price' => $targetPrice,
                            'is_manual_override' => false,
                        ]
                    );
                }
            } elseif ($mode === PricingTier::MODE_FOLLOW_BASE_PRICE) {
                ProductTierPrice::updateOrCreate(
                    [
                        'product_variant_id' => $variant->id,
                        'pricing_tier_id' => $tier->id,
                    ],
                    [
                        'price' => max(0, $basePrice),
                        'is_manual_override' => false,
                    ]
                );
            } elseif ($mode === PricingTier::MODE_BASE_PRICE_PERCENTAGE) {
                $autoPrice = self::calculatePrice($tier, $basePrice, $hpp);
                if ($hasInput) {
                    $typed = max(0, (int) $rawInput);
                    $isOverride = ($overrideFlag || $typed !== $autoPrice);
                    $savedPrice = $isOverride ? $typed : $autoPrice;
                } else {
                    $isOverride = false;
                    $savedPrice = $autoPrice;
                }

                ProductTierPrice::updateOrCreate(
                    [
                        'product_variant_id' => $variant->id,
                        'pricing_tier_id' => $tier->id,
                    ],
                    [
                        'price' => $savedPrice,
                        'is_manual_override' => $isOverride,
                    ]
                );
            } else {
                if ($hasInput) {
                    ProductTierPrice::updateOrCreate(
                        [
                            'product_variant_id' => $variant->id,
                            'pricing_tier_id' => $tier->id,
                        ],
                        [
                            'price' => max(0, (int) $rawInput),
                            'is_manual_override' => false,
                        ]
                    );
                } elseif ($deleteUnsetManualRows) {
                    ProductTierPrice::where('product_variant_id', $variant->id)
                        ->where('pricing_tier_id', $tier->id)
                        ->delete();
                }
            }
        }
    }
}
