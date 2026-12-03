<?php

namespace Tests\Feature;

use App\Livewire\POSLogin;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class POSLoginBranchSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_with_multiple_active_branches_sees_branch_selection_step_on_pos_login(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create([
            'username' => 'owner_test',
            'email' => 'owner_login@test.com',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'SOFT GUITAR STORE', 'is_active' => true]);

        // Even with 0 pivot rows in branch_user, owner has access to all active branches
        Livewire::test(POSLogin::class)
            ->set('email', 'owner_test')
            ->set('password', 'secret123')
            ->call('login')
            ->assertSet('showBranchSelectStep', true)
            ->assertSee('DIEGO MUSIC STORE PONTIANAK')
            ->assertSee('SOFT GUITAR STORE')
            ->set('selectedBranchId', $branchB->id)
            ->call('selectBranchAndCompleteLogin')
            ->assertRedirect('/pos/front-office');

        $this->assertEquals($branchB->id, session('pos_active_branch_id'));
    }

    public function test_single_branch_employee_skips_branch_select_while_multi_branch_employee_sees_it(): void
    {
        $foPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fo.access', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'kasir', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($foPerm);

        $branchA = Branch::create(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'SOFT GUITAR STORE', 'is_active' => true]);

        // 1. Single-branch employee -> skips branch select, straight to /pos/front-office
        $singleStaff = User::factory()->create([
            'username' => 'kasir_single',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $singleStaff->assignRole($staffRole);
        $singleStaff->branches()->attach($branchA->id);

        Livewire::test(POSLogin::class)
            ->set('email', 'kasir_single')
            ->set('password', 'secret123')
            ->call('login')
            ->assertSet('showBranchSelectStep', false)
            ->assertRedirect('/pos/front-office');

        $this->assertEquals($branchA->id, session('pos_active_branch_id'));
        auth()->logout();

        // 2. Two-branch employee -> sees branch select step
        $multiStaff = User::factory()->create([
            'username' => 'kasir_multi',
            'password' => bcrypt('secret123'),
            'is_active' => true,
        ]);
        $multiStaff->assignRole($staffRole);
        $multiStaff->branches()->attach([$branchA->id, $branchB->id]);

        Livewire::test(POSLogin::class)
            ->set('email', 'kasir_multi')
            ->set('password', 'secret123')
            ->call('login')
            ->assertSet('showBranchSelectStep', true)
            ->assertSee('DIEGO MUSIC STORE PONTIANAK')
            ->assertSee('SOFT GUITAR STORE');
    }
}

