<?php

namespace App\Livewire\Traits\POS;

use App\Actions\DiscountEvent\CalculateVariantEventDiscount;
use App\Helpers\PermissionHelper;
use App\Models\DiscountEvent;
use App\Models\ProductVariant;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

trait WithCartManagement
{
    public function setCategory($category)
    {
        $this->activeCategory = $category;
        $this->productPage = 1;
    }

    public function addToCart($variantId, ?int $customDiscountValue = null, ?string $customDiscountType = null)
    {
        $branchId = $this->selectedBranchId;
        $variant = ProductVariant::with([
            'product:id,name,type,category',
            'branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock', 'hpp', 'branch_sku')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            'branchPrices' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'price', 'cost_price', 'hpp', 'discount_value', 'discount_type', 'tax_value', 'tax_type', 'allow_manual_discount')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            'tierPrices:id,product_variant_id,pricing_tier_id,price,is_manual_override',
            'bundleItems.childVariant.product:id,name,type',
            'bundleItems.childVariant.branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
        ])->findOrFail($variantId);

        $this->addVariantToCart($variant, $customDiscountValue, $customDiscountType);
    }

    /**
     * Add an already-loaded ProductVariant to the cart without re-querying.
     */
    protected function addVariantToCart(ProductVariant $variant, ?int $customDiscountValue = null, ?string $customDiscountType = null): bool
    {
        $variantId = $variant->id;
        $hasCustomDiscount = $customDiscountValue !== null;
        $resolvedCustomValue = 0;
        $resolvedCustomType = 'percent';

        if ($hasCustomDiscount) {
            abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
            if (! $variant->allowsManualDiscountForBranch($this->selectedBranchId)) {
                Notification::make()
                    ->title('Diskon Manual Dinonaktifkan')
                    ->body('Diskon manual tidak diizinkan untuk produk ini pada cabang aktif.')
                    ->warning()
                    ->send();
                $this->syncCartStateToModal();
                return false;
            }
            $resolvedCustomValue = max(0, $customDiscountValue);
            $resolvedCustomType = in_array($customDiscountType, ['percent', 'fixed'], true) ? $customDiscountType : 'percent';
        }

        // Check stock for physical products and bundles
        if ($variant->product->isPhysical() || $variant->product->isBundle()) {
            $stock = $variant->stockForBranch($this->selectedBranchId);
            $currentInCart = $this->cart[$variantId]['qty'] ?? 0;
            if ($stock <= $currentInCart) {
                Notification::make()
                    ->title('Stok Tidak Cukup')
                    ->body("Stok untuk {$variant->product->name} ({$variant->name}) tersisa {$stock} pcs.")
                    ->warning()
                    ->send();
                $this->syncCartStateToModal();
                return false;
            }
        }

        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['qty']++;
            if ($hasCustomDiscount) {
                if (! empty($this->cart[$variantId]['operational_type'])) {
                    Notification::make()
                        ->title('Item Operasional')
                        ->body('Diskon manual tidak dapat diubah pada item operasional.')
                        ->warning()
                        ->send();
                } else {
                    $this->cart[$variantId]['discount_value'] = $resolvedCustomValue;
                    $this->cart[$variantId]['discount_type'] = $resolvedCustomType;
                    $this->cart[$variantId]['discount_event_name'] = null;
                    $this->cart[$variantId]['event_discount_cancelled'] = true;
                }
            }
            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
        } else {
            $name = $variant->product->name;
            if ($variant->name) {
                $name .= ' (' . $variant->name . ')';
            }
            $tierId = $this->selectedPricingTierId;
            if ($tierId === 'custom') {
                $tierId = $this->getDefaultRetailPricingTierId();
            }

            $tierPricesMap = $variant->effectiveTierPricesMap($this->selectedBranchId);

            $branchPricing = $variant->getBranchPricing($this->selectedBranchId);
            $branchSku = $variant->branchStocks->firstWhere('branch_id', $this->selectedBranchId)?->branch_sku ?: $variant->sku;
            $unitPrice = $variant->priceForTier($tierId, $this->selectedBranchId);
            $activeEvent = DiscountEvent::activeForBranch($this->selectedBranchId ? (int) $this->selectedBranchId : null);
            $defaultDiscountValue = $branchPricing['discount_value'] ?? 0;
            $defaultDiscountType = (!empty($branchPricing['discount_value']) && $branchPricing['discount_value'] > 0)
                ? ($branchPricing['discount_type'] ?? 'percent')
                : 'percent';

            if ($hasCustomDiscount) {
                $discountValue = $resolvedCustomValue;
                $discountType = $resolvedCustomType;
                $discountEventName = null;
                $eventDiscountCancelled = true;
            } elseif ($activeEvent !== null) {
                $eventCalc = CalculateVariantEventDiscount::execute(
                    $variant,
                    $this->selectedBranchId ? (int) $this->selectedBranchId : null,
                    (int) $unitPrice,
                    $activeEvent,
                    $this->saleCategory
                );
                if ($eventCalc['has_discount']) {
                    $isFixedEventDiscount = ($eventCalc['discount_type'] ?? 'percent') === 'fixed';
                    $discountValue = $isFixedEventDiscount ? (int) $eventCalc['discount_amount'] : (int) $eventCalc['discount_percent'];
                    $discountType = $isFixedEventDiscount ? 'fixed' : 'percent';
                    $discountEventName = $activeEvent->name;
                } else {
                    $discountValue = $defaultDiscountValue;
                    $discountType = $defaultDiscountType;
                    $discountEventName = null;
                }
                $eventDiscountCancelled = false;
            } else {
                $discountValue = $defaultDiscountValue;
                $discountType = $defaultDiscountType;
                $discountEventName = null;
                $eventDiscountCancelled = false;
            }

            $isOperationalMode = (bool) ($this->operationalMode ?? false);
            $opBranchId = $this->selectedBranchId ? (int) $this->selectedBranchId : null;
            $branchOpOptions = $isOperationalMode
                ? \App\Models\OperationalType::optionsForBranch($opBranchId, onlyActive: true)
                : [];
            $defaultOpKey = $this->defaultOperationalType ?? '';
            $initialOpType = $isOperationalMode
                ? (array_key_exists($defaultOpKey, $branchOpOptions)
                    ? $defaultOpKey
                    : (array_key_first($branchOpOptions) ?? 'operasional_toko'))
                : null;

            $this->cart[$variantId] = [
                'variant_id' => $variant->id,
                'sku' => $branchSku,
                'name' => $name,
                'price' => $unitPrice,
                'base_price' => (int) $branchPricing['price'],
                'tier_prices' => $tierPricesMap,
                'qty' => 1,
                'type' => $variant->product->type,
                'category' => $variant->product->category ?? null,
                'emoji' => $variant->product->isService() ? '🛠️' : ($variant->product->isBundle() ? '📦' : '🎸'),
                'notes' => '',
                'discount_value' => $isOperationalMode ? 100 : $discountValue,
                'discount_type' => $isOperationalMode ? 'percent' : $discountType,
                'default_discount_value' => $defaultDiscountValue,
                'default_discount_type' => $defaultDiscountType,
                'discount_event_name' => $isOperationalMode ? null : $discountEventName,
                'event_discount_cancelled' => $isOperationalMode ? true : $eventDiscountCancelled,
                'discount_amount' => 0,
                'tax_value' => $isOperationalMode ? 0 : ($branchPricing['tax_value'] ?? 0),
                'tax_type' => $branchPricing['tax_type'] ?? 'percent',
                'tax_amount' => 0,
                'allow_manual_discount' => (bool) ($branchPricing['allow_manual_discount'] ?? true),
                'operational_type' => $initialOpType,
                'pricing_tier_id' => $tierId,
                'sales_rep_id' => null, // Optional item-level sales rep
                'technician_id' => null, // Optional item-level technician (for service items)
            ];
            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
        }

        if (! $this->editingSaleId) {
            $this->clearComputedCartTotals();
            $this->updatePreviewInvoiceNumber();
        }
        $this->autoSaveDraft();
        $this->syncCartStateToModal();
        return true;
    }

    public function setCartQty($variantId, $newQty)
    {
        if (!isset($this->cart[$variantId])) {
            return;
        }

        $newQty = (int) $newQty;

        if ($newQty <= 0) {
            unset($this->cart[$variantId]);
            if (! $this->editingSaleId) {
                $this->clearComputedCartTotals();
                $this->updatePreviewInvoiceNumber();
            }
            $this->autoSaveDraft();
            $this->syncCartStateToModal();
            return;
        }

        $oldQty = $this->cart[$variantId]['qty'] ?? 1;

        // Check stock only when increasing quantity (skip DB query entirely when decreasing)
        if ($newQty > $oldQty) {
            $branchId = $this->selectedBranchId;
            $variant = ProductVariant::with([
                'product:id,name,type',
                'branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock')
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
                'bundleItems.childVariant.product:id,name,type',
                'bundleItems.childVariant.branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock')
                    ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            ])->find($variantId);

            if ($variant && ($variant->product->isPhysical() || $variant->product->isBundle())) {
                $stock = $variant->stockForBranch($this->selectedBranchId);
                if ($stock < $newQty) {
                    Notification::make()
                        ->title('Stok Tidak Cukup')
                        ->body("Stok untuk {$variant->product->name} tersisa {$stock} pcs.")
                        ->warning()
                        ->send();
                    $this->syncCartStateToModal();
                    return;
                }
            }
        }

        $this->cart[$variantId]['qty'] = $newQty;
        $this->recalculateItemDiscountAmount($variantId);
        $this->recalculateItemTaxAmount($variantId);

        $this->autoSaveDraft();
        $this->syncCartStateToModal();
    }

    public function updateQty($variantId, $change)
    {
        if (!isset($this->cart[$variantId])) {
            return;
        }

        $newQty = $this->cart[$variantId]['qty'] + $change;
        $this->setCartQty($variantId, $newQty);
    }

    public function updateItemNote($variantId, $note)
    {
        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['notes'] = $note;
        }
    }

    public function scanBarcode($barcode)
    {
        $barcode = trim((string) $barcode);
        if (empty($barcode)) {
            return;
        }

        $branchId = $this->selectedBranchId;
        $variant = ProductVariant::with([
            'product:id,name,type,category,is_active',
            'branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock', 'hpp', 'branch_sku')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            'branchPrices' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'price', 'cost_price', 'hpp', 'discount_value', 'discount_type', 'tax_value', 'tax_type', 'allow_manual_discount')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
            'tierPrices:id,product_variant_id,pricing_tier_id,price,is_manual_override',
            'bundleItems.childVariant.product:id,name,type',
            'bundleItems.childVariant.branchStocks' => fn($q) => $q->select('id', 'product_variant_id', 'branch_id', 'stock')
                ->when($branchId, fn($sq) => $sq->where('branch_id', $branchId)),
        ])
        ->where('is_active', true)
        ->when($branchId, fn ($q) => $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId)))
        ->where(function ($q) use ($barcode) {
            $q->where('barcode', $barcode)
              ->orWhere('sku', $barcode);
        })
        ->first();

        if (!$variant) {
            Notification::make()
                ->title('Produk Tidak Ditemukan')
                ->body("Tidak ditemukan produk dengan Barcode / SKU '{$barcode}'.")
                ->warning()
                ->send();
            return;
        }

        if ($this->addVariantToCart($variant)) {
            Notification::make()
                ->title('Produk Ditambahkan')
                ->body("{$variant->product->name} berhasil ditambahkan ke keranjang.")
                ->success()
                ->send();
        }
    }

    public function updateItemPricingTier($variantId, $tierId)
    {
        if (isset($this->cart[$variantId])) {
            $item = &$this->cart[$variantId];
            $price = $item['tier_prices'][$tierId] ?? null;
            $variant = null;
            $activeEvent = DiscountEvent::activeForBranch($this->selectedBranchId ? (int) $this->selectedBranchId : null);

            if ($price === null || ($activeEvent !== null && empty($item['event_discount_cancelled']))) {
                $variant = ProductVariant::with([
                    'product:id,name,type,category',
                    'tierPrices',
                    'branchPrices' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
                    'branchStocks' => fn ($q) => $q->where('branch_id', $this->selectedBranchId),
                ])->find($variantId);
                if ($variant && $price === null) {
                    $price = $variant->priceForTier($tierId, $this->selectedBranchId);
                    if (!isset($item['tier_prices'])) {
                        $item['tier_prices'] = [];
                    }
                    $item['tier_prices'][$tierId] = $price;
                } elseif ($price === null) {
                    $price = $item['base_price'] ?? $item['price'];
                }
            }

            $item['pricing_tier_id'] = $tierId;
            $item['price'] = $price;

            if ($activeEvent !== null && $variant && empty($item['event_discount_cancelled'])) {
                $eventCalc = CalculateVariantEventDiscount::execute(
                    $variant,
                    $this->selectedBranchId ? (int) $this->selectedBranchId : null,
                    (int) $price,
                    $activeEvent,
                    $this->saleCategory
                );
                if ($eventCalc['has_discount']) {
                    $isFixedEventDiscount = ($eventCalc['discount_type'] ?? 'percent') === 'fixed';
                    $item['discount_value'] = $isFixedEventDiscount ? (int) $eventCalc['discount_amount'] : (int) $eventCalc['discount_percent'];
                    $item['discount_type'] = $isFixedEventDiscount ? 'fixed' : 'percent';
                    $item['discount_event_name'] = $activeEvent->name;
                } else {
                    $item['discount_value'] = $item['default_discount_value'] ?? 0;
                    $item['discount_type'] = $item['default_discount_type'] ?? 'percent';
                    $item['discount_event_name'] = null;
                }
            }

            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
            $this->selectedPricingTierId = 'custom';
            $this->autoSaveDraft();
        }
    }

    public function updateItemSalesRep($variantId, $salesRepId)
    {
        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['sales_rep_id'] = empty($salesRepId) ? null : $salesRepId;
            $this->autoSaveDraft();
        }
    }

    public function updateItemTechnician($variantId, $technicianId)
    {
        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['technician_id'] = !empty($technicianId) ? (int) $technicianId : null;
            $this->autoSaveDraft();
        }
    }

    public function cancelItemEventDiscount($variantId): void
    {
        if (!isset($this->cart[$variantId]) || empty($this->cart[$variantId]['discount_event_name'])) {
            return;
        }

        if (array_key_exists('default_discount_value', $this->cart[$variantId])) {
            $defaultDiscountValue = $this->cart[$variantId]['default_discount_value'];
            $defaultDiscountType = $this->cart[$variantId]['default_discount_type'] ?? 'percent';
        } else {
            $variant = ProductVariant::with([
                'branchPrices' => fn ($q) => $q->when($this->selectedBranchId, fn ($sq) => $sq->where('branch_id', $this->selectedBranchId)),
            ])->find($variantId);
            $branchPricing = $variant?->getBranchPricing($this->selectedBranchId);
            $defaultDiscountValue = $branchPricing['discount_value'] ?? 0;
            $defaultDiscountType = (!empty($branchPricing['discount_value']) && $branchPricing['discount_value'] > 0)
                ? ($branchPricing['discount_type'] ?? 'percent')
                : 'percent';
        }

        if (floatval($defaultDiscountValue) <= 0) {
            $defaultDiscountValue = 0;
            $defaultDiscountType = 'percent';
        }

        $this->cart[$variantId]['discount_value'] = $defaultDiscountValue;
        $this->cart[$variantId]['discount_type'] = $defaultDiscountType;
        $this->cart[$variantId]['discount_event_name'] = null;
        $this->cart[$variantId]['event_discount_cancelled'] = true;

        $this->recalculateItemDiscountAmount($variantId);
        $this->recalculateItemTaxAmount($variantId);
        $this->clearComputedCartTotals();
        if (! $this->editingSaleId) {
            $this->updatePreviewInvoiceNumber();
        }
        $this->autoSaveDraft();
        $this->syncCartStateToModal();
    }

    public function updateItemDiscountValue($variantId, $value)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
        if (isset($this->cart[$variantId])) {
            if (! empty($this->cart[$variantId]['operational_type'])) {
                Notification::make()
                    ->title('Item Operasional')
                    ->body('Diskon manual tidak dapat diubah pada item operasional.')
                    ->warning()
                    ->send();
                return;
            }
            $this->cart[$variantId]['discount_value'] = max(0, intval($value));
            $this->cart[$variantId]['discount_event_name'] = null;
            $this->cart[$variantId]['event_discount_cancelled'] = true;
            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
            $this->clearComputedCartTotals();
        }
    }

    public function toggleItemDiscountType($variantId)
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
        if (isset($this->cart[$variantId])) {
            if (! empty($this->cart[$variantId]['operational_type'])) {
                Notification::make()
                    ->title('Item Operasional')
                    ->body('Diskon manual tidak dapat diubah pada item operasional.')
                    ->warning()
                    ->send();
                return;
            }
            $currentType = $this->cart[$variantId]['discount_type'] ?? 'percent';
            $this->cart[$variantId]['discount_type'] = $currentType === 'percent' ? 'fixed' : 'percent';
            $this->cart[$variantId]['discount_event_name'] = null;
            $this->cart[$variantId]['event_discount_cancelled'] = true;
            $this->recalculateItemDiscountAmount($variantId);
            $this->recalculateItemTaxAmount($variantId);
            $this->clearComputedCartTotals();
        }
    }

    public function setItemOperationalType($variantId, ?string $type): void
    {
        if (! isset($this->cart[$variantId])) {
            return;
        }

        $normalized = $type !== null ? trim($type) : '';
        if ($normalized === '') {
            $normalized = null;
        }

        if ($normalized !== null) {
            $opTypeModel = \App\Models\OperationalType::resolveByCodeForBranch(
                $normalized,
                $this->selectedBranchId ? (int) $this->selectedBranchId : null
            );
            if (! $opTypeModel || ! $opTypeModel->is_active) {
                return;
            }
        }

        if (($this->operationalMode ?? false) && $normalized === null) {
            return;
        }

        $item = &$this->cart[$variantId];
        $wasOperational = ! empty($item['operational_type']);

        if ($normalized !== null) {
            if (! $wasOperational) {
                $item['pre_operational_discount_value'] = $item['discount_value'] ?? 0;
                $item['pre_operational_discount_type'] = $item['discount_type'] ?? 'percent';
                $item['pre_operational_discount_event_name'] = $item['discount_event_name'] ?? null;
                $item['pre_operational_tax_value'] = $item['tax_value'] ?? 0;
                $item['pre_operational_tax_type'] = $item['tax_type'] ?? 'percent';
            }
            $item['operational_type'] = $normalized;
            $item['discount_type'] = 'percent';
            $item['discount_value'] = 100;
            $item['discount_event_name'] = null;
            $item['tax_value'] = 0;
        } else {
            $item['operational_type'] = null;
            if ($wasOperational) {
                $item['discount_value'] = $item['pre_operational_discount_value'] ?? 0;
                $item['discount_type'] = $item['pre_operational_discount_type'] ?? 'percent';
                $item['discount_event_name'] = $item['pre_operational_discount_event_name'] ?? null;
                $item['tax_value'] = $item['pre_operational_tax_value'] ?? 0;
                $item['tax_type'] = $item['pre_operational_tax_type'] ?? 'percent';
                unset(
                    $item['pre_operational_discount_value'],
                    $item['pre_operational_discount_type'],
                    $item['pre_operational_discount_event_name'],
                    $item['pre_operational_tax_value'],
                    $item['pre_operational_tax_type'],
                );
            }
        }

        $this->recalculateItemDiscountAmount($variantId);
        $this->recalculateItemTaxAmount($variantId);
        $this->clearComputedCartTotals();
        if (! $this->editingSaleId) {
            $this->updatePreviewInvoiceNumber();
        }
        $this->autoSaveDraft();
        $this->syncCartStateToModal();
    }

    public function updateItemTaxValue($variantId, $value)
    {
        if (isset($this->cart[$variantId])) {
            $this->cart[$variantId]['tax_value'] = max(0, floatval($value));
            $this->recalculateItemTaxAmount($variantId);
        }
    }

    public function toggleItemTaxType($variantId)
    {
        if (isset($this->cart[$variantId])) {
            $currentType = $this->cart[$variantId]['tax_type'] ?? 'percent';
            $this->cart[$variantId]['tax_type'] = $currentType === 'fixed' ? 'percent' : 'fixed';
            $this->recalculateItemTaxAmount($variantId);
        }
    }

    protected function recalculateItemDiscountAmount($variantId)
    {
        if (isset($this->cart[$variantId])) {
            $item = &$this->cart[$variantId];
            $value = intval($item['discount_value'] ?? 0);
            $type = $item['discount_type'] ?? 'percent';
            $price = intval($item['price'] ?? 0);
            $qty = intval($item['qty'] ?? 1);
            $gross = $price * $qty;

            if (! empty($item['operational_type'])) {
                $item['discount_amount'] = $gross;
                return;
            }

            if ($type === 'percent') {
                $item['discount_amount'] = min($gross, intval($gross * ($value / 100)));
            } else {
                $item['discount_amount'] = min($gross, $value * $qty);
            }
        }
    }

    protected function recalculateItemTaxAmount($variantId)
    {
        if (isset($this->cart[$variantId])) {
            $item = &$this->cart[$variantId];
            if (! empty($item['operational_type'])) {
                $item['tax_amount'] = 0;
                return;
            }
            $value = floatval($item['tax_value'] ?? 0);
            $type = $item['tax_type'] ?? 'percent';
            $price = intval($item['price'] ?? 0);
            $qty = intval($item['qty'] ?? 1);
            $discount = intval($item['discount_amount'] ?? 0);

            if ($type === 'percent') {
                $item['tax_amount'] = intval((($price * $qty) - $discount) * ($value / 100));
            } else {
                $item['tax_amount'] = intval($value * $qty);
            }
        }
    }

    public function getIsAllOperationalCartProperty(): bool
    {
        if (empty($this->cart)) {
            return false;
        }

        foreach ($this->cart as $item) {
            if (empty($item['operational_type'])) {
                return false;
            }
        }

        return true;
    }

    public function getHasOperationalItemsProperty(): bool
    {
        foreach ($this->cart as $item) {
            if (! empty($item['operational_type'])) {
                return true;
            }
        }

        return false;
    }

    public function getHasFullManualDiscountProperty(): bool
    {
        foreach ($this->cart as $item) {
            if (! empty($item['operational_type'])) {
                continue;
            }
            if (($item['allow_manual_discount'] ?? true) === true) {
                continue;
            }
            $gross = intval($item['price'] ?? 0) * intval($item['qty'] ?? 1);
            if ($gross > 0 && intval($item['discount_amount'] ?? 0) >= $gross) {
                return true;
            }
        }

        return $this->subtotal > 0 && $this->grandTotal <= 0;
    }

    public function getHasRestrictedManualDiscountProperty(): bool
    {
        foreach ($this->cart as $item) {
            if (! empty($item['operational_type'])) {
                continue;
            }
            if (($item['allow_manual_discount'] ?? true) === true) {
                continue;
            }
            if (! empty($item['discount_event_name'])) {
                continue;
            }

            $itemDiscount = intval($item['discount_amount'] ?? 0);
            if ($itemDiscount <= 0) {
                continue;
            }

            $qty = max(1, intval($item['qty'] ?? 1));
            $gross = intval($item['price'] ?? 0) * $qty;
            $defaultVal = (float) ($item['default_discount_value'] ?? 0);
            $defaultType = (string) ($item['default_discount_type'] ?? 'percent');
            $expectedDefaultDiscount = $defaultVal > 0
                ? min($gross, $defaultType === 'percent' ? intval($gross * ($defaultVal / 100)) : intval($defaultVal * $qty))
                : 0;

            if ($itemDiscount > $expectedDefaultDiscount) {
                return true;
            }
        }

        return false;
    }

    public function getRequiresCheckoutOtpProperty(): bool
    {
        return \App\Helpers\PosOtpHelper::requiresOtp(Auth::user())
            && ($this->hasOperationalItems || $this->hasFullManualDiscount || $this->hasRestrictedManualDiscount);
    }

    public function getSubtotalProperty()
    {
        $sum = 0;
        foreach ($this->cart as $item) {
            $itemDiscount = intval($item['discount_amount'] ?? 0);
            $sum += ($item['price'] * $item['qty']) - $itemDiscount;
        }
        return $sum;
    }

    public function getDiscountAmountProperty()
    {
        if ($this->discountType === 'percent') {
            return intval($this->subtotal * ($this->discountValue / 100));
        }
        return intval($this->discountValue);
    }

    public function toggleGlobalDiscountType()
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.pos.discount'), 403);
        $this->discountType = $this->discountType === 'fixed' ? 'percent' : 'fixed';
    }

    public function getTaxAmountProperty()
    {
        if (!$this->enableTax) {
            return 0;
        }
        $amountAfterDiscount = $this->subtotal - $this->discountAmount;
        return intval($amountAfterDiscount * ($this->taxPercent / 100));
    }

    public function getGrandTotalProperty()
    {
        $tax = $this->taxAmount;
        $total = ($this->subtotal - $this->discountAmount - $this->pointDiscountAmount) + $tax;
        return max(0, $total);
    }

    public function getLoyaltySettingProperty(): \App\Models\LoyaltySetting
    {
        return \App\Models\LoyaltySetting::forBranch($this->selectedBranchId ? (int) $this->selectedBranchId : null);
    }

    public function getEligibleLoyaltySpendProperty(): int
    {
        return max(0, (int) $this->subtotal - (int) $this->discountAmount);
    }

    public function getCanRedeemPointsProperty(): bool
    {
        if ($this->operationalMode || ! $this->selectedCustomerId || ! $this->isLoyaltyMember || (int) $this->customerPoints <= 0) {
            return false;
        }

        $setting = $this->loyaltySetting;
        if (! $setting->is_enabled) {
            return false;
        }

        return $this->eligibleLoyaltySpend >= (int) $setting->min_spend_to_redeem;
    }

    public function getMaxRedeemablePointsProperty(): int
    {
        if (! $this->canRedeemPoints) {
            return 0;
        }

        $pointValue = max(1, (int) $this->loyaltySetting->point_value_rupiah);
        $maxByBill = intdiv($this->eligibleLoyaltySpend, $pointValue);

        return max(0, min((int) $this->customerPoints, $maxByBill));
    }

    public function getEffectiveRedeemPointsProperty(): int
    {
        if (! $this->canRedeemPoints) {
            return 0;
        }

        return max(0, min((int) $this->redeemPoints, $this->maxRedeemablePoints));
    }

    public function getPointDiscountAmountProperty(): int
    {
        $points = $this->effectiveRedeemPoints;
        if ($points <= 0) {
            return 0;
        }

        return $this->loyaltySetting->calculateRedemptionDiscount($points);
    }

    public function getEstimatedEarnedPointsProperty(): int
    {
        if ($this->operationalMode || ! $this->selectedCustomerId || ! $this->isLoyaltyMember) {
            return 0;
        }

        return $this->loyaltySetting->calculateEarnedPoints((int) $this->grandTotal);
    }

    public function updatedRedeemPoints($value): void
    {
        $normalized = max(0, (int) $value);
        $max = $this->maxRedeemablePoints;
        $this->redeemPoints = $max > 0 ? min($normalized, $max) : 0;
        $this->usePoints = $this->redeemPoints > 0;
        $this->clearComputedCartTotals();
    }

    public function applyMaxRedeemPoints(): void
    {
        $this->redeemPoints = $this->maxRedeemablePoints;
        $this->usePoints = $this->redeemPoints > 0;
        $this->clearComputedCartTotals();
    }

    public function clearRedeemPoints(): void
    {
        $this->redeemPoints = 0;
        $this->usePoints = false;
        $this->clearComputedCartTotals();
    }
    
    protected function clearComputedCartTotals(): void
    {
        unset(
            $this->subtotal,
            $this->discountAmount,
            $this->taxAmount,
            $this->grandTotal,
            $this->loyaltySetting,
            $this->eligibleLoyaltySpend,
            $this->canRedeemPoints,
            $this->maxRedeemablePoints,
            $this->effectiveRedeemPoints,
            $this->pointDiscountAmount,
            $this->estimatedEarnedPoints,
            $this->cartVariants,
            $this->heldTransactionsCount,
            $this->heldTransactions,
            $this->isAllOperationalCart,
            $this->hasOperationalItems,
            $this->hasFullManualDiscount,
            $this->hasRestrictedManualDiscount,
            $this->requiresCheckoutOtp,
        );
    }

    public function clearCart()
    {
        $this->resetCartState(deleteDraft: true, notify: true);
    }

    protected function resetCartState(bool $deleteDraft = true, bool $notify = true): void
    {
        $this->cart = [];
        $this->sourceSalesQuotationId = null;
        $this->sourceSalesQuotationNumber = '';
        $this->sourceProspectName = '';
        $this->clearCustomer();
        $this->discountValue = 0;
        $this->discountType = 'fixed';
        $this->enableTax = false;
        $this->taxPercent = 11;
        $this->usePoints = false;
        $this->redeemPoints = 0;
        $this->selectedSalesRepId = Auth::id();
        $this->selectedSalesRepName = Auth::user() ? Auth::user()->name : '';
        $this->salesSearch = '';
        $this->saleCategory = $this->getDefaultSaleCategoryName();
        $this->clearComputedCartTotals();
        $this->updatedSaleCategory();

        if ($deleteDraft) {
            $this->autoSaveDraft();
        }
        $this->syncCartStateToModal();

        if ($notify) {
            Notification::make()
                ->title('Keranjang Direset')
                ->body('Seluruh item belanja dan data pelanggan telah dikosongkan.')
                ->info()
                ->send();
        }
    }
}
