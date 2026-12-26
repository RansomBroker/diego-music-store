<?php

namespace App\Actions\Commission;

use App\Models\CommissionScheme;
use App\Models\Employee;
use App\Models\Sale;
use App\Models\SalesCommissionLog;
use Illuminate\Support\Facades\DB;

class CalculateSaleCommission
{
    /**
     * Execute action to calculate and log commission for a sales transaction.
     *
     * @param  Sale  $sale
     * @param  Employee  $employee
     * @param  CommissionScheme|null  $schemeOverride
     * @param  bool  $syncMonthlyPendingLogs
     * @return SalesCommissionLog|null
     */
    public function execute(
        Sale $sale,
        Employee $employee,
        ?CommissionScheme $schemeOverride = null,
        bool $syncMonthlyPendingLogs = true
    ): ?SalesCommissionLog {
        if ($sale->is_operational_only) {
            return null;
        }

        return DB::transaction(function () use ($sale, $employee, $schemeOverride, $syncMonthlyPendingLogs) {
            $scheme = $schemeOverride;

            if (!$scheme) {
                // 1. Try finding employee-specific scheme first (many-to-many or single employee_id)
                $scheme = CommissionScheme::where('is_active', true)
                    ->where(fn ($q) => $q->where('applies_to', '!=', 'product')->orWhereNull('applies_to'))
                    ->where(function ($query) use ($sale) {
                        $query->whereNull('branch_id')
                            ->orWhere('branch_id', $sale->branch_id);
                    })
                    ->where(function ($q) use ($employee) {
                        $q->whereHas('employees', function ($sub) use ($employee) {
                            $sub->where('employees.id', $employee->id);
                        })->orWhere('employee_id', $employee->id);
                    })
                    ->orderBy('id', 'desc')
                    ->first();

                // 2. Fallback to branch-level or global active scheme
                if (!$scheme) {
                    $scheme = CommissionScheme::where('is_active', true)
                        ->where(fn ($q) => $q->where('applies_to', '!=', 'product')->orWhereNull('applies_to'))
                        ->whereNull('employee_id')
                        ->whereDoesntHave('employees')
                        ->where(function ($query) use ($sale) {
                            $query->whereNull('branch_id')
                                ->orWhere('branch_id', $sale->branch_id);
                        })
                        ->orderBy('id', 'desc')
                        ->first();
                }
            }

            if (!$scheme) {
                return null;
            }

            $saleAmount = (float) $sale->grand_total;
            $dateObj = $sale->invoice_date
                ? \Illuminate\Support\Carbon::parse($sale->invoice_date)
                : ($sale->created_at ? \Illuminate\Support\Carbon::parse($sale->created_at) : now());
            $date = $dateObj->format('Y-m-d');
            $year = (int) $dateObj->year;
            $month = (int) $dateObj->month;

            // Compute monthly sales total for this employee in this branch & month
            $monthlySales = 0.0;
            if ($employee->user_id) {
                $monthlySales = (float) Sale::where('status', 'completed')
                    ->where('is_operational_only', false)
                    ->when($sale->branch_id, fn ($q) => $q->where('branch_id', $sale->branch_id))
                    ->where('sales_rep_id', $employee->user_id)
                    ->whereYear('invoice_date', $year)
                    ->whereMonth('invoice_date', $month)
                    ->sum('grand_total');
            }

            if ($monthlySales <= 0.0) {
                $otherLogsSum = (float) SalesCommissionLog::where('employee_id', $employee->id)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->when($sale->id, fn ($q) => $q->where('sale_id', '!=', $sale->id))
                    ->sum('sale_amount');
                $monthlySales = $otherLogsSum + $saleAmount;
            } elseif ($sale->status === 'completed' && $monthlySales < $saleAmount) {
                $monthlySales = $saleAmount;
            }

            $tierEval = $scheme->resolveTierForMonthlySales($monthlySales);
            $commissionAmount = 0.0;

            if ($tierEval['is_unlocked']) {
                $effectiveRate = (float) $tierEval['effective_rate'];
                if ($scheme->calculation_type === 'percentage') {
                    $commissionAmount = $saleAmount * ($effectiveRate / 100);
                } else {
                    $commissionAmount = $effectiveRate;
                }
            }

            // Check for product-specific focus schemes in sale items
            $sale->loadMissing('items.variant');
            $bonusProductCommission = 0.0;
            $bonusDetails = [];

            foreach ($sale->items as $item) {
                $productId = $item->variant?->product_id;
                if ($productId) {
                    $prodScheme = CommissionScheme::where('is_active', true)
                        ->where('applies_to', 'product')
                        ->where('target_product_id', $productId)
                        ->where(function ($q) use ($sale, $employee) {
                            $q->where(function ($sub) use ($employee) {
                                $sub->where('employee_id', $employee->id)
                                    ->orWhereHas('employees', fn($e) => $e->where('employees.id', $employee->id));
                            })->orWhere(function ($b) use ($sale) {
                                $b->whereNull('employee_id')
                                  ->whereDoesntHave('employees')
                                  ->where(fn($sq) => $sq->whereNull('branch_id')->orWhere('branch_id', $sale->branch_id));
                            });
                        })
                        ->first();

                    if ($prodScheme) {
                        $itemBonus = $prodScheme->calculation_type === 'percentage'
                            ? ((float) $item->total_price) * ((float) $prodScheme->rate / 100)
                            : ((float) $prodScheme->rate) * (int) $item->quantity;

                        $bonusProductCommission += $itemBonus;
                        $bonusDetails[] = "{$prodScheme->name} (+Rp " . number_format($itemBonus, 0, ',', '.') . ")";
                    }
                }
            }

            $commissionAmount += $bonusProductCommission;

            if (! $tierEval['is_unlocked'] && $tierEval['first_tier']) {
                $minTargetFmt = number_format((float) $tierEval['first_tier']['min_monthly_sales'], 0, ',', '.');
                $notes = "Komisi terkunci transaksi {$sale->invoice_number} ({$scheme->name} - target min. Rp {$minTargetFmt} belum tercapai)";
            } elseif ($tierEval['active_tier']) {
                $tierName = $tierEval['active_tier']['name'];
                $tierRate = $tierEval['active_tier']['rate'];
                $notes = "Komisi otomatis transaksi {$sale->invoice_number} ({$scheme->name} - {$tierName}: {$tierRate}%)";
            } else {
                $notes = "Komisi otomatis transaksi {$sale->invoice_number} ({$scheme->name})";
            }

            if (!empty($bonusDetails)) {
                $notes .= " | Bonus Produk Fokus: " . implode(', ', $bonusDetails);
            }

            $log = SalesCommissionLog::updateOrCreate(
                [
                    'sale_id' => $sale->id,
                    'employee_id' => $employee->id,
                ],
                [
                    'commission_scheme_id' => $scheme->id,
                    'date' => $date,
                    'sale_amount' => $saleAmount,
                    'commission_amount' => $commissionAmount,
                    'status' => 'pending',
                    'notes' => $notes,
                ]
            );

            // Auto-sync all other pending logs in the same month/year so tier unlock/upgrade applies once at highest tier
            if ($syncMonthlyPendingLogs && $tierEval['has_tiers']) {
                $otherPendingLogs = SalesCommissionLog::with('sale')
                    ->where('employee_id', $employee->id)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month)
                    ->where('status', 'pending')
                    ->where('id', '!=', $log->id)
                    ->get();

                foreach ($otherPendingLogs as $otherLog) {
                    if ($otherLog->sale) {
                        $this->execute($otherLog->sale, $employee, $scheme, false);
                    }
                }
            }

            return $log;
        });
    }
}
