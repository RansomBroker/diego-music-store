<?php

namespace App\Livewire;

use App\Actions\Notification\SendWhatsAppServiceTracking;
use App\Actions\Service\UpdateServiceOrderStatus;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class PosServiceManagement extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.service.view'), 403);
    }

    private function resolveAuthorizedBranchId(): int
    {
        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $requestedBranchId = (int) ($this->selectedBranchId ?? 0);
        $branchId = $requestedBranchId && in_array($requestedBranchId, $allowedBranchIds, true)
            ? $requestedBranchId
            : \App\Helpers\BranchHelper::getActiveBranchId();
        abort_unless(in_array($branchId, $allowedBranchIds, true), 403);
        $this->selectedBranchId = $branchId;
        return $branchId;
    }

    public ?int $selectedBranchId = null;
    public ?string $selectedStatus = null;
    public ?int $selectedTechnicianId = null;
    public ?string $search = '';
    public int $perPage = 25;

    // Modal state for managing service ticket
    public bool $showEditModal = false;
    public bool $showEditTechnicianDropdown = false;
    public ?int $editingOrderId = null;
    public string $editStatus = 'received';
    public $editTechnicianId = null;
    public string $editTechnicianSearch = '';
    public string $editTechnicianName = '';
    public string $editDeviceName = '';
    public string $editSerialNumber = '';
    public string $editComplaint = '';
    public string $editNotes = '';
    public $editEstimatedCost = 0;
    public array $editItems = [];
    public string $productSearch = '';

    // Modal state for sending WhatsApp tracking notification
    public bool $showWhatsAppModal = false;
    public ?int $waOrderId = null;
    public string $waTicketCode = '';
    public string $waCustomerName = '';
    public string $waPhone = '';
    public string $waMessage = '';
    public ?string $waErrorMessage = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedBranchId(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedTechnicianId(): void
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

    public function resetFilters(): void
    {
        $this->selectedBranchId = null;
        $this->selectedStatus = null;
        $this->selectedTechnicianId = null;
        $this->search = '';
        $this->resetPage();
    }

    public function openEditModal(int $orderId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.service.edit'), 403);
        $order = ServiceOrder::with(['items.productVariant.product', 'technician'])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($orderId);

        $resolvedTechName = $order->technician?->name ?: ($order->technician_name ?: '');

        $this->editingOrderId = $order->id;
        $this->editStatus = $order->status;
        $this->editTechnicianId = $order->technician_id;
        $this->editTechnicianName = $resolvedTechName;
        $this->editTechnicianSearch = $resolvedTechName;
        $this->showEditTechnicianDropdown = false;
        $this->editDeviceName = (string) ($order->device_name ?? '');
        $this->editSerialNumber = $order->serial_number ?: '';
        $this->editComplaint = $order->complaint ?: '';
        $this->editNotes = $order->notes ?: '';
        $this->editEstimatedCost = (int) round((float) $order->estimated_cost);
        $this->productSearch = '';
        $this->editItems = $order->items->map(fn ($item) => [
            'product_variant_id' => $item->product_variant_id,
            'item_name' => $item->item_name,
            'quantity' => (int) $item->quantity,
            'unit_price' => (int) $item->unit_price,
            'discount_amount' => (int) $item->discount_amount,
            'subtotal' => (int) $item->subtotal,
            'notes' => $item->notes ?? '',
            'technician_id' => $item->technician_id,
            'technician_name' => $item->technician_name ?? '',
        ])->values()->all();

        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->showEditTechnicianDropdown = false;
        $this->editingOrderId = null;
        $this->editItems = [];
        $this->productSearch = '';
    }

    public function updatedEditTechnicianSearch($value): void
    {
        $this->showEditTechnicianDropdown = true;
        if ($this->editTechnicianId && $value !== $this->editTechnicianName) {
            $this->editTechnicianId = null;
        }
        if (! $this->editTechnicianId) {
            $this->editTechnicianName = trim((string) $value);
        }
    }

    public function selectEditTechnician(int $id): void
    {
        $activeBranchId = $this->resolveAuthorizedBranchId();
        $tech = User::query()
            ->where('users.id', $id)
            ->where('users.is_active', true)
            ->where(function ($q) use ($activeBranchId): void {
                $q->whereHas('roles', fn ($r) => $r->whereRaw('LOWER(name) = ?', ['owner']))
                    ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $activeBranchId))
                    ->orWhereHas('employee', fn ($e) => $e->where('employees.branch_id', $activeBranchId)->where('employees.is_active', true));
            })
            ->first();

        if (! $tech) {
            return;
        }

        $this->editTechnicianId = (int) $tech->id;
        $this->editTechnicianName = (string) $tech->name;
        $this->editTechnicianSearch = (string) $tech->name;
        $this->showEditTechnicianDropdown = false;
    }

    public function useCustomEditTechnicianName(): void
    {
        $typed = trim($this->editTechnicianSearch);
        if ($typed === '') {
            return;
        }

        $this->editTechnicianId = null;
        $this->editTechnicianName = $typed;
        $this->editTechnicianSearch = $typed;
        $this->showEditTechnicianDropdown = false;
    }

    public function clearEditTechnician(): void
    {
        $this->editTechnicianId = null;
        $this->editTechnicianName = '';
        $this->editTechnicianSearch = '';
        $this->showEditTechnicianDropdown = true;
    }

    public function getCatalogProductsProperty()
    {
        if (! $this->showEditModal) {
            return collect();
        }

        $activeBranchId = $this->resolveAuthorizedBranchId();
        $search = trim($this->productSearch);
        if ($search === '') {
            return collect();
        }

        $like = '%' . $search . '%';

        return ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->with([
                'product:id,name,type,category,is_active',
                'branchStocks' => fn ($q) => $q->where('branch_id', $activeBranchId),
                'branchPrices' => fn ($q) => $q->where('branch_id', $activeBranchId),
            ])
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->where(function ($q) use ($activeBranchId): void {
                $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $activeBranchId))
                    ->orWhereHas('branchPrices', fn ($bp) => $bp->where('branch_id', $activeBranchId))
                    ->orWhere('products.type', 'service');
            })
            ->where(function ($q) use ($like, $activeBranchId): void {
                $q->where('product_variants.sku', 'like', $like)
                    ->orWhere('product_variants.barcode', 'like', $like)
                    ->orWhere('product_variants.name', 'like', $like)
                    ->orWhere('products.name', 'like', $like)
                    ->orWhereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $activeBranchId)
                        ->where(fn ($sub) => $sub->where('branch_sku', 'like', $like)->orWhere('branch_product_name', 'like', $like)));
            })
            ->orderBy('products.name')
            ->limit(15)
            ->get();
    }

    public function addProductToServiceOrder(int $variantId): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.service.edit'), 403);
        $activeBranchId = $this->resolveAuthorizedBranchId();

        $variant = ProductVariant::with([
            'product:id,name,type,is_active',
            'branchStocks' => fn ($q) => $q->where('branch_id', $activeBranchId),
            'branchPrices' => fn ($q) => $q->where('branch_id', $activeBranchId),
        ])->findOrFail($variantId);

        $isService = (bool) ($variant->product?->isService() ?? false);
        $hasBranchRecord = $variant->branchStocks->isNotEmpty() || $variant->branchPrices->isNotEmpty();
        abort_unless($isService || $hasBranchRecord, 403);

        $unitPrice = (int) $variant->priceForBranch($activeBranchId);
        $itemName = ($variant->product?->name ?? 'Produk') . ($variant->name ? " ({$variant->name})" : '');

        foreach ($this->editItems as $idx => $existing) {
            if ((int) ($existing['product_variant_id'] ?? 0) === $variant->id) {
                $this->editItems[$idx]['quantity'] = max(1, (int) ($existing['quantity'] ?? 1)) + 1;
                $this->recalculateServiceItemSubtotal($idx);
                $this->productSearch = '';
                return;
            }
        }

        $this->editItems[] = [
            'product_variant_id' => $variant->id,
            'item_name' => $itemName,
            'quantity' => 1,
            'unit_price' => $unitPrice,
            'discount_amount' => 0,
            'subtotal' => $unitPrice,
            'notes' => '',
            'technician_id' => $this->editTechnicianId ? (int) $this->editTechnicianId : null,
            'technician_name' => $this->editTechnicianName,
        ];

        $this->productSearch = '';
    }

    public function updatedEditItems($value, $key): void
    {
        $parts = explode('.', (string) $key);
        if (isset($parts[0]) && is_numeric($parts[0])) {
            $this->recalculateServiceItemSubtotal((int) $parts[0]);
        }
    }

    public function recalculateServiceItemSubtotal(int $index): void
    {
        if (! isset($this->editItems[$index])) {
            return;
        }

        $qty = max(1, (int) ($this->editItems[$index]['quantity'] ?? 1));
        $unitPrice = max(0, (int) ($this->editItems[$index]['unit_price'] ?? 0));
        $discount = max(0, (int) ($this->editItems[$index]['discount_amount'] ?? 0));

        $this->editItems[$index]['quantity'] = $qty;
        $this->editItems[$index]['unit_price'] = $unitPrice;
        $this->editItems[$index]['subtotal'] = max(0, ($qty * $unitPrice) - $discount);
    }

    public function removeServiceItemRow(int $index): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.service.edit'), 403);
        unset($this->editItems[$index]);
        $this->editItems = array_values($this->editItems);
    }

    public function saveServiceOrder(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.service.edit'), 403);
        if (! $this->editingOrderId) {
            return;
        }

        $order = ServiceOrder::query()
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($this->editingOrderId);

        $cleanItems = [];
        foreach ($this->editItems as $idx => $row) {
            $this->recalculateServiceItemSubtotal($idx);
            $cleanItems[] = $this->editItems[$idx];
        }

        $resolvedTechName = ! empty($this->editTechnicianId)
            ? null
            : (trim($this->editTechnicianName) !== ''
                ? trim($this->editTechnicianName)
                : trim($this->editTechnicianSearch));

        UpdateServiceOrderStatus::execute($order, [
            'status' => $this->editStatus,
            'technician_id' => ! empty($this->editTechnicianId) ? (int) $this->editTechnicianId : null,
            'technician_name' => $resolvedTechName,
            'device_name' => trim($this->editDeviceName),
            'serial_number' => $this->editSerialNumber,
            'complaint' => $this->editComplaint,
            'notes' => $this->editNotes,
            'estimated_cost' => max(0, (int) $this->editEstimatedCost),
            'items' => $cleanItems,
        ]);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Status Tiket Service #' . $order->ticket_code . ' berhasil diperbarui.',
        ]);
        $this->dispatch('toast', type: 'success', message: 'Status Tiket Service #' . $order->ticket_code . ' berhasil diperbarui.');

        $this->closeEditModal();
    }

    public function openWhatsAppModal(int $orderId): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.service.view'), 403);

        $order = ServiceOrder::with(['branch', 'customer', 'technician'])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($orderId);

        $this->waOrderId = $order->id;
        $this->waTicketCode = (string) $order->ticket_code;
        $this->waCustomerName = (string) ($order->customer_name ?: 'Pelanggan');
        $this->waPhone = (string) ($order->customer_phone ?: ($order->customer?->phone ?? ''));
        $this->waMessage = app(SendWhatsAppServiceTracking::class)->buildDefaultMessage($order);
        $this->waErrorMessage = null;
        $this->resetErrorBag(['waPhone', 'waMessage']);
        $this->showWhatsAppModal = true;
    }

    public function closeWhatsAppModal(): void
    {
        $this->showWhatsAppModal = false;
        $this->waOrderId = null;
        $this->waTicketCode = '';
        $this->waCustomerName = '';
        $this->waPhone = '';
        $this->waMessage = '';
        $this->waErrorMessage = null;
        $this->resetErrorBag(['waPhone', 'waMessage']);
    }

    public function sendWhatsAppMessage(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.service.view'), 403);

        $this->waErrorMessage = null;

        $this->validate([
            'waPhone' => 'required|string|max:50',
            'waMessage' => 'required|string|max:4000',
        ], [
            'waPhone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'waMessage.required' => 'Isi pesan WhatsApp tidak boleh kosong.',
        ]);

        if (! $this->waOrderId) {
            $this->waErrorMessage = 'Tiket service tidak ditemukan.';
            return;
        }

        $order = ServiceOrder::with(['branch', 'customer', 'technician'])
            ->where('branch_id', $this->resolveAuthorizedBranchId())
            ->findOrFail($this->waOrderId);

        $result = app(SendWhatsAppServiceTracking::class)->execute($order, $this->waPhone, $this->waMessage);

        if (! ($result['success'] ?? false)) {
            $errMsg = $result['message'] ?? 'Gagal mengirim pesan WhatsApp. Periksa konfigurasi Fonnte.';
            $this->waErrorMessage = $errMsg;
            $this->dispatch('notify', ['type' => 'error', 'message' => $errMsg]);
            $this->dispatch('toast', type: 'error', title: 'Gagal Mengirim Pesan', message: $errMsg);
            return;
        }

        $okMsg = $result['message'] ?? 'Pesan WhatsApp berhasil dikirim.';
        $this->dispatch('notify', ['type' => 'success', 'message' => $okMsg]);
        $this->dispatch('toast', type: 'success', title: 'Pesan Terkirim', message: $okMsg);
        $this->closeWhatsAppModal();
    }

    public function render()
    {
        $branches = \App\Helpers\BranchHelper::getAllowedBranchesQuery()->get();
        $activeBranchId = $this->resolveAuthorizedBranchId();
        $currentBranch = Branch::findOrFail($activeBranchId);

        $selectedLogoUrl = ! empty($currentBranch?->logo_path) ? Storage::url($currentBranch->logo_path) : null;

        // Fetch all active employees/users for active branch (plus active owner)
        $technicians = User::query()
            ->where('users.is_active', true)
            ->where(function ($q) use ($activeBranchId): void {
                $q->whereHas('roles', fn ($r) => $r->whereRaw('LOWER(name) = ?', ['owner']))
                    ->orWhereHas('branches', fn ($b) => $b->where('branches.id', $activeBranchId))
                    ->orWhereHas('employee', fn ($e) => $e->where('employees.branch_id', $activeBranchId)->where('employees.is_active', true));
            })
            ->orderBy('users.name')
            ->get();

        // Build query
        $query = ServiceOrder::with(['branch', 'customer', 'technician', 'sale', 'items'])
            ->latest('id');

        if ($activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        }

        if ($this->selectedStatus) {
            $query->where('status', $this->selectedStatus);
        }

        if ($this->selectedTechnicianId) {
            $query->where('technician_id', $this->selectedTechnicianId);
        }

        if (! empty($this->search)) {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('ticket_code', 'like', $s)
                    ->orWhere('customer_name', 'like', $s)
                    ->orWhere('device_name', 'like', $s)
                    ->orWhere('serial_number', 'like', $s);
            });
        }

        $orders = $this->perPage > 0
            ? $query->paginate($this->perPage)
            : $query->paginate(max(1, $query->count()));

        // Status Summary counts
        $statusCounts = [
            'all' => ServiceOrder::where('branch_id', $activeBranchId)->count(),
            'received' => ServiceOrder::where('branch_id', $activeBranchId)->where('status', 'received')->count(),
            'in_progress' => ServiceOrder::where('branch_id', $activeBranchId)->whereIn('status', ['diagnosing', 'in_progress', 'waiting_parts'])->count(),
            'completed' => ServiceOrder::where('branch_id', $activeBranchId)->where('status', 'completed')->count(),
            'picked_up' => ServiceOrder::where('branch_id', $activeBranchId)->where('status', 'picked_up')->count(),
        ];

        $techSearch = mb_strtolower(trim($this->editTechnicianSearch));
        $editTechnicians = $techSearch === ''
            ? $technicians
            : $technicians->filter(fn ($tech) => str_contains(mb_strtolower((string) $tech->name), $techSearch))->values();

        return view('livewire.pos-service-management', [
            'branches' => $branches,
            'currentBranch' => $currentBranch,
            'selectedLogoUrl' => $selectedLogoUrl,
            'technicians' => $technicians,
            'editTechnicians' => $editTechnicians,
            'catalogProducts' => $this->catalogProducts,
            'orders' => $orders,
            'statusCounts' => $statusCounts,
        ])->layout('layouts.pos', ['title' => 'Manajemen Barang Service — POS']);
    }
}
