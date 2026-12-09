<?php

namespace App\Livewire;

use App\Actions\Employee\CompleteEmployeeTask;
use App\Actions\Employee\CreateEmployeeTask;
use App\Actions\Employee\UpdateEmployeeTask;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Notifications\NewEmployeeTaskNotification;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithPagination;

class PosEmployeeTasks extends Component
{
    use WithPagination;

    // ── Table State ──────────────────────────────────────────
    public string $search = '';
    public string $statusFilter = '';
    public string $typeFilter = '';

    // ── Form State ──────────────────────────────────────────
    public bool $showModal = false;
    public bool $isEdit = false;
    public bool $showDeleteModal = false;

    public $taskId = null;
    public $deletingId = null;

    public string $taskType = EmployeeTask::TYPE_TASK;
    public string $title = '';
    public string $description = '';
    public array $employee_ids = [];

    // ── Camera Completion Modal State ─────────────────────────
    public bool $showCameraModal = false;
    public ?int $completingTaskId = null;
    public string $completingTaskTitle = '';
    public string $completingEmployeeName = '';
    public string $completingBranchName = '';
    public ?string $completionPhotoDataUrl = null;
    public ?string $cameraSubmitError = null;

    // ── Proof Photo Preview Modal State ───────────────────────
    public bool $showPhotoPreviewModal = false;
    public ?int $previewTaskId = null;

