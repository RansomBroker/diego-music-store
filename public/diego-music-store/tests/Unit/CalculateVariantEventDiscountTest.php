<?php

namespace Tests\Unit;

use App\Actions\DiscountEvent\CalculateVariantEventDiscount;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class CalculateVariantEventDiscountTest extends TestCase
{
    private function makeVariant(
        int $price,
        int $hpp,
        int $costPrice = 0,
        string $productType = 'physical',
        int $branchId = 1,
        ?int $branchStockHpp = null,
        ?string $category = 'Gitar',
        float $discountValue = 0.0,
        string $discountType = 'percent'
    ): ProductVariant {
        $product = new Product([
            'name' => 'Gitar Test',
            'type' => $productType,
            'category' => $category,
        ]);

        $variant = new ProductVariant([
            'name' => 'Standar',
            'price' => 0,
            'cost_price' => 0,
            'hpp' => 0,
        ]);
        $variant->setRelation('product', $product);

        $branchPrice = new ProductBranchPrice([
            'branch_id' => $branchId,
            'price' => $price,
            'hpp' => $hpp,
            'cost_price' => $costPrice,
            'discount_value' => $discountValue,
            'discount_type' => $discountType,
        ]);
        $variant->setRelation('branchPrices', new Collection([$branchPrice]));

        $stocks = [];
        if ($branchStockHpp !== null) {
            $stocks[] = new ProductBranchStock([
                'branch_id' => $branchId,
                'stock' => 5,
                'hpp' => $branchStockHpp,
            ]);
        }
        $variant->setRelation('branchStocks', new Collection($stocks));

        return $variant;
    }

    private function makeEvent(
        float $minMarginPercent,
        float $maxDiscountPercent,
        string $name = 'Promo Nataru',
        ?int $maxDiscountAmount = null,
        ?array $includedCategories = null,
        ?int $minProductPrice = null
    ): DiscountEvent {
        $event = new DiscountEvent([
            'branch_id' => 1,
            'name' => $name,
            'min_margin_percent' => $minMarginPercent,
            'max_discount_percent' => $maxDiscountPercent,
            'max_discount_amount' => $maxDiscountAmount,
            'included_categories' => $includedCategories,
            'min_product_price' => $minProductPrice,
            'is_active' => true,
        ]);
        $event->id = 99;

        return $event;
    }

    public function test_calculates_dynamic_discount_from_net_selling_margin(): void
    {
        // HPP = 100.000, Min Margin = 20% => minSellingPrice = 100.000 / 0.8 = 125.000
        // Base Price = 200.000 => rawMaxDiscount = (200.000 - 125.000) / 200.000 = 37.5% => floor = 37%
        $variant = $this->makeVariant(price: 200000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertSame(37, $result['discount_percent']);
        $this->assertSame(74000, $result['discount_amount']);
        $this->assertSame(126000, $result['net_price']);
        $this->assertGreaterThanOrEqual(20.0, $result['actual_margin_percent']);
        $this->assertSame('Promo Nataru', $result['event_name']);
    }

    public function test_caps_discount_at_max_discount_percent(): void
    {
        // HPP = 100.000, Min Margin = 20% => minSellingPrice = 125.000
        // Base Price = 400.000 => rawMaxDiscount = 68.75% => capped at 50%
        // Net Price = 200.000 => actual margin = 50% (>= 20%)
        $variant = $this->makeVariant(price: 400000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertSame(50, $result['discount_percent']);
        $this->assertSame(200000, $result['discount_amount']);
        $this->assertSame(200000, $result['net_price']);
        $this->assertSame(50.0, $result['actual_margin_percent']);
    }

    public function test_returns_zero_discount_when_margin_already_below_minimum(): void
    {
        // HPP = 100.000, Min Margin = 20% => minSellingPrice = 125.000
        // Base Price = 120.000 <= 125.000 => 0%
        $variant = $this->makeVariant(price: 120000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertSame(0, $result['discount_percent']);
        $this->assertSame(0, $result['discount_amount']);
        $this->assertSame(120000, $result['net_price']);
    }

    public function test_returns_zero_discount_for_exact_minimum_margin_price(): void
    {
        $variant = $this->makeVariant(price: 125000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertSame(0, $result['discount_percent']);
    }

    public function test_falls_back_to_cost_price_when_hpp_is_zero(): void
    {
        $variant = $this->makeVariant(price: 200000, hpp: 0, costPrice: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertSame(100000, $result['hpp']);
        $this->assertSame(37, $result['discount_percent']);
    }

    public function test_returns_zero_discount_when_both_hpp_and_cost_price_are_zero(): void
    {
        $variant = $this->makeVariant(price: 200000, hpp: 0, costPrice: 0);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertSame(0, $result['discount_percent']);
        $this->assertSame(200000, $result['net_price']);
    }

    public function test_returns_zero_discount_for_service_product(): void
    {
        $variant = $this->makeVariant(price: 200000, hpp: 50000, productType: 'service');
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertSame(0, $result['discount_percent']);
    }

    public function test_returns_zero_discount_when_no_event_provided_and_no_branch(): void
    {
        $variant = $this->makeVariant(price: 200000, hpp: 100000);

        $result = CalculateVariantEventDiscount::execute($variant, null, 200000, null);

        $this->assertFalse($result['has_discount']);
        $this->assertSame(0, $result['discount_percent']);
        $this->assertSame(200000, $result['net_price']);
    }

    public function test_caps_discount_at_max_discount_amount(): void
    {
        // HPP = 4.000.000, Min Margin = 20% => minSellingPrice = 5.000.000
        // Base Price = 10.000.000 => rawMaxDiscount = 50% => Rp 5.000.000 => capped at Rp 1.500.000
        $variant = $this->makeVariant(price: 10000000, hpp: 4000000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, maxDiscountAmount: 1500000);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertTrue($result['is_amount_capped']);
        $this->assertSame('fixed', $result['discount_type']);
        $this->assertSame(1500000, $result['discount_amount']);
        $this->assertSame(8500000, $result['net_price']);
        $this->assertGreaterThanOrEqual(20.0, $result['actual_margin_percent']);
    }

    public function test_caps_discount_at_max_discount_amount_even_when_effective_percent_below_one_percent(): void
    {
        // HPP = 100.000.000, Min Margin = 20% => minSellingPrice = 125.000.000
        // Base Price = 200.000.000 => capped at Rp 1.500.000 (0.75%)
        $variant = $this->makeVariant(price: 200000000, hpp: 100000000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, maxDiscountAmount: 1500000);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertTrue($result['is_amount_capped']);
        $this->assertSame('fixed', $result['discount_type']);
        $this->assertSame(1500000, $result['discount_amount']);
        $this->assertSame(198500000, $result['net_price']);
    }

    public function test_does_not_apply_amount_cap_when_calculated_discount_is_below_cap(): void
    {
        // HPP = 100.000, Base Price = 200.000 => 37% = Rp 74.000 (< Rp 1.500.000)
        $variant = $this->makeVariant(price: 200000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, maxDiscountAmount: 1500000);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertFalse($result['is_amount_capped']);
        $this->assertSame('percent', $result['discount_type']);
        $this->assertSame(37, $result['discount_percent']);
        $this->assertSame(74000, $result['discount_amount']);
    }

    public function test_does_not_grant_discount_when_margin_below_minimum_even_with_max_discount_amount(): void
    {
        $variant = $this->makeVariant(price: 120000, hpp: 100000);
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, maxDiscountAmount: 1500000);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertFalse($result['is_amount_capped']);
        $this->assertSame(0, $result['discount_amount']);
    }

    public function test_applies_discount_only_to_included_categories_case_insensitively(): void
    {
        $event = $this->makeEvent(
            minMarginPercent: 20,
            maxDiscountPercent: 50,
            includedCategories: ['Gitar', 'Keyboard']
        );

        $guitar = $this->makeVariant(price: 200000, hpp: 100000, category: 'gitar ');
        $accessory = $this->makeVariant(price: 200000, hpp: 100000, category: 'Aksesoris');
        $uncategorized = $this->makeVariant(price: 200000, hpp: 100000, category: null);

        $resGuitar = CalculateVariantEventDiscount::execute($guitar, 1, null, $event);
        $resAccessory = CalculateVariantEventDiscount::execute($accessory, 1, null, $event);
        $resUncategorized = CalculateVariantEventDiscount::execute($uncategorized, 1, null, $event);

        $this->assertTrue($resGuitar['has_discount']);
        $this->assertSame(37, $resGuitar['discount_percent']);
        $this->assertFalse($resAccessory['has_discount']);
        $this->assertSame(0, $resAccessory['discount_amount']);
        $this->assertFalse($resUncategorized['has_discount']);
        $this->assertSame(0, $resUncategorized['discount_amount']);
    }

    public function test_applies_discount_to_all_categories_when_included_categories_is_null(): void
    {
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, includedCategories: null);
        $accessory = $this->makeVariant(price: 200000, hpp: 100000, category: 'Aksesoris');
        $uncategorized = $this->makeVariant(price: 200000, hpp: 100000, category: null);

        $this->assertTrue(CalculateVariantEventDiscount::execute($accessory, 1, null, $event)['has_discount']);
        $this->assertTrue(CalculateVariantEventDiscount::execute($uncategorized, 1, null, $event)['has_discount']);
    }

    public function test_applies_discount_only_when_product_price_meets_min_product_price(): void
    {
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, minProductPrice: 500000);

        $below = $this->makeVariant(price: 499000, hpp: 200000);
        $exact = $this->makeVariant(price: 500000, hpp: 200000);
        $above = $this->makeVariant(price: 1000000, hpp: 400000);

        $this->assertFalse(CalculateVariantEventDiscount::execute($below, 1, null, $event)['has_discount']);
        $this->assertTrue(CalculateVariantEventDiscount::execute($exact, 1, null, $event)['has_discount']);
        $this->assertTrue(CalculateVariantEventDiscount::execute($above, 1, null, $event)['has_discount']);
    }

    public function test_skips_event_discount_when_calculated_event_discount_is_smaller_than_static_percent_discount(): void
    {
        // HPP = 148.000, Min Margin = 20% => minSellingPrice = 185.000
        // Base Price = 200.000 => rawMaxDiscount = 7.5% => floor = 7% (Rp 14.000) < static 10% (Rp 20.000)
        $variant = $this->makeVariant(price: 200000, hpp: 148000, discountValue: 10, discountType: 'percent');
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertTrue($result['skipped_by_static_discount']);
        $this->assertSame(0, $result['discount_percent']);
        $this->assertSame(0, $result['discount_amount']);
        $this->assertSame(200000, $result['net_price']);
        $this->assertNull($result['event_name']);
    }

    public function test_skips_event_discount_when_calculated_event_discount_equals_static_percent_discount(): void
    {
        // HPP = 144.000, Min Margin = 20% => minSellingPrice = 180.000
        // Base Price = 200.000 => rawMaxDiscount = 10% (Rp 20.000) == static 10% (Rp 20.000)
        $variant = $this->makeVariant(price: 200000, hpp: 144000, discountValue: 10, discountType: 'percent');
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertTrue($result['skipped_by_static_discount']);
        $this->assertSame(0, $result['discount_amount']);
        $this->assertNull($result['event_name']);
    }

    public function test_applies_event_discount_when_strictly_greater_than_static_percent_discount(): void
    {
        // HPP = 100.000, Min Margin = 20% => event = 37% (Rp 74.000) > static 10% (Rp 20.000)
        $variant = $this->makeVariant(price: 200000, hpp: 100000, discountValue: 10, discountType: 'percent');
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertTrue($result['has_discount']);
        $this->assertFalse($result['skipped_by_static_discount']);
        $this->assertSame(37, $result['discount_percent']);
        $this->assertSame(74000, $result['discount_amount']);
    }

    public function test_skips_event_discount_when_smaller_or_equal_to_static_fixed_rupiah_discount(): void
    {
        // Price = 1.000.000, HPP = 720.000, Min Margin = 20% => minSellingPrice = 900.000 => event = 10% (Rp 100.000)
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $largerFixed = $this->makeVariant(price: 1000000, hpp: 720000, discountValue: 150000, discountType: 'fixed');
        $resLarger = CalculateVariantEventDiscount::execute($largerFixed, 1, null, $event);
        $this->assertFalse($resLarger['has_discount']);
        $this->assertTrue($resLarger['skipped_by_static_discount']);

        $equalFixed = $this->makeVariant(price: 1000000, hpp: 720000, discountValue: 100000, discountType: 'fixed');
        $resEqual = CalculateVariantEventDiscount::execute($equalFixed, 1, null, $event);
        $this->assertFalse($resEqual['has_discount']);
        $this->assertTrue($resEqual['skipped_by_static_discount']);

        $smallerFixed = $this->makeVariant(price: 1000000, hpp: 720000, discountValue: 90000, discountType: 'fixed');
        $resSmaller = CalculateVariantEventDiscount::execute($smallerFixed, 1, null, $event);
        $this->assertTrue($resSmaller['has_discount']);
        $this->assertFalse($resSmaller['skipped_by_static_discount']);
        $this->assertSame(100000, $resSmaller['discount_amount']);
    }

    public function test_skips_amount_capped_event_discount_when_cap_is_smaller_or_equal_to_static_discount(): void
    {
        // Price = 20.000.000, HPP = 8.000.000, cap = 1.500.000 (7.5%)
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50, maxDiscountAmount: 1500000);

        // Static 10% = 2.000.000 > cap 1.500.000 => skip event
        $biggerStatic = $this->makeVariant(price: 20000000, hpp: 8000000, discountValue: 10, discountType: 'percent');
        $resBigger = CalculateVariantEventDiscount::execute($biggerStatic, 1, null, $event);
        $this->assertFalse($resBigger['has_discount']);
        $this->assertTrue($resBigger['skipped_by_static_discount']);
        $this->assertFalse($resBigger['is_amount_capped']);

        // Static 5% = 1.000.000 < cap 1.500.000 => apply capped event
        $smallerStatic = $this->makeVariant(price: 20000000, hpp: 8000000, discountValue: 5, discountType: 'percent');
        $resSmaller = CalculateVariantEventDiscount::execute($smallerStatic, 1, null, $event);
        $this->assertTrue($resSmaller['has_discount']);
        $this->assertFalse($resSmaller['skipped_by_static_discount']);
        $this->assertTrue($resSmaller['is_amount_capped']);
        $this->assertSame(1500000, $resSmaller['discount_amount']);
    }

    public function test_skips_event_discount_when_fractional_static_percent_is_larger(): void
    {
        // Price = 200.000, HPP = 148.000 => raw = 7.5% => floor = 7% (Rp 14.000) < static 7.5% (Rp 15.000)
        $variant = $this->makeVariant(price: 200000, hpp: 148000, discountValue: 7.5, discountType: 'percent');
        $event = $this->makeEvent(minMarginPercent: 20, maxDiscountPercent: 50);

        $result = CalculateVariantEventDiscount::execute($variant, 1, null, $event);

        $this->assertFalse($result['has_discount']);
        $this->assertTrue($result['skipped_by_static_discount']);
        $this->assertSame(0, $result['discount_amount']);
    }
}
