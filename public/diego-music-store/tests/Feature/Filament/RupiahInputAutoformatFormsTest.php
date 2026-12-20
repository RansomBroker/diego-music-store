<?php

namespace Tests\Feature\Filament;

use App\Actions\Product\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseTransactions\Pages\CreatePurchaseTransaction;
use App\Filament\Resources\SalesInvoices\Pages\ListSalesInvoices;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\SalesInvoice;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RupiahInputAutoformatFormsTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $owner;
    protected Unit $unit;
    protected Supplier $supplier;
    protected Customer $customer;
    protected ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(AccountSeeder::class);

        $this->branch = Branch::create([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'store_name' => 'Diego Pontianak',
            'code' => 'DMS-P',
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole('owner');
        $this->owner->branches()->attach($this->branch->id);
        $this->actingAs($this->owner);
        session(['active_branch_id' => $this->branch->id]);

        $this->unit = Unit::create([
            'name' => 'Pcs',
            'code' => 'PCS',
            'conversion_factor' => 1,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Supplier Musik Test',
            'code' => 'SUP-01',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'name' => 'Toko Melodi B2B',
            'phone' => '081234567890',
        ]);

        $product = app(CreateProduct::class)->execute([
            'branch_id' => $this->branch->id,
            'name' => 'Gitar Yamaha C315',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'YMH-C315',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
        ]);
        $this->variant = $product->variants()->firstOrFail();
    }

    public function test_rupiah_macro_configures_alpine_mask_hydrates_dots_and_dehydrates_integers(): void
    {
        $field = TextInput::make('amount')->rupiah()->minValue(0);
        $schema = Schema::make(Livewire::new(ListProducts::class))
            ->statePath('data')
            ->components([$field]);
        $schema->getComponents();

        $this->assertSame('text', $field->getType());
        $this->assertSame('numeric', $field->getInputMode());
        $this->assertSame('$money($input, \',\', \'.\', 0)', $field->getMask()?->toHtml());

        $schema->fill(['amount' => '1500000.00']);
        $this->assertSame('1.500.000', $field->getRawState());
        $this->assertSame(1500000, $schema->getState()['amount']);

        $schema->fill(['amount' => '2.750.000']);
        $this->assertSame(2750000, $schema->getState()['amount']);

        $optional = TextInput::make('optional_amount')->rupiah();
        $optionalSchema = Schema::make(Livewire::new(ListProducts::class))
            ->statePath('data')
            ->components([$optional]);
        $optionalSchema->getComponents();
        $optionalSchema->fill(['optional_amount' => '']);
        $this->assertNull($optionalSchema->getState()['optional_amount']);
    }

    public function test_product_form_autoformats_rupiah_computes_hpp_reactively_and_supports_hybrid_discount(): void
    {
        $hppTier = PricingTier::create([
            'branch_id' => $this->branch->id,
            'name' => 'Transfer HPP',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
        ]);

        Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $this->variant)
            ->assertSet('mountedActions.0.data.price', '1.500.000')
            ->set('mountedActions.0.data.cost_price', '1.250.000')
            ->assertTableActionDataSet([
                'hpp' => 1250000,
                "tier_prices.{$hppTier->id}" => 1250000,
            ])
            ->set('mountedActions.0.data.price', '2.000.000')
            ->set('mountedActions.0.data.discount_type', 'fixed')
            ->set('mountedActions.0.data.discount_value', '50.000')
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_branch_prices', [
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'price' => 2000000,
            'cost_price' => 1250000,
            'hpp' => 1250000,
            'discount_type' => 'fixed',
            'discount_value' => 50000.0,
        ]);

        // Percent mode preserves decimal without stripping/breaking percentage values
        Livewire::test(ListProducts::class)
            ->mountTableAction('edit', $this->variant)
            ->set('mountedActions.0.data.discount_type', 'percent')
            ->set('mountedActions.0.data.discount_value', '12.5')
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_branch_prices', [
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'discount_type' => 'percent',
            'discount_value' => 12.5,
        ]);
    }

    public function test_purchase_order_form_handles_rupiah_formatted_inputs_and_reactive_summary(): void
    {
        $lw = Livewire::test(CreatePurchaseOrder::class)
            ->assertSeeHtml('x-mask:dynamic="$money($input, \',\', \'.\', 0)"');
        $itemKey = array_key_first($lw->get('data.items') ?? []);

        $lw->set('data.po_number', 'PO-RPH-001')
            ->set('data.order_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branch->id)
            ->set('data.warehouse_id', $this->branch->id)
            ->set('data.status', 'draft')
            ->set('data.shipping_borne_by', 'self_direct')
            ->set('data.other_cost', '200.000')
            ->set('data.discount_type', 'fixed')
            ->set('data.discount_value', '100.000')
            ->set('data.dp_amount', '500.000')
            ->set("data.items.{$itemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$itemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$itemKey}.quantity", 2)
            ->set("data.items.{$itemKey}.price", '1.500.000')
            ->assertSee('Rp 3.000.000')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $this->supplier->id,
            'other_cost' => 200000,
            'discount_value' => 100000,
            'dp_amount' => 500000,
            'grand_total' => 3100000,
        ]);
    }

    public function test_purchase_transaction_form_handles_rupiah_formatted_inputs_and_reactive_subtotal(): void
    {
        $cashAccountId = \App\Helpers\AccountHelper::cashAndBankQuery($this->branch->id)->value('id');
        $lw = Livewire::test(CreatePurchaseTransaction::class);
        $itemKey = array_key_first($lw->get('data.items') ?? []);

        $lw->set('data.transaction_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branch->id)
            ->set('data.warehouse_id', $this->branch->id)
            ->set('data.purchase_type', 'Tunai')
            ->set('data.payment_account_id', $cashAccountId)
            ->set('data.invoice_number', 'PINV-RPH-001')
            ->set('data.shipping_borne_by', 'self_direct')
            ->set('data.shipping_cost', '250.000')
            ->set('data.discount_type', 'fixed')
            ->set('data.discount_value', '100.000')
            ->set("data.items.{$itemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$itemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$itemKey}.qty_received", 2)
            ->set("data.items.{$itemKey}.qty_bonus", 0)
            ->set("data.items.{$itemKey}.update_cost_price", true)
            ->set("data.items.{$itemKey}.price", '1.500.000')
            ->assertSee('Rp 3.000.000')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_transactions', [
            'invoice_number' => 'PINV-RPH-001',
            'shipping_cost' => 250000,
            'discount_value' => 100000,
            'grand_total' => 3150000,
        ]);
    }

    public function test_sales_invoice_form_handles_rupiah_formatted_inputs_and_hydrates_dots_on_edit(): void
    {
        $test = Livewire::test(ListSalesInvoices::class)
            ->mountAction('create');

        $itemKey = array_key_first($test->get('mountedActions.0.data.items') ?? []);

        $test->setActionData([
            'customer_id' => $this->customer->id,
            'branch_id' => $this->branch->id,
            'invoice_number' => 'SINV-RPH-001',
            'invoice_date' => now()->toDateString(),
            'payment_type' => 'Tunai',
            'status' => 'draft',
            'discount_type' => 'fixed',
            'discount_value' => '100.000',
            'shipping_cost' => '50.000',
            'items' => [
                ($itemKey ?: 'item-1') => [
                    'product_variant_id' => $this->variant->id,
                    'quantity' => 1,
                    'price' => '1.750.000',
                ],
            ],
        ])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $invoice = SalesInvoice::where('invoice_number', 'SINV-RPH-001')->firstOrFail();
        $this->assertEquals(100000, (int) $invoice->discount_value);
        $this->assertEquals(50000, (int) $invoice->shipping_cost);
        $this->assertEquals(1700000, (int) $invoice->grand_total);

        // Verify Edit modal hydrates values with Rupiah dot separator
        Livewire::test(ListSalesInvoices::class)
            ->mountTableAction('edit', $invoice)
            ->assertSet('mountedActions.0.data.shipping_cost', '50.000')
            ->assertSet('mountedActions.0.data.discount_value', '100.000');
    }

    public function test_purchase_forms_preserve_4597500_price_in_subtotal_and_database(): void
    {
        $poLw = Livewire::test(CreatePurchaseOrder::class);
        $poItemKey = array_key_first($poLw->get('data.items') ?? []);

        $poLw->set('data.po_number', 'PO-RPH-4597500')
            ->set('data.order_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branch->id)
            ->set('data.warehouse_id', $this->branch->id)
            ->set('data.status', 'draft')
            ->set('data.shipping_borne_by', 'self_direct')
            ->set("data.items.{$poItemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$poItemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$poItemKey}.quantity", 1)
            ->set("data.items.{$poItemKey}.price", '4597500')
            ->assertSee('Rp 4.597.500')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $this->supplier->id,
            'grand_total' => 4597500,
        ]);

        $cashAccountId = \App\Helpers\AccountHelper::cashAndBankQuery($this->branch->id)->value('id');
        $ptLw = Livewire::test(CreatePurchaseTransaction::class);
        $ptItemKey = array_key_first($ptLw->get('data.items') ?? []);

        $ptLw->set('data.transaction_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branch->id)
            ->set('data.warehouse_id', $this->branch->id)
            ->set('data.purchase_type', 'Tunai')
            ->set('data.payment_account_id', $cashAccountId)
            ->set('data.invoice_number', 'PINV-RPH-4597500')
            ->set('data.shipping_borne_by', 'self_direct')
            ->set("data.items.{$ptItemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$ptItemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$ptItemKey}.qty_received", 1)
            ->set("data.items.{$ptItemKey}.qty_bonus", 0)
            ->set("data.items.{$ptItemKey}.update_cost_price", true)
            ->set("data.items.{$ptItemKey}.price", '4.597.500')
            ->assertSee('Rp 4.597.500')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('purchase_transactions', [
            'invoice_number' => 'PINV-RPH-4597500',
            'grand_total' => 4597500,
        ]);
    }
}
