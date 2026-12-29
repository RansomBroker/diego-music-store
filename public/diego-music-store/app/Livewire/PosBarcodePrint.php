<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;
use App\Actions\DiscountEvent\CalculateVariantEventDiscount;
use App\Actions\Product\UpdateProductVariantBarcodeName;
use App\Actions\Setting\UpdateBarcodePrintSettings;
use App\Models\DiscountEvent;
use App\Models\ProductVariant;
use App\Models\Branch;
use App\Models\ReceiptSetting;
use App\Helpers\BarcodeHelper;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Filament\Notifications\Notification;

class PosBarcodePrint extends Component
{
    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.barcode_print.view'), 403);
    }

    // Modal & Product Selection Properties
    public bool $showProductModal = false;
    public string $modalSearch = '';
    public string $activeCategory = 'Semua';

    // Queue Search Filter
    public string $queueSearch = '';

    public array $printQueue = []; // array of ['variant_id' => int, 'name' => string, 'full_name' => string, 'barcode_name' => string, 'sku' => string, 'barcode' => string, 'price' => float, 'qty' => int]
    public array $savedBarcodeNameIds = [];

    // Preset & Custom Layout Configuration
    public string $paperLayout = '3col'; // '3col', '2col', '1col', 'custom'

    // Manual Label Dimensions (in mm & px)
    public int $labelWidth = 33;    // mm
    public int $labelHeight = 15;   // mm
    public int $columns = 3;        // 1 to 5
    public int $gapX = 3;           // mm
    public int $gapY = 3;           // mm
    public int $fontSize = 10;      // px
    public int $barcodeHeight = 35; // px
    public float $offsetX = 0.0;    // mm (-15 to +15)
    public float $offsetY = 0.0;    // mm (-15 to +15)

    // Content Display Options
    public bool $showStoreName = true;
    public bool $showProductName = true;
    public bool $showPrice = true;
    public bool $showCode = true;
    public bool $showSku = true;

    public function mount(): void
    {
        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
        $setting = $branchId ? ReceiptSetting::where('branch_id', $branchId)->first() : null;
        $cfg = $setting ? $setting->getBarcodeConfig() : ReceiptSetting::defaultBarcodeSettings();

        $this->paperLayout = $cfg['layout'];
        $this->labelWidth = (int) $cfg['label_width'];
        $this->labelHeight = (int) $cfg['label_height'];
        $this->columns = (int) $cfg['columns'];
        $this->gapX = (int) $cfg['gap_x'];
        $this->gapY = (int) $cfg['gap_y'];
        $this->fontSize = (int) $cfg['font_size'];
        $this->barcodeHeight = (int) $cfg['barcode_height'];
        $this->offsetX = (float) ($cfg['offset_x'] ?? 0.0);
        $this->offsetY = (float) ($cfg['offset_y'] ?? 0.0);
        $this->showStoreName = (bool) $cfg['show_store'];
        $this->showProductName = (bool) $cfg['show_name'];
        $this->showPrice = (bool) $cfg['show_price'];
        $this->showCode = (bool) $cfg['show_code'];
        $this->showSku = (bool) ($cfg['show_sku'] ?? true);
    }

    public function saveFormatSettings(UpdateBarcodePrintSettings $updateBarcodePrintSettings): void
    {
        $validLayouts = implode(',', array_keys(ReceiptSetting::BARCODE_LAYOUT_OPTIONS));
        $this->validate([
            'paperLayout' => "required|in:{$validLayouts}",
            'labelWidth' => 'required|integer|min:10|max:200',
            'labelHeight' => 'required|integer|min:10|max:200',
            'columns' => 'required|integer|min:1|max:5',
            'gapX' => 'required|integer|min:0|max:50',
            'gapY' => 'required|integer|min:0|max:50',
            'fontSize' => 'required|integer|min:7|max:16',
            'barcodeHeight' => 'required|integer|min:20|max:70',
            'offsetX' => 'nullable|numeric|min:-15|max:15',
            'offsetY' => 'nullable|numeric|min:-15|max:15',
        ]);

        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
        $updateBarcodePrintSettings->execute($branchId, [
            'layout' => $this->paperLayout,
            'label_width' => $this->labelWidth,
            'label_height' => $this->labelHeight,
            'columns' => $this->columns,
            'gap_x' => $this->gapX,
            'gap_y' => $this->gapY,
            'font_size' => $this->fontSize,
            'barcode_height' => $this->barcodeHeight,
            'offset_x' => $this->offsetX,
            'offset_y' => $this->offsetY,
            'show_store' => $this->showStoreName,
            'show_name' => $this->showProductName,
            'show_price' => $this->showPrice,
            'show_code' => $this->showCode,
            'show_sku' => $this->showSku,
        ]);

        Notification::make()
            ->title('Format Kertas & Label Disimpan')
            ->body('Pengaturan label barcode berhasil disimpan untuk cabang ini.')
            ->success()
            ->send();
        $this->dispatch('toast', type: 'success', title: 'Format Tersimpan', body: 'Format kertas & label barcode berhasil disimpan untuk cabang ini.');
    }

    public function openProductModal(): void
    {
        $this->modalSearch = '';
        $this->activeCategory = 'Semua';
        $this->showProductModal = true;
        $this->dispatch(
            'open-barcode-product-search',
            cartQuantities: $this->getQueueQuantities(),
            categoryCounts: $this->getQueueCategoryCounts(),
        );
    }

    public function getQueueQuantities(): array
    {
        $quantities = [];
        foreach ($this->printQueue as $variantId => $item) {
            $quantities[(string) $variantId] = (int) ($item['qty'] ?? 0);
        }

        return $quantities;
    }

    public function getQueueCategoryCounts(): array
    {
        $counts = ['Semua' => 0];
        foreach ($this->printQueue as $item) {
            $qty = (int) ($item['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $counts['Semua'] += $qty;
            $cat = trim((string) ($item['category'] ?? ''));
            if ($cat !== '') {
                $counts[$cat] = ($counts[$cat] ?? 0) + $qty;
            }
        }

        return $counts;
    }

    protected function syncModalQueue(): void
    {
        $this->dispatch(
            'barcode-queue-synced',
            quantities: $this->getQueueQuantities(),
            categoryCounts: $this->getQueueCategoryCounts(),
        );
    }

    public function closeProductModal(): void
    {
        $this->showProductModal = false;
    }

    public function closeProductSearch(): void
    {
        $this->showProductModal = false;
    }

    public function setCategory(string $category): void
    {
        $this->activeCategory = $category;
    }

    private function buildQueueItem(ProductVariant $variant, ?int $activeBranchId, ?DiscountEvent $activeEvent): array
    {
        $branchPricing = $variant->getBranchPricing($activeBranchId);
        $basePrice = (int) ($branchPricing['price'] ?: $variant->priceForBranch($activeBranchId) ?: 0);
        $eventCalc = $activeEvent
            ? CalculateVariantEventDiscount::execute($variant, $activeBranchId, $basePrice, $activeEvent)
            : null;
        $hasEventDiscount = $eventCalc
            && ! empty($eventCalc['has_discount'])
            && (int) $eventCalc['net_price'] < $basePrice;

        $hasPromo = $hasEventDiscount;
        $promoPrice = $hasEventDiscount ? (int) $eventCalc['net_price'] : null;
        $eventName = $hasEventDiscount ? $activeEvent->name : null;

        if (! $hasEventDiscount) {
            $defaultDiscountValue = max(0.0, (float) ($branchPricing['discount_value'] ?? 0));
            $defaultDiscountType = ($branchPricing['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
            $defaultDiscountAmount = $defaultDiscountValue > 0
                ? ($defaultDiscountType === 'percent'
                    ? (int) round($basePrice * ($defaultDiscountValue / 100))
                    : (int) round($defaultDiscountValue))
                : 0;
            $defaultNetPrice = max(0, $basePrice - $defaultDiscountAmount);
            if ($defaultDiscountAmount > 0 && $defaultNetPrice < $basePrice) {
                $hasPromo = true;
                $promoPrice = $defaultNetPrice;
                $eventName = null;
            }
        }

        $fullName = $variant->product->name . ($variant->name ? ' (' . $variant->name . ')' : '');
        $barcodeName = trim((string) ($variant->barcode_name ?? ''));

        return [
            'variant_id'         => $variant->id,
            'name'               => $barcodeName !== '' ? $barcodeName : $fullName,
            'full_name'          => $fullName,
            'barcode_name'       => $barcodeName,
            'sku'                => $variant->skuForBranch($activeBranchId),
            'barcode'            => $variant->barcode ?: '',
            'price'              => $basePrice,
            'has_discount'       => $hasPromo,
            'has_event_discount' => $hasEventDiscount,
            'promo_price'        => $promoPrice,
            'event_name'         => $eventName,
            'category'           => $variant->product->category ?? '',
            'qty'                => 1,
        ];
    }

    #[On('barcode-add-all-products')]
    public function addAllProducts(): void
    {
        $branchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $variants = ProductVariant::with([
            'product',
            'branchPrices' => fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q,
            'branchStocks' => fn ($q) => $branchId ? $q->where('branch_id', $branchId) : $q,
        ])
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId));
            })
            ->get();
        if ($variants->isEmpty()) {
            Notification::make()->title('Perhatian')->body('Tidak ada data produk ditemukan.')->warning()->send();
            $this->dispatch('toast', type: 'warning', title: 'Perhatian', body: 'Tidak ada data produk ditemukan.');
            return;
        }

        $activeBranchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $activeEvent = $activeBranchId ? DiscountEvent::activeForBranch((int) $activeBranchId) : null;
        $addedCount = 0;
        foreach ($variants as $variant) {
            if (isset($this->printQueue[$variant->id])) {
                $this->printQueue[$variant->id]['qty']++;
            } else {
                $this->printQueue[$variant->id] = $this->buildQueueItem($variant, $activeBranchId, $activeEvent);
            }
            $addedCount++;
        }

        $this->syncModalQueue();

        Notification::make()
            ->title('Berhasil Menambahkan Semua Produk')
            ->body("Sebanyak {$addedCount} produk/varian telah dimasukkan ke dalam antrean cetak barcode.")
            ->success()
            ->send();
        $this->dispatch('toast', type: 'success', title: 'Berhasil Menambahkan Semua Produk', body: "Sebanyak {$addedCount} produk/varian telah dimasukkan ke dalam antrean cetak barcode.");
    }

    public function updatedPaperLayout(string $value): void
    {
        $preset = ReceiptSetting::barcodePresetDimensions($value);
        if ($preset !== null) {
            $this->labelWidth    = (int) $preset['label_width'];
            $this->labelHeight   = (int) $preset['label_height'];
            $this->columns       = (int) $preset['columns'];
            $this->gapX          = (int) $preset['gap_x'];
            $this->gapY          = (int) $preset['gap_y'];
            $this->fontSize      = (int) $preset['font_size'];
            $this->barcodeHeight = (int) $preset['barcode_height'];
        }
    }

    public function touchCustom(): void
    {
        $this->paperLayout = 'custom';
    }

    public function applyRetailCompactPreset(): void
    {
        $this->paperLayout = '3col';
        $this->updatedPaperLayout('3col');
        $this->showStoreName = false;
        $this->showProductName = true;
        $this->showCode = true;
        $this->showSku = false;
        $this->showPrice = true;
    }

    #[On('barcode-add-variant')]
    public function addVariant(int $variantId): void
    {
        $activeBranchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $variant = ProductVariant::with([
            'product',
            'branchPrices' => fn ($q) => $activeBranchId ? $q->where('branch_id', $activeBranchId) : $q,
            'branchStocks' => fn ($q) => $activeBranchId ? $q->where('branch_id', $activeBranchId) : $q,
        ])->find($variantId);
        if (!$variant) return;

        if (isset($this->printQueue[$variantId])) {
            $this->printQueue[$variantId]['qty']++;
        } else {
            $activeEvent = $activeBranchId ? DiscountEvent::activeForBranch((int) $activeBranchId) : null;
            $this->printQueue[$variantId] = $this->buildQueueItem($variant, $activeBranchId, $activeEvent);
        }

        $this->syncModalQueue();

        Notification::make()
            ->title('Produk Ditambahkan')
            ->body("{$variant->product->name} berhasil ditambahkan ke antrean.")
            ->success()
            ->send();
        $this->dispatch('toast', type: 'success', title: 'Produk Ditambahkan', body: "{$variant->product->name} berhasil ditambahkan ke antrean.");
    }

    #[On('barcode-set-variant-qty')]
    public function updateQty(int $variantId, int $qty): void
    {
        if ($qty <= 0) {
            $this->removeVariant($variantId);
        } else {
            if (! isset($this->printQueue[$variantId])) {
                $this->addVariant($variantId);
            }
            if (isset($this->printQueue[$variantId])) {
                $this->printQueue[$variantId]['qty'] = $qty;
            }
            $this->syncModalQueue();
        }
    }

    public function updateBarcodeName(int $variantId, string $value, UpdateProductVariantBarcodeName $updateAction): void
    {
        $trimmed = trim($value);
        if (mb_strlen($trimmed) > 120) {
            $trimmed = mb_substr($trimmed, 0, 120);
        }

        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant) {
            return;
        }

        $updated = $updateAction->execute($variant, $trimmed, $branchId);
        $updated->loadMissing('product');

        if (isset($this->printQueue[$variantId])) {
            $this->printQueue[$variantId]['barcode_name'] = (string) ($updated->barcode_name ?? '');
            $this->printQueue[$variantId]['name'] = $updated->getBarcodeDisplayName();
        }

        $this->savedBarcodeNameIds[$variantId] = true;

        $this->dispatch(
            'toast',
            type: 'success',
            title: 'Nama Barcode Tersimpan',
            body: 'Perubahan nama singkat barcode otomatis disimpan.'
        );
    }

    public function removeVariant(int $variantId): void
    {
        unset($this->printQueue[$variantId], $this->savedBarcodeNameIds[$variantId]);
        $this->syncModalQueue();
    }

    public function clearQueue(): void
    {
        $this->printQueue = [];
        $this->savedBarcodeNameIds = [];
        $this->queueSearch = '';
        $this->syncModalQueue();
    }

    private function resolveCurrentLayoutParams(): array
    {
        $raw = [
            'layout'         => $this->paperLayout,
            'label_width'    => $this->labelWidth,
            'label_height'   => $this->labelHeight,
            'columns'        => $this->columns,
            'gap_x'          => $this->gapX,
            'gap_y'          => $this->gapY,
            'font_size'      => $this->fontSize,
            'barcode_height' => $this->barcodeHeight,
            'offset_x'       => $this->offsetX,
            'offset_y'       => $this->offsetY,
            'show_store'     => $this->showStoreName,
            'show_name'      => $this->showProductName,
            'show_price'     => $this->showPrice,
            'show_code'      => $this->showCode,
            'show_sku'       => $this->showSku,
        ];

        return \App\Helpers\ProductHelper::resolveLayoutParams($raw);
    }

    public function triggerPrint(): void
    {
        if (empty($this->printQueue)) {
            Notification::make()->title('Antrean Cetak Kosong')->body('Pilih setidaknya satu produk untuk dicetak barcode.')->warning()->send();
            $this->dispatch('toast', type: 'warning', title: 'Antrean Cetak Kosong', body: 'Pilih setidaknya satu produk untuk dicetak barcode.');
            return;
        }

        $params = $this->resolveCurrentLayoutParams();

        $token = \App\Helpers\ProductHelper::storeBarcodePrintPayload(array_merge($params, [
            'queue' => array_values($this->printQueue),
        ]));

        $this->js("window.open('/pos/barcode-print/sheet?token={$token}', '_blank')");
    }

    public function downloadPdf()
    {
        if (empty($this->printQueue)) {
            Notification::make()->title('Antrean Cetak Kosong')->body('Pilih setidaknya satu produk untuk diunduh sebagai PDF.')->warning()->send();
            $this->dispatch('toast', type: 'warning', title: 'Antrean Cetak Kosong', body: 'Pilih setidaknya satu produk untuk diunduh sebagai PDF.');
            return null;
        }

        $params = $this->resolveCurrentLayoutParams();

        return \App\Helpers\ProductHelper::generateBarcodePdfResponse(
            array_values($this->printQueue),
            $params
        );
    }

    private function getCategoryOfVariant($variant): string
    {
        if ($variant->product->isService()) {
            return 'Jasa Reparasi';
        }

        $name = strtolower($variant->product->name . ' ' . ($variant->name ?? ''));

        if (str_contains($name, 'gitar') || str_contains($name, 'guitar') || str_contains($name, 'bass')) {
            return 'Gitar & Bass';
        }
        if (str_contains($name, 'keyboard') || str_contains($name, 'piano') || str_contains($name, 'organ')) {
            return 'Keyboard & Piano';
        }
        if (str_contains($name, 'drum') || str_contains($name, 'stick') || str_contains($name, 'perkusi')) {
            return 'Drum & Perkusi';
        }
        if (str_contains($name, 'senar') || str_contains($name, 'kabel') || str_contains($name, 'jack') || str_contains($name, 'aksesoris')) {
            return 'Aksesoris';
        }

        return 'Aksesoris';
    }

    public function render()
    {
        $branchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $modalProducts = collect([]);
        if ($this->showProductModal) {
            $query = ProductVariant::with(['product'])
                ->when($branchId, function ($q) use ($branchId) {
                    $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId));
                });

            if (strlen(trim($this->modalSearch)) > 0) {
                $search = trim($this->modalSearch);
                $query->where(function ($q) use ($search) {
                    $q->where('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%"));
                });
            }

            $allVariants = $query->take(60)->get();

            $modalProducts = $allVariants->filter(function ($variant) {
                if ($this->activeCategory === 'Semua') {
                    return true;
                }
                return $this->getCategoryOfVariant($variant) === $this->activeCategory;
            });
        }

        // Filter queue items by queueSearch
        $filteredQueue = $this->printQueue;
        if (strlen(trim($this->queueSearch)) > 0) {
            $qs = strtolower(trim($this->queueSearch));
            $filteredQueue = array_filter($this->printQueue, function ($item) use ($qs) {
                return str_contains(strtolower($item['name']), $qs) ||
                       str_contains(strtolower($item['full_name'] ?? ''), $qs) ||
                       str_contains(strtolower($item['barcode_name'] ?? ''), $qs) ||
                       str_contains(strtolower($item['sku'] ?? ''), $qs) ||
                       str_contains(strtolower($item['barcode'] ?? ''), $qs);
            });
        }

        $userBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $branch = $userBranchId ? Branch::find($userBranchId) : null;
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? Storage::url($branch->logo_path)
            : null;

        return view('livewire.pos-barcode-print', [
            'modalProducts'       => $modalProducts,
            'filteredQueue'       => $filteredQueue,
            'selectedLogoUrl'     => $selectedLogoUrl,
            'selectedBranchId'    => $userBranchId,
            'storeDisplayName'    => $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'),
            'activeDiscountEvent' => $userBranchId ? DiscountEvent::activeForBranch((int) $userBranchId) : null,
            'queueQuantities'     => $this->getQueueQuantities(),
            'queueCategoryCounts' => $this->getQueueCategoryCounts(),
        ])->layout('layouts.pos', ['title' => 'Cetak Barcode — POS']);
    }
}
