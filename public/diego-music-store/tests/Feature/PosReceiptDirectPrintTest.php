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
}

