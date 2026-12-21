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
        string $productType = 'physical'
    ): ProductVariant {
        $product = Product::create([
            'name' => $name,
            'type' => $productType,
            'category' => 'Gitar',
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

        // Thin margin gets 0% (overrides 15% static)
        $summaryThin = ProductHelper::calculateCatalogPricingSummary($thinMargin->product, $thinMargin, $this->branchA->id);
        $this->assertFalse($summaryThin['has_discount']);
        $this->assertFalse($summaryThin['is_event_discount']);
        $this->assertSame(120000, $summaryThin['net_price']);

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

    public function test_create_branch_clones_discount_events_isolated_and_inactive(): void
    {
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Grand Sale Template',
            'min_margin_percent' => 22,
            'max_discount_percent' => 45,
            'max_discount_amount' => 1500000,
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
        $this->assertSame('Template promo tahunan', $cloned->description);
        $this->assertNull(DiscountEvent::activeForBranch($newBranch->id));

        // Modifying cloned event does NOT affect Branch A
        app(SaveDiscountEvent::class)->execute([
            'branch_id' => $newBranch->id,
            'name' => 'Grand Sale Template',
            'min_margin_percent' => 35,
            'max_discount_percent' => 25,
            'max_discount_amount' => 500000,
            'is_active' => true,
        ], $cloned);

        $source = DiscountEvent::query()
            ->where('branch_id', $this->branchA->id)
            ->where('name', 'Grand Sale Template')
            ->firstOrFail();

        $this->assertSame(22.0, (float) $source->min_margin_percent);
        $this->assertSame(45.0, (float) $source->max_discount_percent);
        $this->assertSame(1500000, $source->max_discount_amount);
        $this->assertTrue($source->is_active);
    }
}
