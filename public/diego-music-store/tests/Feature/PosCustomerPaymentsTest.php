<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Models\Customer;
use App\Models\Account;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosCustomerPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected Customer $customer;
    protected Account $cashAccount;
    protected Sale $piutangSale;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->assignRole($ownerRole);
        $this->actingAs($this->user);

        $this->branch = Branch::create([
            'name' => 'Cabang Test POS',
            'address' => 'Jl. Test POS',
            'phone' => '021-12345',
            'is_active' => true,
        ]);
        $this->user->branches()->attach($this->branch);

        $this->customer = Customer::create([
            'name' => 'Test Pelanggan Piutang',
            'phone' => '08123456789',
            'address' => 'Customer Address',
            'outstanding_debt' => 5000000,
        ]);

        $this->cashAccount = Account::create([
            'code' => '1-1101',
            'name' => 'Kas POS Test',
            'classification' => 'asset',
            'is_active' => true,
            'is_header' => false,
        ]);

        $this->piutangSale = Sale::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-2026-0001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 5000000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 5000000,
            'payment_method' => 'Piutang',
            'status' => 'pending',
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_render_pos_piutang_settlement_page()
    {
        Livewire::test('App\Livewire\PosCustomerPayments')
            ->assertStatus(200)
            ->assertSee('Pelunasan Piutang');
    }

    /** @test */
    public function it_loads_unpaid_sales_when_customer_is_selected()
    {
        Livewire::test('App\Livewire\PosCustomerPayments')
            ->set('customer_id', $this->customer->id)
            ->assertSet('items.0.sale_id', $this->piutangSale->id)
            ->assertSet('items.0.amount_due', 5000000);
    }

    /** @test */
    public function it_can_process_piutang_settlement()
    {
        Livewire::test('App\Livewire\PosCustomerPayments')
            ->call('openCreate')
            ->set('customer_id', $this->customer->id)
            ->set('account_id', $this->cashAccount->id)
            ->set('payment_method', 'Tunai')
            ->set('items.0.is_selected', true)
            ->set('items.0.amount_paid', 5000000)
            ->call('save', 'posted')
            ->assertSet('showCreateModal', false);

        $this->assertDatabaseHas('sales', [
            'id' => $this->piutangSale->id,
            'status' => 'completed',
        ]);

        $this->assertEquals(0, $this->customer->fresh()->outstanding_debt);
    }

    /** @test */
    public function it_fetches_payment_methods_dynamically()
    {
        $pm = \App\Models\PaymentMethod::create([
            'name' => 'Transfer Bank Syariah',
            'code' => 'transfer_bsi',
            'account_id' => $this->cashAccount->id,
            'is_active' => true,
        ]);

        Livewire::test('App\Livewire\PosCustomerPayments')
            ->call('openCreate')
            ->assertSet('payment_method', 'Transfer Bank Syariah')
            ->assertSet('account_id', $this->cashAccount->id)
            ->assertSee('Transfer Bank Syariah');
    }

    /** @test */
    public function it_excludes_non_receivable_cancelled_and_other_branch_sales_and_keeps_settled_receivables(): void
    {
        $branchB = Branch::create([
            'name' => 'Cabang B Piutang',
            'address' => 'Jl. Cabang B',
            'phone' => '021-99999',
            'is_active' => true,
        ]);
        $this->user->branches()->attach($branchB);

        $cashCustomer = Customer::create(['name' => 'Pelanggan Cash Biasa']);

        // Transaksi non-piutang di Cabang A (Cash, QRIS, Credit Card, Cancelled) -> HARUS TIDAK TAMPIL
        Sale::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $cashCustomer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-CASH-001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 250000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 250000,
            'payment_method' => 'Cash',
            'status' => 'completed',
            'created_by' => $this->user->id,
        ]);
        Sale::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $cashCustomer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-QRIS-001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 350000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 350000,
            'payment_method' => 'QRIS - BCA',
            'status' => 'completed',
            'created_by' => $this->user->id,
        ]);
        Sale::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $cashCustomer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-CC-001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 450000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 450000,
            'payment_method' => 'Credit Card',
            'status' => 'completed',
            'created_by' => $this->user->id,
        ]);
        Sale::create([
            'branch_id' => $this->branch->id,
            'customer_id' => $cashCustomer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-VOID-001',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 150000,
            'payment_method' => 'Piutang',
            'status' => 'cancelled',
            'created_by' => $this->user->id,
        ]);

        // Piutang Cabang B -> HARUS TIDAK TAMPIL di Cabang A
        Sale::create([
            'branch_id' => $branchB->id,
            'customer_id' => $this->customer->id,
            'sales_rep_id' => $this->user->id,
            'invoice_number' => 'INV-BRB-PIUTANG',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 900000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 900000,
            'payment_method' => 'Piutang',
            'status' => 'pending',
            'created_by' => $this->user->id,
        ]);

        session(['pos_active_branch_id' => $this->branch->id]);

        $component = Livewire::test('App\Livewire\PosCustomerPayments')
            ->assertSee('INV-2026-0001')
            ->assertDontSee('INV-CASH-001')
            ->assertDontSee('INV-QRIS-001')
            ->assertDontSee('INV-CC-001')
            ->assertDontSee('INV-VOID-001')
            ->assertDontSee('INV-BRB-PIUTANG');

        $customerIds = $component->viewData('customers')->pluck('id')->all();
        $this->assertContains($this->customer->id, $customerIds);
        $this->assertNotContains($cashCustomer->id, $customerIds);

        // Setelah piutang dilunasi, faktur piutang tetap muncul sebagai Lunas (Completed), non-piutang tetap tersembunyi
        $component->call('openCreate')
            ->set('customer_id', $this->customer->id)
            ->set('account_id', $this->cashAccount->id)
            ->set('payment_method', 'Tunai')
            ->set('items.0.is_selected', true)
            ->set('items.0.amount_paid', 5000000)
            ->call('save', 'posted')
            ->assertSee('INV-2026-0001')
            ->assertSee('Lunas (Completed)')
            ->assertDontSee('INV-CASH-001')
            ->assertDontSee('INV-CC-001');
    }
}
