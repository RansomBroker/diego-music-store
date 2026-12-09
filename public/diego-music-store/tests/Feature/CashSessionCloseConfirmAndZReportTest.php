<?php

namespace Tests\Feature;

use App\Livewire\POSCashSession;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashSessionCloseConfirmAndZReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_session_requires_double_confirmation_for_setor_kas_and_z_report_uses_manager_toko_role_label(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'manager_toko', 'guard_name' => 'web']);

        $manager = User::factory()->create(['name' => 'Pak Anton Manager', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $branch = Branch::create([
            'name' => 'Cabang Alpha',
            'store_name' => 'Diego Alpha',
            'manager_id' => $manager->id,
            'is_active' => true,
        ]);

        $owner = User::factory()->create(['name' => 'Kasir Utama', 'is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$branch->id]);

        $session = CashSession::create([
            'user_id' => $owner->id,
            'branch_id' => $branch->id,
            'status' => 'open',
            'opened_at' => now(),
            'opening_cash' => 500000,
            'expected_cash' => 500000,
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branch->id]);

        // 1. Klik Tutup Sesi -> TIDAK langsung menutup, melainkan membuka modal double confirmation Setor Kas
        $component = Livewire::test(POSCashSession::class)
            ->set('actualCash', 500000)
            ->call('confirmCloseSession')
            ->assertSet('showCloseConfirmModal', true);

        $this->assertSame('open', $session->fresh()->status);

        // 2. Pintasan "Setor Kas Dulu" menutup modal konfirmasi dan membuka modal transfer
        $component->call('openTransferFromCloseConfirm')
            ->assertSet('showCloseConfirmModal', false)
            ->assertSet('showTransferModal', true);

        // 3. Klik Tutup Sesi lagi lalu konfirmasi akhir "Sudah Setor, Lanjut Tutup" -> sesi tertutup
        $component->set('showTransferModal', false)
            ->call('confirmCloseSession')
            ->assertSet('showCloseConfirmModal', true)
            ->call('proceedCloseSession')
            ->assertSet('showCloseConfirmModal', false);

        $session->refresh();
        $this->assertSame('closed', $session->status);

        // 4. Z-Report tidak lagi mengandung teks "Supervisor", melainkan "Manager Toko" / nama role
        $session->update(['closed_by_user_id' => $manager->id]);
        $this->get(route('pos.z-report', $session->id))
            ->assertOk()
            ->assertDontSee('Supervisor')
            ->assertSee('Manager Toko')
            ->assertSee('Pak Anton Manager');
    }
}

