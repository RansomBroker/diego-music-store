<?php

namespace Tests\Feature;

use App\Livewire\POSTransactions;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class POSReceiptPrintAndPdfTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $user;
    private ProductVariant $variant;
    private Sale $saleA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'Cabang Alpha',
            'store_name' => 'Diego Alpha',
            'phone' => '081234567890',
            'address' => 'Jl. Alpha No. 1',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Beta',
            'store_name' => 'Diego Beta',
            'phone' => '089876543210',
            'address' => 'Jl. Beta No. 2',
            'is_active' => true,
        ]);

        foreach (['fo.access', 'fo.transactions.view', 'fo.pos.print'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $role->syncPermissions(['fo.access', 'fo.transactions.view', 'fo.pos.print']);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->user->assignRole($role);
        $this->user->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $product = Product::create([
            'name' => 'Gitar Akustik Yamaha',
            'type' => 'physical',
            'category' => 'Gitar',
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'F310',
            'sku' => 'DMS-P-0001',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);

        $this->saleA = Sale::create([
            'branch_id' => $this->branchA->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-A-0001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 1500000,
            'discount_amount' => 100000,
            'tax_amount' => 0,
            'grand_total' => 1400000,
            'paid_amount' => 1400000,
            'change_amount' => 0,
            'payment_method' => 'Cash',
            'status' => 'completed',
            'created_by' => $this->user->id,
        ]);

        SaleItem::create([
            'sale_id' => $this->saleA->id,
            'product_variant_id' => $this->variant->id,
            'quantity' => 1,
            'unit_price' => 1500000,
            'discount_amount' => 100000,
            'total_price' => 1400000,
            'unit_hpp' => 1000000,
            'cogs_total' => 1000000,
            'notes' => 'Bonus pick gitar',
        ]);

        ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'Diego Alpha Custom',
            'header_text' => 'Promo Akhir Tahun',
            'footer_text' => 'Terima kasih Cabang Alpha',
            'paper_width' => '80mm',
            'invoice_footer_notes' => 'Transfer BCA 1234567890',
        ]);

        session(['pos_active_branch_id' => $this->branchA->id]);
        $this->actingAs($this->user);
    }

    public function test_details_modal_renders_struk_preview_and_invoice_without_draft_bill(): void
    {
        Livewire::test(POSTransactions::class)
            ->call('showDetails', $this->saleA->id)
            ->assertSee('Cetak Struk')
            ->assertSee('Preview / PDF Struk')
            ->assertSee('Cetak Invoice')
            ->assertDontSee('Cetak Bill')
            ->assertDontSee('format=bill')
            ->assertSee(route('pos.receipt', ['sale' => $this->saleA->id]), false)
            ->assertSee(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']), false);
    }

    public function test_preview_pages_render_save_as_pdf_button_for_struk_bill_and_invoice(): void
    {
        $strukRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id]));
        $strukRes->assertStatus(200);
        $strukRes->assertSee('SIMPAN PDF');
        $strukRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'struk']), false);

        // Paid sale requesting format=bill must render official Struk, never DRAFT TAGIHAN
        $billRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'bill']));
        $billRes->assertStatus(200);
        $billRes->assertSee('Struk Pembayaran');
        $billRes->assertSee('SIMPAN PDF');
        $billRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'struk']), false);
        $billRes->assertDontSee('DRAFT TAGIHAN');
        $billRes->assertDontSee('BUKAN BUKTI PEMBAYARAN RESMI');

        $invoiceRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']));
        $invoiceRes->assertStatus(200);
        $invoiceRes->assertSee('SIMPAN PDF');
        $invoiceRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'invoice']), false);
    }

    public function test_can_download_pdf_for_struk_bill_and_invoice(): void
    {
        foreach (['struk' => 'Struk-', 'bill' => 'Struk-', 'invoice' => 'Invoice-'] as $format => $expectedPrefix) {
            $res = $this->get(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => $format]));

            $res->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
            $this->assertStringContainsString($expectedPrefix, (string) $res->headers->get('content-disposition'));
            $this->assertStringContainsString('.pdf', (string) $res->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF-', $res->streamedContent());
        }
    }

    public function test_can_download_draft_bill_pdf_from_encoded_data(): void
    {
        $payload = [
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Pelanggan Draft',
            'invoice_number' => 'DRAFT-TEST-01',
            'cart' => [
                [
                    'variant_id' => $this->variant->id,
                    'qty' => 2,
                    'price' => 1500000,
                    'discount_amount' => 50000,
                    'notes' => 'Cek kondisi',
                ],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 2950000,
        ];
        $encoded = base64_encode(json_encode($payload));

        $preview = $this->get(route('pos.receipt-draft', ['data' => $encoded, 'format' => 'bill']));
        $preview->assertStatus(200);
        $preview->assertSee('SIMPAN PDF');
        $preview->assertSee(route('pos.receipt-draft.pdf', ['data' => $encoded, 'format' => 'bill']));

        $pdf = $this->get(route('pos.receipt-draft.pdf', ['data' => $encoded, 'format' => 'bill']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdf->streamedContent());
    }

    public function test_branch_isolation_blocks_access_from_other_branch(): void
    {
        session(['pos_active_branch_id' => $this->branchB->id]);

        $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'bill']))->assertStatus(403);
        $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']))->assertStatus(403);
        $this->get(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'struk']))->assertStatus(403);
        $this->get(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'bill']))->assertStatus(403);
        $this->get(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'invoice']))->assertStatus(403);

        $payloadOtherBranch = base64_encode(json_encode([
            'branch_id' => $this->branchA->id,
            'cart' => [['variant_id' => $this->variant->id, 'qty' => 1, 'price' => 1500000]],
            'grand_total' => 1500000,
        ]));
        $this->get(route('pos.receipt-draft.pdf', ['data' => $payloadOtherBranch, 'format' => 'bill']))->assertStatus(403);
    }

    public function test_invoice_defaults_to_a5_portrait_and_renders_paginated_a5_pdf_and_html(): void
    {
        $this->assertSame('A5', ReceiptSetting::defaultCategorySettings()['invoice']['paper_width']);

        // Create a fresh setting without explicit invoice width -> defaults to A5
        $branchC = Branch::create(['name' => 'Cabang Gamma', 'store_name' => 'Diego Gamma', 'phone' => '08111', 'is_active' => true]);
        $this->user->branches()->attach([$branchC->id]);
        $saleC = Sale::create([
            'branch_id' => $branchC->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-C-0001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 500000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 500000,
            'paid_amount' => 500000,
            'change_amount' => 0,
            'payment_method' => 'Cash',
            'status' => 'completed',
            'created_by' => $this->user->id,
        ]);
        SaleItem::create([
            'sale_id' => $saleC->id,
            'product_variant_id' => $this->variant->id,
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_amount' => 0,
            'total_price' => 500000,
        ]);

        session(['pos_active_branch_id' => $branchC->id]);
        $invoiceHtml = $this->get(route('pos.receipt', ['sale' => $saleC->id, 'format' => 'invoice']))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('size: A5 portrait', $invoiceHtml);
        $this->assertStringNotContainsString('size: landscape', $invoiceHtml);
        $this->assertStringContainsString('display: table-header-group', $invoiceHtml);

        $pdfRes = $this->get(route('pos.receipt.pdf', ['sale' => $saleC->id, 'format' => 'invoice']))->assertOk();
        $this->assertSame('A5', $pdfRes->headers->get('X-Document-Paper-Size'));
        $pdfBytes = $pdfRes->streamedContent();
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        // DomPDF writes A5 portrait MediaBox ~ [0 0 419.53 595.28]
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(\.0+)?\s+0(\.0+)?\s+419\.\d+\s+595\.\d+\s*\]/', $pdfBytes);

        // Verify 2-branch isolation: changing Branch A invoice paper_width to A4 does not affect Branch C default A5
        $settingA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail();
        $catsA = ReceiptSetting::normalizeCategorySettings($settingA->category_settings, $settingA->paper_width, $settingA->legacyDefaultsArray());
        $catsA['invoice']['paper_width'] = 'A4';
        $settingA->update(['category_settings' => $catsA]);

        session(['pos_active_branch_id' => $this->branchA->id]);
        $htmlA = $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']))->assertOk()->getContent();
        $this->assertStringContainsString('size: A4 portrait', $htmlA);
    }

    public function test_can_download_sample_test_invoice_pdf_with_paper_size_header_and_branch_isolation(): void
    {
        // Branch A configured as A5
        $settingA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail();
        $catsA = ReceiptSetting::normalizeCategorySettings($settingA->category_settings, $settingA->paper_width, $settingA->legacyDefaultsArray());
        $catsA['invoice']['paper_width'] = 'A5';
        $settingA->update(['category_settings' => $catsA]);

        // Branch B configured as A4
        $catsB = ReceiptSetting::defaultCategorySettings('80mm');
        $catsB['invoice']['paper_width'] = 'A4';
        ReceiptSetting::create([
            'branch_id' => $this->branchB->id,
            'store_display_name' => 'Diego Beta Custom',
            'paper_width' => '80mm',
            'category_settings' => $catsB,
        ]);

        // Branch A -> A5 PDF
        session(['pos_active_branch_id' => $this->branchA->id]);
        $resA = $this->get(route('pos.receipt-settings.test-invoice-pdf'))->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resA->headers->get('content-type'));
        $this->assertSame('A5', $resA->headers->get('X-Document-Paper-Size'));
        $bytesA = $resA->streamedContent();
        $this->assertStringStartsWith('%PDF-', $bytesA);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(\.0+)?\s+0(\.0+)?\s+419\.\d+\s+595\.\d+\s*\]/', $bytesA);

        // Branch B -> A4 PDF (isolated from Branch A)
        session(['pos_active_branch_id' => $this->branchB->id]);
        $resB = $this->get(route('pos.receipt-settings.test-invoice-pdf'))->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resB->headers->get('content-type'));
        $this->assertSame('A4', $resB->headers->get('X-Document-Paper-Size'));
        $bytesB = $resB->streamedContent();
        $this->assertStringStartsWith('%PDF-', $bytesB);
        $this->assertMatchesRegularExpression('/\/MediaBox\s*\[\s*0(\.0+)?\s+0(\.0+)?\s+595\.\d+\s+841\.\d+\s*\]/', $bytesB);
    }
}
