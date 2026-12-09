<?php

namespace Tests\Feature;

use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Filament\Resources\CashTransactions\CashTransactionResource;
use App\Filament\Resources\CashTransactions\Pages\ListCashTransactions;
use App\Filament\Resources\DeliveryOrders\DeliveryOrderResource;
use App\Filament\Resources\DeliveryOrders\Pages\ListDeliveryOrders;
use App\Filament\Resources\StockOpnames\Pages\ListStockOpnames;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Resources\SupplierPayments\Pages\ListSupplierPayments;
use App\Filament\Resources\SupplierPayments\SupplierPaymentResource;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashTransaction;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackofficeModalCrudSortAndToastTest extends TestCase
{
    use RefreshDatabase;

    public function test_converted_resources_are_modal_only_sorted_newest_first_branch_isolated_and_have_toast_defaults(): void
    {
        // 1. All 4 converted CRUD resources expose ONLY 'index' route (no separate create/edit pages)
        foreach ([
            CashTransactionResource::class,
            DeliveryOrderResource::class,
            StockOpnameResource::class,
            SupplierPaymentResource::class,
        ] as $resourceClass) {
            $pages = array_keys($resourceClass::getPages());
            $this->assertSame(['index'], $pages, "{$resourceClass} should only register modal index page.");
        }

        // 2. Global Filament modal CRUD actions carry Indonesian toast notification titles
        $this->assertSame('Data berhasil disimpan.', CreateAction::make()->getSuccessNotificationTitle());
        $this->assertSame('Perubahan berhasil disimpan.', EditAction::make()->getSuccessNotificationTitle());
        $this->assertSame('Data berhasil dihapus.', DeleteAction::make()->getSuccessNotificationTitle());

        // 3. Setup 2 branches + owner user to verify newest-first ordering & strict branch isolation
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create();
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'Cabang A', 'code' => 'CBA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang B', 'code' => 'CBB', 'is_active' => true]);
        app(EnsureBranchCoaAccounts::class)->execute($branchA);
        app(EnsureBranchCoaAccounts::class)->execute($branchB);

        $accA = Account::where('branch_id', $branchA->id)->where('is_header', false)->first();
        $accB = Account::where('branch_id', $branchB->id)->where('is_header', false)->first();

        $txOldA = CashTransaction::create([
            'branch_id' => $branchA->id,
            'transaction_no' => 'CT-A-OLD-001',
            'transaction_date' => now()->subDays(2)->toDateString(),
            'type' => 'inflow',
            'source_account_id' => $accA->id,
            'destination_account_id' => $accA->id,
            'amount' => 100000,
            'status' => 'draft',
            'created_by' => $owner->id,
        ]);

        $txNewA = CashTransaction::create([
            'branch_id' => $branchA->id,
            'transaction_no' => 'CT-A-NEW-002',
            'transaction_date' => now()->toDateString(),
            'type' => 'inflow',
            'source_account_id' => $accA->id,
            'destination_account_id' => $accA->id,
            'amount' => 250000,
            'status' => 'draft',
            'created_by' => $owner->id,
        ]);

        $txBranchB = CashTransaction::create([
            'branch_id' => $branchB->id,
            'transaction_no' => 'CT-B-OTHER-999',
            'transaction_date' => now()->toDateString(),
            'type' => 'inflow',
            'source_account_id' => $accB->id,
            'destination_account_id' => $accB->id,
            'amount' => 500000,
            'status' => 'draft',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner);
        session(['bo_active_branch_id' => $branchA->id, 'pos_active_branch_id' => $branchA->id]);

        // ListCashTransactions renders with newest record first & excludes Branch B
        Livewire::test(ListCashTransactions::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$txNewA, $txOldA], inOrder: true)
            ->assertCanNotSeeTableRecords([$txBranchB]);

        // Other 3 converted list pages render cleanly with modal header actions
        Livewire::test(ListDeliveryOrders::class)->assertSuccessful();
        Livewire::test(ListStockOpnames::class)->assertSuccessful();
        Livewire::test(ListSupplierPayments::class)->assertSuccessful();
    }
}
