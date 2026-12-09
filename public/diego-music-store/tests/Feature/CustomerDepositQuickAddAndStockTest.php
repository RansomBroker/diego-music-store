<?php

namespace Tests\Feature;

use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Actions\CustomerDeposit\SettleCustomerDeposit;
use App\Livewire\PosCustomerDeposits;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerDeposit;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerDepositQuickAddAndStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_supports_one_time_customer_quick_add_customer_and_branch_isolated_catalog_stock(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create();
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'Cabang A', 'code' => 'CBA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang B', 'code' => 'CBB', 'is_active' => true]);
        app(EnsureBranchCoaAccounts::class)->execute($branchA);
        app(EnsureBranchCoaAccounts::class)->execute($branchB);

        $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs', 'conversion_factor' => 1, 'is_active' => true]);
        $product = Product::create(['name' => 'Yamaha F310', 'type' => 'physical', 'category' => 'Gitar', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'YMH-F310', 'name' => 'Natural', 'price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000, 'is_active' => true]);

        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'stock' => 7]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'stock' => 99]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        // 1. One-time customer (1x Pakai) + branch-isolated catalog stock (7, NOT 99)
        $component = Livewire::test(PosCustomerDeposits::class)
            ->call('openCreateModal')
            ->set('customer_search', 'Budi Walk-In 1x')
            ->call('useCustomCustomerName')
            ->assertSet('customer_id', null)
            ->assertSet('customer_name', 'Budi Walk-In 1x')
            ->call('selectProduct', $product->id)
            ->assertSet('selected_product_stock', 7)
            ->set('deposit_amount', 500000)
            ->call('saveDeposit')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $catalog = $component->viewData('catalogProducts');
        $this->assertSame(7, (int) $catalog->first()->branch_stock);

        $deposit1x = CustomerDeposit::where('customer_name', 'Budi Walk-In 1x')->first();
        $this->assertNotNull($deposit1x);
        $this->assertNull($deposit1x->customer_id);
        $this->assertSame('Budi Walk-In 1x', $deposit1x->display_customer_name);
        $this->assertNull(Customer::where('name', 'Budi Walk-In 1x')->first());

        // Settle 1x-use customer deposit without null error
        app(SettleCustomerDeposit::class)->execute($deposit1x, [
            'settlement_payment_method' => 'Tunai',
        ], $owner);
        $this->assertSame('settled', $deposit1x->fresh()->status);

        // 2. Quick-add customer to master directly from Deposit modal
        Livewire::test(PosCustomerDeposits::class)
            ->call('openCreateModal')
            ->set('customer_search', 'Andi Member Baru')
            ->call('quickCreateCustomer')
            ->assertSet('customer_name', 'Andi Member Baru')
            ->call('selectProduct', $product->id)
            ->set('deposit_amount', 300000)
            ->call('saveDeposit');

        $createdCustomer = Customer::where('name', 'Andi Member Baru')->first();
        $this->assertNotNull($createdCustomer);
        $depositMember = CustomerDeposit::where('customer_id', $createdCustomer->id)->first();
        $this->assertNotNull($depositMember);

        // 3. Switch to Branch B -> catalog stock shows 99 (isolated from Branch A's 7)
        session(['pos_active_branch_id' => $branchB->id]);
        Livewire::test(PosCustomerDeposits::class)
            ->call('openCreateModal')
            ->call('selectProduct', $product->id)
            ->assertSet('selected_product_stock', 99);
    }
}
