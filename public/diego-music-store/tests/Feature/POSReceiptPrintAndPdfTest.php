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

    public function test_details_modal_renders_struk_bill_and_invoice_print_buttons(): void
    {
        Livewire::test(POSTransactions::class)
            ->call('showDetails', $this->saleA->id)
            ->assertSee('Cetak Struk')
            ->assertSee('Cetak Bill')
            ->assertSee('Cetak Invoice')
            ->assertSee(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'bill']), false)
            ->assertSee(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']), false);
    }

    public function test_preview_pages_render_save_as_pdf_button_for_struk_bill_and_invoice(): void
    {
        $strukRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id]));
        $strukRes->assertStatus(200);
        $strukRes->assertSee('SIMPAN PDF');
        $strukRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'struk']), false);

        $billRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'bill']));
        $billRes->assertStatus(200);
        $billRes->assertSee('SIMPAN PDF');
        $billRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'bill']), false);

        $invoiceRes = $this->get(route('pos.receipt', ['sale' => $this->saleA->id, 'format' => 'invoice']));
        $invoiceRes->assertStatus(200);
        $invoiceRes->assertSee('SIMPAN PDF');
        $invoiceRes->assertSee(route('pos.receipt.pdf', ['sale' => $this->saleA->id, 'format' => 'invoice']), false);
    }

    public function test_can_download_pdf_for_struk_bill_and_invoice(): void
    {
        foreach (['struk' => 'Struk-', 'bill' => 'Bill-', 'invoice' => 'Invoice-'] as $format => $expectedPrefix) {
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
}
