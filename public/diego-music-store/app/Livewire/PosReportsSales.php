<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ReportHelper;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleCategory;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PosReportsSales extends Component
{
    use WithPagination;

    public string $viewMode = 'detail'; // 'detail', 'per_day', 'per_nota', 'top_selling'
    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $selectedBranchId = null;
    public ?int $selectedCustomerId = null;
    public array $selectedPaymentMethod = [];
    public ?int $selectedSalesRepId = null;
    public ?int $selectedCashierId = null;
    public array $selectedSaleCategories = [];
    public ?string $selectedProductCategory = null;
    public ?int $selectedProductId = null;
    public ?string $search = '';
    public string $sortOrder = 'oldest'; // 'oldest' (terbaru di bawah) | 'newest' (terbaru di atas)
    public int $perPage = 10;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['invoice_date', 'date'], true)) {
            return;
        }

        $this->sortOrder = $this->sortOrder === 'oldest' ? 'newest' : 'oldest';
        $this->resetPage();
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, [
            'search', 'viewMode', 'dateFrom', 'dateTo', 'selectedBranchId',
            'selectedCustomerId', 'selectedPaymentMethod', 'selectedSalesRepId',
            'selectedCashierId', 'selectedSaleCategories', 'selectedProductCategory',
            'selectedProductId', 'sortOrder', 'perPage'
        ])) {
            $this->resetPage();
        }
    }

    public function updatedSelectedBranchId($value): void
    {
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedBranchId = (int) ($value ?: 0);
        if ($requestedBranchId && in_array($requestedBranchId, $allowedBranchIds, true)) {
            $this->applyDefaultSaleCategoriesForBranch($requestedBranchId);
        } elseif ($value === '' || $value === null) {
            if (BranchHelper::canAccessAllBranches() && count($allowedBranchIds) > 1) {
                $this->selectedBranchId = null;
                $this->applyDefaultSaleCategoriesForBranch(null, $allowedBranchIds);
            } else {
                $activeId = BranchHelper::getActiveBranchId();
                $this->selectedBranchId = $activeId;
                $this->applyDefaultSaleCategoriesForBranch($activeId);
            }
        }
        $this->resetPage();
    }

    /**
     * Enforce this restriction on initial page loads and every Livewire request.
     */
    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.reports.sales'), 403);
    }

    public function mount()
    {
        $this->dateFrom = Carbon::today()->format('Y-m-d');
        $this->dateTo = Carbon::today()->format('Y-m-d');
        $this->sortOrder = 'oldest';
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! $this->selectedBranchId) {
            $this->selectedBranchId = BranchHelper::getActiveBranchId();
        }

        $this->applyDefaultSaleCategoriesForBranch($this->selectedBranchId, $allowedBranchIds);
    }

    public function applyDefaultSaleCategoriesForBranch(?int $branchId, ?array $allowedBranchIds = null): void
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

        $branchIds = $allowedBranchIds ?? BranchHelper::getAllowedBranchesQuery()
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

    public function setQuickDateRange(string $preset)
    {
        switch ($preset) {
            case 'today':
                $this->dateFrom = Carbon::today()->format('Y-m-d');
                $this->dateTo = Carbon::today()->format('Y-m-d');
                break;
            case 'this_week':
                $this->dateFrom = Carbon::now()->startOfWeek()->format('Y-m-d');
                $this->dateTo = Carbon::now()->endOfWeek()->format('Y-m-d');
                break;
            case 'this_month':
                $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
                $this->dateTo = Carbon::now()->endOfMonth()->format('Y-m-d');
                break;
            case 'this_year':
                $this->dateFrom = Carbon::now()->startOfYear()->format('Y-m-d');
                $this->dateTo = Carbon::now()->endOfYear()->format('Y-m-d');
                break;
        }
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->selectedBranchId = BranchHelper::getActiveBranchId();
        $this->selectedCustomerId = null;
        $this->selectedPaymentMethod = [];
        $this->selectedSalesRepId = null;
        $this->selectedCashierId = null;
        $this->applyDefaultSaleCategoriesForBranch($this->selectedBranchId);
        $this->selectedProductCategory = null;
        $this->selectedProductId = null;
        $this->search = '';
        $this->sortOrder = 'oldest';
        $this->dateFrom = Carbon::today()->format('Y-m-d');
        $this->dateTo = Carbon::today()->format('Y-m-d');
        $this->resetPage();
    }

    public function render()
    {
        $branches = BranchHelper::getAllowedBranchesQuery()->get();
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $canViewAllAllowedBranches = BranchHelper::canAccessAllBranches() && count($allowedBranchIds) > 1;

        $requestedBranchId = (int) ($this->selectedBranchId ?? 0);
        if ($requestedBranchId > 0) {
            abort_unless(in_array($requestedBranchId, $allowedBranchIds, true), 403);
            $activeBranchId = $requestedBranchId;
            $this->selectedBranchId = $activeBranchId;
            $currentBranch = Branch::findOrFail($activeBranchId);
        } elseif ($canViewAllAllowedBranches) {
            $activeBranchId = null;
            $this->selectedBranchId = null;
            $currentBranch = null;
        } else {
            $activeBranchId = BranchHelper::getActiveBranchId();
            abort_unless(in_array($activeBranchId, $allowedBranchIds, true), 403);
            $this->selectedBranchId = $activeBranchId;
            $currentBranch = Branch::findOrFail($activeBranchId);
        }

        $selectedLogoUrl = !empty($currentBranch?->logo_path) ? Storage::url($currentBranch->logo_path) : null;

        $filters = [
            'dateFrom'        => $this->dateFrom,
            'dateTo'          => $this->dateTo,
            'branchId'        => $activeBranchId,
            'branchIds'       => $activeBranchId ? null : $allowedBranchIds,
            'customerId'      => $this->selectedCustomerId,
            'paymentMethod'   => $this->selectedPaymentMethod,
            'salesRepId'      => $this->selectedSalesRepId,
            'cashierId'       => $this->selectedCashierId,
            'saleCategories'  => $this->selectedSaleCategories,
            'productCategory' => $this->selectedProductCategory,
            'productId'       => $this->selectedProductId,
            'search'          => $this->search,
            'sortOrder'       => $this->sortOrder,
        ];

        $reportData = match ($this->viewMode) {
            'per_day' => ReportHelper::getDailySalesPerDayReport($filters),
            'per_nota' => ReportHelper::getDailySalesPerNotaReport($filters),
            'top_selling' => ReportHelper::getDailySalesTopSellingReport($filters),
            default => ReportHelper::getDailySalesDetailReport($filters),
        };

        $summaryData = ReportHelper::getSalesReport($filters);

        // Paginate reportData items
        // Pada mode 'detail', pagination dilakukan per invoice (sale_id) agar 10 data = 10 transaksi/invoice
        // dan baris multi-item (rowspan) tidak pernah terpotong antar halaman.
        $rawItems = $reportData['items'] ?? [];

        if ($this->viewMode === 'detail') {
            $groupedInvoices = [];
            foreach ($rawItems as $item) {
                $key = (string) ($item['sale_id'] ?? $item['invoice_number'] ?? uniqid('inv_', true));
                $groupedInvoices[$key][] = $item;
            }
            $invoiceList = array_values($groupedInvoices);
            $totalUnits = count($invoiceList);

            if ($this->perPage > 0) {
                $currentPage = (int) $this->getPage('page');
                $slicedInvoices = array_slice($invoiceList, max(0, ($currentPage - 1) * $this->perPage), $this->perPage);
                $currentPageItems = [];
                foreach ($slicedInvoices as $invItems) {
                    foreach ($invItems as $invItem) {
                        $currentPageItems[] = $invItem;
                    }
                }
                $paginatedItems = new LengthAwarePaginator(
                    $currentPageItems,
                    $totalUnits,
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
                    $totalUnits,
                    max(1, $totalUnits),
                    1,
                    [
                        'path' => LengthAwarePaginator::resolveCurrentPath(),
                        'pageName' => 'page',
                    ]
                );
            }
        } else {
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
        }

        $paginatedReportData = $reportData;
        $paginatedReportData['paginated_items'] = $paginatedItems;

        // Filter Options Dropdowns
        $customers = Customer::orderBy('name')->get();

        $branchScopeIds = $activeBranchId ? [$activeBranchId] : $allowedBranchIds;

        $salesUsers = User::whereHas('roles', fn($q) => $q->whereRaw('LOWER(name) IN (?, ?, ?) OR LOWER(name) LIKE ?', ['sales', 'owner', 'admin', '%sales%']))
            ->orWhereIn('id', Sale::whereIn('branch_id', $branchScopeIds)->whereNotNull('sales_rep_id')->distinct()->pluck('sales_rep_id'))
            ->orderBy('name')->get();

        $cashierUsers = User::whereHas('roles', fn($q) => $q->whereIn('name', ['cashier', 'kasir', 'owner', 'admin']))
            ->orWhereIn('id', Sale::whereIn('branch_id', $branchScopeIds)->whereNotNull('created_by')->distinct()->pluck('created_by'))
            ->orderBy('name')->get();

        $paymentMethods = \App\Models\PaymentMethod::where('is_active', true)->orderBy('name')->pluck('name');

        $branchCategoryNames = SaleCategory::query()
            ->when($activeBranchId, fn ($q) => $q->where('branch_id', $activeBranchId), fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
            ->orderBy('name')
            ->pluck('name');
        $historicalCategoryNames = Sale::query()
            ->whereIn('branch_id', $branchScopeIds)
            ->whereNotNull('sale_category')
            ->where('sale_category', '!=', '')
            ->distinct()
            ->pluck('sale_category');
        $saleCategories = $branchCategoryNames
            ->merge($historicalCategoryNames)
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->unique(fn ($v) => mb_strtolower($v))
            ->values();

        $productCategories = Product::whereHas('variants.branchStocks', fn ($bs) => $bs->whereIn('branch_id', $branchScopeIds))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
        $products = Product::whereHas('variants.branchStocks', fn ($bs) => $bs->whereIn('branch_id', $branchScopeIds))
            ->orderBy('name')
            ->get();

        return view('livewire.pos-reports-sales', [
            'branches'             => $branches,
            'currentBranch'        => $currentBranch,
            'selectedLogoUrl'      => $selectedLogoUrl,
            'reportData'           => $reportData,
            'paginatedReportData'  => $paginatedReportData,
            'summaryData'          => $summaryData,
            'customers'            => $customers,
            'salesUsers'           => $salesUsers,
            'cashierUsers'         => $cashierUsers,
            'paymentMethods'       => $paymentMethods,
            'saleCategories'       => $saleCategories,
            'productCategories'    => $productCategories,
            'products'             => $products,
        ])->layout('layouts.pos', ['title' => 'Laporan Penjualan ERP — POS']);
    }
}
