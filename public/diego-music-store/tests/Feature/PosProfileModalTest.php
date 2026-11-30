<?php

namespace Tests\Feature;

use App\Livewire\Pos\ProfileModal;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PosProfileModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_basic_profile_without_changing_off_day_quota_or_salary(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $branch = Branch::create([
            'name' => 'Diego Music Store Pontianak',
            'code' => 'DMS-P-01',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Kasir Lama',
            'username' => 'kasir1',
            'email' => 'kasir1@example.com',
            'password' => Hash::make('oldpassword'),
        ]);
        $user->assignRole('karyawan');
        $user->branches()->attach($branch->id);
        $employee = $user->employee;
        $employee->update([
            'branch_id' => $branch->id,
            'monthly_off_days_quota' => 4,
            'basic_salary' => 4500000,
            'phone' => '0811111111',
            'address' => 'Jl. Lama',
        ]);

        $this->actingAs($user);

        Livewire::test(ProfileModal::class)
            ->call('open', 'profile')
            ->assertSet('show', true)
            ->assertSet('name', 'Kasir Lama')
            ->assertSet('monthlyOffDaysQuota', 4)
            ->set('name', 'Kasir Baru')
            ->set('username', 'kasir_baru')
            ->set('email', 'kasir_baru@example.com')
            ->set('phone', '0822222222')
            ->set('address', 'Jl. Gajah Mada No. 21')
            ->set('monthlyOffDaysQuota', 99)
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSet('show', false);

        $user->refresh();
        $employee->refresh();

        $this->assertSame('Kasir Baru', $user->name);
        $this->assertSame('kasir_baru', $user->username);
        $this->assertSame('kasir_baru@example.com', $user->email);
        $this->assertSame('Kasir Baru', $employee->name);
        $this->assertSame('0822222222', $employee->phone);
        $this->assertSame('Jl. Gajah Mada No. 21', $employee->address);
        // Kuota off & gaji tidak berubah
        $this->assertSame(4, (int) $employee->monthly_off_days_quota);
        $this->assertEquals(4500000, (float) $employee->basic_salary);
    }

    public function test_user_can_change_password_and_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('rahasia123'),
        ]);

        $this->actingAs($user);

        // Wrong current password rejected
        Livewire::test(ProfileModal::class)
            ->call('open', 'password')
            ->set('current_password', 'salah123')
            ->set('new_password', 'baru1234')
            ->set('new_password_confirmation', 'baru1234')
            ->call('savePassword')
            ->assertHasErrors(['current_password']);

        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));

        // Correct current password updates password
        Livewire::test(ProfileModal::class)
            ->call('open', 'password')
            ->set('current_password', 'rahasia123')
            ->set('new_password', 'baru1234')
            ->set('new_password_confirmation', 'baru1234')
            ->call('savePassword')
            ->assertHasNoErrors()
            ->assertSet('show', false);

        $this->assertTrue(Hash::check('baru1234', $user->fresh()->password));
    }
}

