<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\UpdatePOSSale;
use App\Exports\SalesQueueExport;
use App\Filament\Resources\PricingTiers\PricingTierResource;
use App\Helpers\PriceCensorHelper;
use App\Helpers\ReportHelper;
use App\Livewire\POSCashSession;
use App\Livewire\PosCustomerPayments;
use App\Livewire\PosCustomers;
use App\Livewire\PosReports;
use App\Livewire\PosReportsArAging;
use App\Livewire\PosReportsArSettlement;
use App\Livewire\PosReportsSales;
use App\Livewire\PosReportsSalesQueue;
use App\Livewire\POSTransactions;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesDutyLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FrontOfficePriceCensorIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $cashier;
    protected User $supervisor;
    protected PricingTier $retailA;
    protected PricingTier $censoredA;
    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'Cabang Alpha',
            'store_name' => 'Diego Alpha',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Beta',
            'store_name' => 'Diego Beta',
            'is_active' => true,
        ]);

        $cashierPermissions = [
            'fo.access',
            'fo.pos.view',
            'fo.pos.checkout',
            'fo.pos.edit_sale',
            'fo.transactions.view',
            'fo.transactions.return',
            'fo.transactions.settle',
            'fo.reports.view',
            'fo.reports.sales',
            'fo.reports.ar_aging',
            'fo.reports.ar_settlement',
            'fo.reports.daily_cash',
            'fo.reports.stock_prices',
            'fo.reports.sales_queue',
            'fo.cash_session.view',
            'fo.customers.view',
            'fo.customers.broadcast',
            'fo.customer_payments.view',
        ];

        foreach (array_merge($cashierPermissions, ['fo.pos.view_censored_prices']) as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $cashierRole = Role::firstOrCreate(['name' => 'kasir_censor_test', 'guard_name' => 'web']);
        $cashierRole->syncPermissions($cashierPermissions);

        $supervisorRole = Role::firstOrCreate(['name' => 'supervisor_censor_test', 'guard_name' => 'web']);
        $supervisorRole->syncPermissions(array_merge($cashierPermissions, ['fo.pos.view_censored_prices']));

        $this->cashier = User::factory()->create(['is_active' => true]);
        $this->cashier->assignRole($cashierRole);
        $this->cashier->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->supervisor = User::factory()->create(['is_active' => true]);
        $this->supervisor->assignRole($supervisorRole);
        $this->supervisor->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->retailA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
            'censor_prices' => false,
            'price_follows_hpp' => false,
        ]);

        $this->censoredA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Grosir Rahasia',
            'censor_prices' => true,
            'price_follows_hpp' => true,
        ]);

        $unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Gitar Elektrik Fender',
            'type' => 'physical',
            'unit_id' => $unit->id,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'FDR-001',
            'price' => 200000,
            'cost_price' => 120000,
            'hpp' => 120000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $this->variant->id,
            'stock' => 50,
            'hpp' => 120000,
        ]);

        $this->actingAs($this->cashier);
        session(['pos_active_branch_id' => $this->branchA->id]);
    }

    public function test_pricing_tiers_are_isolated_per_branch_including_cache_and_create_branch_cloning(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($owner);

        // Same tier name in Branch B with inverted flags
        $censoredInBWithDifferentFlags = PricingTier::create([
            'branch_id' => $this->branchB->id,
            'name' => 'Grosir Rahasia',
            'censor_prices' => false,
            'price_follows_hpp' => false,
        ]);

        $this->assertNotEquals($this->censoredA->id, $censoredInBWithDifferentFlags->id);
        $this->assertTrue((bool) $this->censoredA->fresh()->censor_prices);
        $this->assertFalse((bool) $censoredInBWithDifferentFlags->fresh()->censor_prices);

        // Cache keys per branch are isolated
        PricingTier::getCachedForBranch($this->branchA->id);
        PricingTier::getCachedForBranch($this->branchB->id);
        $this->assertTrue(cache()->has(PricingTier::branchCacheKey($this->branchA->id)));
        $this->assertTrue(cache()->has(PricingTier::branchCacheKey($this->branchB->id)));

        $this->censoredA->update(['description' => 'Updated only in A']);
        $this->assertFalse(cache()->has(PricingTier::branchCacheKey($this->branchA->id)));
        $this->assertTrue(cache()->has(PricingTier::branchCacheKey($this->branchB->id)));

        // Backoffice Eloquent query scopes to active branch
        session(['pos_active_branch_id' => $this->branchA->id]);
        $branchATierIds = PricingTierResource::getEloquentQuery()->pluck('id')->all();
        $this->assertContains($this->censoredA->id, $branchATierIds);
        $this->assertNotContains($censoredInBWithDifferentFlags->id, $branchATierIds);

        // CreateBranch clones template branch tiers independently
        session(['pos_active_branch_id' => $this->branchA->id]);
        $newBranch = CreateBranch::execute([
            'name' => 'Cabang Gamma',
            'store_name' => 'Diego Gamma',
            'user_ids' => [$owner->id],
        ]);

        $clonedRetail = PricingTier::where('branch_id', $newBranch->id)->where('name', 'Retail')->first();
        $clonedSecret = PricingTier::where('branch_id', $newBranch->id)->where('name', 'Grosir Rahasia')->first();

        $this->assertNotNull($clonedRetail);
        $this->assertNotNull($clonedSecret);
        $this->assertFalse((bool) $clonedRetail->censor_prices);
        $this->assertTrue((bool) $clonedSecret->censor_prices);
        $this->assertTrue((bool) $clonedSecret->price_follows_hpp);

        // Mutating cloned tier in Branch Gamma must not mutate Branch Alpha
        $clonedSecret->update(['censor_prices' => false]);
        $this->assertTrue((bool) $this->censoredA->fresh()->censor_prices);
    }

    public function test_pos_checkout_and_update_persist_pricing_tier_and_handle_mixed_cart_and_legacy_fallback(): void
    {
        $censoredCustomer = Customer::create([
            'name' => 'VIP Studio',
            'phone' => '081234000111',
            'pricing_tier_id' => $this->censoredA->id,
        ]);

        $retailCustomer = Customer::create([
            'name' => 'Walk-in Studio',
            'phone' => '081234000222',
            'pricing_tier_id' => $this->retailA->id,
        ]);

        // 1. Mixed-tier ('custom') checkout: item 1 censored tier, item 2 retail tier
        $mixedSale = (new CreatePOSSale())->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => $retailCustomer->id,
            'pricing_tier_id' => 'custom',
            'payment_method' => 'cash',
            'paid_amount' => 350000,
            'items' => [
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 150000,
                    'pricing_tier_id' => $this->censoredA->id,
                ],
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 200000,
                    'pricing_tier_id' => $this->retailA->id,
                ],
            ],
        ]);

        $this->assertEquals($this->censoredA->id, $mixedSale->pricing_tier_id);
        $this->assertEquals($this->censoredA->id, $mixedSale->items[0]->pricing_tier_id);
        $this->assertEquals($this->retailA->id, $mixedSale->items[1]->pricing_tier_id);
        $this->assertTrue(PriceCensorHelper::isSaleCensored($mixedSale->fresh(['items', 'customer']), $this->cashier));
        $this->assertFalse(PriceCensorHelper::isSaleCensored($mixedSale->fresh(['items', 'customer']), $this->supervisor));

        // Direct mixed-tier sale with sales.pricing_tier_id = null must also censor via item pricing_tier_id
        $mixedNullHeaderSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'customer_id' => $retailCustomer->id,
            'sales_rep_id' => $this->cashier->id,
            'pricing_tier_id' => null,
            'invoice_number' => 'INV-MIX-NULL',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'completed',
            'subtotal' => 350000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 350000,
            'paid_amount' => 350000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);
        SaleItem::create([
            'sale_id' => $mixedNullHeaderSale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => $this->censoredA->id,
            'quantity' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_price' => 150000,
        ]);
        SaleItem::create([
            'sale_id' => $mixedNullHeaderSale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => $this->retailA->id,
            'quantity' => 1,
            'unit_price' => 200000,
            'subtotal' => 200000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_price' => 200000,
        ]);
        $this->assertTrue(PriceCensorHelper::isSaleCensored($mixedNullHeaderSale->fresh(['items', 'customer']), $this->cashier));

        // 2. Censored customer buying ONLY explicit non-censored items must NOT fall back to customer tier
        $overrideSale = (new CreatePOSSale())->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => $censoredCustomer->id,
            'pricing_tier_id' => $this->retailA->id,
            'payment_method' => 'cash',
            'paid_amount' => 200000,
            'items' => [
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 200000,
                    'pricing_tier_id' => $this->retailA->id,
                ],
            ],
        ]);

        $this->assertEquals($this->retailA->id, $overrideSale->pricing_tier_id);
        $this->assertFalse(PriceCensorHelper::isSaleCensored($overrideSale->fresh(['items', 'customer']), $this->cashier));

        // UpdatePOSSale updates pricing_tier_id on sale & items cleanly (Owner bypasses OTP requirement)
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$this->branchA->id]);
        $this->actingAs($owner);

        $updatedSale = (new UpdatePOSSale())->execute($overrideSale, [
            'branch_id' => $this->branchA->id,
            'customer_id' => $censoredCustomer->id,
            'pricing_tier_id' => $this->censoredA->id,
            'payment_method' => 'cash',
            'paid_amount' => 150000,
            'items' => [
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 150000,
                    'pricing_tier_id' => $this->censoredA->id,
                ],
            ],
        ]);
        $this->actingAs($this->cashier);

        $this->assertEquals($this->censoredA->id, $updatedSale->pricing_tier_id);
        $this->assertEquals($this->censoredA->id, $updatedSale->items()->first()->pricing_tier_id);
        $this->assertTrue(PriceCensorHelper::isSaleCensored($updatedSale->fresh(['items', 'customer']), $this->cashier));

        // 3. Legacy sale without pricing_tier_id on sale or items falls back to customer.pricing_tier_id
        $legacySale = Sale::create([
            'branch_id' => $this->branchA->id,
            'customer_id' => $censoredCustomer->id,
            'sales_rep_id' => $this->cashier->id,
            'pricing_tier_id' => null,
            'invoice_number' => 'INV-LEGACY-01',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'completed',
            'subtotal' => 275000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 275000,
            'paid_amount' => 275000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        SaleItem::create([
            'sale_id' => $legacySale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => null,
            'quantity' => 1,
            'unit_price' => 275000,
            'subtotal' => 275000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_price' => 275000,
        ]);

        $this->assertTrue(PriceCensorHelper::isSaleCensored($legacySale->fresh(['items', 'customer']), $this->cashier));
    }

    public function test_pos_transactions_and_modals_mask_censored_sales_for_unauthorized_user(): void
    {
        $censoredSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'pricing_tier_id' => $this->censoredA->id,
            'sales_rep_id' => $this->cashier->id,
            'invoice_number' => 'INV-SECRET-999',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Piutang',
            'status' => 'pending',
            'subtotal' => 456000,
            'discount_amount' => 10000,
            'tax_amount' => 0,
            'grand_total' => 446000,
            'paid_amount' => 100000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        SaleItem::create([
            'sale_id' => $censoredSale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => $this->censoredA->id,
            'quantity' => 2,
            'unit_price' => 228000,
            'subtotal' => 456000,
            'discount_amount' => 10000,
            'tax_amount' => 0,
            'total_price' => 446000,
        ]);

        $normalSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'pricing_tier_id' => $this->retailA->id,
            'sales_rep_id' => $this->cashier->id,
            'invoice_number' => 'INV-OPEN-111',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'completed',
            'subtotal' => 200000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 200000,
            'paid_amount' => 200000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        // Unauthorized cashier sees **** on censored sale & modals, real figure on normal sale
        $this->actingAs($this->cashier);
        Livewire::test(POSTransactions::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->assertSee('INV-SECRET-999')
            ->assertSee('INV-OPEN-111')
            ->assertSee('****')
            ->assertSee('200.000')
            ->assertDontSee('446.000')
            ->call('showDetails', $censoredSale->id)
            ->assertSee('****')
            ->assertDontSee('228.000')
            ->assertDontSee('446.000')
            ->call('closeDetails')
            ->call('startReturn', $censoredSale->id)
            ->assertDontSee('228.000')
            ->call('cancelReturn')
            ->call('openSettlementModal', $censoredSale->id)
            ->assertDontSee('446.000')
            ->assertDontSee('346.000');

        // Authorized supervisor sees full figures
        $this->actingAs($this->supervisor);
        Livewire::test(POSTransactions::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->assertSee('446.000')
            ->call('showDetails', $censoredSale->id)
            ->assertSee('228.000')
            ->assertSee('446.000');
    }

    public function test_pos_reports_sales_masks_rows_and_excludes_censored_sales_from_kpi(): void
    {
        $censoredSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'pricing_tier_id' => $this->censoredA->id,
            'sales_rep_id' => $this->cashier->id,
            'invoice_number' => 'INV-RPT-SECRET',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'completed',
            'subtotal' => 777000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 777000,
            'paid_amount' => 777000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        SaleItem::create([
            'sale_id' => $censoredSale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => $this->censoredA->id,
            'quantity' => 1,
            'unit_price' => 777000,
            'subtotal' => 777000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_price' => 777000,
        ]);

        $retailSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'pricing_tier_id' => $this->retailA->id,
            'sales_rep_id' => $this->cashier->id,
            'invoice_number' => 'INV-RPT-RETAIL',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'status' => 'completed',
            'subtotal' => 300000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 300000,
            'paid_amount' => 300000,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        SaleItem::create([
            'sale_id' => $retailSale->id,
            'product_variant_id' => $this->variant->id,
            'pricing_tier_id' => $this->retailA->id,
            'quantity' => 1,
            'unit_price' => 300000,
            'subtotal' => 300000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_price' => 300000,
        ]);

        // Unauthorized cashier: KPI totals exclude censored sale (300.000, not 1.077.000), rows show ****
        $this->actingAs($this->cashier);
        $report = ReportHelper::getSalesReport(
            now()->toDateString(),
            now()->toDateString(),
            $this->branchA->id
        );
        $this->assertEquals(300000, $report['grand_total']);
        $this->assertEquals(1, $report['censored_count']);

        Livewire::test(PosReportsSales::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->set('viewMode', 'detail')
            ->assertSee('****')
            ->assertSee('300.000')
            ->assertSee('1 transaksi bertier tersensor')
            ->assertSee('+1 tersensor dikecualikan')
            ->assertDontSee('777.000')
            ->assertDontSee('1.077.000')
            ->set('viewMode', 'per_nota')
            ->assertDontSee('777.000')
            ->set('viewMode', 'per_day')
            ->assertDontSee('777.000')
            ->assertDontSee('1.077.000')
            ->set('viewMode', 'top_selling')
            ->assertDontSee('777.000')
            ->assertDontSee('1.077.000');

        // PosReports (tab-sales) also masks censored row and keeps non-censored KPI
        Livewire::test(PosReports::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->set('activeTab', 'sales')
            ->assertSee('****')
            ->assertSee('300.000')
            ->assertDontSee('777.000');

        // Authorized supervisor sees full combined KPI (1.077.000) and real row amounts
        $this->actingAs($this->supervisor);
        Livewire::test(PosReportsSales::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->set('viewMode', 'detail')
            ->assertSee('777.000')
            ->assertSee('1.077.000');
    }

    public function test_audited_front_office_pages_mask_censored_invoice_and_customer_amounts(): void
    {
        $censoredCustomer = Customer::create([
            'name' => 'Dealer Rahasia',
            'phone' => '081999888777',
            'pricing_tier_id' => $this->censoredA->id,
            'outstanding_debt' => 650000,
        ]);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashier->id,
            'status' => 'closed',
            'opened_at' => now()->subHours(4),
            'closed_at' => now()->subHour(),
            'opening_cash' => 100000,
            'expected_cash' => 100000,
            'actual_cash' => 100000,
            'difference' => 0,
        ]);

        $piutangSale = Sale::create([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'customer_id' => $censoredCustomer->id,
            'pricing_tier_id' => $this->censoredA->id,
            'sales_rep_id' => $this->cashier->id,
            'invoice_number' => 'INV-AUDIT-888',
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Piutang',
            'status' => 'pending',
            'subtotal' => 650000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 650000,
            'paid_amount' => 0,
            'change_amount' => 0,
            'created_by' => $this->cashier->id,
        ]);

        $account = Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '1-1109',
            'name' => 'Kas Alpha',
            'classification' => 'asset',
            'is_active' => true,
            'is_header' => false,
        ]);

        $journal = JournalEntry::create([
            'branch_id' => $this->branchA->id,
            'entry_no' => 'JE-AR-888',
            'date' => now()->toDateString(),
            'reference_type' => 'AR_Payment',
            'reference_id' => $piutangSale->id,
            'status' => 'posted',
            'description' => 'Pelunasan Piutang ' . $piutangSale->invoice_number,
            'created_by' => $this->cashier->id,
        ]);

        JournalItem::create([
            'journal_entry_id' => $journal->id,
            'account_id' => $account->id,
            'debit' => 125000,
            'credit' => 0,
        ]);

        $dutyLog = SalesDutyLog::create([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'user_id' => $this->cashier->id,
            'started_at' => now()->subMinutes(30),
            'ended_at' => now(),
            'duration_seconds' => 1800,
            'status' => 'completed',
            'sale_id' => $piutangSale->id,
            'closing_amount' => 650000,
            'created_by' => $this->cashier->id,
        ]);

        $this->actingAs($this->cashier);

        // 1. POSCashSession transactions modal
        Livewire::test(POSCashSession::class)
            ->call('showTransactions', $session->id)
            ->assertSee('INV-AUDIT-888')
            ->assertSee('****')
            ->assertDontSee('650.000');

        // 2. PosReportsArAging & detail modal (row masked, summary KPI keeps aggregate)
        Livewire::test(PosReportsArAging::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->assertSee('INV-AUDIT-888')
            ->assertSee('****')
            ->call('showDetails', $piutangSale->id)
            ->assertSee('Total Belanja Invoice')
            ->assertSee('****');

        // 3. PosReportsArSettlement & PosReports tab-ar-settlement
        Livewire::test(PosReportsArSettlement::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->assertSee('JE-AR-888')
            ->assertSee('****');

        Livewire::test(PosReports::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->set('activeTab', 'ar-settlement')
            ->assertSee('JE-AR-888')
            ->assertSee('****');

        // 4. PosCustomerPayments table, detail modal, create modal
        Livewire::test(PosCustomerPayments::class)
            ->assertSee('INV-AUDIT-888')
            ->assertSee('****')
            ->assertDontSee('Rp 650.000')
            ->call('showDetails', $piutangSale->id)
            ->assertSee('****')
            ->call('closeDetails');

        Livewire::test(PosCustomerPayments::class)
            ->set('customer_id', $censoredCustomer->id)
            ->assertDontSee('Rp 650.000')
            ->assertSee('****');

        // 5. PosCustomers table & WhatsApp billing preview modal
        Livewire::test(PosCustomers::class)
            ->assertSee('Dealer Rahasia')
            ->assertSee('****')
            ->assertDontSee('Rp 650.000')
            ->call('openBillingModal', $censoredCustomer->id)
            ->assertSet('showBillingModal', true)
            ->assertDontSee('650.000')
            ->assertSee('****');

        // 6. PosReportsSalesQueue table + print template (per-log rows show **** while summary KPI card remains aggregate) & Excel export array
        $queueHtml = Livewire::test(PosReportsSalesQueue::class)
            ->set('selectedBranchId', $this->branchA->id)
            ->set('selectedDate', now()->toDateString())
            ->assertSee('INV-AUDIT-888')
            ->assertSee('****')
            ->html();

        $queueLogRows = [];
        $matchedCount = preg_match_all('/<tr\b[^>]*>(?:(?!<\/tr>)[\s\S])*?INV-AUDIT-888(?:(?!<\/tr>)[\s\S])*?<\/tr>/', $queueHtml, $queueLogRows);
        $this->assertSame(1, $matchedCount);
        $this->assertStringContainsString('****', $queueLogRows[0][0]);
        $this->assertStringNotContainsString('650.000', $queueLogRows[0][0]);

        $queueSummaryStats = \App\Helpers\SalesQueueHelper::getDailyStats($this->branchA->id, now()->toDateString());
        $queueLeaderboard = collect([[
            'user_id' => $this->cashier->id,
            'name' => $this->cashier->name,
            'employee_nik' => '-',
            'total_servings' => 1,
            'total_closings' => 1,
            'closing_rate' => 100,
            'total_revenue' => 650000,
            'avg_duration_minutes' => 30,
        ]]);

        $queuePrintHtml = view('livewire.pos-reports-sales-queue.components.print-template', [
            'currentBranch' => $this->branchA,
            'selectedDate' => now()->toDateString(),
            'summaryStats' => $queueSummaryStats,
            'leaderboard' => $queueLeaderboard,
        ])->render();
        $printLogRows = [];
        $printMatchedCount = preg_match_all('/<tr\b[^>]*>(?:(?!<\/tr>)[\s\S])*?INV-AUDIT-888(?:(?!<\/tr>)[\s\S])*?<\/tr>/', $queuePrintHtml, $printLogRows);
        $this->assertSame(1, $printMatchedCount);
        $this->assertStringContainsString('****', $printLogRows[0][0]);
        $this->assertStringNotContainsString('650.000', $printLogRows[0][0]);

        $export = new SalesQueueExport(
            branch: $this->branchA,
            date: now()->toDateString(),
            summaryStats: $queueSummaryStats,
            leaderboard: $queueLeaderboard,
            logs: collect([$dutyLog->load(['user.employee', 'sale.pricingTier', 'sale.customer.pricingTier', 'sale.items.pricingTier', 'creator'])]),
            exportedBy: $this->cashier
        );
        $rows = $export->array();
        $dutyRow = collect($rows)->first(fn ($row) => is_array($row) && ($row[7] ?? null) === 'INV-AUDIT-888');
        $this->assertNotNull($dutyRow);
        $this->assertSame('****', $dutyRow[8]);

        // Authorized supervisor sees real values on audited pages too
        $this->actingAs($this->supervisor);
        Livewire::test(PosCustomers::class)
            ->assertSee('Rp 650.000')
            ->call('openBillingModal', $censoredCustomer->id)
            ->assertSee('650.000');
    }
}
