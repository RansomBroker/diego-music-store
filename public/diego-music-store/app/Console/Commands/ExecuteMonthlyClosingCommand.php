<?php

namespace App\Console\Commands;

use App\Actions\Accounting\ExecuteMonthlyClosing;
use App\Models\Branch;
use App\Models\MonthlyClosing;
use Exception;
use Illuminate\Console\Command;

class ExecuteMonthlyClosingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:monthly-closing {--year= : Tahun buku (default: tahun bulan sebelumnya)} {--month= : Bulan 1-12 (default: bulan sebelumnya)} {--branch= : ID Cabang tertentu (opsional, default semua cabang aktif)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Eksekusi Tutup Buku Bulanan otomatis per cabang: memindahkan Laba/Rugi Bersih periode ke Laba Tahun Berjalan (311301001)';

    /**
     * Execute the console command.
     */
    public function handle(ExecuteMonthlyClosing $action): int
    {
        $prevMonth = now()->subMonthNoOverflow();
        $year = (int) ($this->option('year') ?: $prevMonth->format('Y'));
        $month = (int) ($this->option('month') ?: $prevMonth->format('m'));
        $periodKey = sprintf('%04d-%02d', $year, $month);
        $branchOption = $this->option('branch');

        $branches = $branchOption
            ? Branch::whereKey((int) $branchOption)->get()
            : Branch::where('is_active', true)->orderBy('id')->get();

        if ($branches->isEmpty()) {
            $this->warn('Tidak ada cabang aktif yang ditemukan untuk tutup buku bulanan.');
            return Command::SUCCESS;
        }

        $this->info("Menjalankan Tutup Buku Bulanan otomatis periode {$periodKey} untuk {$branches->count()} cabang...");

        $failed = false;

        foreach ($branches as $branch) {
            $alreadyClosed = MonthlyClosing::where('period_key', $periodKey)
                ->where('branch_id', $branch->id)
                ->where('status', 'closed')
                ->exists();

            if ($alreadyClosed) {
                $this->comment("i Cabang [{$branch->id}] {$branch->name}: periode {$periodKey} sudah ditutup sebelumnya (skip).");
                continue;
            }

            try {
                $closing = $action->execute(
                    year: $year,
                    month: $month,
                    branchId: $branch->id,
                    userId: null,
                    notes: "Tutup Buku Bulanan Otomatis Periode {$periodKey} ({$branch->name}) ke Laba Tahun Berjalan (311301001)"
                );

                $this->info("✓ Cabang [{$branch->id}] {$branch->name}: ditutup (Jurnal #{$closing->closingJournal?->entry_no}, Net: {$closing->net_income}).");
            } catch (Exception $e) {
                $this->error("✗ Cabang [{$branch->id}] {$branch->name}: gagal - " . $e->getMessage());
                $failed = true;
            }
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}

