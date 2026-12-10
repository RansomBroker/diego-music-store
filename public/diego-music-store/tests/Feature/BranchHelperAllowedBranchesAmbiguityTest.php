<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseTransactions\Pages\ListPurchaseTransactions;
use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchHelperAllowedBranchesAmbiguityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_owner_employee_can_pluck_id_and_open_create_purchase_transaction_modal(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Pontianak', 'code' => 'PTK', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Soft Guitar', 'code' => 'SG', 'is_active' => true]);

        $role = Role::firstOrCreate(['name' => 'admin_gudang', 'guard_name' => 'web']);
        $perms = collect([
            'bo.access',
            'bo.purchase_transactions',
            'bo.purchase_transactions.view',
            'bo.purchase_transactions.create',
        ])->map(fn (string $p) => Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']))->all();
        $role->givePermissionTo($perms);

        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole($role);
        $staff->branches()->attach($branchA->id);

        $this->actingAs($staff);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('backoffice'));

        // Both unqualified pluck('name', 'id') and qualified pluck('branches.id') must work without ambiguous column error
        $options = BranchHelper::getAllowedBranchesQuery($staff)->orderBy('name')->pluck('name', 'id')->all();
        $this->assertSame([$branchA->id => 'Cabang Pontianak'], $options);
        $this->assertArrayNotHasKey($branchB->id, $options);

        $qualifiedIds = BranchHelper::getAllowedBranchesQuery($staff)->pluck('branches.id')->all();
        $this->assertSame([$branchA->id], $qualifiedIds);

        // Mounting Create modal on ListPurchaseTransactions as non-owner employee must succeed
        Livewire::actingAs($staff)
            ->test(ListPurchaseTransactions::class)
            ->mountAction('create')
            ->assertActionMounted('create')
            ->assertHasNoActionErrors();
    }
}
