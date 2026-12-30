<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\ProductVariant;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Actions\DiscountEvent\CalculateVariantEventDiscount;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Customer\CreateCustomer;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Livewire\Attributes\On;

use App\Livewire\Traits\POS\WithCartManagement;
use App\Livewire\Traits\POS\WithCustomerManagement;
use App\Livewire\Traits\POS\WithDraftTransactions;
use App\Livewire\Traits\POS\WithPaymentHandling;
use App\Livewire\Traits\POS\WithVouchers;

class POS extends Component
{
    use WithCartManagement;
    use WithCustomerManagement;
    use WithDraftTransactions;
    use WithPaymentHandling;
    use WithPagination;

    // Livewire states
    public $search = '';
    public $activeCategory = 'Semua';
    public $visibleCategoryTabs = [];
    public $showCategoryFilterModal = false;
    public $sortBy = 'name_asc';
    public $cart = [];
    
    // Customer search & selection
    public $customerSearch = '';
    public $customerLimit = 20;
    public $selectedCustomerId = null;
    public $selectedCustomerName = 'Umum / Walk-in';
    public $customerPhone = '';
    public $isLoyaltyMember = false;
    public $usePoints = false;
    public $customerPoints = 0;
    public int $redeemPoints = 0;
    public ?string $customerLoyaltyExpiresAt = null;
    public bool $customerLoyaltyIsExpired = false;
    const POINT_VALUATION = 1000;

    // Create Customer Modal State
    public $showCreateCustomerModal = false;
    public $newCustomerName = '';
    public $newCustomerPhone = '';
    public $newCustomerEmail = '';
    public $newCustomerAddress = '';
    public $newCustomerPricingTierId = null;
    public $newCustomerSaleCategoryId = null;
    public $newCustomerIsLoyaltyMember = false;

    // Held transactions and reprint
    public $showHeldModal = false;
    public $isHeldModalMandatory = false;
    public $lastSaleId = null;
    public $editingSaleId = null;
    public ?int $sourceSalesQuotationId = null;
    public string $sourceSalesQuotationNumber = '';
    public string $sourceProspectName = '';
    public ?int $sourceServiceOrderId = null;
    public string $sourceServiceTicketCode = '';
    public string $sourceServiceDeviceName = '';

    // Save as Service (Inap) Modal State
    public bool $showSaveServiceModal = false;
    public bool $showServiceCustomerDropdown = false;
    public bool $showServiceTechnicianDropdown = false;
    public ?int $serviceCustomerId = null;
    public string $serviceCustomerSearch = '';
    public string $serviceCustomerName = '';
    public string $serviceCustomerPhone = '';
    public bool $serviceCreateNewCustomer = false;
    public string $serviceDeviceName = '';
    public $serviceTechnicianId = null;
    public string $serviceTechnicianSearch = '';
    public string $serviceTechnicianName = '';
    public string $serviceComplaint = '';
    public $currentDraftId = null;
    public $lastSavedDraftHash = null;

    // Product search modal
    public $showProductSearchModal = false;
    public int $productPage = 1;
    public string $viewMode = 'grid';
    const PRODUCTS_PER_PAGE = 15;

    // Payment state
    public $notes = '';
    public $discountValue = 0;
    public $discountType = 'percent';
    public $enableTax = false;
    public $taxPercent = 11;
    public $showPaymentModal = false;

    // Checkout PIN/OTP & Operational confirmation state
    public bool $operationalMode = false;
    public string $defaultOperationalType = 'operasional_toko';
    public string $operationalTypeSelection = '';
    public string $operationalPurpose = '';
    public string $operationalRecipient = '';
    public string $operationalNotes = '';
    public string $operationalFormError = '';
    public bool $showCheckoutOtpModal = false;
    public string $checkoutOtpCode = '';
    public string $checkoutOtpError = '';
    public string $checkoutOtpMode = 'operational_only'; // 'operational_only' | 'payment_checkout'
    public array $pendingCheckoutPayload = [];
    public bool $pendingCheckoutSendWhatsApp = false;

    // Available branches and current branch
    public $selectedBranchId = null;
    public $selectedBranchName = '';
    public $selectedStoreName = '';
    public $selectedLogoUrl = '';

    // Pricing Tier selection
    public $selectedPricingTierId = null;

    // Sales Rep and Invoice Date
    public $selectedSalesRepId = null;
    public $selectedSalesRepName = '';
    public $salesSearch = '';
    public $saleCategory = 'Store';
    public string $previewInvoiceNumber = '';
    public $invoiceDate = '';
    public $activeSessionInfo = [];

