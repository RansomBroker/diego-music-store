<?php

namespace App\Helpers;

use App\Actions\Branch\RegenerateBranchProductSkus;
use App\Actions\DiscountEvent\CalculateVariantEventDiscount;
use App\Actions\Product\ReserveNextSku;
use App\Actions\Product\SyncSkuSequenceFromExisting;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SkuSequence;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

class ProductHelper
{
    /**
     * Resolve the normalized SKU prefix and optional owning branch ID.
     *
     * @return array{prefix: string, branch_id: ?int}
     */
    public static function resolveSkuContext(?string $prefix = null, ?int $branchId = null): array
    {
        $resolvedBranchId = null;
        $basePrefix = null;

        if ($branchId) {
            $branch = Branch::find($branchId);
            if ($branch) {
                $resolvedBranchId = (int) $branch->id;
                if (! empty($branch->sku_prefix)) {
                    $basePrefix = trim($branch->sku_prefix);
                }
            }
            if ($prefix !== null && trim($prefix) !== '') {
                $basePrefix = trim($prefix);
            }
        } elseif ($prefix !== null && trim($prefix) !== '') {
            $basePrefix = trim($prefix);
            $normalizedTarget = RegenerateBranchProductSkus::normalizePrefix($basePrefix);

            if ($normalizedTarget !== '') {
                $matchedBranch = Branch::query()
                    ->whereNotNull('sku_prefix')
                    ->orderBy('id')
                    ->get(['id', 'sku_prefix'])
                    ->first(static fn (Branch $b): bool => RegenerateBranchProductSkus::normalizePrefix($b->sku_prefix) === $normalizedTarget);

                $resolvedBranchId = $matchedBranch ? (int) $matchedBranch->id : null;
            }
        } else {
            if (Auth::check()) {
                try {
                    $activeBranchId = BranchHelper::getActiveBranchId();
                } catch (\Throwable) {
                    $activeBranchId = Branch::where('is_active', true)->value('id');
                }
            } else {
                $activeBranchId = Branch::where('is_active', true)->value('id');
            }

            if ($activeBranchId) {
                $branch = Branch::find($activeBranchId);
                if ($branch) {
                    $resolvedBranchId = (int) $branch->id;
                    if (! empty($branch->sku_prefix)) {
                        $basePrefix = trim($branch->sku_prefix);
                    }
                }
            }
        }

        $normalized = RegenerateBranchProductSkus::normalizePrefix($basePrefix);

        return [
            'prefix' => $normalized !== '' ? $normalized : 'DG',
            'branch_id' => $resolvedBranchId,
        ];
    }

    public static function resolveSkuPrefix(?string $prefix = null, ?int $branchId = null): string
    {
        return self::resolveSkuContext($prefix, $branchId)['prefix'];
    }

    public static function findMaxNumericSuffix(string $normalizedPrefix): int
    {
        $prefix = RegenerateBranchProductSkus::normalizePrefix($normalizedPrefix);
        if ($prefix === '') {
            return 0;
        }

        $pattern = '/^' . preg_quote($prefix, '/') . '-(\d+)$/i';
        $maxNumber = 0;

        $skus = ProductVariant::query()
            ->whereNotNull('sku')
            ->where('sku', 'like', $prefix . '-%')
            ->pluck('sku');

        foreach ($skus as $sku) {
            if (preg_match($pattern, trim((string) $sku), $matches) === 1) {
                $number = (int) $matches[1];
                if ($number > $maxNumber) {
                    $maxNumber = $number;
                }
            }
        }

        return $maxNumber;
    }

    /**
     * Read-only preview of the next sequential SKU without advancing the counter.
     */
    public static function peekNextSku(?string $prefix = null, ?int $branchId = null, int $minDigits = 4): string
    {
        $normalizedPrefix = self::resolveSkuPrefix($prefix, $branchId);
        $sequence = SkuSequence::query()->where('prefix', $normalizedPrefix)->first();

        $nextNumber = $sequence !== null
            ? (int) $sequence->last_number
            : self::findMaxNumericSuffix($normalizedPrefix);
        $effectiveMinDigits = max(1, (int) ($sequence?->min_digits ?: $minDigits));

        do {
            $nextNumber++;
            $padWidth = max($effectiveMinDigits, strlen((string) $nextNumber));
            $candidate = $normalizedPrefix . '-' . str_pad((string) $nextNumber, $padWidth, '0', STR_PAD_LEFT);
        } while (ProductVariant::where('sku', $candidate)->exists());

        return $candidate;
    }

