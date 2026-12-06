<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\SaleCategory\CreateSaleCategory;
use App\Actions\SaleCategory\UpdateSaleCategory;
use App\Helpers\ReportHelper;
use App\Livewire\OwnerDashboardWidgets;
use App\Livewire\POS;
use App\Livewire\PosCommissions;
use App\Livewire\PosCustomers;
use App\Livewire\PosReports;
use App\Livewire\PosReportsSales;
use App\Livewire\PosSaleCategories;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleCategory;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleCategoryBranchIsolationAndReportFilterTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected User $cashier;
    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'Cabang Pontianak',
            'store_name' => 'Diego Pontianak',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Soft Guitar',
            'store_name' => 'Soft Guitar',
            'sku_prefix' => 'SG',
            'is_active' => true,
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $cashierPermissions = [
            'fo.access',
            'fo.pos.view',
            'fo.reports.view',
            'fo.reports.sales',
            'fo.sale_categories.view',
            'fo.sale_categories.create',
            'fo.sale_categories.edit',
            'fo.sale_categories.delete',
            'fo.customers.view',
            'fo.customers.create',
            'fo.customers.edit',
        ];
        foreach ($cashierPermissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $cashierRole = Role::firstOrCreate(['name' => 'kasir_cat_test', 'guard_name' => 'web']);
        $cashierRole->syncPermissions($cashierPermissions);

        $this->cashier = User::factory()->create(['is_active' => true]);
        $this->cashier->assignRole($cashierRole);
        $this->cashier->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Ampli Roland Cube',
            'type' => 'physical',
            'unit_id' => $unit->id,
            'is_active' => true,
        ]);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'RLD-CUBE-10',
            'price' => 500000,
            'cost_price' => 300000,
            'hpp' => 300000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $this->variant->id,
            'stock' => 20,
            'hpp' => 300000,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchB->id,
            'product_variant_id' => $this->variant->id,
            'stock' => 20,
            'hpp' => 300000,
        ]);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);
    }

    public function test_sale_categories_are_isolated_per_branch_with_cache_and_create_branch_cloning(): void
    {
        SaleCategory::query()->delete();

        $catOnlineA = app(CreateSaleCategory::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Online',
            'prefix' => 'OA',
            'is_default' => true,
            'show_in_sales_report_default' => true,
        ]);

        $catOnlineB = app(CreateSaleCategory::class)->execute([
            'branch_id' => $this->branchB->id,
            'name' => 'Online',
            'prefix' => 'OB',
            'is_default' => false,
            'show_in_sales_report_default' => false,
        ]);

        $this->assertNotEquals($catOnlineA->id, $catOnlineB->id);
        $this->assertSame('OA-A0001', Sale::generateInvoiceNumber('Online', $this->branchA->id));
        $this->assertSame('SG-OB-A0001', Sale::generateInvoiceNumber('Online', $this->branchB->id));

        // Cache keys isolated per branch
        SaleCategory::getCachedForBranch($this->branchA->id);
        SaleCategory::getCachedForBranch($this->branchB->id);
        $this->assertTrue(cache()->has(SaleCategory::branchCacheKey($this->branchA->id)));
        $this->assertTrue(cache()->has(SaleCategory::branchCacheKey($this->branchB->id)));

        $catOnlineA->update(['prefix' => 'OAX']);
        $this->assertFalse(cache()->has(SaleCategory::branchCacheKey($this->branchA->id)));
        $this->assertTrue(cache()->has(SaleCategory::branchCacheKey($this->branchB->id)));

        // Duplicate name within SAME branch is rejected in PosSaleCategories
        session(['pos_active_branch_id' => $this->branchA->id]);
        Livewire::test(PosSaleCategories::class)
            ->call('openCreate')
            ->set('name', 'Online')
            ->call('save')
            ->assertHasErrors(['name']);

        // Create second unique category in Branch A & toggle is_default exclusively inside Branch A
        $catStoreB = app(CreateSaleCategory::class)->execute([
            'branch_id' => $this->branchB->id,
            'name' => 'Store B',
            'prefix' => 'SB',
            'is_default' => true,
            'show_in_sales_report_default' => true,
        ]);

        $catStoreA = app(CreateSaleCategory::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Store A',
            'prefix' => 'SA',
            'is_default' => true,
            'show_in_sales_report_default' => false,
        ]);

        // Toggling default POS in Branch A must not touch Branch B default POS
        $this->assertFalse((bool) $catOnlineA->fresh()->is_default);
        $this->assertTrue((bool) $catStoreA->fresh()->is_default);
        $this->assertTrue((bool) $catStoreB->fresh()->is_default);

        // PosSaleCategories list only shows active branch records
        session(['pos_active_branch_id' => $this->branchA->id]);
        Livewire::test(PosSaleCategories::class)
            ->assertSee('Store A')
            ->assertDontSee('Store B');

        // CreateBranch clones template branch SaleCategory including show_in_sales_report_default & is_default independently
        session(['pos_active_branch_id' => $this->branchA->id]);
        $branchC = CreateBranch::execute([
            'name' => 'Cabang Ketiga',
            'store_name' => 'Diego Ketiga',
            'user_ids' => [$this->owner->id],
        ]);

        $clonedOnlineC = SaleCategory::where('branch_id', $branchC->id)->where('name', 'Online')->first();
        $clonedStoreC = SaleCategory::where('branch_id', $branchC->id)->where('name', 'Store A')->first();

        $this->assertNotNull($clonedOnlineC);
        $this->assertNotNull($clonedStoreC);
        $this->assertTrue((bool) $clonedOnlineC->show_in_sales_report_default);
        $this->assertFalse((bool) $clonedOnlineC->is_default);
        $this->assertTrue((bool) $clonedStoreC->is_default);

        // Mutating cloned category in Branch C must not affect Branch A
        app(UpdateSaleCategory::class)->execute($clonedOnlineC, ['show_in_sales_report_default' => false]);
        $this->assertTrue((bool) $catOnlineA->fresh()->show_in_sales_report_default);
    }

    public function test_pos_sale_categories_allows_multiple_report_defaults_per_branch(): void
    {
        SaleCategory::query()->delete();

        $store = SaleCategory::create(['branch_id' => $this->branchA->id, 'name' => 'Store', 'is_default' => true, 'show_in_sales_report_default' => false]);
        $shopee = SaleCategory::create(['branch_id' => $this->branchA->id, 'name' => 'Shopee', 'is_default' => false, 'show_in_sales_report_default' => false]);
        $pameran = SaleCategory::create(['branch_id' => $this->branchA->id, 'name' => 'Pameran', 'is_default' => false, 'show_in_sales_report_default' => false]);

        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosSaleCategories::class)
            ->call('toggleReportDefault', $store->id)
            ->call('toggleReportDefault', $shopee->id)
            ->call('openCreate')
            ->set('name', 'Marketplace')
            ->set('prefix', 'MKT')
            ->set('show_in_sales_report_default', true)
            ->call('save')
            ->assertHasNoErrors();

        $marketplace = SaleCategory::where('branch_id', $this->branchA->id)->where('name', 'Marketplace')->firstOrFail();

        $this->assertTrue((bool) $store->fresh()->show_in_sales_report_default);
        $this->assertTrue((bool) $shopee->fresh()->show_in_sales_report_default);
        $this->assertTrue((bool) $marketplace->show_in_sales_report_default);
        $this->assertFalse((bool) $pameran->fresh()->show_in_sales_report_default);
        // Exclusive is_default for POS checkout remains untouched
        $this->assertTrue((bool) $store->fresh()->is_default);
    }

    public function test_sale_category_consumers_scope_options_and_auto_resolve_within_branch(): void
    {
        SaleCategory::query()->delete();

        $catA = SaleCategory::create(['branch_id' => $this->branchA->id, 'name' => 'Eksklusif A', 'is_default' => true]);
        $catOnlineA = SaleCategory::create(['branch_id' => $this->branchA->id, 'name' => 'Online']);
        $catB = SaleCategory::create(['branch_id' => $this->branchB->id, 'name' => 'Eksklusif B', 'is_default' => true]);
        $catOnlineB = SaleCategory::create(['branch_id' => $this->branchB->id, 'name' => 'Online']);

        $customerCrossBranch = Customer::create([
            'name' => 'B2B Client',
            'phone' => '081777666555',
            'sale_category_id' => $catOnlineA->id,
        ]);

        // In Branch B, PosCustomers only lists Branch B categories & resolves customer's cross-branch category by name
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(PosCustomers::class)
            ->assertViewHas('saleCategories', fn ($cats) => $cats->contains('id', $catB->id) && ! $cats->contains('id', $catA->id))
            ->call('openEdit', $customerCrossBranch->id)
            ->assertSet('sale_category_id', $catOnlineB->id)
            // Saving with Branch A category ID must fail exists validation when active branch is B
            ->set('sale_category_id', $catA->id)
            ->call('save')
            ->assertHasErrors(['sale_category_id']);

        // PosCommissions scopes categories to selected branch
        Livewire::test(PosCommissions::class)
            ->set('filterBranchId', $this->branchB->id)
            ->assertViewHas('categories', fn ($cats) => $cats->contains('id', $catB->id) && ! $cats->contains('id', $catA->id));

        // OwnerDashboardWidgets scopes dropdown options to selected branch
        Livewire::test(OwnerDashboardWidgets::class)
            ->set('branchId', (string) $this->branchA->id)
            ->assertViewHas('saleCategories', fn ($cats) => $cats->contains('Eksklusif A') && ! $cats->contains('Eksklusif B'));

        // Sale::booted resolves sale_category name strictly within $sale->branch_id
        $saleInB = Sale::create([
            'branch_id' => $this->branchB->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_number' => 'INV-B-CAT-01',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 100000,
            'grand_total' => 100000,
            'payment_method' => 'cash',
            'sale_category' => 'Online',
            'status' => 'completed',
            'created_by' => $this->owner->id,
        ]);
        $this->assertSame($catOnlineB->id, $saleInB->sale_category_id);

        // POS mount selects active branch's default POS category & caches per branch
        CashSession::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'status' => 'open',
            'opened_at' => now(),
            'opening_cash' => 100000,
        ]);
        Livewire::test(POS::class)
            ->assertSet('saleCategory', 'Eksklusif B');
    }

    public function test_pos_reports_sales_auto_selects_branch_default_categories_and_filters_multi_select_with_censor_support(): void
    {
        SaleCategory::query()->delete();

        $catStoreA = SaleCategory::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Store',
            'is_default' => true,
            'show_in_sales_report_default' => true,
        ]);
        $catShopeeA = SaleCategory::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Shopee',
            'show_in_sales_report_default' => true,
        ]);
        $catDistribusiA = SaleCategory::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Distribusi',
            'show_in_sales_report_default' => false,
        ]);

        // Branch B has NO report defaults active -> should show all categories when switched to Branch B
        $catB = SaleCategory::create([
            'branch_id' => $this->branchB->id,
            'name' => 'CabangBOnly',
            'show_in_sales_report_default' => false,
        ]);

        $censoredTierA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Transfer HPP',
            'censor_prices' => true,
            'price_follows_hpp' => true,
        ]);
        $retailTierA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'censor_prices' => false,
        ]);

        $makeSale = function (Branch $branch, string $invoice, string $categoryName, int $amount, ?int $catId = null, ?int $tierId = null) {
            $sale = Sale::create([
                'branch_id' => $branch->id,
                'sales_rep_id' => $this->cashier->id,
                'invoice_number' => $invoice,
                'invoice_date' => now()->toDateString(),
                'sale_category' => $categoryName,
                'sale_category_id' => $catId,
                'pricing_tier_id' => $tierId,
                'payment_method' => 'cash',
                'status' => 'completed',
                'subtotal' => $amount,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'grand_total' => $amount,
                'paid_amount' => $amount,
                'change_amount' => 0,
                'created_by' => $this->cashier->id,
            ]);

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_variant_id' => $this->variant->id,
                'pricing_tier_id' => $tierId,
                'quantity' => 1,
                'unit_price' => $amount,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_price' => $amount,
            ]);

            return $sale;
        };

        $makeSale($this->branchA, 'INV-A-STORE-01', 'Store', 200000, $catStoreA->id, $retailTierA->id);
        $makeSale($this->branchA, 'INV-A-SHOPEE-01', 'Shopee', 150000, $catShopeeA->id, $retailTierA->id);
        // Censored sale inside default 'Shopee' category: masked row + excluded from KPI total (200k + 150k = 350k)
        $makeSale($this->branchA, 'INV-A-SHOPEE-SEC', 'Shopee', 888000, $catShopeeA->id, $censoredTierA->id);
        // Non-default category 'Distribusi': excluded until checked manually
        $makeSale($this->branchA, 'INV-A-DIST-01', 'Distribusi', 400000, $catDistribusiA->id, $retailTierA->id);
        // Branch B sale
        $makeSale($this->branchB, 'INV-B-01', 'CabangBOnly', 550000, $catB->id, null);

        // 1. ReportHelper directly supports multi-category array + legacy fallback
        $this->actingAs($this->cashier);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $multiHelper = ReportHelper::getSalesReport([
            'branchId' => $this->branchA->id,
            'saleCategories' => ['Store', 'Shopee'],
        ]);
        $this->assertEquals(2, $multiHelper['total_transactions']);
        $this->assertEquals(1, $multiHelper['censored_count']);
        $this->assertEquals(350000, $multiHelper['grand_total']);

        // 2. PosReportsSales auto-selects ['Shopee', 'Store'], shows censored ****, excludes Distribusi, prints active categories
        $component = Livewire::test(PosReportsSales::class)
            ->assertSet('selectedBranchId', $this->branchA->id)
            ->assertSet('selectedSaleCategories', ['Shopee', 'Store'])
            ->assertSee('INV-A-STORE-01')
            ->assertSee('INV-A-SHOPEE-01')
            ->assertSee('INV-A-SHOPEE-SEC')
            ->assertSee('****')
            ->assertSee('350.000')
            ->assertSee('KATEGORI PENJUALAN: SHOPEE, STORE')
            ->assertDontSee('INV-A-DIST-01')
            ->assertDontSee('888.000')
            // Manual selection adding Distribusi shows Distribusi and updates KPI (350k + 400k = 750k)
            ->set('selectedSaleCategories', ['Shopee', 'Distribusi'])
            ->assertSee('INV-A-DIST-01')
            ->assertDontSee('INV-A-STORE-01')
            ->assertSee('550.000')
            // Clearing selection shows ALL categories (all 4 Branch A sales, non-censored KPI = 750k)
            ->call('clearSaleCategories')
            ->assertSet('selectedSaleCategories', [])
            ->assertSee('INV-A-STORE-01')
            ->assertSee('INV-A-DIST-01')
            ->assertSee('750.000')
            // Reset to Default re-applies branch defaults
            ->call('resetSaleCategoriesToDefault')
            ->assertSet('selectedSaleCategories', ['Shopee', 'Store'])
            ->assertDontSee('INV-A-DIST-01')
            // Switching to Branch B (which has NO report defaults active) clears defaults & shows all Branch B sales
            ->set('selectedBranchId', $this->branchB->id)
            ->assertSet('selectedSaleCategories', [])
            ->assertSee('INV-B-01')
            ->assertSee('550.000');

        $this->assertNotNull($component);

        // 3. PosReports (tab-sales) also auto-selects default categories for active branch & supports multi-select
        Livewire::test(PosReports::class)
            ->assertSet('selectedBranchId', $this->branchA->id)
            ->assertSet('selectedSaleCategories', ['Shopee', 'Store'])
            ->assertSee('INV-A-STORE-01')
            ->assertSee('350.000')
            ->assertDontSee('INV-A-DIST-01')
            ->call('clearSaleCategories')
            ->assertSee('INV-A-DIST-01')
            ->assertSee('750.000');
    }
}

