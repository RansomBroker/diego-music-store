<?php

namespace Tests\Feature;

use App\Actions\Accounting\ExecuteMonthlyClosing;
use App\Actions\Branch\CreateBranch;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\MonthlyClosing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyClosingMultiBranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_closing_posts_to_laba_tahun_berjalan_and_is_strictly_isolated_per_branch(): void
    {
        $branchA = CreateBranch::execute(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'store_name' => 'Diego']);
        $branchB = CreateBranch::execute(['name' => 'SOFT GUITAR STORE', 'store_name' => 'Soft Guitar']);

        $salesA = Account::where('branch_id', $branchA->id)->where('code', '411101001')->firstOrFail();
        $cashA = Account::where('branch_id', $branchA->id)->where('code', '111101001')->firstOrFail();
        $labaBerjalanA = Account::where('branch_id', $branchA->id)->where('code', '311301001')->firstOrFail();
        $labaDitahanA = Account::where('branch_id', $branchA->id)->where('code', '311201001')->firstOrFail();

        $salesB = Account::where('branch_id', $branchB->id)->where('code', '411101001')->firstOrFail();
        $cashB = Account::where('branch_id', $branchB->id)->where('code', '111101001')->firstOrFail();
        $labaBerjalanB = Account::where('branch_id', $branchB->id)->where('code', '311301001')->firstOrFail();

        // Post Rp 5.000.000 revenue on Branch A in 2026-11
        $jeA = JournalEntry::create([
            'branch_id' => $branchA->id,
            'entry_no' => 'JV-REV-A',
            'date' => '2026-11-15',
            'description' => 'Penjualan Cabang A',
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        JournalItem::create(['journal_entry_id' => $jeA->id, 'account_id' => $cashA->id, 'debit' => 5000000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $jeA->id, 'account_id' => $salesA->id, 'debit' => 0, 'credit' => 5000000]);

        // Post Rp 2.000.000 revenue on Branch B in 2026-11
        $jeB = JournalEntry::create([
            'branch_id' => $branchB->id,
            'entry_no' => 'JV-REV-B',
            'date' => '2026-11-18',
            'description' => 'Penjualan Cabang B',
            'status' => 'posted',
            'posted_at' => now(),
        ]);
        JournalItem::create(['journal_entry_id' => $jeB->id, 'account_id' => $cashB->id, 'debit' => 2000000, 'credit' => 0]);
        JournalItem::create(['journal_entry_id' => $jeB->id, 'account_id' => $salesB->id, 'debit' => 0, 'credit' => 2000000]);

        // 1. Close Branch A only
        $closingA = (new ExecuteMonthlyClosing())->execute(2026, 11, $branchA->id);

        $this->assertSame('closed', $closingA->status);
        $this->assertEquals($branchA->id, $closingA->branch_id);
        $this->assertEquals(5000000, $closingA->net_income);
        $this->assertSame("JV-CLOSE-202611-B{$branchA->id}", $closingA->closingJournal->entry_no);

        // Must credit 311301001 (Laba Tahun Berjalan), NOT 311201001 (Laba Ditahan)
        $this->assertDatabaseHas('journal_items', [
            'journal_entry_id' => $closingA->closing_journal_id,
            'account_id' => $labaBerjalanA->id,
            'credit' => 5000000,
        ]);
        $this->assertDatabaseMissing('journal_items', [
            'journal_entry_id' => $closingA->closing_journal_id,
            'account_id' => $labaDitahanA->id,
        ]);

        // Branch A is closed, Branch B is STILL OPEN
        $this->assertTrue(MonthlyClosing::isPeriodClosed('2026-11-20', $branchA->id));
        $this->assertFalse(MonthlyClosing::isPeriodClosed('2026-11-20', $branchB->id));

        // 2. Run automatic monthly closing command -> skips Branch A, closes Branch B automatically!
        $this->artisan('app:monthly-closing', ['--year' => 2026, '--month' => 11])
            ->assertSuccessful();

        $this->assertTrue(MonthlyClosing::isPeriodClosed('2026-11-20', $branchB->id));

        $closingB = MonthlyClosing::where('period_key', '2026-11')->where('branch_id', $branchB->id)->first();
        $this->assertNotNull($closingB);
        $this->assertEquals(2000000, $closingB->net_income);
        $this->assertSame("JV-CLOSE-202611-B{$branchB->id}", $closingB->closingJournal->entry_no);
        $this->assertDatabaseHas('journal_items', [
            'journal_entry_id' => $closingB->closing_journal_id,
            'account_id' => $labaBerjalanB->id,
            'credit' => 2000000,
        ]);
    }
}