    /**
     * Advance sku_sequences when a numeric SKU matching a tracked or branch prefix is saved manually.
     */
    public static function syncSequenceForSku(?string $sku): void
    {
        $clean = strtoupper(trim((string) $sku));
        if ($clean === '' || preg_match('/^([A-Z0-9_-]+)-(\d+)$/', $clean, $matches) !== 1) {
            return;
        }

        $prefix = RegenerateBranchProductSkus::normalizePrefix($matches[1]);
        $number = (int) $matches[2];
        if ($prefix === '' || $number <= 0) {
            return;
        }

        $existingSequenceLast = SkuSequence::query()
            ->where('prefix', $prefix)
            ->value('last_number');

        if ($existingSequenceLast !== null) {
            if ($number <= (int) $existingSequenceLast) {
                return;
            }

            app(SyncSkuSequenceFromExisting::class)->execute($prefix, floorNumber: $number);

            return;
        }

        $matchedBranch = Branch::query()
            ->whereNotNull('sku_prefix')
            ->orderBy('id')
            ->get(['id', 'sku_prefix'])
            ->first(static fn (Branch $b): bool => RegenerateBranchProductSkus::normalizePrefix($b->sku_prefix) === $prefix);

        if (! $matchedBranch) {
            return;
        }

        app(SyncSkuSequenceFromExisting::class)->execute($prefix, floorNumber: $number, branchId: (int) $matchedBranch->id);
    }

    public static function generateUniqueSku(?string $prefix = null, ?int $branchId = null): string
    {
        return app(ReserveNextSku::class)->execute($prefix, $branchId);
    }

