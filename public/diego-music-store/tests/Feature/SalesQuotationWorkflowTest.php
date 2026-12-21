<?php

namespace Tests\Feature;

use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\CreateSalesQuotation;
use App\Actions\Sales\GenerateSalesQuotationPdf;
use App\Livewire\POS;
use App\Livewire\PosSalesQuotations;
use App\Livewire\POSTransactions;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\SaleCategory;
use App\Models\SalesQuotation;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SalesQuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $staffA;
    private User $staffB;
    private ProductVariant $variantA;
    private ProductVariant $variantB;
    private Customer $customerA;
    private Customer $customerB;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Account::firstOrCreate(['code' => '1-1000'], ['name' => 'Kas Utama', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1200'], ['name' => 'Piutang Dagang', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1110'], ['name' => 'Bank BCA', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1300'], ['name' => 'Persediaan Barang', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4-1000'], ['name' => 'Pendapatan Penjualan', 'classification' => 'Revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5-1000'], ['name' => 'Harga Pokok Penjualan', 'classification' => 'Expense', 'is_active' => true]);

        $this->branchA = Branch::create([
            'name' => 'Cabang Alpha',
            'store_name' => 'Diego Music Alpha',
            'address' => 'Jl. Alpha No. 1',
            'phone' => '0811111111',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Beta',
            'store_name' => 'Diego Music Beta',
            'address' => 'Jl. Beta No. 2',
            'phone' => '0822222222',
            'is_active' => true,
        ]);

        PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            ['name' => 'Tunai', 'is_active' => true]
        );

        PricingTier::firstOrCreate([
            'branch_id' => $this->branchA->id,
            'name' => 'Retail',
        ], [
            'censor_prices' => false,
            'price_follows_hpp' => false,
        ]);
        PricingTier::firstOrCreate([
            'branch_id' => $this->branchB->id,
            'name' => 'Retail',
        ], [
            'censor_prices' => false,
            'price_follows_hpp' => false,
        ]);

        SaleCategory::firstOrCreate([
            'branch_id' => $this->branchA->id,
            'name' => 'Store',
        ], [
            'is_active' => true,
        ]);
        SaleCategory::firstOrCreate([
            'branch_id' => $this->branchB->id,
            'name' => 'Store',
        ], [
            'is_active' => true,
        ]);

        $perms = [
            'fo.access',
            'fo.pos.view',
            'fo.pos.checkout',
            'fo.pos.discount',
            'fo.pos.print',
            'fo.transactions.view',
            'fo.sales_quotations.view',
            'fo.sales_quotations.create',
            'fo.sales_quotations.edit',
            'fo.sales_quotations.delete',
            'fo.sales_quotations.convert',
            'bo.sales_quotations.view',
        ];
        foreach ($perms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'sq_tester_role', 'guard_name' => 'web']);
        $role->syncPermissions($perms);

        $this->staffA = User::factory()->create(['is_active' => true]);
        $this->staffA->assignRole($role);
        $this->staffA->branches()->attach([$this->branchA->id]);

        $this->staffB = User::factory()->create(['is_active' => true]);
        $this->staffB->assignRole($role);
        $this->staffB->branches()->attach([$this->branchB->id]);

        $this->unit = Unit::create(['name' => 'Unit', 'code' => 'UNIT', 'is_active' => true]);

        $productA = Product::create([
            'name' => 'Gitar Yamaha F310',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $this->variantA = ProductVariant::create([
            'product_id' => $productA->id,
            'sku' => 'YMH-F310',
            'name' => 'Natural',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $this->variantA->id,
            'stock' => 20,
            'hpp' => 1000000,
        ]);

        $productB = Product::create([
            'name' => 'Ampli Roland Cube',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $this->variantB = ProductVariant::create([
            'product_id' => $productB->id,
            'sku' => 'RLD-CB',
            'name' => 'Black',
            'price' => 3000000,
            'cost_price' => 2000000,
            'hpp' => 2000000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchB->id,
            'product_variant_id' => $this->variantB->id,
            'stock' => 10,
            'hpp' => 2000000,
        ]);

        $this->customerA = Customer::create([
            'name' => 'Sanggar Musik Alpha',
            'phone' => '081111222333',
        ]);
        $this->customerB = Customer::create([
            'name' => 'Studio Beta',
            'phone' => '089999888777',
        ]);
    }

    public function test_pdf_penawaran_uses_branch_receipt_setting_and_prevents_cross_branch_access(): void
    {
        ReceiptSetting::updateOrCreate(
            ['branch_id' => $this->branchA->id],
            [
                'category_settings' => [
                    'penawaran' => [
                        'store_display_name' => 'DIEGO MUSIC ALPHA QUOTES',
                        'header_text' => 'Penawaran Harga Khusus Pendidikan',
                        'footer_text' => 'Terima kasih atas kepercayaannya',
                        'invoice_footer_notes' => 'Berlaku 14 hari & DP minimal 30%',
                        'paper_width' => 'A4',
                        'show_logo' => false,
                        'show_customer' => true,
                        'show_cashier' => true,
                        'show_tax_details' => true,
                    ],
                ],
            ]
        );

        ReceiptSetting::updateOrCreate(
            ['branch_id' => $this->branchB->id],
            [
                'category_settings' => [
                    'penawaran' => [
                        'store_display_name' => 'DIEGO MUSIC BETA QUOTES',
                        'header_text' => 'Penawaran Cabang Beta',
                        'paper_width' => '58mm',
                        'show_cashier' => false,
                    ],
                ],
            ]
        );

        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $sqA = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'quotation_date' => '2026-12-06',
            'valid_until' => '2026-12-20',
            'status' => 'approved',
            'items' => [
                [
                    'product_variant_id' => $this->variantA->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 2,
                    'price' => 1350000,
                ],
            ],
        ]);

        $generated = app(GenerateSalesQuotationPdf::class)->execute($sqA);
        $this->assertSame('DIEGO MUSIC ALPHA QUOTES', $generated['data']['storeDisplayName']);
        $this->assertSame('Penawaran Harga Khusus Pendidikan', $generated['data']['headerNote']);
        $this->assertSame('Berlaku 14 hari & DP minimal 30%', $generated['data']['invoiceFooterNotes']);
        $this->assertSame('Terima kasih atas kepercayaannya', $generated['data']['footerNote']);
        $this->assertSame('A4', $generated['data']['paperWidth']);

        $html = view('pos.sales-quotation-pdf', $generated['data'])->render();
        $this->assertStringContainsString('DIEGO MUSIC ALPHA QUOTES', $html);
        $this->assertStringContainsString('Sanggar Musik Alpha', $html);
        $this->assertStringContainsString('Berlaku 14 hari &amp; DP minimal 30%', $html);
        $this->assertStringNotContainsString('DIEGO MUSIC BETA QUOTES', $html);

        $response = $this->get(route('pos.sales-quotations.pdf', $sqA));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        // Staff from Branch B must NOT access Branch A's SQ PDF
        $this->actingAs($this->staffB);
        session(['pos_active_branch_id' => $this->branchB->id]);
        $this->get(route('pos.sales-quotations.pdf', $sqA))->assertForbidden();
    }

    public function test_penawaran_button_is_removed_from_pos_sidebar_and_draft_blocks_penawaran(): void
    {
        $sidebarContent = file_get_contents(resource_path('views/filament/pages/pos/components/cart-sidebar.blade.php'));
        $this->assertStringNotContainsString("printDraft('penawaran')", $sidebarContent);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(POS::class)
            ->call('addToCart', $this->variantA->id)
            ->call('printDraft', 'penawaran')
            ->assertNotDispatched('open-draft-print');
    }

    public function test_fo_sales_quotations_crud_with_free_text_customer_creates_no_customer_record(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $initialCustomerCount = Customer::count();

        Livewire::test(PosSalesQuotations::class)
            ->call('openCreateModal')
            ->set('customer_search', 'Band Sekolah SMAN 1')
            ->call('useCustomCustomerName')
            ->call('selectVariant', $this->variantA->id)
            ->set('items.0.quantity', 3)
            ->set('items.0.price', 1400000)
            ->set('status', 'approved')
            ->set('notes', 'Diskon paket ekstrakurikuler')
            ->call('saveQuotation')
            ->assertHasNoErrors();

        $this->assertSame($initialCustomerCount, Customer::count());
        $this->assertDatabaseMissing('customers', ['name' => 'Band Sekolah SMAN 1']);

        $sq = SalesQuotation::where('customer_name', 'Band Sekolah SMAN 1')->first();
        $this->assertNotNull($sq);
        $this->assertNull($sq->customer_id);
        $this->assertSame($this->branchA->id, $sq->branch_id);
        $this->assertSame('approved', $sq->status);
        $this->assertSame(4200000.0, (float) $sq->grand_total);
        $this->assertSame('Band Sekolah SMAN 1', $sq->display_customer_name);
    }

    public function test_issue_invoice_requires_open_cash_session_and_redirects_to_pos_when_open(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $sq = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => null,
            'customer_name' => 'Gereja Bethel',
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'items' => [
                [
                    'product_variant_id' => $this->variantA->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 1,
                    'price' => 1450000,
                ],
            ],
        ]);

        // No open session -> redirects to /pos/session
        Livewire::test(PosSalesQuotations::class)
            ->call('issueInvoice', $sq->id)
            ->assertRedirect('/pos/session');

        // With open session -> redirects to /pos?from_sq={id}
        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 500000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        Livewire::test(PosSalesQuotations::class)
            ->call('issueInvoice', $sq->id)
            ->assertRedirect('/pos?from_sq=' . $sq->id);
    }

    public function test_pos_prefills_from_approved_sq_closes_sq_on_checkout_and_shows_badge_in_transactions(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 500000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $sq = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => null,
            'customer_name' => 'Prospek Komunitas Gitar',
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'discount_type' => 'fixed',
            'discount_value' => 100000,
            'tax_rate' => 0,
            'notes' => 'Bonus senar 1 set',
            'items' => [
                [
                    'product_variant_id' => $this->variantA->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 2,
                    'price' => 1300000, // negotiated price < catalog 1.500.000
                ],
            ],
        ]);

        $pos = Livewire::withQueryParams(['from_sq' => $sq->id])
            ->test(POS::class)
            ->assertSet('sourceSalesQuotationId', $sq->id)
            ->assertSet('sourceSalesQuotationNumber', $sq->quotation_number)
            ->assertSet('sourceProspectName', 'Prospek Komunitas Gitar')
            ->assertSet('selectedCustomerId', null)
            ->assertSet('selectedCustomerName', 'Prospek Komunitas Gitar')
            ->assertSee('Ref: ' . $sq->quotation_number);

        $cart = $pos->get('cart');
        $this->assertArrayHasKey($this->variantA->id, $cart);
        $this->assertSame(1300000, (int) $cart[$this->variantA->id]['price']);
        $this->assertSame(2, (int) $cart[$this->variantA->id]['qty']);

        // Grand total = (2 * 1.300.000) - 100.000 = 2.500.000
        $this->assertSame(2500000, (int) $pos->get('grandTotal'));

        // Checkout via executeCheckout event handler
        $pos->call('executeCheckout', [
            'selectedPaymentMethods' => ['cash'],
            'paymentAmounts' => ['cash' => 2500000],
            'notes' => $pos->get('notes'),
            'customerPhone' => '',
        ]);

        $sq->refresh();
        $this->assertSame('closed', $sq->status);

        $sale = Sale::where('sales_quotation_id', $sq->id)->first();
        $this->assertNotNull($sale);
        $this->assertSame(2500000, (int) $sale->grand_total);
        $this->assertSame($this->branchA->id, $sale->branch_id);

        // No customer row created for free-text prospect
        $this->assertDatabaseMissing('customers', ['name' => 'Prospek Komunitas Gitar']);

        // Detail modal in POSTransactions shows Ref SQ badge
        Livewire::test(POSTransactions::class)
            ->call('showDetails', $sale->id)
            ->assertSee('Ref SQ: ' . $sq->quotation_number);

        // Double conversion is blocked because SQ is now closed
        $this->expectException(\Exception::class);
        app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'sales_quotation_id' => $sq->id,
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 1300000],
            ],
        ]);
    }

    public function test_sales_quotations_are_strictly_isolated_between_branch_a_and_branch_b(): void
    {
        $sqA = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'items' => [
                ['product_variant_id' => $this->variantA->id, 'unit_id' => $this->unit->id, 'quantity' => 1, 'price' => 1500000],
            ],
        ]);

        $sqB = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchB->id,
            'customer_id' => $this->customerB->id,
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'items' => [
                ['product_variant_id' => $this->variantB->id, 'unit_id' => $this->unit->id, 'quantity' => 1, 'price' => 3000000],
            ],
        ]);

        // Both branches generate distinct branch-scoped SQ numbers
        $this->assertSame('SQ-' . date('Ymd') . '-0001', $sqA->quotation_number);
        $this->assertSame('SQ-B' . $this->branchB->id . '-' . date('Ymd') . '-0001', $sqB->quotation_number);

        $sqAOnly = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => null,
            'customer_name' => 'Prospek Khusus Alpha',
            'quotation_number' => 'SQ-ONLY-ALPHA-999',
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'items' => [
                ['product_variant_id' => $this->variantA->id, 'unit_id' => $this->unit->id, 'quantity' => 1, 'price' => 1500000],
            ],
        ]);

        // Branch B staff sees ONLY sqB and NOT Branch A's quotations
        $this->actingAs($this->staffB);
        session(['pos_active_branch_id' => $this->branchB->id]);

        Livewire::test(PosSalesQuotations::class)
            ->assertViewHas('quotations', fn ($quotations) => $quotations->pluck('id')->all() === [$sqB->id])
            ->assertSee('Studio Beta')
            ->assertDontSee('Prospek Khusus Alpha')
            ->assertDontSee('SQ-ONLY-ALPHA-999');

        // Cross-branch conversion blocked by CreatePOSSale
        $this->expectException(\Exception::class);
        app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'sales_quotation_id' => $sqA->id,
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $this->variantB->id, 'qty' => 1, 'price' => 3000000],
            ],
        ]);
    }

    public function test_pos_sales_quotation_auto_applies_default_branch_discount_and_pdf_always_shows_discount_column(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        \App\Models\ProductBranchPrice::updateOrCreate(
            [
                'product_variant_id' => $this->variantA->id,
                'branch_id' => $this->branchA->id,
            ],
            [
                'price' => 1500000,
                'cost_price' => 1000000,
                'hpp' => 1000000,
                'discount_type' => 'percent',
                'discount_value' => 10,
            ]
        );

        $component = Livewire::test(PosSalesQuotations::class)
            ->call('openCreateModal')
            ->set('customer_search', 'Sekolah Musik Jaya')
            ->call('useCustomCustomerName')
            ->call('selectVariant', $this->variantA->id);

        $items = $component->get('items');
        $this->assertCount(1, $items);
        $this->assertSame('percent', $items[0]['discount_type']);
        $this->assertSame(10, (int) $items[0]['discount_value']);
        $this->assertSame(1500000, (int) $items[0]['price']);

        $preview = $component->get('previewTotals');
        $this->assertSame(1350000, (int) $preview['subtotal']);
        $this->assertSame(1350000, (int) $preview['grand_total']);

        $component->call('saveQuotation')->assertHasNoErrors();

        $sqWithDiscount = SalesQuotation::with(['branch', 'customer', 'createdBy', 'items.productVariant.product.unit', 'items.unit'])
            ->where('customer_name', 'Sekolah Musik Jaya')
            ->firstOrFail();

        $this->assertSame(1350000, (int) $sqWithDiscount->subtotal);
        $this->assertSame(1350000, (int) $sqWithDiscount->grand_total);
        $savedItem = $sqWithDiscount->items->first();
        $this->assertSame('percent', $savedItem->discount_type);
        $this->assertSame(10, (int) $savedItem->discount_value);
        $this->assertSame(150000, (int) $savedItem->discount_amount);
        $this->assertSame(1350000, (int) $savedItem->subtotal);

        // PDF with item discount shows Diskon column, -Rp 150.000, and (10%)
        $pdfDataWithDiscount = app(\App\Actions\Sales\GenerateSalesQuotationPdf::class)->execute($sqWithDiscount)['data'];
        $htmlWithDiscount = view('pos.sales-quotation-pdf', $pdfDataWithDiscount)->render();
        $this->assertStringContainsString('>Diskon</th>', $htmlWithDiscount);
        $this->assertStringContainsString('-Rp 150.000', $htmlWithDiscount);
        $this->assertStringContainsString('(10%)', $htmlWithDiscount);
        $this->assertStringContainsString('Rp 1.350.000', $htmlWithDiscount);

        // PDF without item discount still always shows Diskon column with '-'
        $sqNoDiscount = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'draft',
            'items' => [
                [
                    'product_variant_id' => $this->variantA->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 1,
                    'price' => 1500000,
                    'discount_type' => 'fixed',
                    'discount_value' => 0,
                ],
            ],
        ]);
        $pdfDataNoDiscount = app(\App\Actions\Sales\GenerateSalesQuotationPdf::class)->execute($sqNoDiscount)['data'];
        $htmlNoDiscount = view('pos.sales-quotation-pdf', $pdfDataNoDiscount)->render();
        $this->assertStringContainsString('>Diskon</th>', $htmlNoDiscount);
    }
}
