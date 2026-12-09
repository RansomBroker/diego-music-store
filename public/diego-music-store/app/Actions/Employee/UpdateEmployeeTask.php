<?php

namespace App\Actions\Employee;

use App\Helpers\PermissionHelper;
use App\Models\Employee;
use App\Models\EmployeeTask;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UpdateEmployeeTask
{
    /**
     * Update an existing EmployeeTask or global announcement within its branch.
     *
     * @param  array{title: string, description?: ?string, employee_id?: ?int, branch_id?: ?int}  $data
     */
    public function execute(EmployeeTask $task, array $data): EmployeeTask
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);
        PermissionHelper::enforceActionPermission($user, 'fo.employee_tasks.edit');

        $activeBranchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : $task->branch_id;

        return DB::transaction(function () use ($task, $data, $activeBranchId): EmployeeTask {
            if ($task->isAnnouncement()) {
                $task->update([
                    'title' => trim((string) $data['title']),
                    'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                    'branch_id' => $activeBranchId,
                ]);

                return $task->fresh();
            }

            $employeeId = ! empty($data['employee_id']) ? (int) $data['employee_id'] : (int) $task->employee_id;
            $employee = Employee::query()
                ->when($activeBranchId, fn ($q) => $q->where('branch_id', $activeBranchId))
                ->findOrFail($employeeId);

            $task->update([
                'title' => trim((string) $data['title']),
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'employee_id' => $employee->id,
                'branch_id' => $employee->branch_id ?: $activeBranchId,
            ]);

            return $task->fresh(['employee', 'branch', 'owner']);
        });
    }
}