    public static function generateUniqueBarcode(): string
    {
        do {
            $barcode = '899' . str_pad(random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int)$barcode[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            $checkDigit = (10 - ($sum % 10)) % 10;
            $barcode .= $checkDigit;
        } while (ProductVariant::where('barcode', $barcode)->exists());

        return $barcode;
    }

    /**
     * Retrieve stock card data for a product.
     *
     * @param  Product  $product
     * @return array<string, mixed>
     */
    public static function getStockCardData(Product $product): array
    {
        $branches = Branch::where('is_active', true)->get();
        
        $bundleItems = collect();
        $childMovements = [];
        $physicalMovements = [];

        if ($product->isBundle()) {
            $defaultVariant = $product->variants->first();
            if ($defaultVariant) {
                $bundleItems = $defaultVariant->bundleItems()
                    ->with(['childVariant.product', 'childVariant.branchStocks'])
                    ->get();

                foreach ($bundleItems as $item) {
                    $childVariant = $item->childVariant;
                    if ($childVariant) {
                        $childMovements[$childVariant->id] = StockMovement::where('product_variant_id', $childVariant->id)
                            ->with('branch')
                            ->orderBy('created_at', 'desc')
                            ->take(50)
                            ->get();
                    }
                }
            }
        } else {
            foreach ($product->variants as $variant) {
                $physicalMovements[$variant->id] = StockMovement::where('product_variant_id', $variant->id)
                    ->with('branch')
                    ->orderBy('created_at', 'desc')
                    ->take(50)
                    ->get();
            }
        }

        return [
            'branches' => $branches,
            'bundleItems' => $bundleItems,
            'childMovements' => $childMovements,
            'physicalMovements' => $physicalMovements,
        ];
    }

    /**
     * Get the form schema for the barcode printing action modal.
     *
     * @return array
     */
    public static function getBarcodePrintFormSchema(): array
    {
        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
        $setting = $branchId ? \App\Models\ReceiptSetting::where('branch_id', $branchId)->first() : null;
        $cfg = $setting ? $setting->getBarcodeConfig() : \App\Models\ReceiptSetting::defaultBarcodeSettings();

        return [
            \Filament\Forms\Components\Select::make('layout')
                ->label('Format Kertas & Label')
                ->options([
                    '3col' => '3 Kolom (33 x 15 mm)',
                    '2col_40x20' => '2 Kolom (40 x 20 mm)',
                    '2col_40x30' => '2 Kolom (40 x 30 mm)',
                    '2col' => '2 Kolom (40 x 22 mm)',
                    '1col' => '1 Kolom (50 x 30 mm)',
                    'custom' => 'Kustom',
                ])
                ->default($cfg['layout'])
                ->reactive()
                ->afterStateUpdated(function ($state, $set) {
                    $preset = \App\Models\ReceiptSetting::barcodePresetDimensions((string) $state);
                    if ($preset !== null) {
                        foreach ($preset as $key => $value) {
                            $set($key, $value);
                        }
                    }
                }),

            \Filament\Schemas\Components\Grid::make(3)
                ->schema([
                    \Filament\Forms\Components\TextInput::make('label_width')
                        ->numeric()
                        ->label('Lebar Label (mm)')
                        ->default((int) $cfg['label_width'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('label_height')
                        ->numeric()
                        ->label('Tinggi Label (mm)')
                        ->default((int) $cfg['label_height'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('columns')
                        ->numeric()
                        ->label('Kolom')
                        ->default((int) $cfg['columns'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('gap_x')
                        ->numeric()
                        ->label('Jarak X (mm)')
                        ->default((int) $cfg['gap_x'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('gap_y')
                        ->numeric()
                        ->label('Jarak Y (mm)')
                        ->default((int) $cfg['gap_y'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('font_size')
                        ->numeric()
                        ->label('Ukuran Font (px)')
                        ->default((int) $cfg['font_size'])
                        ->required()
                        ->reactive(),
                    \Filament\Forms\Components\TextInput::make('barcode_height')
                        ->numeric()
                        ->label('Tinggi Barcode (px)')
                        ->default((int) $cfg['barcode_height'])
                        ->required()
                        ->reactive(),
                ]),

            \Filament\Schemas\Components\Grid::make(4)
                ->schema([
                    \Filament\Forms\Components\Toggle::make('show_store')
                        ->label('Nama Toko')
                        ->default((bool) $cfg['show_store']),
                    \Filament\Forms\Components\Toggle::make('show_name')
                        ->label('Nama Produk')
                        ->default((bool) $cfg['show_name']),
                    \Filament\Forms\Components\Toggle::make('show_price')
                        ->label('Harga')
                        ->default((bool) $cfg['show_price']),
                    \Filament\Forms\Components\Toggle::make('show_code')
                        ->label('Kode Barcode')
                        ->default((bool) $cfg['show_code']),
                    \Filament\Forms\Components\Toggle::make('show_sku')
                        ->label('Tampilkan SKU')
                        ->default((bool) ($cfg['show_sku'] ?? true)),
                ]),
        ];
    }

    /**
     * Resolve layout parameters according to preset or custom choices.
     *
     * @param array $data
     * @return array
     */
    public static function resolveLayoutParams(array $data): array
    {
        $layout = $data['layout'] ?? null;

        if (!$layout && isset($data['columns'])) {
            $cols = intval($data['columns']);
            if ($cols === 1) $layout = '1col';
            elseif ($cols === 2) $layout = '2col';
            elseif ($cols === 3) $layout = '3col';
        }

        if (!$layout) {
            $layout = '3col';
        }

        if ($layout === '1col') {
            $params = [
                'layout'         => '1col',
                'label_width'    => 50,
                'label_height'   => 30,
                'columns'        => 1,
                'gap_x'          => 0,
                'gap_y'          => 5,
                'font_size'      => 12,
                'barcode_height' => 45,
            ];
        } elseif ($layout === '2col_40x20') {
            $params = [
                'layout'         => '2col_40x20',
                'label_width'    => 40,
                'label_height'   => 20,
                'columns'        => 2,
                'gap_x'          => 2,
                'gap_y'          => 2,
                'font_size'      => 11,
                'barcode_height' => 42,
            ];
        } elseif ($layout === '2col_40x30') {
            $params = [
                'layout'         => '2col_40x30',
                'label_width'    => 40,
                'label_height'   => 30,
                'columns'        => 2,
                'gap_x'          => 2,
                'gap_y'          => 2,
                'font_size'      => 12,
                'barcode_height' => 55,
            ];
        } elseif ($layout === '2col') {
            $params = [
                'layout'         => '2col',
                'label_width'    => 40,
                'label_height'   => 22,
                'columns'        => 2,
                'gap_x'          => 4,
                'gap_y'          => 4,
                'font_size'      => 11,
                'barcode_height' => 40,
            ];
        } elseif ($layout === '3col') {
            $params = [
                'layout'         => '3col',
                'label_width'    => 33,
                'label_height'   => 15,
                'columns'        => 3,
                'gap_x'          => 3,
                'gap_y'          => 3,
                'font_size'      => 10,
                'barcode_height' => 35,
            ];
        } elseif ($layout === 'a4') {
            $params = [
                'layout'         => 'a4',
                'label_width'    => 55,
                'label_height'   => 40,
                'columns'        => 3,
                'gap_x'          => 3,
                'gap_y'          => 4,
                'font_size'      => 12,
                'barcode_height' => 45,
            ];
        } else {
            $params = [
                'layout'         => 'custom',
                'label_width'    => intval($data['label_width'] ?? 33),
                'label_height'   => intval($data['label_height'] ?? 15),
                'columns'        => intval($data['columns'] ?? 3),
                'gap_x'          => intval($data['gap_x'] ?? 3),
                'gap_y'          => intval($data['gap_y'] ?? 3),
                'font_size'      => intval($data['font_size'] ?? 10),
                'barcode_height' => intval($data['barcode_height'] ?? 35),
            ];
        }

        $params['offset_x']   = round(max(-15.0, min(15.0, (float) ($data['offset_x'] ?? 0))), 1);
        $params['offset_y']   = round(max(-15.0, min(15.0, (float) ($data['offset_y'] ?? 0))), 1);
        $params['show_store'] = (bool)($data['show_store'] ?? true);
        $params['show_name']  = (bool)($data['show_name'] ?? true);
        $params['show_price'] = (bool)($data['show_price'] ?? true);
        $params['show_code']  = (bool)($data['show_code'] ?? true);
        $params['show_sku']   = (bool)($data['show_sku'] ?? true);

        return $params;
    }

    /**
     * Generate the PDF download response for a given queue and data.
     *
     * @param array $queue
     * @param array $data
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public static function generateBarcodePdfResponse(array $queue, array $data)
    {
        $activeBranchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;
        $branch = $activeBranchId
            ? Branch::find($activeBranchId)
            : auth()->user()?->branches()?->first();
        $storeTitle = $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store');

        $params = self::resolveLayoutParams($data);

        $labelWidth    = $params['label_width'];
        $labelHeight   = $params['label_height'];
        $columns       = $params['columns'];
        $totalWidthMm  = ($columns * $labelWidth) + (max(0, $columns - 1) * $params['gap_x']);
        $isExtraTallCompact = ($labelWidth <= 42 && $labelHeight >= 25 && $labelHeight <= 31);
        $isCompact     = ($labelHeight <= 20 || $labelWidth <= 36 || $isExtraTallCompact);

        $hasPromoItem = collect($queue)->contains(
            static fn ($item): bool => (! empty($item['has_discount']) || ! empty($item['has_event_discount']))
                && isset($item['promo_price'])
                && (int) $item['promo_price'] < (int) ($item['price'] ?? 0)
        );

        $activeRows = ($params['show_store'] ? 1 : 0)
            + ($params['show_name'] ? 1 : 0)
            + ($params['show_code'] ? 1 : 0)
            + ($params['show_sku'] ? 1 : 0)
            + ($params['show_price'] ? ($hasPromoItem ? 2 : 1) : 0);

        $pdfBarcodeWidthMm  = round($labelWidth * ($isCompact ? 0.86 : 0.88), 1);
        $pdfBarcodeHeightMm = $isExtraTallCompact
            ? (($activeRows <= 3 && ! $hasPromoItem)
                ? 8.5
                : (($activeRows === 4 && ! $hasPromoItem) ? 7.5 : 6.5))
            : ($isCompact
                ? ($labelHeight >= 18
                    ? (($activeRows <= 3 && ! $hasPromoItem)
                        ? 5.6
                        : (($activeRows === 4 && ! $hasPromoItem) ? 4.8 : 4.2))
                    : (($activeRows <= 3 && ! $hasPromoItem)
                        ? 5.0
                        : (($activeRows === 4 && ! $hasPromoItem) ? 4.2 : 3.6)))
                : (($hasPromoItem || $params['layout'] === 'a4')
                    ? max(10, round($labelHeight * 0.26, 1))
                    : round($labelHeight * 0.36, 1)));

        $viewData = array_merge($params, [
            'queue'              => $queue,
            'branch'             => $branch,
            'storeTitle'         => $storeTitle,
            'isPdf'              => true,
            'pdfBarcodeWidthMm'  => $pdfBarcodeWidthMm,
            'pdfBarcodeHeightMm' => $pdfBarcodeHeightMm,
        ]);

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            @mkdir($fontDir, 0775, true);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::setOption('isRemoteEnabled', true)
            ->setOption('fontDir', $fontDir)
            ->setOption('fontCache', $fontDir)
            ->setOption('allowedProtocols', [
                'data://' => ['rules' => []],
                'file://' => ['rules' => []],
                'http://' => ['rules' => []],
                'https://' => ['rules' => []],
            ]);

        if ($params['layout'] === 'a4') {
            $pdf->setPaper('a4', 'portrait');
        } else {
            $paperWidthPt = round($totalWidthMm * 72 / 25.4, 2);
            $paperHeightPt = round($labelHeight * 72 / 25.4, 2);
            $pdf->setPaper([0, 0, $paperWidthPt, $paperHeightPt]);
        }

        $pdf->loadView('pos.barcode-print-sheet', $viewData);

        return response()->streamDownload(
            fn () => print($pdf->output()),
            'barcode-' . date('Y-m-d-H-i-s') . '.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Store barcode print payload in cache and return a temporary access token.
     *
     * @param array $payload
     * @return string
     */
    public static function storeBarcodePrintPayload(array $payload): string
    {
        $token = 'bc_' . bin2hex(random_bytes(16));
        cache()->put($token, $payload, now()->addMinutes(60));
        return $token;
    }

    /**
     * Compute effective branch catalog price, discount amount, net price, and safe clipboard summary text.
     * Excludes HPP, cost price, and any censored tier prices.
     *
     * @return array{
     *     base_price: int,
     *     discount_value: float,
     *     discount_type: string,
     *     discount_amount: int,
     *     has_discount: bool,
     *     discount_label: string,
     *     net_price: int,
     *     is_event_discount: bool,
     *     event_name: ?string,
     *     display_title: string,
     *     copy_text: string
     * }
     */
    public static function calculateCatalogPricingSummary(
        Product $product,
        ProductVariant $variant,
        ?int $branchId = null,
        ?DiscountEvent $activeEvent = null
    ): array {
        $pricing = $variant->getBranchPricing($branchId);
        $basePrice = max(0, (int) ($pricing['price'] ?? 0));
        $event = $activeEvent ?? ($branchId ? DiscountEvent::activeForBranch($branchId) : null);
        $isEventDiscount = false;
        $eventName = null;

        $usedEventDiscount = false;
        if ($event !== null) {
            $eventCalc = CalculateVariantEventDiscount::execute($variant, $branchId, $basePrice, $event);
            if (! empty($eventCalc['has_discount'])) {
                $discountType = ($eventCalc['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
                $discountValue = $discountType === 'fixed'
                    ? (float) $eventCalc['discount_amount']
                    : (float) $eventCalc['discount_percent'];
                $discountAmount = (int) $eventCalc['discount_amount'];
                $hasDiscount = true;
                $netPrice = (int) $eventCalc['net_price'];
                $isEventDiscount = true;
                $eventName = $event->name;
                $usedEventDiscount = true;
            }
        }

        if (! $usedEventDiscount) {
            $staticCalc = CalculateVariantEventDiscount::calculateStaticDiscount($pricing, $basePrice);
            $discountValue = $staticCalc['discount_value'];
            $discountType = $staticCalc['discount_type'];
            $discountAmount = $staticCalc['discount_amount'];
            $hasDiscount = $staticCalc['has_discount'];
            $netPrice = $staticCalc['net_price'];
        }

        $variantName = trim((string) ($variant->name ?? ''));
        $hasMeaningfulVariant = $variantName !== '' && strcasecmp($variantName, 'default') !== 0;
        $displayTitle = $hasMeaningfulVariant ? "{$product->name} ({$variantName})" : (string) $product->name;

        $discountLabel = '';
        if ($hasDiscount) {
            $formattedNominal = FormatHelper::rupiah($discountAmount);
            if ($discountType === 'percent') {
                $percentStr = fmod($discountValue, 1.0) === 0.0
                    ? (string) (int) $discountValue
                    : rtrim(rtrim(number_format($discountValue, 2, ',', '.'), '0'), ',');
                $discountLabel = "{$percentStr}% ({$formattedNominal})";
            } else {
                $discountLabel = $formattedNominal;
            }
        }

        if ($hasDiscount) {
            $lines = [$displayTitle];
            if ($isEventDiscount && $eventName) {
                $lines[] = 'Promo: ' . $eventName;
            }
            $lines[] = 'Harga Normal: ' . FormatHelper::rupiah($basePrice);
            $lines[] = 'Diskon: ' . $discountLabel;
            $lines[] = 'Harga Netto: ' . FormatHelper::rupiah($netPrice);
            $copyText = implode("\n", $lines);
        } else {
            $copyText = implode("\n", [
                $displayTitle,
                'Harga: ' . FormatHelper::rupiah($basePrice),
            ]);
        }

        return [
            'base_price' => $basePrice,
            'discount_value' => $discountValue,
            'discount_type' => $discountType,
            'discount_amount' => $discountAmount,
            'has_discount' => $hasDiscount,
            'discount_label' => $discountLabel,
            'net_price' => $netPrice,
            'is_event_discount' => $isEventDiscount,
            'event_name' => $eventName,
            'display_title' => $displayTitle,
            'copy_text' => $copyText,
        ];
    }

    /**
     * Resolve effective discount badge & net price for POS product cards, lists, and search modal.
     * Prioritizes active event discount when strictly larger than static product discount;
     * otherwise falls back to branch static product discount.
     *
     * @return array{
     *     has_discount: bool,
     *     is_event_discount: bool,
     *     badge_label: string,
     *     discount_amount: int,
     *     net_price: int,
     *     event_name: ?string
     * }
     */
    public static function resolvePosItemDisplayDiscount(
        ProductVariant $variant,
        ?int $branchId,
        int $price,
        ?DiscountEvent $activeEvent = null,
        ?string $saleCategory = null
    ): array {
        $safePrice = max(0, $price);

        if ($activeEvent !== null) {
            $eventCalc = CalculateVariantEventDiscount::execute($variant, $branchId, $safePrice, $activeEvent, $saleCategory);
            if (! empty($eventCalc['has_discount'])) {
                $badgeLabel = ! empty($eventCalc['is_amount_capped'])
                    ? '-' . FormatHelper::rupiah((int) $eventCalc['discount_amount'])
                    : '-' . (int) $eventCalc['discount_percent'] . '%';

                return [
                    'has_discount' => true,
                    'is_event_discount' => true,
                    'badge_label' => $badgeLabel,
                    'discount_amount' => (int) $eventCalc['discount_amount'],
                    'net_price' => (int) $eventCalc['net_price'],
                    'event_name' => $eventCalc['event_name'],
                ];
            }
        }

        $staticDiscount = CalculateVariantEventDiscount::calculateStaticDiscount($variant->getBranchPricing($branchId), $safePrice);
        if ($staticDiscount['has_discount']) {
            return [
                'has_discount' => true,
                'is_event_discount' => false,
                'badge_label' => $staticDiscount['badge_label'],
                'discount_amount' => (int) $staticDiscount['discount_amount'],
                'net_price' => (int) $staticDiscount['net_price'],
                'event_name' => null,
            ];
        }

        return [
            'has_discount' => false,
            'is_event_discount' => false,
            'badge_label' => '',
            'discount_amount' => 0,
            'net_price' => $safePrice,
            'event_name' => null,
        ];
    }

    /**
     * Format clean customer-facing clipboard text for a catalog variant in a branch.
     */
    public static function formatCatalogCopyText(Product $product, ProductVariant $variant, ?int $branchId = null): string
    {
        return self::calculateCatalogPricingSummary($product, $variant, $branchId)['copy_text'];
    }

    /**
     * Format variant option label for stock transfer dropdowns and displays.
     */
    public static function formatVariantTransferLabel(ProductVariant $variant, ?int $branchId = null): string
    {
        $branchStock = $variant->branchStockRecord($branchId);
        $name = $variant->displayNameWithVariant($branchStock?->branch_product_name);
        $sku = $variant->skuForBranch($branchId);
        $barcode = filled($variant->barcode) ? " [{$variant->barcode}]" : '';

        return "{$name} ({$sku}){$barcode}";
    }
}
