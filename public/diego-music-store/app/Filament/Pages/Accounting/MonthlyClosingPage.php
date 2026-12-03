<?php

namespace App\Filament\Pages\Accounting;

use App\Actions\Accounting\ExecuteMonthlyClosing;
use App\Actions\Accounting\GenerateIncomeStatementReport;
use App\Actions\Accounting\ReopenMonthlyClosing;
use App\Models\Branch;
use App\Models\MonthlyClosing;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class MonthlyClosingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLockClosed;

    protected static \UnitEnum|string|null $navigationGroup = 'Akuntansi';

    protected static ?string $navigationLabel = 'Tutup Buku Bulanan';

    protected static ?string $title = 'Tutup Buku Bulanan (Monthly Closing)';

    protected string $view = 'filament.pages.accounting.monthly-closing-page';

    public static function canAccess(): bool
    {
        return \App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.view');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public ?array $data = [];

    // Modal state properties
    public bool $showClosingModal = false;
    public bool $showReopenModal = false;
    public ?int $selectedClosingIdToReopen = null;

    public function mount(): void
    {
        $this->form->fill([
            'year'      => (int) now()->format('Y'),
            'month'     => (int) now()->format('m'),
            'branch_id' => \App\Helpers\BranchHelper::getActiveBranchId(),
        ]);
    }

    public function openClosingModal(): void
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.execute'), 403);
        $this->showClosingModal = true;
    }

    public function closeClosingModal(): void
    {
        $this->showClosingModal = false;
    }

    public function openReopenModal(?int $closingId = null): void
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.execute'), 403);
        $this->selectedClosingIdToReopen = $closingId;
        $this->showReopenModal = true;
    }

    public function closeReopenModal(): void
    {
        $this->showReopenModal = false;
        $this->selectedClosingIdToReopen = null;
    }

    public function form(Schema $schema): Schema
    {
        $years = [];
        $currentYear = (int) now()->format('Y');
        for ($y = $currentYear - 2; $y <= $currentYear + 2; $y++) {
            $years[$y] = (string) $y;
        }

        $months = [
            1  => '01 - Januari',
            2  => '02 - Februari',
            3  => '03 - Maret',
            4  => '04 - April',
            5  => '05 - Mei',
            6  => '06 - Juni',
            7  => '07 - Juli',
            8  => '08 - Agustus',
            9  => '09 - September',
            10 => '10 - Oktober',
            11 => '11 - November',
            12 => '12 - Desember',
        ];

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Pilih Periode Keuangan')
                    ->compact()
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'sm'      => 3,
                        ])->schema([
                            Select::make('year')
                                ->label('Tahun')
                                ->options($years)
                                ->default($currentYear)
                                ->required()
                                ->live(),

                            Select::make('month')
                                ->label('Bulan')
                                ->options($months)
                                ->default((int) now()->format('m'))
                                ->required()
                                ->live(),

                            Select::make('branch_id')
                                ->label('Cabang')
                                ->options(fn () => \App\Helpers\BranchHelper::getAllowedBranchesQuery()->pluck('name', 'id'))
                                ->default(fn () => \App\Helpers\BranchHelper::getActiveBranchId())
                                ->required()
                                ->searchable()
                                ->live(),
                        ]),
                    ]),
            ]);
    }

    private function resolveAuthorizedBranchId(): int
    {
        $state = $this->form->getRawState();
        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requested = ! empty($state['branch_id']) ? (int) $state['branch_id'] : 0;
        if ($requested && in_array($requested, $allowedBranchIds, true)) {
            return $requested;
        }

        return \App\Helpers\BranchHelper::getActiveBranchId();
    }

    public function getPeriodInfoProperty(): array
    {
        $state = $this->form->getRawState();
        $year  = (int) ($state['year'] ?? now()->format('Y'));
        $month = (int) ($state['month'] ?? now()->format('m'));
        $branchId = $this->resolveAuthorizedBranchId();

        $periodKey = sprintf('%04d-%02d', $year, $month);
        $fromDate  = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
        $toDate    = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

        // Check closing status strictly for this branch
        $closing = MonthlyClosing::with(['closedBy', 'reopenedBy', 'closingJournal'])
            ->where('period_key', $periodKey)
            ->where('branch_id', $branchId)
            ->first();

        // Calculate preview P&L data strictly for this branch
        $incomeReport = (new GenerateIncomeStatementReport())->execute($fromDate, $toDate, $branchId, 'summary', 'all');

        return [
            'year'          => $year,
            'month'         => $month,
            'period_key'    => $periodKey,
            'from_date'     => $fromDate,
            'to_date'       => $toDate,
            'branch_id'     => $branchId,
            'branch_name'   => Branch::find($branchId)?->name ?? '-',
            'entry_no_preview' => sprintf('%s-CLOSE-%04d%02d-B%d', \App\Models\JournalEntry::resolveBranchPrefix($branchId), $year, $month, $branchId),
            'is_closed'     => $closing && $closing->status === 'closed',
            'closing'       => $closing,
            'total_revenue' => $incomeReport['revenue']['total'],
            'total_cogs'    => $incomeReport['cogs']['total'],
            'gross_profit'  => $incomeReport['gross_profit'],
            'total_expense' => $incomeReport['operating_expenses']['total'],
            'net_income'    => $incomeReport['net_income'],
            'is_profit'     => $incomeReport['is_profit'],
        ];
    }

    public function getHistoryProperty()
    {
        $branchId = $this->resolveAuthorizedBranchId();

        return MonthlyClosing::with(['closedBy', 'reopenedBy', 'branch', 'closingJournal'])
            ->where('branch_id', $branchId)
            ->orderBy('period_key', 'desc')
            ->limit(12)
            ->get();
    }

    public function executeClosing(): void
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.execute'), 403);
        $info = $this->period_info;

        try {
            $closing = (new ExecuteMonthlyClosing())->execute(
                $info['year'],
                $info['month'],
                $info['branch_id'],
                Auth::id(),
                "Tutup Buku Periode {$info['period_key']} oleh " . (Auth::user()?->name ?? 'Admin')
            );

            $this->closeClosingModal();

            Notification::make()
                ->title('Tutup Buku Bulanan Berhasil')
                ->body("Periode {$closing->period_key} telah berhasil dikunci dan Jurnal Penutup #{$closing->closingJournal?->entry_no} telah diterbitkan.")
                ->success()
                ->send();
        } catch (\Exception $e) {
            $this->closeClosingModal();

            Notification::make()
                ->title('Gagal Mengeksekusi Tutup Buku')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function reopenPeriod(): void
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.execute'), 403);
        $info = $this->period_info;

        $closing = $this->selectedClosingIdToReopen
            ? MonthlyClosing::where('branch_id', $info['branch_id'])->find($this->selectedClosingIdToReopen)
            : $info['closing'];

        if (!$closing) {
            return;
        }

        try {
            (new ReopenMonthlyClosing())->execute(
                $closing,
                Auth::id(),
                "Pembukaan Kembali Periode oleh " . (Auth::user()?->name ?? 'Admin')
            );

            $this->closeReopenModal();

            Notification::make()
                ->title('Buka Kembali Periode Berhasil')
                ->body("Periode {$closing->period_key} kini dalam status TERBUKA dan Jurnal Penutup telah dibatalkan.")
                ->warning()
                ->send();
        } catch (\Exception $e) {
            $this->closeReopenModal();

            Notification::make()
                ->title('Gagal Membuka Kembali Periode')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getYearEndClosingInfoProperty(): array
    {
        $info = $this->period_info;
        $year = $info['year'];
        $branchId = $info['branch_id'];

        $entryNo = sprintf('%s-YEAREND-%04d%s', \App\Models\JournalEntry::resolveBranchPrefix($branchId), $year, $branchId ? "-B{$branchId}" : '');

        $journal = \App\Models\JournalEntry::with(['items.account', 'postedBy'])
            ->where('reference_type', 'YearEndClosing')
            ->where('entry_no', $entryNo)
            ->where('status', 'posted')
            ->first();

        $currentYearAcc = \App\Helpers\AccountHelper::findByCode('311301001', $branchId);
        $retainedAcc = \App\Helpers\AccountHelper::findByCode('311201001', $branchId);

        $currentBalance = 0.0;
        if ($currentYearAcc) {
            $q = \Illuminate\Support\Facades\DB::table('journal_items')
                ->join('journal_entries', 'journal_items.journal_entry_id', '=', 'journal_entries.id')
                ->where('journal_entries.status', 'posted')
                ->where('journal_items.account_id', $currentYearAcc->id)
                ->whereDate('journal_entries.date', '<=', "{$year}-12-31");

            if ($branchId) {
                $q->where('journal_entries.branch_id', $branchId);
            }

            $sums = $q->select(
                \Illuminate\Support\Facades\DB::raw('SUM(journal_items.debit) as total_debit'),
                \Illuminate\Support\Facades\DB::raw('SUM(journal_items.credit) as total_credit')
            )->first();

            $currentBalance = (float) (($sums->total_credit ?? 0) - ($sums->total_debit ?? 0));
        }

        return [
            'year'            => $year,
            'is_closed'       => $journal !== null,
            'journal'         => $journal,
            'current_balance' => $currentBalance,
            'account_current' => $currentYearAcc,
            'account_retained'=> $retainedAcc,
        ];
    }

    public function executeYearEndClosingAction(): void
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.monthly_closing.execute'), 403);
        $info = $this->period_info;
        $year = $info['year'];
        $branchId = $info['branch_id'];

        try {
            $journal = (new \App\Actions\Accounting\ExecuteYearEndClosing())->execute(
                year: $year,
                branchId: $branchId,
                userId: Auth::id(),
                notes: "Tutup Buku Akhir Tahun {$year} oleh " . (Auth::user()?->name ?? 'Admin')
            );

            if ($journal) {
                Notification::make()
                    ->title('Tutup Buku Tahunan Berhasil')
                    ->body("Laba Tahun Berjalan tahun {$year} berhasil dipindahkan ke Laba Ditahan (Jurnal Penutup #{$journal->entry_no}).")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Informasi Tutup Buku Tahunan')
                    ->body("Tidak ada saldo Laba Tahun Berjalan pada tahun {$year} yang perlu dipindahkan.")
                    ->info()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal Tutup Buku Tahunan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
