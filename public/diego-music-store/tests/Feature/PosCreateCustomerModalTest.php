<?php

namespace Tests\Feature;

use App\Helpers\PermissionHelper;
use App\Livewire\POS;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCreateCustomerModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_multiple_customers_with_empty_phone_and_validates_duplicate_phone(): void
    {
        $this->withoutVite();
        PermissionHelper::ensureAllPermissionsExist();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $branch = Branch::create(['name' => 'Cabang Test', 'address' => 'Jl. Test', 'phone' => '08111', 'is_active' => true]);

        $owner = User::factory()->create(['name' => 'Owner Test', 'is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach($branch->id);

        CashSession::create([
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'opening_cash' => 100000,
            'opening_balance' => 100000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branch->id, 'active_branch_id' => $branch->id]);

        // 1. First customer with empty phone & email -> stored with NULL phone & selected
        Livewire::test(POS::class)
            ->call('openCreateCustomerModal')
            ->set('newCustomerName', 'Pelanggan Satu')
            ->set('newCustomerPhone', '')
            ->set('newCustomerEmail', '')
            ->set('newCustomerAddress', '')
            ->call('createCustomer')
            ->assertHasNoErrors()
            ->assertSet('showCreateCustomerModal', false)
            ->assertSet('selectedCustomerName', 'Pelanggan Satu');

        $c1 = Customer::where('name', 'Pelanggan Satu')->firstOrFail();
        $this->assertNull($c1->phone);
        $this->assertNull($c1->email);
        $this->assertNull($c1->address);

        // 2. Second customer with empty phone -> must NOT hit duplicate '' unique constraint
        Livewire::test(POS::class)
            ->call('openCreateCustomerModal')
            ->set('newCustomerName', 'Pelanggan Dua')
            ->set('newCustomerPhone', '   ')
            ->set('newCustomerEmail', '')
            ->call('createCustomer')
            ->assertHasNoErrors()
            ->assertSet('showCreateCustomerModal', false)
            ->assertSet('selectedCustomerName', 'Pelanggan Dua');

        $c2 = Customer::where('name', 'Pelanggan Dua')->firstOrFail();
        $this->assertNull($c2->phone);

        // 3. Duplicate phone number -> validation error (not QueryException)
        Customer::create(['name' => 'Pelanggan Existing', 'phone' => '081234567890']);

        Livewire::test(POS::class)
            ->call('openCreateCustomerModal')
            ->set('newCustomerName', 'Pelanggan Duplikat')
            ->set('newCustomerPhone', '081234567890')
            ->call('createCustomer')
            ->assertHasErrors(['newCustomerPhone' => 'unique'])
            ->assertSee('Nomor telepon sudah terdaftar untuk pelanggan lain.');
    }
}

