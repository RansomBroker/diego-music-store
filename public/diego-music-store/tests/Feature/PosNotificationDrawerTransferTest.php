<?php

namespace Tests\Feature;

use App\Livewire\PosNotificationDrawer;
use App\Models\Branch;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosNotificationDrawerTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_incoming_stock_transfer_notification_only_appears_for_receiving_branch(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($ownerRole);

        $fromBranch = Branch::create(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'is_active' => true]);
        $toBranch = Branch::create(['name' => 'SOFT GUITAR STORE', 'is_active' => true]);

        $inTransitTransfer = StockTransfer::create([
            'transfer_number' => 'TRF-INCOMING-001',
            'transfer_date' => now()->format('Y-m-d'),
            'from_branch_id' => $fromBranch->id,
            'to_branch_id' => $toBranch->id,
            'status' => 'IN_TRANSIT',
            'total_qty' => 3,
            'total_cost' => 1500000,
            'in_transit_at' => now(),
        ]);

        // Draft and completed transfers must NOT trigger incoming notification
        StockTransfer::create([
            'transfer_number' => 'TRF-DRAFT-002',
            'transfer_date' => now()->format('Y-m-d'),
            'from_branch_id' => $fromBranch->id,
            'to_branch_id' => $toBranch->id,
            'status' => 'DRAFT',
            'total_qty' => 1,
            'total_cost' => 500000,
        ]);

        StockTransfer::create([
            'transfer_number' => 'TRF-DONE-003',
            'transfer_date' => now()->format('Y-m-d'),
            'from_branch_id' => $fromBranch->id,
            'to_branch_id' => $toBranch->id,
            'status' => 'COMPLETED',
            'total_qty' => 2,
            'total_cost' => 1000000,
            'completed_at' => now(),
        ]);

        // 1. Sender branch active -> must NOT see incoming transfer alert
        $this->actingAs($user);
        session(['pos_active_branch_id' => $fromBranch->id]);

        Livewire::test(PosNotificationDrawer::class)
            ->assertSee('Transfer (0)')
            ->assertDontSee($inTransitTransfer->transfer_number)
            ->assertDispatched('notifications-updated', count: 0);

        // 2. Receiver branch active -> MUST see incoming transfer alert
        session(['pos_active_branch_id' => $toBranch->id]);

        Livewire::test(PosNotificationDrawer::class)
            ->assertSee('Transfer (1)')
            ->assertSee($inTransitTransfer->transfer_number)
            ->assertSee('DIEGO MUSIC STORE PONTIANAK')
            ->assertDontSee('TRF-DRAFT-002')
            ->assertDontSee('TRF-DONE-003')
            ->assertDispatched('notifications-updated', count: 1);
    }
}

