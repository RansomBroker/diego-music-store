<?php

namespace Tests\Feature;

use App\Actions\Accounting\GenerateBalanceSheetReport;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceSheetSummaryModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_and_detail_modes_produce_identical_balanced_totals_including_net_income(): void
    {
        $user = User::factory()->create();
        $branch = Branch::create([
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Pusat',
            'phone' => '08123',
            'is_active' => true,
        ]);

        $assetHeader = Account::create([
            'branch_id' => $branch->id,
            'code' => '100000000',
            'name' => 'ASET',
            'classification' => 'asset',
            'is_header' => true,
            'is_active' => true,
        ]);
        $cash = Account::create([
            'branch_id' => $branch->id,
            'parent_id' => $assetHeader->id,
            'code' => '111101001',
            'name' => 'KAS',
            'classification' => 'asset',
            'is_header' => false,
            'is_active' => true,
        ]);
        $equityHeader = Account::create([
            'branch_id' => $branch->id,
            'code' => '300000000',
            'name' => 'EKUITAS',
            'classification' => 'equity',
            'is_header' => true,
            'is_active' => true,
        ]);
        $capital = Account::create([
            'branch_id' => $branch->id,
            'parent_id' => $equityHeader->id,
            'code' => '311101003',
            'name' => 'MODAL PEMILIK',
            'classification' => 'equity',
            'is_header' => false,
            'is_active' => true,
        ]);
        $revenue = Account::create([
            'branch_id' => $branch->id,
            'code' => '411101001',
            'name' => 'PENJUALAN',
            'classification' => 'revenue',
            'is_header' => false,
            'is_active' => true,
        ]);
        $expense = Account::create([
            'branch_id' => $branch->id,
            'code' => '611101014',
            'name' => 'BEBAN UMUM',
            'classification' => 'expense',
            'is_header' => false,
            'is_active' => true,
        ]);

        // Capital injection 10,000,000 + Sales 5,000,000 - Expense 1,500,000 => Net Income 3,500,000, Cash 13,500,000
        $je = JournalEntry::create([
            'branch_id' => $branch->id,
            'date' => '2026-12-01',
            'description' => 'Test Balance Sheet',
            'status' => 'posted',
            'created_by' => $user->id,
            'posted_at' => now(),
            'posted_by' => $user->id,
        ]);

        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $cash->id, 'debit' => 13500000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $expense->id, 'debit' => 1500000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $capital->id, 'debit' => 0, 'credit' => 10000000]);
        JournalItem::create(['journal_entry_id' => $je->id, 'account_id' => $revenue->id, 'debit' => 0, 'credit' => 5000000]);

        $gen = new GenerateBalanceSheetReport();
        $detail = $gen->execute('2026-12-01', $branch->id, 'detail', 'all');
        $summary = $gen->execute('2026-12-01', $branch->id, 'summary', 'all');
        $level1 = $gen->execute('2026-12-01', $branch->id, 'detail', '1');

        foreach ([$detail, $summary, $level1] as $report) {
            $this->assertTrue($report['is_balanced']);
            $this->assertEquals(0.0, $report['difference']);
            $this->assertEquals(13500000.0, $report['total_assets']);
            $this->assertEquals(13500000.0, $report['total_equity']);
            $this->assertEquals(13500000.0, $report['total_liabilities_and_equity']);
        }
    }
}

