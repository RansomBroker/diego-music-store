<?php

namespace App\Actions\Employee;

use App\Helpers\PermissionHelper;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\User;
use App\Notifications\NewEmployeeTaskNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class CreateEmployeeTask
{
    /**
     * Create either per-employee task(s) or a branch-scoped global announcement.
     *
     * @param  array{type?: string, title: string, description?: ?string, employee_ids?: array<int, int|string>, branch_id?: ?int}  $data
     * @return Collection<int, EmployeeTask>
     */
    public function execute(array $data): Collection
    {
        $owner = Auth::user();
        abort_unless($owner !== null, 403);
        PermissionHelper::enforceActionPermission($owner, 'fo.employee_tasks.create');

        $type = ($data['type'] ?? EmployeeTask::TYPE_TASK) === EmployeeTask::TYPE_ANNOUNCEMENT
            ? EmployeeTask::TYPE_ANNOUNCEMENT
            : EmployeeTask::TYPE_TASK;
        $title = trim((string) ($data['title'] ?? ''));
        $description = isset($data['description']) ? trim((string) $data['description']) : null;
        $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;

        if ($title === '') {
            throw new InvalidArgumentException('Judul wajib diisi.');
        }

        return DB::transaction(function () use ($owner, $type, $title, $description, $branchId, $data): Collection {
            if ($type === EmployeeTask::TYPE_ANNOUNCEMENT) {
                $announcement = EmployeeTask::create([
                    'owner_id' => $owner->id,
                    'employee_id' => null,
                    'branch_id' => $branchId,
                    'type' => EmployeeTask::TYPE_ANNOUNCEMENT,
                    'title' => $title,
                    'description' => $description,
                    'status' => 'approved',
                ]);

                $recipients = User::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $owner->id)
                    ->when($branchId, function ($q) use ($branchId) {
                        $q->where(function ($sub) use ($branchId) {
                            $sub->whereHas('employee', fn ($eq) => $eq->where('branch_id', $branchId)->where('is_active', true))
                                ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId));
                        });
                    })
                    ->get()
                    ->unique('id')
                    ->values();

                if ($recipients->isNotEmpty()) {
                    Notification::send($recipients, new NewEmployeeTaskNotification($announcement));
                }

                return collect([$announcement]);
            }

            $employeeIds = collect($data['employee_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            if ($employeeIds->isEmpty()) {
                throw new InvalidArgumentException('Minimal pilih 1 karyawan untuk tugas.');
            }

            $created = collect();
            foreach ($employeeIds as $employeeId) {
                $employee = Employee::query()
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->findOrFail($employeeId);

                $task = EmployeeTask::create([
                    'owner_id' => $owner->id,
                    'employee_id' => $employee->id,
                    'branch_id' => $employee->branch_id ?: $branchId,
                    'type' => EmployeeTask::TYPE_TASK,
                    'title' => $title,
                    'description' => $description,
                    'status' => 'pending',
                ]);

                if ($task->employee && $task->employee->user) {
                    Notification::send($task->employee->user, new NewEmployeeTaskNotification($task));
                }

                $created->push($task);
            }

            return $created;
        });
    }
}

