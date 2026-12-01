<?php

namespace Tests\Feature;

use App\Actions\PaymentMethod\CreatePaymentMethod;
use App\Actions\PaymentMethod\UpdatePaymentMethod;
use App\Livewire\PosPaymentMethods;
use App\Models\Account;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentMethodParentChildCoaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Account $bcaAccount;
    protected Account $mandiriAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->assignRole($ownerRole);
        $this->actingAs($this->user);

        $branch = Branch::create([
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Pusat',
            'phone' => '08123',
            'is_active' => true,
        ]);
        $this->user->branches()->attach($branch->id);

        $this->bcaAccount = Account::create([
            'branch_id' => $branch->id,
            'code' => '111201001',
            'name' => 'BANK BCA',
            'classification' => 'asset',
            'is_active' => true,
        ]);

        $this->mandiriAccount = Account::create([
            'branch_id' => $branch->id,
            'code' => '111201002',
            'name' => 'BANK Mandiri',
            'classification' => 'asset',
            'is_active' => true,
        ]);
    }

    public function test_creating_child_automatically_clears_parent_coa_and_updating_parent_keeps_coa_null(): void
    {
        $parent = app(CreatePaymentMethod::class)->execute([
            'name' => 'Debit Card',
            'code' => 'debit_card',
            'account_id' => $this->bcaAccount->id,
        ]);

        $this->assertSame($this->bcaAccount->id, $parent->account_id);

        // Adding a child turns parent into a container group -> parent account_id must become null
        $child = app(CreatePaymentMethod::class)->execute([
            'name' => 'Mandiri',
            'code' => 'debit-mandiri',
            'parent_id' => $parent->id,
            'account_id' => $this->mandiriAccount->id,
        ]);

        $this->assertNull($parent->fresh()->account_id);
        $this->assertSame($this->mandiriAccount->id, $child->account_id);

        // Attempting to assign COA back onto a container parent via UpdatePaymentMethod is forced to null
        $updatedParent = app(UpdatePaymentMethod::class)->execute($parent->fresh(), [
            'name' => 'Debit Card Updated',
            'account_id' => $this->bcaAccount->id,
        ]);

        $this->assertSame('Debit Card Updated', $updatedParent->name);
        $this->assertNull($updatedParent->account_id);
    }

    public function test_livewire_ui_locks_coa_for_parent_group_and_requires_coa_for_child(): void
    {
        $parent = PaymentMethod::create([
            'name' => 'Transfer',
            'code' => 'transfer',
            'account_id' => null,
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'BCA',
            'code' => 'transfer-bca',
            'parent_id' => $parent->id,
            'account_id' => $this->bcaAccount->id,
            'is_active' => true,
        ]);

        // Editing parent group sets editingHasChildren = true and forces account_id = null
        Livewire::test(PosPaymentMethods::class)
            ->call('openEdit', $parent->id)
            ->assertSet('editingHasChildren', true)
            ->assertSet('account_id', null)
            ->set('account_id', $this->bcaAccount->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($parent->fresh()->account_id);

        // Creating a child without COA fails validation
        Livewire::test(PosPaymentMethods::class)
            ->call('openCreate')
            ->set('name', 'Mandiri')
            ->set('code', 'transfer-mandiri')
            ->set('parent_id', $parent->id)
            ->set('account_id', null)
            ->call('save')
            ->assertHasErrors(['account_id']);
    }
}

