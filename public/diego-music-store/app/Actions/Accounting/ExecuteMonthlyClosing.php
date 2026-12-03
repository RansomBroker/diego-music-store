<?php

namespace App\Actions\Accounting;

use App\Helpers\AccountHelper;
use App\Helpers\FinancialReportHelper;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\MonthlyClosing;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExecuteMonthlyClosing
{
    /**
     * Execute Monthly Closing and generate Closing Journal Entry transferring
     * period Net Profit/Loss into Laba Tahun Berjalan (311301001), strictly scoped per branch.
     *
     * @param  int  $year
     * @param  int  $month
     * @param  int|null  $branchId
     * @param  int|null  $userId
     * @param  string|null  $notes
     * @return MonthlyClosing
     * @throws Exception
     */
    public function execute(int $year, int $month, ?int $branchId = null, ?int $userId = null, ?string $notes = null): MonthlyClosing
    {
        $periodKey = sprintf('%04d-%02d', $year, $month);

        // Check if period is already closed for this specific branch
        $existingQuery = MonthlyClosing::where('period_key', $periodKey)
            ->where('status', 'closed');

        if ($branchId !== null) {
            $existingQuery->where('branch_id', $branchId);
        } else {
            $existingQuery->whereNull('branch_id');
        }

        if ($existingQuery->exists()) {
            throw new Exception("Periode keuangan {$periodKey} untuk cabang ini sudah dalam status DITUTUP (Closed).");
        }

        return DB::transaction(function () use ($year, $month, $periodKey, $branchId, $userId, $notes) {
            $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
            $endDate   = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

            // 1. Fetch posted journal sums for Revenue & Expense accounts (branch-scoped)
            $journalQuery = DB::table('journal_items')
                ->join('journal_entries', 'journal_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.date', '>=', $startDate)
                ->whereDate('journal_entries.date', '<=', $endDate);

            if ($branchId !== null) {
                $journalQuery->where('journal_entries.branch_id', $branchId);
            }

            $rawJournalSums = $journalQuery
                ->select(
                    'journal_items.account_id',
                    DB::raw('SUM(journal_items.debit) as total_debit'),
                    DB::raw('SUM(journal_items.credit) as total_credit')
                )
                ->groupBy('journal_items.account_id')
                ->get();

            $resolved = FinancialReportHelper::resolveConsolidatedAccounts($branchId);
            $allAccounts = $resolved['accounts']->where('is_header', false);
            $journalSums = FinancialReportHelper::consolidateAccountSums($rawJournalSums, $resolved['id_to_canonical_id']);

            // Target Closing Account for Monthly Closing MUST be Laba Tahun Berjalan (311301001),
            // NEVER Laba Ditahan (311201001) which is strictly for Year-End Closing.
            $closingAccount = AccountHelper::findByCode('311301001', $branchId)
                ?: Account::where('is_active', true)
                    ->where('is_header', false)
                    ->when($branchId !== null, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                    ->where(function ($q) {
                        $q->where('code', '311301001')
                            ->orWhere('account_subtype', 'current_year_earnings')
                            ->orWhere('name', 'LIKE', '%laba tahun berjalan%')
                            ->orWhere('name', 'LIKE', '%current year%');
                    })
                    ->orderByRaw('branch_id IS NULL ASC')
                    ->first();

            if (! $closingAccount) {
                throw new Exception('Akun Laba Tahun Berjalan (311301001) tidak ditemukan pada Bagan Akun cabang ini.');
            }

            $revenueBalances = [];
            $expenseBalances = [];
            $totalRevenue = 0.0;
            $totalExpense = 0.0;

            foreach ($allAccounts as $acc) {
                $sums = $journalSums->get($acc->id);
                if (! $sums) {
                    continue;
                }

                $debits = (float) $sums->total_debit;
                $credits = (float) $sums->total_credit;

                $code = strtolower($acc->code);
                $class = strtolower($acc->classification);

                if (str_starts_with($code, '4') || str_starts_with($code, '7') || $class === 'revenue') {
                    $bal = $credits - $debits;
                    if (abs($bal) > 0.01) {
                        $revenueBalances[] = ['account' => $acc, 'balance' => $bal];
                        $totalRevenue += $bal;
                    }
                } elseif (str_starts_with($code, '5') || str_starts_with($code, '6') || str_starts_with($code, '8') || $class === 'expense' || $class === 'cost') {
                    $bal = $debits - $credits;
                    if (abs($bal) > 0.01) {
                        $expenseBalances[] = ['account' => $acc, 'balance' => $bal];
                        $totalExpense += $bal;
                    }
                }
            }

            $netIncome = $totalRevenue - $totalExpense;

            // 2. Create Closing Journal Entry (branch-scoped unique entry_no using branch journal_prefix)
            $entryNo = sprintf('%s-CLOSE-%04d%02d%s', JournalEntry::resolveBranchPrefix($branchId), $year, $month, $branchId ? "-B{$branchId}" : '');

            $closingJournal = JournalEntry::create([
                'branch_id'      => $branchId,
                'entry_no'       => $entryNo,
                'date'           => $endDate,
                'description'    => "Jurnal Penutup Bulanan Periode {$month}/{$year} ke Laba Tahun Berjalan",
                'reference_type' => 'MonthlyClosing',
                'status'         => 'posted',
                'posted_at'      => now(),
                'posted_by'      => $userId,
                'created_by'     => $userId,
            ]);

            // Zero out Revenue accounts
            foreach ($revenueBalances as $revItem) {
                $acc = $revItem['account'];
                $bal = $revItem['balance'];
                if ($bal > 0) {
                    JournalItem::create([
                        'journal_entry_id' => $closingJournal->id,
                        'account_id'       => $acc->id,
                        'debit'            => $bal,
                        'credit'           => 0,
                        'notes'            => 'Penutupan Saldo Pendapatan Periode',
                    ]);
                } else {
                    JournalItem::create([
                        'journal_entry_id' => $closingJournal->id,
                        'account_id'       => $acc->id,
                        'debit'            => 0,
                        'credit'           => abs($bal),
                        'notes'            => 'Penutupan Saldo Pendapatan Periode',
                    ]);
                }
            }

            // Zero out Expense & COGS accounts
            foreach ($expenseBalances as $expItem) {
                $acc = $expItem['account'];
                $bal = $expItem['balance'];
                if ($bal > 0) {
                    JournalItem::create([
                        'journal_entry_id' => $closingJournal->id,
                        'account_id'       => $acc->id,
                        'debit'            => 0,
                        'credit'           => $bal,
                        'notes'            => 'Penutupan Saldo Beban/HPP Periode',
                    ]);
                } else {
                    JournalItem::create([
                        'journal_entry_id' => $closingJournal->id,
                        'account_id'       => $acc->id,
                        'debit'            => abs($bal),
                        'credit'           => 0,
                        'notes'            => 'Penutupan Saldo Beban/HPP Periode',
                    ]);
                }
            }

            // Transfer Net Income / Net Loss strictly to Laba Tahun Berjalan (311301001)
            $accName = $closingAccount->name;
            if ($netIncome > 0) {
                JournalItem::create([
                    'journal_entry_id' => $closingJournal->id,
                    'account_id'       => $closingAccount->id,
                    'debit'            => 0,
                    'credit'           => $netIncome,
                    'notes'            => "Alokasi Laba Bersih Periode ke {$accName}",
                ]);
            } elseif ($netIncome < 0) {
                JournalItem::create([
                    'journal_entry_id' => $closingJournal->id,
                    'account_id'       => $closingAccount->id,
                    'debit'            => abs($netIncome),
                    'credit'           => 0,
                    'notes'            => "Alokasi Rugi Bersih Periode ke {$accName}",
                ]);
            }

            // 3. Create or update branch-scoped MonthlyClosing record
            $closing = MonthlyClosing::updateOrCreate(
                [
                    'period_key' => $periodKey,
                    'branch_id'  => $branchId,
                ],
                [
                    'year'               => $year,
                    'month'              => $month,
                    'closed_at'          => now(),
                    'closed_by'          => $userId,
                    'closing_journal_id' => $closingJournal->id,
                    'total_revenue'      => (int) round($totalRevenue),
                    'total_expense'      => (int) round($totalExpense),
                    'net_income'         => (int) round($netIncome),
                    'status'             => 'closed',
                    'reopened_at'        => null,
                    'reopened_by'        => null,
                    'notes'              => $notes ?: "Tutup Buku Bulanan Periode {$periodKey}",
                ]
            );

            return $closing;
        });
    }
}
