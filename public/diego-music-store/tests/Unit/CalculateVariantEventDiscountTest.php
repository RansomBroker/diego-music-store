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
        ?int $branchStockHpp = null
    ): ProductVariant {
        $product = new Product([
            'name' => 'Gitar Test',
            'type' => $productType,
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
            'discount_value' => 10,
            'discount_type' => 'percent',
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

    private function makeEvent(float $minMarginPercent, float $maxDiscountPercent, string $name = 'Promo Nataru'): DiscountEvent
    {
        $event = new DiscountEvent([
            'branch_id' => 1,
            'name' => $name,
            'min_margin_percent' => $minMarginPercent,
            'max_discount_percent' => $maxDiscountPercent,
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
}