    protected function rules(): array
    {
        $rules = [
            'taskType' => 'required|in:task,announcement',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ];

        if ($this->taskType === EmployeeTask::TYPE_TASK) {
            $rules['employee_ids'] = 'required|array|min:1';
            $rules['employee_ids.*'] = 'exists:employees,id';
        }

        return $rules;
    }

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.employee_tasks.view'), 403);
    }

    public function mount()
    {
        // Must be logged in
        if (!auth()->check()) {
            return redirect()->route('pos.login');
        }

        if ($completeTaskId = request()->query('complete_task')) {
            $task = $this->findAuthorizedTask((int) $completeTaskId);
            if ($task && ! $task->isAnnouncement() && in_array($task->status, ['pending', 'rejected'], true)) {
                $this->openCompletionCameraModal($task->id);
            }
        }
    }

    private function resolveActiveBranchId(): ?int
    {
        try {
            return BranchHelper::getActiveBranchId();
        } catch (\Throwable) {
            return null;
        }
    }

    private function scopeByActiveBranch(Builder $query, ?int $branchId = null): Builder
    {
        $branchId ??= $this->resolveActiveBranchId();
        if (! $branchId) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($branchId): void {
            $q->where('branch_id', $branchId)
                ->orWhere(function (Builder $fallback) use ($branchId): void {
                    $fallback->whereNull('branch_id')
                        ->whereHas('employee', fn (Builder $eq) => $eq->where('branch_id', $branchId));
                });
        });
    }

    private function findAuthorizedTask(int $id): ?EmployeeTask
    {
        return $this->scopeByActiveBranch(EmployeeTask::query()->with(['employee', 'branch', 'owner']))->find($id);
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingTypeFilter()
    {
        $this->resetPage();
    }

    public function openModal(string $defaultType = EmployeeTask::TYPE_TASK)
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.create'), 403);
        $this->resetValidation();
        $this->isEdit = false;
        $this->taskId = null;
        $this->taskType = in_array($defaultType, [EmployeeTask::TYPE_TASK, EmployeeTask::TYPE_ANNOUNCEMENT], true)
            ? $defaultType
            : EmployeeTask::TYPE_TASK;
        $this->title = '';
        $this->description = '';
        $this->employee_ids = [];
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    public function editTask($id)
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.edit'), 403);
        $this->resetValidation();
        $task = $this->findAuthorizedTask((int) $id);
        if ($task) {
            $this->isEdit = true;
            $this->taskId = $task->id;
            $this->taskType = $task->isAnnouncement() ? EmployeeTask::TYPE_ANNOUNCEMENT : EmployeeTask::TYPE_TASK;
            $this->title = $task->title;
            $this->description = (string) ($task->description ?? '');
            $this->employee_ids = $task->employee_id ? [$task->employee_id] : [];
            $this->showModal = true;
        }
    }

    public function saveTask()
    {
        abort_unless(PermissionHelper::can(auth()->user(), ($this->isEdit && $this->taskId) ? 'fo.employee_tasks.edit' : 'fo.employee_tasks.create'), 403);
        $this->validate();

        $activeBranchId = $this->resolveActiveBranchId();

        if ($this->isEdit && $this->taskId) {
            $task = $this->findAuthorizedTask((int) $this->taskId);
            if ($task) {
                app(UpdateEmployeeTask::class)->execute($task, [
                    'title' => $this->title,
                    'description' => $this->description,
                    'employee_id' => count($this->employee_ids) > 0 ? $this->employee_ids[0] : $task->employee_id,
                    'branch_id' => $activeBranchId,
                ]);

                FilamentNotification::make()
                    ->title('Berhasil')
                    ->body($task->isAnnouncement() ? 'Informasi berhasil diperbarui.' : 'Tugas berhasil diperbarui.')
                    ->success()
                    ->send();
            }
        } else {
            app(CreateEmployeeTask::class)->execute([
                'type' => $this->taskType,
                'title' => $this->title,
                'description' => $this->description,
                'employee_ids' => $this->employee_ids,
                'branch_id' => $activeBranchId,
            ]);

            FilamentNotification::make()
                ->title('Berhasil')
                ->body($this->taskType === EmployeeTask::TYPE_ANNOUNCEMENT
                    ? 'Informasi global berhasil dibuat dan dikirim ke notifikasi karyawan.'
                    : 'Tugas berhasil dibuat dan dikirim ke karyawan.')
                ->success()
                ->send();
        }

        $this->closeModal();
    }

    public function approveTask($id)
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.edit'), 403);
        $task = $this->findAuthorizedTask((int) $id);
        if ($task && $task->status === 'completed') {
            $task->update(['status' => 'approved']);
            if ($this->previewTaskId === (int) $id) {
                $this->closePhotoPreviewModal();
            }

            FilamentNotification::make()
                ->title('Tugas Disetujui')
                ->success()
                ->send();
        }
    }

    public function rejectTask($id)
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.edit'), 403);
        $task = $this->findAuthorizedTask((int) $id);
        if ($task && ($task->status === 'completed' || $task->status === 'pending')) {
            $task->update(['status' => 'rejected']);
            if ($this->previewTaskId === (int) $id) {
                $this->closePhotoPreviewModal();
            }

            // Re-send notification so they fix it
            if ($task->employee && $task->employee->user) {
                Notification::send($task->employee->user, new NewEmployeeTaskNotification($task));
            }

            FilamentNotification::make()
                ->title('Tugas Ditolak')
                ->warning()
                ->send();
        }
    }

    /**
     * Triggering completion opens mandatory live-camera proof modal instead of completing directly.
     */
    public function markAsDone($id): void
    {
        $this->openCompletionCameraModal((int) $id);
    }

    public function openCompletionCameraModal(int $id): void
    {
        $task = $this->findAuthorizedTask($id);
        abort_unless(
            $task && $task->employee && (int) $task->employee->user_id === (int) auth()->id(),
            403
        );

        if (! $task || $task->isAnnouncement() || ! in_array($task->status, ['pending', 'rejected'], true)) {
            return;
        }

        $this->dispatch('close-notifications');

        $activeBranchId = $this->resolveActiveBranchId();
        $branch = $task->branch ?: ($activeBranchId ? Branch::find($activeBranchId) : null);

        $this->resetValidation('completionPhotoDataUrl');
        $this->cameraSubmitError = null;
        $this->completingTaskId = $task->id;
        $this->completingTaskTitle = (string) $task->title;
        $this->completingEmployeeName = (string) ($task->employee?->name ?? auth()->user()?->name ?? 'Karyawan');
        $this->completingBranchName = (string) ($branch?->name ?? 'Cabang');
        $this->completionPhotoDataUrl = null;
        $this->showCameraModal = true;
    }

    public function closeCameraModal(): void
    {
        $this->showCameraModal = false;
        $this->completingTaskId = null;
        $this->completingTaskTitle = '';
        $this->completingEmployeeName = '';
        $this->completingBranchName = '';
        $this->completionPhotoDataUrl = null;
        $this->cameraSubmitError = null;
        $this->resetValidation('completionPhotoDataUrl');
    }

    public function submitTaskCompletion(CompleteEmployeeTask $completeEmployeeTask): void
    {
        $this->cameraSubmitError = null;

        if (! $this->completingTaskId) {
            return;
        }

        $task = $this->findAuthorizedTask((int) $this->completingTaskId);
        abort_unless($task !== null, 404);

        try {
            $completeEmployeeTask->execute(
                $task,
                (string) ($this->completionPhotoDataUrl ?? ''),
                $this->resolveActiveBranchId()
            );

            $this->closeCameraModal();

            FilamentNotification::make()
                ->title('Berhasil')
                ->body('Tugas ditandai selesai dengan foto bukti kamera & timestamp server (Menunggu Approve).')
                ->success()
                ->send();

            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Foto bukti tersimpan & tugas menantikan persetujuan.',
            ]);
        } catch (InvalidArgumentException $e) {
            $this->cameraSubmitError = $e->getMessage();
            $this->addError('completionPhotoDataUrl', $e->getMessage());
        }
    }

    public function openPhotoPreviewModal(int $id): void
    {
        $task = $this->findAuthorizedTask($id);
        abort_unless($task !== null, 404);

        $this->previewTaskId = $task->id;
        $this->showPhotoPreviewModal = true;
    }

    public function closePhotoPreviewModal(): void
    {
        $this->showPhotoPreviewModal = false;
        $this->previewTaskId = null;
    }

    public function confirmDelete($id)
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.delete'), 403);
        $task = $this->findAuthorizedTask((int) $id);
        abort_unless($task !== null, 404);
        $this->deletingId = $task->id;
        $this->showDeleteModal = true;
    }

    public function destroyTask()
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employee_tasks.delete'), 403);
        if ($this->deletingId) {
            $task = $this->findAuthorizedTask((int) $this->deletingId);
            if ($task) {
                $task->delete();
                
                FilamentNotification::make()
                    ->title('Berhasil')
                    ->body('Tugas berhasil dihapus.')
                    ->success()
                    ->send();
            }
        }
        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render()
    {
        $user = auth()->user();
        $activeBranchId = $this->resolveActiveBranchId();

        $query = $this->scopeByActiveBranch(
            EmployeeTask::query()->with(['employee', 'owner', 'branch']),
            $activeBranchId
        )
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('title', 'like', '%' . $this->search . '%')
                        ->orWhereHas('employee', function ($eq) {
                            $eq->where('name', 'like', '%' . $this->search . '%');
                        });
                });
            })
            ->when($this->typeFilter, function ($q) {
                $q->where('type', $this->typeFilter);
            })
            ->when($this->statusFilter, function ($q) {
                $q->where('status', $this->statusFilter);
            });

        if (PermissionHelper::can($user, ['fo.employee_tasks.create', 'fo.employee_tasks.edit', 'fo.employee_tasks.delete'])) {
            $query->where(function ($sub) use ($user) {
                $sub->where('owner_id', $user->id)
                    ->orWhere('type', EmployeeTask::TYPE_ANNOUNCEMENT)
                    ->orWhereHas('employee', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
            });
        } else {
            // Employee view (sees own tasks OR global announcements strictly in active branch)
            $query->where(function ($sub) use ($user) {
                $sub->where('type', EmployeeTask::TYPE_ANNOUNCEMENT)
                    ->orWhereHas('employee', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
            });
        }

        $tasks = $query->latest()->paginate(15);
        $employees = Employee::where('is_active', true)
            ->when($activeBranchId, fn($q) => $q->where('branch_id', $activeBranchId))
            ->whereHas('user', function ($query) {
                $query->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('name', ['owner', 'Owner']);
                });
            })
            ->get();

        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($branch->logo_path)
            : null;

        $previewTask = $this->previewTaskId
            ? $this->findAuthorizedTask((int) $this->previewTaskId)
            : null;

        return view('livewire.pos-employee-tasks', [
            'tasks' => $tasks,
            'employees' => $employees,
            'selectedLogoUrl' => $selectedLogoUrl,
            'previewTask' => $previewTask,
        ])->layout('layouts.pos', ['title' => 'Tugas Karyawan - POS']);
    }
}
