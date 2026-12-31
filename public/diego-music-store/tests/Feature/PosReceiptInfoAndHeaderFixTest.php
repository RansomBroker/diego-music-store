<?php

namespace Tests\Feature;

use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\CreateSalesQuotation;
use App\Actions\Sales\GenerateSalesQuotationPdf;
use App\Actions\Setting\UpdateReceiptSettings;
use App\Helpers\ReceiptFormatterHelper;
use App\Livewire\PosReceiptSettings;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosReceiptInfoAndHeaderFixTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $staffA;
    private User $staffB;
    private ProductVariant $variantA;
    private Unit $unit;
    private Account $coaCashAccount;
    private Account $coaBankAccount;
    private PaymentMethod $pmCash;
    private PaymentMethod $pmQris;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->coaCashAccount = Account::firstOrCreate(
            ['code' => '1-1000'],
            ['name' => 'Akun Kas COA Laci Pusat', 'classification' => 'Asset', 'is_active' => true]
        );
        Account::firstOrCreate(['code' => '1-1200'], ['name' => 'Piutang Dagang COA', 'classification' => 'Asset', 'is_active' => true]);
        $this->coaBankAccount = Account::firstOrCreate(
            ['code' => '1-1110'],
            ['name' => 'Akun Bank BCA COA 8899', 'classification' => 'Asset', 'is_active' => true]
        );
        Account::firstOrCreate(['code' => '1-1300'], ['name' => 'Persediaan Barang', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4-1000'], ['name' => 'Pendapatan Penjualan', 'classification' => 'Revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5-1000'], ['name' => 'Harga Pokok Penjualan', 'classification' => 'Expense', 'is_active' => true]);

        $this->pmCash = PaymentMethod::firstOrCreate(
            ['code' => 'cash'],
            ['name' => 'Cash', 'account_id' => $this->coaCashAccount->id, 'is_active' => true]
        );
        $this->pmCash->update(['name' => 'Cash', 'account_id' => $this->coaCashAccount->id]);

        $this->pmQris = PaymentMethod::firstOrCreate(
            ['code' => 'qris'],
            ['name' => 'QRIS', 'account_id' => $this->coaBankAccount->id, 'is_active' => true]
        );

        $this->branchA = Branch::create([
            'name' => 'Cabang Pontianak',
            'store_name' => 'Diego Music Pontianak',
            'receipt_header' => 'Pusat Penjualan Alat Musik Terlengkap Di Pontianak',
            'receipt_footer' => 'Footer Default Cabang A',
            'address' => 'Jl. Ahmad Yani No. 10',
            'phone' => '0811111111',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Sintang',
            'store_name' => 'Diego Music Sintang',
            'receipt_header' => 'Pusat Alat Musik Cabang Sintang',
            'receipt_footer' => 'Footer Default Cabang B',
            'address' => 'Jl. Lintas Melawi No. 5',
            'phone' => '0822222222',
            'is_active' => true,
        ]);

        $perms = [
            'fo.access',
            'fo.pos.view',
            'fo.pos.print',
            'fo.pos.checkout',
            'fo.transactions.view',
            'fo.receipt_settings.view',
            'fo.receipt_settings.edit',
        ];
        foreach ($perms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'receipt_info_tester', 'guard_name' => 'web']);
        $role->syncPermissions($perms);

        $this->staffA = User::factory()->create(['is_active' => true]);
        $this->staffA->assignRole($role);
        $this->staffA->branches()->attach([$this->branchA->id]);

        $this->staffB = User::factory()->create(['is_active' => true]);
        $this->staffB->assignRole($role);
        $this->staffB->branches()->attach([$this->branchB->id]);

        $this->unit = Unit::create(['name' => 'Unit', 'code' => 'UNIT', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Keyboard Yamaha PSR',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $this->variantA = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-9981',
            'name' => 'SX700',
            'price' => 250000,
            'cost_price' => 150000,
            'hpp' => 150000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $this->variantA->id,
            'stock' => 10,
            'hpp' => 150000,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchB->id,
            'product_variant_id' => $this->variantA->id,
            'stock' => 10,
            'hpp' => 150000,
        ]);
    }

    public function test_receipt_displays_tanggal_label_omits_sku_and_uses_payment_methods_instead_of_coa(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'payment_method' => 'Cash & QRIS',
            'paid_amount' => 300000,
            'change_amount' => 50000,
            'payments' => [
                ['method' => 'cash', 'payment_method_id' => $this->pmCash->id, 'amount' => 150000],
                ['method' => 'qris', 'payment_method_id' => $this->pmQris->id, 'amount' => 100000],
            ],
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
            ],
        ]);

        // Ensure relational SalePayment links explicitly to PaymentMethod rows
        $sale->payments()->delete();
        SalePayment::create(['sale_id' => $sale->id, 'payment_method_id' => $this->pmCash->id, 'amount' => 150000]);
        SalePayment::create(['sale_id' => $sale->id, 'payment_method_id' => $this->pmQris->id, 'amount' => 100000]);

        // Ensure JournalEntry exists with explicit COA names that must NOT leak onto receipt
        $je = JournalEntry::create([
            'branch_id' => $this->branchA->id,
            'entry_no' => 'JE-TEST-001',
            'date' => now()->toDateString(),
            'description' => 'Test Split Payment Journal',
            'reference_type' => 'Sales',
            'reference_id' => $sale->id,
        ]);
        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $this->coaCashAccount->id, 'debit' => 150000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $this->coaBankAccount->id, 'debit' => 100000, 'credit' => 0]);

        // 1. Thermal/Browser receipt
        $receiptHtml = $this->get(route('pos.receipt', $sale))->assertOk()->getContent();
        $this->assertStringContainsString('Tanggal:', $receiptHtml);
        $this->assertStringNotContainsString('Tgl:', $receiptHtml);
        $this->assertStringNotContainsString('DMS-P-9981', $receiptHtml);
        $this->assertStringContainsString('Keyboard Yamaha PSR (SX700)', $receiptHtml);
        $this->assertStringContainsString('Pembayaran:', $receiptHtml);
        $this->assertStringContainsString('Cash, QRIS', $receiptHtml);
        $this->assertStringNotContainsString('Cash:', $receiptHtml);
        $this->assertStringNotContainsString('QRIS:', $receiptHtml);
        $this->assertStringContainsString('Dibayar:', $receiptHtml);
        $this->assertStringNotContainsString('Akun Kas COA Laci Pusat', $receiptHtml);
        $this->assertStringNotContainsString('Akun Bank BCA COA 8899', $receiptHtml);

        // 2. PDF receipt view
        $setting = ReceiptSetting::where('branch_id', $this->branchA->id)->first();
        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);
        $pdfHtml = view('pos.receipt-pdf', ['sale' => $sale, 'setting' => $setting])->render();
        $this->assertStringContainsString('Tanggal', $pdfHtml);
        $this->assertStringNotContainsString('Tgl:', $pdfHtml);
        $this->assertStringNotContainsString('DMS-P-9981', $pdfHtml);
        $this->assertStringContainsString('Cash', $pdfHtml);
        $this->assertStringContainsString('QRIS', $pdfHtml);
        $this->assertStringNotContainsString('Akun Kas COA Laci Pusat', $pdfHtml);
        $this->assertStringNotContainsString('Akun Bank BCA COA 8899', $pdfHtml);

        // 3. Raw thermal ESC/POS formatter
        $rawText = ReceiptFormatterHelper::formatThermalText($sale, $setting);
        $this->assertStringContainsString('Tanggal', $rawText);
        $this->assertStringNotContainsString('Tgl:', $rawText);
        $this->assertStringNotContainsString('DMS-P-9981', $rawText);
        $this->assertStringContainsString('Cash', $rawText);
        $this->assertStringContainsString('QRIS', $rawText);
        $this->assertStringNotContainsString('Akun Kas COA Laci Pusat', $rawText);

        // 4. Draft bill & invoice formats
        $payload = base64_encode(json_encode([
            'invoice_number' => 'DRAFT-INFO-001',
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Budi',
            'cart' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000, 'discount_amount' => 0],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 250000,
        ]));

        foreach (['bill', 'large', 'invoice'] as $fmt) {
            $draftHtml = $this->get('/pos/receipt-draft?format=' . $fmt . '&data=' . urlencode($payload))
                ->assertOk()
                ->getContent();
            $this->assertStringContainsString('Tanggal:', $draftHtml);
            $this->assertStringNotContainsString('Tgl:', $draftHtml);
            $this->assertStringNotContainsString('DMS-P-9981', $draftHtml);
        }

        // 5. Setting previews
        $previewHtml = view('livewire.pos-receipt-settings.components.receipt-preview', [
            'paper_width' => '80mm',
            'show_logo' => false,
            'selectedLogoUrl' => null,
            'store_display_name' => 'Diego',
            'header_text' => '',
            'branch' => $this->branchA,
            'show_cashier' => true,
            'show_customer' => true,
            'show_tax_details' => true,
            'footer_text' => '',
        ])->render();
        $this->assertStringContainsString('Tanggal:', $previewHtml);
        $this->assertStringNotContainsString('Tgl:', $previewHtml);

        $livePreviewHtml = view('backoffice.receipt-settings.live-preview', [
            'branchId' => $this->branchA->id,
            'paper_width' => '80mm',
            'store_display_name' => 'Diego',
            'header_text' => '',
            'footer_text' => '',
        ])->render();
        $this->assertStringContainsString('Tanggal:', $livePreviewHtml);
        $this->assertStringNotContainsString('Tgl:', $livePreviewHtml);
        $this->assertStringNotContainsString('[DMS-P-0001]', $livePreviewHtml);
    }

    public function test_empty_header_text_in_receipt_setting_does_not_fallback_to_branch_receipt_header_and_is_branch_isolated(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $saleA = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'payment_method' => 'Cash',
            'paid_amount' => 250000,
            'change_amount' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
            ],
        ]);

        // Before ReceiptSetting exists, fallback to branch.receipt_header applies
        $beforeHtml = $this->get(route('pos.receipt', $saleA))->assertOk()->getContent();
        $this->assertStringContainsString('Pusat Penjualan Alat Musik Terlengkap Di Pontianak', $beforeHtml);

        // User saves ReceiptSetting with empty header_text across categories via FO PosReceiptSettings
        Livewire::test(PosReceiptSettings::class)
            ->set('category_settings.struk.header_text', '')
            ->set('category_settings.bill.header_text', '')
            ->set('category_settings.invoice.header_text', '')
            ->set('category_settings.penawaran.header_text', '')
            ->set('category_settings.struk.footer_text', '')
            ->call('save')
            ->assertHasNoErrors();

        $savedSettingA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail();
        $this->assertSame('', $savedSettingA->header_text);
        $this->assertSame('', $savedSettingA->category_settings['struk']['header_text']);
        $this->assertSame('', $savedSettingA->category_settings['bill']['header_text']);
        $this->assertSame('', $savedSettingA->category_settings['invoice']['header_text']);
        $this->assertSame('', $savedSettingA->category_settings['penawaran']['header_text']);

        // Thermal browser receipt must NOT fallback to branch->receipt_header or branch->receipt_footer
        $afterReceiptHtml = $this->get(route('pos.receipt', $saleA))->assertOk()->getContent();
        $this->assertStringNotContainsString('Pusat Penjualan Alat Musik Terlengkap Di Pontianak', $afterReceiptHtml);
        $this->assertStringNotContainsString('Footer Default Cabang A', $afterReceiptHtml);

        // PDF & raw ESC/POS must NOT fallback either
        $saleA->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);
        $afterPdfHtml = view('pos.receipt-pdf', ['sale' => $saleA, 'setting' => $savedSettingA])->render();
        $this->assertStringNotContainsString('Pusat Penjualan Alat Musik Terlengkap Di Pontianak', $afterPdfHtml);

        $afterRawText = ReceiptFormatterHelper::formatThermalText($saleA, $savedSettingA);
        $this->assertStringNotContainsString('Pusat Penjualan Alat Musik Terlengkap Di Pontianak', $afterRawText);

        // Draft receipt (bill & invoice) must NOT fallback either
        $payload = base64_encode(json_encode([
            'invoice_number' => 'DRAFT-NOHDR-001',
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Budi',
            'cart' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000, 'discount_amount' => 0],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 250000,
        ]));

        foreach (['bill', 'invoice'] as $fmt) {
            $afterDraftHtml = $this->get('/pos/receipt-draft?format=' . $fmt . '&data=' . urlencode($payload))
                ->assertOk()
                ->getContent();
            $this->assertStringNotContainsString('Pusat Penjualan Alat Musik Terlengkap Di Pontianak', $afterDraftHtml);
        }

        // Sales Quotation PDF with saved empty penawaran header_text must NOT fallback either
        $sqA = app(CreateSalesQuotation::class)->execute([
            'branch_id' => $this->branchA->id,
            'customer_id' => null,
            'customer_name' => 'Prospek Test',
            'quotation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'items' => [
                ['product_variant_id' => $this->variantA->id, 'unit_id' => $this->unit->id, 'quantity' => 1, 'price' => 250000],
            ],
        ]);
        $sqPdf = app(GenerateSalesQuotationPdf::class)->execute($sqA);
        $this->assertNull($sqPdf['data']['headerNote']);

        // Branch B isolation: Branch B retains its own header independently
        $this->actingAs($this->staffB);
        session(['pos_active_branch_id' => $this->branchB->id]);
        $sessionB = CashSession::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->staffB->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);
        $saleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'cash_session_id' => $sessionB->id,
            'payment_method' => 'Cash',
            'paid_amount' => 250000,
            'change_amount' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
            ],
        ]);
        $branchBHtml = $this->get(route('pos.receipt', $saleB))->assertOk()->getContent();
        $this->assertStringContainsString('Pusat Alat Musik Cabang Sintang', $branchBHtml);
    }

    public function test_receipt_uses_single_store_name_omits_walkin_shows_subtotal_and_non_bold_savings(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        // Set explicit store_display_name distinct from branch->name
        ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'DIEGO MUSIC STORE',
            'paper_width' => '80mm',
            'category_settings' => ReceiptSetting::defaultCategorySettings('80mm', [
                'store_display_name' => 'DIEGO MUSIC STORE',
            ]),
        ]);

        $this->branchA->update(['name' => 'DIEGO MUSIC STORE PONTIANAK']);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        // 1. Walk-in sale, item discount only (no global discount, no tax) -> omit Pelanggan:, always show Subtotal: & non-bold Anda Hemat:
        $walkInSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'payment_method' => 'Cash',
            'paid_amount' => 240000,
            'change_amount' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000, 'discount_amount' => 10000],
            ],
        ]);

        $html = $this->get(route('pos.receipt', $walkInSale))->assertOk()->getContent();
        $this->assertStringContainsString('DIEGO MUSIC STORE', $html);
        $this->assertStringNotContainsString('DIEGO MUSIC STORE PONTIANAK', $html);
        $this->assertStringNotContainsString('Pelanggan:', $html);
        $this->assertStringNotContainsString('Umum / Walk-in', $html);
        $this->assertStringContainsString('Subtotal:', $html);
        $this->assertStringContainsString('Anda Hemat:', $html);
        $this->assertMatchesRegularExpression('/<div class="row">\s*<span>Anda Hemat:<\/span>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div class="row bold">\s*<span>Anda Hemat:<\/span>/', $html);
        $this->assertStringContainsString('Rp 10.000', $html);

        $settingA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail();
        $walkInSale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);
        $pdfHtml = view('pos.receipt-pdf', ['sale' => $walkInSale, 'setting' => $settingA])->render();
        $this->assertStringNotContainsString('DIEGO MUSIC STORE PONTIANAK', $pdfHtml);
        $this->assertStringNotContainsString('Umum / Walk-in', $pdfHtml);
        $this->assertStringContainsString('Subtotal', $pdfHtml);
        $this->assertStringContainsString('Anda Hemat', $pdfHtml);
        $this->assertMatchesRegularExpression('/<td class="text-left" style="color: #64748b;">Anda Hemat<\/td>/', $pdfHtml);
        $this->assertStringNotContainsString('Dicetak secara digital', $pdfHtml);

        $rawText = ReceiptFormatterHelper::formatThermalText($walkInSale, $settingA);
        $this->assertStringNotContainsString('DIEGO MUSIC STORE PONTIANAK', $rawText);
        $this->assertStringNotContainsString('Pelanggan', $rawText);
        $this->assertStringContainsString('Subtotal', $rawText);
        $this->assertStringContainsString('Anda Hemat', $rawText);

        // 1b. Paid sale requesting format=bill returns official Struk (never draft bill)
        $paidBillHtml = $this->get(route('pos.receipt', ['sale' => $walkInSale->id, 'format' => 'bill']))->assertOk()->getContent();
        $this->assertStringContainsString('Struk Pembayaran', $paidBillHtml);
        $this->assertStringNotContainsString('DRAFT TAGIHAN', $paidBillHtml);
        $this->assertStringNotContainsString('BUKAN BUKTI PEMBAYARAN RESMI', $paidBillHtml);

        // 1c. Pre-checkout draft Bill thermal HTML & PDF match Struk font, always show Subtotal:, and render non-bold Anda Hemat:
        $draftBillPayload = base64_encode(json_encode([
            'invoice_number' => 'DRAFT-BILL-001',
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Umum / Walk-in',
            'cart' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000, 'discount_amount' => 10000],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 240000,
        ]));
        $billHtml = $this->get('/pos/receipt-draft?format=bill&data=' . urlencode($draftBillPayload))->assertOk()->getContent();
        $this->assertStringContainsString('DRAFT TAGIHAN', $billHtml);
        $this->assertStringContainsString('BUKAN BUKTI PEMBAYARAN RESMI', $billHtml);
        $this->assertStringContainsString('ui-sans-serif', $billHtml);
        $this->assertStringNotContainsString('Courier New', $billHtml);
        $this->assertStringContainsString('Subtotal:', $billHtml);
        $this->assertStringContainsString('Anda Hemat:', $billHtml);
        $this->assertMatchesRegularExpression('/<div class="grid" style="font-size: 9\.5px;">\s*<span>Anda Hemat:<\/span>/', $billHtml);
        $this->assertDoesNotMatchRegularExpression('/<div class="grid bold" style="font-size: 9\.5px;">\s*<span>Anda Hemat:<\/span>/', $billHtml);

        $billDraft = new \stdClass();
        $billDraft->branch = $this->branchA;
        $billDraft->invoice_number = $walkInSale->invoice_number;
        $billDraft->created_at = $walkInSale->created_at;
        $billDraft->cashier_name = $walkInSale->receipt_cashier_name;
        $billDraft->salesRep = $walkInSale->salesRep;
        $billDraft->customer_name = '';
        $billDraft->items = $walkInSale->items;
        $billDraft->subtotal = $walkInSale->subtotal;
        $billDraft->discount_amount = $walkInSale->discount_amount;
        $billDraft->tax_amount = $walkInSale->tax_amount;
        $billDraft->grand_total = $walkInSale->grand_total;
        $billPdfHtml = view('pos.receipt-draft-pdf', [
            'draft' => $billDraft,
            'setting' => $settingA,
            'format' => 'bill',
            'isDraft' => true,
            'saleStatus' => $walkInSale->status,
        ])->render();
        $this->assertStringContainsString('Subtotal', $billPdfHtml);
        $this->assertMatchesRegularExpression('/<td class="text-left" style="padding: 1px 0; font-size: 8px;">Anda Hemat<\/td>/', $billPdfHtml);

        // 2. Named customer + global discount -> shows both Pelanggan: and Subtotal:
        $cust = Customer::create(['branch_id' => $this->branchA->id, 'name' => 'Rizky Gitaris', 'phone' => '08123']);
        $custSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'customer_id' => $cust->id,
            'payment_method' => 'Cash',
            'discount_amount' => 25000,
            'paid_amount' => 225000,
            'change_amount' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
            ],
        ]);
        $custHtml = $this->get(route('pos.receipt', $custSale))->assertOk()->getContent();
        $this->assertStringContainsString('Pelanggan:', $custHtml);
        $this->assertStringContainsString('Rizky Gitaris', $custHtml);
        $this->assertStringContainsString('Subtotal:', $custHtml);
        $this->assertStringContainsString('Anda Hemat:', $custHtml);

        // 3. Logo visible + blank store_display_name in ReceiptSetting -> omits text store-name div completely
        $tmpLogoPath = 'logos/test-receipt-logo.png';
        \Illuminate\Support\Facades\Storage::disk('public')->put($tmpLogoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
        $this->branchA->update(['logo_path' => $tmpLogoPath]);
        $cats = $settingA->category_settings;
        $cats['struk']['store_display_name'] = '';
        $cats['struk']['show_logo'] = true;
        $settingA->update(['store_display_name' => '', 'category_settings' => $cats]);

        $logoOnlyHtml = $this->get(route('pos.receipt', $walkInSale))->assertOk()->getContent();
        $this->assertStringNotContainsString('class="store-name"', $logoOnlyHtml);
        $this->assertStringNotContainsString('DIEGO MUSIC STORE PONTIANAK', $logoOnlyHtml);
        $this->assertStringContainsString('alt="Logo"', $logoOnlyHtml);
        \Illuminate\Support\Facades\Storage::disk('public')->delete($tmpLogoPath);
    }

    public function test_raw_text_json_endpoint_returns_branch_logo_metadata_and_respects_show_logo_toggle(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $logoPath = 'branch-logos/test-raw-json-logo.png';
        $trimmedPath = null;

        try {
            $disk->put($logoPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
            $this->branchA->update(['logo_path' => $logoPath]);

            $cats = ReceiptSetting::defaultCategorySettings('58mm');
            $cats['struk']['show_logo'] = true;
            $cats['struk']['logo_size'] = 48;
            $cats['struk']['paper_width'] = '58mm';
            $setting = ReceiptSetting::create([
                'branch_id' => $this->branchA->id,
                'paper_width' => '58mm',
                'show_logo' => true,
                'category_settings' => $cats,
            ]);

            $this->actingAs($this->staffA);
            session(['pos_active_branch_id' => $this->branchA->id]);
            $session = CashSession::create([
                'branch_id' => $this->branchA->id,
                'user_id' => $this->staffA->id,
                'opening_cash' => 100000,
                'opened_at' => now(),
                'status' => 'open',
            ]);
            $sale = app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $session->id,
                'payment_method' => 'Cash',
                'paid_amount' => 250000,
                'change_amount' => 0,
                'items' => [
                    ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
                ],
            ]);

            $res = $this->get(route('pos.receipt.raw-text', ['sale' => $sale->id, 'format' => 'json']))
                ->assertOk()
                ->assertJson([
                    'show_logo' => true,
                    'logo_size' => 48,
                    'paper_width' => '58mm',
                ]);

            $json = $res->json();
            $this->assertNotEmpty($json['logo_url']);
            $this->assertStringStartsWith('data:image/', (string) ($json['logo_data_uri'] ?? ''));
            $this->assertStringContainsString(';base64,', (string) ($json['logo_data_uri'] ?? ''));
            $this->assertNotEmpty($json['raw_text']);
            $trimmedPath = \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoPath($logoPath);

            // Disable show_logo -> logo_url & logo_data_uri must be null
            $cats['struk']['show_logo'] = false;
            $setting->update(['show_logo' => false, 'category_settings' => $cats]);
            $this->get(route('pos.receipt.raw-text', ['sale' => $sale->id, 'format' => 'json']))
                ->assertOk()
                ->assertJson([
                    'show_logo' => false,
                    'logo_url' => null,
                    'logo_data_uri' => null,
                ]);

            // Branch B isolation: cannot fetch Branch A raw-text JSON
            $this->actingAs($this->staffB);
            session(['pos_active_branch_id' => $this->branchB->id]);
            $this->get(route('pos.receipt.raw-text', ['sale' => $sale->id, 'format' => 'json']))
                ->assertStatus(403);
        } finally {
            $disk->delete($logoPath);
            if ($trimmedPath && str_contains($trimmedPath, 'branch-logos/trimmed/') && is_file($trimmedPath)) {
                @unlink($trimmedPath);
            }
        }
    }

    public function test_thermal_raw_text_respects_safe_line_width_and_print_css_avoids_clipping(): void
    {
        $this->actingAs($this->staffA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->staffA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'payment_method' => 'Cash',
            'paid_amount' => 250000,
            'change_amount' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000],
            ],
        ]);
        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);

        // 80mm safe line width <= 48 chars
        $setting80 = ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'paper_width' => '80mm',
            'category_settings' => ReceiptSetting::defaultCategorySettings('80mm'),
        ]);
        $raw80 = ReceiptFormatterHelper::formatThermalText($sale, $setting80);
        foreach (explode("\n", $raw80) as $line) {
            $this->assertLessThanOrEqual(48, mb_strlen($line), "Line exceeds 48 chars on 80mm: {$line}");
        }

        // 58mm safe line width <= 32 chars
        $cats58 = ReceiptSetting::defaultCategorySettings('58mm');
        $setting80->update(['paper_width' => '58mm', 'category_settings' => $cats58]);
        $raw58 = ReceiptFormatterHelper::formatThermalText($sale, $setting80->fresh());
        foreach (explode("\n", $raw58) as $line) {
            $this->assertLessThanOrEqual(32, mb_strlen($line), "Line exceeds 32 chars on 58mm: {$line}");
        }

        // Restore 80mm for print CSS checks
        $setting80->update(['paper_width' => '80mm', 'category_settings' => ReceiptSetting::defaultCategorySettings('80mm')]);

        $strukHtml = $this->get(route('pos.receipt', $sale))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/@media\s+print\s*\{.*max-width:\s*70mm;/s', $strukHtml);
        $this->assertDoesNotMatchRegularExpression('/@media\s+print\s*\{.*74mm/s', $strukHtml);
        $this->assertStringContainsString('margin: 0;', $strukHtml);

        $draftPayload = base64_encode(json_encode([
            'invoice_number' => 'DRAFT-CSS-001',
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Umum / Walk-in',
            'cart' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 250000, 'discount_amount' => 0],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 250000,
        ]));
        $billHtml = $this->get('/pos/receipt-draft?format=bill&data=' . urlencode($draftPayload))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/@media\s+print\s*\{.*max-width:\s*70mm;/s', $billHtml);
        $this->assertDoesNotMatchRegularExpression('/@media\s+print\s*\{.*74mm/s', $billHtml);
        $this->assertStringContainsString('margin: 0;', $billHtml);

        $invoiceHtml = $this->get(route('pos.receipt', ['sale' => $sale->id, 'format' => 'invoice']))->assertOk()->getContent();
        $this->assertStringContainsString('table-layout: fixed;', $invoiceHtml);
        $this->assertStringContainsString('width: 40%;', $invoiceHtml);
        $this->assertStringContainsString('width: 16%;', $invoiceHtml);
    }

    public function test_receipt_logo_helper_trims_whitespace_padding_and_isolates_per_branch(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $pathA = 'branch-logos/test-trim-branch-a.png';
        $pathB = 'branch-logos/test-trim-branch-b.png';
        $trimmedA = null;
        $trimmedB = null;

        try {
            $makePaddedPng = static function (int $boxW, int $boxH): string {
                $im = imagecreatetruecolor(100, 100);
                $white = imagecolorallocate($im, 255, 255, 255);
                $dark = imagecolorallocate($im, 20, 20, 20);
                imagefilledrectangle($im, 0, 0, 99, 99, $white);
                $x1 = (int) floor((100 - $boxW) / 2);
                $y1 = (int) floor((100 - $boxH) / 2);
                imagefilledrectangle($im, $x1, $y1, $x1 + $boxW - 1, $y1 + $boxH - 1, $dark);
                ob_start();
                imagepng($im);
                $bytes = (string) ob_get_clean();
                imagedestroy($im);

                return $bytes;
            };

            $disk->put($pathA, $makePaddedPng(20, 20));
            $disk->put($pathB, $makePaddedPng(30, 14));

            $trimmedA = ReceiptFormatterHelper::resolveTrimmedLogoPath($pathA);
            $trimmedB = ReceiptFormatterHelper::resolveTrimmedLogoPath($pathB);

            $this->assertNotNull($trimmedA);
            $this->assertNotNull($trimmedB);
            $this->assertNotSame($trimmedA, $trimmedB);
            $this->assertFileExists($trimmedA);
            $this->assertFileExists($trimmedB);

            [$wA, $hA] = getimagesize($trimmedA);
            [$wB, $hB] = getimagesize($trimmedB);
            $this->assertSame(24, $wA);
            $this->assertSame(24, $hA);
            $this->assertSame(34, $wB);
            $this->assertSame(18, $hB);

            $this->assertStringContainsString('branch-logos/trimmed/', (string) ReceiptFormatterHelper::resolveTrimmedLogoUrl($pathA));
            $this->assertStringContainsString('branch-logos/trimmed/', (string) ReceiptFormatterHelper::resolveTrimmedLogoUrl($pathB));
        } finally {
            $disk->delete([$pathA, $pathB]);
            if ($trimmedA && str_contains($trimmedA, 'branch-logos/trimmed/') && is_file($trimmedA)) {
                @unlink($trimmedA);
            }
            if ($trimmedB && str_contains($trimmedB, 'branch-logos/trimmed/') && is_file($trimmedB)) {
                @unlink($trimmedB);
            }
        }
    }
}

