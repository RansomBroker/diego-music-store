<?php

namespace Tests\Feature;

use App\Livewire\POSTransactions;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosTransactionsDateSortTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);

        $this->branch = Branch::create([
            'name' => 'Cabang Sort Test',
            'store_name' => 'Diego Sort Test',
            'phone' => '08123456',
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->sync([$this->branch->id]);
        $this->actingAs($this->owner);

        session(['pos_active_branch_id' => $this->branch->id]);
    }

    public function test_pos_transactions_defaults_to_oldest_first_and_toggles_date_sort(): void
    {
        $saleOldDay = Sale::create([
            'branch_id' => $this->branch->id,
            'sales_rep_id' => $this->owner->id,
            'created_by' => $this->owner->id,
            'invoice_number' => 'INV-SORT-001',
            'invoice_date' => now()->subDays(2)->toDateString(),
            'subtotal' => 100000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 100000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $saleOldDay->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();

        $saleTodayMorning = Sale::create([
            'branch_id' => $this->branch->id,
            'sales_rep_id' => $this->owner->id,
            'created_by' => $this->owner->id,
            'invoice_number' => 'INV-SORT-002',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 150000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 150000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $saleTodayMorning->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        $saleTodayAfternoon = Sale::create([
            'branch_id' => $this->branch->id,
            'sales_rep_id' => $this->owner->id,
            'created_by' => $this->owner->id,
            'invoice_number' => 'INV-SORT-003',
            'invoice_date' => now()->toDateString(),
            'subtotal' => 200000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 200000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $saleTodayAfternoon->forceFill(['created_at' => now()->subHour()])->saveQuietly();

        $component = Livewire::test(POSTransactions::class)
            ->set('fromDate', now()->subDays(3)->toDateString())
            ->set('toDate', now()->toDateString())
            ->assertSet('sortField', 'invoice_date')
            ->assertSet('sortDirection', 'asc')
            ->assertSeeInOrder(['INV-SORT-001', 'INV-SORT-002', 'INV-SORT-003']);

        // Klik sort Tanggal -> jadi baru ke lama (desc)
        $component->call('sortBy', 'invoice_date')
            ->assertSet('sortDirection', 'desc')
            ->assertSeeInOrder(['INV-SORT-003', 'INV-SORT-002', 'INV-SORT-001']);

        // Klik lagi -> kembali lama ke baru (asc)
        $component->call('sortBy', 'invoice_date')
            ->assertSet('sortDirection', 'asc')
            ->assertSeeInOrder(['INV-SORT-001', 'INV-SORT-002', 'INV-SORT-003']);
    }
}