    public function boot(): void
    {
        $user = Auth::user();
        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature($user, 'fo.pos.view'), 403);
        if ($this->editingSaleId) {
            abort_unless(\App\Helpers\PermissionHelper::can($user, 'fo.pos.edit_sale'), 403);
        }
    }

    public function updatedDiscountValue($value): void
    {
        abort_unless(\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
    }

    public function mount()
    {
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $activeSession = \App\Models\CashSession::with('user')
            ->where('branch_id', $activeBranchId)
            ->where('status', 'open')
            ->first();

        if (!$activeSession) {
            Notification::make()
                ->title('Sesi Kasir Belum Dibuka')
                ->body('Anda harus membuka sesi kasir terlebih dahulu sebelum dapat mengakses POS.')
                ->warning()
                ->send();
            return redirect()->to('/pos/session');
        }

        $this->activeSessionInfo = [
            'id'           => $activeSession->id,
            'opened_at'    => $activeSession->opened_at->format('d M Y H:i'),
            'opening_cash' => $activeSession->opening_cash,
            'opened_by'    => $activeSession->user?->name ?? (Auth::user()?->name ?? 'Kasir'),
        ];

        // Lock selected branch to the active session's branch
        $this->selectedBranchId = $activeSession->branch_id;

        // Initialize pricing tiers from cached collection
        $this->selectedPricingTierId = $this->getDefaultRetailPricingTierId();

        // Initialize sales representatives and invoice date
        $this->selectedSalesRepId = Auth::id();
        $this->selectedSalesRepName = Auth::user() ? Auth::user()->name : '';
        $this->invoiceDate = now()->format('Y-m-d');
        $this->saleCategory = $this->getDefaultSaleCategoryName();
        if (request()->query('mode') === 'operational' && ! request()->query('edit')) {
            $this->operationalMode = true;
        }
        $this->updatePreviewInvoiceNumber();
        $this->viewMode = session('pos_view_mode', 'grid');

        $this->visibleCategoryTabs = session('pos_visible_categories', []);
        if (empty($this->visibleCategoryTabs)) {
            // default top 6 categories
            $this->visibleCategoryTabs = collect($this->availableCategories)->take(6)->pluck('name')->toArray();
        }

        $this->updateBranchDetails();

        // Load sale for editing if query parameter is present
        $saleId = request()->query('edit');
        if ($saleId) {
            abort_unless(\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.edit_sale'), 403);
            if (! \App\Helpers\PosOtpHelper::hasValidEditSaleSession((int) $saleId, Auth::user())) {
                Notification::make()
                    ->title('Otorisasi OTP Diperlukan')
                    ->body('Silakan verifikasi kode OTP dari Owner melalui Daftar Transaksi sebelum mengedit transaksi ini.')
                    ->warning()
                    ->send();
                return redirect()->to('/pos/transactions');
            }
            $sale = \App\Models\Sale::with([
                'items.variant.product',
                'items.variant.tierPrices',
                'items.variant.branchPrices' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
                'customer',
                'salesRep',
            ])->find($saleId);
            if ($sale) {
                if ($sale->branch_id !== $this->selectedBranchId) {
                    Notification::make()
                        ->title('Cabang Berbeda')
                        ->body('Transaksi ini terdaftar di cabang lain.')
                        ->danger()
                        ->send();
                } else {
                    $this->editingSaleId = $sale->id;
                    $this->previewInvoiceNumber = $sale->invoice_number;
                    if ($sale->customer) {
                        $this->selectedCustomerId = $sale->customer_id;
                        $this->selectedCustomerName = $sale->customer->name;
                        $this->customerPhone = $sale->customer->phone ?? '';
                        $membership = $sale->customer->loyaltyForBranch((int) $this->selectedBranchId);
                        $this->isLoyaltyMember = $membership?->isCurrentlyActive() ?? false;
                        $this->customerLoyaltyIsExpired = $membership?->isExpired() ?? false;
                        $this->customerLoyaltyExpiresAt = $membership?->expires_at?->format('d/m/Y');
                        $basePoints = $membership ? (int) $membership->points_balance : 0;
                        $this->customerPoints = $this->isLoyaltyMember
                            ? max(0, $basePoints + (int) $sale->loyalty_points_redeemed - (int) $sale->loyalty_points_earned)
                            : 0;
                        $this->redeemPoints = (int) $sale->loyalty_points_redeemed;
                        $this->usePoints = $this->redeemPoints > 0;
                    } else {
                        $this->selectedCustomerId = null;
                        $this->selectedCustomerName = 'Umum / Walk-in';
                        $this->customerPhone = '';
                        $this->isLoyaltyMember = false;
                        $this->customerLoyaltyIsExpired = false;
                        $this->customerLoyaltyExpiresAt = null;
                        $this->customerPoints = 0;
                        $this->redeemPoints = 0;
                        $this->usePoints = false;
                    }
                    
                    $this->selectedSalesRepId = $sale->sales_rep_id;
                    $this->selectedSalesRepName = $sale->salesRep->name ?? '';
                    $resolvedCategoryName = $sale->sale_category_id
                        ? (\App\Models\SaleCategory::resolveForBranch((int) $sale->sale_category_id, (int) $this->selectedBranchId)?->name ?? $sale->sale_category)
                        : $sale->sale_category;
                    $this->saleCategory = $resolvedCategoryName;
                    $this->discountValue = $sale->discount_amount;
                    $this->discountType = 'fixed';
                    $this->enableTax = $sale->tax_amount > 0;
                    $this->notes = $sale->notes ?? '';
                    $this->invoiceDate = $sale->invoice_date->format('Y-m-d');
                    if ($sale->is_operational_only) {
                        $this->operationalMode = true;
                        $this->operationalTypeSelection = (string) ($sale->items->first()?->operational_type ?? '');
                        $this->operationalPurpose = (string) ($sale->operational_purpose ?? '');
                        $this->operationalRecipient = (string) ($sale->operational_recipient ?? '');
                        $this->operationalNotes = (string) ($sale->notes ?? '');
                    }

                    $resolvedSaleTierId = $sale->pricing_tier_id
                        ?: ($sale->customer?->pricing_tier_id ?: null);
                    $this->selectedPricingTierId = $resolvedSaleTierId
                        ? (\App\Models\PricingTier::resolveIdForBranch((int) $resolvedSaleTierId, (int) $this->selectedBranchId) ?? $this->getDefaultRetailPricingTierId())
                        : $this->getDefaultRetailPricingTierId();
                    
                    $this->cart = [];
                    foreach ($sale->items as $item) {
                        $v = $item->variant;
                        if (!$v) continue;
                        
                        $name = $v->product->name;
                        if ($v->name) {
                            $name .= ' (' . $v->name . ')';
                        }

                        $tierPricesMap = $v->effectiveTierPricesMap($this->selectedBranchId);

                        $resolvedItemTierId = $item->pricing_tier_id
                            ? (\App\Models\PricingTier::resolveIdForBranch((int) $item->pricing_tier_id, (int) $this->selectedBranchId) ?? $this->selectedPricingTierId)
                            : $this->selectedPricingTierId;
                        
                        $branchPricing = $v->getBranchPricing($this->selectedBranchId);
                        $this->cart[$v->id] = [
                            'variant_id' => $v->id,
                            'name' => $name,
                            'price' => $item->unit_price,
                            'base_price' => $branchPricing['price'],
                            'tier_prices' => $tierPricesMap,
                            'qty' => $item->quantity,
                            'type' => $v->product->type,
                            'category' => $v->product->category ?? null,
                            'emoji' => $v->product->isService() ? '🛠️' : ($v->product->isBundle() ? '📦' : '🎸'),
                            'notes' => $item->notes ?? '',
                            'discount_value' => $item->isOperational()
                                ? 100
                                : ($item->discount_amount > 0 ? (int) round($item->discount_amount / max(1, $item->quantity)) : 0),
                            'discount_type' => $item->isOperational()
                                ? 'percent'
                                : ($item->discount_amount > 0 ? 'fixed' : 'percent'),
                            'default_discount_value' => $branchPricing['discount_value'] ?? 0,
                            'default_discount_type' => (!empty($branchPricing['discount_value']) && $branchPricing['discount_value'] > 0)
                                ? ($branchPricing['discount_type'] ?? 'percent')
                                : 'percent',
                            'discount_amount' => $item->discount_amount,
                            'allow_manual_discount' => (bool) ($branchPricing['allow_manual_discount'] ?? true),
                            'operational_type' => $item->operational_type ?: null,
                            'pricing_tier_id' => $resolvedItemTierId,
                            'sales_rep_id' => $item->sales_rep_id,
                            'technician_id' => $item->technician_id,
                        ];
                    }

                    Notification::make()
                        ->title('Mengedit Transaksi')
                        ->body("Memuat data transaksi {$sale->invoice_number} ke dalam keranjang.")
                        ->info()
                        ->send();
                }
            }
        } elseif ($fromSqId = request()->query('from_sq')) {
            $this->loadFromSalesQuotation((int) $fromSqId);
        } elseif ($fromServiceId = request()->query('from_service')) {
            $this->loadFromServiceOrder((int) $fromServiceId);
        } else {
            // Automatically open held transactions modal if any exist and we're not editing an existing sale
            if ($this->heldTransactionsCount > 0) {
                $this->showHeldModal = true;
                $this->isHeldModalMandatory = true;
            }
        }
    }

    public function clearSourceSalesQuotation(): void
    {
        $this->sourceSalesQuotationId = null;
        $this->sourceSalesQuotationNumber = '';
        $this->sourceProspectName = '';
    }

    public function clearSourceServiceOrder(): void
    {
        $this->sourceServiceOrderId = null;
        $this->sourceServiceTicketCode = '';
        $this->sourceServiceDeviceName = '';
    }

    protected function loadFromServiceOrder(int $serviceOrderId): void
    {
        abort_unless(
            \App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.service.view', 'fo.pos.checkout']),
            403
        );

        $so = \App\Models\ServiceOrder::with([
            'customer',
            'items.productVariant.product',
            'items.productVariant.tierPrices',
            'items.productVariant.branchPrices' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
            'items.productVariant.branchStocks' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
        ])->find($serviceOrderId);

        if (! $so || (int) $so->branch_id !== (int) $this->selectedBranchId) {
            Notification::make()
                ->title('Tiket Service Tidak Ditemukan')
                ->body('Tiket service tidak ditemukan pada cabang aktif.')
                ->danger()
                ->send();
            return;
        }

        if ($so->sale_id) {
            Notification::make()
                ->title('Tiket Service Sudah Dibayar')
                ->body("Tiket {$so->ticket_code} sudah pernah diterbitkan struk pembayarannya.")
                ->warning()
                ->send();
            return;
        }

        if ($so->status === 'cancelled') {
            Notification::make()
                ->title('Tiket Service Dibatalkan')
                ->body("Tiket {$so->ticket_code} berstatus dibatalkan.")
                ->warning()
                ->send();
            return;
        }

        $this->sourceServiceOrderId = $so->id;
        $this->sourceServiceTicketCode = (string) $so->ticket_code;
        $this->sourceServiceDeviceName = (string) $so->device_name;

        if ($so->customer) {
            $this->selectedCustomerId = $so->customer_id;
            $this->selectedCustomerName = $so->customer->name;
            $this->customerPhone = $so->customer->phone ?? ($so->customer_phone ?? '');
            $membership = $so->customer->loyaltyForBranch((int) $this->selectedBranchId);
            $this->isLoyaltyMember = $membership?->isCurrentlyActive() ?? false;
            $this->customerLoyaltyIsExpired = $membership?->isExpired() ?? false;
            $this->customerLoyaltyExpiresAt = $membership?->expires_at?->format('d/m/Y');
            $this->customerPoints = $this->isLoyaltyMember ? (int) $membership->points_balance : 0;
        } else {
            $this->selectedCustomerId = null;
            $this->selectedCustomerName = filled($so->customer_name) ? $so->customer_name : 'Umum / Walk-in';
            $this->customerPhone = $so->customer_phone ?? '';
            $this->isLoyaltyMember = false;
            $this->customerLoyaltyIsExpired = false;
            $this->customerLoyaltyExpiresAt = null;
            $this->customerPoints = 0;
        }
        $this->redeemPoints = 0;
        $this->usePoints = false;

        $this->notes = "Ref Service: {$so->ticket_code} — {$so->device_name}";
        $this->cart = [];
        $stockWarnings = [];

        foreach ($so->items as $item) {
            $v = $item->productVariant;
            if (! $v) {
                continue;
            }

            $qty = max(1, (int) $item->quantity);
            if ($v->product && ($v->product->isPhysical() || $v->product->isBundle())) {
                $stock = $v->stockForBranch($this->selectedBranchId);
                if ($stock < $qty) {
                    $stockWarnings[] = "{$v->product->name} (butuh {$qty}, stok {$stock})";
                }
            }

            $name = $v->product?->name ?? $item->item_name;
            if ($v->name) {
                $name .= ' (' . $v->name . ')';
            }

            $branchSku = $v->branchStocks->firstWhere('branch_id', $this->selectedBranchId)?->branch_sku ?: $v->sku;
            $discountAmount = (int) ($item->discount_amount ?? 0);

            if (isset($this->cart[$v->id])) {
                $this->cart[$v->id]['qty'] += $qty;
            } else {
                $this->cart[$v->id] = [
                    'variant_id' => $v->id,
                    'sku' => $branchSku,
                    'name' => $name,
                    'price' => (int) $item->unit_price,
                    'base_price' => $v->priceForBranch($this->selectedBranchId),
                    'tier_prices' => $v->effectiveTierPricesMap($this->selectedBranchId),
                    'qty' => $qty,
                    'type' => $v->product?->type ?? 'physical',
                    'category' => $v->product?->category ?? null,
                    'emoji' => $v->product?->isService() ? '🛠️' : ($v->product?->isBundle() ? '📦' : '🎸'),
                    'notes' => $item->notes ?? '',
                    'discount_value' => $discountAmount > 0 ? (int) round($discountAmount / max(1, $qty)) : 0,
                    'discount_type' => 'fixed',
                    'discount_amount' => $discountAmount,
                    'tax_value' => 0,
                    'tax_type' => 'percent',
                    'tax_amount' => 0,
                    'pricing_tier_id' => $this->selectedPricingTierId,
                    'sales_rep_id' => null,
                    'technician_id' => $item->technician_id ?? $so->technician_id,
                ];
            }

            $this->recalculateItemDiscountAmount($v->id);
            $this->recalculateItemTaxAmount($v->id);
        }

        $this->clearComputedCartTotals();
        $this->syncCartStateToModal();

        $body = "Tiket {$so->ticket_code} ({$so->device_name}) berhasil dimuat ke kasir POS.";
        if (! empty($stockWarnings)) {
            $body .= ' Perhatian stok kurang: ' . implode(', ', $stockWarnings) . '.';
        }

        Notification::make()
            ->title('Tiket Service Dimuat ke POS')
            ->body($body)
            ->success()
            ->send();
    }

    protected function loadFromSalesQuotation(int $quotationId): void
    {
        abort_unless(\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.sales_quotations.convert'), 403);

        $sq = \App\Models\SalesQuotation::with([
            'customer',
            'items.productVariant.product',
            'items.productVariant.tierPrices',
            'items.productVariant.branchPrices' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
            'items.productVariant.branchStocks' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
        ])->find($quotationId);

        if (! $sq || (int) $sq->branch_id !== (int) $this->selectedBranchId) {
            Notification::make()
                ->title('Penawaran Tidak Ditemukan')
                ->body('Penawaran harga tidak ditemukan pada cabang aktif.')
                ->danger()
                ->send();
            return;
        }

        if ($sq->status !== 'approved') {
            Notification::make()
                ->title('Status Penawaran Belum Disetujui')
                ->body("Penawaran {$sq->quotation_number} berstatus {$sq->status} dan tidak dapat dikonversi ke POS.")
                ->warning()
                ->send();
            return;
        }

        $this->sourceSalesQuotationId = $sq->id;
        $this->sourceSalesQuotationNumber = (string) $sq->quotation_number;

        if ($sq->customer) {
            $this->selectedCustomerId = $sq->customer_id;
            $this->selectedCustomerName = $sq->customer->name;
            $this->customerPhone = $sq->customer->phone ?? '';
            $membership = $sq->customer->loyaltyForBranch((int) $this->selectedBranchId);
            $this->isLoyaltyMember = $membership?->isCurrentlyActive() ?? false;
            $this->customerLoyaltyIsExpired = $membership?->isExpired() ?? false;
            $this->customerLoyaltyExpiresAt = $membership?->expires_at?->format('d/m/Y');
            $this->customerPoints = $this->isLoyaltyMember ? (int) $membership->points_balance : 0;
            $this->sourceProspectName = '';
        } else {
            $prospect = trim((string) ($sq->customer_name ?? ''));
            $this->selectedCustomerId = null;
            $this->selectedCustomerName = $prospect !== '' ? $prospect : 'Umum / Walk-in';
            $this->customerPhone = '';
            $this->isLoyaltyMember = false;
            $this->customerLoyaltyIsExpired = false;
            $this->customerLoyaltyExpiresAt = null;
            $this->customerPoints = 0;
            $this->sourceProspectName = $prospect;
        }
        $this->redeemPoints = 0;
        $this->usePoints = false;

        $this->discountType = ($sq->discount_type === 'percent') ? 'percent' : 'fixed';
        $this->discountValue = $sq->discount_value ?? 0;
        if ((float) ($sq->tax_rate ?? 0) > 0) {
            $this->enableTax = true;
            $this->taxPercent = (float) $sq->tax_rate;
        } else {
            $this->enableTax = false;
        }

        $refNote = "Ref: {$sq->quotation_number}" . ($this->sourceProspectName !== '' ? " | Prospek: {$this->sourceProspectName}" : '');
        $baseNotes = trim((string) ($sq->notes ?? ''));
        $this->notes = $baseNotes !== '' ? "{$refNote} — {$baseNotes}" : $refNote;

        $this->cart = [];
        $stockWarnings = [];

        foreach ($sq->items as $item) {
            $v = $item->productVariant;
            if (! $v) {
                continue;
            }

            $qty = max(1, (int) $item->quantity);
            if ($v->product && ($v->product->isPhysical() || $v->product->isBundle())) {
                $stock = $v->stockForBranch($this->selectedBranchId);
                if ($stock < $qty) {
                    $stockWarnings[] = "{$v->product->name} (butuh {$qty}, stok {$stock})";
                }
            }

            $name = $v->product?->name ?? '-';
            if ($v->name) {
                $name .= ' (' . $v->name . ')';
            }

            $itemDiscountType = ($item->discount_type === 'percent') ? 'percent' : 'fixed';
            $itemDiscountValue = ($itemDiscountType === 'percent')
                ? (float) ($item->discount_value ?? 0)
                : (int) round((float) ($item->discount_value ?? $item->discount_amount ?? 0));

            if (isset($this->cart[$v->id])) {
                $this->cart[$v->id]['qty'] += $qty;
            } else {
                $this->cart[$v->id] = [
                    'variant_id' => $v->id,
                    'name' => $name,
                    'price' => (int) $item->price,
                    'base_price' => $v->priceForBranch($this->selectedBranchId),
                    'tier_prices' => $v->effectiveTierPricesMap($this->selectedBranchId),
                    'qty' => $qty,
                    'type' => $v->product?->type ?? 'physical',
                    'category' => $v->product?->category ?? null,
                    'emoji' => $v->product?->isService() ? '🛠️' : ($v->product?->isBundle() ? '📦' : '🎸'),
                    'notes' => '',
                    'discount_value' => $itemDiscountValue,
                    'discount_type' => $itemDiscountType,
                    'discount_amount' => 0,
                    'tax_value' => 0,
                    'tax_type' => 'percent',
                    'tax_amount' => 0,
                    'pricing_tier_id' => $this->selectedPricingTierId,
                    'sales_rep_id' => null,
                    'technician_id' => null,
                ];
            }

            $this->recalculateItemDiscountAmount($v->id);
            $this->recalculateItemTaxAmount($v->id);
        }

        $this->clearComputedCartTotals();
        $this->syncCartStateToModal();

        $body = "Data penawaran {$sq->quotation_number} berhasil dimuat ke keranjang POS.";
        if (! empty($stockWarnings)) {
            $body .= ' Perhatian stok kurang: ' . implode(', ', $stockWarnings) . '.';
        }

        Notification::make()
            ->title('Penawaran Dimuat ke POS')
            ->body($body)
            ->{empty($stockWarnings) ? 'info' : 'warning'}()
            ->send();
    }

    public function updatedSelectedBranchId($value)
    {
        // Enforce active session branch lock
        $activeSession = \App\Models\CashSession::where('branch_id', $this->selectedBranchId)
            ->where('status', 'open')
            ->first();

        if ($activeSession) {
            $this->selectedBranchId = $activeSession->branch_id;
        }
        $this->updateBranchDetails();
    }

    public function updatedSelectedPricingTierId($value)
    {
        if ($value === 'custom' || empty($this->cart)) {
            return;
        }

        $activeEvent = DiscountEvent::activeForBranch($this->selectedBranchId ? (int) $this->selectedBranchId : null);
        $variants = ProductVariant::with([
            'product:id,name,type,category',
            'tierPrices',
            'branchPrices' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
            'branchStocks' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
        ])->whereIn('id', array_keys($this->cart))->get()->keyBy('id');
        foreach ($this->cart as $variantId => $item) {
            $variant = $variants->get($variantId);
            if ($variant) {
                $newPrice = $variant->priceForTier($value, $this->selectedBranchId);
                $this->cart[$variantId]['pricing_tier_id'] = $value;
                $this->cart[$variantId]['price'] = $newPrice;
                if ($activeEvent !== null && empty($this->cart[$variantId]['event_discount_cancelled'])) {
                    $eventCalc = CalculateVariantEventDiscount::execute(
                        $variant,
                        $this->selectedBranchId ? (int) $this->selectedBranchId : null,
                        (int) $newPrice,
                        $activeEvent,
                        $this->saleCategory
                    );
                    if ($eventCalc['has_discount']) {
                        $isFixedEventDiscount = ($eventCalc['discount_type'] ?? 'percent') === 'fixed';
                        $this->cart[$variantId]['discount_value'] = $isFixedEventDiscount ? (int) $eventCalc['discount_amount'] : (int) $eventCalc['discount_percent'];
                        $this->cart[$variantId]['discount_type'] = $isFixedEventDiscount ? 'fixed' : 'percent';
                        $this->cart[$variantId]['discount_event_name'] = $activeEvent->name;
                    } else {
                        $this->cart[$variantId]['discount_value'] = $this->cart[$variantId]['default_discount_value'] ?? 0;
                        $this->cart[$variantId]['discount_type'] = $this->cart[$variantId]['default_discount_type'] ?? 'percent';
                        $this->cart[$variantId]['discount_event_name'] = null;
                    }
                }
                $this->recalculateItemDiscountAmount($variantId);
                $this->recalculateItemTaxAmount($variantId);
            }
        }
    }

    public function setPricingTier($tierId)
    {
        $this->selectedPricingTierId = $tierId;
        $this->updatedSelectedPricingTierId($tierId);
    }

    protected function updateBranchDetails()
    {
        $branch = Branch::find($this->selectedBranchId);
        if ($branch) {
            $this->selectedBranchName = $branch->name;
            $this->selectedStoreName = $branch->store_name ?: $branch->name ?: 'Diego Music Store & Repair';
            $this->selectedLogoUrl = (!empty($branch->logo_path) && trim($branch->logo_path) !== '') ? \Illuminate\Support\Facades\Storage::url($branch->logo_path) : null;
        } else {
            $this->selectedBranchName = '';
            $this->selectedStoreName = 'Diego Music Store & Repair';
            $this->selectedLogoUrl = null;
        }
    }

    /**
     * Ambil semua kategori unik dari DB yang memiliki produk aktif.
     * Digunakan untuk render tab kategori di UI POS.
     * Format: [['name' => 'GITAR ELECTRIC', 'count' => 368], ...]
     */
    public function getAvailableCategoriesProperty()
    {
        $branchId = $this->selectedBranchId;
        $cacheKey = 'pos_available_categories_branch_' . ($branchId ?: 'all');

        return cache()->remember($cacheKey, 300, function () use ($branchId) {
            return \App\Models\Product::where('is_active', true)
                ->when($branchId, fn ($q) => $q->whereHas('variants.branchStocks', fn ($bs) => $bs->where('branch_id', $branchId)))
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->selectRaw('category, COUNT(*) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get()
                ->map(fn($p) => ['name' => $p->category, 'count' => $p->total]);
        });
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['grid', 'list']) ? $mode : 'grid';
        session(['pos_view_mode' => $this->viewMode]);
    }

    public function updateVisibleCategories($categories)
    {
        $this->visibleCategoryTabs = $categories;
        session(['pos_visible_categories' => $this->visibleCategoryTabs]);
        $this->showCategoryFilterModal = false;
    }

    public function updatedVisibleCategoryTabs($value)
    {
        if (count($value) > 6) {
            $this->visibleCategoryTabs = array_slice($value, 0, 6);
        }
        session(['pos_visible_categories' => $this->visibleCategoryTabs]);
    }

    // Load products filtered by category and search
    // OPTIMASI TINGGI: join langsung ke products, eager load kolom spesifik, tanpa subquery whereHas
    public function getProductsProperty()
    {
        // Guard: jangan query apapun kalau modal belum terbuka
        if (!$this->showProductSearchModal) {
            return collect();
        }

        $branchId = $this->selectedBranchId;

        $query = ProductVariant::query()
            ->select('product_variants.*')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->with([
                'product:id,name,type,category,is_active',
                'branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock', 'hpp')
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
                'branchPrices' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'price', 'cost_price', 'hpp', 'discount_value', 'discount_type', 'tax_value', 'tax_type')
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
                'tierPrices' => fn($q) => $q->select('id', 'product_variant_id', 'pricing_tier_id', 'price', 'is_manual_override'),
                'bundleItems.childVariant.product:id,name,type',
                'bundleItems.childVariant.branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock')
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            ])
            ->where('product_variants.is_active', true)
            ->where('products.is_active', true)
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereExists(function ($sub) use ($branchId) {
                    $sub->selectRaw('1')
                        ->from('product_branch_stocks')
                        ->whereColumn('product_branch_stocks.product_variant_id', 'product_variants.id')
                        ->where('product_branch_stocks.branch_id', $branchId);
                });
            });

        // Filter kategori langsung via kolom products.category
        if ($this->activeCategory !== 'Semua') {
            $query->where('products.category', $this->activeCategory);
        }

        // Search filter (SKU, name, barcode, nama produk)
        if (!empty($this->search)) {
            $search = trim($this->search);
            $likeSearch = '%' . $search . '%';
            
            $query->where(function ($q) use ($likeSearch) {
                $q->where('product_variants.barcode', 'like', $likeSearch)
                  ->orWhere('product_variants.sku', 'like', $likeSearch)
                  ->orWhere('product_variants.name', 'like', $likeSearch)
                  ->orWhere('products.name', 'like', $likeSearch);
            });
        }

        // Apply Sorting
        switch ($this->sortBy) {
            case 'name_desc':
                $query->orderBy('products.name', 'desc');
                break;
            case 'price_asc':
                $query->orderBy('product_variants.price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('product_variants.price', 'desc');
                break;
            case 'name_asc':
            default:
                $query->orderBy('products.name', 'asc');
                break;
        }

        // Apply Pagination
        return $query->paginate(15, ['*'], 'productPage');
    }

    public function getHasMoreProductsProperty(): bool
    {
        return $this->showProductSearchModal && $this->products->hasMorePages();
    }

    // Reset paginasi produk saat search berubah
    public function updatedSearch(): void
    {
        $this->resetPage('productPage');
    }

    // Reset paginasi produk saat kategori berubah
    public function updatedActiveCategory(): void
    {
        $this->resetPage('productPage');
    }

    // Reset paginasi produk saat sorting berubah
    public function updatedSortBy(): void
    {
        $this->resetPage('productPage');
    }

    public function loadMoreCustomers(): void
    {
        $this->customerLimit += 20;
    }

    // Get matching customers for live search dropdown
    public function getCustomersProperty()
    {
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        if (empty($this->customerSearch)) {
            $cacheKey = 'pos_default_customers_branch_' . ($branchId ?? 0) . '_' . $this->customerLimit;

            return cache()->remember($cacheKey, 120, function () use ($branchId) {
                return Customer::select(['id', 'name', 'phone', 'is_loyalty_member'])
                    ->with(['branchLoyalties' => fn ($q) => $q->when($branchId, fn ($sub) => $sub->where('branch_id', $branchId))])
                    ->orderBy('name')
                    ->limit($this->customerLimit)
                    ->get();
            });
        }

        $search = '%' . trim($this->customerSearch) . '%';
        return Customer::select(['id', 'name', 'phone', 'is_loyalty_member'])
            ->with(['branchLoyalties' => fn ($q) => $q->when($branchId, fn ($sub) => $sub->where('branch_id', $branchId))])
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('phone', 'like', $search);
            })
            ->orderBy('name')
            ->limit($this->customerLimit)
            ->get();
    }

    /**
     * Build a branch-scoped active user query matching owner globally or the given role filter within the active branch.
     */
    protected function buildBranchEligibleRoleUsersQuery(callable $roleFilter): \Illuminate\Database\Eloquent\Builder
    {
        $branchId = $this->selectedBranchId;

        return \App\Models\User::query()
            ->with('roles:id,name')
            ->select(['users.id', 'users.name', 'users.email'])
            ->where('users.is_active', true)
            ->where(function ($outer) use ($branchId, $roleFilter) {
                $outer->whereHas('roles', fn ($roleQuery) => $roleQuery->whereRaw('LOWER(name) = ?', ['owner']))
                    ->orWhere(function ($branchScopedQuery) use ($branchId, $roleFilter) {
                        $branchScopedQuery->whereHas('roles', $roleFilter);

                        if ($branchId) {
                            $branchScopedQuery->where(function ($branchQuery) use ($branchId) {
                                $branchQuery->whereHas('branches', fn ($b) => $b->where('branches.id', $branchId))
                                    ->orWhereHas('employee', fn ($e) => $e->where('employees.branch_id', $branchId));
                            });
                        }
                    });
            });
    }

    /**
     * Build the base query for eligible POS sales representatives:
     * active Owner users globally plus active users holding any Sales role
     * strictly assigned to the active branch (never falling back to other branches).
     */
    protected function buildEligibleSalesRepsQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->buildBranchEligibleRoleUsersQuery(
            fn ($roleQuery) => $roleQuery->whereRaw('LOWER(name) LIKE ?', ['%sales%'])
        );
    }

    /**
     * Build the base query for eligible service technicians: all active employees/users of the active branch
     * (plus active owner), strictly isolated per branch.
     */
    protected function buildEligibleTechniciansQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $branchId = $this->selectedBranchId;

        return \App\Models\User::query()
            ->with('roles:id,name')
            ->select(['users.id', 'users.name', 'users.email'])
            ->where('users.is_active', true)
            ->where(function ($outer) use ($branchId): void {
                $outer->whereHas('roles', fn ($roleQuery) => $roleQuery->whereRaw('LOWER(name) = ?', ['owner']));

                if ($branchId) {
                    $outer->orWhereHas('branches', fn ($b) => $b->where('branches.id', $branchId))
                        ->orWhereHas('employee', fn ($e) => $e->where('employees.branch_id', $branchId)->where('employees.is_active', true));
                }
            });
    }

    // Active branch employees/technicians for service assignment dropdowns
    public function getTechniciansProperty()
    {
        return $this->buildEligibleTechniciansQuery()
            ->orderBy('users.name')
            ->limit(100)
            ->get();
    }

    public function getServiceCustomersProperty()
    {
        $query = Customer::query()->select(['id', 'name', 'phone']);
        $search = trim($this->serviceCustomerSearch);
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name')->limit(20)->get();
    }

    public function openSaveServiceModal(): void
    {
        $hasServiceItem = collect($this->cart)->contains(fn ($item) => ($item['type'] ?? null) === 'service');
        if (! $hasServiceItem) {
            Notification::make()
                ->title('Tidak Ada Item Jasa')
                ->body('Tambahkan minimal 1 item jasa/service untuk menyimpan tiket service inap.')
                ->warning()
                ->send();
            return;
        }

        $firstServiceTechId = collect($this->cart)
            ->first(fn ($item) => ($item['type'] ?? null) === 'service' && ! empty($item['technician_id']))['technician_id'] ?? null;
        $firstServiceTechName = $firstServiceTechId
            ? (string) ($this->technicians->firstWhere('id', (int) $firstServiceTechId)?->name ?? '')
            : '';

        $this->serviceCustomerId = $this->selectedCustomerId ? (int) $this->selectedCustomerId : null;
        $this->serviceCustomerName = $this->selectedCustomerId ? (string) $this->selectedCustomerName : '';
        $this->serviceCustomerPhone = (string) ($this->customerPhone ?? '');
        $this->serviceCustomerSearch = $this->selectedCustomerId ? (string) $this->selectedCustomerName : '';
        $this->showServiceCustomerDropdown = false;
        $this->serviceCreateNewCustomer = false;
        $this->serviceDeviceName = '';
        $this->serviceTechnicianId = $firstServiceTechId;
        $this->serviceTechnicianName = $firstServiceTechName;
        $this->serviceTechnicianSearch = $firstServiceTechName;
        $this->showServiceTechnicianDropdown = false;
        $this->serviceComplaint = '';
        $this->showSaveServiceModal = true;
    }

    public function closeSaveServiceModal(): void
    {
        $this->showSaveServiceModal = false;
        $this->showServiceCustomerDropdown = false;
        $this->showServiceTechnicianDropdown = false;
    }

    public function getFilteredServiceTechniciansProperty()
    {
        $query = $this->buildEligibleTechniciansQuery();
        $search = trim($this->serviceTechnicianSearch);
        if ($search !== '') {
            $query->where('users.name', 'like', "%{$search}%");
        }

        return $query->orderBy('users.name')->limit(30)->get();
    }

    public function updatedServiceTechnicianSearch($value): void
    {
        $this->showServiceTechnicianDropdown = true;
        if ($this->serviceTechnicianId && $value !== $this->serviceTechnicianName) {
            $this->serviceTechnicianId = null;
        }
        if (! $this->serviceTechnicianId) {
            $this->serviceTechnicianName = trim((string) $value);
        }
    }

    public function selectServiceTechnician(int $id): void
    {
        $tech = $this->buildEligibleTechniciansQuery()
            ->where('users.id', $id)
            ->first();

        if (! $tech) {
            return;
        }

        $this->serviceTechnicianId = (int) $tech->id;
        $this->serviceTechnicianName = (string) $tech->name;
        $this->serviceTechnicianSearch = (string) $tech->name;
        $this->showServiceTechnicianDropdown = false;
        $this->resetErrorBag(['serviceTechnicianName']);
    }

    public function useCustomServiceTechnicianName(): void
    {
        $typed = trim($this->serviceTechnicianSearch);
        if ($typed === '') {
            return;
        }

        $this->serviceTechnicianId = null;
        $this->serviceTechnicianName = $typed;
        $this->serviceTechnicianSearch = $typed;
        $this->showServiceTechnicianDropdown = false;
        $this->resetErrorBag(['serviceTechnicianName']);
    }

    public function clearServiceTechnician(): void
    {
        $this->serviceTechnicianId = null;
        $this->serviceTechnicianName = '';
        $this->serviceTechnicianSearch = '';
        $this->showServiceTechnicianDropdown = true;
    }

    public function updatedServiceCustomerSearch($value): void
    {
        $this->showServiceCustomerDropdown = true;
        if ($this->serviceCustomerId && $value !== $this->serviceCustomerName) {
            $this->serviceCustomerId = null;
        }
        if (! $this->serviceCustomerId) {
            $this->serviceCustomerName = trim((string) $value);
        }
    }

    public function selectServiceCustomer(int $id, ?string $name = null, ?string $phone = null): void
    {
        if ($name === null) {
            $customer = Customer::find($id);
            if (! $customer) {
                return;
            }
            $name = (string) $customer->name;
            $phone = (string) ($customer->phone ?? '');
        }

        $this->serviceCustomerId = $id;
        $this->serviceCustomerName = $name;
        $this->serviceCustomerSearch = $name;
        $this->serviceCustomerPhone = (string) ($phone ?? '');
        $this->showServiceCustomerDropdown = false;
        $this->serviceCreateNewCustomer = false;
        $this->resetErrorBag(['serviceCustomerName']);
    }

    public function useCustomServiceCustomerName(): void
    {
        $typed = trim($this->serviceCustomerSearch);
        if ($typed === '') {
            return;
        }

        $this->serviceCustomerId = null;
        $this->serviceCustomerName = $typed;
        $this->serviceCustomerSearch = $typed;
        $this->showServiceCustomerDropdown = false;
        $this->serviceCreateNewCustomer = false;
        $this->resetErrorBag(['serviceCustomerName']);
    }

    public function quickCreateServiceCustomer(): void
    {
        abort_unless(\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.customers.create'), 403);

        $typed = trim($this->serviceCustomerSearch);
        if ($typed === '') {
            return;
        }

        $phone = trim($this->serviceCustomerPhone);
        $customer = app(\App\Actions\Customer\CreateCustomer::class)->execute([
            'name' => $typed,
            'phone' => $phone !== '' ? $phone : null,
        ]);

        $this->serviceCustomerId = $customer->id;
        $this->serviceCustomerName = $customer->name;
        $this->serviceCustomerSearch = $customer->name;
        $this->serviceCustomerPhone = (string) ($customer->phone ?? $this->serviceCustomerPhone);
        $this->showServiceCustomerDropdown = false;
        $this->serviceCreateNewCustomer = false;
        $this->resetErrorBag(['serviceCustomerName']);

        Notification::make()
            ->title('Pelanggan Ditambahkan')
            ->body("Pelanggan \"{$customer->name}\" berhasil disimpan ke master.")
            ->success()
            ->send();
    }

    public function clearServiceCustomer(): void
    {
        $this->serviceCustomerId = null;
        $this->serviceCustomerName = '';
        $this->serviceCustomerSearch = '';
        $this->serviceCustomerPhone = '';
        $this->serviceCreateNewCustomer = false;
        $this->showServiceCustomerDropdown = true;
    }

    public function saveAsServiceOrder(): void
    {
        $this->validate([
            'serviceDeviceName' => 'required|string|max:255',
            'serviceCustomerName' => 'nullable|string|max:255',
            'serviceCustomerPhone' => 'nullable|string|max:50',
            'serviceTechnicianName' => 'nullable|string|max:255',
        ], [
            'serviceDeviceName.required' => 'Nama alat/barang yang diservice wajib diisi.',
        ]);

        $resolvedCustomerName = trim($this->serviceCustomerName) !== ''
            ? trim($this->serviceCustomerName)
            : trim($this->serviceCustomerSearch);

        $itemsPayload = [];
        foreach ($this->cart as $c) {
            $itemsPayload[] = [
                'product_variant_id' => $c['variant_id'],
                'item_name' => $c['name'] ?? 'Item Service',
                'type' => $c['type'] ?? 'physical',
                'quantity' => (int) ($c['qty'] ?? 1),
                'unit_price' => (int) ($c['price'] ?? 0),
                'discount_amount' => (int) ($c['discount_amount'] ?? 0),
                'notes' => $c['notes'] ?? null,
                'technician_id' => $c['technician_id'] ?? null,
            ];
        }

        $saleCategoryId = $this->saleCategories->firstWhere('name', $this->saleCategory)?->id;

        $resolvedTechnicianName = ! empty($this->serviceTechnicianId)
            ? null
            : (trim($this->serviceTechnicianName) !== ''
                ? trim($this->serviceTechnicianName)
                : trim($this->serviceTechnicianSearch));

        $serviceOrder = app(\App\Actions\Service\CreateServiceOrderFromCart::class)->execute([
            'branch_id' => $this->selectedBranchId,
            'customer_id' => $this->serviceCustomerId,
            'customer_name' => $resolvedCustomerName !== '' ? $resolvedCustomerName : 'Pelanggan Umum',
            'customer_phone' => $this->serviceCustomerPhone,
            'create_customer' => $this->serviceCreateNewCustomer,
            'pricing_tier_id' => $this->selectedPricingTierId,
            'sale_category_id' => $saleCategoryId,
            'device_name' => $this->serviceDeviceName,
            'complaint' => $this->serviceComplaint,
            'technician_id' => $this->serviceTechnicianId,
            'technician_name' => $resolvedTechnicianName,
            'items' => $itemsPayload,
        ]);

        // Kosongkan keranjang aktif setelah tiket service tersimpan (transaksi belum dibayar)
        if ($this->currentDraftId) {
            \App\Models\PosHeldTransaction::where('id', $this->currentDraftId)->delete();
            $this->currentDraftId = null;
            $this->lastSavedDraftHash = null;
        }

        $this->cart = [];
        $this->clearCustomer();
        $this->enableTax = false;
        $this->taxPercent = 11;
        $this->notes = '';
        $this->showSaveServiceModal = false;
        $this->clearComputedCartTotals();
        $this->syncCartStateToModal();

        $this->dispatch('open-draft-bill', url: route('pos.service-ticket', $serviceOrder->id));

        Notification::make()
            ->title('Tiket Service Disimpan')
            ->body("Tiket {$serviceOrder->ticket_code} berhasil dibuat & siap dicetak.")
            ->success()
            ->send();
    }

    // Get active owner + branch sales users (including multi-role users) filtered by search query
    public function getSalesRepsProperty()
    {
        $baseQuery = $this->buildEligibleSalesRepsQuery();

        if (! empty($this->salesSearch)) {
            $search = '%' . trim($this->salesSearch) . '%';
            $baseQuery->where(function ($q) use ($search) {
                $q->where('users.name', 'like', $search)
                    ->orWhere('users.email', 'like', $search);
            });
        }

        return $baseQuery
            ->orderBy('users.name')
            ->limit(50)
            ->get();
    }

    // Unfiltered list of eligible sales reps for per-item cart dropdowns
    public function getAllSalesRepsProperty()
    {
        return $this->buildEligibleSalesRepsQuery()
            ->orderBy('users.name')
            ->limit(50)
            ->get();
    }

    // Get all sale categories for active branch (default POS category placed first)
    public function getSaleCategoriesProperty()
    {
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        return \App\Models\SaleCategory::getCachedForBranch($branchId);
    }

    protected function getDefaultSaleCategoryName(): string
    {
        $defaultCategory = $this->saleCategories->firstWhere('is_default', true)
            ?? $this->saleCategories->first();

        return $defaultCategory ? $defaultCategory->name : 'Store';
    }

    public function getShouldCensorPricesProperty(): bool
    {
        if (\App\Helpers\PriceCensorHelper::canViewCensoredPrices(Auth::user())) {
            return false;
        }

        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        if ($this->selectedPricingTierId && $this->selectedPricingTierId !== 'custom') {
            if (\App\Helpers\PriceCensorHelper::isPricingTierCensored($this->selectedPricingTierId, Auth::user(), $branchId)) {
                return true;
            }
        }

        if (! empty($this->cart)) {
            $censoredTierIds = $this->pricingTiers->where('censor_prices', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($this->cart as $item) {
                $itemTierId = isset($item['pricing_tier_id']) ? (int) $item['pricing_tier_id'] : null;
                if ($itemTierId && (in_array($itemTierId, $censoredTierIds, true) || \App\Helpers\PriceCensorHelper::isPricingTierCensored($itemTierId, Auth::user(), $branchId))) {
                    return true;
                }
            }
        }

        return false;
    }

    public function shouldCensorHeldTransaction(\App\Models\PosHeldTransaction $held): bool
    {
        if (\App\Helpers\PriceCensorHelper::canViewCensoredPrices(Auth::user())) {
            return false;
        }

        $branchId = $held->branch_id
            ? (int) $held->branch_id
            : ($this->selectedBranchId ? (int) $this->selectedBranchId : null);

        if ($held->pricing_tier_id && \App\Helpers\PriceCensorHelper::isPricingTierCensored($held->pricing_tier_id, Auth::user(), $branchId)) {
            return true;
        }

        foreach ((array) ($held->cart_data ?? []) as $item) {
            $itemTierId = isset($item['pricing_tier_id']) ? (int) $item['pricing_tier_id'] : null;
            if ($itemTierId && \App\Helpers\PriceCensorHelper::isPricingTierCensored($itemTierId, Auth::user(), $branchId)) {
                return true;
            }
        }

        return false;
    }

    public function updatePreviewInvoiceNumber(): void
    {
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;
        if (! $this->editingSaleId && ($this->operationalMode || $this->isAllOperationalCart)) {
            $this->previewInvoiceNumber = \App\Models\Sale::generateOperationalNumber($branchId);
            return;
        }
        $this->previewInvoiceNumber = \App\Models\Sale::generateInvoiceNumber($this->saleCategory, $branchId);
    }

    public function updatedSaleCategory(): void
    {
        $this->updatePreviewInvoiceNumber();

        if (empty($this->cart)) {
            return;
        }

        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;
        $activeEvent = DiscountEvent::activeForBranch($branchId);
        if ($activeEvent === null) {
            return;
        }

        $variants = ProductVariant::with([
            'product:id,name,type,category',
            'branchPrices' => fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q,
            'branchStocks' => fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q,
        ])->whereIn('id', array_keys($this->cart))->get()->keyBy('id');

        $changed = false;
        foreach ($this->cart as $variantId => $item) {
            if (! empty($item['operational_type']) || ! empty($item['event_discount_cancelled'])) {
                continue;
            }

            $variant = $variants->get($variantId);
            if (! $variant) {
                continue;
            }

            $eventCalc = CalculateVariantEventDiscount::execute(
                $variant,
                $branchId,
                (int) ($item['price'] ?? 0),
                $activeEvent,
                $this->saleCategory
            );

            if ($eventCalc['has_discount']) {
                $isFixedEventDiscount = ($eventCalc['discount_type'] ?? 'percent') === 'fixed';
                $this->cart[$variantId]['discount_value'] = $isFixedEventDiscount ? (int) $eventCalc['discount_amount'] : (int) $eventCalc['discount_percent'];
                $this->cart[$variantId]['discount_type'] = $isFixedEventDiscount ? 'fixed' : 'percent';
                $this->cart[$variantId]['discount_event_name'] = $activeEvent->name;
            } else {
                $this->cart[$variantId]['discount_value'] = $item['default_discount_value'] ?? 0;
                $this->cart[$variantId]['discount_type'] = $item['default_discount_type'] ?? 'percent';
                $this->cart[$variantId]['discount_event_name'] = null;
            }

            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
            $changed = true;
        }

        if ($changed) {
            $this->clearComputedCartTotals();
            $this->autoSaveDraft();
            $this->syncCartStateToModal();
        }
    }

    /**
     * Preview the next invoice number for the currently selected sale category.
     * This is a candidate number only; checkout generates the definitive number.
     */
    public function getPreviewInvoiceNumberProperty(): string
    {
        if (empty($this->previewInvoiceNumber)) {
            $this->updatePreviewInvoiceNumber();
        }
        return $this->previewInvoiceNumber;
    }

    public function getOperationalTypesProperty(): array
    {
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;
        return \App\Models\OperationalType::optionsForBranch($branchId, onlyActive: true);
    }

    public function getBranchesProperty()
    {
        return cache()->remember('pos_branches', 86400, fn() => Branch::where('is_active', true)->get());
    }

    public function getPricingTiersProperty()
    {
        $branchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;

        return \App\Models\PricingTier::getCachedForBranch($branchId);
    }

    /**
     * Resolve default Retail/Umum pricing tier ID from cached tiers without issuing extra DB queries.
     */
    protected function getDefaultRetailPricingTierId(): ?int
    {
        $tiers = $this->pricingTiers;
        $defaultTier = $tiers->first(function ($tier) {
            $name = strtolower((string) $tier->name);
            return str_contains($name, 'retail') || str_contains($name, 'umum');
        }) ?? $tiers->first();

        return $defaultTier ? (int) $defaultTier->id : null;
    }

    // Get total sales of the active cash session
    public function getTodaySalesTotalProperty()
    {
        if (empty($this->activeSessionInfo['id'])) {
            return 0;
        }

        return cache()->remember('pos_today_sales_' . $this->activeSessionInfo['id'], 60, function () {
            return \App\Models\Sale::where('cash_session_id', $this->activeSessionInfo['id'])
                ->where('status', 'completed')
                ->sum('grand_total');
        });
    }

    // Hitung jumlah item di cart per kategori (untuk badge di tab) secara in-memory tanpa query database
    public function getCategoryCountsProperty()
    {
        $counts = ['Semua' => 0];

        if (empty($this->cart)) {
            return $counts;
        }

        $missingVariantIds = [];

        foreach ($this->cart as $id => $item) {
            $qty = $item['qty'] ?? 0;
            $counts['Semua'] += $qty;
            if (isset($item['category'])) {
                $cat = $item['category'];
                if ($cat) {
                    $counts[$cat] = ($counts[$cat] ?? 0) + $qty;
                }
            } else {
                $missingVariantIds[] = $id;
            }
        }

        // Fallback untuk item lawas di session yang belum punya field category
        if (!empty($missingVariantIds)) {
            $variants = \App\Models\ProductVariant::with(['product:id,category'])
                ->select(['id', 'product_id'])
                ->whereIn('id', $missingVariantIds)
                ->get();

            foreach ($variants as $variant) {
                $qty = $this->cart[$variant->id]['qty'] ?? 0;
                $cat = $variant->product->category ?? null;
                if ($cat) {
                    $counts[$cat] = ($counts[$cat] ?? 0) + $qty;
                }
            }
        }

        return $counts;
    }

    public function openProductSearch()
    {
        $this->showProductSearchModal = true;
        $this->resetPage('productPage');
        $this->dispatch('open-pos-product-search', pricingTierId: $this->selectedPricingTierId);
    }

    protected function syncCartStateToModal(): void
    {
        $quantities = [];
        foreach ($this->cart as $variantId => $item) {
            $quantities[(string) $variantId] = (int) ($item['qty'] ?? 0);
        }

        $this->dispatch('pos-cart-synced', quantities: $quantities, categoryCounts: $this->categoryCounts);
    }

    #[On('pos-add-to-cart')]
    public function handleAddToCartFromModal(int $variantId, ?int $customDiscountValue = null, ?string $customDiscountType = null): void
    {
        $this->addToCart($variantId, $customDiscountValue, $customDiscountType);
    }

    #[On('pos-set-item-discount')]
    public function handleSetItemDiscountFromModal(int $variantId, int $discountValue, string $discountType = 'percent'): void
    {
        abort_unless(\App\Helpers\PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
        if (!isset($this->cart[$variantId])) {
            return;
        }

        $this->cart[$variantId]['discount_value'] = max(0, $discountValue);
        $this->cart[$variantId]['discount_type'] = in_array($discountType, ['percent', 'fixed'], true) ? $discountType : 'percent';
        $this->cart[$variantId]['discount_event_name'] = null;
        $this->cart[$variantId]['event_discount_cancelled'] = true;

        $this->recalculateItemDiscountAmount($variantId);
        $this->recalculateItemTaxAmount($variantId);
        $this->clearComputedCartTotals();
        $this->autoSaveDraft();
        $this->syncCartStateToModal();
    }

    #[On('pos-set-cart-qty')]
    public function handleSetCartQtyFromModal(int $variantId, int $qty): void
    {
        $this->setCartQty($variantId, $qty);
    }

    public function closeProductSearch()
    {
        $this->showProductSearchModal = false;
        $this->search = '';
        $this->resetPage('productPage');
    }

    public function getCartVariantsProperty()
    {
        if (empty($this->cart)) {
            return collect();
        }

        // Only query variants that don't have tier_prices cached in cart (note: empty array [] means already resolved with no overrides)
        $missingIds = [];
        foreach ($this->cart as $id => $item) {
            if (!array_key_exists('tier_prices', $item) || empty($item['sku'])) {
                $missingIds[] = $id;
            }
        }

        if (empty($missingIds)) {
            return collect();
        }

        $branchId = $this->selectedBranchId;

        return \App\Models\ProductVariant::with([
            'tierPrices:id,product_variant_id,pricing_tier_id,price,is_manual_override',
            'branchPrices' => fn ($q) => $q->when($branchId, fn ($sq) => $sq->where('branch_id', $branchId)),
            'branchStocks' => fn ($q) => $q->when($branchId, fn ($sq) => $sq->where('branch_id', $branchId)),
        ])
            ->whereIn('id', $missingIds)
            ->get(['id', 'sku', 'price', 'hpp'])
            ->keyBy('id');
    }

    public function selectSalesRep($id, ?string $name = null)
    {
        $user = $id ? \App\Models\User::select(['id', 'name'])->find($id) : null;
        $this->selectedSalesRepId = $user?->id ?? $id;
        $this->selectedSalesRepName = $user?->name ?? ($name ?? '');
        $this->salesSearch = '';
    }

    public function clearSalesRep()
    {
        $this->selectedSalesRepId = null;
        $this->selectedSalesRepName = '';
        $this->salesSearch = '';
    }

    #[On('pos-select-sales-rep')]
    public function handleSelectSalesRepFromQueue(array $payload): void
    {
        $this->selectedSalesRepId = $payload['id'] ?? null;
        $this->selectedSalesRepName = $payload['name'] ?? '';
        $this->salesSearch = '';
    }


    public function render()
    {
        $view = view('filament.pages.pos.pos');

        if (\Livewire\Livewire::isLivewireRequest()) {
            return $view->layout('layouts.pos');
        }

        return $view->layout('layouts.pos', [
            'posCashierHeader' => [
                'branches' => $this->branches,
                'selectedBranchId' => $this->selectedBranchId,
                'selectedStoreName' => $this->selectedStoreName,
                'selectedBranchName' => $this->selectedBranchName,
                'activeSessionInfo' => $this->activeSessionInfo,
                'todaySalesTotal' => $this->todaySalesTotal,
            ],
        ]);
    }
}
