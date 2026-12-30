<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\DiscountEvent\DeleteDiscountEvent;
use App\Actions\DiscountEvent\SaveDiscountEvent;
use App\Actions\DiscountEvent\ToggleDiscountEventActive;
use App\Helpers\ProductHelper;
use App\Livewire\POS;
use App\Livewire\PosCatalog;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\DiscountEvent;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DiscountEventTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branchA;
    protected Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->user = User::factory()->create([
            'name' => 'Owner Promo',
            'username' => 'owner_promo',
            'email' => 'owner_promo@example.com',
        ]);
        $this->user->assignRole($ownerRole);

        $this->branchA = Branch::create([
            'name' => 'Cabang A',
            'store_name' => 'Diego A',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'name' => 'Cabang B',
            'store_name' => 'Diego B',
            'is_active' => true,
        ]);

        $this->user->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($this->user);
        session(['pos_active_branch_id' => $this->branchA->id]);
    }

    private function createProductWithBranchPrice(
        Branch $branch,
        string $name,
        int $price,
        int $hpp,
        float $staticDiscountValue = 0,
        string $staticDiscountType = 'percent',
        string $productType = 'physical',
        string $category = 'Gitar'
    ): ProductVariant {
        $product = Product::create([
            'name' => $name,
            'type' => $productType,
            'category' => $category,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standar',
            'sku' => 'SKU-' . uniqid(),
            'price' => 0,
            'cost_price' => 0,
            'hpp' => 0,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'stock' => 10,
            'hpp' => $hpp,
        ]);

        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'price' => $price,
            'cost_price' => $hpp,
            'hpp' => $hpp,
            'discount_value' => $staticDiscountValue,
            'discount_type' => $staticDiscountType,
        ]);

        return $variant->fresh(['product', 'branchPrices', 'branchStocks']);
    }

    public function test_save_and_toggle_enforce_single_active_event_per_branch_and_isolate_branches(): void
    {
        $save = app(SaveDiscountEvent::class);
        $toggle = app(ToggleDiscountEventActive::class);
        $delete = app(DeleteDiscountEvent::class);

        $eventA1 = $save->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo Natal',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        $eventB1 = $save->execute([
            'branch_id' => $this->branchB->id,
            'name' => 'Promo Natal', // Same name allowed in different branch
            'min_margin_percent' => 30,
            'max_discount_percent' => 40,
            'is_active' => true,
        ]);

        $this->assertTrue($eventA1->is_active);
        $this->assertTrue($eventB1->is_active);

        // Activating a second event in Branch A deactivates eventA1, NOT eventB1
        $eventA2 = $save->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo Tahun Baru',
            'min_margin_percent' => 25,
            'max_discount_percent' => 35,
            'is_active' => true,
        ]);

        $this->assertFalse($eventA1->fresh()->is_active);
        $this->assertTrue($eventA2->fresh()->is_active);
        $this->assertTrue($eventB1->fresh()->is_active);
        $this->assertSame($eventA2->id, DiscountEvent::activeForBranch($this->branchA->id)?->id);
        $this->assertSame($eventB1->id, DiscountEvent::activeForBranch($this->branchB->id)?->id);

        // Toggling eventA1 back on switches off eventA2 only
        $toggle->execute($eventA1, true);
        $this->assertTrue($eventA1->fresh()->is_active);
        $this->assertFalse($eventA2->fresh()->is_active);
        $this->assertTrue($eventB1->fresh()->is_active);
        $this->assertSame($eventA1->id, DiscountEvent::activeForBranch($this->branchA->id)?->id);

        // Deleting active event clears branch cache
        $delete->execute($eventA1);
        $this->assertNull(DiscountEvent::activeForBranch($this->branchA->id));
        $this->assertSame($eventB1->id, DiscountEvent::activeForBranch($this->branchB->id)?->id);
    }

    public function test_pos_catalog_shows_active_event_banner_overrides_static_discount_and_reverts_when_disabled(): void
    {
        // Product with static 10% discount, Price 200k, HPP 100k
        $highMargin = $this->createProductWithBranchPrice($this->branchA, 'Gitar Margin Besar', 200000, 100000, 10, 'percent');
        // Product with static 15% discount, Price 120k, HPP 100k (below 20% margin => 0% under event)
        $thinMargin = $this->createProductWithBranchPrice($this->branchA, 'Gitar Margin Tipis', 120000, 100000, 15, 'percent');

        $event = app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Natal & Tahun Baru',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        // High margin gets 37% (overrides 10% static)
        $summaryHigh = ProductHelper::calculateCatalogPricingSummary($highMargin->product, $highMargin, $this->branchA->id);
        $this->assertTrue($summaryHigh['has_discount']);
        $this->assertTrue($summaryHigh['is_event_discount']);
        $this->assertSame('Natal & Tahun Baru', $summaryHigh['event_name']);
        $this->assertSame(37.0, $summaryHigh['discount_value']);
        $this->assertSame(126000, $summaryHigh['net_price']);
        $this->assertStringContainsString('Promo: Natal & Tahun Baru', $summaryHigh['copy_text']);

        // Thin margin does not qualify for event -> falls back to its 15% static product discount
        $summaryThin = ProductHelper::calculateCatalogPricingSummary($thinMargin->product, $thinMargin, $this->branchA->id);
        $this->assertTrue($summaryThin['has_discount']);
        $this->assertFalse($summaryThin['is_event_discount']);
        $this->assertNull($summaryThin['event_name']);
        $this->assertSame(15.0, $summaryThin['discount_value']);
        $this->assertSame(102000, $summaryThin['net_price']);

        // Catalog Livewire page shows banner in Branch A
        Livewire::test(PosCatalog::class)
            ->assertSee('Event Promo Aktif: Natal & Tahun Baru')
            ->assertSee('Up To 50%')
            ->assertSee('37%');

        // Branch B does NOT see Branch A's active event
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(PosCatalog::class)
            ->assertDontSee('Event Promo Aktif: Natal & Tahun Baru');

        // Deactivate event in Branch A => reverts to static discount
        app(ToggleDiscountEventActive::class)->execute($event, false);
        $reverted = ProductHelper::calculateCatalogPricingSummary($highMargin->product, $highMargin, $this->branchA->id);
        $this->assertTrue($reverted['has_discount']);
        $this->assertFalse($reverted['is_event_discount']);
        $this->assertSame(10.0, $reverted['discount_value']);
        $this->assertSame(180000, $reverted['net_price']);
    }

    public function test_pos_cart_auto_applies_event_discount_and_recalculates_on_tier_change(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);
        $memberTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Member',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Base price 200k, HPP 100k, static 5% discount
        $variant = $this->createProductWithBranchPrice($this->branchA, 'Keyboard Promo', 200000, 100000, 5, 'percent');

        // Member tier price = 150k => minSellingPrice = 125k => raw = (150k-125k)/150k = 16.67% => floor = 16%
        ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $memberTier->id,
            'price' => 150000,
            'is_manual_override' => true,
        ]);

        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Nataru 2026',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $variant->id);

        $cart = $component->get('cart');
        $this->assertSame(37, (int) $cart[$variant->id]['discount_value']);
        $this->assertSame('percent', $cart[$variant->id]['discount_type']);
        $this->assertSame('Nataru 2026', $cart[$variant->id]['discount_event_name']);
        $this->assertSame(74000, (int) $cart[$variant->id]['discount_amount']);

        // Switching item pricing tier recalculates event discount dynamically
        $component->call('updateItemPricingTier', $variant->id, $memberTier->id);
        $cartAfterItemTier = $component->get('cart');
        $this->assertSame(150000, (int) $cartAfterItemTier[$variant->id]['price']);
        $this->assertSame(16, (int) $cartAfterItemTier[$variant->id]['discount_value']);
        $this->assertSame(24000, (int) $cartAfterItemTier[$variant->id]['discount_amount']);

        // Switching global pricing tier recalculates event discount dynamically
        $component->call('setPricingTier', $retailTier->id);
        $cartAfterGlobalTier = $component->get('cart');
        $this->assertSame(200000, (int) $cartAfterGlobalTier[$variant->id]['price']);
        $this->assertSame(37, (int) $cartAfterGlobalTier[$variant->id]['discount_value']);
    }

    public function test_max_discount_amount_caps_catalog_and_pos_cart_discount_and_isolates_branches(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Price 10jt, HPP 4jt => minSellingPrice = 5jt => raw 50% (5jt) => capped at Rp 1.500.000
        $variantA = $this->createProductWithBranchPrice($this->branchA, 'Gitar Premium', 10000000, 4000000);

        $event = app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo Cap Nominal',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'max_discount_amount' => '1.500.000',
            'is_active' => true,
        ]);

        $this->assertSame(1500000, $event->max_discount_amount);

        $summary = ProductHelper::calculateCatalogPricingSummary($variantA->product, $variantA, $this->branchA->id);
        $this->assertTrue($summary['has_discount']);
        $this->assertTrue($summary['is_event_discount']);
        $this->assertSame('fixed', $summary['discount_type']);
        $this->assertSame(1500000, $summary['discount_amount']);
        $this->assertSame(8500000, $summary['net_price']);
        $this->assertSame('Rp 1.500.000', $summary['discount_label']);

        // Catalog Livewire page in Branch A shows cap label and capped net price
        Livewire::test(PosCatalog::class)
            ->assertSee('Maks. Rp 1.500.000')
            ->assertSee('Rp 8.500.000');

        // Branch B does NOT see Branch A's active event
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(PosCatalog::class)
            ->assertDontSee('Promo Cap Nominal')
            ->assertDontSee('Maks. Rp 1.500.000');

        // Switch back to Branch A and verify POS cart uses fixed discount capped at Rp 1.500.000
        session(['pos_active_branch_id' => $this->branchA->id]);
        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $variantA->id);

        $cart = $component->get('cart');
        $this->assertSame('fixed', $cart[$variantA->id]['discount_type']);
        $this->assertSame(1500000, (int) $cart[$variantA->id]['discount_value']);
        $this->assertSame(1500000, (int) $cart[$variantA->id]['discount_amount']);
        $this->assertSame('Promo Cap Nominal', $cart[$variantA->id]['discount_event_name']);
    }

    public function test_category_and_min_product_price_filters_apply_across_catalog_pos_and_isolate_branches(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Eligible: category Gitar & price 1jt >= 500k
        $eligible = $this->createProductWithBranchPrice($this->branchA, 'Gitar Akustik Pro', 1000000, 500000, 0, 'percent', 'physical', 'Gitar');
        // Excluded by min price: category Gitar & price 300k < 500k
        $tooCheap = $this->createProductWithBranchPrice($this->branchA, 'Gitar Mini Anak', 300000, 100000, 0, 'percent', 'physical', 'Gitar');
        // Excluded by category: category Aksesoris & price 1jt >= 500k
        $wrongCat = $this->createProductWithBranchPrice($this->branchA, 'Hardcase Custom', 1000000, 500000, 0, 'percent', 'physical', 'Aksesoris');
        // Branch B product (not affected by Branch A's event)
        $branchBProduct = $this->createProductWithBranchPrice($this->branchB, 'Gitar Cabang B', 1000000, 500000, 0, 'percent', 'physical', 'Gitar');

        $event = app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo Gitar Pilihan',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'category_scope' => 'selected',
            'included_categories' => ['Gitar'],
            'min_product_price' => '500.000',
            'is_active' => true,
        ]);

        $this->assertSame(['Gitar'], $event->included_categories);
        $this->assertSame(500000, $event->min_product_price);

        // Catalog pricing summary
        $sumEligible = ProductHelper::calculateCatalogPricingSummary($eligible->product, $eligible, $this->branchA->id);
        $sumTooCheap = ProductHelper::calculateCatalogPricingSummary($tooCheap->product, $tooCheap, $this->branchA->id);
        $sumWrongCat = ProductHelper::calculateCatalogPricingSummary($wrongCat->product, $wrongCat, $this->branchA->id);
        $sumBranchB = ProductHelper::calculateCatalogPricingSummary($branchBProduct->product, $branchBProduct, $this->branchB->id);

        $this->assertTrue($sumEligible['has_discount']);
        $this->assertTrue($sumEligible['is_event_discount']);
        $this->assertFalse($sumTooCheap['has_discount']);
        $this->assertFalse($sumWrongCat['has_discount']);
        $this->assertFalse($sumBranchB['has_discount']);

        // POS Cart
        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $eligible->id)
            ->call('addToCart', $tooCheap->id)
            ->call('addToCart', $wrongCat->id);

        $cart = $component->get('cart');
        $this->assertGreaterThan(0, (int) $cart[$eligible->id]['discount_amount']);
        $this->assertSame('Promo Gitar Pilihan', $cart[$eligible->id]['discount_event_name']);
        $this->assertSame(0, (int) $cart[$tooCheap->id]['discount_amount']);
        $this->assertNull($cart[$tooCheap->id]['discount_event_name']);
        $this->assertSame(0, (int) $cart[$wrongCat->id]['discount_amount']);
        $this->assertNull($cart[$wrongCat->id]['discount_event_name']);
    }

    public function test_create_branch_clones_discount_events_isolated_and_inactive(): void
    {
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Grand Sale Template',
            'min_margin_percent' => 22,
            'max_discount_percent' => 45,
            'max_discount_amount' => 1500000,
            'category_scope' => 'selected',
            'included_categories' => ['Gitar', 'Keyboard'],
            'min_product_price' => 500000,
            'is_active' => true,
            'description' => 'Template promo tahunan',
        ]);

        $newBranch = CreateBranch::execute([
            'name' => 'Cabang Baru C',
            'store_name' => 'Diego C',
            'is_active' => true,
        ]);

        $cloned = DiscountEvent::query()
            ->where('branch_id', $newBranch->id)
            ->where('name', 'Grand Sale Template')
            ->first();

        $this->assertNotNull($cloned);
        $this->assertFalse($cloned->is_active);
        $this->assertSame(22.0, (float) $cloned->min_margin_percent);
        $this->assertSame(45.0, (float) $cloned->max_discount_percent);
        $this->assertSame(1500000, $cloned->max_discount_amount);
        $this->assertSame(['Gitar', 'Keyboard'], $cloned->included_categories);
        $this->assertSame(500000, $cloned->min_product_price);
        $this->assertSame('Template promo tahunan', $cloned->description);
        $this->assertNull(DiscountEvent::activeForBranch($newBranch->id));

        // Modifying cloned event does NOT affect Branch A
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $newBranch->id,
            'name' => 'Grand Sale Template',
            'min_margin_percent' => 35,
            'max_discount_percent' => 25,
            'max_discount_amount' => 500000,
            'category_scope' => 'all',
            'min_product_price' => 0,
            'is_active' => true,
        ], $cloned);

        $source = DiscountEvent::query()
            ->where('branch_id', $this->branchA->id)
            ->where('name', 'Grand Sale Template')
            ->firstOrFail();

        $this->assertSame(22.0, (float) $source->min_margin_percent);
        $this->assertSame(45.0, (float) $source->max_discount_percent);
        $this->assertSame(1500000, $source->max_discount_amount);
        $this->assertSame(['Gitar', 'Keyboard'], $source->included_categories);
        $this->assertSame(500000, $source->min_product_price);
        $this->assertTrue($source->is_active);
    }

    public function test_pos_cart_can_cancel_event_discount_and_revert_price_to_original(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);
        $memberTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Member',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Base price 200k, HPP 100k, no static discount => event discount 37% (74k) => net 126k
        $variant = $this->createProductWithBranchPrice($this->branchA, 'Gitar Cancel Promo', 200000, 100000, 0, 'percent');
        ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $memberTier->id,
            'price' => 150000,
            'is_manual_override' => true,
        ]);

        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Nataru 2026',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $variant->id);

        $cart = $component->get('cart');
        $this->assertSame('Nataru 2026', $cart[$variant->id]['discount_event_name']);
        $this->assertSame(74000, (int) $cart[$variant->id]['discount_amount']);
        $this->assertFalse($cart[$variant->id]['event_discount_cancelled']);
        $this->assertSame(126000, (int) $component->get('subtotal'));
        $this->assertSame(126000, (int) $component->get('grandTotal'));
        $component->assertSee('Batalkan Diskon');

        // Cancel event discount on the cart item
        $component->call('cancelItemEventDiscount', $variant->id);

        $cartAfterCancel = $component->get('cart');
        $this->assertSame(0, (int) $cartAfterCancel[$variant->id]['discount_value']);
        $this->assertSame(0, (int) $cartAfterCancel[$variant->id]['discount_amount']);
        $this->assertNull($cartAfterCancel[$variant->id]['discount_event_name']);
        $this->assertTrue($cartAfterCancel[$variant->id]['event_discount_cancelled']);
        $this->assertSame(200000, (int) $component->get('subtotal'));
        $this->assertSame(200000, (int) $component->get('grandTotal'));
        $component->assertDontSee('Batalkan Diskon');

        // Increasing qty keeps event discount cancelled
        $component->call('updateQty', $variant->id, 1);
        $cartAfterQty = $component->get('cart');
        $this->assertSame(2, (int) $cartAfterQty[$variant->id]['qty']);
        $this->assertSame(0, (int) $cartAfterQty[$variant->id]['discount_amount']);
        $this->assertNull($cartAfterQty[$variant->id]['discount_event_name']);
        $this->assertSame(400000, (int) $component->get('subtotal'));

        // Switching item pricing tier keeps event discount cancelled
        $component->call('updateItemPricingTier', $variant->id, $memberTier->id);
        $cartAfterItemTier = $component->get('cart');
        $this->assertSame(150000, (int) $cartAfterItemTier[$variant->id]['price']);
        $this->assertSame(0, (int) $cartAfterItemTier[$variant->id]['discount_amount']);
        $this->assertNull($cartAfterItemTier[$variant->id]['discount_event_name']);
        $this->assertSame(300000, (int) $component->get('subtotal'));

        // Switching global pricing tier keeps event discount cancelled
        $component->call('setPricingTier', $retailTier->id);
        $cartAfterGlobalTier = $component->get('cart');
        $this->assertSame(200000, (int) $cartAfterGlobalTier[$variant->id]['price']);
        $this->assertSame(0, (int) $cartAfterGlobalTier[$variant->id]['discount_amount']);
        $this->assertNull($cartAfterGlobalTier[$variant->id]['discount_event_name']);
        $this->assertSame(400000, (int) $component->get('subtotal'));

        // Cashier without fo.pos.discount can still cancel auto-applied event discount
        $kasirRole = Role::firstOrCreate(['name' => 'kasir_no_discount', 'guard_name' => 'web']);
        $kasir = User::factory()->create([
            'name' => 'Kasir Biasa',
            'username' => 'kasir_biasa',
            'email' => 'kasir_biasa@example.com',
        ]);
        $kasir->assignRole($kasirRole);
        $kasir->branches()->attach([$this->branchA->id]);
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fo.access', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fo.pos.view', 'guard_name' => 'web']);
        $kasirRole->givePermissionTo(['fo.access', 'fo.pos.view']);

        $this->actingAs($kasir);
        $kasirComponent = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $variant->id);

        $this->assertSame(74000, (int) $kasirComponent->get('cart')[$variant->id]['discount_amount']);
        $kasirComponent->call('cancelItemEventDiscount', $variant->id);
        $this->assertSame(0, (int) $kasirComponent->get('cart')[$variant->id]['discount_amount']);
        $this->assertSame(200000, (int) $kasirComponent->get('subtotal'));
    }

    public function test_pos_cart_cancel_event_discount_reverts_to_static_product_discount_when_configured(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);
        $memberTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Member',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Base price 200k, HPP 100k, static 10% discount => event discount 37% (74k) overrides static 10%
        $variantWithStatic = $this->createProductWithBranchPrice($this->branchA, 'Gitar Diskon Bawaan', 200000, 100000, 10, 'percent');
        ProductTierPrice::create([
            'product_variant_id' => $variantWithStatic->id,
            'pricing_tier_id' => $memberTier->id,
            'price' => 150000,
            'is_manual_override' => true,
        ]);

        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Nataru 2026',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $variantWithStatic->id);

        $cart = $component->get('cart');
        $this->assertSame(37, (int) $cart[$variantWithStatic->id]['discount_value']);
        $this->assertSame(74000, (int) $cart[$variantWithStatic->id]['discount_amount']);
        $this->assertSame('Nataru 2026', $cart[$variantWithStatic->id]['discount_event_name']);
        $this->assertSame(126000, (int) $component->get('subtotal'));

        // Cancelling event discount reverts to static 10% product discount (20k => subtotal 180k)
        $component->call('cancelItemEventDiscount', $variantWithStatic->id);

        $cartAfterCancel = $component->get('cart');
        $this->assertEquals(10, $cartAfterCancel[$variantWithStatic->id]['discount_value']);
        $this->assertSame('percent', $cartAfterCancel[$variantWithStatic->id]['discount_type']);
        $this->assertSame(20000, (int) $cartAfterCancel[$variantWithStatic->id]['discount_amount']);
        $this->assertNull($cartAfterCancel[$variantWithStatic->id]['discount_event_name']);
        $this->assertTrue($cartAfterCancel[$variantWithStatic->id]['event_discount_cancelled']);
        $this->assertSame(180000, (int) $component->get('subtotal'));
        $component->assertDontSee('Batalkan Diskon');

        // Switching tier keeps event discount cancelled and recalculates static 10% discount
        $component->call('updateItemPricingTier', $variantWithStatic->id, $memberTier->id);
        $cartAfterTier = $component->get('cart');
        $this->assertSame(150000, (int) $cartAfterTier[$variantWithStatic->id]['price']);
        $this->assertEquals(10, $cartAfterTier[$variantWithStatic->id]['discount_value']);
        $this->assertSame(15000, (int) $cartAfterTier[$variantWithStatic->id]['discount_amount']);
        $this->assertNull($cartAfterTier[$variantWithStatic->id]['discount_event_name']);
        $this->assertSame(135000, (int) $component->get('subtotal'));
    }

    public function test_pos_can_add_product_with_custom_discount_from_search_modal(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Base price 200k, HPP 100k, active event discount 37%
        $variantA = $this->createProductWithBranchPrice($this->branchA, 'Gitar Modal Disc A', 200000, 100000, 5, 'percent');
        $variantB = $this->createProductWithBranchPrice($this->branchA, 'Gitar Modal Disc B', 200000, 100000, 0, 'percent');

        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Nataru 2026',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => 'open',
        ]);

        // 1. ProductSearchModal shows discount input in POS mode for owner (has fo.pos.discount)
        Livewire::test(\App\Livewire\Pos\ProductSearchModal::class, [
            'branchId' => $this->branchA->id,
            'pricingTierId' => $retailTier->id,
            'mode' => 'pos',
        ])
            ->set('show', true)
            ->assertSee('Disc 0');

        // Hidden in barcode mode
        Livewire::test(\App\Livewire\Pos\ProductSearchModal::class, [
            'branchId' => $this->branchA->id,
            'pricingTierId' => $retailTier->id,
            'mode' => 'barcode',
        ])
            ->set('show', true)
            ->assertDontSee('Disc 0');

        // Hidden for cashier without fo.pos.discount
        $kasirRole = Role::firstOrCreate(['name' => 'kasir_modal_no_disc', 'guard_name' => 'web']);
        $kasir = User::factory()->create([
            'name' => 'Kasir Modal Biasa',
            'username' => 'kasir_modal_biasa',
            'email' => 'kasir_modal_biasa@example.com',
        ]);
        $kasir->assignRole($kasirRole);
        $kasir->branches()->attach([$this->branchA->id]);
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fo.access', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fo.pos.view', 'guard_name' => 'web']);
        $kasirRole->givePermissionTo(['fo.access', 'fo.pos.view']);

        $this->actingAs($kasir);
        Livewire::test(\App\Livewire\Pos\ProductSearchModal::class, [
            'branchId' => $this->branchA->id,
            'pricingTierId' => $retailTier->id,
            'mode' => 'pos',
        ])
            ->set('show', true)
            ->assertDontSee('Disc 0');

        // 2. Owner dispatches pos-add-to-cart with custom percent & fixed discount (overrides event discount)
        $this->actingAs($this->user);
        $component = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->dispatch('pos-add-to-cart', variantId: $variantA->id, customDiscountValue: 15, customDiscountType: 'percent');

        $cartA = $component->get('cart');
        $this->assertSame(15, (int) $cartA[$variantA->id]['discount_value']);
        $this->assertSame('percent', $cartA[$variantA->id]['discount_type']);
        $this->assertSame(30000, (int) $cartA[$variantA->id]['discount_amount']);
        $this->assertNull($cartA[$variantA->id]['discount_event_name']);
        $this->assertTrue($cartA[$variantA->id]['event_discount_cancelled']);
        $this->assertSame(170000, (int) $component->get('subtotal'));

        $component->dispatch('pos-add-to-cart', variantId: $variantB->id, customDiscountValue: 25000, customDiscountType: 'fixed');
        $cartB = $component->get('cart');
        $this->assertSame(25000, (int) $cartB[$variantB->id]['discount_value']);
        $this->assertSame('fixed', $cartB[$variantB->id]['discount_type']);
        $this->assertSame(25000, (int) $cartB[$variantB->id]['discount_amount']);
        $this->assertNull($cartB[$variantB->id]['discount_event_name']);
        $this->assertTrue($cartB[$variantB->id]['event_discount_cancelled']);
        $this->assertSame(345000, (int) $component->get('subtotal'));

        // 3. Updating discount from modal for an item already in cart recalculates immediately
        $component->dispatch('pos-set-item-discount', variantId: $variantA->id, discountValue: 50000, discountType: 'fixed');
        $cartAfterUpdate = $component->get('cart');
        $this->assertSame(50000, (int) $cartAfterUpdate[$variantA->id]['discount_value']);
        $this->assertSame('fixed', $cartAfterUpdate[$variantA->id]['discount_type']);
        $this->assertSame(50000, (int) $cartAfterUpdate[$variantA->id]['discount_amount']);
        $this->assertSame(325000, (int) $component->get('subtotal'));
    }

    public function test_non_qualifying_product_falls_back_to_static_discount_across_pos_catalog_and_barcode(): void
    {
        // High margin qualifies for event (37% overrides 10% static)
        $qualifying = $this->createProductWithBranchPrice($this->branchA, 'Gitar Event', 200000, 100000, 10, 'percent');
        // Low price fails min_product_price (50000) -> falls back to 10% static product discount
        $lowPrice = $this->createProductWithBranchPrice($this->branchA, 'Pick Gitar', 40000, 10000, 10, 'percent');
        // Thin margin fails min_margin_percent -> falls back to 15% static product discount
        $thinMargin = $this->createProductWithBranchPrice($this->branchA, 'Gitar Tipis', 120000, 100000, 15, 'percent');

        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Year End Fallback',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'min_product_price' => 50000,
            'is_active' => true,
        ]);

        // 1. Catalog summary
        $catQual = ProductHelper::calculateCatalogPricingSummary($qualifying->product, $qualifying, $this->branchA->id);
        $this->assertTrue($catQual['is_event_discount']);
        $this->assertSame(37.0, $catQual['discount_value']);

        $catLow = ProductHelper::calculateCatalogPricingSummary($lowPrice->product, $lowPrice, $this->branchA->id);
        $this->assertTrue($catLow['has_discount']);
        $this->assertFalse($catLow['is_event_discount']);
        $this->assertSame(10.0, $catLow['discount_value']);
        $this->assertSame(36000, $catLow['net_price']);

        $catThin = ProductHelper::calculateCatalogPricingSummary($thinMargin->product, $thinMargin, $this->branchA->id);
        $this->assertTrue($catThin['has_discount']);
        $this->assertFalse($catThin['is_event_discount']);
        $this->assertSame(15.0, $catThin['discount_value']);
        $this->assertSame(102000, $catThin['net_price']);

        // 2. POS cart
        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opening_balance' => 0,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $pos = Livewire::test(POS::class)
            ->call('addToCart', $qualifying->id)
            ->call('addToCart', $lowPrice->id)
            ->call('addToCart', $thinMargin->id);

        $cart = $pos->get('cart');
        $this->assertSame('Year End Fallback', $cart[$qualifying->id]['discount_event_name']);
        $this->assertSame(37, (int) $cart[$qualifying->id]['discount_value']);

        $this->assertNull($cart[$lowPrice->id]['discount_event_name']);
        $this->assertSame(10, (int) $cart[$lowPrice->id]['discount_value']);
        $this->assertSame(4000, (int) $cart[$lowPrice->id]['discount_amount']);

        $this->assertNull($cart[$thinMargin->id]['discount_event_name']);
        $this->assertSame(15, (int) $cart[$thinMargin->id]['discount_value']);
        $this->assertSame(18000, (int) $cart[$thinMargin->id]['discount_amount']);

        // 3. Barcode print queue fallback
        $barcode = Livewire::test(\App\Livewire\PosBarcodePrint::class)
            ->call('addVariant', $qualifying->id)
            ->call('addVariant', $lowPrice->id);

        $queue = collect($barcode->get('printQueue'))->keyBy('variant_id');
        $this->assertTrue($queue[$qualifying->id]['has_event_discount']);
        $this->assertSame('Year End Fallback', $queue[$qualifying->id]['event_name']);
        $this->assertSame(126000, (int) $queue[$qualifying->id]['promo_price']);

        $this->assertTrue($queue[$lowPrice->id]['has_discount']);
        $this->assertFalse($queue[$lowPrice->id]['has_event_discount']);
        $this->assertNull($queue[$lowPrice->id]['event_name']);
        $this->assertSame(36000, (int) $queue[$lowPrice->id]['promo_price']);
    }

    public function test_discount_event_filters_by_sale_category_and_clones_in_new_branch(): void
    {
        \App\Models\SaleCategory::firstOrCreate(
            ['branch_id' => $this->branchA->id, 'name' => 'Store'],
            ['prefix' => 'INV-S', 'is_default' => true]
        );
        \App\Models\SaleCategory::firstOrCreate(
            ['branch_id' => $this->branchA->id, 'name' => 'DISTRIBUSI'],
            ['prefix' => 'INV-D', 'is_default' => false]
        );

        $variant = $this->createProductWithBranchPrice($this->branchA, 'Gitar Sale Cat', 200000, 100000, 10, 'percent');

        $event = app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail Only Promo',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'sale_category_scope' => 'selected',
            'included_sale_categories' => ['Store'],
            'is_active' => true,
        ]);

        $this->assertSame(['Store'], $event->included_sale_categories);
        $this->assertTrue($event->matchesSaleCategory('Store'));
        $this->assertFalse($event->matchesSaleCategory('DISTRIBUSI'));

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opening_balance' => 0,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $pos = Livewire::test(POS::class)
            ->set('saleCategory', 'Store')
            ->call('addToCart', $variant->id);

        // Under 'Store' -> Event Discount applies (37%)
        $cartStore = $pos->get('cart');
        $this->assertSame('Retail Only Promo', $cartStore[$variant->id]['discount_event_name']);
        $this->assertSame(37, (int) $cartStore[$variant->id]['discount_value']);

        // Switch to 'DISTRIBUSI' -> Event dropped, falls back to static 10%
        $pos->set('saleCategory', 'DISTRIBUSI');
        $cartDist = $pos->get('cart');
        $this->assertNull($cartDist[$variant->id]['discount_event_name']);
        $this->assertSame(10, (int) $cartDist[$variant->id]['discount_value']);
        $this->assertSame(20000, (int) $cartDist[$variant->id]['discount_amount']);

        // Switch back to 'Store' -> Event re-applies (37%)
        $pos->set('saleCategory', 'Store');
        $cartBack = $pos->get('cart');
        $this->assertSame('Retail Only Promo', $cartBack[$variant->id]['discount_event_name']);
        $this->assertSame(37, (int) $cartBack[$variant->id]['discount_value']);

        // Branch isolation: Branch B has no event, CreateBranch clones included_sale_categories inactive
        $this->assertNull(DiscountEvent::activeForBranch($this->branchB->id));
        $newBranch = app(CreateBranch::class)->execute([
            'name' => 'Cabang C',
            'store_name' => 'Diego C',
            'is_active' => true,
        ]);
        $clonedEvent = DiscountEvent::query()
            ->where('branch_id', $newBranch->id)
            ->where('name', 'Retail Only Promo')
            ->first();
        $this->assertNotNull($clonedEvent);
        $this->assertFalse($clonedEvent->is_active);
        $this->assertSame(['Store'], $clonedEvent->included_sale_categories);
    }

    public function test_event_discount_protects_larger_or_equal_static_product_discount_across_surfaces_and_isolates_branches(): void
    {
        $retailTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);
        $memberTier = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Member',
            'pricing_mode' => PricingTier::MODE_MANUAL,
        ]);

        // Product A: price 200k, HPP 148k, static 10% (20k) vs event 7% (14k) => protected
        $productA = $this->createProductWithBranchPrice($this->branchA, 'Gitar Diskon Asli Besar', 200000, 148000, 10, 'percent');
        // Product B: price 200k, HPP 144k, static 10% (20k) vs event 10% (20k) => protected (tie goes to static)
        $productB = $this->createProductWithBranchPrice($this->branchA, 'Gitar Diskon Asli Sama', 200000, 144000, 10, 'percent');
        // Product C: price 1jt, HPP 720k, static fixed 150k vs event 10% (100k) => protected
        $productC = $this->createProductWithBranchPrice($this->branchA, 'Gitar Diskon Nominal Besar', 1000000, 720000, 150000, 'fixed');
        // Product D: price 200k, HPP 100k, static 10% (20k) vs event 37% (74k) => applies event
        // Member tier = 155k => minSellingPrice 125k => raw = 19.35% => event 19% (29.450) > 15.500
        // Member tier = 135k => minSellingPrice 125k => raw = 7.41% => event 7% (9.450) < 13.500 => reverts to static 10%
        $productD = $this->createProductWithBranchPrice($this->branchA, 'Gitar Event Lebih Besar', 200000, 100000, 10, 'percent');
        ProductTierPrice::create([
            'product_variant_id' => $productD->id,
            'pricing_tier_id' => $memberTier->id,
            'price' => 135000,
            'is_manual_override' => true,
        ]);

        // Active Event in Branch A
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo Akhir Tahun',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        // 1. Catalog pricing summary & PosCatalog Livewire
        $sumA = ProductHelper::calculateCatalogPricingSummary($productA->product, $productA, $this->branchA->id);
        $this->assertTrue($sumA['has_discount']);
        $this->assertFalse($sumA['is_event_discount']);
        $this->assertNull($sumA['event_name']);
        $this->assertSame(10.0, $sumA['discount_value']);
        $this->assertSame(180000, $sumA['net_price']);

        $sumB = ProductHelper::calculateCatalogPricingSummary($productB->product, $productB, $this->branchA->id);
        $this->assertTrue($sumB['has_discount']);
        $this->assertFalse($sumB['is_event_discount']);
        $this->assertSame(10.0, $sumB['discount_value']);
        $this->assertSame(180000, $sumB['net_price']);

        $sumC = ProductHelper::calculateCatalogPricingSummary($productC->product, $productC, $this->branchA->id);
        $this->assertTrue($sumC['has_discount']);
        $this->assertFalse($sumC['is_event_discount']);
        $this->assertSame('fixed', $sumC['discount_type']);
        $this->assertSame(150000, $sumC['discount_amount']);
        $this->assertSame(850000, $sumC['net_price']);

        $sumD = ProductHelper::calculateCatalogPricingSummary($productD->product, $productD, $this->branchA->id);
        $this->assertTrue($sumD['has_discount']);
        $this->assertTrue($sumD['is_event_discount']);
        $this->assertSame('Promo Akhir Tahun', $sumD['event_name']);
        $this->assertSame(37.0, $sumD['discount_value']);
        $this->assertSame(126000, $sumD['net_price']);

        Livewire::test(PosCatalog::class)
            ->assertSee('Rp 180.000')
            ->assertSee('Rp 850.000')
            ->assertSee('Rp 126.000')
            ->assertSee('37%');

        // 2. POS Cart (including tier switch dropping event below static)
        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->user->id,
            'opening_balance' => 0,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $pos = Livewire::test(POS::class)
            ->set('selectedPricingTierId', $retailTier->id)
            ->call('addToCart', $productA->id)
            ->call('addToCart', $productB->id)
            ->call('addToCart', $productC->id)
            ->call('addToCart', $productD->id);

        $cart = $pos->get('cart');
        $this->assertNull($cart[$productA->id]['discount_event_name']);
        $this->assertEquals(10, $cart[$productA->id]['discount_value']);
        $this->assertSame(20000, (int) $cart[$productA->id]['discount_amount']);

        $this->assertNull($cart[$productB->id]['discount_event_name']);
        $this->assertEquals(10, $cart[$productB->id]['discount_value']);
        $this->assertSame(20000, (int) $cart[$productB->id]['discount_amount']);

        $this->assertNull($cart[$productC->id]['discount_event_name']);
        $this->assertSame('fixed', $cart[$productC->id]['discount_type']);
        $this->assertSame(150000, (int) $cart[$productC->id]['discount_amount']);

        $this->assertSame('Promo Akhir Tahun', $cart[$productD->id]['discount_event_name']);
        $this->assertSame(37, (int) $cart[$productD->id]['discount_value']);
        $this->assertSame(74000, (int) $cart[$productD->id]['discount_amount']);

        // Switch Product D to Member tier (135k) => event becomes 7% < static 10% => reverts to static 10%
        $pos->call('updateItemPricingTier', $productD->id, $memberTier->id);
        $cartAfterTier = $pos->get('cart');
        $this->assertNull($cartAfterTier[$productD->id]['discount_event_name']);
        $this->assertEquals(10, $cartAfterTier[$productD->id]['discount_value']);
        $this->assertSame(13500, (int) $cartAfterTier[$productD->id]['discount_amount']);

        // 3. Barcode print queue
        $barcode = Livewire::test(\App\Livewire\PosBarcodePrint::class)
            ->call('addVariant', $productA->id)
            ->call('addVariant', $productD->id);

        $queue = collect($barcode->get('printQueue'))->keyBy('variant_id');
        $this->assertTrue($queue[$productA->id]['has_discount']);
        $this->assertFalse($queue[$productA->id]['has_event_discount']);
        $this->assertNull($queue[$productA->id]['event_name']);
        $this->assertSame(180000, (int) $queue[$productA->id]['promo_price']);

        $this->assertTrue($queue[$productD->id]['has_discount']);
        $this->assertTrue($queue[$productD->id]['has_event_discount']);
        $this->assertSame('Promo Akhir Tahun', $queue[$productD->id]['event_name']);
        $this->assertSame(126000, (int) $queue[$productD->id]['promo_price']);

        // 4. ProductSearchModal renders amber static badge (-10%) for A and rose event badge (-37%) for D
        Livewire::test(\App\Livewire\Pos\ProductSearchModal::class, [
            'branchId' => $this->branchA->id,
            'pricingTierId' => $retailTier->id,
            'mode' => 'pos',
        ])
            ->set('show', true)
            ->assertSee('bg-amber-500')
            ->assertSee('-10%')
            ->assertSee('Rp 180.000')
            ->assertSee('bg-rose-500')
            ->assertSee('-37%')
            ->assertSee('Rp 126.000');

        // 5. Branch Isolation: Same shared variant attached to both branches
        // Price 200k, HPP 144k => both branches have active event yielding 10% (20k)
        // Branch A has static 15% (30k > 20k) => keeps static 15%
        // Branch B has static 5% (10k < 20k) => applies event 10%
        $shared = $this->createProductWithBranchPrice($this->branchA, 'Gitar Shared Isolasi', 200000, 144000, 15, 'percent');
        ProductBranchStock::create([
            'product_variant_id' => $shared->id,
            'branch_id' => $this->branchB->id,
            'stock' => 10,
            'hpp' => 144000,
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $shared->id,
            'branch_id' => $this->branchB->id,
            'price' => 200000,
            'cost_price' => 144000,
            'hpp' => 144000,
            'discount_value' => 5,
            'discount_type' => 'percent',
        ]);
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchB->id,
            'name' => 'Promo Cabang B',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        $shared = $shared->fresh(['product', 'branchPrices', 'branchStocks']);
        $sumSharedA = ProductHelper::calculateCatalogPricingSummary($shared->product, $shared, $this->branchA->id);
        $sumSharedB = ProductHelper::calculateCatalogPricingSummary($shared->product, $shared, $this->branchB->id);

        $this->assertTrue($sumSharedA['has_discount']);
        $this->assertFalse($sumSharedA['is_event_discount']);
        $this->assertSame(15.0, $sumSharedA['discount_value']);
        $this->assertSame(170000, $sumSharedA['net_price']);

        $this->assertTrue($sumSharedB['has_discount']);
        $this->assertTrue($sumSharedB['is_event_discount']);
        $this->assertSame('Promo Cabang B', $sumSharedB['event_name']);
        $this->assertSame(10.0, $sumSharedB['discount_value']);
        $this->assertSame(180000, $sumSharedB['net_price']);
    }
}
