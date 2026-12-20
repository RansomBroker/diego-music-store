<?php

namespace App\Actions\Commission;

use App\Models\SalesCommissionLog;
use Illuminate\Support\Facades\DB;

class RecalculateCommissionRecap
{
    /**
     * Recalculate sales commission logs for a given period (YYYY-MM) using currently active schemes.
     *
     * @param  string  $yearMonth  Format: YYYY-MM
     * @param  int|null  $branchId
     * @param  int|null  $employeeId
     * @param  bool  $includeApproved
     * @return array{recalculated_count: int, zeroed_count: int, skipped_count: int, previous_total: float, new_total: float}
     */
    public function execute(
        string $yearMonth,
        ?int $branchId = null,
        ?int $employeeId = null,
        bool $includeApproved = false
    ): array {
        return DB::transaction(function () use ($yearMonth, $branchId, $employeeId, $includeApproved) {
            $parts = explode('-', $yearMonth);
            $year = (int) ($parts[0] ?? now()->year);
            $month = (int) ($parts[1] ?? now()->month);

            $statuses = $includeApproved ? ['pending', 'approved'] : ['pending'];

            $query = SalesCommissionLog::with(['sale.items.variant', 'employee'])
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->whereIn('status', $statuses);

            if ($branchId) {
                $query->whereHas('employee', fn ($q) => $q->where('branch_id', $branchId));
            }

            if ($employeeId) {
                $query->where('employee_id', $employeeId);
            }

            $logs = $query->get();
            $previousTotal = (float) $logs->sum('commission_amount');

            $recalculatedCount = 0;
            $zeroedCount = 0;
            $skippedCount = 0;
            $newTotal = 0.0;

            $calculator = app(CalculateSaleCommission::class);

            foreach ($logs as $log) {
                if (! $log->sale || ! $log->employee) {
                    $skippedCount++;
                    $newTotal += (float) $log->commission_amount;
                    continue;
                }

                $originalStatus = $log->status;
                $originalApprovedBy = $log->approved_by;

                $updatedLog = $calculator->execute($log->sale, $log->employee, null, false);

                if (! $updatedLog) {
                    $log->update([
                        'commission_scheme_id' => null,
                        'commission_amount' => 0,
                        'notes' => "Hitung ulang: tidak ada skema aktif ({$yearMonth})",
                    ]);
                    $zeroedCount++;
                    continue;
                }

                if ($includeApproved && $originalStatus === 'approved') {
                    $updatedLog->update([
                        'status' => 'approved',
                        'approved_by' => $originalApprovedBy,
                    ]);
                }

                $recalculatedCount++;
                $newTotal += (float) $updatedLog->commission_amount;
            }

            return [
                'recalculated_count' => $recalculatedCount,
                'zeroed_count' => $zeroedCount,
                'skipped_count' => $skippedCount,
                'previous_total' => $previousTotal,
                'new_total' => $newTotal,
            ];
        });
    }
}

