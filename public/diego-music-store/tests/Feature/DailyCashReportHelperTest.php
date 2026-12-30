<?php

namespace Tests\Feature;

use App\Actions\OwnerDashboard\GetOwnerDashboardData;
use App\Helpers\ReportHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\CashTransaction;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyCashReportHelperTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_cash_report_totals_in_out_and_transfer_transactions_correctly(): void
    {
        $this->seed(AccountSeeder::class);

        $branch = Branch::create([
            'name' => 'Cabang Kas Test',
            'code' => 'CBG-KAS-01',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $user->branches()->attach($branch->id);

        $session = CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);

        $cashAccount = Account::first();
        $today = now()->toDateString();

        // Kas Masuk (in) = 300.000
        CashTransaction::create([
            'transaction_no' => 'CSH-TEST-001',
            'branch_id' => $branch->id,
            'cash_session_id' => $session->id,
            'type' => 'in',
            'transaction_date' => $today,
            'source_account_id' => $cashAccount->id,
            'destination_account_id' => $cashAccount->id,
            'amount' => 300000,
            'notes' => 'Tambahan modal kasir',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // Kas Keluar (out) = 125.000
        CashTransaction::create([
            'transaction_no' => 'CSH-TEST-002',
            'branch_id' => $branch->id,
            'cash_session_id' => $session->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $cashAccount->id,
            'destination_account_id' => $cashAccount->id,
            'amount' => 125000,
            'notes' => 'Beli ATK',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // Setor Kas (transfer) = 75.000
        CashTransaction::create([
            'transaction_no' => 'CSH-TEST-003',
            'branch_id' => $branch->id,
            'cash_session_id' => $session->id,
            'type' => 'transfer',
            'transaction_date' => $today,
            'source_account_id' => $cashAccount->id,
            'destination_account_id' => $cashAccount->id,
            'amount' => 75000,
            'notes' => 'Setor ke kas besar',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // Draft tidak boleh ikut terhitung
        CashTransaction::create([
            'transaction_no' => 'CSH-TEST-004',
            'branch_id' => $branch->id,
            'cash_session_id' => $session->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $cashAccount->id,
            'destination_account_id' => $cashAccount->id,
            'amount' => 999999,
            'notes' => 'Draft pengeluaran',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        $report = ReportHelper::getDailyCashReport($today, $today, $branch->id);

        $this->assertEquals(3, $report['total_count']);
        $this->assertEquals(300000.0, $report['total_inflow']);
        $this->assertEquals(125000.0, $report['total_outflow']); // pure outflow only (excludes transfer)
        $this->assertEquals(75000.0, $report['total_transfer']); // Setor Kas separated
        $this->assertEquals(175000.0, $report['net_cash_flow']); // 300.000 - 125.000

        // Verifikasi juga Owner Dashboard Total Pengeluaran & Pengeluaran Harian
        $ownerData = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => $today,
            'dateTo' => $today,
            'branchId' => $branch->id,
        ]);

        $this->assertEquals(125000.0, $ownerData['financialSummary']['total_pengeluaran']);
        $this->assertEquals(125000.0, $ownerData['financialSummary']['total_pengeluaran_harian']);
    }

    public function test_front_office_daily_cash_excludes_backoffice_and_bank_transactions_and_isolates_branches(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'code' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'code' => 'BET', 'is_active' => true]);

        $user = User::factory()->create(['is_active' => true]);
        $user->branches()->attach([$branchA->id, $branchB->id]);

        $sessionA = CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchA->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);
        $sessionB = CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchB->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);

        $kasKecilA = Account::create([
            'branch_id' => $branchA->id,
            'code' => '111101002',
            'name' => 'KAS Kecil',
            'classification' => 'asset',
            'is_active' => true,
            'is_header' => false,
        ]);
        $bankBcaA = Account::create([
            'branch_id' => $branchA->id,
            'code' => '111201001',
            'name' => 'BANK BCA',
            'classification' => 'asset',
            'account_subtype' => 'bank',
            'is_active' => true,
            'is_header' => false,
        ]);
        $bebanGajiA = Account::create([
            'branch_id' => $branchA->id,
            'code' => '611101001',
            'name' => 'BEBAN GAJI KARYAWAN',
            'classification' => 'expense',
            'is_active' => true,
            'is_header' => false,
        ]);

        $kasKecilB = Account::create([
            'branch_id' => $branchB->id,
            'code' => '111101002',
            'name' => 'KAS Kecil',
            'classification' => 'asset',
            'is_active' => true,
            'is_header' => false,
        ]);
        $bebanPerlengkapanB = Account::create([
            'branch_id' => $branchB->id,
            'code' => '611101003',
            'name' => 'BEBAN PERLENGKAPAN',
            'classification' => 'expense',
            'is_active' => true,
            'is_header' => false,
        ]);

        $today = now()->toDateString();

        // 1. Transaksi Front Office Kas Kecil Cabang A (HARUS TAMPIL)
        $foTxA = CashTransaction::create([
            'transaction_no' => 'CSH-ALP-001',
            'branch_id' => $branchA->id,
            'cash_session_id' => $sessionA->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $kasKecilA->id,
            'destination_account_id' => $bebanGajiA->id,
            'amount' => 35000,
            'notes' => 'Beli Air Galon FO',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // 2. Transaksi Backoffice Bank BCA Cabang A (cash_session_id NULL -> HARUS TERFILTER)
        CashTransaction::create([
            'transaction_no' => 'CSH-BO-001',
            'branch_id' => $branchA->id,
            'cash_session_id' => null,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $bankBcaA->id,
            'destination_account_id' => $bebanGajiA->id,
            'amount' => 12800000,
            'notes' => 'GAJI POKOK',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // 3. Anomali: punya cash_session_id tetapi sumber akunnya BANK BCA (HARUS TERFILTER)
        CashTransaction::create([
            'transaction_no' => 'CSH-BANK-ANOM-001',
            'branch_id' => $branchA->id,
            'cash_session_id' => $sessionA->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $bankBcaA->id,
            'destination_account_id' => $bebanGajiA->id,
            'amount' => 500000,
            'notes' => 'Pengeluaran Bank di Sesi',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // 4. Transaksi Front Office Kas Kecil Cabang B (HARUS TERISOLASI dari Cabang A)
        CashTransaction::create([
            'transaction_no' => 'CSH-BET-001',
            'branch_id' => $branchB->id,
            'cash_session_id' => $sessionB->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $kasKecilB->id,
            'destination_account_id' => $bebanPerlengkapanB->id,
            'amount' => 90000,
            'notes' => 'Beli Lakban Cabang B',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        $reportA = ReportHelper::getDailyCashReport($today, $today, $branchA->id);

        $this->assertSame(1, $reportA['total_count']);
        $this->assertSame(35000.0, $reportA['total_outflow']);
        $this->assertSame([$foTxA->id], $reportA['transactions']->pluck('id')->all());

        $scopeIdsA = CashTransaction::frontOfficePettyCash()
            ->where('branch_id', $branchA->id)
            ->pluck('id')
            ->all();
        $this->assertSame([$foTxA->id], $scopeIdsA);
    }

    public function test_pos_reports_daily_cash_displays_separated_setor_kas_and_isolates_branches(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Setor A', 'code' => 'STA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Setor B', 'code' => 'STB', 'is_active' => true]);

        \Spatie\Permission\Models\Permission::findOrCreate('fo.access', 'web');
        \Spatie\Permission\Models\Permission::findOrCreate('fo.reports.daily_cash', 'web');
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $role->givePermissionTo(['fo.access', 'fo.reports.daily_cash']);

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $user->branches()->attach([$branchA->id, $branchB->id]);

        $sessionA = CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchA->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);
        $sessionB = CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchB->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);

        $kasA = Account::create(['branch_id' => $branchA->id, 'code' => '111101002', 'name' => 'KAS Kecil A', 'classification' => 'asset', 'is_active' => true, 'is_header' => false]);
        $bankA = Account::create(['branch_id' => $branchA->id, 'code' => '111201001', 'name' => 'BANK BCA A', 'classification' => 'asset', 'account_subtype' => 'bank', 'is_active' => true, 'is_header' => false]);
        $expA = Account::create(['branch_id' => $branchA->id, 'code' => '611101001', 'name' => 'BEBAN OPERASIONAL A', 'classification' => 'expense', 'is_active' => true, 'is_header' => false]);

        $kasB = Account::create(['branch_id' => $branchB->id, 'code' => '111101002', 'name' => 'KAS Kecil B', 'classification' => 'asset', 'is_active' => true, 'is_header' => false]);
        $bankB = Account::create(['branch_id' => $branchB->id, 'code' => '111201001', 'name' => 'BANK BCA B', 'classification' => 'asset', 'account_subtype' => 'bank', 'is_active' => true, 'is_header' => false]);
        $expB = Account::create(['branch_id' => $branchB->id, 'code' => '611101001', 'name' => 'BEBAN OPERASIONAL B', 'classification' => 'expense', 'is_active' => true, 'is_header' => false]);

        $today = now()->toDateString();

        // Branch A: out 35.000, transfer (Setor Kas) 50.000
        CashTransaction::create([
            'transaction_no' => 'CSH-STA-OUT',
            'branch_id' => $branchA->id,
            'cash_session_id' => $sessionA->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $kasA->id,
            'destination_account_id' => $expA->id,
            'amount' => 35000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        CashTransaction::create([
            'transaction_no' => 'CSH-STA-TRF',
            'branch_id' => $branchA->id,
            'cash_session_id' => $sessionA->id,
            'type' => 'transfer',
            'transaction_date' => $today,
            'source_account_id' => $kasA->id,
            'destination_account_id' => $bankA->id,
            'amount' => 50000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // Branch B: out 90.000, transfer (Setor Kas) 200.000
        CashTransaction::create([
            'transaction_no' => 'CSH-STB-OUT',
            'branch_id' => $branchB->id,
            'cash_session_id' => $sessionB->id,
            'type' => 'out',
            'transaction_date' => $today,
            'source_account_id' => $kasB->id,
            'destination_account_id' => $expB->id,
            'amount' => 90000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        CashTransaction::create([
            'transaction_no' => 'CSH-STB-TRF',
            'branch_id' => $branchB->id,
            'cash_session_id' => $sessionB->id,
            'type' => 'transfer',
            'transaction_date' => $today,
            'source_account_id' => $kasB->id,
            'destination_account_id' => $bankB->id,
            'amount' => 200000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        $reportA = ReportHelper::getDailyCashReport($today, $today, $branchA->id);
        $reportB = ReportHelper::getDailyCashReport($today, $today, $branchB->id);

        $this->assertSame(35000.0, $reportA['total_outflow']);
        $this->assertSame(50000.0, $reportA['total_transfer']);
        $this->assertSame(-35000.0, $reportA['net_cash_flow']);

        $this->assertSame(90000.0, $reportB['total_outflow']);
        $this->assertSame(200000.0, $reportB['total_transfer']);
        $this->assertSame(-90000.0, $reportB['net_cash_flow']);

        $this->actingAs($user);
        session(['pos_active_branch_id' => $branchA->id]);

        \Livewire\Livewire::test(\App\Livewire\PosReportsDailyCash::class)
            ->assertSee('Total Setor Kas (Mutasi)')
            ->assertSee('Rp 35.000')
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 85.000')
            ->assertDontSee('Rp 200.000');
    }
}

