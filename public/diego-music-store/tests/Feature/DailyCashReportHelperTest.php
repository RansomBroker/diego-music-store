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
        $this->assertEquals(200000.0, $report['total_outflow']); // 125.000 + 75.000
        $this->assertEquals(100000.0, $report['net_cash_flow']); // 300.000 - 200.000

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
}

