<?php

namespace Tests\Feature;

use App\Actions\Commission\CalculateSaleCommission;
use App\Actions\PosOtp\GeneratePosActionOtp;
use App\Actions\Sales\CreatePOSSale;
use App\Helpers\PermissionHelper;
use App\Helpers\ReportHelper;
use App\Livewire\POS;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\CommissionScheme;
use App\Models\DiscountEvent;
use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PosActionOtpLog;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesCommissionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosOperationalStockAndDiscountControlTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected User $cashierA;
    protected User $cashierB;
    protected ProductVariant $variant;
    protected CashSession $sessionA;
    protected CashSession $sessionB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        PermissionHelper::ensureAllPermissionsExist();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $cashierRole = Role::firstOrCreate(['name' => 'kasir', 'guard_name' => 'web']);

        $cashierPerms = [
            'fo.access',
            'fo.pos.view',
            'fo.pos.checkout',
            'fo.pos.discount',
            'fo.pos.print',
            'fo.transactions.view',
            'fo.reports.sales',
            'fo.reports.operational',
        ];
        $cashierRole->syncPermissions(array_map(fn ($p) => Permission::findByName($p, 'web'), $cashierPerms));

        $this->branchA = Branch::create(['name' => 'Cabang A', 'address' => 'Jl. A', 'phone' => '08111', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'address' => 'Jl. B', 'phone' => '08222', 'is_active' => true]);

        $this->owner = User::factory()->create(['name' => 'Owner', 'is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->cashierA = User::factory()->create(['name' => 'Kasir A', 'is_active' => true]);
        $this->cashierA->assignRole($cashierRole);
        $this->cashierA->branches()->attach($this->branchA->id);

        $this->cashierB = User::factory()->create(['name' => 'Kasir B', 'is_active' => true]);
        $this->cashierB->assignRole($cashierRole);
        $this->cashierB->branches()->attach($this->branchB->id);

        $product = Product::create([
            'name' => 'Senar Gitar Test',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SNR-OPS-001',
            'name' => 'Light',
            'price' => 100000,
            'cost_price' => 60000,
            'hpp' => 60000,
            'is_active' => true,
        ]);

        foreach ([$this->branchA, $this->branchB] as $branch) {
            ProductBranchStock::create([
                'product_variant_id' => $this->variant->id,
                'branch_id' => $branch->id,
                'stock' => 20,
                'hpp' => 60000,
                'branch_sku' => 'SNR-OPS-001',
            ]);
            ProductBranchPrice::create([
                'product_variant_id' => $this->variant->id,
                'branch_id' => $branch->id,
                'price' => 100000,
                'cost_price' => 60000,
                'hpp' => 60000,
                'discount_value' => 0,
                'discount_type' => 'percent',
                'tax_value' => 0,
                'tax_type' => 'percent',
                'allow_manual_discount' => true,
            ]);
        }

        $this->sessionA = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $this->sessionB = CashSession::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->cashierB->id,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        Account::firstOrCreate(['code' => '111101001'], ['name' => 'KAS', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '411101001'], ['name' => 'PENJUALAN', 'classification' => 'Revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '511501001'], ['name' => 'HARGA POKOK PENJUALAN', 'classification' => 'Expense', 'is_active' => true]);
        Account::firstOrCreate(['code' => '611901001'], ['name' => 'BEBAN OPERASIONAL STOK', 'classification' => 'Expense', 'is_active' => true]);
    }

    public function test_manual_discount_toggle_is_isolated_per_branch_and_event_discount_still_works(): void
    {
        // Turn OFF manual discount ONLY in Branch A (default discount = 0)
        ProductBranchPrice::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->update(['allow_manual_discount' => false, 'discount_value' => 0, 'discount_type' => 'percent']);

        $this->assertFalse($this->variant->allowsManualDiscountForBranch($this->branchA->id));
        $this->assertTrue($this->variant->allowsManualDiscountForBranch($this->branchB->id));

        $otp = app(GeneratePosActionOtp::class)->execute($this->owner);

        // Branch A: Non-owner manual discount WITHOUT OTP is rejected (OTP required)
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'payment_method' => 'Tunai',
                'paid_amount' => 90000,
                'items' => [[
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 100000,
                    'discount_amount' => 10000,
                ]],
            ]);
            $this->fail('Expected manual discount without OTP to be rejected in Branch A.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        // Branch A: Non-owner manual discount WITH valid OTP succeeds and logs manual_discount_checkout
        $saleWithOtp = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 90000,
            'otp_code' => $otp->code,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 10000,
            ]],
        ]);
        $this->assertSame(90000, $saleWithOtp->grand_total);
        $this->assertTrue(PosActionOtpLog::where('sale_id', $saleWithOtp->id)->where('action', 'manual_discount_checkout')->exists());

        // Branch A: Non-owner with Event Discount WITHOUT OTP still succeeds
        $saleWithEvent = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 90000,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 10000,
                'event_discount_applied' => true,
            ]],
        ]);
        $this->assertSame(90000, $saleWithEvent->grand_total);

        // Branch A: Non-owner with Product Default Discount (10% = 10000) WITHOUT OTP succeeds
        ProductBranchPrice::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->update(['allow_manual_discount' => false, 'discount_value' => 10, 'discount_type' => 'percent']);

        $saleWithDefault = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 90000,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 10000,
            ]],
        ]);
        $this->assertSame(90000, $saleWithDefault->grand_total);

        // Branch A: Non-owner overriding Product Default Discount (15000 > 10000) WITHOUT OTP is rejected
        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'payment_method' => 'Tunai',
                'paid_amount' => 85000,
                'items' => [[
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 100000,
                    'discount_amount' => 15000,
                ]],
            ]);
            $this->fail('Expected overriding product default discount without OTP to be rejected in Branch A.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        // Branch A: Owner manual discount WITHOUT OTP bypasses
        $this->actingAs($this->owner);
        $saleOwnerBypass = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 85000,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 15000,
            ]],
        ]);
        $this->assertSame(85000, $saleOwnerBypass->grand_total);

        // Branch B (switch ON) still allows non-owner manual discount WITHOUT OTP
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $saleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'cash_session_id' => $this->sessionB->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 85000,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 15000,
            ]],
        ]);
        $this->assertSame(85000, $saleB->grand_total);
    }

    public function test_otp_required_for_non_owner_operational_and_full_discount_and_owner_bypasses(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        // Non-owner without OTP rejected for operational
        $this->expectException(InvalidArgumentException::class);
        app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Operasional',
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'operational_type' => 'complimentary',
            ]],
        ]);
    }

    public function test_non_owner_succeeds_with_valid_otp_and_logs_audit_and_owner_bypasses(): void
    {
        $otp = app(GeneratePosActionOtp::class)->execute($this->owner);

        // Non-owner succeeds with valid OTP for 100% global (nota) discount
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $fullDiscSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 0,
            'discount_amount' => 100000,
            'otp_code' => $otp->code,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 0,
            ]],
        ]);

        $this->assertSame(0, $fullDiscSale->grand_total);
        $this->assertTrue(PosActionOtpLog::where('sale_id', $fullDiscSale->id)->where('action', 'full_discount_checkout')->exists());

        // Owner bypasses OTP for pure operational checkout
        $this->actingAs($this->owner);
        $opSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Operasional',
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 2,
                'price' => 100000,
                'operational_type' => 'csr',
            ]],
        ]);

        $this->assertTrue($opSale->is_operational_only);
        $this->assertSame(0, $opSale->grand_total);
    }

    public function test_pure_operational_and_mix_accounting_reports_commission_and_invoice_isolation(): void
    {
        $employee = Employee::create([
            'user_id' => $this->cashierA->id,
            'branch_id' => $this->branchA->id,
            'nik' => 'EMP-OPS-001',
            'name' => 'Kasir A',
            'is_active' => true,
        ]);
        $scheme = CommissionScheme::create([
            'name' => 'Komisi Test',
            'branch_id' => $this->branchA->id,
            'type' => 'percentage',
            'value' => 5,
            'is_active' => true,
        ]);

        $secondProduct = Product::create(['name' => 'Pick Gitar', 'type' => 'physical', 'category' => 'Aksesoris', 'is_active' => true]);
        $secondVariant = ProductVariant::create([
            'product_id' => $secondProduct->id,
            'sku' => 'PCK-001',
            'name' => 'Medium',
            'price' => 50000,
            'cost_price' => 20000,
            'hpp' => 20000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $secondVariant->id,
            'branch_id' => $this->branchA->id,
            'stock' => 20,
            'hpp' => 20000,
            'branch_sku' => 'PCK-001',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $secondVariant->id,
            'branch_id' => $this->branchA->id,
            'price' => 50000,
            'cost_price' => 20000,
            'hpp' => 20000,
            'allow_manual_discount' => true,
        ]);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        // 1. Pure Operational sale in Branch A (2 x 100.000 = 200.000 nominal, HPP 120.000)
        $opSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->cashierA->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Operasional',
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 2,
                'price' => 100000,
                'operational_type' => 'operasional_toko',
            ]],
        ]);

        $this->assertTrue($opSale->is_operational_only);
        $this->assertSame(0, $opSale->grand_total);
        $this->assertSame(18, ProductBranchStock::where('product_variant_id', $this->variant->id)->where('branch_id', $this->branchA->id)->value('stock'));
        $this->assertNull(app(CalculateSaleCommission::class)->execute($opSale, $employee, $scheme));

        // Verify journal hits 611901001 BEBAN OPERASIONAL STOK, NOT 511501001 HPP
        $opJournal = JournalEntry::where('reference_type', 'Sales')->where('reference_id', $opSale->id)->first();
        $this->assertNotNull($opJournal);
        $opExpenseAcc = Account::where('branch_id', $this->branchA->id)->where('code', '611901001')->firstOrFail();
        $cogsAcc = Account::where('code', '511501001')->first();
        $this->assertTrue(JournalItem::where('journal_entry_id', $opJournal->id)->where('account_id', $opExpenseAcc->id)->where('debit', 120000)->exists());
        $this->assertFalse(JournalItem::where('journal_entry_id', $opJournal->id)->where('account_id', $cogsAcc->id)->exists());

        // 2. Mix transaction in Branch A (1 regular 50.000 + 1 complimentary 100.000)
        $mixSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->cashierA->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Tunai',
            'paid_amount' => 50000,
            'items' => [
                [
                    'variant_id' => $secondVariant->id,
                    'qty' => 1,
                    'price' => 50000,
                    'discount_amount' => 0,
                ],
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 100000,
                    'operational_type' => 'complimentary',
                ],
            ],
        ]);

        $this->assertFalse($mixSale->is_operational_only);
        $this->assertSame(50000, $mixSale->grand_total);

        // Verify mix journal splits HPP (20.000) vs Operational Expense (60.000)
        $mixJournal = JournalEntry::where('reference_type', 'Sales')->where('reference_id', $mixSale->id)->first();
        $this->assertTrue(JournalItem::where('journal_entry_id', $mixJournal->id)->where('account_id', $cogsAcc->id)->where('debit', 20000)->exists());
        $this->assertTrue(JournalItem::where('journal_entry_id', $mixJournal->id)->where('account_id', $opExpenseAcc->id)->where('debit', 60000)->exists());

        // Verify Sales Report excludes pure operational, includes mix with badge & regular COGS only
        $salesReport = ReportHelper::getSalesReport([
            'branchId' => $this->branchA->id,
            'dateFrom' => now()->toDateString(),
            'dateTo' => now()->toDateString(),
        ]);
        $this->assertSame(1, $salesReport['total_transactions']);
        $this->assertSame(50000, $salesReport['grand_total']);
        $this->assertSame(20000, $salesReport['total_cogs']);

        $salesDetail = ReportHelper::getDailySalesDetailReport([
            'branchId' => $this->branchA->id,
            'dateFrom' => now()->toDateString(),
            'dateTo' => now()->toDateString(),
        ]);
        $labels = collect($salesDetail['items'])->pluck('operational_type_label')->filter()->values()->all();
        $this->assertSame(['Complimentary'], $labels);

        // Verify Operational Report includes both pure op (200k) and mix op item (100k) = 300k
        $opReportA = ReportHelper::getOperationalReport([
            'branchId' => $this->branchA->id,
            'dateFrom' => now()->toDateString(),
            'dateTo' => now()->toDateString(),
        ]);
        $this->assertSame(2, $opReportA['total_transactions']);
        $this->assertSame(3, $opReportA['total_qty']);
        $this->assertSame(300000, $opReportA['total_nominal']);

        // Branch B isolation: Operational report is empty
        $opReportB = ReportHelper::getOperationalReport([
            'branchId' => $this->branchB->id,
            'dateFrom' => now()->toDateString(),
            'dateTo' => now()->toDateString(),
        ]);
        $this->assertSame(0, $opReportB['total_transactions']);

        // Printable Operational Invoice HTML & PDF for Branch A succeed
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $this->get(route('pos.reports.operational'))
            ->assertOk()
            ->assertSee('Laporan Manajemen Operasional')
            ->assertSee('300.000');

        $this->get(route('pos.receipt.operational', $opSale))
            ->assertOk()
            ->assertSee('BUKTI PEMAKAIAN BARANG INTERNAL')
            ->assertDontSee('Jenis Transaksi:')
            ->assertSee('200.000');

        $this->get(route('pos.receipt.operational.pdf', $opSale))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Cross-branch access from Branch B is forbidden
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $this->get(route('pos.receipt.operational', $opSale))->assertForbidden();
        $this->get(route('pos.receipt.operational.pdf', $opSale))->assertForbidden();
    }

    public function test_pos_livewire_all_operational_cart_opens_confirmation_without_payment_modal(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('setItemOperationalType', $this->variant->id, 'csr')
            ->assertSet('isAllOperationalCart', true)
            ->call('openPayment')
            ->assertSet('showPaymentModal', false)
            ->assertSet('showCheckoutOtpModal', true)
            ->assertSet('checkoutOtpMode', 'operational_only');
    }

    public function test_operational_numbering_is_separate_from_sales_invoices_and_isolated_per_branch(): void
    {
        $dateStr = now()->format('Ymd');

        // Normal sale #1 in Branch A
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $sale1 = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->cashierA->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Tunai',
            'paid_amount' => 100000,
            'items' => [
                ['variant_id' => $this->variant->id, 'qty' => 1, 'price' => 100000],
            ],
        ]);
        $this->assertStringStartsWith('INV-', $sale1->invoice_number);
        $this->assertStringEndsWith('-0001', $sale1->invoice_number);

        // Pure operational sale in Branch A -> must use OPR-...-0001 and NOT consume INV sequence
        $otpA = app(GeneratePosActionOtp::class)->execute($this->owner);
        $opSaleA1 = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->cashierA->id,
            'invoice_date' => now()->toDateString(),
            'otp_code' => $otpA->code,
            'items' => [
                ['variant_id' => $this->variant->id, 'qty' => 1, 'price' => 100000, 'operational_type' => 'operasional_toko'],
            ],
        ]);
        $this->assertTrue($opSaleA1->is_operational_only);
        $this->assertStringStartsWith('OPR-', $opSaleA1->invoice_number);
        $this->assertStringContainsString($dateStr . '-0001', $opSaleA1->invoice_number);

        // Normal sale #2 in Branch A -> sequence must continue cleanly at 0002
        $sale2 = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->cashierA->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => 'Tunai',
            'paid_amount' => 100000,
            'items' => [
                ['variant_id' => $this->variant->id, 'qty' => 1, 'price' => 100000],
            ],
        ]);
        $this->assertStringStartsWith('INV-', $sale2->invoice_number);
        $this->assertStringEndsWith('-0002', $sale2->invoice_number);

        // Pure operational sale in Branch B -> isolated sequence starts at 0001
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $otpB = app(GeneratePosActionOtp::class)->execute($this->owner);
        $opSaleB1 = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'cash_session_id' => $this->sessionB->id,
            'sales_rep_id' => $this->cashierB->id,
            'invoice_date' => now()->toDateString(),
            'otp_code' => $otpB->code,
            'items' => [
                ['variant_id' => $this->variant->id, 'qty' => 1, 'price' => 100000, 'operational_type' => 'csr'],
            ],
        ]);
        $this->assertTrue($opSaleB1->is_operational_only);
        $this->assertStringStartsWith('OPR-', $opSaleB1->invoice_number);
        $this->assertStringContainsString($dateStr . '-0001', $opSaleB1->invoice_number);
        $this->assertNotSame($opSaleA1->invoice_number, $opSaleB1->invoice_number);
    }

    public function test_pos_operational_mode_auto_tags_items_requires_otp_and_shows_new_button(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        // Normal POS no longer shows per-item "Pilih Operasional" dropdown
        Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->assertDontSee('Pilih Operasional');

        // Operational report shows "Buat Operasional Baru" button linking to /pos?mode=operational
        $this->get(route('pos.reports.operational'))
            ->assertOk()
            ->assertSee('Buat Operasional Baru')
            ->assertSee('/pos?mode=operational', false);

        // Mount POS with ?mode=operational
        $otp = app(GeneratePosActionOtp::class)->execute($this->owner);

        $component = Livewire::withQueryParams(['mode' => 'operational'])
            ->test(POS::class)
            ->assertSet('operationalMode', true)
            ->call('addToCart', $this->variant->id)
            ->assertSet('isAllOperationalCart', true)
            ->assertSet('grandTotal', 0)
            ->assertSee('bg-indigo-600', false)
            ->assertDontSee('bg-purple-600', false)
            ->assertDontSee('Pilih Operasional Item', false);

        $this->assertStringStartsWith('OPR-', (string) $component->get('previewInvoiceNumber'));

        // Open confirmation modal -> must select operational type -> invalid OTP rejected -> valid OTP saves full meta
        $component
            ->call('openPayment')
            ->assertSet('showPaymentModal', false)
            ->assertSet('showCheckoutOtpModal', true)
            ->assertSet('checkoutOtpMode', 'operational_only')
            // Fails when operational type not selected yet
            ->set('operationalTypeSelection', '')
            ->call('confirmCheckoutOtp')
            ->assertNotSet('operationalFormError', '')
            ->assertSet('showCheckoutOtpModal', true)
            // Select operational type + optional fields + invalid OTP -> rejected
            ->set('operationalTypeSelection', 'csr')
            ->set('operationalPurpose', 'Donasi Sekolah Musik')
            ->set('operationalRecipient', 'SMK Seni Jakarta')
            ->set('operationalNotes', 'Pengeluaran tahap 1')
            ->set('checkoutOtpCode', '000000')
            ->call('confirmCheckoutOtp')
            ->assertSet('operationalFormError', '')
            ->assertNotSet('checkoutOtpError', '')
            // Valid OTP -> saved!
            ->set('checkoutOtpCode', $otp->code)
            ->call('confirmCheckoutOtp')
            ->assertSet('showCheckoutOtpModal', false)
            ->assertSet('cart', []);

        $savedOp = Sale::where('branch_id', $this->branchA->id)->latest('id')->first();
        $this->assertNotNull($savedOp);
        $this->assertTrue($savedOp->is_operational_only);
        $this->assertStringStartsWith('OPR-', $savedOp->invoice_number);
        $this->assertSame(0, $savedOp->grand_total);
        $this->assertSame('csr', $savedOp->items()->first()?->operational_type);
        $this->assertSame('Donasi Sekolah Musik', $savedOp->operational_purpose);
        $this->assertSame('SMK Seni Jakarta', $savedOp->operational_recipient);
        $this->assertSame('Pengeluaran tahap 1', $savedOp->notes);

        // Operational report displays purpose & recipient
        $this->get(route('pos.reports.operational'))
            ->assertOk()
            ->assertSee('Donasi Sekolah Musik')
            ->assertSee('SMK Seni Jakarta');

        // Operational transaction MUST NOT appear in POS Transactions list
        $this->get(route('pos.transactions'))
            ->assertOk()
            ->assertDontSee($savedOp->invoice_number);
    }

    public function test_normal_pos_preview_switches_between_opr_and_inv_when_toggling_operational(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $component = Livewire::test(POS::class)
            ->assertSet('operationalMode', false)
            ->call('addToCart', $this->variant->id);

        $this->assertStringStartsWith('INV-', (string) $component->get('previewInvoiceNumber'));

        $component->call('setItemOperationalType', $this->variant->id, 'complimentary');
        $this->assertStringStartsWith('OPR-', (string) $component->get('previewInvoiceNumber'));

        $component->call('setItemOperationalType', $this->variant->id, '');
        $this->assertStringStartsWith('INV-', (string) $component->get('previewInvoiceNumber'));
    }

    public function test_operational_report_supports_edit_and_delete_with_otp_and_branch_isolation(): void
    {
        $cashierRole = Role::findByName('kasir', 'web');
        $cashierRole->givePermissionTo(['fo.pos.edit_sale', 'fo.transactions.delete']);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $stockBefore = (int) ProductBranchStock::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->value('stock');

        $opSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'invoice_date' => now()->toDateString(),
            'items' => [
                ['variant_id' => $this->variant->id, 'qty' => 2, 'price' => 100000, 'operational_type' => 'operasional_toko'],
            ],
        ]);

        // Owner sees Edit & Hapus buttons and can edit directly (OTP bypass)
        $this->get(route('pos.reports.operational'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Hapus');

        Livewire::test(\App\Livewire\PosReportsOperational::class)
            ->call('requestEditSale', $opSale->id)
            ->assertRedirect('/pos?edit=' . $opSale->id);

        // Non-owner in Branch A must pass OTP for edit & delete
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $otp = app(GeneratePosActionOtp::class)->execute($this->owner);

        Livewire::test(\App\Livewire\PosReportsOperational::class)
            ->call('requestEditSale', $opSale->id)
            ->assertSet('showOtpActionModal', true)
            ->assertSet('otpActionType', 'edit_sale')
            ->set('otpCode', '000000')
            ->call('submitOtpAction')
            ->assertNotSet('otpError', '')
            ->set('otpCode', $otp->code)
            ->call('submitOtpAction')
            ->assertRedirect('/pos?edit=' . $opSale->id);

        // Cross-branch isolation: Cashier B cannot edit/delete Branch A's operational sale
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        try {
            Livewire::test(\App\Livewire\PosReportsOperational::class)
                ->call('confirmDeleteSale', $opSale->id);
            $this->fail('Expected cross-branch delete to be denied.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->assertTrue(true);
        }

        // Owner deletes operational sale -> stock restored
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        Livewire::test(\App\Livewire\PosReportsOperational::class)
            ->call('confirmDeleteSale', $opSale->id)
            ->assertSet('showOtpActionModal', true)
            ->assertSet('otpActionType', 'delete_sale')
            ->call('submitOtpAction')
            ->assertSet('showOtpActionModal', false);

        $this->assertNull(Sale::find($opSale->id));
        $stockAfter = (int) ProductBranchStock::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->value('stock');
        $this->assertSame($stockBefore, $stockAfter);
    }

    public function test_bulk_disable_manual_discount_only_affects_active_branch(): void
    {
        $secondProduct = Product::create(['name' => 'Kabel Audio Test', 'type' => 'physical', 'category' => 'Aksesoris', 'is_active' => true]);
        $secondVariant = ProductVariant::create([
            'product_id' => $secondProduct->id,
            'sku' => 'KBL-BULK-01',
            'name' => '3m',
            'price' => 80000,
            'cost_price' => 40000,
            'hpp' => 40000,
            'is_active' => true,
        ]);

        foreach ([$this->branchA, $this->branchB] as $branch) {
            ProductBranchPrice::updateOrCreate(
                ['product_variant_id' => $secondVariant->id, 'branch_id' => $branch->id],
                ['price' => 80000, 'cost_price' => 40000, 'hpp' => 40000, 'allow_manual_discount' => true]
            );
            ProductBranchPrice::where('product_variant_id', $this->variant->id)
                ->where('branch_id', $branch->id)
                ->update(['allow_manual_discount' => true]);
        }

        $updated = app(\App\Actions\Product\BulkSetManualDiscount::class)->execute(
            [$this->variant, $secondVariant],
            $this->branchA->id,
            false
        );

        $this->assertSame(2, $updated);
        $this->assertFalse($this->variant->fresh()->allowsManualDiscountForBranch($this->branchA->id));
        $this->assertFalse($secondVariant->fresh()->allowsManualDiscountForBranch($this->branchA->id));
        // Branch B must remain untouched
        $this->assertTrue($this->variant->fresh()->allowsManualDiscountForBranch($this->branchB->id));
        $this->assertTrue($secondVariant->fresh()->allowsManualDiscountForBranch($this->branchB->id));
    }

    public function test_pos_livewire_allows_editing_restricted_discount_and_toggles_otp_requirement(): void
    {
        // Branch A: switch OFF, default discount 10%
        ProductBranchPrice::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->update(['allow_manual_discount' => false, 'discount_value' => 10, 'discount_type' => 'percent']);

        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $component = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id);

        // Untouched default discount (10% = 10000) does NOT require OTP
        $this->assertFalse($component->instance()->requiresCheckoutOtp);

        // Untouched event discount also does NOT require OTP even when switch is OFF
        $cart = $component->get('cart');
        $cart[$this->variant->id]['discount_event_name'] = 'YEAR END SALE';
        $cart[$this->variant->id]['discount_value'] = 20;
        $cart[$this->variant->id]['discount_type'] = 'percent';
        $cart[$this->variant->id]['discount_amount'] = 20000;
        $component->set('cart', $cart);
        $this->assertFalse($component->instance()->requiresCheckoutOtp);

        // Cashier edits discount on restricted item -> allowed (not locked) and triggers OTP requirement
        $component->call('updateItemDiscountValue', $this->variant->id, 15);
        $updatedCart = $component->get('cart');
        $this->assertSame(15000, intval($updatedCart[$this->variant->id]['discount_amount']));
        $this->assertNull($updatedCart[$this->variant->id]['discount_event_name']);
        $this->assertTrue($updatedCart[$this->variant->id]['event_discount_cancelled']);
        $this->assertTrue($component->instance()->requiresCheckoutOtp);

        // Setting discount back to 0 clears OTP requirement
        $component->call('updateItemDiscountValue', $this->variant->id, 0);
        $this->assertFalse($component->instance()->requiresCheckoutOtp);

        // Branch B: switch ON -> editing discount up to 100% does NOT require OTP
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $componentB = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('updateItemDiscountValue', $this->variant->id, 15);

        $this->assertFalse($componentB->instance()->requiresCheckoutOtp);

        $componentB->call('updateItemDiscountValue', $this->variant->id, 100);
        $this->assertFalse($componentB->instance()->hasFullManualDiscount);
        $this->assertFalse($componentB->instance()->requiresCheckoutOtp);
    }

    public function test_item_discount_100_percent_skips_otp_when_manual_discount_enabled_but_global_and_restricted_require_otp(): void
    {
        // Branch A: allow_manual_discount = false | Branch B: allow_manual_discount = true
        ProductBranchPrice::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchA->id)
            ->update(['allow_manual_discount' => false, 'discount_value' => 0, 'discount_type' => 'percent']);
        ProductBranchPrice::where('product_variant_id', $this->variant->id)
            ->where('branch_id', $this->branchB->id)
            ->update(['allow_manual_discount' => true, 'discount_value' => 0, 'discount_type' => 'percent']);

        $otp = app(GeneratePosActionOtp::class)->execute($this->owner);

        // 1. Branch B (allow_manual_discount = true): 100% item discount requires NO OTP (Livewire + Action)
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $componentB = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('updateItemDiscountValue', $this->variant->id, 100);

        $this->assertFalse($componentB->instance()->hasFullManualDiscount);
        $this->assertFalse($componentB->instance()->requiresCheckoutOtp);

        $freeItemSaleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'cash_session_id' => $this->sessionB->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 0,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 100000,
            ]],
        ]);
        $this->assertSame(0, $freeItemSaleB->grand_total);
        $this->assertFalse(PosActionOtpLog::where('sale_id', $freeItemSaleB->id)->exists());

        // 2. Branch B (allow_manual_discount = true): global/nota 100% discount STILL requires OTP
        $componentGlobalB = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->set('discountType', 'fixed')
            ->set('discountValue', 100000);

        $this->assertTrue($componentGlobalB->instance()->hasFullManualDiscount);
        $this->assertTrue($componentGlobalB->instance()->requiresCheckoutOtp);

        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchB->id,
                'cash_session_id' => $this->sessionB->id,
                'payment_method' => 'Tunai',
                'paid_amount' => 0,
                'discount_amount' => 100000,
                'items' => [[
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 100000,
                    'discount_amount' => 0,
                ]],
            ]);
            $this->fail('Expected global 100% discount without OTP to be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        $globalDiscSaleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'cash_session_id' => $this->sessionB->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 0,
            'discount_amount' => 100000,
            'otp_code' => $otp->code,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 0,
            ]],
        ]);
        $this->assertSame(0, $globalDiscSaleB->grand_total);
        $this->assertTrue(PosActionOtpLog::where('sale_id', $globalDiscSaleB->id)->where('action', 'full_discount_checkout')->exists());

        // 3. Branch A (allow_manual_discount = false): same variant with 100% item discount STILL requires OTP (branch isolated)
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $componentA = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('updateItemDiscountValue', $this->variant->id, 100);

        $this->assertTrue($componentA->instance()->hasFullManualDiscount);
        $this->assertTrue($componentA->instance()->requiresCheckoutOtp);

        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'payment_method' => 'Tunai',
                'paid_amount' => 0,
                'items' => [[
                    'variant_id' => $this->variant->id,
                    'qty' => 1,
                    'price' => 100000,
                    'discount_amount' => 100000,
                ]],
            ]);
            $this->fail('Expected restricted 100% item discount without OTP to be rejected in Branch A.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        $restrictedFreeSaleA = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 0,
            'otp_code' => $otp->code,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 1,
                'price' => 100000,
                'discount_amount' => 100000,
            ]],
        ]);
        $this->assertSame(0, $restrictedFreeSaleA->grand_total);
        $this->assertTrue(PosActionOtpLog::where('sale_id', $restrictedFreeSaleA->id)->where('action', 'full_discount_checkout')->exists());
    }

    public function test_restricted_item_default_fixed_discount_multiplies_by_qty_without_triggering_otp(): void
    {
        // Branch A: allow_manual_discount = false, default fixed discount = Rp 500/item
        // Branch B: allow_manual_discount = true, default fixed discount = Rp 500/item
        foreach ([$this->branchA->id => false, $this->branchB->id => true] as $branchId => $allowManual) {
            ProductBranchPrice::where('product_variant_id', $this->variant->id)
                ->where('branch_id', $branchId)
                ->update([
                    'price' => 5000,
                    'allow_manual_discount' => $allowManual,
                    'discount_value' => 500,
                    'discount_type' => 'fixed',
                ]);
        }

        // Branch A (restricted): untouched default Rp 500 x 10 = Rp 5.000 must NOT require OTP
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $componentA = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('setCartQty', $this->variant->id, 10);

        $this->assertSame(5000, intval($componentA->get('cart')[$this->variant->id]['discount_amount']));
        $this->assertSame(45000, intval($componentA->instance()->subtotal));
        $this->assertFalse($componentA->instance()->requiresCheckoutOtp);

        $saleDefaultA = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 45000,
            'items' => [[
                'variant_id' => $this->variant->id,
                'qty' => 10,
                'price' => 5000,
                'discount_amount' => 5000,
            ]],
        ]);
        $this->assertSame(45000, $saleDefaultA->grand_total);
        $this->assertFalse(PosActionOtpLog::where('sale_id', $saleDefaultA->id)->exists());

        // Branch A (restricted): increasing fixed discount to Rp 600 x 10 = Rp 6.000 (> 5.000) MUST require OTP
        $componentA->call('updateItemDiscountValue', $this->variant->id, 600);
        $this->assertSame(6000, intval($componentA->get('cart')[$this->variant->id]['discount_amount']));
        $this->assertSame(44000, intval($componentA->instance()->subtotal));
        $this->assertTrue($componentA->instance()->requiresCheckoutOtp);

        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'payment_method' => 'Tunai',
                'paid_amount' => 44000,
                'items' => [[
                    'variant_id' => $this->variant->id,
                    'qty' => 10,
                    'price' => 5000,
                    'discount_amount' => 6000,
                ]],
            ]);
            $this->fail('Expected overriding fixed default discount per item without OTP to be rejected in Branch A.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        // Branch B (allowed): increasing fixed discount to Rp 600 x 10 = Rp 6.000 MUST NOT require OTP
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id, 'active_branch_id' => $this->branchB->id]);

        $componentB = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id)
            ->call('setCartQty', $this->variant->id, 10)
            ->call('updateItemDiscountValue', $this->variant->id, 600);

        $this->assertSame(6000, intval($componentB->get('cart')[$this->variant->id]['discount_amount']));
        $this->assertSame(44000, intval($componentB->instance()->subtotal));
        $this->assertFalse($componentB->instance()->requiresCheckoutOtp);
    }
}
