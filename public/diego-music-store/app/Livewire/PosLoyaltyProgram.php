<?php

namespace App\Livewire;

use App\Actions\Loyalty\ActivateCustomerLoyalty;
use App\Actions\Loyalty\AdjustCustomerLoyaltyPoints;
use App\Actions\Loyalty\UpdateLoyaltySetting;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class PosLoyaltyProgram extends Component
{
    use WithPagination;

    public string $activeTab = 'members';

    public string $search = '';

    public string $statusFilter = 'all';

    public int $perPage = 15;

    // ── Settings Form State ──────────────────────────────────────────────
    public bool $is_enabled = true;

    public int $earn_spend_amount = 50000;

    public int $earn_points = 1;

    public int $point_value_rupiah = 1000;

    public int $min_spend_to_redeem = 200000;

    public ?int $default_membership_days = 365;

    // ── Modal: Activate / Adjust ─────────────────────────────────────────
    public bool $showAdjustModal = false;

    public bool $isCreatingNewMember = false;

    public ?int $adjustCustomerId = null;

    public string $adjustCustomerSearch = '';

    public string $adjustMode = 'add';

    public int $adjustPoints = 0;

    public ?string $adjustExpiresAt = null;

    public bool $adjustIsActive = true;

    public string $adjustNotes = '';

    // ── Modal: History ───────────────────────────────────────────────────
    public bool $showHistoryModal = false;

    public ?int $historyCustomerId = null;

    public string $historyCustomerName = '';

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.view'), 403);
    }

    public function mount(): void
    {
        $this->loadSettingState();
    }

    protected function getActiveBranchId(): int
    {
        return (int) (BranchHelper::getActiveBranchId() ?? 0);
    }

    protected function loadSettingState(): void
    {
        $setting = LoyaltySetting::forBranch($this->getActiveBranchId());
        $this->is_enabled = (bool) $setting->is_enabled;
        $this->earn_spend_amount = (int) $setting->earn_spend_amount;
        $this->earn_points = (int) $setting->earn_points;
        $this->point_value_rupiah = (int) $setting->point_value_rupiah;
        $this->min_spend_to_redeem = (int) $setting->min_spend_to_redeem;
        $this->default_membership_days = $setting->default_membership_days;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function saveSettings(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.settings'), 403);

        try {
            app(UpdateLoyaltySetting::class)->execute($this->getActiveBranchId(), [
                'is_enabled' => $this->is_enabled,
                'earn_spend_amount' => $this->earn_spend_amount,
                'earn_points' => $this->earn_points,
                'point_value_rupiah' => $this->point_value_rupiah,
                'min_spend_to_redeem' => $this->min_spend_to_redeem,
                'default_membership_days' => $this->default_membership_days,
            ]);
            $this->loadSettingState();
            Notification::make()->title('Pengaturan Loyalti Disimpan')->success()->send();
            $this->dispatch('toast', type: 'success', message: 'Pengaturan program loyalti berhasil disimpan.');
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal Menyimpan')->body($e->getMessage())->danger()->send();
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openAddMemberModal(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.manage'), 403);
        $setting = LoyaltySetting::forBranch($this->getActiveBranchId());

        $this->isCreatingNewMember = true;
        $this->adjustCustomerId = null;
        $this->adjustCustomerSearch = '';
        $this->adjustMode = 'add';
        $this->adjustPoints = 0;
        $this->adjustExpiresAt = $setting->resolveDefaultExpiresAt()?->toDateString();
        $this->adjustIsActive = true;
        $this->adjustNotes = '';
        $this->showAdjustModal = true;
    }

    public function openAdjustModal(int $customerId): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.manage'), 403);
        $membership = CustomerBranchLoyalty::with('customer')
            ->where('branch_id', $this->getActiveBranchId())
            ->where('customer_id', $customerId)
            ->first();

        $this->isCreatingNewMember = false;
        $this->adjustCustomerId = $customerId;
        $this->adjustCustomerSearch = $membership?->customer?->name ?? '';
        $this->adjustMode = 'add';
        $this->adjustPoints = 0;
        $this->adjustExpiresAt = $membership?->expires_at?->toDateString();
        $this->adjustIsActive = $membership ? (bool) $membership->is_active : true;
        $this->adjustNotes = '';
        $this->showAdjustModal = true;
    }

    public function submitAdjustment(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.manage'), 403);
        $branchId = $this->getActiveBranchId();

        if (! $this->adjustCustomerId) {
            $this->dispatch('toast', type: 'error', message: 'Silakan pilih pelanggan tujuan.');

            return;
        }

        $customer = Customer::find($this->adjustCustomerId);
        if (! $customer) {
            $this->dispatch('toast', type: 'error', message: 'Pelanggan tidak ditemukan.');

            return;
        }

        try {
            if ($this->isCreatingNewMember) {
                app(ActivateCustomerLoyalty::class)->execute(
                    branchId: $branchId,
                    customer: $customer,
                    expiresAt: $this->adjustExpiresAt,
                    initialPoints: max(0, (int) $this->adjustPoints),
                    notes: $this->adjustNotes ?: null,
                    allowCashier: false,
                );
            } else {
                app(AdjustCustomerLoyaltyPoints::class)->execute(
                    branchId: $branchId,
                    customer: $customer,
                    mode: $this->adjustMode,
                    points: max(0, (int) $this->adjustPoints),
                    expiresAt: $this->adjustExpiresAt,
                    isActive: $this->adjustIsActive,
                    notes: $this->adjustNotes ?: null,
                    updateExpiresAt: true,
                );
            }

            Notification::make()->title('Data Loyalti Diperbarui')->success()->send();
            $this->dispatch('toast', type: 'success', message: "Data loyalti {$customer->name} berhasil disimpan.");
            $this->showAdjustModal = false;
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal Memperbarui')->body($e->getMessage())->danger()->send();
            $this->dispatch('toast', type: 'error', message: $e->getMessage());
        }
    }

    public function openHistoryModal(int $customerId): void
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return;
        }

        $this->historyCustomerId = $customer->id;
        $this->historyCustomerName = $customer->name;
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal(): void
    {
        $this->showHistoryModal = false;
        $this->historyCustomerId = null;
        $this->historyCustomerName = '';
    }

    public function render()
    {
        $branchId = $this->getActiveBranchId();
        $today = now()->toDateString();
        $branch = $branchId > 0 ? Branch::find($branchId) : null;
        $selectedLogoUrl = ($branch && ! empty($branch->logo_path))
            ? Storage::url($branch->logo_path)
            : null;

        $members = CustomerBranchLoyalty::with('customer')
            ->forBranch($branchId)
            ->when($this->search !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->whereHas('customer', fn ($cq) => $cq->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when($this->statusFilter === 'active', function ($q) use ($today): void {
                $q->where('is_active', true)
                    ->where(fn ($sub) => $sub->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today));
            })
            ->when($this->statusFilter === 'expired', fn ($q) => $q->whereNotNull('expires_at')->whereDate('expires_at', '<', $today))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('points_balance')
            ->orderByDesc('updated_at')
            ->paginate($this->perPage > 0 ? $this->perPage : 100);

        $customerOptions = ($this->showAdjustModal && $this->isCreatingNewMember)
            ? Customer::query()
                ->when(trim($this->adjustCustomerSearch) !== '', function ($q): void {
                    $term = '%' . trim($this->adjustCustomerSearch) . '%';
                    $q->where('name', 'like', $term)->orWhere('phone', 'like', $term);
                })
                ->orderBy('name')
                ->limit(25)
                ->get(['id', 'name', 'phone'])
            : collect();

        $historyTransactions = ($this->showHistoryModal && $this->historyCustomerId)
            ? LoyaltyPointTransaction::with(['sale', 'salesReturn', 'creator'])
                ->forBranch($branchId)
                ->where('customer_id', $this->historyCustomerId)
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        return view('livewire.pos-loyalty-program', [
            'branch' => $branch,
            'selectedLogoUrl' => $selectedLogoUrl,
            'members' => $members,
            'customerOptions' => $customerOptions,
            'historyTransactions' => $historyTransactions,
            'canEditSettings' => PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.settings'),
            'canManageMembers' => PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.loyalty.manage'),
        ])->layout('layouts.pos', ['title' => 'Program Loyalti — POS']);
    }
}

