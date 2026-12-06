<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Product\CreateProduct;
use App\Actions\Product\UpdateProduct;
use App\Filament\Resources\PricingTiers\Pages\ListPricingTiers;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Helpers\PricingTierHelper;
use App\Models\Branch;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PricingTierModesAndProductPriceResetTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'store_name' => 'Diego Pontianak',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'Soft Guitar',
            'sku_prefix' => 'SG',
            'is_active' => true,
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'is_active' => true]);
    }

    protected function switchActiveBranch(Branch $branch): void
    {
        $this->actingAs($this->owner);
        session(['active_branch_id' => $branch->id]);
    }

    public function test_pricing_tier_crud_and_table_replace_toggle_with_mode_badge(): void
    {
        $this->switchActiveBranch($this->branchA);

        Livewire::test(ListPricingTiers::class)
            ->callAction('create', data: [
                'branch_id' => $this->branchA->id,
                'name' => 'Grosir Persen',
                'description' => 'Harga jual dasar + 5%',
                'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
                'percentage_markup' => 5,
                'censor_prices' => false,
            ])
            ->assertHasNoActionErrors()
            ->callAction('create', data: [
                'branch_id' => $this->branchA->id,
                'name' => 'Transfer HPP',
                'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
                'censor_prices' => true,
            ])
            ->assertHasNoActionErrors()
            ->callAction('create', data: [
                'branch_id' => $this->branchA->id,
                'name' => 'Harga Dasar Auto',
                'pricing_mode' => PricingTier::MODE_FOLLOW_BASE_PRICE,
                'censor_prices' => false,
            ])
            ->assertHasNoActionErrors()
            ->assertSee('Harga Jual Dasar + 5%')
            ->assertSee('Ikuti HPP')
            ->assertSee('Ikuti Harga Jual Dasar')
            ->assertTableColumnExists('pricing_mode')
            ->assertTableColumnDoesNotExist('price_follows_hpp');

        $this->assertDatabaseHas('pricing_tiers', [
            'branch_id' => $this->branchA->id,
            'name' => 'Grosir Persen',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 5.00,
            'price_follows_hpp' => false,
        ]);

        $this->assertDatabaseHas('pricing_tiers', [
            'branch_id' => $this->branchA->id,
            'name' => 'Transfer HPP',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'price_follows_hpp' => true,
        ]);
    }

    public function test_product_modal_displays_all_tier_nominals_supports_override_and_resets_percentage_price(): void
    {
        $this->switchActiveBranch($this->branchA);

        $manualTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'VIP Manual',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);
        $hppTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Transfer HPP',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'censor_prices' => true,
        ]);
        $baseTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail Dasar',
            'pricing_mode' => PricingTier::MODE_FOLLOW_BASE_PRICE,
        ]);
        $pctTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Marketplace +5%',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 5,
        ]);

        $product = app(CreateProduct::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Gitar Akustik Yamaha F310',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'YMH-F310',
            'price' => 1000000,
            'cost_price' => 700000,
            'hpp' => 700000,
            'tier_prices' => [
                $manualTier->id => 950000,
            ],
        ]);
        $variant = $product->variants()->firstOrFail();

        // Hydrated modal form must display nominal values across ALL modes (saved + formula)
        $lw = Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $variant)
            ->assertTableActionDataSet([
                "tier_prices.{$manualTier->id}" => 950000,
                "tier_prices.{$hppTier->id}" => 700000,
                "tier_prices.{$baseTier->id}" => 1000000,
                "tier_prices.{$pctTier->id}" => 1050000,
                "tier_price_overrides.{$pctTier->id}" => false,
            ]);

        // Manually override percentage tier nominal ONLY for this product
        $lw->set("mountedActions.0.data.tier_prices.{$pctTier->id}", 1125000)
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $pctTier->id,
            'price' => 1125000,
            'is_manual_override' => true,
        ]);

        // Sibling product created afterwards keeps automatic formula +5% without being affected by override
        $otherProduct = app(CreateProduct::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Senar Gitar Elixir',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'ELX-01',
            'price' => 200000,
            'cost_price' => 120000,
            'hpp' => 120000,
        ]);
        $otherVariant = $otherProduct->variants()->firstOrFail();
        $this->assertSame(210000, $otherVariant->priceForTier($pctTier->id, $this->branchA->id));

        // Update master percentage from 5% to 10%: non-overridden follows +10%, overridden stays at 1.125.000
        $pctTier->update(['percentage_markup' => 10]);
        $this->assertSame(220000, $otherVariant->fresh('tierPrices')->priceForTier($pctTier->id, $this->branchA->id));
        $this->assertSame(1125000, $variant->fresh('tierPrices')->priceForTier($pctTier->id, $this->branchA->id));

        // Open Edit modal on overridden product and click "Reset Harga" below the percentage tier field
        Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $variant)
            ->assertTableActionDataSet([
                "tier_prices.{$pctTier->id}" => 1125000,
                "tier_price_overrides.{$pctTier->id}" => true,
            ])
            ->callAction(
                TestAction::make("reset_tier_price_single_{$pctTier->id}")
                    ->schemaComponent("tier_prices.{$pctTier->id}")
            )
            ->assertTableActionDataSet([
                "tier_prices.{$pctTier->id}" => 1100000,
                "tier_price_overrides.{$pctTier->id}" => false,
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $pctTier->id,
            'price' => 1100000,
            'is_manual_override' => false,
        ]);
    }

    public function test_variant_and_service_products_hydrate_and_reset_tier_prices(): void
    {
        $this->switchActiveBranch($this->branchA);

        $pctTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Reseller +10%',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 10,
        ]);

        // Variant product
        $multiProduct = app(CreateProduct::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Strap Gitar Kulit',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => true,
            'variants' => [
                [
                    'name' => 'Hitam',
                    'sku' => 'STR-BLK',
                    'price' => 100000,
                    'cost_price' => 60000,
                    'hpp' => 60000,
                    'tier_prices' => [$pctTier->id => 125000], // overridden
                ],
                [
                    'name' => 'Coklat',
                    'sku' => 'STR-BRN',
                    'price' => 100000,
                    'cost_price' => 60000,
                    'hpp' => 60000, // automatic = 110000
                ],
            ],
        ]);
        $blackVariant = $multiProduct->variants()->where('name', 'Hitam')->firstOrFail();
        $brownVariant = $multiProduct->variants()->where('name', 'Coklat')->firstOrFail();

        $this->assertSame(125000, $blackVariant->priceForTier($pctTier->id, $this->branchA->id));
        $this->assertSame(110000, $brownVariant->priceForTier($pctTier->id, $this->branchA->id));
        $this->assertTrue((bool) ProductTierPrice::where('product_variant_id', $blackVariant->id)->where('pricing_tier_id', $pctTier->id)->value('is_manual_override'));
        $this->assertFalse((bool) ProductTierPrice::where('product_variant_id', $brownVariant->id)->where('pricing_tier_id', $pctTier->id)->value('is_manual_override'));

        // Service product
        $serviceProduct = app(CreateProduct::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Setup & Fret Polish',
            'type' => 'service',
            'unit_id' => $this->unit->id,
            'sku' => 'SRV-001',
            'price' => 300000,
        ]);
        $serviceVariant = $serviceProduct->variants()->firstOrFail();

        $this->assertSame(330000, $serviceVariant->priceForTier($pctTier->id, $this->branchA->id));

        Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $serviceVariant)
            ->assertTableActionDataSet([
                "tier_prices.{$pctTier->id}" => 330000,
            ])
            ->set("mountedActions.0.data.tier_prices.{$pctTier->id}", 315000)
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_variant_id' => $serviceVariant->id,
            'pricing_tier_id' => $pctTier->id,
            'price' => 315000,
            'is_manual_override' => true,
        ]);

        // Reset service product price via Reset Harga button in Detail Jasa tab
        Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $serviceVariant)
            ->callAction(
                TestAction::make("reset_tier_price_service_{$pctTier->id}")
                    ->schemaComponent("tier_prices.{$pctTier->id}")
            )
            ->assertTableActionDataSet([
                "tier_prices.{$pctTier->id}" => 330000,
                "tier_price_overrides.{$pctTier->id}" => false,
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_tier_prices', [
            'product_variant_id' => $serviceVariant->id,
            'pricing_tier_id' => $pctTier->id,
            'price' => 330000,
            'is_manual_override' => false,
        ]);
    }

    public function test_pricing_modes_are_isolated_per_branch_and_cloned_on_branch_creation(): void
    {
        $tierA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Grosir',
            'pricing_mode' => PricingTier::MODE_BASE_PRICE_PERCENTAGE,
            'percentage_markup' => 5,
        ]);

        $tierB = PricingTier::create([
            'branch_id' => $this->branchB->id,
            'name' => 'Grosir',
            'pricing_mode' => PricingTier::MODE_FOLLOW_BASE_PRICE,
            'percentage_markup' => 0,
        ]);

        $product = Product::create([
            'name' => 'Effect Boss ME-80',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'BOS-ME80',
            'price' => 4000000,
            'is_active' => true,
        ]);

        ProductBranchStock::create(['product_variant_id' => $variant->id, 'branch_id' => $this->branchA->id, 'stock' => 2, 'hpp' => 3000000]);
        ProductBranchStock::create(['product_variant_id' => $variant->id, 'branch_id' => $this->branchB->id, 'stock' => 2, 'hpp' => 3000000]);
        ProductBranchPrice::create(['product_variant_id' => $variant->id, 'branch_id' => $this->branchA->id, 'price' => 4000000, 'cost_price' => 3000000, 'hpp' => 3000000]);
        ProductBranchPrice::create(['product_variant_id' => $variant->id, 'branch_id' => $this->branchB->id, 'price' => 4200000, 'cost_price' => 3100000, 'hpp' => 3100000]);

        // Branch A computes +5% of 4,000,000 = 4,200,000; Branch B follows base price = 4,200,000; changing Branch A % only affects Branch A
        $tierA->update(['percentage_markup' => 10]);
        $this->assertSame(4400000, $variant->fresh()->priceForTier($tierA->id, $this->branchA->id));
        $this->assertSame(4200000, $variant->fresh()->priceForTier($tierB->id, $this->branchB->id));

        // CreateBranch clones pricing_mode & percentage_markup isolated for the new branch
        $newBranch = app(CreateBranch::class)->execute([
            'name' => 'CABANG JAKARTA',
            'store_name' => 'Diego Jakarta',
            'code' => 'JKT',
            'sku_prefix' => 'JKT',
            'is_active' => true,
        ]);

        $clonedTier = PricingTier::where('branch_id', $newBranch->id)->where('name', 'Grosir')->firstOrFail();
        $this->assertSame(PricingTier::MODE_BASE_PRICE_PERCENTAGE, $clonedTier->pricing_mode);
        $this->assertEquals(10.0, (float) $clonedTier->percentage_markup);

        $clonedTier->update(['pricing_mode' => PricingTier::MODE_MANUAL, 'percentage_markup' => 0]);
        $this->assertSame(PricingTier::MODE_BASE_PRICE_PERCENTAGE, $tierA->fresh()->pricing_mode);
        $this->assertEquals(10.0, (float) $tierA->fresh()->percentage_markup);
    }
}

