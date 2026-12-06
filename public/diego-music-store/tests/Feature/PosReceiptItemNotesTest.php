<?php

namespace Tests\Feature;

use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\UpdatePOSSale;
use App\Helpers\PosOtpHelper;
use App\Helpers\ReceiptFormatterHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosReceiptItemNotesTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $cashierA;
    private User $cashierB;
    private ProductVariant $variantWithNote;
    private ProductVariant $variantWithoutNote;
    private Customer $customerA;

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

        PaymentMethod::firstOrCreate(['code' => 'cash'], ['name' => 'Tunai', 'is_active' => true]);

        $this->branchA = Branch::create(['name' => 'Cabang Alpha', 'store_name' => 'Diego Alpha', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang Beta', 'store_name' => 'Diego Beta', 'is_active' => true]);

        $perms = ['fo.access', 'fo.pos.view', 'fo.pos.print', 'fo.pos.checkout', 'fo.pos.edit_sale', 'fo.transactions.view'];
        foreach ($perms as $p) {
            Permission::findOrCreate($p, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'receipt_notes_tester', 'guard_name' => 'web']);
        $role->syncPermissions($perms);

        $this->cashierA = User::factory()->create(['is_active' => true]);
        $this->cashierA->assignRole($role);
        $this->cashierA->branches()->attach([$this->branchA->id]);

        $this->cashierB = User::factory()->create(['is_active' => true]);
        $this->cashierB->assignRole($role);
        $this->cashierB->branches()->attach([$this->branchB->id]);

        $unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'is_active' => true]);

        $prod1 = Product::create(['name' => 'Gitar Cort AD810', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $this->variantWithNote = ProductVariant::create([
            'product_id' => $prod1->id,
            'sku' => 'CRT-001',
            'name' => 'OP',
            'price' => 1500000,
            'cost_price' => 900000,
            'hpp' => 900000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $this->variantWithNote->id, 'stock' => 10, 'hpp' => 900000]);

        $prod2 = Product::create(['name' => 'Pick Gitar Fender', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $this->variantWithoutNote = ProductVariant::create([
            'product_id' => $prod2->id,
            'sku' => 'PCK-001',
            'name' => 'Medium',
            'price' => 15000,
            'cost_price' => 5000,
            'hpp' => 5000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $this->variantWithoutNote->id, 'stock' => 50, 'hpp' => 5000]);

        $this->customerA = Customer::create(['branch_id' => $this->branchA->id, 'name' => 'Andi Guitar', 'phone' => '08123456789']);
    }

    public function test_create_and_update_pos_sale_persist_item_notes_and_render_safely_across_all_receipt_templates(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $session = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->cashierA->id,
            'opening_cash' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $session->id,
            'customer_id' => $this->customerA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 1515000,
            'change_amount' => 0,
            'items' => [
                [
                    'variant_id' => $this->variantWithNote->id,
                    'qty' => 1,
                    'price' => 1500000,
                    'notes' => 'SN: 998877 - Setting rendah <script>alert(1)</script>',
                ],
                [
                    'variant_id' => $this->variantWithoutNote->id,
                    'qty' => 1,
                    'price' => 15000,
                    'notes' => '   ', // whitespace only -> must NOT print Catatan row
                ],
            ],
        ]);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_variant_id' => $this->variantWithNote->id,
            'notes' => 'SN: 998877 - Setting rendah <script>alert(1)</script>',
        ]);

        // Test UpdatePOSSale preserves updated notes (authorized via OTP edit session)
        PosOtpHelper::grantEditSaleSession($sale->id);
        $updatedSale = app(UpdatePOSSale::class)->execute($sale, [
            'customer_id' => $this->customerA->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 1515000,
            'change_amount' => 0,
            'items' => [
                [
                    'variant_id' => $this->variantWithNote->id,
                    'qty' => 1,
                    'price' => 1500000,
                    'notes' => 'SN: 998877 - Free setting senar <tag>',
                ],
                [
                    'variant_id' => $this->variantWithoutNote->id,
                    'qty' => 1,
                    'price' => 15000,
                    'notes' => null,
                ],
            ],
        ]);

        // 1. Thermal / Browser Receipt (receipt.blade.php)
        $thermalResp = $this->get(route('pos.receipt', $updatedSale));
        $thermalResp->assertOk();
        $thermalHtml = $thermalResp->getContent();
        $this->assertSame(1, substr_count($thermalHtml, 'Catatan:'));
        $this->assertStringContainsString('Catatan: SN: 998877 - Free setting senar &lt;tag&gt;', $thermalHtml);
        $this->assertStringNotContainsString('<tag>', $thermalHtml);

        // 2. Invoice format routed through POSReceiptController -> receipt-draft.blade.php (invoice layout)
        $invoiceResp = $this->get(route('pos.receipt', ['sale' => $updatedSale->id, 'format' => 'invoice']));
        $invoiceResp->assertOk();
        $invoiceHtml = $invoiceResp->getContent();
        $this->assertSame(1, substr_count($invoiceHtml, 'Catatan:'));
        $this->assertStringContainsString('Catatan: SN: 998877 - Free setting senar &lt;tag&gt;', $invoiceHtml);

        // 3. PDF Receipt view (receipt-pdf.blade.php) & Raw ESC/POS Thermal Text (ReceiptFormatterHelper)
        $setting = ReceiptSetting::create(['branch_id' => $this->branchA->id, 'paper_width' => '58mm']);
        $updatedSale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);
        $pdfHtml = view('pos.receipt-pdf', ['sale' => $updatedSale, 'setting' => $setting])->render();
        $this->assertSame(1, substr_count($pdfHtml, 'Catatan:'));
        $this->assertStringContainsString('Catatan: SN: 998877 - Free setting senar &lt;tag&gt;', $pdfHtml);

        $rawText = ReceiptFormatterHelper::formatThermalText($updatedSale, $setting);
        $this->assertSame(1, substr_count($rawText, 'Catatan:'));
        $this->assertStringContainsString('SN: 998877', $rawText);

        $rawResp = $this->get(route('pos.receipt.raw-text', $updatedSale));
        $rawResp->assertOk();
        $this->assertStringContainsString('Catatan:', $rawResp->getContent());

        // Cross-branch isolation check: Branch B cashier must receive 403
        $this->actingAs($this->cashierB);
        session(['pos_active_branch_id' => $this->branchB->id]);
        $this->get(route('pos.receipt', $updatedSale))->assertForbidden();
    }

    public function test_draft_receipt_formats_render_item_notes_only_when_non_empty(): void
    {
        $this->actingAs($this->cashierA);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $payload = base64_encode(json_encode([
            'invoice_number' => 'DRAFT-TEST-001',
            'branch_id' => $this->branchA->id,
            'customer_name' => 'Andi Guitar',
            'cart' => [
                [
                    'variant_id' => $this->variantWithNote->id,
                    'qty' => 1,
                    'price' => 1500000,
                    'discount_amount' => 0,
                    'notes' => 'Bungkus kado & kartu ucapan',
                ],
                [
                    'variant_id' => $this->variantWithoutNote->id,
                    'qty' => 2,
                    'price' => 15000,
                    'discount_amount' => 0,
                    'notes' => '',
                ],
            ],
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 1530000,
        ]));

        foreach (['bill', 'large', 'invoice'] as $format) {
            $resp = $this->get('/pos/receipt-draft?format=' . $format . '&data=' . urlencode($payload));
            $resp->assertOk();
            $html = $resp->getContent();
            $this->assertSame(1, substr_count($html, 'Catatan:'), "Format {$format} should render Catatan: exactly once");
            $this->assertStringContainsString('Catatan: Bungkus kado &amp; kartu ucapan', $html);
        }
    }
}
