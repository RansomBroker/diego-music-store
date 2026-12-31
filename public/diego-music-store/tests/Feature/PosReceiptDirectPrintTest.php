<?php

namespace Tests\Feature;

use App\Actions\Branch\ProvisionBranchCoaAccounts;
use App\Actions\Loyalty\ActivateCustomerLoyalty;
use App\Actions\Sales\CreatePOSSale;
use App\Helpers\PermissionHelper;
use App\Helpers\ReceiptFormatterHelper;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosReceiptDirectPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_raw_text_json_returns_structured_receipt_data_and_80mm_uses_48_columns(): void
    {
        PermissionHelper::ensureAllPermissionsExist();
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['name' => 'Naila Kasir', 'is_active' => true]);
        $owner->assignRole($ownerRole);

        $branch = Branch::create([
            'name' => 'Pontianak',
            'store_name' => 'DIEGO MUSIC STORE',
            'address' => 'Jl S Parman No 08, Pontianak Selatan',
            'phone' => '085157488211',
            'is_active' => true,
        ]);
        app(ProvisionBranchCoaAccounts::class)->execute($branch);
        $owner->branches()->attach($branch->id);

        $setting = ReceiptSetting::create([
            'branch_id' => $branch->id,
            'paper_width' => '80mm',
            'footer_text' => 'Terima Kasih atas Kunjungan Anda.',
        ]);

        $session = CashSession::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'opening_cash' => 100000,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $product = Product::create(['name' => 'SAGGIO STRAPS BLUE', 'type' => 'physical', 'category' => 'Strap', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '',
            'sku' => 'STR-001',
            'price' => 95050,
            'cost_price' => 50000,
            'hpp' => 50000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['product_variant_id' => $variant->id, 'branch_id' => $branch->id, 'stock' => 10, 'hpp' => 50000]);
        ProductBranchPrice::create(['product_variant_id' => $variant->id, 'branch_id' => $branch->id, 'price' => 95050, 'cost_price' => 50000, 'hpp' => 50000]);

        $customer = Customer::create(['name' => 'Bagus', 'phone' => '08123456789']);
        app(ActivateCustomerLoyalty::class)->execute($branch->id, $customer, initialPoints: 10);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branch->id, 'active_branch_id' => $branch->id]);

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $branch->id,
            'cash_session_id' => $session->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 100000,
            'change_amount' => 4900,
            'payments' => [['method' => 'cash', 'amount' => 95100]],
            'rounding_direction' => 'up',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 1, 'price' => 95050, 'notes' => 'Bungkus rapi'],
            ],
        ]);

        // Plain-text fallback uses 48 columns for 80mm (no narrow right-side gap)
        $thermal80 = ReceiptFormatterHelper::formatThermalText($sale->fresh(['branch', 'customer', 'salesRep', 'items.variant.product']), $setting);
        $firstDivider = collect(explode("\n", $thermal80))->first(fn ($line) => str_starts_with($line, '---'));
        $this->assertSame(48, strlen((string) $firstDivider));

        // JSON endpoint returns structured receipt_data matching HTML receipt
        $response = $this->getJson(route('pos.receipt.raw-text', ['sale' => $sale->id, 'format' => 'json']));
        $response->assertOk()
            ->assertJsonPath('paper_width', '80mm')
            ->assertJsonPath('receipt_data.invoice_number', $sale->invoice_number)
            ->assertJsonPath('receipt_data.total_text', 'Rp 95.100')
            ->assertJsonPath('receipt_data.rounding_text', '+Rp 50')
            ->assertJsonPath('receipt_data.paid_text', 'Rp 100.000')
            ->assertJsonPath('receipt_data.change_text', 'Rp 4.900')
            ->assertJsonPath('receipt_data.items.0.title', 'SAGGIO STRAPS BLUE')
            ->assertJsonPath('receipt_data.items.0.notes', 'Bungkus rapi')
            ->assertJsonPath('receipt_data.loyalty.earned_text', '+1 Poin')
            ->assertJsonPath('receipt_data.loyalty.total_text', '11 Poin');
    }

    public function test_receipt_thermal_html_and_pdf_match_colons_item_format_and_smart_address_wrap_per_branch(): void
    {
        PermissionHelper::ensureAllPermissionsExist();
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['name' => 'Naila Maulidia', 'is_active' => true]);
        $owner->assignRole($ownerRole);
        $sales = User::factory()->create(['name' => 'Bagas Satrio', 'is_active' => true]);

        $branchA = Branch::create([
            'name' => 'Pontianak',
            'store_name' => 'DIEGO MUSIC STORE',
            'address' => 'Jl S Parman No 08, Pontianak Selatan, Kalimantan Barat',
            'phone' => '085157488211',
            'is_active' => true,
        ]);
        $branchB = Branch::create([
            'name' => 'Sintang',
            'store_name' => 'DIEGO MUSIC SINTANG',
            'address' => 'Jl Lintas Melawi No 12, Sintang Timur, Kalimantan Barat',
            'phone' => '085200001111',
            'is_active' => true,
        ]);
        app(ProvisionBranchCoaAccounts::class)->execute($branchA);
        app(ProvisionBranchCoaAccounts::class)->execute($branchB);
        $owner->branches()->attach([$branchA->id, $branchB->id]);
        $sales->branches()->attach([$branchA->id, $branchB->id]);

        $settingA = ReceiptSetting::create([
            'branch_id' => $branchA->id,
            'paper_width' => '80mm',
            'footer_text' => 'Terima Kasih atas Kunjungan Anda.',
        ]);
        $settingB = ReceiptSetting::create([
            'branch_id' => $branchB->id,
            'paper_width' => '80mm',
            'footer_text' => 'Terima Kasih Sintang.',
        ]);

        $product = Product::create(['name' => 'ADAPTOR YAMAHA PA300C OEM', 'type' => 'physical', 'category' => 'Adaptor', 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '',
            'sku' => 'ADP-300C',
            'price' => 350000,
            'cost_price' => 200000,
            'hpp' => 200000,
            'is_active' => true,
        ]);
        foreach ([$branchA, $branchB] as $branch) {
            ProductBranchStock::create(['product_variant_id' => $variant->id, 'branch_id' => $branch->id, 'stock' => 10, 'hpp' => 200000]);
            ProductBranchPrice::create(['product_variant_id' => $variant->id, 'branch_id' => $branch->id, 'price' => 350000, 'cost_price' => 200000, 'hpp' => 200000]);
        }

        $sessionA = CashSession::create([
            'branch_id' => $branchA->id,
            'user_id' => $owner->id,
            'opening_cash' => 100000,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);
        $sessionB = CashSession::create([
            'branch_id' => $branchB->id,
            'user_id' => $owner->id,
            'opening_cash' => 100000,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id, 'active_branch_id' => $branchA->id]);
        $saleA = app(CreatePOSSale::class)->execute([
            'branch_id' => $branchA->id,
            'cash_session_id' => $sessionA->id,
            'sales_rep_id' => $sales->id,
            'payment_method' => 'Cash',
            'paid_amount' => 400000,
            'change_amount' => 50000,
            'payments' => [['method' => 'cash', 'amount' => 350000]],
            'items' => [['variant_id' => $variant->id, 'qty' => 1, 'price' => 350000]],
        ])->fresh(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);

        session(['pos_active_branch_id' => $branchB->id, 'active_branch_id' => $branchB->id]);
        $saleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $branchB->id,
            'cash_session_id' => $sessionB->id,
            'sales_rep_id' => $sales->id,
            'payment_method' => 'Cash',
            'paid_amount' => 400000,
            'change_amount' => 50000,
            'payments' => [['method' => 'cash', 'amount' => 350000]],
            'items' => [['variant_id' => $variant->id, 'qty' => 1, 'price' => 350000]],
        ])->fresh(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product']);

        // Smart comma-based address wrapping keeps "Kalimantan Barat" intact on line 2
        $linesA = ReceiptFormatterHelper::formatAddressLines((string) $branchA->address, 48);
        $this->assertSame([
            'Jl S Parman No 08, Pontianak Selatan,',
            'Kalimantan Barat',
        ], $linesA);

        $expectedLabels = [
            'No. Faktur:',
            'Tanggal:',
            'Kasir:',
            'Subtotal:',
            'TOTAL:',
            'Total Qty:',
            'Pembayaran:',
            'Dibayar:',
            'Kembalian:',
            'Sales:',
        ];

        $thermalA = ReceiptFormatterHelper::formatThermalText($saleA, $settingA);
        $htmlA = view('pos.receipt', ['sale' => $saleA])->render();
        $pdfHtmlA = view('pos.receipt-pdf', ['sale' => $saleA, 'setting' => $settingA])->render();

        foreach (['thermal' => $thermalA, 'html' => $htmlA, 'pdf' => $pdfHtmlA] as $format => $output) {
            foreach ($expectedLabels as $label) {
                $this->assertStringContainsString($label, $output, "Missing '{$label}' in {$format} receipt");
            }
            $this->assertStringContainsString('1 x 350.000', $output, "Missing '1 x 350.000' in {$format} receipt");
            $this->assertStringNotContainsString('1 x Rp 350.000', $output, "Unexpected '1 x Rp 350.000' in {$format} receipt");
            $this->assertStringContainsString('Rp 350.000', $output, "Missing 'Rp 350.000' in {$format} receipt");
            $this->assertStringContainsString('Jl S Parman No 08, Pontianak Selatan,', $output, "Missing wrapped address line 1 in {$format}");
            $this->assertStringContainsString('Kalimantan Barat', $output, "Missing intact 'Kalimantan Barat' in {$format}");
            $this->assertStringNotContainsString('Sintang Timur', $output, "Branch B leaked into Branch A {$format}");
        }

        // Branch B isolation check
        $thermalB = ReceiptFormatterHelper::formatThermalText($saleB, $settingB);
        $htmlB = view('pos.receipt', ['sale' => $saleB])->render();
        $pdfHtmlB = view('pos.receipt-pdf', ['sale' => $saleB, 'setting' => $settingB])->render();
        foreach ([$thermalB, $htmlB, $pdfHtmlB] as $outputB) {
            $this->assertStringContainsString('Jl Lintas Melawi No 12, Sintang Timur,', $outputB);
            $this->assertStringContainsString('Kalimantan Barat', $outputB);
            $this->assertStringNotContainsString('Pontianak Selatan', $outputB);
        }
    }
}

