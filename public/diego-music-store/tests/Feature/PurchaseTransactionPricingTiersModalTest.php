<?php

namespace Tests\Feature;

use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\UpdatePurchaseTransaction;
use App\Actions\Product\UpdateProductVariantTierPrices;
use App\Helpers\PurchasePriceChangeHelper;
use App\Models\Branch;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseTransactionPricingTiersModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_non_censored_pricing_tiers_and_ignores_censored_tiers(): void
    {
        $product = Product::create([
            'name' => 'Gitar Elektrik Test',
            'category' => 'Gitar',
            'type' => 'physical',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Hitam',
            'sku' => 'GTR-TIER-01',
            'price' => 2000000,
            'cost_price' => 1400000,
            'hpp' => 1400000,
            'is_active' => true,
        ]);

        $retailTier = PricingTier::create([
            'name' => 'Harga Retail',
            'price_follows_hpp' => false,
            'censor_prices' => false,
        ]);

        $resellerTier = PricingTier::create([
            'name' => 'Harga Reseller',
            'price_follows_hpp' => false,
            'censor_prices' => false,
        ]);

        $censoredTier = PricingTier::create([
            'name' => 'Harga Modal Rahasia',
            'price_follows_hpp' => true,
            'censor_prices' => true,
        ]);

        ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $retailTier->id,
            'price' => 2000000,
        ]);

        ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $censoredTier->id,
            'price' => 1400000,
        ]);

        app(UpdateProductVariantTierPrices::class)->execute($variant->id, [
            ['pricing_tier_id' => $retailTier->id, 'new_price' => 2250000],
            ['pricing_tier_id' => $resellerTier->id, 'new_price' => 1850000],
            ['pricing_tier_id' => $censoredTier->id, 'new_price' => 9999999],
        ]);

        $this->assertEquals(2250000, $variant->fresh()->priceForTier($retailTier->id));
        $this->assertEquals(1850000, $variant->fresh()->priceForTier($resellerTier->id));
        // Censored tier must remain untouched
        $this->assertEquals(1400000, $variant->fresh()->priceForTier($censoredTier->id));
    }

    public function test_pricing_tiers_comparison_view_renders_variant_summary(): void
    {
        $product = Product::create([
            'name' => 'Keyboard Digital Test',
            'category' => 'Keyboard',
            'type' => 'physical',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '61 Key',
            'sku' => 'KBD-TIER-01',
            'price' => 3500000,
            'cost_price' => 2500000,
            'hpp' => 2500000,
            'is_active' => true,
        ]);

        $html = view('backoffice.purchase-transactions.pricing-tiers-comparison', [
            'variantId' => $variant->id,
            'newPrice' => 2700000,
        ])->render();

        $this->assertStringContainsString('KBD-TIER-01', $html);
        $this->assertStringContainsString('Keyboard Digital Test', $html);
        $this->assertStringContainsString('2.500.000', $html);
        $this->assertStringContainsString('2.700.000', $html);
    }

    public function test_price_change_helper_detects_buy_selling_and_tier_changes_per_branch_and_ignores_censored(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'sku_prefix' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'sku_prefix' => 'BET', 'is_active' => true]);

        $product = Product::create(['name' => 'Gitar Helper Test', 'type' => 'physical', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Natural',
            'sku' => 'GTR-HLP-01',
            'price' => 2000000,
            'cost_price' => 1400000,
            'hpp' => 1400000,
            'is_active' => true,
        ]);

        ProductBranchPrice::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'price' => 2000000, 'cost_price' => 1400000, 'hpp' => 1400000]);
        ProductBranchPrice::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'price' => 2500000, 'cost_price' => 1800000, 'hpp' => 1800000]);

        $tierA = PricingTier::create(['branch_id' => $branchA->id, 'name' => 'Grosir A', 'price_follows_hpp' => false, 'censor_prices' => false]);
        $censoredA = PricingTier::create(['branch_id' => $branchA->id, 'name' => 'Rahasia A', 'price_follows_hpp' => true, 'censor_prices' => true]);
        $tierB = PricingTier::create(['branch_id' => $branchB->id, 'name' => 'Grosir B', 'price_follows_hpp' => false, 'censor_prices' => false]);

        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $tierA->id, 'price' => 1800000]);
        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $censoredA->id, 'price' => 1400000]);
        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $tierB->id, 'price' => 2300000]);

        // No variant selected -> no changes
        $empty = PurchasePriceChangeHelper::evaluateItem(['price' => 999], $branchA->id);
        $this->assertFalse($empty['has_changes']);
        $this->assertNull($empty['message']);

        // Identical to Branch A master -> no changes (and censored/Branch B tiers ignored)
        $same = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1400000,
            'selling_price' => 2000000,
            'pending_tier_prices' => [
                ['pricing_tier_id' => $tierA->id, 'new_price' => 1800000],
                ['pricing_tier_id' => $censoredA->id, 'new_price' => 9999999],
                ['pricing_tier_id' => $tierB->id, 'new_price' => 9999999],
            ],
        ], $branchA->id);
        $this->assertFalse($same['has_changes']);

        // Only Buy Price changed -> detected
        $buyOnly = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1500000,
            'selling_price' => 2000000,
        ], $branchA->id);
        $this->assertTrue($buyOnly['has_changes']);
        $this->assertTrue($buyOnly['buy_price_changed']);
        $this->assertFalse($buyOnly['selling_price_changed']);
        $this->assertFalse($buyOnly['tier_prices_changed']);
        $this->assertStringContainsString('Harga Beli', (string) $buyOnly['message']);

        // Only Base Selling Price changed -> detected
        $sellOnly = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1400000,
            'selling_price' => 2100000,
        ], $branchA->id);
        $this->assertTrue($sellOnly['has_changes']);
        $this->assertTrue($sellOnly['selling_price_changed']);
        $this->assertStringContainsString('Harga Jual Dasar', (string) $sellOnly['message']);

        // Only Tier Price changed -> detected with tier name
        $tierOnly = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1400000,
            'selling_price' => 2000000,
            'pending_tier_prices' => [
                ['pricing_tier_id' => $tierA->id, 'new_price' => 1750000],
            ],
        ], $branchA->id);
        $this->assertTrue($tierOnly['has_changes']);
        $this->assertTrue($tierOnly['tier_prices_changed']);
        $this->assertSame(['Grosir A'], $tierOnly['changed_tier_names']);
        $this->assertStringContainsString('Grosir A', (string) $tierOnly['message']);

        // Combined changes
        $all = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1550000,
            'selling_price' => 2200000,
            'pending_tier_prices' => [
                ['pricing_tier_id' => $tierA->id, 'new_price' => 1900000],
            ],
        ], $branchA->id);
        $this->assertTrue($all['has_changes']);
        $this->assertTrue($all['buy_price_changed']);
        $this->assertTrue($all['selling_price_changed']);
        $this->assertTrue($all['tier_prices_changed']);

        // Same Branch A values evaluated against Branch B -> flagged because Branch B master differs
        $againstB = PurchasePriceChangeHelper::evaluateItem([
            'product_variant_id' => $variant->id,
            'price' => 1400000,
            'selling_price' => 2000000,
        ], $branchB->id);
        $this->assertTrue($againstB['has_changes']);
        $this->assertTrue($againstB['buy_price_changed']);
        $this->assertTrue($againstB['selling_price_changed']);
    }

    public function test_purchase_transaction_persists_pending_tier_prices_only_when_update_master_is_enabled_and_isolates_branches(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'sku_prefix' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'sku_prefix' => 'BET', 'is_active' => true]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$branchA->id, $branchB->id]);
        $this->actingAs($owner);

        $supplier = Supplier::create(['name' => 'PT Supplier Tier', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $product = Product::create(['name' => 'Bass Tier Test', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'BSS-TIER-01',
            'name' => 'Sunburst',
            'price' => 3000000,
            'cost_price' => 2000000,
            'hpp' => 2000000,
            'is_active' => true,
        ]);

        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'BSS-TIER-01', 'stock' => 2, 'hpp' => 2000000]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'BSS-TIER-01', 'stock' => 2, 'hpp' => 2000000]);
        ProductBranchPrice::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'price' => 3000000, 'cost_price' => 2000000, 'hpp' => 2000000]);
        ProductBranchPrice::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'price' => 3200000, 'cost_price' => 2100000, 'hpp' => 2100000]);

        $tierA = PricingTier::create(['branch_id' => $branchA->id, 'name' => 'Reseller A', 'price_follows_hpp' => false, 'censor_prices' => false]);
        $censoredA = PricingTier::create(['branch_id' => $branchA->id, 'name' => 'Modal Rahasia A', 'price_follows_hpp' => true, 'censor_prices' => true]);
        $tierB = PricingTier::create(['branch_id' => $branchB->id, 'name' => 'Reseller B', 'price_follows_hpp' => false, 'censor_prices' => false]);

        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $tierA->id, 'price' => 2700000]);
        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $censoredA->id, 'price' => 2000000]);
        ProductTierPrice::create(['product_variant_id' => $variant->id, 'pricing_tier_id' => $tierB->id, 'price' => 2900000]);

        // 1. update_cost_price = false -> tier prices must NOT change
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'warehouse_id' => $branchA->id,
            'purchase_type' => 'Tunai',
            'status' => 'draft',
            'items' => [[
                'product_variant_id' => $variant->id,
                'unit_id' => $unit->id,
                'qty_received' => 1,
                'price' => 2000000,
                'selling_price' => 3000000,
                'update_cost_price' => false,
                'pending_tier_prices' => [
                    ['pricing_tier_id' => $tierA->id, 'new_price' => 2850000],
                    ['pricing_tier_id' => $censoredA->id, 'new_price' => 9999999],
                ],
                'discount_value' => 0,
            ]],
        ]);

        $variant->refresh();
        $this->assertSame(2700000, $variant->priceForTier($tierA->id, $branchA->id));
        $this->assertSame(2000000, $variant->priceForTier($censoredA->id, $branchA->id));
        $this->assertSame(2900000, $variant->priceForTier($tierB->id, $branchB->id));

        // 2. UpdatePurchaseTransaction with update_cost_price = true -> updates Branch A non-censored tier only
        app(UpdatePurchaseTransaction::class)->execute($pt, [
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'warehouse_id' => $branchA->id,
            'purchase_type' => 'Tunai',
            'status' => 'draft',
            'items' => [[
                'product_variant_id' => $variant->id,
                'unit_id' => $unit->id,
                'qty_received' => 1,
                'price' => 2000000,
                'selling_price' => 3100000,
                'update_cost_price' => true,
                'pending_tier_prices' => [
                    ['pricing_tier_id' => $tierA->id, 'new_price' => 2850000],
                    ['pricing_tier_id' => $censoredA->id, 'new_price' => 9999999],
                    ['pricing_tier_id' => $tierB->id, 'new_price' => 8888888],
                ],
                'discount_value' => 0,
            ]],
        ]);

        $variant->refresh();
        $this->assertSame(3100000, $variant->priceForBranch($branchA->id));
        $this->assertSame(2850000, $variant->priceForTier($tierA->id, $branchA->id));
        $this->assertSame(2000000, $variant->priceForTier($censoredA->id, $branchA->id));
        // Branch B isolated
        $this->assertSame(3200000, $variant->priceForBranch($branchB->id));
        $this->assertSame(2900000, $variant->priceForTier($tierB->id, $branchB->id));
    }

    public function test_item_price_change_warning_view_renders_inline_message(): void
    {
        $html = view('backoffice.purchase-transactions.item-price-change-warning', [
            'message' => 'Harga Beli, Harga Jual Dasar berubah dari harga master cabang, tetapi "Update Master?" belum diaktifkan.',
        ])->render();

        $this->assertStringContainsString('Harga Beli, Harga Jual Dasar berubah', $html);
        $this->assertStringContainsString('Update Master?', $html);
    }
}

