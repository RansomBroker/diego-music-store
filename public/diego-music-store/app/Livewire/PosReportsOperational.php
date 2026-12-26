<?php

namespace App\Livewire;

use App\Actions\PosOtp\VerifyPosActionOtp;
use App\Actions\Sales\DeletePOSSale;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\PosOtpHelper;
use App\Helpers\ReportHelper;
use App\Models\Branch;
use App\Models\Sale;
use Filament\Notifications\Notification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class PosReportsOperational extends Component
{
    use WithPagination;

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $selectedBranchId = null;
    public string $selectedOperationalType = '';
    public string $search = '';
    public string $sortOrder = 'newest';
    public int $perPage = 10;

    // OTP Action Modal State (Edit / Delete)
    public bool $showOtpActionModal = false;
    public string $otpActionType = '';
    public ?int $otpTargetSaleId = null;
    public string $otpTargetInvoice = '';
    public string $otpCode = '';
    public string $otpError = '';

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.reports.operational'), 403);
    }

    public function mount(): void
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = Carbon::today()->format('Y-m-d');
        $this->selectedBranchId = BranchHelper::getActiveBranchId();
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, [
            'dateFrom', 'dateTo', 'selectedBranchId', 'selectedOperationalType', 'search', 'sortOrder', 'perPage',
        ], true)) {
            $this->resetPage();
        }
    }

    public function updatedSelectedBranchId($value): void
    {
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requested = (int) ($value ?: 0);
        if ($requested && in_array($requested, $allowedBranchIds, true)) {
            $this->selectedBranchId = $requested;
        } elseif ($value === '' || $value === null) {
            if (BranchHelper::canAccessAllBranches() && count($allowedBranchIds) > 1) {
                $this->selectedBranchId = null;
            } else {
                $this->selectedBranchId = BranchHelper::getActiveBranchId();
            }
        }
        $this->resetPage();
    }

    public function setQuickDateRange(string $preset): void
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

    public function resetFilters(): void
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = Carbon::today()->format('Y-m-d');
        $this->selectedOperationalType = '';
        $this->search = '';
        $this->sortOrder = 'newest';
        $this->resetPage();
    }

    protected function resolveAuthorizedSale(int $saleId): Sale
    {
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return Sale::query()
            ->whereIn('branch_id', $allowedBranchIds)
            ->findOrFail($saleId);
    }

    public function requestEditSale(int $saleId)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale'), 403);

        $sale = $this->resolveAuthorizedSale($saleId);

        if ($sale->status === 'cancelled') {
            Notification::make()
                ->title('Gagal')
                ->body('Tidak dapat mengedit transaksi yang sudah dibatalkan.')
                ->danger()
                ->send();
            return null;
        }

        if (! PosOtpHelper::requiresOtp(Auth::user())) {
            PosOtpHelper::grantEditSaleSession($sale->id);
            if ((int) BranchHelper::getActiveBranchId() !== (int) $sale->branch_id) {
                session([
                    'pos_active_branch_id' => (int) $sale->branch_id,
                    'active_branch_id' => (int) $sale->branch_id,
                ]);
            }
            return $this->redirect('/pos?edit=' . $sale->id);
        }

        $this->otpActionType = 'edit_sale';
        $this->otpTargetSaleId = $sale->id;
        $this->otpTargetInvoice = (string) $sale->invoice_number;
        $this->otpCode = '';
        $this->otpError = '';
        $this->showOtpActionModal = true;

        return null;
    }

    public function confirmDeleteSale(int $saleId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.transactions.delete'), 403);

        $sale = $this->resolveAuthorizedSale($saleId);

        $this->otpActionType = 'delete_sale';
        $this->otpTargetSaleId = $sale->id;
        $this->otpTargetInvoice = (string) $sale->invoice_number;
        $this->otpCode = '';
        $this->otpError = '';
        $this->showOtpActionModal = true;
    }

    public function closeOtpActionModal(): void
    {
        $this->showOtpActionModal = false;
        $this->otpActionType = '';
        $this->otpTargetSaleId = null;
        $this->otpTargetInvoice = '';
        $this->otpCode = '';
        $this->otpError = '';
    }

    public function submitOtpAction()
    {
        $this->otpError = '';

        if (! $this->otpTargetSaleId || ! in_array($this->otpActionType, ['edit_sale', 'delete_sale'], true)) {
            $this->closeOtpActionModal();
            return null;
        }

        $user = Auth::user();
        $requiredPermission = $this->otpActionType === 'delete_sale'
            ? 'fo.transactions.delete'
            : 'fo.pos.edit_sale';

        abort_unless(PermissionHelper::can($user, $requiredPermission), 403);

        $sale = $this->resolveAuthorizedSale($this->otpTargetSaleId);

        if (PosOtpHelper::requiresOtp($user)) {
            try {
                app(VerifyPosActionOtp::class)->execute(
                    $this->otpCode,
                    $this->otpActionType,
                    $sale,
                    $user
                );
            } catch (\InvalidArgumentException $e) {
                $this->otpError = $e->getMessage();
                return null;
            }
        }

        if ($this->otpActionType === 'edit_sale') {
            PosOtpHelper::grantEditSaleSession($sale->id);
            if ((int) BranchHelper::getActiveBranchId() !== (int) $sale->branch_id) {
                session([
                    'pos_active_branch_id' => (int) $sale->branch_id,
                    'active_branch_id' => (int) $sale->branch_id,
                ]);
            }
            $saleId = $sale->id;
            $this->closeOtpActionModal();
            return $this->redirect('/pos?edit=' . $saleId);
        }

        try {
            $invoiceNumber = $sale->invoice_number;
            app(DeletePOSSale::class)->execute($sale);

            Notification::make()
                ->title('Transaksi Dihapus')
                ->body("Transaksi {$invoiceNumber} berhasil dihapus beserta mutasi stok dan jurnal terkait.")
                ->success()
                ->send();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => "Transaksi {$invoiceNumber} berhasil dihapus.",
            ]);

            $this->closeOtpActionModal();
            $this->resetPage();
        } catch (\Throwable $e) {
            $this->otpError = $e->getMessage();
            Notification::make()
                ->title('Gagal Menghapus Transaksi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        return null;
    }

    public function render()
    {
        $branches = BranchHelper::getAllowedBranchesQuery()->orderBy('name')->get();
        $allowedBranchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->all();

        $activeBranchId = $this->selectedBranchId;
        if ($activeBranchId && ! in_array((int) $activeBranchId, $allowedBranchIds, true)) {
            $activeBranchId = BranchHelper::getActiveBranchId();
            $this->selectedBranchId = $activeBranchId;
        }

        $currentBranch = $activeBranchId ? Branch::find($activeBranchId) : null;
        $selectedLogoUrl = $currentBranch?->logo_path
            ? Storage::url($currentBranch->logo_path)
            : '';

        $reportData = ReportHelper::getOperationalReport([
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'branchId' => $activeBranchId,
            'branchIds' => $activeBranchId ? null : $allowedBranchIds,
            'operationalType' => $this->selectedOperationalType ?: null,
            'search' => $this->search,
            'sortOrder' => $this->sortOrder,
        ]);

        // Group pagination per transaction so rowspan stays intact
        $grouped = [];
        foreach ($reportData['items'] as $row) {
            $grouped[(string) $row['sale_id']][] = $row;
        }
        $groupList = array_values($grouped);
        $totalTx = count($groupList);

        if ($this->perPage > 0) {
            $currentPage = (int) $this->getPage('page');
            $sliced = array_slice($groupList, max(0, ($currentPage - 1) * $this->perPage), $this->perPage);
            $pageItems = [];
            foreach ($sliced as $items) {
                foreach ($items as $it) {
                    $pageItems[] = $it;
                }
            }
            $paginated = new LengthAwarePaginator(
                $pageItems,
                $totalTx,
                $this->perPage,
                $currentPage,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            );
        } else {
            $paginated = new LengthAwarePaginator(
                $reportData['items'],
                $totalTx,
                max(1, $totalTx),
                1,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            );
        }

        $operationalTypeOptions = [];
        $targetBranchIds = $activeBranchId ? [(int) $activeBranchId] : $allowedBranchIds;
        foreach ($targetBranchIds as $bid) {
            foreach (\App\Models\OperationalType::getCachedForBranch((int) $bid, false) as $ot) {
                $code = (string) $ot->code;
                if (! isset($operationalTypeOptions[$code])) {
                    $operationalTypeOptions[$code] = (string) $ot->name;
                }
            }
        }

        return view('livewire.pos-reports-operational', [
            'branches' => $branches,
            'currentBranch' => $currentBranch,
            'selectedLogoUrl' => $selectedLogoUrl,
            'reportData' => $reportData,
            'paginatedItems' => $paginated,
            'operationalTypeOptions' => $operationalTypeOptions,
            'canEditSale' => PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale'),
            'canDeleteSale' => PermissionHelper::can(Auth::user(), 'fo.transactions.delete'),
        ])->layout('layouts.pos', ['title' => 'Laporan Manajemen Operasional — POS']);
    }
}

