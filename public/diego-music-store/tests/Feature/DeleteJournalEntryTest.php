<?php

namespace Tests\Feature;

use App\Actions\Accounting\DeleteJournalEntry;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\MonthlyClosing;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteJournalEntryTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected Account $cashAccount;
    protected Account $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->branch = Branch::create([
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Pusat',
            'phone' => '081234',
            'is_active' => true,
        ]);

        $this->cashAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111101001',
            'name' => 'KAS',
            'classification' => 'asset',
            'is_active' => true,
        ]);

        $this->bankAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111201001',
            'name' => 'BANK BCA',
            'classification' => 'asset',
            'is_active' => true,
        ]);
    }

    private function createJournal(string $status = 'posted', string $date = '2026-11-30'): JournalEntry
    {
        $entry = JournalEntry::create([
            'branch_id' => $this->branch->id,
            'date' => $date,
            'description' => 'Test Journal ' . $status,
            'status' => $status,
            'created_by' => $this->user->id,
            'posted_at' => $status === 'posted' ? now() : null,
            'posted_by' => $status === 'posted' ? $this->user->id : null,
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $this->bankAccount->id,
            'debit' => 500000,
            'credit' => 0,
        ]);

        JournalItem::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $this->cashAccount->id,
            'debit' => 0,
            'credit' => 500000,
        ]);

        return $entry;
    }

    public function test_can_delete_draft_and_posted_journal_entries_with_items(): void
    {
        $draft = $this->createJournal('draft');
        $posted = $this->createJournal('posted');

        app(DeleteJournalEntry::class)->execute($draft);
        app(DeleteJournalEntry::class)->execute($posted);

        $this->assertDatabaseMissing('journal_entries', ['id' => $draft->id]);
        $this->assertDatabaseMissing('journal_items', ['journal_entry_id' => $draft->id]);
        $this->assertDatabaseMissing('journal_entries', ['id' => $posted->id]);
        $this->assertDatabaseMissing('journal_items', ['journal_entry_id' => $posted->id]);
    }

    public function test_blocks_deleting_journal_in_closed_monthly_closing_period_and_allows_when_reopened(): void
    {
        $entry = $this->createJournal('posted', '2026-10-15');

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 10,
            'period_key' => '2026-10',
            'branch_id' => $this->branch->id,
            'closed_at' => now(),
            'closed_by' => $this->user->id,
            'status' => 'closed',
        ]);

        try {
            app(DeleteJournalEntry::class)->execute($entry);
            $this->fail('Expected exception when deleting journal in closed period.');
        } catch (Exception $e) {
            $this->assertStringContainsString('2026-10', $e->getMessage());
        }

        $this->assertDatabaseHas('journal_entries', ['id' => $entry->id]);

        // Reopen period -> deletion succeeds
        $closing->update(['status' => 'reopened', 'reopened_at' => now()]);
        app(DeleteJournalEntry::class)->execute($entry);

        $this->assertDatabaseMissing('journal_entries', ['id' => $entry->id]);
    }
}

