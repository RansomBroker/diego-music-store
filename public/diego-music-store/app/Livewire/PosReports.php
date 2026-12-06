<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\BranchHelper;
use App\Helpers\ReportHelper;
use App\Models\Branch;
use App\Models\Sale;
use App\Models\SaleCategory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class PosReports extends Component
{
    use WithPagination;

    public string $activeTab = 'sales'; // 'sales', 'ar-aging', 'ar-settlement', 'daily-cash', 'stock-prices'

    // Common Filter States
    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $selectedBranchId = null;
    public array $selectedSaleCategories = [];
    public string $search = '';
    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->resetPage();
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, ['dateFrom', 'dateTo', 'selectedBranchId', 'selectedSaleCategories', 'search', 'activeTab', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function updatedSelectedBranchId($value): void
    {
        $branchId = is_numeric($value) && (int) $value > 0 ? (int) $value : null;
        $this->selectedBranchId = $branchId;
        $this->applyDefaultSaleCategoriesForBranch($branchId);
        $this->resetPage();
    }

    public function mount(): void
    {
        $tab = request()->query('tab');
        if (in_array($tab, ['sales', 'ar-aging', 'ar-settlement', 'daily-cash', 'stock-prices'])) {
            $this->activeTab = $tab;
        }

        // Default date range to current month
        $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
        $this->dateTo   = Carbon::now()->endOfMonth()->toDateString();

        // Lock to current active branch from BranchHelper
        $this->selectedBranchId = BranchHelper::getActiveBranchId();
        $this->applyDefaultSaleCategoriesForBranch($this->selectedBranchId);
    }

    public function applyDefaultSaleCategoriesForBranch(?int $branchId = null): void
    {
        if ($branchId) {
            $this->selectedSaleCategories = SaleCategory::forBranch($branchId)
                ->where('show_in_sales_report_default', true)
                ->orderBy('name')
                ->pluck('name')
                ->values()
                ->all();

            return;
        }

        $branchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->selectedSaleCategories = SaleCategory::query()
            ->when($branchIds !== [], fn ($q) => $q->whereIn('branch_id', $branchIds))
            ->where('show_in_sales_report_default', true)
            ->orderBy('name')
            ->pluck('name')
            ->unique(fn ($v) => mb_strtolower(trim((string) $v)))
            ->values()
            ->all();
    }

    public function resetSaleCategoriesToDefault(): void
    {
        $this->applyDefaultSaleCategoriesForBranch($this->selectedBranchId);
        $this->resetPage();
    }

    public function clearSaleCategories(): void
    {
        $this->selectedSaleCategories = [];
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['sales', 'ar-aging', 'ar-settlement', 'daily-cash', 'stock-prices'])) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function setQuickDateRange(string $range): void
    {
        switch ($range) {
            case 'today':
                $this->dateFrom = Carbon::today()->toDateString();
                $this->dateTo   = Carbon::today()->toDateString();
                break;
            case 'this_week':
                $this->dateFrom = Carbon::now()->startOfWeek()->toDateString();
                $this->dateTo   = Carbon::now()->endOfWeek()->toDateString();
                break;
            case 'this_month':
                $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
                $this->dateTo   = Carbon::now()->endOfMonth()->toDateString();
                break;
            case 'this_year':
                $this->dateFrom = Carbon::now()->startOfYear()->toDateString();
                $this->dateTo   = Carbon::now()->endOfYear()->toDateString();
                break;
        }
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
        $this->dateTo   = Carbon::now()->endOfMonth()->toDateString();
        $this->search   = '';
        $this->applyDefaultSaleCategoriesForBranch($this->selectedBranchId);
        $this->resetPage();
    }

    public function render()
    {
        $branches = BranchHelper::getAllowedBranchesQuery()->where('is_active', true)->get();
        $allowedBranchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();
        $branch = $this->selectedBranchId ? Branch::find($this->selectedBranchId) : null;
        $selectedLogoUrl = ($branch && !empty($branch->logo_path)) ? Storage::url($branch->logo_path) : null;

        // Generate report payload based on active tab
        $reportData = [];
        switch ($this->activeTab) {
            case 'sales':
                $reportData = ReportHelper::getSalesReport([
                    'dateFrom'       => $this->dateFrom,
                    'dateTo'         => $this->dateTo,
                    'branchId'       => $this->selectedBranchId,
                    'branchIds'      => $this->selectedBranchId ? null : $allowedBranchIds,
                    'saleCategories' => $this->selectedSaleCategories,
                    'search'         => $this->search,
                ]);
                break;
            case 'ar-aging':
                $reportData = ReportHelper::getARAgingReport($this->selectedBranchId, $this->search);
                break;
            case 'ar-settlement':
                $reportData = ReportHelper::getARSettlementReport($this->dateFrom, $this->dateTo, $this->selectedBranchId, $this->search);
                break;
            case 'daily-cash':
                $reportData = ReportHelper::getDailyCashReport($this->dateFrom, $this->dateTo, $this->selectedBranchId);
                break;
            case 'stock-prices':
                $reportData = ReportHelper::getStockValuationReport($this->selectedBranchId, $this->search);
                break;
        }

        // Paginate active tab items
        $dataKey = match ($this->activeTab) {
            'sales' => 'sales',
            'ar-aging' => 'items',
            'ar-settlement' => 'settlements',
            'daily-cash' => 'transactions',
            'stock-prices' => 'items',
            default => 'items',
        };

        $rawItems = $reportData[$dataKey] ?? [];
        if ($rawItems instanceof \Illuminate\Support\Collection) {
            $rawItems = $rawItems->values()->all();
        }
        $totalItems = count($rawItems);

        if ($this->perPage > 0) {
            $currentPage = (int) $this->getPage('page');
            $currentPageItems = array_slice($rawItems, max(0, ($currentPage - 1) * $this->perPage), $this->perPage);
            $paginatedItems = new LengthAwarePaginator(
                $currentPageItems,
                $totalItems,
                $this->perPage,
                $currentPage,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            );
        } else {
            $paginatedItems = new LengthAwarePaginator(
                $rawItems,
                $totalItems,
                max(1, $totalItems),
                1,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            );
        }

        $reportData['paginated_' . $dataKey] = $paginatedItems;

        $saleCategories = SaleCategory::query()
            ->when(
                $this->selectedBranchId,
                fn ($q) => $q->where('branch_id', $this->selectedBranchId),
                fn ($q) => $allowedBranchIds !== [] ? $q->whereIn('branch_id', $allowedBranchIds) : $q
            )
            ->orderBy('name')
            ->pluck('name')
            ->merge(
                Sale::query()
                    ->when($this->selectedBranchId, fn ($q) => $q->where('branch_id', $this->selectedBranchId), fn ($q) => $allowedBranchIds !== [] ? $q->whereIn('branch_id', $allowedBranchIds) : $q)
                    ->whereNotNull('sale_category')
                    ->where('sale_category', '!=', '')
                    ->distinct()
                    ->pluck('sale_category')
            )
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->unique(fn ($v) => mb_strtolower($v))
            ->values();

        return view('livewire.pos-reports', [
            'branches'        => $branches,
            'saleCategories'  => $saleCategories,
            'selectedLogoUrl' => $selectedLogoUrl,
            'reportData'      => $reportData,
        ])->layout('layouts.pos', ['title' => 'Laporan ERP & Keuangan — POS']);
    }
}
