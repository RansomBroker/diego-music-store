<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\PaymentMethod;
use App\Models\Account;
use App\Models\Branch;
use App\Actions\PaymentMethod\CreatePaymentMethod;
use App\Actions\PaymentMethod\UpdatePaymentMethod;
use App\Helpers\PermissionHelper;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class PosPaymentMethods extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.payment_methods.view'), 403);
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
    public bool $editingHasChildren = false;

    // ── State Form ───────────────────────────────────────────────────────
    public string $name = '';
    public string $code = '';
    public ?int $parent_id = null;
    public ?int $account_id = null;
    public bool $is_active = true;
    public bool $is_default = false;
    public array $quick_amounts = [];
    public string $quickAmountInput = '';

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
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.payment_methods.create'), 403);
        $this->reset(['name', 'code', 'parent_id', 'account_id', 'is_active', 'is_default', 'quick_amounts', 'quickAmountInput', 'editingId', 'isEditing', 'editingHasChildren']);
        $this->showModal = true;
    }

    // ── Modal: Buka Form Edit ────────────────────────────────────────────
    public function openEdit(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.payment_methods.edit'), 403);
        $method = PaymentMethod::withCount('children')->findOrFail($id);

        $this->editingId          = $id;
        $this->isEditing          = true;
        $this->editingHasChildren = $method->children_count > 0;
        $this->name               = $method->name;
        $this->code               = $method->code;
        $this->parent_id          = $this->editingHasChildren ? null : $method->parent_id;
        $this->account_id         = $this->editingHasChildren ? null : $method->account_id;
        $this->is_active          = (bool) $method->is_active;
        $this->is_default         = (bool) $method->is_default;
        $this->quick_amounts      = $method->getQuickAmountsList();
        $this->quickAmountInput   = '';

        $this->showModal = true;
    }

    public function addQuickAmount(): void
    {
        $parsed = (int) \App\Helpers\FormatHelper::parseRupiah($this->quickAmountInput);
        if ($parsed <= 0) {
            $this->addError('quickAmountInput', 'Nominal cepat harus lebih dari 0.');
            return;
        }

        $this->resetErrorBag('quickAmountInput');
        $this->quick_amounts = PaymentMethod::normalizeQuickAmounts(array_merge($this->quick_amounts, [$parsed])) ?? [];
        $this->quickAmountInput = '';
    }

    public function removeQuickAmount(int $index): void
    {
        if (array_key_exists($index, $this->quick_amounts)) {
            unset($this->quick_amounts[$index]);
            $this->quick_amounts = array_values($this->quick_amounts);
        }
    }

    // ── Simpan (Create / Update) ─────────────────────────────────────────
    public function save(CreatePaymentMethod $createAction, UpdatePaymentMethod $updateAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), $this->isEditing ? 'fo.payment_methods.edit' : 'fo.payment_methods.create'), 403);
        if ($this->isEditing && $this->parent_id && $this->parent_id === $this->editingId) {
            $this->addError('parent_id', 'Metode pembayaran tidak bisa menjadi parent untuk dirinya sendiri.');
            return;
        }

        if ($this->isEditing && $this->editingHasChildren) {
            $this->parent_id = null;
            $this->account_id = null;
        }

        $rules = [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:payment_methods,code,' . ($this->editingId ?? 'NULL'),
            'parent_id' => 'nullable|exists:payment_methods,id',
            'account_id' => ($this->parent_id ? 'required' : 'nullable') . '|exists:accounts,id',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'quick_amounts' => 'nullable|array',
            'quick_amounts.*' => 'integer|min:1',
        ];

        $this->validate($rules, [
            'name.required' => 'Nama metode pembayaran wajib diisi.',
            'code.required' => 'Kode unik wajib diisi.',
            'code.unique'   => 'Kode unik sudah terdaftar.',
            'account_id.required' => 'Akun Akuntansi (COA) wajib dipilih untuk sub-metode pembayaran.',
        ]);

        $data = [
            'name' => $this->name,
            'code' => $this->code,
            'parent_id' => $this->parent_id,
            'account_id' => $this->account_id,
            'is_active' => $this->is_active,
            'is_default' => $this->parent_id ? $this->is_default : false,
            'quick_amounts' => $this->parent_id ? null : PaymentMethod::normalizeQuickAmounts($this->quick_amounts),
        ];

        if ($this->isEditing) {
            $method = PaymentMethod::findOrFail($this->editingId);
            $updateAction->execute($method, $data);
            Notification::make()->title('Metode Pembayaran Berhasil Diperbarui')->success()->send();
            $this->dispatch('toast', type: 'success', title: 'Berhasil', body: 'Metode Pembayaran Berhasil Diperbarui');
        } else {
            $createAction->execute($data);
            Notification::make()->title('Metode Pembayaran Berhasil Ditambahkan')->success()->send();
            $this->dispatch('toast', type: 'success', title: 'Berhasil', body: 'Metode Pembayaran Berhasil Ditambahkan');
        }

        $this->showModal = false;
        $this->resetPage();
    }

    // ── Switch Default Sub-Metode per Group ──────────────────────────────
    public function toggleDefault(int $id, UpdatePaymentMethod $updateAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.payment_methods.edit'), 403);
        $method = PaymentMethod::with('parent')->findOrFail($id);

        if (! $method->parent_id) {
            return;
        }

        $newState = ! (bool) $method->is_default;
        $updateAction->execute($method, ['is_default' => $newState]);

        $groupName = $method->parent?->name ?? 'Group';
        $msg = $newState
            ? "Sub-metode \"{$method->name}\" dijadikan default untuk {$groupName}."
            : "Status default \"{$method->name}\" pada {$groupName} dinonaktifkan.";

        Notification::make()->title($msg)->success()->send();
        $this->dispatch('toast', type: 'success', title: 'Berhasil', body: $msg);
    }

    // ── Konfirmasi Hapus ─────────────────────────────────────────────────
    public function confirmDelete(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.payment_methods.delete'), 403);
        $this->deletingId      = $id;
        $this->showDeleteModal = true;
    }

    public function destroy(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.payment_methods.delete'), 403);
        $method = PaymentMethod::findOrFail($this->deletingId);

        // Check if this method name is currently used by any sales
        $existsInSales = \App\Models\Sale::where('payment_method', 'like', "%{$method->name}%")->exists();
        if ($existsInSales) {
            Notification::make()->title('Gagal Hapus')->body('Metode pembayaran ini telah digunakan dalam transaksi penjualan.')->danger()->send();
            $this->dispatch('toast', type: 'danger', title: 'Gagal Hapus', body: 'Metode pembayaran ini telah digunakan dalam transaksi penjualan.');
            $this->showDeleteModal = false;
            return;
        }

        // Check if has children
        if ($method->children()->exists()) {
            Notification::make()->title('Gagal Hapus')->body('Metode pembayaran ini memiliki sub-metode. Hapus atau pindahkan sub-metode terlebih dahulu.')->danger()->send();
            $this->dispatch('toast', type: 'danger', title: 'Gagal Hapus', body: 'Metode pembayaran ini memiliki sub-metode. Hapus atau pindahkan sub-metode terlebih dahulu.');
            $this->showDeleteModal = false;
            return;
        }

        $method->delete();

        Notification::make()->title('Metode Pembayaran Berhasil Dihapus')->success()->send();
        $this->dispatch('toast', type: 'success', title: 'Berhasil', body: 'Metode Pembayaran Berhasil Dihapus');

        $this->showDeleteModal = false;
        $this->deletingId      = null;
        $this->resetPage();
    }

    // ── Render ───────────────────────────────────────────────────────────
    public function render()
    {
        $methods = PaymentMethod::with(['account', 'parent', 'children'])
            ->when($this->search, fn ($q) =>
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('code', 'like', "%{$this->search}%")
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage > 0 ? $this->perPage : 1000);

        $activeBranchId = null;
        if (Auth::check()) {
            try {
                $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $activeBranchId = Auth::user()->branches()->first()?->id;
            }
        }

        $accounts = Account::query()
            ->when($activeBranchId, function ($q) use ($activeBranchId) {
                $q->where(function ($sub) use ($activeBranchId) {
                    $sub->where('branch_id', $activeBranchId)
                        ->orWhereNull('branch_id');
                });
            })
            ->orderBy('code')
            ->get();

        $parentOptions = PaymentMethod::whereNull('parent_id')
            ->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))
            ->orderBy('name')
            ->get();

        // Logo untuk sidebar mengikuti cabang aktif
        $branch          = $activeBranchId ? Branch::find($activeBranchId) : null;
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($branch->logo_path)
            : null;

        return view('livewire.pos-payment-methods', [
            'methods'         => $methods,
            'accounts'        => $accounts,
            'parentOptions'   => $parentOptions,
            'selectedLogoUrl' => $selectedLogoUrl,
        ])->layout('layouts.pos', ['title' => 'Metode Pembayaran — POS']);
    }
}
