<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Customer;
use App\Models\CustomerLabel;
use App\Models\PricingTier;
use App\Models\SaleCategory;
use App\Models\Branch;
use App\Actions\Customer\CreateCustomer;
use App\Actions\Customer\UpdateCustomer;
use App\Helpers\BranchHelper;
use App\Helpers\FonnteHelper;
use App\Helpers\PermissionHelper;
use App\Actions\Notification\BroadcastWhatsAppMessage;
use App\Actions\Notification\SendWhatsAppBillingReminder;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class PosCustomers extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.customers.view'), 403);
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
    public string $name             = '';
    public string $phone            = '';
    public string $email            = '';
    public string $address          = '';
    public string $date_of_birth    = '';
    public ?int   $customer_label_id = null;
    public ?int   $pricing_tier_id   = null;
    public ?int   $sale_category_id  = null;
    public bool   $is_loyalty_member = false;
    public int    $loyalty_points    = 0;
    public ?string $loyalty_expires_at = null;

    // ── State Konfirmasi Hapus ───────────────────────────────────────────
    public bool $showDeleteModal = false;
    public ?int $deletingId      = null;

    // ── State Broadcast WhatsApp ──────────────────────────────────────────
    public bool $showBroadcastModal = false;
    public string $broadcastTarget = 'all'; // 'all', 'loyalty_members', 'label', 'tier'
    public ?int $broadcastLabelId = null;
    public ?int $broadcastTierId = null;
    public string $broadcastMessage = '';

    // ── State Tagihan WhatsApp ────────────────────────────────────────────
    public bool $showBillingModal = false;
    public ?int $selectedBillingCustomerId = null;
    public ?Customer $billingCustomer = null;
    public string $billingMessagePreview = '';

    // ── State Pesan Khusus Pelanggan WhatsApp ─────────────────────────────
    public bool $showCustomerMessageModal = false;
    public ?int $selectedCustomerId = null;
    public ?Customer $selectedCustomer = null;
    public string $customerMessage = '';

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
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.create'), 403);
        $this->reset(['name','phone','email','address','date_of_birth',
                       'customer_label_id','pricing_tier_id','sale_category_id','is_loyalty_member','loyalty_points','loyalty_expires_at',
                       'editingId','isEditing']);
        $activeBranchId = BranchHelper::getActiveBranchId();
        $this->loyalty_expires_at = $activeBranchId
            ? \App\Models\LoyaltySetting::forBranch((int) $activeBranchId)->resolveDefaultExpiresAt()?->toDateString()
            : null;
        $this->showModal = true;
    }

    // ── Modal: Buka Form Edit ────────────────────────────────────────────
    public function openEdit(int $id): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.edit'), 403);
        $customer = Customer::findOrFail($id);

        $this->editingId          = $id;
        $this->isEditing          = true;
        $this->name               = $customer->name;
        $this->phone              = $customer->phone ?? '';
        $this->email              = $customer->email ?? '';
        $this->address            = $customer->address ?? '';
        $this->date_of_birth      = $customer->date_of_birth?->format('Y-m-d') ?? '';
        $this->customer_label_id  = $customer->customer_label_id;
        $activeBranchId = BranchHelper::getActiveBranchId();
        $this->pricing_tier_id    = PricingTier::resolveIdForBranch($customer->pricing_tier_id, $activeBranchId) ?? $customer->pricing_tier_id;
        $this->sale_category_id   = SaleCategory::resolveIdForBranch($customer->sale_category_id, $activeBranchId) ?? $customer->sale_category_id;
        $membership               = $customer->loyaltyForBranch($activeBranchId);
        $this->is_loyalty_member  = $membership?->isCurrentlyActive() ?? false;
        $this->loyalty_points     = $membership ? max(0, (int) $membership->points_balance) : 0;
        $this->loyalty_expires_at = $membership?->expires_at?->format('Y-m-d');

        $this->showModal = true;
    }

    // ── Simpan (Create / Update) ─────────────────────────────────────────
    public function save(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), ($this->isEditing && $this->editingId) ? 'fo.customers.edit' : 'fo.customers.create'), 403);
        $activeBranchId = BranchHelper::getActiveBranchId();
        $this->validate([
            'name'             => 'required|string|max:255',
            'phone'            => 'nullable|string|max:20|unique:customers,phone,' . ($this->editingId ?? 'NULL'),
            'email'            => 'nullable|email|max:255',
            'address'          => 'nullable|string|max:500',
            'date_of_birth'    => 'nullable|date',
            'sale_category_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('sale_categories', 'id')->when($activeBranchId, fn ($r) => $r->where('branch_id', $activeBranchId)),
            ],
        ], [
            'name.required'   => 'Nama pelanggan wajib diisi.',
            'phone.unique'    => 'Nomor telepon sudah digunakan pelanggan lain.',
            'email.email'     => 'Format email tidak valid.',
        ]);

        $data = [
            'branch_id'          => $activeBranchId,
            'name'               => $this->name,
            'phone'              => $this->phone ?: null,
            'email'              => $this->email ?: null,
            'address'            => $this->address ?: null,
            'date_of_birth'      => $this->date_of_birth ?: null,
            'customer_label_id'  => $this->customer_label_id,
            'pricing_tier_id'    => $this->pricing_tier_id,
            'sale_category_id'   => $this->sale_category_id ?: null,
        ];

        if ($this->isEditing) {
            app(UpdateCustomer::class)->execute(Customer::findOrFail($this->editingId), $data);
            Notification::make()->title('Pelanggan Diperbarui')->success()->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Pelanggan berhasil diperbarui.',
            ]);
        } else {
            app(CreateCustomer::class)->execute($data);
            Notification::make()->title('Pelanggan Ditambahkan')->success()->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => 'Pelanggan baru berhasil ditambahkan.',
            ]);
        }

        $this->showModal = false;
        cache()->forget('pos_default_customers_branch_' . ($activeBranchId ?? 0) . '_20');
        $this->resetPage();
    }

    public function toggleLoyaltyMember(int $id): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), ['fo.customers.edit', 'fo.loyalty.manage', 'bo.loyalty.manage']), 403);
        $activeBranchId = BranchHelper::getActiveBranchId();
        $customer = Customer::findOrFail($id);
        $current = $customer->loyaltyForBranch($activeBranchId);
        $willBeMember = ! ($current?->isCurrentlyActive() ?? false);

        app(UpdateCustomer::class)->execute($customer, [
            'branch_id' => $activeBranchId,
            'is_loyalty_member' => $willBeMember,
        ]);

        cache()->forget('pos_default_customers_branch_' . ($activeBranchId ?? 0) . '_20');

        $message = $willBeMember
            ? "{$customer->name} berhasil ditandai sebagai Member aktif di cabang ini."
            : "Status Member {$customer->name} di cabang ini dinonaktifkan.";
        Notification::make()->title($willBeMember ? 'Member Diaktifkan' : 'Member Dinonaktifkan')->body($message)->success()->send();
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    // ── Konfirmasi Hapus ─────────────────────────────────────────────────
    public function confirmDelete(int $id): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.delete'), 403);
        $this->deletingId      = $id;
        $this->showDeleteModal = true;
    }

    public function destroy(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.delete'), 403);
        Customer::findOrFail($this->deletingId)->delete();

        Notification::make()->title('Pelanggan Dihapus')->success()->send();
        $this->dispatch('toast', [
            'type' => 'success',
            'message' => 'Pelanggan berhasil dihapus.',
        ]);

        $this->showDeleteModal = false;
        $this->deletingId      = null;
        $this->resetPage();
    }

    // ── WhatsApp Broadcast Handlers ──────────────────────────────────────
    public function openBroadcastModal(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        if (empty($this->broadcastMessage)) {
            $this->applyTemplate('promo');
        }
        $this->showBroadcastModal = true;
    }

    public function applyTemplate(string $type): void
    {
        switch ($type) {
            case 'promo':
                $this->broadcastMessage = "Halo {nama},\n\nDapatkan promo diskon spesial hingga 25% untuk berbagai alat musik dan aksesoris pilihan di {toko}! Promo berlaku terbatas minggu ini. Kunjungi toko kami atau hubungi kasir untuk info selengkapnya.";
                break;
            case 'sale':
                $this->broadcastMessage = "Hai {nama},\n\nJangan lewatkan Weekend Sale spesial di {toko}! Dapatkan potongan harga eksklusif dan voucher belanja untuk setiap transaksi. Segera merapat ke toko kami ya!";
                break;
            case 'member':
                $this->broadcastMessage = "Halo Member {nama},\n\nSaat ini Anda memiliki total {poin} Poin Loyalitas di {toko}. Yuk segera tukarkan poin Anda dengan merchandise eksklusif atau diskon transaksi belanja berikutnya!";
                break;
        }
    }

    public function insertTag(string $tag): void
    {
        $this->broadcastMessage .= ($this->broadcastMessage ? ' ' : '') . $tag;
    }

    public function getEstimatedRecipientCountProperty(): int
    {
        $query = Customer::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if ($this->broadcastTarget === 'loyalty_members') {
            $query->where('is_loyalty_member', true);
        } elseif ($this->broadcastTarget === 'label' && $this->broadcastLabelId) {
            $query->where('customer_label_id', $this->broadcastLabelId);
        } elseif ($this->broadcastTarget === 'tier' && $this->broadcastTierId) {
            $selectedTier = PricingTier::find($this->broadcastTierId);
            if ($selectedTier) {
                $matchingTierIds = PricingTier::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $selectedTier->name))])
                    ->pluck('id')
                    ->all();
                $query->whereIn('pricing_tier_id', $matchingTierIds ?: [$this->broadcastTierId]);
            } else {
                $query->where('pricing_tier_id', $this->broadcastTierId);
            }
        }

        return $query->count();
    }

    public function sendBroadcast(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        $this->validate([
            'broadcastMessage' => 'required|string|min:5',
        ], [
            'broadcastMessage.required' => 'Pesan broadcast wajib diisi.',
            'broadcastMessage.min' => 'Pesan broadcast minimal 5 karakter.',
        ]);

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();

        $action = new BroadcastWhatsAppMessage();
        $result = $action->execute(
            $this->broadcastMessage,
            $this->broadcastTarget,
            [
                'customer_label_id' => $this->broadcastLabelId,
                'pricing_tier_id'   => $this->broadcastTierId,
            ],
            $branch
        );

        if ($result['success']) {
            Notification::make()->title('Broadcast WhatsApp Selesai')->success()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => $result['message'],
            ]);
            $this->showBroadcastModal = false;
        } else {
            Notification::make()->title('Broadcast Gagal')->danger()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $result['message'],
            ]);
        }
    }

    // ── WhatsApp Tagihan Handlers ─────────────────────────────────────────
    public function openBillingModal(int $customerId): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        $customer = Customer::with('pricingTier')->findOrFail($customerId);
        $this->selectedBillingCustomerId = $customerId;
        $this->billingCustomer = $customer;

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();

        if (\App\Helpers\PriceCensorHelper::isCustomerCensored($customer, auth()->user(), $activeBranchId)) {
            $this->billingMessagePreview = 'Pratinjau nominal tagihan disembunyikan (****) karena pricing tier pelanggan ini disensor. Pesan tagihan asli tetap akan dikirim ke WhatsApp pelanggan saat Anda menekan tombol Kirim.';
        } else {
            $action = new SendWhatsAppBillingReminder();
            $this->billingMessagePreview = $branch ? $action->buildMessage($customer, $branch) : '';
        }

        $this->showBillingModal = true;
    }

    public function sendBillingReminder(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        if (!$this->billingCustomer) {
            return;
        }

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();

        $action = new SendWhatsAppBillingReminder();
        $result = $action->execute($this->billingCustomer, $branch);

        if ($result['success']) {
            Notification::make()->title('Pengingat Tagihan Terkirim')->success()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => $result['message'],
            ]);
            $this->showBillingModal = false;
        } else {
            Notification::make()->title('Gagal Kirim Tagihan')->danger()->body($result['message'])->send();
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $result['message'],
            ]);
        }
    }

    // ── WhatsApp Pesan Khusus Pelanggan Handlers ──────────────────────────
    public function openCustomerMessageModal(int $customerId): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        $this->selectedCustomerId = $customerId;
        $this->selectedCustomer = Customer::findOrFail($customerId);
        $this->applyCustomerTemplate('promo');
        $this->showCustomerMessageModal = true;
    }

    public function applyCustomerTemplate(string $type): void
    {
        if (!$this->selectedCustomer) {
            return;
        }

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();
        $storeName = $branch ? ($branch->store_name ?: ($branch->name ?: 'Diego Music Store')) : 'Diego Music Store';

        $name = $this->selectedCustomer->name;
        $points = number_format($this->selectedCustomer->loyalty_points ?? 0);

        switch ($type) {
            case 'promo':
                $this->customerMessage = "Halo {$name},\n\nDapatkan promo diskon spesial untuk produk alat musik dan aksesoris pilihan di {$storeName}! Kunjungi toko kami atau hubungi kami untuk informasi selengkapnya.";
                break;
            case 'sale':
                $this->customerMessage = "Hai {$name},\n\nJangan lewatkan penawaran spesial Weekend Sale dan potongan harga terbaik di {$storeName}. Segera kunjungi kami ya!";
                break;
            case 'member':
                $this->customerMessage = "Halo Member {$name},\n\nAnda saat ini memiliki total {$points} Poin Loyalitas di {$storeName}. Yuk manfaatkan poin Anda untuk potongan belanja atau reward menarik!";
                break;
        }
    }

    public function sendCustomerMessage(): void
    {
        abort_unless(PermissionHelper::can(auth()->user(), 'fo.customers.broadcast'), 403);
        $this->validate([
            'customerMessage' => 'required|string|min:5',
        ], [
            'customerMessage.required' => 'Pesan WhatsApp wajib diisi.',
            'customerMessage.min' => 'Pesan WhatsApp minimal 5 karakter.',
        ]);

        if (!$this->selectedCustomer || empty($this->selectedCustomer->phone)) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Pelanggan tidak memiliki nomor WhatsApp yang valid.',
            ]);
            return;
        }

        $activeBranchId = BranchHelper::getActiveBranchId();
        $branch = $activeBranchId ? Branch::find($activeBranchId) : Branch::first();

        if (!$branch || !$branch->is_whatsapp_enabled) {
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'Layanan WhatsApp cabang dinonaktifkan atau belum dikonfigurasi.',
            ]);
            return;
        }

        $token = FonnteHelper::resolveToken(null, $branch);
        $result = FonnteHelper::sendTextMessage(
            $this->selectedCustomer->phone,
            $this->customerMessage,
            $token,
            $branch
        );

        if (!empty($result['status'])) {
            Notification::make()->title('Pesan WhatsApp Terkirim')->success()->body("Pesan berhasil dikirim ke {$this->selectedCustomer->name}.")->send();
            $this->dispatch('toast', [
                'type' => 'success',
                'message' => "Pesan WhatsApp berhasil dikirim ke {$this->selectedCustomer->name}.",
            ]);
            $this->showCustomerMessageModal = false;
        } else {
            Notification::make()->title('Gagal Kirim WhatsApp')->danger()->body($result['message'] ?? 'Gagal mengirim pesan')->send();
            $this->dispatch('toast', [
                'type' => 'error',
                'message' => $result['message'] ?? 'Gagal mengirim WhatsApp.',
            ]);
        }
    }

    // ── Render ───────────────────────────────────────────────────────────
    public function render()
    {
        $userBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        $customers = Customer::with([
                'label',
                'pricingTier',
                'saleCategory',
                'branchLoyalties' => fn ($q) => $q->when($userBranchId, fn ($sub) => $sub->where('branch_id', (int) $userBranchId)),
            ])
            ->when($this->search, fn ($q) =>
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('phone', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
            )
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage > 0 ? $this->perPage : 1000);

        // Logo untuk sidebar
        $branch          = $userBranchId ? \App\Models\Branch::find($userBranchId) : null;
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($branch->logo_path)
            : null;

        return view('livewire.pos-customers', [
            'customers'       => $customers,
            'activeBranchId'  => $userBranchId,
            'labels'          => CustomerLabel::orderBy('name')->get(),
            'pricingTiers'    => PricingTier::forBranch($userBranchId)->orderBy('name')->get(),
            'saleCategories'  => SaleCategory::forBranch($userBranchId)->orderBy('name')->get(),
            'selectedLogoUrl' => $selectedLogoUrl,
        ])->layout('layouts.pos', ['title' => 'Data Pelanggan — POS']);
    }
}
