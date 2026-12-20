<?php

namespace App\Livewire;

use App\Actions\Commission\ApproveCommissionRecap;
use App\Actions\Commission\ApproveGroupCommission;
use App\Actions\Commission\EvaluateGroupCommission;
use App\Actions\Commission\RecalculateCommissionRecap;
use App\Helpers\BranchHelper;
use App\Helpers\FormatHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\CommissionGroup;
use App\Models\CommissionGroupMember;
use App\Models\CommissionScheme;
use App\Models\Employee;
use App\Models\Product;
use App\Models\SaleCategory;
use App\Models\SalesCommissionLog;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class PosCommissions extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.commissions.view'), 403);
    }

    // ── Filter State ─────────────────────────────────────────────────────
    public ?int $filterBranchId = null;
    public string $filterMonth = '';
    public ?int $selectedEmployeeId = null;
    public string $activeTab = 'recap'; // 'recap', 'schemes', 'logs', 'groups'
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

    // ── Modal & Form State (Commission Scheme) ───────────────────────────
    public bool $showSchemeModal = false;
    public ?int $editingSchemeId = null;
    public string $schemeName = '';
    public string $calculationType = 'percentage'; // 'percentage' or 'fixed_amount'
    public float|string $rate = 2.0;
    public string $appliesTo = 'all_sales'; // 'all_sales', 'category', 'product'
    public ?int $targetProductId = null;
    public ?int $targetSaleCategoryId = null;
    public array $targetEmployeeIds = [];
    public float|string $minMonthlySalesTarget = 0;
    public array $schemeTiers = [];
    public bool $isActive = true;

    // ── Modal & Form State (Commission Group) ────────────────────────────
    public bool $showGroupModal = false;
    public ?int $editingGroupId = null;
    public string $groupName = '';
    public ?int $groupLeaderEmployeeId = null;
    public float|string $groupRate = 0.10;
    public array $groupMembers = [];
    public bool $showGroupDetailModal = false;
    public ?array $selectedGroupEvaluation = null;

    public function mount(): void
    {
        $this->filterMonth = now()->format('Y-m');
        $this->filterBranchId = session('pos_active_branch_id') ?: auth()->user()?->branches()->first()?->id;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openSchemeModal(?int $id = null): void
    {
        abort_unless($this->isManagementUser(), 403);
        $this->resetSchemeForm();
        if ($id) {
            $scheme = CommissionScheme::with('employees')->findOrFail($id);
            $this->editingSchemeId = $scheme->id;
            $this->schemeName = $scheme->name;
            $this->calculationType = $scheme->calculation_type;
            $this->rate = (float) $scheme->rate;
            $this->appliesTo = $scheme->applies_to;
            $this->targetProductId = $scheme->target_product_id;
            $schemeBranchId = $scheme->branch_id ?: $this->filterBranchId ?: BranchHelper::getActiveBranchId();
            $this->targetSaleCategoryId = $scheme->target_sale_category_id
                ? (SaleCategory::resolveIdForBranch((int) $scheme->target_sale_category_id, $schemeBranchId) ?? $scheme->target_sale_category_id)
                : null;
            $this->targetEmployeeIds = $scheme->employees->pluck('id')->map(fn($v) => (int)$v)->toArray();
            if ($scheme->employee_id && !in_array($scheme->employee_id, $this->targetEmployeeIds)) {
                $this->targetEmployeeIds[] = (int) $scheme->employee_id;
            }
            $this->minMonthlySalesTarget = (float) $scheme->min_monthly_sales_target;
            $this->schemeTiers = is_array($scheme->tiers)
                ? collect($scheme->tiers)->map(fn ($t) => [
                    'name' => (string) ($t['name'] ?? ''),
                    'min_monthly_sales' => (int) round((float) ($t['min_monthly_sales'] ?? 0)),
                    'rate' => (float) ($t['rate'] ?? 0),
                ])->values()->toArray()
                : [];
            $this->isActive = $scheme->is_active;
        }
        $this->showSchemeModal = true;
    }

    public function resetSchemeForm(): void
    {
        $this->editingSchemeId = null;
        $this->schemeName = '';
        $this->calculationType = 'percentage';
        $this->rate = 2.0;
        $this->appliesTo = 'all_sales';
        $this->targetProductId = null;
        $this->targetSaleCategoryId = null;
        $this->targetEmployeeIds = [];
        $this->minMonthlySalesTarget = 0;
        $this->schemeTiers = [];
        $this->isActive = true;
    }

    public function addSchemeTierRow(): void
    {
        $nextIndex = count($this->schemeTiers) + 1;
        $this->schemeTiers[] = [
            'name' => "Tier {$nextIndex}",
            'min_monthly_sales' => '',
            'rate' => '',
        ];
    }

    public function removeSchemeTierRow(int $index): void
    {
        unset($this->schemeTiers[$index]);
        $this->schemeTiers = array_values($this->schemeTiers);
    }

    public function saveScheme(): void
    {
        abort_unless($this->isManagementUser(), 403);
        if (is_string($this->rate)) {
            $cleaned = preg_replace('/[^\d.]/', '', str_replace(',', '.', $this->rate));
            $this->rate = $cleaned !== '' ? (float) $cleaned : 0;
        }
        if (is_string($this->minMonthlySalesTarget)) {
            $this->minMonthlySalesTarget = FormatHelper::parseRupiah($this->minMonthlySalesTarget);
        }

        $normalizedTiers = [];
        foreach ($this->schemeTiers as $idx => $tierRow) {
            if (! is_array($tierRow)) {
                continue;
            }
            $name = trim((string) ($tierRow['name'] ?? ''));
            $minSales = FormatHelper::parseRupiah($tierRow['min_monthly_sales'] ?? 0);
            $rawRate = (string) ($tierRow['rate'] ?? 0);
            $rateClean = preg_replace('/[^\d.]/', '', str_replace(',', '.', $rawRate));
            $tierRate = $rateClean !== '' ? (float) $rateClean : 0.0;

            if ($name === '' && $minSales <= 0 && $tierRate <= 0) {
                continue;
            }

            $normalizedTiers[] = [
                'name' => $name !== '' ? $name : 'Tier ' . ($idx + 1),
                'min_monthly_sales' => max(0.0, (float) $minSales),
                'rate' => max(0.0, (float) $tierRate),
            ];
        }

        usort(
            $normalizedTiers,
            fn (array $a, array $b): int => $a['min_monthly_sales'] <=> $b['min_monthly_sales']
        );
        $this->schemeTiers = $normalizedTiers;

        $targetBranchId = $this->filterBranchId ?: BranchHelper::getActiveBranchId();

        $this->validate([
            'schemeName' => 'required|string|max:255',
            'calculationType' => 'required|in:percentage,fixed_amount',
            'rate' => 'required|numeric|min:0',
            'appliesTo' => 'required|in:all_sales,category,product',
            'targetProductId' => 'nullable|exists:products,id',
            'targetSaleCategoryId' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('sale_categories', 'id')->when($targetBranchId, fn ($r) => $r->where('branch_id', $targetBranchId)),
            ],
            'targetEmployeeIds' => 'nullable|array',
            'targetEmployeeIds.*' => 'exists:employees,id',
            'minMonthlySalesTarget' => 'nullable|numeric|min:0',
            'schemeTiers' => 'nullable|array',
            'schemeTiers.*.name' => 'required|string|max:100',
            'schemeTiers.*.min_monthly_sales' => 'required|numeric|min:0',
            'schemeTiers.*.rate' => 'required|numeric|min:0',
            'isActive' => 'boolean',
        ]);

        try {
            $effectiveRate = ! empty($normalizedTiers) ? $normalizedTiers[0]['rate'] : $this->rate;
            $effectiveMinTarget = ! empty($normalizedTiers) ? $normalizedTiers[0]['min_monthly_sales'] : ($this->minMonthlySalesTarget ?: 0);

            $scheme = CommissionScheme::updateOrCreate(
                ['id' => $this->editingSchemeId],
                [
                    'branch_id' => $this->filterBranchId,
                    'employee_id' => count($this->targetEmployeeIds) === 1 ? $this->targetEmployeeIds[0] : null,
                    'name' => $this->schemeName,
                    'calculation_type' => $this->calculationType,
                    'rate' => $effectiveRate,
                    'applies_to' => $this->appliesTo,
                    'target_product_id' => $this->targetProductId,
                    'target_sale_category_id' => $this->targetSaleCategoryId,
                    'min_monthly_sales_target' => $effectiveMinTarget,
                    'tiers' => ! empty($normalizedTiers) ? $normalizedTiers : null,
                    'is_active' => $this->isActive,
                ]
            );

            $scheme->employees()->sync($this->targetEmployeeIds);

            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Skema Komisi Disimpan',
                'body' => "Skema komisi \"{$this->schemeName}\" berhasil disimpan."
            ]);

            Notification::make()
                ->title('Skema Komisi Disimpan')
                ->body("Skema komisi \"{$this->schemeName}\" berhasil disimpan.")
                ->success()
                ->send();

            $this->showSchemeModal = false;
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Menyimpan',
                'body' => $e->getMessage()
            ]);

            Notification::make()
                ->title('Gagal Menyimpan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function toggleSchemeStatus(int $id): void
    {
        abort_unless($this->isManagementUser(), 403);
        try {
            $scheme = CommissionScheme::findOrFail($id);
            $scheme->is_active = !$scheme->is_active;
            $scheme->save();

            $statusText = $scheme->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Status Skema Berubah',
                'body' => "Skema komisi \"{$scheme->name}\" berhasil {$statusText}."
            ]);
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Mengubah Status',
                'body' => $e->getMessage(),
            ]);
        }
    }

    public function deleteScheme(int $id): void
    {
        abort_unless($this->isManagementUser(), 403);
        try {
            $scheme = CommissionScheme::findOrFail($id);
            $schemeName = $scheme->name;
            $scheme->delete();

            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Skema Komisi Dihapus',
                'body' => "Skema komisi \"{$schemeName}\" berhasil dihapus."
            ]);
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Menghapus Skema',
                'body' => $e->getMessage(),
            ]);
        }
    }

    public function approveEmployeeRecap(int $employeeId): void
    {
        abort_unless($this->isManagementUser(), 403);
        try {
            $action = app(ApproveCommissionRecap::class);
            $count = $action->execute($employeeId, $this->filterMonth ?: now()->format('Y-m'));

            $employee = Employee::find($employeeId);
            $empName = $employee ? $employee->name : 'Karyawan';

            if ($count === 0) {
                $msg = "Tidak ada komisi pending yang siap disetujui untuk {$empName} (target omzet Tier 1 belum tercapai / masih terkunci).";

                $this->dispatch('toast', [
                    'type' => 'warning',
                    'title' => 'Komisi Belum Dapat Disetujui',
                    'body' => $msg,
                ]);

                Notification::make()
                    ->title('Komisi Belum Dapat Disetujui')
                    ->body($msg)
                    ->warning()
                    ->send();

                return;
            }

            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Rekap Komisi Disetujui',
                'body' => "Sebanyak {$count} transaksi komisi untuk {$empName} periode {$this->filterMonth} berhasil disetujui (Approved)."
            ]);

            Notification::make()
                ->title('Rekap Komisi Disetujui')
                ->body("Sebanyak {$count} transaksi komisi untuk {$empName} berhasil disetujui.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Disetujui',
                'body' => $e->getMessage()
            ]);
        }
    }

    public function recalculatePeriodRecap(): void
    {
        abort_unless($this->isManagementUser(), 403);
        try {
            $yearMonth = $this->filterMonth ?: now()->format('Y-m');
            $employeeId = $this->activeTab === 'logs' ? $this->selectedEmployeeId : null;
            $result = app(RecalculateCommissionRecap::class)->execute($yearMonth, $this->filterBranchId, $employeeId);

            $totalUpdated = $result['recalculated_count'] + $result['zeroed_count'];
            $prevFmt = 'Rp ' . number_format((float) $result['previous_total'], 0, ',', '.');
            $newFmt = 'Rp ' . number_format((float) $result['new_total'], 0, ',', '.');

            $body = $totalUpdated > 0
                ? "Sebanyak {$totalUpdated} transaksi pending periode {$yearMonth} dihitung ulang ({$prevFmt} → {$newFmt})."
                : "Tidak ada transaksi komisi berstatus pending pada periode {$yearMonth} untuk dihitung ulang.";

            $this->dispatch('toast', [
                'type' => $totalUpdated > 0 ? 'success' : 'info',
                'title' => 'Reset & Sinkronisasi Skema Selesai',
                'body' => $body,
            ]);

            Notification::make()
                ->title('Reset & Sinkronisasi Skema Selesai')
                ->body($body)
                ->status($totalUpdated > 0 ? 'success' : 'info')
                ->send();
        } catch (Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Menghitung Ulang',
                'body' => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Gagal Menghitung Ulang')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    // ── Group Commission Handlers ────────────────────────────────────────
    public function openGroupModal(?int $id = null): void
    {
        abort_unless($this->isManagementUser(), 403);
        $this->resetGroupForm();
        if ($id) {
            $group = CommissionGroup::with('members')->findOrFail($id);
            $this->editingGroupId = $group->id;
            $this->groupName = $group->name;
            $this->groupLeaderEmployeeId = $group->leader_employee_id;
            $this->groupRate = (float) $group->rate;
            $this->groupMembers = $group->members->map(function ($m) {
                return [
                    'employee_id' => $m->employee_id,
                    'monthly_target_amount' => (float) $m->monthly_target_amount,
                ];
            })->toArray();
        } else {
            $this->groupMembers = [
                ['employee_id' => null, 'monthly_target_amount' => 0],
            ];
        }
        $this->showGroupModal = true;
    }

    public function resetGroupForm(): void
    {
        $this->editingGroupId = null;
        $this->groupName = '';
        $this->groupLeaderEmployeeId = null;
        $this->groupRate = 0.10;
        $this->groupMembers = [];
    }

    public function addGroupMemberRow(): void
    {
        $this->groupMembers[] = [
            'employee_id' => null,
            'monthly_target_amount' => 0,
        ];
    }

    public function removeGroupMemberRow(int $index): void
    {
        unset($this->groupMembers[$index]);
        $this->groupMembers = array_values($this->groupMembers);
    }

    public function saveGroup(): void
    {
        abort_unless($this->isManagementUser(), 403);
        if (is_string($this->groupRate)) {
            $cleaned = preg_replace('/[^\d.]/', '', str_replace(',', '.', $this->groupRate));
            $this->groupRate = $cleaned !== '' ? (float) $cleaned : 0;
        }

        $this->validate([
            'groupName' => 'required|string|max:255',
            'groupLeaderEmployeeId' => 'required|exists:employees,id',
            'groupRate' => 'required|numeric|min:0|max:100',
            'groupMembers' => 'required|array|min:1',
            'groupMembers.*.employee_id' => 'required|exists:employees,id',
            'groupMembers.*.monthly_target_amount' => 'required|numeric|min:0',
        ], [
            'groupName.required' => 'Nama grup wajib diisi.',
            'groupLeaderEmployeeId.required' => 'Leader grup wajib dipilih.',
            'groupRate.required' => 'Rate komisi wajib diisi.',
            'groupMembers.min' => 'Grup harus memiliki minimal 1 anggota tim.',
            'groupMembers.*.employee_id.required' => 'Karyawan anggota wajib dipilih.',
            'groupMembers.*.monthly_target_amount.required' => 'Target bulanan wajib diisi.',
        ]);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $group = CommissionGroup::updateOrCreate(
                    ['id' => $this->editingGroupId],
                    [
                        'branch_id' => $this->filterBranchId,
                        'name' => $this->groupName,
                        'leader_employee_id' => $this->groupLeaderEmployeeId,
                        'rate' => $this->groupRate,
                        'is_active' => true,
                    ]
                );

                // Sync group members
                $group->members()->delete();
                foreach ($this->groupMembers as $item) {
                    if (!empty($item['employee_id'])) {
                        CommissionGroupMember::create([
                            'commission_group_id' => $group->id,
                            'employee_id' => $item['employee_id'],
                            'monthly_target_amount' => (float) ($item['monthly_target_amount'] ?? 0),
                        ]);
                    }
                }
            });

            Notification::make()->title('Grup Komisi Disimpan')->success()->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Grup Komisi Disimpan',
                'body' => 'Grup komisi berhasil disimpan.',
            ]);

            $this->showGroupModal = false;
            $this->resetGroupForm();
        } catch (\Throwable $e) {
            Notification::make()->title('Gagal Menyimpan Grup')->danger()->body($e->getMessage())->send();
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Menyimpan Grup',
                'body' => 'Gagal menyimpan grup komisi: ' . $e->getMessage(),
            ]);
        }
    }

    public function deleteGroup(int $id): void
    {
        abort_unless($this->isManagementUser(), 403);
        try {
            CommissionGroup::findOrFail($id)->delete();
            Notification::make()->title('Grup Komisi Dihapus')->success()->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Grup Komisi Dihapus',
                'body' => 'Grup komisi berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Menghapus Grup',
                'body' => $e->getMessage(),
            ]);
        }
    }

    public function openGroupDetailModal(int $groupId): void
    {
        abort_unless($this->isManagementUser(), 403);
        $group = CommissionGroup::with(['leader', 'members.employee'])->findOrFail($groupId);
        $yearMonth = explode('-', $this->filterMonth ?: now()->format('Y-m'));
        $year = (int) ($yearMonth[0] ?? now()->year);
        $month = (int) ($yearMonth[1] ?? now()->month);

        $evaluator = new EvaluateGroupCommission();
        $this->selectedGroupEvaluation = $evaluator->execute($group, $year, $month);
        $this->showGroupDetailModal = true;
    }

    public function claimGroupCommission(int $groupId): void
    {
        abort_unless($this->isManagementUser(), 403);
        $group = CommissionGroup::with(['leader', 'members.employee'])->findOrFail($groupId);
        $yearMonth = explode('-', $this->filterMonth ?: now()->format('Y-m'));
        $year = (int) ($yearMonth[0] ?? now()->year);
        $month = (int) ($yearMonth[1] ?? now()->month);

        $action = new ApproveGroupCommission();
        $result = $action->execute($group, $year, $month, auth()->user());

        if ($result['success']) {
            Notification::make()->title('Komisi Grup Berhasil Diklaim')->success()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Komisi Grup Diklaim',
                'body' => $result['message'],
            ]);
            $this->showGroupDetailModal = false;
        } else {
            Notification::make()->title('Gagal Klaim Komisi Grup')->danger()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'danger',
                'title' => 'Gagal Klaim Komisi Grup',
                'body' => $result['message'],
            ]);
        }
    }

    public function exportCsv()
    {
        abort_unless($this->isManagementUser(), 403);
        $yearMonth = explode('-', $this->filterMonth ?: now()->format('Y-m'));
        $year = (int) ($yearMonth[0] ?? now()->year);
        $month = (int) ($yearMonth[1] ?? now()->month);

        $employeesQuery = Employee::with(['user', 'branch'])->where('is_active', true);
        if ($this->filterBranchId) {
            $employeesQuery->where('branch_id', $this->filterBranchId);
        }
        $employees = $employeesQuery->orderBy('name', 'asc')->get();

        $csvFileName = "Rekap_Komisi_Sales_{$this->filterMonth}.csv";
        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename={$csvFileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($employees, $year, $month) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['NIK', 'Nama Karyawan', 'Cabang', 'Total Penjualan (Rp)', 'Total Komisi (Rp)', 'Status Approved (Rp)', 'Status Pending (Rp)']);

            foreach ($employees as $emp) {
                $logsQuery = SalesCommissionLog::where('employee_id', $emp->id)
                    ->whereYear('date', $year)
                    ->whereMonth('date', $month);

                $salesTotal = (float) $logsQuery->sum('sale_amount');
                $commTotal = (float) $logsQuery->sum('commission_amount');
                $approvedTotal = (float) (clone $logsQuery)->where('status', 'approved')->sum('commission_amount');
                $pendingTotal = (float) (clone $logsQuery)->where('status', 'pending')->sum('commission_amount');

                fputcsv($file, [
                    $emp->nik,
                    $emp->name,
                    $emp->branch?->name ?: 'Cabang Utama',
                    number_format($salesTotal, 0, '', ''),
                    number_format($commTotal, 0, '', ''),
                    number_format($approvedTotal, 0, '', ''),
                    number_format($pendingTotal, 0, '', ''),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function isManagementUser(): bool
    {
        return PermissionHelper::can(auth()->user(), 'fo.commissions.manage');
    }

    public function render()
    {
        $isManagement = $this->isManagementUser();
        $currentEmployee = auth()->user()?->employee;
        $branchId = BranchHelper::getActiveBranchId();
        $branch = Branch::where('is_active', true)->find($branchId);
        $selectedLogoUrl = ($branch && !empty($branch->logo_path) && trim($branch->logo_path) !== '')
            ? Storage::url($branch->logo_path)
            : null;

        $yearMonth = explode('-', $this->filterMonth ?: now()->format('Y-m'));
        $year = (int) ($yearMonth[0] ?? now()->year);
        $month = (int) ($yearMonth[1] ?? now()->month);

        $branches = $isManagement
            ? Branch::where('is_active', true)->get()
            : BranchHelper::getAllowedBranchesQuery()->get();
        $targetBranchId = $this->filterBranchId ?: $branchId;
        $products = Product::where('is_active', true)
            ->when($targetBranchId, fn ($q) => $q->whereHas('variants.branchStocks', fn ($bs) => $bs->where('branch_id', $targetBranchId)))
            ->orderBy('name', 'asc')
            ->get();
        $categories = SaleCategory::forBranch($targetBranchId)->orderBy('name', 'asc')->get();

        // Management can review all staff; regular users only see their own recap.
        $employeesQuery = Employee::with(['user', 'branch'])
            ->where('is_active', true);

        if (!$isManagement) {
            $employeesQuery->whereKey($currentEmployee?->id ?? 0);
        } elseif ($this->filterBranchId) {
            $employeesQuery->where('branch_id', $this->filterBranchId);
        }

        $employees = $employeesQuery->orderBy('name', 'asc')->get();

        // 1. Rekapitulasi Komisi Per Karyawan
        $recapData = collect();
        $totalSalesPeriod = 0.0;
        $totalCommissionPeriod = 0.0;
        $totalApprovedPeriod = 0.0;
        $totalPendingPeriod = 0.0;

        foreach ($employees as $emp) {
            $logsQuery = SalesCommissionLog::where('employee_id', $emp->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month);

            $salesTotal = (float) $logsQuery->sum('sale_amount');
            $commTotal = (float) $logsQuery->sum('commission_amount');
            $approvedTotal = (float) (clone $logsQuery)->where('status', 'approved')->sum('commission_amount');
            $pendingTotal = (float) (clone $logsQuery)->where('status', 'pending')->sum('commission_amount');
            $pendingCount = (clone $logsQuery)->where('status', 'pending')->count();

            $totalSalesPeriod += $salesTotal;
            $totalCommissionPeriod += $commTotal;
            $totalApprovedPeriod += $approvedTotal;
            $totalPendingPeriod += $pendingTotal;

            $recapData->push([
                'employee' => $emp,
                'sales_total' => $salesTotal,
                'commission_total' => $commTotal,
                'approved_total' => $approvedTotal,
                'pending_total' => $pendingTotal,
                'pending_count' => $pendingCount,
            ]);
        }

        // 2. Skema Komisi (Schemes)
        $schemesQuery = CommissionScheme::with(['branch', 'targetProduct', 'targetCategory', 'employees']);
        if ($this->filterBranchId) {
            $schemesQuery->where(function ($q) {
                $q->where('branch_id', $this->filterBranchId)
                    ->orWhereNull('branch_id');
            });
        }
        $schemes = $isManagement
            ? $schemesQuery->orderBy('id', 'desc')->get()
            : collect();

        // 3. Log Transaksi Komisi
        $logsQuery = SalesCommissionLog::with(['employee', 'sale', 'commissionScheme'])
            ->whereYear('date', $year)
            ->whereMonth('date', $month);

        if (!$isManagement) {
            $logsQuery->where('employee_id', $currentEmployee?->id ?? 0);
        } else {
            if ($this->filterBranchId) {
                $logsQuery->whereHas('employee', function ($q) {
                    $q->where('branch_id', $this->filterBranchId);
                });
            }

            if ($this->selectedEmployeeId) {
                $logsQuery->where('employee_id', $this->selectedEmployeeId);
            }
        }

        $logs = $logsQuery->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate($this->perPage > 0 ? $this->perPage : 1000);

        // Untracked / unavailable employee IDs for scheme assignment (1-on-1 constraint)
        $assignedIds = $isManagement ? \Illuminate\Support\Facades\DB::table('commission_scheme_employee')
            ->when($this->editingSchemeId, function ($q) {
                $q->where('commission_scheme_id', '!=', $this->editingSchemeId);
            })
            ->pluck('employee_id')
            ->toArray() : [];

        $legacyAssignedIds = $isManagement ? CommissionScheme::whereNotNull('employee_id')
            ->when($this->editingSchemeId, function ($q) {
                $q->where('id', '!=', $this->editingSchemeId);
            })
            ->pluck('employee_id')
            ->toArray() : [];

        $unavailableEmployeeIds = array_unique(array_merge($assignedIds, $legacyAssignedIds));

        // 4. Komisi Grup & Evaluasi Real-time
        $evaluatedGroups = [];
        if ($isManagement && $this->activeTab === 'groups') {
            $evaluator = new EvaluateGroupCommission();
            $groupsQuery = CommissionGroup::with(['leader', 'members.employee'])
                ->where('is_active', true);

            if ($this->filterBranchId) {
                $groupsQuery->where(function ($q) {
                    $q->where('branch_id', $this->filterBranchId)
                        ->orWhereNull('branch_id');
                });
            }

            $groups = $groupsQuery->orderBy('id', 'desc')->get();
            foreach ($groups as $grp) {
                $evaluatedGroups[] = $evaluator->execute($grp, $year, $month);
            }
        }

        return view('livewire.pos-commissions', [
            'selectedLogoUrl'        => $selectedLogoUrl,
            'branches'               => $branches,
            'products'               => $products,
            'categories'             => $categories,
            'employees'              => $employees,
            'unavailableEmployeeIds' => $unavailableEmployeeIds,
            'recapData'              => $recapData,
            'schemes'                => $schemes,
            'logs'                   => $logs,
            'evaluatedGroups'        => $evaluatedGroups,
            'totalSalesPeriod'       => $totalSalesPeriod,
            'totalCommissionPeriod'  => $totalCommissionPeriod,
            'totalApprovedPeriod'    => $totalApprovedPeriod,
            'totalPendingPeriod'     => $totalPendingPeriod,
        ])->layout('layouts.pos', ['title' => 'Manajemen Komisi Sales — POS']);
    }
}
