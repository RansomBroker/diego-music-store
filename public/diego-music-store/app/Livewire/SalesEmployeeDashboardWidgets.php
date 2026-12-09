<?php

namespace App\Livewire;

use App\Actions\SalesDashboard\GetSalesEmployeeDashboardData;
use App\Helpers\PermissionHelper;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SalesEmployeeDashboardWidgets extends Component
{
    public ?int $selectedEmployeeId = null;

    public function mount(): void
    {
        $user = Auth::user();
        $isOwner = PermissionHelper::isOwner($user);

        if (! $isOwner) {
            $this->selectedEmployeeId = $user?->employee?->id
                ?? ($user ? Employee::where('user_id', $user->id)->value('id') : null);

            return;
        }

        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $firstEmp = $this->resolveSalesEmployees($activeBranchId)->first();
        $this->selectedEmployeeId = $firstEmp?->id;
    }

    private function resolveSalesEmployees(?int $branchId)
    {
        $salesQueueUserIds = \App\Models\SalesQueueMember::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allActive = Employee::with(['user.roles', 'commissionSchemes'])
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->withActiveUser(excludeOwners: true)
            ->orderBy('name', 'asc')
            ->get();

        return $allActive->filter(function (Employee $emp) use ($salesQueueUserIds): bool {
            $hasSalesRole = $emp->user && $emp->user->roles->contains(
                fn ($r) => str_contains(strtolower((string) $r->name), 'sales')
            );
            $inSalesQueue = $emp->user_id && in_array((int) $emp->user_id, $salesQueueUserIds, true);
            $hasScheme = $emp->commissionSchemes->isNotEmpty();

            return $hasSalesRole || $inSalesQueue || $hasScheme;
        })->values();
    }

    public function render(GetSalesEmployeeDashboardData $action)
    {
        $currentUser = Auth::user();
        $isOwner = PermissionHelper::isOwner($currentUser);

        if (! $isOwner) {
            $ownEmployee = $currentUser?->employee
                ?: ($currentUser ? Employee::with('user')->where('user_id', $currentUser->id)->first() : null);

            // Kunci ketat ke data karyawan yang sedang login agar tidak bisa melihat performa staf lain
            $this->selectedEmployeeId = $ownEmployee?->id;

            $dashboardData = $action->execute($currentUser, $ownEmployee?->id);

            return view('livewire.sales-employee-dashboard-widgets', array_merge($dashboardData, [
                'currentUser'        => $currentUser,
                'user'               => $currentUser,
                'isOwner'            => false,
                'employeesList'      => collect(),
                'selectedEmployee'   => $ownEmployee,
                'selectedEmployeeId' => $ownEmployee?->id,
            ]));
        }

        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        // Daftar khusus staf sales aktif (user aktif & non-owner) di cabang aktif untuk dipilih Owner
        $employeesList = $this->resolveSalesEmployees($activeBranchId);

        if ($this->selectedEmployeeId && ! $employeesList->contains('id', $this->selectedEmployeeId)) {
            $this->selectedEmployeeId = $employeesList->first()?->id;
        }

        // Ambil data karyawan yang sedang dipilih
        $targetEmployee = $this->selectedEmployeeId ? Employee::with('user')->find($this->selectedEmployeeId) : null;
        $targetUser = $targetEmployee?->user;

        $dashboardData = $action->execute($targetUser, $this->selectedEmployeeId);

        return view('livewire.sales-employee-dashboard-widgets', array_merge($dashboardData, [
            'currentUser'        => $currentUser,
            'user'               => $targetUser ?: $currentUser,
            'isOwner'            => true,
            'employeesList'      => $employeesList,
            'selectedEmployee'   => $targetEmployee,
            'selectedEmployeeId' => $this->selectedEmployeeId,
        ]));
    }
}
