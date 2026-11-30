<?php

namespace App\Livewire;

use App\Actions\Employee\CreateEmployee;
use App\Actions\Employee\UpdateEmployee;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Component;
use Livewire\WithPagination;

class PosEmployees extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.employees.view'), 403);
    }

    // ── State Tabel & Pencarian ──────────────────────────────────────────
    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';
    public int $perPage = 15;

    // ── State Modal ──────────────────────────────────────────────────────
    public bool $showModal = false;
    public bool $isEditing  = false;
    public ?int $editingId  = null;

    // ── State Form ───────────────────────────────────────────────────────
    public string $nik = '';
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public ?string $join_date = null;
    public int $monthly_off_days_quota = 4;
    public float|int|string $basic_salary = 0;
    public ?int $branch_id = null;
    public ?int $user_id = null;
    public bool $is_active = true;

    // ── State Konfirmasi Hapus ───────────────────────────────────────────
    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;

    // ── Lifecycle ────────────────────────────────────────────────────────
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->resetPage();
    }

    // ── Sorting ──────────────────────────────────────────────────────────
    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField     = $field;
            $this->sortDirection = 'asc';
        }
    }

    // ── Modal: Buka Form Tambah ──────────────────────────────────────────
    public function openCreate(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employees.create'), 403);
        $this->reset([
            'nik', 'name', 'phone', 'email', 'address', 'join_date',
            'branch_id', 'user_id', 'editingId', 'isEditing'
        ]);
        $this->monthly_off_days_quota = 4;
        $this->basic_salary = 0;
        $this->branch_id = \App\Helpers\BranchHelper::getActiveBranchId();
        $this->is_active = true;
        $this->join_date = now()->format('Y-m-d');
        $this->showModal = true;
    }

    // ── Modal: Buka Form Edit ────────────────────────────────────────────
    public function openEdit(int $id): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employees.edit'), 403);
        $employee = Employee::findOrFail($id);

        if (! PermissionHelper::isOwnerOrManager(auth()->user())) {
            abort_unless((int) $employee->user_id === (int) auth()->id(), 403);
        }

        $this->editingId              = $id;
        $this->isEditing              = true;
        $this->nik                    = $employee->nik ?? '';
        $this->name                   = $employee->name ?? '';
        $this->phone                  = $employee->phone ?? '';
        $this->email                  = $employee->email ?? '';
        $this->address                = $employee->address ?? '';
        $this->join_date              = $employee->join_date?->format('Y-m-d');
        $this->monthly_off_days_quota = $employee->monthly_off_days_quota ?? 4;
        $this->basic_salary           = PermissionHelper::can(auth()->user(), 'hr.view_salary') ? (float) ($employee->basic_salary ?? 0) : 0;
        $this->branch_id              = $employee->branch_id;
        $this->user_id                = $employee->user_id;
        $this->is_active              = (bool) $employee->is_active;

        $this->showModal = true;
    }

    // ── Simpan (Create / Update) ─────────────────────────────────────────
    public function save(CreateEmployee $createEmployee, UpdateEmployee $updateEmployee): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), ($this->isEditing && $this->editingId) ? 'fo.employees.edit' : 'fo.employees.create'), 403);
        $canViewSalary = PermissionHelper::can(auth()->user(), 'hr.view_salary');
        $rules = [
            'name'                   => 'required|string|max:255',
            'nik'                    => 'nullable|string|max:50|unique:employees,nik,' . ($this->editingId ?? 'NULL'),
            'phone'                  => 'nullable|string|max:50',
            'email'                  => 'nullable|email|max:255',
            'monthly_off_days_quota' => 'required|integer|min:0',
            'basic_salary'           => $canViewSalary ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'branch_id'              => 'nullable|exists:branches,id',
            'user_id'                => 'nullable|exists:users,id',
        ];

        $validated = $this->validate($rules);
        $validated['address']   = $this->address;
        $validated['join_date'] = $this->join_date ?: null;
        $validated['is_active'] = $this->is_active;

        try {
            if ($this->isEditing && $this->editingId) {
                $employee = Employee::findOrFail($this->editingId);
                if (! PermissionHelper::isOwnerOrManager(auth()->user())) {
                    abort_unless((int) $employee->user_id === (int) auth()->id(), 403);
                    $validated['branch_id'] = $employee->branch_id;
                    $validated['user_id'] = $employee->user_id;
                    $validated['monthly_off_days_quota'] = $employee->monthly_off_days_quota;
                    $validated['is_active'] = (bool) $employee->is_active;
                }
                if (! $canViewSalary) {
                    $validated['basic_salary'] = (float) ($employee->basic_salary ?? 0);
                }
                $updateEmployee->execute($employee, $validated);

                $this->dispatch('toast', [
                    'type'  => 'success',
                    'title' => 'Karyawan Diperbarui',
                    'body'  => "Data karyawan \"{$this->name}\" berhasil diperbarui."
                ]);

                Notification::make()
                    ->title('Karyawan Diperbarui')
                    ->body("Data karyawan \"{$this->name}\" berhasil diperbarui.")
                    ->success()
                    ->send();
            } else {
                if (! $canViewSalary) {
                    $validated['basic_salary'] = 0;
                }
                $createEmployee->execute($validated);

                $this->dispatch('toast', [
                    'type'  => 'success',
                    'title' => 'Karyawan Ditambahkan',
                    'body'  => "Karyawan baru \"{$this->name}\" berhasil ditambahkan."
                ]);

                Notification::make()
                    ->title('Karyawan Dibuat')
                    ->body("Karyawan baru \"{$this->name}\" berhasil ditambahkan.")
                    ->success()
                    ->send();
            }

            $this->showModal = false;
        } catch (\Throwable $e) {
            $this->dispatch('toast', [
                'type'  => 'error',
                'title' => 'Gagal Menyimpan Data',
                'body'  => $e->getMessage()
            ]);
        }
    }

    // ── Hapus ────────────────────────────────────────────────────────────
    public function confirmDelete(int $id): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employees.delete'), 403);
        $this->deletingId      = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.employees.delete'), 403);
        if ($this->deletingId) {
            try {
                $employee = Employee::findOrFail($this->deletingId);
                $name     = $employee->name;
                $employee->delete();

                $this->dispatch('toast', [
                    'type'  => 'success',
                    'title' => 'Karyawan Dihapus',
                    'body'  => "Data karyawan \"{$name}\" berhasil dihapus."
                ]);

                Notification::make()
                    ->title('Karyawan Dihapus')
                    ->body("Data karyawan \"{$name}\" berhasil dihapus.")
                    ->success()
                    ->send();
            } catch (\Throwable $e) {
                $this->dispatch('toast', [
                    'type'  => 'error',
                    'title' => 'Gagal Menghapus Data',
                    'body'  => $e->getMessage()
                ]);
            }
        }

        $this->showDeleteModal = false;
        $this->deletingId      = null;
    }

    // ── Render ───────────────────────────────────────────────────────────
    public function render()
    {
        $isOwnerOrManager = PermissionHelper::isOwnerOrManager(auth()->user());
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $query = Employee::with(['user.roles', 'branch'])
            ->when($activeBranchId, fn ($q) => $q->where('branch_id', $activeBranchId))
            ->when(! $isOwnerOrManager, fn ($q) => $q->where('user_id', auth()->id()));

        if (!empty(trim($this->search))) {
            $searchTerm = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('nik', 'like', $searchTerm)
                  ->orWhere('phone', 'like', $searchTerm)
                  ->orWhere('email', 'like', $searchTerm);
            });
        }

        $employees = $query->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage > 0 ? $this->perPage : 1000);

        $branches = \App\Helpers\BranchHelper::getAllowedBranchesQuery()->where('is_active', true)->get();

        $isOwner = PermissionHelper::isOwner(auth()->user());
        $usersQuery = User::where('is_active', true);
        if (!$isOwnerOrManager) {
            $usersQuery->whereKey(auth()->id());
        } elseif (!$isOwner) {
            $usersQuery->when($activeBranchId, fn ($q) => $q->whereHas('branches', fn ($sq) => $sq->where('branches.id', $activeBranchId)))
                ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['owner', 'Owner']));
        }
        $users = $usersQuery->orderBy('name')->get();

        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($branch->logo_path)
            : null;

        return view('livewire.pos-employees', [
            'employees'       => $employees,
            'branches'        => $branches,
            'users'           => $users,
            'selectedLogoUrl' => $selectedLogoUrl,
        ])->layout('layouts.pos', ['title' => 'Data Karyawan — POS Diego Music Store']);
    }
}
