<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\SaleCategory;
use App\Models\Branch;
use App\Actions\SaleCategory\CreateSaleCategory;
use App\Actions\SaleCategory\UpdateSaleCategory;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Filament\Notifications\Notification;

class PosSaleCategories extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.sale_categories.view'), 403);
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
    public string $name = '';
    public string $prefix = '';
    public string $start_alphabet = 'A';
    public string $end_alphabet = 'Z';
    public int $digit_length = 4;
    public bool $is_default = false;
    public bool $show_in_sales_report_default = false;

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
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.create'), 403);
        $this->reset(['name', 'prefix', 'start_alphabet', 'end_alphabet', 'digit_length', 'is_default', 'show_in_sales_report_default', 'editingId', 'isEditing']);
        $this->showModal = true;
    }

    // ── Modal: Buka Form Edit ────────────────────────────────────────────
    public function openEdit(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.edit'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $category = SaleCategory::forBranch($branchId)->findOrFail($id);

        $this->editingId = $id;
        $this->isEditing = true;
        $this->name      = $category->name;
        $this->prefix    = $category->prefix ?? '';
        $this->start_alphabet = $category->start_alphabet ?? 'A';
        $this->end_alphabet = $category->end_alphabet ?? 'Z';
        $this->digit_length = $category->digit_length ?? 4;
        $this->is_default = (bool) $category->is_default;
        $this->show_in_sales_report_default = (bool) $category->show_in_sales_report_default;

        $this->showModal = true;
    }

    // ── Simpan (Create / Update) ─────────────────────────────────────────
    public function save(CreateSaleCategory $createAction, UpdateSaleCategory $updateAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), $this->isEditing ? 'fo.sale_categories.edit' : 'fo.sale_categories.create'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sale_categories', 'name')
                    ->where(fn ($query) => $branchId ? $query->where('branch_id', $branchId) : $query->whereNull('branch_id'))
                    ->ignore($this->editingId),
            ],
            'prefix' => 'nullable|string|max:50',
            'start_alphabet' => 'required|string|alpha|max:5',
            'end_alphabet' => 'required|string|alpha|max:5',
            'digit_length' => 'required|integer|min:3|max:10',
            'is_default' => 'boolean',
            'show_in_sales_report_default' => 'boolean',
        ];

        $this->validate($rules, [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Nama kategori sudah terdaftar di cabang ini.',
        ]);

        // Preserve exact prefix casing as typed; strip only whitespace and trailing '-' to prevent double dashes
        $normalizedPrefix = rtrim(trim($this->prefix), '-');

        $data = [
            'branch_id' => $branchId ?: null,
            'name' => $this->name,
            'prefix' => $normalizedPrefix !== '' ? $normalizedPrefix : null,
            'start_alphabet' => strtoupper($this->start_alphabet),
            'end_alphabet' => strtoupper($this->end_alphabet),
            'digit_length' => $this->digit_length,
            'is_default' => $this->is_default,
            'show_in_sales_report_default' => $this->show_in_sales_report_default,
        ];

        if ($this->isEditing) {
            $category = SaleCategory::forBranch($branchId)->findOrFail($this->editingId);
            $updateAction->execute($category, $data);
            Notification::make()->title('Kategori Penjualan Berhasil Diperbarui')->success()->send();
            $this->dispatch('toast', type: 'success', message: 'Kategori Penjualan Berhasil Diperbarui');
        } else {
            $createAction->execute($data);
            Notification::make()->title('Kategori Penjualan Berhasil Ditambahkan')->success()->send();
            $this->dispatch('toast', type: 'success', message: 'Kategori Penjualan Berhasil Ditambahkan');
        }

        $this->showModal = false;
        $this->resetPage();
    }

    // ── Switch Default Kategori POS ──────────────────────────────────────
    public function toggleDefault(int $id, UpdateSaleCategory $updateAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.edit'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $category = SaleCategory::forBranch($branchId)->findOrFail($id);
        $newState = ! (bool) $category->is_default;

        $updateAction->execute($category, ['is_default' => $newState]);

        $msg = $newState
            ? "Kategori \"{$category->name}\" dijadikan default."
            : "Status default untuk \"{$category->name}\" dinonaktifkan.";

        Notification::make()->title($msg)->success()->send();
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    // ── Switch Default Laporan Penjualan (Multi-Category) ────────────────
    public function toggleReportDefault(int $id, UpdateSaleCategory $updateAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.edit'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $category = SaleCategory::forBranch($branchId)->findOrFail($id);
        $newState = ! (bool) $category->show_in_sales_report_default;

        $updateAction->execute($category, ['show_in_sales_report_default' => $newState]);

        $msg = $newState
            ? "Kategori \"{$category->name}\" ditampilkan sebagai default di Laporan Penjualan."
            : "Status default laporan untuk \"{$category->name}\" dinonaktifkan.";

        Notification::make()->title($msg)->success()->send();
        $this->dispatch('toast', type: 'success', message: $msg);
    }

    // ── Konfirmasi Hapus ─────────────────────────────────────────────────
    public function confirmDelete(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.delete'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        SaleCategory::forBranch($branchId)->findOrFail($id);
        $this->deletingId      = $id;
        $this->showDeleteModal = true;
    }

    public function destroy(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sale_categories.delete'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $category = SaleCategory::forBranch($branchId)->findOrFail($this->deletingId);

        // Check if this category is currently used by any sales in this branch
        $existsInSales = \App\Models\Sale::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where(function ($q) use ($category) {
                $q->where('sale_category_id', $category->id)
                    ->orWhere('sale_category', $category->name);
            })
            ->exists();
        if ($existsInSales) {
            Notification::make()->title('Gagal Hapus')->body('Kategori penjualan ini telah digunakan dalam transaksi penjualan.')->danger()->send();
            $this->dispatch('toast', type: 'error', message: 'Kategori penjualan ini telah digunakan dalam transaksi penjualan.');
            $this->showDeleteModal = false;
            return;
        }

        $category->delete();

        Notification::make()->title('Kategori Penjualan Berhasil Dihapus')->success()->send();
        $this->dispatch('toast', type: 'success', message: 'Kategori Penjualan Berhasil Dihapus');

        $this->showDeleteModal = false;
        $this->deletingId      = null;
        $this->resetPage();
    }

    // ── Render ───────────────────────────────────────────────────────────
    public function render()
    {
        $userBranchId = BranchHelper::getActiveBranchId();

        $categories = SaleCategory::forBranch($userBranchId)
            ->when($this->search, fn ($q) =>
                $q->where('name', 'like', "%{$this->search}%")
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage > 0 ? $this->perPage : 1000);

        // Logo untuk sidebar
        $branch          = $userBranchId ? Branch::find($userBranchId) : null;
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($branch->logo_path)
            : null;

        return view('livewire.pos-sale-categories', [
            'categories'      => $categories,
            'selectedLogoUrl' => $selectedLogoUrl,
        ])->layout('layouts.pos', ['title' => 'Kategori Penjualan — POS']);
    }
}
