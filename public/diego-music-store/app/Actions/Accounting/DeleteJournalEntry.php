<?php

namespace App\Actions\Accounting;

use App\Models\JournalEntry;
use App\Models\MonthlyClosing;
use Exception;
use Illuminate\Support\Facades\DB;

class DeleteJournalEntry
{
    /**
     * Delete a Journal Entry (both draft and posted) with accounting period lock guards.
     *
     * @throws Exception
     */
    public function execute(JournalEntry $entry): void
    {
        if (
            MonthlyClosing::query()
                ->where('closing_journal_id', $entry->id)
                ->where('status', 'closed')
                ->exists()
        ) {
            throw new Exception('Jurnal tutup buku tidak dapat dihapus langsung. Gunakan fitur Reopen pada halaman Tutup Buku Bulanan.');
        }

        if ($entry->date) {
            $periodKey = $entry->date->format('Y-m');
            $isPeriodClosed = MonthlyClosing::query()
                ->where('period_key', $periodKey)
                ->where('status', 'closed')
                ->where(function ($query) use ($entry) {
                    $query->whereNull('branch_id');
                    if ($entry->branch_id) {
                        $query->orWhere('branch_id', $entry->branch_id);
                    }
                })
                ->exists();

            if ($isPeriodClosed) {
                throw new Exception("Jurnal tidak dapat dihapus karena periode {$periodKey} sudah ditutup (Monthly Closing). Buka kembali periode terlebih dahulu.");
            }
        }

        DB::transaction(function () use ($entry) {
            $entry->items()->delete();
            $entry->delete();
        });
    }
}

