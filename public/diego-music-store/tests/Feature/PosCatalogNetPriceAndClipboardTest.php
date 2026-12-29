<?php

namespace Tests\Feature;

use App\Helpers\ProductHelper;
use App\Livewire\PosCatalog;
use App\Models\Branch;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCatalogNetPriceAndClipboardTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $staffA;
    private User $staffB;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create(['name' => 'Cabang Alpha', 'store_name' => 'Diego Alpha', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang Beta', 'store_name' => 'Diego Beta', 'is_active' => true]);

        foreach (['fo.access', 'fo.catalog.view'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'catalog_tester', 'guard_name' => 'web']);
        $role->syncPermissions(['fo.access', 'fo.catalog.view']);

        $this->staffA = User::factory()->create(['is_active' => true]);
        $this->staffA->assignRole($role);
        $this->staffA->branches()->attach([$this->branchA->id]);

        $this->staffB = User::factory()->create(['is_active' => true]);
        $this->staffB->assignRole($role);
        $this->staffB->branches()->attach([$this->branchB->id]);

        $this->unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'is_active' => true]);
    }

    public function test_catalog_pricing_summary_calculates_fixed_percent_clamped_net_price_and_copy_text(): void
    {
        $product = Product::create([
            'name' => 'Senar Gitar 10" Ernie\'s',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);

        // Percent discount + meaningful variant name
        $percentVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'ERN-010',
            'name' => 'Regular Slinky',
            'price' => 1500000,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'cost_price' => 777000,
            'hpp' => 888000,
            'is_active' => true,
        ]);

        $summaryPercent = ProductHelper::calculateCatalogPricingSummary($product, $percentVariant, $this->branchA->id);
        $this->assertTrue($summaryPercent['has_discount']);
        $this->assertSame(1500000, $summaryPercent['base_price']);
        $this->assertSame(150000, $summaryPercent['discount_amount']);
        $this->assertSame(1350000, $summaryPercent['net_price']);
        $this->assertStringContainsString('Senar Gitar 10" Ernie\'s (Regular Slinky)', $summaryPercent['copy_text']);
        $this->assertStringContainsString('Harga Normal: Rp 1.500.000', $summaryPercent['copy_text']);
        $this->assertStringContainsString('Diskon: 10% (Rp 150.000)', $summaryPercent['copy_text']);
        $this->assertStringContainsString('Harga Netto: Rp 1.350.000', $summaryPercent['copy_text']);
        $this->assertStringNotContainsString('777', $summaryPercent['copy_text']);
        $this->assertStringNotContainsString('888', $summaryPercent['copy_text']);

        // Fixed discount + 'Default' variant name omits empty parentheses
        $fixedProduct = Product::create([
            'name' => 'Kabel Jack Monster',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $fixedVariant = ProductVariant::create([
            'product_id' => $fixedProduct->id,
            'sku' => 'MN-001',
            'name' => 'Default',
            'price' => 500000,
            'discount_type' => 'fixed',
            'discount_value' => 75000,
            'cost_price' => 222000,
            'hpp' => 233000,
            'is_active' => true,
        ]);

        $summaryFixed = ProductHelper::calculateCatalogPricingSummary($fixedProduct, $fixedVariant, $this->branchA->id);
        $this->assertSame('Kabel Jack Monster', $summaryFixed['display_title']);
        $this->assertSame(425000, $summaryFixed['net_price']);
        $this->assertStringContainsString("Kabel Jack Monster\nHarga Normal: Rp 500.000\nDiskon: Rp 75.000\nHarga Netto: Rp 425.000", $summaryFixed['copy_text']);

        // Clamped net price when fixed discount > price
        $oversizedVariant = ProductVariant::create([
            'product_id' => $fixedProduct->id,
            'sku' => 'MN-002',
            'name' => 'Promo',
            'price' => 100000,
            'discount_type' => 'fixed',
            'discount_value' => 250000,
            'is_active' => true,
        ]);
        $summaryClamped = ProductHelper::calculateCatalogPricingSummary($fixedProduct, $oversizedVariant, $this->branchA->id);
        $this->assertSame(0, $summaryClamped['net_price']);

        // Without discount
        $noDiscVariant = ProductVariant::create([
            'product_id' => $fixedProduct->id,
            'sku' => 'MN-003',
            'name' => null,
            'price' => 120000,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'is_active' => true,
        ]);
        $summaryNoDisc = ProductHelper::calculateCatalogPricingSummary($fixedProduct, $noDiscVariant, $this->branchA->id);
        $this->assertFalse($summaryNoDisc['has_discount']);
        $this->assertSame("Kabel Jack Monster\nHarga: Rp 120.000", $summaryNoDisc['copy_text']);
    }

    public function test_pos_catalog_isolates_prices_discounts_and_clipboard_text_per_active_branch(): void
    {
        $censoredTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Rahasia Reseller',
            'censor_prices' => true,
            'price_follows_hpp' => false,
        ]);

        $product = Product::create([
            'name' => 'Ampli Yamaha THR10II',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'YMH-THR10',
            'name' => 'Cream 10"',
            'price' => 1800000,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'cost_price' => 1111000,
            'hpp' => 1222000,
            'is_active' => true,
        ]);

        ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $censoredTier->id,
            'price' => 1333000,
            'is_manual_override' => true,
        ]);

        // Branch A has price 2.000.000 with 10% discount -> Netto 1.800.000
        ProductBranchStock::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $variant->id, 'stock' => 5, 'hpp' => 1222000]);
        ProductBranchPrice::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variant->id,
            'price' => 2000000,
            'cost_price' => 1111000,
            'hpp' => 1222000,
            'discount_type' => 'percent',
            'discount_value' => 10,
            'tax_type' => 'percent',
            'tax_value' => 0,
        ]);

        // Branch B has price 2.500.000 with NO discount
        ProductBranchStock::create(['branch_id' => $this->branchB->id, 'product_variant_id' => $variant->id, 'stock' => 3, 'hpp' => 1222000]);
        ProductBranchPrice::create([
            'branch_id' => $this->branchB->id,
            'product_variant_id' => $variant->id,
            'price' => 2500000,
            'cost_price' => 1111000,
            'hpp' => 1222000,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'tax_type' => 'percent',
            'tax_value' => 0,
        ]);

        // Staff A on Branch A
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosCatalog::class)
            ->assertSee('Rp 2.000.000')
            ->assertSee('Diskon 10% (Rp 200.000)')
            ->assertSee('Netto: Rp 1.800.000')
            ->assertSee('window.copyPosCatalogText')
            ->assertDontSee('2.500.000')
            ->assertDontSee('1.111.000')
            ->assertDontSee('1.222.000')
            ->assertDontSee('1.333.000');

        // Staff B on Branch B sees only Branch B price without Branch A discount
        $this->actingAs($this->staffB);
        session(['pos_active_branch_id' => $this->branchB->id]);

        Livewire::test(PosCatalog::class)
            ->assertSee('Rp 2.500.000')
            ->assertDontSee('Netto:')
            ->assertDontSee('2.000.000');
    }

    public function test_pos_catalog_displays_and_searches_branch_sku_override_isolated_per_branch(): void
    {
        $product = Product::create([
            'name' => 'COWBOY GWC 240 NA',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-D0535',
            'barcode' => '8995692048312',
            'name' => null,
            'price' => 925000,
            'cost_price' => 683350,
            'hpp' => 683350,
            'is_active' => true,
        ]);

        // Branch A has overwritten branch_sku SG-1878; Branch B keeps default global SKU
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variant->id,
            'branch_sku' => 'SG-1878',
            'stock' => 2,
            'hpp' => 683350,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchB->id,
            'product_variant_id' => $variant->id,
            'branch_sku' => null,
            'stock' => 1,
            'hpp' => 683350,
        ]);

        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);
        Livewire::test(PosCatalog::class)
            ->set('search', 'SG-1878')
            ->assertSee('SG-1878')
            ->assertDontSee('SKU: DMS-P-D0535');

        $this->actingAs($this->staffB);
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(PosCatalog::class)
            ->assertSee('SKU: DMS-P-D0535')
            ->assertDontSee('SKU: SG-1878');
    }
}

