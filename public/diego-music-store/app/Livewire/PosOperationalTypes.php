<?php

namespace App\Livewire;

use App\Actions\OperationalType\CreateOperationalType;
use App\Actions\OperationalType\DeleteOperationalType;
use App\Actions\OperationalType\UpdateOperationalType;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\OperationalType;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithPagination;

class PosOperationalTypes extends Component
{
    use WithPagination;

    public string $search = '';
    public string $sortField = 'name';
    public string $sortDirection = 'asc';
    public int $perPage = 15;

    public bool $showModal = false;
    public bool $isEditing = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $document_title = OperationalType::DEFAULT_DOCUMENT_TITLE;
    public ?int $accountId = null;
    public string $newAccountName = '';
    public string $coaSearch = '';
    public bool $showCoaDropdown = false;
    public bool $is_active = true;

    public bool $showDeleteModal = false;
    public ?int $deletingId = null;
    public string $deletingName = '';

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.operational_types.view'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = (int) $value;
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['name', 'code', 'is_active'], true)) {
            return;
        }
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openCreate(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.operational_types.create'), 403);
        $this->resetForm();
        $this->isEditing = false;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.operational_types.edit'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $item = OperationalType::query()
            ->with('account')
            ->where('branch_id', $branchId)
            ->findOrFail($id);

        $this->resetForm();
        $this->editingId = $item->id;
        $this->isEditing = true;
        $this->name = $item->name;
        $this->document_title = filled($item->document_title)
            ? (string) $item->document_title
            : (OperationalType::DEFAULT_DOCUMENT_TITLES[$item->code] ?? OperationalType::DEFAULT_DOCUMENT_TITLE);
        $this->accountId = $item->account_id;
        $this->coaSearch = $item->account ? "{$item->account->code} - {$item->account->name}" : '';
        $this->is_active = (bool) $item->is_active;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->showCoaDropdown = false;
        $this->resetValidation();
    }

    public function updatedCoaSearch($value): void
    {
        $this->accountId = null;
        $this->newAccountName = '';
        $this->showCoaDropdown = true;
    }

    public function selectExistingAccount(int $accountId): void
    {
        $branchId = BranchHelper::getActiveBranchId();
        $account = Account::query()
            ->where('branch_id', $branchId)
            ->where('is_header', false)
            ->find($accountId);

        if (! $account) {
            return;
        }

        $this->accountId = (int) $account->id;
        $this->newAccountName = '';
        $this->coaSearch = "{$account->code} - {$account->name}";
        $this->showCoaDropdown = false;
        $this->resetValidation('accountId');
    }

    public function selectNewAccountName(): void
    {
        $clean = trim($this->coaSearch);
        if ($clean === '') {
            return;
        }

        $this->accountId = null;
        $this->newAccountName = $clean;
        $this->showCoaDropdown = false;
        $this->resetValidation('accountId');
    }

    public function clearSelectedAccount(): void
    {
        $this->accountId = null;
        $this->newAccountName = '';
        $this->coaSearch = '';
        $this->showCoaDropdown = true;
    }

    public function save(CreateOperationalType $createAction, UpdateOperationalType $updateAction): void
    {
        abort_unless(
            PermissionHelper::can(Auth::user(), $this->isEditing ? 'fo.operational_types.edit' : 'fo.operational_types.create'),
            403
        );

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'document_title' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama jenis operasional wajib diisi.',
            'document_title.required' => 'Judul dokumen cetak/PDF wajib diisi.',
        ]);

        if (! $this->accountId && trim($this->newAccountName) === '') {
            $cleanSearch = trim($this->coaSearch);
            if ($cleanSearch !== '') {
                $this->newAccountName = $cleanSearch;
            } else {
                $this->addError('accountId', 'Pilih akun COA Beban yang ada atau ketik nama akun baru.');
                return;
            }
        }

        $branchId = (int) BranchHelper::getActiveBranchId();

        try {
            if ($this->isEditing && $this->editingId) {
                $item = OperationalType::query()
                    ->where('branch_id', $branchId)
                    ->findOrFail($this->editingId);

                $updated = $updateAction->execute($item, [
                    'name' => $this->name,
                    'document_title' => $this->document_title,
                    'account_id' => $this->accountId,
                    'new_account_name' => $this->newAccountName,
                    'is_active' => $this->is_active,
                ]);

                Notification::make()
                    ->title('Berhasil Diperbarui')
                    ->body("Jenis operasional '{$updated->name}' berhasil diperbarui (COA: {$updated->account?->code} - {$updated->account?->name}).")
                    ->success()
                    ->send();
            } else {
                $created = $createAction->execute([
                    'branch_id' => $branchId,
                    'name' => $this->name,
                    'document_title' => $this->document_title,
                    'account_id' => $this->accountId,
                    'new_account_name' => $this->newAccountName,
                    'is_active' => $this->is_active,
                ]);
                $created->load('account');

                Notification::make()
                    ->title('Berhasil Ditambahkan')
                    ->body("Jenis operasional '{$created->name}' berhasil dibuat (COA: {$created->account?->code} - {$created->account?->name}).")
                    ->success()
                    ->send();
            }

            $this->closeModal();
            $this->resetForm();
        } catch (InvalidArgumentException $e) {
            $this->addError('name', $e->getMessage());
            Notification::make()
                ->title('Gagal Menyimpan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.operational_types.delete'), 403);
        $branchId = BranchHelper::getActiveBranchId();
        $item = OperationalType::query()->where('branch_id', $branchId)->findOrFail($id);

        $this->deletingId = $item->id;
        $this->deletingName = $item->name;
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->deletingName = '';
    }

    public function delete(DeleteOperationalType $deleteAction): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.operational_types.delete'), 403);
        if (! $this->deletingId) {
            return;
        }

        $branchId = BranchHelper::getActiveBranchId();
        $item = OperationalType::query()->where('branch_id', $branchId)->findOrFail($this->deletingId);

        try {
            $name = $item->name;
            $deleteAction->execute($item);
            Notification::make()
                ->title('Berhasil Dihapus')
                ->body("Jenis operasional '{$name}' berhasil dihapus.")
                ->success()
                ->send();
        } catch (InvalidArgumentException $e) {
            Notification::make()
                ->title('Tidak Dapat Dihapus')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }

        $this->closeDeleteModal();
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->document_title = OperationalType::DEFAULT_DOCUMENT_TITLE;
        $this->accountId = null;
        $this->newAccountName = '';
        $this->coaSearch = '';
        $this->showCoaDropdown = false;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $branchId = BranchHelper::getActiveBranchId();
        if ($branchId) {
            OperationalType::ensureDefaultsForBranch((int) $branchId);
        }

        $currentBranch = $branchId ? Branch::find($branchId) : null;
        $selectedLogoUrl = $currentBranch?->logo_path
            ? Storage::url($currentBranch->logo_path)
            : '';

        $items = OperationalType::query()
            ->with('account:id,branch_id,code,name,classification')
            ->where('branch_id', $branchId)
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', $s)
                        ->orWhere('code', 'like', $s)
                        ->orWhereHas('account', fn ($aq) => $aq->where('name', 'like', $s)->orWhere('code', 'like', $s));
                });
            })
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $expenseAccounts = Account::query()
            ->where('branch_id', $branchId)
            ->where('is_header', false)
            ->whereRaw('LOWER(classification) = ?', ['expense'])
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return view('livewire.pos-operational-types', [
            'items' => $items,
            'currentBranch' => $currentBranch,
            'selectedLogoUrl' => $selectedLogoUrl,
            'expenseAccounts' => $expenseAccounts,
            'canCreate' => PermissionHelper::can(Auth::user(), 'fo.operational_types.create'),
            'canEdit' => PermissionHelper::can(Auth::user(), 'fo.operational_types.edit'),
            'canDelete' => PermissionHelper::can(Auth::user(), 'fo.operational_types.delete'),
        ])->layout('layouts.pos', ['title' => 'Jenis Operasional — POS']);
    }
}

