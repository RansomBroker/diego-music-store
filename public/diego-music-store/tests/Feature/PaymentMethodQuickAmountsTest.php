<?php

namespace Tests\Feature;

use App\Livewire\Pos\PaymentModal;
use App\Livewire\PosPaymentMethods;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentMethodQuickAmountsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branch = Branch::create([
            'name' => 'Cabang Utama',
            'store_name' => 'Diego Utama',
            'is_active' => true,
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        foreach (['fo.access', 'fo.payment_methods.view', 'fo.payment_methods.create', 'fo.payment_methods.edit'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->givePermissionTo(['fo.access', 'fo.payment_methods.view', 'fo.payment_methods.create', 'fo.payment_methods.edit']);
        $this->owner->branches()->attach($this->branch->id);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branch->id]);
    }

    public function test_pos_payment_methods_manages_quick_amounts_sorted_and_deduplicated(): void
    {
        $cash = PaymentMethod::create([
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        Livewire::test(PosPaymentMethods::class)
            ->call('openEdit', $cash->id)
            ->set('quickAmountInput', '100000')
            ->call('addQuickAmount')
            ->set('quickAmountInput', '10.000')
            ->call('addQuickAmount')
            ->set('quickAmountInput', '50000')
            ->call('addQuickAmount')
            ->set('quickAmountInput', '50000') // duplicate
            ->call('addQuickAmount')
            ->assertSet('quick_amounts', [10000, 50000, 100000])
            ->set('quickAmountInput', '20000')
            ->call('addQuickAmount')
            ->assertSet('quick_amounts', [10000, 20000, 50000, 100000])
            ->call('removeQuickAmount', 1) // removes 20000
            ->assertSet('quick_amounts', [10000, 50000, 100000])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([10000, 50000, 100000], $cash->fresh()->getQuickAmountsList());
    }

    public function test_payment_modal_renders_configured_quick_amounts_and_replaces_value_directly(): void
    {
        PaymentMethod::create([
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
            'quick_amounts' => [10000, 50000, 100000],
        ]);

        Livewire::test(PaymentModal::class, ['grandTotal' => 35000, 'subtotal' => 35000])
            ->assertSee('cash-quick-amounts', false)
            ->assertSee('Uang Pas')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 100.000')
            ->call('setQuickAmount', 'cash', 50000)
            ->assertSet('amountCash', 50000)
            ->assertSet('paymentAmounts.cash', 50000)
            // Directly replaces previous value (not accumulated to 150000)
            ->call('setQuickAmount', 'cash', 100000)
            ->assertSet('amountCash', 100000)
            ->assertSet('paymentAmounts.cash', 100000)
            // Exact amount restores grandTotal
            ->call('setExactAmount', 'cash')
            ->assertSet('amountCash', 35000)
            ->assertSet('paymentAmounts.cash', 35000);
    }

    public function test_payment_modal_hides_quick_amount_buttons_when_cash_has_no_quick_amounts(): void
    {
        PaymentMethod::create([
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
            'quick_amounts' => null,
        ]);

        Livewire::test(PaymentModal::class, ['grandTotal' => 35000, 'subtotal' => 35000])
            ->assertDontSee('cash-quick-amounts', false);
    }
}

