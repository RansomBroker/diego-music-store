<?php

namespace App\Livewire;

use App\Actions\Notification\SendWhatsAppSalesQuotation;
use App\Actions\Sales\CreateSalesQuotation;
use App\Actions\Sales\UpdateSalesQuotation;
use App\Helpers\BranchHelper;
use App\Helpers\FormatHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\SalesQuotation;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class PosSalesQuotations extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';
    public string $statusFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 15;

    // Create / Edit Modal
    public bool $showFormModal = false;
    public bool $isEditMode = false;
    public ?int $editingQuotationId = null;

    // Form fields
    public string $quotation_number = '';
    public string $quotation_date = '';
    public ?string $valid_until = null;
    public string $status = 'draft';
    public ?int $customer_id = null;
    public string $customer_name = '';
    public string $customer_search = '';
    public bool $showCustomerDropdown = false;

    public string $product_search = '';
    public bool $showProductDropdown = false;

    public string $discount_type = 'fixed';
    public int|float|string $discount_value = 0;
    public float|int|string $tax_rate = 0;
    public ?string $notes = null;

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    // Send WhatsApp Modal
    public bool $showWaModal = false;
    public ?int $waQuotationId = null;
    public string $waQuotationNumber = '';
    public string $waPhone = '';

    // View Detail Modal
    public bool $showDetailModal = false;
    public ?int $detailQuotationId = null;

    // Store Logo for Sidebar
    public ?string $selectedLogoUrl = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'page' => ['except' => 1],
    ];

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.sales_quotations.view'), 403);
    }

    public function mount(): void
    {
        $branchId = $this->resolveBranchId();
        $branch = Branch::find($branchId);
        $this->selectedLogoUrl = ($branch && ! empty($branch->logo_path) && trim($branch->logo_path) !== '')
            ? Storage::url($branch->logo_path)
            : null;
    }

    private function resolveBranchId(): int
    {
        return (int) (BranchHelper::getActiveBranchId() ?? Auth::user()?->branches()->value('branches.id') ?? 1);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.create'), 403);

        $this->resetForm();
        $branchId = $this->resolveBranchId();
        $this->quotation_number = SalesQuotation::generateQuotationNumber($branchId);
        $this->quotation_date = now()->format('Y-m-d');
        $this->valid_until = now()->addDays(14)->format('Y-m-d');
        $this->status = 'draft';
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.edit'), 403);

        $sq = SalesQuotation::with(['customer', 'items.productVariant.product'])
            ->where('branch_id', $this->resolveBranchId())
            ->findOrFail($id);

        if ($sq->status === 'closed') {
            $this->notifyToast('error', 'Penawaran yang sudah Closed / diterbitkan faktur tidak dapat diubah.');
            return;
        }

        $this->resetForm();
        $this->isEditMode = true;
        $this->editingQuotationId = $sq->id;
        $this->quotation_number = $sq->quotation_number;
        $this->quotation_date = $sq->quotation_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->valid_until = $sq->valid_until?->format('Y-m-d');
        $this->status = $sq->status;
        $this->customer_id = $sq->customer_id;
        $this->customer_name = $sq->customer_id ? ($sq->customer?->name ?? '') : (string) ($sq->customer_name ?? '');
        $this->discount_type = $sq->discount_type ?: 'fixed';
        $this->discount_value = $sq->discount_value ?? 0;
        $this->tax_rate = $sq->tax_rate ?? 0;
        $this->notes = $sq->notes;

        $this->items = $sq->items->map(function ($item) use ($sq): array {
            $variant = $item->productVariant;
            $label = $variant
                ? "[{$variant->skuForBranch($sq->branch_id)}] " . ($variant->product?->name ?? '-') . ($variant->name ? " - {$variant->name}" : '')
                : "Varian #{$item->product_variant_id}";

            return [
                'product_variant_id' => $item->product_variant_id,
                'label' => $label,
                'unit_id' => $item->unit_id,
                'quantity' => (int) $item->quantity,
                'price' => (int) $item->price,
                'discount_type' => $item->discount_type ?: 'fixed',
                'discount_value' => $item->discount_value ?? 0,
            ];
        })->values()->toArray();

        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->isEditMode = false;
        $this->editingQuotationId = null;
        $this->quotation_number = '';
        $this->quotation_date = now()->format('Y-m-d');
        $this->valid_until = now()->addDays(14)->format('Y-m-d');
        $this->status = 'draft';
        $this->customer_id = null;
        $this->customer_name = '';
        $this->customer_search = '';
        $this->showCustomerDropdown = false;
        $this->product_search = '';
        $this->showProductDropdown = false;
        $this->discount_type = 'fixed';
        $this->discount_value = 0;
        $this->tax_rate = 0;
        $this->notes = null;
        $this->items = [];
    }

    public function selectCustomer(int $customerId): void
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return;
        }

        $this->customer_id = $customer->id;
        $this->customer_name = $customer->name;
        $this->customer_search = '';
        $this->showCustomerDropdown = false;
    }

    public function useCustomCustomerName(): void
    {
        $name = trim($this->customer_search);
        if ($name === '') {
            return;
        }

        $this->customer_id = null;
        $this->customer_name = $name;
        $this->customer_search = '';
        $this->showCustomerDropdown = false;
    }

    public function clearSelectedCustomer(): void
    {
        $this->customer_id = null;
        $this->customer_name = '';
        $this->customer_search = '';
        $this->showCustomerDropdown = false;
    }

    public function selectVariant(int $variantId): void
    {
        $branchId = $this->resolveBranchId();
        $variant = ProductVariant::with([
            'product',
            'branchPrices' => fn ($q) => $q->where('branch_id', $branchId),
        ])
            ->whereHas('branchStocks', fn ($q) => $q->where('branch_id', $branchId))
            ->find($variantId);

        if (! $variant) {
            return;
        }

        $branchPricing = $variant->getBranchPricing($branchId);
        $rawDiscountValue = (float) ($branchPricing['discount_value'] ?? 0);
        $hasDefaultDiscount = $rawDiscountValue > 0;
        $discountType = $hasDefaultDiscount
            ? (($branchPricing['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent')
            : 'fixed';
        $discountValue = $hasDefaultDiscount ? (int) round($rawDiscountValue) : 0;

        $label = "[{$variant->skuForBranch($branchId)}] " . ($variant->product?->name ?? '-') . ($variant->name ? " - {$variant->name}" : '');

        $this->items[] = [
            'product_variant_id' => $variant->id,
            'label' => $label,
            'unit_id' => $variant->product?->unit_id,
            'quantity' => 1,
            'price' => (int) ($branchPricing['price'] ?? $variant->priceForBranch($branchId)),
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
        ];

        $this->product_search = '';
        $this->showProductDropdown = false;
    }

    public function toggleItemDiscountType(int $index): void
    {
        if (isset($this->items[$index])) {
            $current = $this->items[$index]['discount_type'] ?? 'fixed';
            $this->items[$index]['discount_type'] = $current === 'percent' ? 'fixed' : 'percent';
        }
    }

    public function removeItem(int $index): void
    {
        if (isset($this->items[$index])) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function saveQuotation(): void
    {
        $branchId = $this->resolveBranchId();

        if ($this->isEditMode) {
            abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.edit'), 403);
        } else {
            abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.create'), 403);
        }

        $this->validate([
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,sent,approved,rejected'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required'],
        ], [
            'items.required' => 'Tambahkan minimal 1 produk penawaran.',
            'items.min' => 'Tambahkan minimal 1 produk penawaran.',
        ]);

        if (! $this->customer_id && trim($this->customer_name) === '') {
            $this->addError('customer_id', 'Pilih member pelanggan atau gunakan nama prospek bebas.');
            return;
        }

        $normalizedItems = collect($this->items)->map(function (array $item): array {
            $itemDiscountType = $item['discount_type'] ?? 'fixed';
            $itemDiscountRaw = $item['discount_value'] ?? 0;

            return [
                'product_variant_id' => (int) $item['product_variant_id'],
                'unit_id' => $item['unit_id'] ?: null,
                'quantity' => max(1, (int) $item['quantity']),
                'price' => FormatHelper::parseRupiah($item['price'] ?? 0),
                'discount_type' => $itemDiscountType,
                'discount_value' => $itemDiscountType === 'percent'
                    ? (float) $itemDiscountRaw
                    : (float) FormatHelper::parseRupiah($itemDiscountRaw),
            ];
        })->all();

        $globalDiscountVal = $this->discount_type === 'percent'
            ? (float) $this->discount_value
            : (float) FormatHelper::parseRupiah($this->discount_value);

        $payload = [
            'quotation_number' => trim($this->quotation_number),
            'quotation_date' => $this->quotation_date,
            'valid_until' => $this->valid_until ?: null,
            'branch_id' => $branchId,
            'customer_id' => $this->customer_id,
            'customer_name' => $this->customer_id ? null : trim($this->customer_name),
            'status' => $this->status,
            'discount_type' => $this->discount_type,
            'discount_value' => $globalDiscountVal,
            'tax_rate' => (float) ($this->tax_rate ?: 0),
            'notes' => $this->notes,
            'items' => $normalizedItems,
        ];

        try {
            if ($this->isEditMode && $this->editingQuotationId) {
                $sq = SalesQuotation::where('branch_id', $branchId)->findOrFail($this->editingQuotationId);
                app(UpdateSalesQuotation::class)->execute($sq, $payload);
                $message = "Penawaran {$sq->quotation_number} berhasil diperbarui.";
            } else {
                $sq = app(CreateSalesQuotation::class)->execute($payload);
                $message = "Penawaran {$sq->quotation_number} berhasil dibuat.";
            }

            $this->closeFormModal();
            $this->notifyToast('success', $message);
        } catch (\Throwable $e) {
            $this->notifyToast('error', $e->getMessage());
        }
    }

    public function updateStatus(int $id, string $newStatus): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.edit'), 403);

        if (! in_array($newStatus, ['draft', 'sent', 'approved', 'rejected'], true)) {
            return;
        }

        $sq = SalesQuotation::where('branch_id', $this->resolveBranchId())->findOrFail($id);
        if ($sq->status === 'closed') {
            $this->notifyToast('error', 'Penawaran yang sudah Closed tidak bisa diubah statusnya.');
            return;
        }

        $sq->update(['status' => $newStatus]);
        $this->notifyToast('success', "Status {$sq->quotation_number} diubah menjadi " . ucfirst($newStatus) . '.');
    }

    public function deleteQuotation(int $id): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.delete'), 403);

        $sq = SalesQuotation::where('branch_id', $this->resolveBranchId())->findOrFail($id);
        if ($sq->status === 'closed') {
            $this->notifyToast('error', 'Penawaran yang sudah menjadi Faktur tidak dapat dihapus.');
            return;
        }

        $number = $sq->quotation_number;
        $sq->delete();
        $this->notifyToast('success', "Penawaran {$number} berhasil dihapus.");
    }

    public function openDetailModal(int $id): void
    {
        $sq = SalesQuotation::where('branch_id', $this->resolveBranchId())->findOrFail($id);
        $this->detailQuotationId = $sq->id;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->detailQuotationId = null;
    }

    public function openWaModal(int $id): void
    {
        $sq = SalesQuotation::with('customer')
            ->where('branch_id', $this->resolveBranchId())
            ->findOrFail($id);

        $this->waQuotationId = $sq->id;
        $this->waQuotationNumber = $sq->quotation_number;
        $this->waPhone = (string) ($sq->customer?->phone ?? '');
        $this->showWaModal = true;
    }

    public function closeWaModal(): void
    {
        $this->showWaModal = false;
        $this->waQuotationId = null;
        $this->waQuotationNumber = '';
        $this->waPhone = '';
    }

    public function sendWhatsApp(): void
    {
        $this->validate([
            'waPhone' => ['required', 'string', 'min:8', 'max:25'],
        ], [
            'waPhone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
        ]);

        $sq = SalesQuotation::with(['customer', 'createdBy', 'items.productVariant.product', 'items.unit'])
            ->where('branch_id', $this->resolveBranchId())
            ->findOrFail($this->waQuotationId);

        $result = app(SendWhatsAppSalesQuotation::class)->execute($sq, $this->waPhone);
        if ($result['success'] ?? false) {
            $this->closeWaModal();
            $this->notifyToast('success', "PDF {$sq->quotation_number} berhasil dikirim via WhatsApp.");
        } else {
            $this->notifyToast('error', $result['message'] ?? 'Gagal mengirim PDF via WhatsApp.');
        }
    }

    /**
     * Redirect an approved SQ to POS Kasir (/pos?from_sq={id}) after verifying an open CashSession exists.
     */
    public function issueInvoice(int $id)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.sales_quotations.convert'), 403);

        $branchId = $this->resolveBranchId();
        $sq = SalesQuotation::where('branch_id', $branchId)->findOrFail($id);

        if ($sq->status !== 'approved') {
            $this->notifyToast('error', 'Hanya penawaran berstatus Approved yang dapat diterbitkan menjadi faktur.');
            return null;
        }

        $activeSession = CashSession::where('branch_id', $branchId)
            ->where('status', 'open')
            ->first();

        if (! $activeSession) {
            Notification::make()
                ->title('Sesi Kasir Belum Dibuka')
                ->body('Buka sesi kasir terlebih dahulu sebelum menerbitkan faktur penawaran ke POS.')
                ->warning()
                ->send();

            session()->flash('warning', 'Buka sesi kasir terlebih dahulu sebelum menerbitkan faktur dari penawaran.');

            return $this->redirect('/pos/session');
        }

        return $this->redirect('/pos?from_sq=' . $sq->id);
    }

    public function getPreviewTotalsProperty(): array
    {
        $subtotal = 0;
        foreach ($this->items as $item) {
            $qty = max(0, (int) ($item['quantity'] ?? 0));
            $price = FormatHelper::parseRupiah($item['price'] ?? 0);
            $lineSubtotal = $qty * $price;
            $dType = $item['discount_type'] ?? 'fixed';
            $dVal = $dType === 'percent'
                ? (float) ($item['discount_value'] ?? 0)
                : (float) FormatHelper::parseRupiah($item['discount_value'] ?? 0);
            $dAmount = $dType === 'percent'
                ? min($lineSubtotal, $lineSubtotal * ($dVal / 100))
                : min($lineSubtotal, $dVal * $qty);
            $subtotal += max(0, $lineSubtotal - $dAmount);
        }

        $gVal = $this->discount_type === 'percent'
            ? (float) ($this->discount_value ?: 0)
            : (float) FormatHelper::parseRupiah($this->discount_value ?: 0);
        $discountAmount = $this->discount_type === 'percent'
            ? ($subtotal * ($gVal / 100))
            : $gVal;
        $afterDiscount = max(0, $subtotal - $discountAmount);
        $taxRate = (float) ($this->tax_rate ?: 0);
        $taxAmount = $afterDiscount * ($taxRate / 100);
        $grandTotal = $afterDiscount + $taxAmount;

        return [
            'subtotal' => round($subtotal),
            'discount_amount' => round($discountAmount),
            'tax_amount' => round($taxAmount),
            'grand_total' => round($grandTotal),
        ];
    }

    private function notifyToast(string $type, string $message): void
    {
        $this->dispatch('toast', [
            'type' => $type,
            'message' => $message,
        ]);
    }

    public function render()
    {
        $branchId = $this->resolveBranchId();

        $quotations = SalesQuotation::with(['customer', 'createdBy', 'items'])
            ->where('branch_id', $branchId)
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('quotation_number', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('quotation_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('quotation_date', '<=', $this->dateTo))
            ->latest('id')
            ->paginate($this->perPage);

        // Customer search (shared master customers across branches)
        $searchedCustomers = Customer::query()
            ->when(strlen(trim($this->customer_search)) >= 1, function ($q): void {
                $term = '%' . trim($this->customer_search) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->orderBy('name')
            ->limit(15)
            ->get();

        // Product variants strictly scoped to active branch
        $searchedVariants = ProductVariant::with(['product', 'branchPrices' => fn ($q) => $q->where('branch_id', $branchId)])
            ->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId))
            ->when(strlen(trim($this->product_search)) >= 1, function ($q) use ($branchId): void {
                $term = '%' . trim($this->product_search) . '%';
                $q->where(function ($sub) use ($term, $branchId): void {
                    $sub->where('sku', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', $term))
                        ->orWhereHas('branchStocks', fn ($bs) => $bs
                            ->where('branch_id', $branchId)
                            ->where('branch_sku', 'like', $term));
                });
            })
            ->limit(15)
            ->get()
            ->map(function (ProductVariant $variant) use ($branchId): object {
                $label = "[{$variant->skuForBranch($branchId)}] " . ($variant->product?->name ?? '-') . ($variant->name ? " - {$variant->name}" : '');
                $branchPricing = $variant->getBranchPricing($branchId);
                $rawDiscount = (float) ($branchPricing['discount_value'] ?? 0);
                $discountLabel = null;
                if ($rawDiscount > 0) {
                    $discountLabel = ($branchPricing['discount_type'] ?? 'percent') === 'fixed'
                        ? '-' . FormatHelper::rupiah((int) round($rawDiscount))
                        : '-' . rtrim(rtrim(number_format($rawDiscount, 2, '.', ''), '0'), '.') . '%';
                }

                return (object) [
                    'id' => $variant->id,
                    'name' => $label,
                    'price_formatted' => FormatHelper::rupiah($variant->priceForBranch($branchId)),
                    'discount_label' => $discountLabel,
                ];
            });

        $detailQuotation = $this->detailQuotationId
            ? SalesQuotation::with(['customer', 'createdBy', 'items.productVariant.product', 'items.unit'])
                ->where('branch_id', $branchId)
                ->find($this->detailQuotationId)
            : null;

        return view('livewire.pos-sales-quotations', [
            'quotations' => $quotations,
            'searchedCustomers' => $searchedCustomers,
            'searchedVariants' => $searchedVariants,
            'detailQuotation' => $detailQuotation,
            'previewTotals' => $this->previewTotals,
        ])->layout('layouts.pos', ['title' => 'Penawaran Harga (SQ) — POS']);
    }
}

