<?php

namespace App\Actions\OwnerDashboard;

use App\Helpers\CashSessionHelper;
use App\Helpers\OwnerDashboardHelper;
use App\Helpers\SaleHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\CashTransaction;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\PurchaseTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesCommissionLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GetOwnerDashboardData
{
    /**
     * Execute aggregating owner dashboard metrics and charts.
     */
    public function execute(array $filters = []): array
    {
        $dateFrom        = !empty($filters['dateFrom']) ? Carbon::parse($filters['dateFrom'])->startOfDay() : now()->startOfMonth()->startOfDay();
        $dateTo          = !empty($filters['dateTo']) ? Carbon::parse($filters['dateTo'])->endOfDay() : now()->endOfDay();
        $branchId        = !empty($filters['branchId']) ? (int) $filters['branchId'] : null;
        $productCategory = !empty($filters['productCategory']) ? trim($filters['productCategory']) : null;
        $saleCategory    = !empty($filters['saleCategory']) ? trim($filters['saleCategory']) : null;

        // Base Sale Query
        $salesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereDate('invoice_date', '>=', $dateFrom->format('Y-m-d'))
            ->whereDate('invoice_date', '<=', $dateTo->format('Y-m-d'));

        if ($branchId) {
            $salesQuery->where('branch_id', $branchId);
        }
        if ($saleCategory) {
            $salesQuery->where('sale_category', $saleCategory);
        }
        if ($productCategory) {
            $salesQuery->whereHas('items.variant.product', fn($q) => $q->where('category', $productCategory));
        }

        $sales = $salesQuery->with(['items.variant.product', 'customer', 'branch', 'salesRep'])->get();

        // 1. Ringkasan Keuangan
        $financialSummary = $this->getFinancialSummary($sales, $dateFrom, $dateTo, $branchId, $productCategory, $saleCategory);

        // 2. Grafik Penjualan dan Pembelian
        $salesVsPurchasesChart = $this->getSalesVsPurchasesChart($dateFrom, $dateTo, $branchId);

        // 3. Grafik Turn Over Stok
        $stockTurnoverChart = $this->getStockTurnoverChart($sales, $branchId, $productCategory);

        // 4. Grafik Pareto 80/20 (Produk & Pelanggan)
        $paretoChart = $this->getParetoChart($sales);

        // 5. Grafik Tren Penjualan Bulanan & Prediksi
        $monthlyTrendChart = $this->getMonthlyTrendChart($branchId, $productCategory);

        // 6. Grafik Penjualan Per-Kategori
        $categoryChart = $this->getSalesByCategoryChart($sales);

        // 7. Grafik Penjualan Per-Cabang
        $branchChart = $this->getSalesByBranchChart($dateFrom, $dateTo, $saleCategory, $productCategory);

        // 8. Grafik Monthly Report (Daily Peak/Low Traffic)
        $dailyTrafficChart = $this->getDailyTrafficChart($sales, $dateFrom, $dateTo);

        // 9. Grafik Waktu Pengunjung (Hourly Traffic Jam)
        $hourlyTrafficChart = $this->getHourlyTrafficChart($sales);

        // 10. Grafik Performa Sales (Khusus Staf Sales) & Grafik Absensi Seluruh Staf
        $salesPerformanceChart = $this->getSalesPerformanceChart($sales, $dateFrom, $dateTo, $branchId);
        $staffAttendanceChart  = $this->getStaffAttendanceChart($dateFrom, $dateTo, $branchId);

        return [
            'filters' => [
                'dateFrom'        => $dateFrom->format('Y-m-d'),
                'dateTo'          => $dateTo->format('Y-m-d'),
                'branchId'        => $branchId,
                'productCategory' => $productCategory,
                'saleCategory'    => $saleCategory,
            ],
            'financialSummary'      => $financialSummary,
            'salesVsPurchasesChart' => $salesVsPurchasesChart,
            'stockTurnoverChart'    => $stockTurnoverChart,
            'paretoChart'           => $paretoChart,
            'monthlyTrendChart'     => $monthlyTrendChart,
            'categoryChart'         => $categoryChart,
            'branchChart'           => $branchChart,
            'dailyTrafficChart'     => $dailyTrafficChart,
            'hourlyTrafficChart'    => $hourlyTrafficChart,
            'salesPerformanceChart' => $salesPerformanceChart,
            'staffAttendanceChart'  => $staffAttendanceChart,
        ];
    }

    /**
     * 1. Calculate Financial Summary totals.
     */
    private function getFinancialSummary(
        $sales,
        Carbon $dateFrom,
        Carbon $dateTo,
        ?int $branchId,
        ?string $productCategory = null,
        ?string $saleCategory = null
    ): array {
        $totalSales = (float) $sales->sum('grand_total');
        $today = now()->toDateString();

        // Total Penjualan Harian (Hari Ini)
        $dailySalesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereDate('invoice_date', $today);
        if ($branchId) {
            $dailySalesQuery->where('branch_id', $branchId);
        }
        if ($saleCategory) {
            $dailySalesQuery->where('sale_category', $saleCategory);
        }
        if ($productCategory) {
            $dailySalesQuery->whereHas('items.variant.product', fn ($q) => $q->where('category', $productCategory));
        }
        $totalPenjualanHarian = (float) $dailySalesQuery->sum('grand_total');

        // Total Expenses (Periode Filter)
        $expenseQuery = CashTransaction::query()
            ->whereIn('type', ['out', 'outflow', 'cash_out', 'expense'])
            ->where(function ($q) {
                $q->where('status', 'posted')->orWhereNull('status');
            })
            ->where(function ($q) use ($dateFrom, $dateTo) {
                $q->where(function ($sub) use ($dateFrom, $dateTo) {
                    $sub->whereDate('transaction_date', '>=', $dateFrom->format('Y-m-d'))
                        ->whereDate('transaction_date', '<=', $dateTo->format('Y-m-d'));
                })->orWhere(function ($sub) use ($dateFrom, $dateTo) {
                    $sub->whereNull('transaction_date')
                        ->whereDate('created_at', '>=', $dateFrom->format('Y-m-d'))
                        ->whereDate('created_at', '<=', $dateTo->format('Y-m-d'));
                });
            });
        if ($branchId) {
            $expenseQuery->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereHas('cashSession', fn ($sq) => $sq->where('branch_id', $branchId));
            });
        }
        $totalExpenses = (float) $expenseQuery->sum('amount');

        // Total Pengeluaran Harian (Hari Ini)
        $dailyExpenseQuery = CashTransaction::query()
            ->whereIn('type', ['out', 'outflow', 'cash_out', 'expense'])
            ->where(function ($q) {
                $q->where('status', 'posted')->orWhereNull('status');
            })
            ->where(function ($q) use ($today) {
                $q->whereDate('transaction_date', $today)
                    ->orWhere(function ($sub) use ($today) {
                        $sub->whereNull('transaction_date')
                            ->whereDate('created_at', $today);
                    });
            });
        if ($branchId) {
            $dailyExpenseQuery->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereHas('cashSession', fn ($sq) => $sq->where('branch_id', $branchId));
            });
        }
        $totalPengeluaranHarian = (float) $dailyExpenseQuery->sum('amount');

        // Saldo Kas Laci Terkini (Sesi Kasir Aktif, atau fallback ke sesi terakhir yang ditutup per cabang)
        $targetBranchIds = $branchId
            ? [$branchId]
            : Branch::where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $saldoKasLaci = 0.0;
        $activeSessionsCount = 0;
        $latestClosedSessionsCount = 0;
        $latestClosedAt = null;

        foreach ($targetBranchIds as $targetBranchId) {
            $branchOpenSessions = CashSession::query()
                ->where('branch_id', $targetBranchId)
                ->where('status', 'open')
                ->get();

            if ($branchOpenSessions->isNotEmpty()) {
                $activeSessionsCount += $branchOpenSessions->count();
                foreach ($branchOpenSessions as $session) {
                    $cashSales = SaleHelper::getSessionCashSalesSum($session);
                    $cashTotals = CashSessionHelper::getSessionCashTotals($session);
                    $saldoKasLaci += ((float) $session->opening_cash + (float) $cashSales + (float) $cashTotals['cash_in'] - (float) $cashTotals['total_out']);
                }
            } else {
                $lastClosed = CashSession::query()
                    ->where('branch_id', $targetBranchId)
                    ->where('status', 'closed')
                    ->orderByDesc('closed_at')
                    ->orderByDesc('id')
                    ->first();

                if ($lastClosed) {
                    $latestClosedSessionsCount++;
                    $saldoKasLaci += (float) ($lastClosed->actual_cash ?? $lastClosed->expected_cash ?? 0);
                    $closedAt = $lastClosed->closed_at ? Carbon::parse($lastClosed->closed_at) : null;
                    if ($closedAt && (! $latestClosedAt || $closedAt->gt($latestClosedAt))) {
                        $latestClosedAt = $closedAt;
                    }
                }
            }
        }

        // Accounts Payable (Unpaid credit & consignment purchases)
        $purchaseQuery = PurchaseTransaction::query()
            ->whereIn('purchase_type', [PurchaseTransaction::TYPE_KREDIT, PurchaseTransaction::TYPE_KONSINYASI])
            ->whereIn('status', ['posted', 'completed', 'approved']);
        if ($branchId) {
            $purchaseQuery->where('branch_id', $branchId);
        }
        $purchases = $purchaseQuery->get();
        $totalHutang = 0.0;
        foreach ($purchases as $purch) {
            $totalHutang += $purch->getRemainingUnpaidAmount();
        }

        // Cash & Bank Balance
        $accounts = \App\Helpers\AccountHelper::cashAndBankQuery($branchId)->get();

        $saldoKasBank = 0.0;
        foreach ($accounts as $acc) {
            $saldoKasBank += (float) $acc->balance;
        }

        return [
            'total_penjualan'            => $totalSales,
            'total_pengeluaran'          => $totalExpenses,
            'total_hutang'               => $totalHutang,
            'saldo_kas_bank'             => $saldoKasBank,
            'laba_kotor_est'             => $this->calculateGrossProfit($sales),
            'total_penjualan_harian'     => $totalPenjualanHarian,
            'total_pengeluaran_harian'   => $totalPengeluaranHarian,
            'saldo_kas_laci'               => $saldoKasLaci,
            'active_cash_sessions_count'   => $activeSessionsCount,
            'latest_closed_sessions_count' => $latestClosedSessionsCount,
            'latest_closed_session_at'     => $latestClosedAt ? $latestClosedAt->format('d M Y H:i') : null,
        ];
    }

    private function calculateGrossProfit($sales): float
    {
        $profit = 0.0;
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $variant = $item->variant;
                $lineTotal = (float) ($item->total_price ?? (($item->unit_price * $item->quantity) - ($item->discount_amount ?? 0)));
                if ((int) ($item->cogs_total ?? 0) > 0) {
                    $cogs = (float) $item->cogs_total;
                } elseif ($variant && ! $variant->product?->isService()) {
                    $hpp = (float) ($variant->hppForBranch($sale->branch_id) ?: $variant->costPriceForBranch($sale->branch_id) ?: 0);
                    $cogs = $hpp * $item->quantity;
                } else {
                    $cogs = 0.0;
                }
                $profit += ($lineTotal - $cogs);
            }
        }
        return (float) max(0, $profit);
    }

    /**
     * 2. Sales vs Purchases comparison chart.
     */
    private function getSalesVsPurchasesChart(Carbon $dateFrom, Carbon $dateTo, ?int $branchId): array
    {
        $months = [];
        $salesData = [];
        $purchasesData = [];

        $isSingleYear = $dateFrom->year === $dateTo->year;

        if ($isSingleYear) {
            $current = $dateTo->copy()->startOfYear();
            $end = $dateTo->copy()->endOfYear();
            $periodLabel = 'Tahun ' . $dateTo->year;
        } else {
            $current = $dateFrom->copy()->startOfMonth();
            $end = $dateTo->copy()->endOfMonth();
            $periodLabel = $current->translatedFormat('M Y') . ' - ' . $end->translatedFormat('M Y');
        }

        while ($current->lte($end)) {
            $monthLabel = $isSingleYear
                ? $current->translatedFormat('M')
                : $current->translatedFormat('M Y');
            $months[] = $monthLabel;

            // Monthly sales sum
            $sQuery = Sale::where('status', 'completed')
                ->whereYear('invoice_date', $current->year)
                ->whereMonth('invoice_date', $current->month);
            if ($branchId) {
                $sQuery->where('branch_id', $branchId);
            }
            $salesData[] = (float) $sQuery->sum('grand_total');

            // Monthly purchase sum
            $pQuery = PurchaseTransaction::whereIn('status', ['posted', 'completed'])
                ->whereYear('transaction_date', $current->year)
                ->whereMonth('transaction_date', $current->month);
            if ($branchId) {
                $pQuery->where('branch_id', $branchId);
            }
            $purchasesData[] = (float) $pQuery->sum('grand_total');

            $current->addMonth();
        }

        return [
            'period_label' => $periodLabel,
            'labels'       => $months,
            'sales'        => $salesData,
            'purchases'    => $purchasesData,
        ];
    }

    /**
     * 3. Stock Turnover Chart by Category.
     */
    private function getStockTurnoverChart($sales, ?int $branchId, ?string $productCategory): array
    {
        $cogsByCategory = [];
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $cat = $item->variant?->product?->category ?: 'Umum';
                if ($productCategory && strtolower($cat) !== strtolower($productCategory)) {
                    continue;
                }
                if ((int) ($item->cogs_total ?? 0) > 0) {
                    $itemCogs = (float) $item->cogs_total;
                } elseif ($item->variant && ! $item->variant->product?->isService()) {
                    $hpp = (float) ($item->variant->hppForBranch($sale->branch_id) ?: $item->variant->costPriceForBranch($sale->branch_id) ?: 0);
                    $itemCogs = $hpp * $item->quantity;
                } else {
                    $itemCogs = 0.0;
                }
                $cogsByCategory[$cat] = ($cogsByCategory[$cat] ?? 0) + $itemCogs;
            }
        }

        // Compute Stock Value by Category
        $stockQuery = ProductBranchStock::with(['productVariant.product']);
        if ($branchId) {
            $stockQuery->where('branch_id', $branchId);
        }
        $stocks = $stockQuery->get();

        $stockValueByCategory = [];
        foreach ($stocks as $st) {
            $variant = $st->productVariant ?? $st->variant;
            if (! $variant?->product || $variant->product->isNonInventory()) {
                continue;
            }
            $cat = $variant->product->category ?: 'Umum';
            $stockValueByCategory[$cat] = ($stockValueByCategory[$cat] ?? 0) + (float) $variant->fifoValuationForBranch((int) $st->branch_id);
        }

        $allCategories = array_unique(array_merge(array_keys($cogsByCategory), array_keys($stockValueByCategory)));
        sort($allCategories);

        $turnoverRatios = [];
        $speedLabels = [];

        foreach ($allCategories as $cat) {
            $cogs = $cogsByCategory[$cat] ?? 0.0;
            $stockVal = $stockValueByCategory[$cat] ?? 0.0;
            $ratio = OwnerDashboardHelper::calculateStockTurnoverRatio($cogs, $stockVal);
            $turnoverRatios[] = $ratio;

            if ($ratio >= 3.0) {
                $speed = 'Cepat (High Turn)';
            } elseif ($ratio >= 1.0) {
                $speed = 'Sedang (Medium Turn)';
            } else {
                $speed = 'Lambat (Low Turn)';
            }
            $speedLabels[] = $speed;
        }

        return [
            'labels'         => $allCategories,
            'turnover_ratios' => $turnoverRatios,
            'speed_labels'   => $speedLabels,
        ];
    }

    /**
     * 4. Pareto 80/20 Chart for Products & Customers.
     */
    private function getParetoChart($sales): array
    {
        // Pareto Products by Profit & Revenue
        $productStats = [];
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $pName = $item->variant?->product?->name ?? 'Produk Unnamed';
                $lineTotal = (float) ($item->total_price ?? (($item->unit_price * $item->quantity) - ($item->discount_amount ?? 0)));
                if ((int) ($item->cogs_total ?? 0) > 0) {
                    $cogs = (float) $item->cogs_total;
                } elseif ($item->variant && ! $item->variant->product?->isService()) {
                    $hpp = (float) ($item->variant->hppForBranch($sale->branch_id) ?: $item->variant->costPriceForBranch($sale->branch_id) ?: 0);
                    $cogs = $hpp * $item->quantity;
                } else {
                    $cogs = 0.0;
                }
                $profit = $lineTotal - $cogs;

                if (!isset($productStats[$pName])) {
                    $productStats[$pName] = [
                        'name'        => $pName,
                        'total_value' => 0.0,
                        'total_profit' => 0.0,
                        'total_qty'   => 0,
                    ];
                }
                $productStats[$pName]['total_value'] += $lineTotal;
                $productStats[$pName]['total_profit'] += $profit;
                $productStats[$pName]['total_qty'] += $item->quantity;
            }
        }
        $paretoProducts = OwnerDashboardHelper::calculatePareto(array_values($productStats), 'total_value');

        // Pareto Customers
        $customerStats = [];
        foreach ($sales as $sale) {
            $cName = $sale->customer?->name ?? 'Pelanggan Umum (Walk-in)';
            if (!isset($customerStats[$cName])) {
                $customerStats[$cName] = [
                    'name'        => $cName,
                    'total_value' => 0.0,
                ];
            }
            $customerStats[$cName]['total_value'] += $sale->grand_total;
        }
        $paretoCustomers = OwnerDashboardHelper::calculatePareto(array_values($customerStats), 'total_value');

        return [
            'products'  => $paretoProducts,
            'customers' => $paretoCustomers,
        ];
    }

    /**
     * 5. Monthly Sales Trend Chart & Forecast next month.
     */
    private function getMonthlyTrendChart(?int $branchId, ?string $productCategory): array
    {
        $labels = [];
        $actualData = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthLabel = $date->translatedFormat('M Y');
            $labels[] = $monthLabel;

            $query = Sale::where('status', 'completed')
                ->whereYear('invoice_date', $date->year)
                ->whereMonth('invoice_date', $date->month);

            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
            if ($productCategory) {
                $query->whereHas('items.variant.product', fn($q) => $q->where('category', $productCategory));
            }

            $actualData[] = (float) $query->sum('grand_total');
        }

        // Forecast next month
        $predictedNextMonth = OwnerDashboardHelper::predictNextPeriodLinear($actualData);
        $nextMonthLabel = now()->addMonth()->translatedFormat('M Y') . ' (Prediksi)';

        $forecastLabels = array_merge($labels, [$nextMonthLabel]);
        $forecastData = array_merge($actualData, [$predictedNextMonth]);

        return [
            'labels'             => $labels,
            'actual'             => $actualData,
            'forecast_labels'    => $forecastLabels,
            'forecast_data'      => $forecastData,
            'predicted_next_val' => $predictedNextMonth,
        ];
    }

    /**
     * 6. Sales & Profit by Category Chart.
     */
    private function getSalesByCategoryChart($sales): array
    {
        $catData = [];
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $cat = $item->variant?->product?->category ?: 'Umum';
                $lineTotal = (float) ($item->total_price ?? (($item->unit_price * $item->quantity) - ($item->discount_amount ?? 0)));
                if ((int) ($item->cogs_total ?? 0) > 0) {
                    $cogs = (float) $item->cogs_total;
                } elseif ($item->variant && ! $item->variant->product?->isService()) {
                    $hpp = (float) ($item->variant->hppForBranch($sale->branch_id) ?: $item->variant->costPriceForBranch($sale->branch_id) ?: 0);
                    $cogs = $hpp * $item->quantity;
                } else {
                    $cogs = 0.0;
                }
                $profit = $lineTotal - $cogs;

                if (!isset($catData[$cat])) {
                    $catData[$cat] = [
                        'revenue' => 0.0,
                        'profit'  => 0.0,
                    ];
                }
                $catData[$cat]['revenue'] += $lineTotal;
                $catData[$cat]['profit'] += $profit;
            }
        }

        // Urutkan dari omzet terbesar ke terkecil, ambil Top 10 + agregasi 'Lainnya'
        uasort($catData, fn (array $a, array $b) => $b['revenue'] <=> $a['revenue']);

        if (count($catData) > 10) {
            $top10 = array_slice($catData, 0, 10, true);
            $rest = array_slice($catData, 10, null, true);
            $top10['Lainnya'] = [
                'revenue' => array_sum(array_column($rest, 'revenue')),
                'profit'  => array_sum(array_column($rest, 'profit')),
            ];
            $catData = $top10;
        }

        $revenues = array_column($catData, 'revenue');

        return [
            'labels'        => array_keys($catData),
            'revenues'      => $revenues,
            'profits'       => array_column($catData, 'profit'),
            'total_revenue' => array_sum($revenues),
        ];
    }

    /**
     * 7. Sales & Profit by Branch Chart.
     */
    private function getSalesByBranchChart(Carbon $dateFrom, Carbon $dateTo, ?string $saleCategory, ?string $productCategory): array
    {
        $branches = Branch::where('is_active', true)->get();
        $labels = [];
        $revenues = [];
        $profits = [];

        foreach ($branches as $branch) {
            $bQuery = Sale::where('status', 'completed')
                ->where('branch_id', $branch->id)
                ->whereBetween('invoice_date', [$dateFrom->format('Y-m-d'), $dateTo->format('Y-m-d')]);

            if ($saleCategory) {
                $bQuery->where('sale_category', $saleCategory);
            }
            if ($productCategory) {
                $bQuery->whereHas('items.variant.product', fn($q) => $q->where('category', $productCategory));
            }

            $bSales = $bQuery->with('items.variant')->get();
            $rev = (float) $bSales->sum('grand_total');
            $prof = $this->calculateGrossProfit($bSales);

            $labels[]   = $branch->name;
            $revenues[] = $rev;
            $profits[]  = $prof;
        }

        return [
            'labels'   => $labels,
            'revenues' => $revenues,
            'profits'  => $profits,
        ];
    }

    /**
     * 8. Daily Visitor Traffic Chart (Low & Peak).
     */
    private function getDailyTrafficChart($sales, Carbon $dateFrom, Carbon $dateTo): array
    {
        $dailyCounts = [];
        $dailyTotals = [];

        $current = $dateFrom->copy();
        while ($current->lte($dateTo)) {
            $dayKey = $current->format('d M');
            $dailyCounts[$dayKey] = 0;
            $dailyTotals[$dayKey] = 0.0;
            $current->addDay();
        }

        foreach ($sales as $sale) {
            $dayKey = Carbon::parse($sale->invoice_date)->format('d M');
            if (isset($dailyCounts[$dayKey])) {
                $dailyCounts[$dayKey]++;
                $dailyTotals[$dayKey] += $sale->grand_total;
            }
        }

        $peakDay = !empty($dailyCounts) ? array_search(max($dailyCounts), $dailyCounts) : '-';
        $lowDay  = !empty($dailyCounts) ? array_search(min($dailyCounts), $dailyCounts) : '-';

        return [
            'labels'       => array_keys($dailyCounts),
            'counts'       => array_values($dailyCounts),
            'totals'       => array_values($dailyTotals),
            'peak_day'     => $peakDay,
            'peak_count'   => !empty($dailyCounts) ? max($dailyCounts) : 0,
            'low_day'      => $lowDay,
            'low_count'    => !empty($dailyCounts) ? min($dailyCounts) : 0,
        ];
    }

    /**
     * 9. Hourly Visitor Traffic Jam Chart.
     */
    private function getHourlyTrafficChart($sales): array
    {
        $hours = [];
        for ($h = 8; $h <= 21; $h++) {
            $hours[sprintf('%02d:00', $h)] = 0;
        }

        foreach ($sales as $sale) {
            $hourKey = sprintf('%02d:00', Carbon::parse($sale->created_at)->hour);
            if (isset($hours[$hourKey])) {
                $hours[$hourKey]++;
            }
        }

        $busyHour = !empty($hours) ? array_search(max($hours), $hours) : '-';

        return [
            'labels'    => array_keys($hours),
            'counts'    => array_values($hours),
            'busy_hour' => $busyHour,
            'busy_count' => !empty($hours) ? max($hours) : 0,
        ];
    }

    /**
     * 10. Sales Employee Performance Chart (strictly sales staff only).
     */
    private function getSalesPerformanceChart($sales, Carbon $dateFrom, Carbon $dateTo, ?int $branchId): array
    {
        $allStaff = Employee::with(['user.roles', 'commissionSchemes'])
            ->where('is_active', true)
            ->withActiveUser(excludeOwners: true)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $salesQueueUserIds = \App\Models\SalesQueueMember::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $labels = [];
        $achievedSales = [];
        $targetSales   = [];

        foreach ($allStaff as $emp) {
            $empSales = (float) SalesCommissionLog::where('employee_id', $emp->id)
                ->whereBetween('date', [$dateFrom->format('Y-m-d'), $dateTo->format('Y-m-d')])
                ->sum('sale_amount');

            if ($empSales <= 0 && $emp->user_id) {
                $empSales = (float) $sales->where('sales_rep_id', $emp->user_id)->sum('grand_total');
            }

            $hasSalesRole = $emp->user && $emp->user->roles->contains(
                fn ($r) => str_contains(strtolower((string) $r->name), 'sales')
            );
            $inSalesQueue = $emp->user_id && in_array((int) $emp->user_id, $salesQueueUserIds, true);
            $hasCommissionScheme = $emp->commissionSchemes->isNotEmpty();

            if (! $hasSalesRole && ! $inSalesQueue && ! $hasCommissionScheme && $empSales <= 0) {
                continue;
            }

            $labels[]        = $emp->name;
            $achievedSales[] = $empSales;
            $targetSales[]   = 25000000.0;
        }

        return [
            'labels'         => $labels,
            'achieved_sales' => $achievedSales,
            'target_sales'   => $targetSales,
        ];
    }

    /**
     * 11. Staff Attendance Percentage Chart (all active staff in branch: sales & non-sales).
     */
    private function getStaffAttendanceChart(Carbon $dateFrom, Carbon $dateTo, ?int $branchId): array
    {
        $allStaff = Employee::with(['user'])
            ->where('is_active', true)
            ->withActiveUser(excludeOwners: true)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $totalDaysInPeriod = max(1, (int) $dateFrom->diffInDays($dateTo) + 1);

        $labels = [];
        $attendancePercents = [];
        $hadirCounts = [];
        $lateCounts = [];
        $leaveCounts = [];

        foreach ($allStaff as $emp) {
            $records = EmployeeAttendance::where('employee_id', $emp->id)
                ->whereDate('date', '>=', $dateFrom->format('Y-m-d'))
                ->whereDate('date', '<=', $dateTo->format('Y-m-d'))
                ->get(['status', 'late_minutes']);

            $hadir = $records->filter(fn ($r) => in_array(strtolower((string) $r->status), ['hadir', 'present', 'terlambat', 'late'], true))->count();
            $late  = $records->filter(fn ($r) => (int) ($r->late_minutes ?? 0) > 0 || in_array(strtolower((string) $r->status), ['terlambat', 'late'], true))->count();
            $leave = $records->filter(fn ($r) => in_array(strtolower((string) $r->status), ['izin', 'sakit', 'off_day', 'cuti', 'leave'], true))->count();

            $attPercent = min(100.0, round(($hadir / $totalDaysInPeriod) * 100, 1));

            $labels[]             = $emp->name;
            $attendancePercents[] = $attPercent;
            $hadirCounts[]        = $hadir;
            $lateCounts[]         = $late;
            $leaveCounts[]        = $leave;
        }

        return [
            'labels'              => $labels,
            'attendance_percents' => $attendancePercents,
            'hadir_counts'        => $hadirCounts,
            'late_counts'         => $lateCounts,
            'leave_counts'        => $leaveCounts,
            'total_days'          => $totalDaysInPeriod,
        ];
    }
}
