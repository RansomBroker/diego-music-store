<?php

namespace App\Livewire;

use App\Actions\OwnerDashboard\GetOwnerDashboardData;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\Product;
use App\Models\SaleCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class OwnerDashboardWidgets extends Component
{
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $branchId = '';
    public string $productCategory = '';
    public string $saleCategory = '';

    public function mount()
    {
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo   = now()->format('Y-m-d');
        
        $activeBranch = \App\Helpers\BranchHelper::getActiveBranchId();
        if ($activeBranch) {
            $this->branchId = (string) $activeBranch;
        }
    }

    public function resetFilters()
    {
        $this->dateFrom        = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo          = now()->format('Y-m-d');
        $activeBranch          = \App\Helpers\BranchHelper::getActiveBranchId();
        $this->branchId        = $activeBranch ? (string) $activeBranch : '';
        $this->productCategory = '';
        $this->saleCategory    = '';
    }

    public function render(GetOwnerDashboardData $action)
    {
        $user = Auth::user();
        $isOwner = PermissionHelper::isOwner($user);

        if (!$isOwner) {
            return view('livewire.owner-dashboard-widgets', [
                'isOwner' => false,
            ]);
        }

        $filters = [
            'dateFrom'        => $this->dateFrom,
            'dateTo'          => $this->dateTo,
            'branchId'        => $this->branchId !== '' ? (int) $this->branchId : null,
            'productCategory' => $this->productCategory,
            'saleCategory'    => $this->saleCategory,
        ];

        $dashboardData = $action->execute($filters);

        $branches = \App\Helpers\BranchHelper::getAllowedBranchesQuery()->where('is_active', true)->orderBy('name')->get();
        $productCategories = Product::select('category')
            ->when($this->branchId !== '', fn ($q) => $q->whereHas('variants.branchStocks', fn ($bs) => $bs->where('branch_id', (int) $this->branchId)))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $allowedBranchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();
        $selectedBranchId = $this->branchId !== '' ? (int) $this->branchId : null;

        $saleCategories = class_exists(SaleCategory::class)
            ? SaleCategory::query()
                ->when(
                    $selectedBranchId,
                    fn ($q) => $q->where('branch_id', $selectedBranchId),
                    fn ($q) => $allowedBranchIds !== [] ? $q->whereIn('branch_id', $allowedBranchIds) : $q
                )
                ->orderBy('name')
                ->pluck('name')
                ->unique()
                ->values()
            : collect(['Retail', 'Grosir', 'Pro Project', 'Online']);

        return view('livewire.owner-dashboard-widgets', array_merge($dashboardData, [
            'isOwner'           => true,
            'branches'          => $branches,
            'productCategories' => $productCategories,
            'saleCategories'    => $saleCategories,
        ]));
    }
}
