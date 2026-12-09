<?php

namespace Tests\Unit\Helpers;

use App\Helpers\PricingTierHelper;
use App\Models\PricingTier;
use App\Models\ProductTierPrice;
use PHPUnit\Framework\TestCase;

class PricingTierHelperTest extends TestCase
{
    public function test_calculate_price_for_all_modes(): void
    {
        $manual = new PricingTier(['name' => 'Manual', 'pricing_mode' => PricingTier::MODE_MANUAL]);
        $hpp = new PricingTier(['name' => 'HPP', 'pricing_mode' => PricingTier::MODE_FOLLOW_HPP]);
        $base = new PricingTier(['name' => 'Base', 'pricing_mode' => PricingTier::MODE_FOLLOW_BASE_PRICE]);
        $pct = new PricingTier([
            'name' => 'Markup 5.5%',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 5.5,
        ]);
        $pctWhole = new PricingTier([
            'name' => 'Markup 1%',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 1,
        ]);

        $this->assertSame(100000, PricingTierHelper::calculatePrice($manual, 100000, 75000));
        $this->assertSame(75000, PricingTierHelper::calculatePrice($hpp, 100000, 75000));
        // Legacy follow_base_price resolves to follow_hpp
        $this->assertSame(75000, PricingTierHelper::calculatePrice($base, 100000, 75000));
        $this->assertSame(79125, PricingTierHelper::calculatePrice($pct, 100000, 75000));
        $this->assertSame(75750, PricingTierHelper::calculatePrice($pctWhole, 100000, 75000));
        $this->assertSame(0, PricingTierHelper::calculatePrice($pct, 100000, 0));
    }

    public function test_resolve_effective_price_respects_manual_override_on_percentage_tier(): void
    {
        $pctTier = new PricingTier([
            'name' => 'Reseller +10%',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 10,
        ]);

        $nonOverrideRow = new ProductTierPrice(['price' => 105000, 'is_manual_override' => false]);
        $overrideRow = new ProductTierPrice(['price' => 118000, 'is_manual_override' => true]);

        // Without manual override, effective price dynamically follows +10% of current HPP (70,000 -> 77,000)
        $this->assertSame(77000, PricingTierHelper::resolveEffectivePrice($pctTier, 100000, 70000, $nonOverrideRow));
        // With manual override, custom nominal stays intact
        $this->assertSame(118000, PricingTierHelper::resolveEffectivePrice($pctTier, 100000, 70000, $overrideRow));
    }

    public function test_mode_labels_and_badge_colors(): void
    {
        $manual = new PricingTier(['pricing_mode' => PricingTier::MODE_MANUAL]);
        $hpp = new PricingTier(['pricing_mode' => PricingTier::MODE_FOLLOW_HPP]);
        $base = new PricingTier(['pricing_mode' => PricingTier::MODE_FOLLOW_BASE_PRICE]);
        $pct = new PricingTier(['pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE, 'percentage_markup' => 2.5]);

        $this->assertSame('Manual', PricingTierHelper::modeLabel($manual));
        $this->assertSame('Ikuti HPP', PricingTierHelper::modeLabel($hpp));
        $this->assertSame('Ikuti HPP', PricingTierHelper::modeLabel($base));
        $this->assertSame('HPP + 2.5%', PricingTierHelper::modeLabel($pct));

        $this->assertSame('gray', PricingTierHelper::modeBadgeColor($manual));
        $this->assertSame('warning', PricingTierHelper::modeBadgeColor($hpp));
        $this->assertSame('warning', PricingTierHelper::modeBadgeColor($base));
        $this->assertSame('success', PricingTierHelper::modeBadgeColor($pct));
    }
}

