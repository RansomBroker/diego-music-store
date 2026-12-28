<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Barcode Label Produk</title>
    @php
        $__isPdf = $isPdf ?? false;
        $__isA4 = ($layout ?? '') === 'a4';
        $__isExtraTallCompact = ($label_width <= 42 && $label_height >= 25 && $label_height <= 31);
        $__isCompact = ($label_height <= 20 || $label_width <= 36 || $__isExtraTallCompact);
        $__isCompactTall = $__isCompact && $label_height >= 18 && ! $__isExtraTallCompact;
        $__skuStripWidthMm = $__isExtraTallCompact ? 3.8 : ($__isCompactTall ? 4.5 : 3.4);
        $__totalSheetWidthMm = ($columns * $label_width) + (max(0, $columns - 1) * $gap_x);
        $__offsetX = (float) ($offset_x ?? 0);
        $__offsetY = (float) ($offset_y ?? 0);
        $__compactBarHeightMm = min(4.8, max(3.0, round(($barcode_height / 8), 1)));
        $__innerPadTop = $__isCompact ? 0.9 : 1.5;
        $__innerPadBottom = $__isCompact ? 0.5 : 1.5;
        $__innerPadX = $__isCompact ? 0.8 : 2.0;
        $__innerCellHeightMm = max(4, round($label_height - $__innerPadTop - $__innerPadBottom, 2));
    @endphp
    <style>
        @font-face {
            font-family: 'Bebas Neue';
            src: url("{{ $__isPdf ? 'file://' . public_path('fonts/BebasNeue-Regular.ttf') : asset('fonts/BebasNeue-Regular.ttf') }}") format('truetype');
            font-weight: 400;
            font-style: normal;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        html, body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
        }
        .sheet-row {
            width: {{ $__totalSheetWidthMm }}mm;
            height: {{ $label_height }}mm;
            overflow: hidden;
            margin: 0;
            padding: 0;
            page-break-inside: avoid;
            @if (!$__isA4)
            page-break-after: always;
            @endif
        }
        .sheet-row.last-row {
            page-break-after: auto;
        }
        .sheet-row.a4-row {
            page-break-after: auto;
            margin-bottom: {{ $gap_y }}mm;
        }
        .sheet-row.a4-row.last-row {
            margin-bottom: 0;
        }
        .sheet-offset-wrap {
            position: relative;
            left: {{ $__offsetX }}mm;
            top: {{ $__offsetY }}mm;
            width: {{ $__totalSheetWidthMm }}mm;
            height: {{ $label_height }}mm;
        }
        .label-table {
            width: {{ $__totalSheetWidthMm }}mm;
            table-layout: fixed;
            border-collapse: collapse;
            border: none;
            margin: 0;
            padding: 0;
        }
        .label-card {
            @if ($__isA4)
            border: 0.5pt solid #cbd5e1;
            @else
            border: none;
            @endif
            padding: {{ $__innerPadTop }}mm {{ $__innerPadX }}mm {{ $__innerPadBottom }}mm {{ $__innerPadX }}mm;
            text-align: center;
            box-sizing: border-box;
            background: #fff;
            page-break-inside: avoid;
            width: {{ $label_width }}mm;
            max-width: {{ $label_width }}mm;
            height: {{ $label_height }}mm;
            max-height: {{ $label_height }}mm;
            overflow: hidden;
            margin: 0;
        }
        .label-card-inner {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: none;
            margin: 0;
            padding: 0;
        }
        .label-card-inner td {
            height: {{ $__innerCellHeightMm }}mm;
            vertical-align: middle;
            text-align: center;
            padding: 0;
            border: none;
        }
        .sku-vertical-cell {
            @if ($__isPdf)
            position: relative;
            @endif
            width: {{ $__skuStripWidthMm }}mm;
        }
        .sku-vertical-wrap {
            @if ($__isPdf)
            position: absolute;
            left: 50%;
            top: 50%;
            width: {{ $__isExtraTallCompact ? 24 : ($__isCompactTall ? 17 : 13) }}mm;
            margin-left: -{{ $__isExtraTallCompact ? 12 : ($__isCompactTall ? 8.5 : 6.5) }}mm;
            margin-top: -{{ $__isExtraTallCompact ? 4 : ($__isCompactTall ? 3.5 : 3) }}pt;
            text-align: center;
            transform: rotate(-90deg);
            @else
            display: inline-block;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            @endif
            white-space: nowrap;
            line-height: 1;
        }
        .sku-vertical-wrap .sku-code {
            font-size: {{ $__isExtraTallCompact ? '8.5pt' : ($__isCompactTall ? '7.5pt' : '6pt') }};
            font-weight: 800;
            letter-spacing: 0.1px;
        }
        @if ($__isCompact)
        .store-name {
            font-size: {{ $__isExtraTallCompact ? '6.5pt' : ($__isCompactTall ? '5pt' : '4.5pt') }};
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            line-height: 1.08;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .product-name {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '5.3pt') }};
            font-weight: 600;
            text-transform: uppercase;
            max-width: 100%;
            line-height: 1.08;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .barcode-wrapper {
            width: 100%;
            text-align: center;
            margin: {{ $__isExtraTallCompact ? '0.35mm auto 0.8mm auto' : '0.35mm auto' }};
            line-height: 0;
        }
        .sku-code {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '5.3pt') }};
            font-weight: 600;
            letter-spacing: 0.15px;
            line-height: 1.08;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sku-code.sku-bold {
            font-weight: 700;
        }
        .price {
            font-size: {{ $__isExtraTallCompact ? '11pt' : ($__isCompactTall ? '6.6pt' : '6pt') }};
            font-weight: {{ $__isExtraTallCompact ? '700' : '900' }};
            border-top: none;
            margin-top: {{ $__isExtraTallCompact ? '1.6mm' : '0.15mm' }};
            padding-top: 0;
            line-height: 1.08;
            white-space: nowrap;
        }
        .sales-banner {
            font-family: 'Bebas Neue', 'DejaVu Sans', Helvetica, sans-serif;
            font-size: {{ $__isExtraTallCompact ? '11pt' : ($__isCompactTall ? '9pt' : '7.5pt') }};
            font-weight: 400;
            color: #dc2626;
            line-height: 0.95;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 0.15mm;
        }
        .price-promo-wrapper {
            border-top: none;
            margin-top: {{ $__isExtraTallCompact ? '1.6mm' : '0.15mm' }};
            padding-top: 0;
            line-height: 1.05;
        }
        .price-normal-strike {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5pt' : '4.2pt') }};
            color: #64748b;
            text-decoration: line-through;
            font-weight: 600;
            line-height: 1;
        }
        .price-promo {
            font-size: {{ $__isExtraTallCompact ? '12pt' : ($__isCompactTall ? '7.4pt' : '6.2pt') }};
            font-weight: {{ $__isExtraTallCompact ? '700' : '900' }};
            color: #dc2626;
            line-height: 1.05;
            margin-top: 0;
        }
        .label-card.compact-rows-3 .product-name {
            font-size: {{ $__isExtraTallCompact ? '8pt' : ($__isCompactTall ? '6.6pt' : '6pt') }};
            line-height: 1.08;
        }
        .label-card.compact-rows-3 .sku-code {
            font-size: {{ $__isExtraTallCompact ? '8pt' : ($__isCompactTall ? '6.8pt' : '6.2pt') }};
            font-weight: 600;
            line-height: 1.08;
            letter-spacing: 0.2px;
        }
        .label-card.compact-rows-3 .price {
            font-size: {{ $__isExtraTallCompact ? '11.5pt' : ($__isCompactTall ? '7.8pt' : '7pt') }};
            font-weight: {{ $__isExtraTallCompact ? '700' : '900' }};
            line-height: 1.1;
            margin-top: 0.2mm;
        }
        .label-card.compact-rows-4 .store-name {
            font-size: {{ $__isExtraTallCompact ? '6.5pt' : ($__isCompactTall ? '5pt' : '4.5pt') }};
        }
        .label-card.compact-rows-4 .product-name {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '5.3pt') }};
        }
        .label-card.compact-rows-4 .sku-code {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '5.3pt') }};
            font-weight: 600;
        }
        .label-card.compact-rows-4 .price {
            font-size: {{ $__isExtraTallCompact ? '11pt' : ($__isCompactTall ? '6.6pt' : '6pt') }};
            font-weight: {{ $__isExtraTallCompact ? '700' : '900' }};
        }
        .label-card.compact-rows-5 .store-name {
            font-size: {{ $__isExtraTallCompact ? '6.5pt' : ($__isCompactTall ? '5pt' : '4.2pt') }};
        }
        .label-card.compact-rows-5 .product-name {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '4.8pt') }};
        }
        .label-card.compact-rows-5 .sku-code {
            font-size: {{ $__isExtraTallCompact ? '7.5pt' : ($__isCompactTall ? '5.8pt' : '4.8pt') }};
            font-weight: 600;
        }
        .label-card.compact-rows-5 .price {
            font-size: {{ $__isExtraTallCompact ? '11pt' : ($__isCompactTall ? '6.6pt' : '5.5pt') }};
            font-weight: {{ $__isExtraTallCompact ? '700' : '900' }};
        }
        @else
        .store-name {
            font-size: {{ max($font_size - 2, 7) }}px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.2;
            @if (!$__isPdf)
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            @else
            word-wrap: break-word;
            overflow-wrap: break-word;
            @endif
        }
        .product-name {
            font-size: {{ $font_size }}px;
            font-weight: 700;
            max-width: 100%;
            margin-top: 1px;
            line-height: 1.2;
            @if (!$__isPdf)
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            @else
            max-height: {{ round($font_size * 2.6) }}px;
            margin-bottom: 1px;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
            @endif
        }
        .barcode-wrapper {
            width: 100%;
            text-align: center;
            margin: 2px auto 2px auto;
            line-height: 0;
        }
        .sku-code {
            font-family: 'DejaVu Sans Mono', 'Courier New', Courier, monospace;
            font-size: {{ max($font_size - 2, 7) }}px;
            letter-spacing: 1px;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sku-code.sku-bold {
            font-weight: 700;
        }
        .price {
            font-size: {{ $font_size }}px;
            font-weight: 800;
            border-top: 0.5pt solid #94a3b8;
            margin-top: 2px;
            padding-top: 2px;
            line-height: 1.2;
        }
        .sales-banner {
            font-family: 'Bebas Neue', 'DejaVu Sans', Helvetica, sans-serif;
            font-size: {{ $font_size + 16 }}px;
            font-weight: 400;
            color: #dc2626;
            line-height: 0.95;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .price-promo-wrapper {
            border-top: 0.5pt solid #94a3b8;
            margin-top: 2px;
            padding-top: 2px;
            line-height: 1.15;
        }
        .price-normal-strike {
            font-size: {{ max($font_size - 2, 8) }}px;
            color: #64748b;
            text-decoration: line-through;
            font-weight: 600;
            line-height: 1.1;
        }
        .price-promo {
            font-size: {{ $font_size + 7 }}px;
            font-weight: 900;
            color: #dc2626;
            line-height: 1.1;
            margin-top: 1px;
        }
        .label-card.promo-card .sales-banner {
            font-size: {{ min($font_size + 10, 22) }}px;
            line-height: 0.95;
            margin-bottom: 1px;
        }
        .label-card.promo-card .product-name {
            font-size: {{ max($font_size - 1, 9) }}px;
            line-height: 1.15;
            margin-top: 0;
            margin-bottom: 1px;
            max-height: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .label-card.promo-card .barcode-wrapper {
            margin: 3px auto;
        }
        .label-card.promo-card .sku-code {
            font-size: {{ max($font_size - 3, 8) }}px;
            line-height: 1.1;
        }
        .label-card.promo-card .price-promo-wrapper {
            margin-top: 2px;
            padding-top: 2px;
            line-height: 1.08;
        }
        .label-card.promo-card .price-normal-strike {
            font-size: {{ max($font_size - 3, 8) }}px;
            line-height: 1.05;
        }
        .label-card.promo-card .price-promo {
            font-size: {{ min($font_size + 4, 16) }}px;
            line-height: 1.05;
        }
        @endif
        @page {
            @if ($__isA4)
            size: A4 portrait;
            margin: 8mm;
            @else
            size: {{ $__totalSheetWidthMm }}mm {{ $label_height }}mm;
            margin: 0;
            @endif
        }
        @if (!$__isPdf)
        @media screen {
            body {
                background: #f1f5f9;
                padding: 12px;
            }
            .sheet-row {
                margin: 0 auto 10px auto;
                background: #fff;
                box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
            }
            @if (!$__isA4)
            .label-card {
                outline: 1px dashed #cbd5e1;
                outline-offset: -1px;
            }
            @endif
        }
        @endif
        @media print {
            .no-print {
                display: none !important;
            }
            html, body {
                padding: 0 !important;
                margin: 0 !important;
                background: #fff !important;
            }
            .sheet-row {
                margin: 0 !important;
                box-shadow: none !important;
            }
            @if (!$__isA4)
            .label-card {
                outline: none !important;
                border: none !important;
            }
            @endif
        }
    </style>
</head>
<body>

    @if (!$__isPdf)
    <div class="no-print" style="margin-bottom: 16px; text-align: center; background: #f8fafc; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px;">
        <button onclick="window.print()" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #2563eb; color: #fff; border: none; border-radius: 6px;">CETAK PREVIEW BROWSER</button>
        <button id="directPrintBtn" onclick="directPrintViaAgent()" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #059669; color: #fff; border: none; border-radius: 6px; margin-left: 8px;">⚡ DIRECT PRINT VIA AGENT</button>
        <a href="{{ route('pos.barcode-print.pdf', request()->only(['token', 'data'])) }}" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #dc2626; color: #fff; border: none; border-radius: 6px; margin-left: 8px; text-decoration: none; display: inline-block;">DOWNLOAD PDF</a>
        <button onclick="window.close()" style="padding: 8px 16px; font-size: 13px; cursor: pointer; margin-left: 8px; background: #64748b; color: #fff; border: none; border-radius: 6px;">TUTUP</button>
        <div id="agentStatusNotice" style="font-size: 11px; color: #64748b; margin-top: 6px;">
            Format aktif: {{ $label_width }}×{{ $label_height }}mm • {{ $columns }} Kolom • Graphic 203 DPI tanpa bingkai luar
            @if ($__offsetX != 0 || $__offsetY != 0)
                • Kalibrasi Offset X/Y: {{ $__offsetX }} / {{ $__offsetY }} mm
            @endif
        </div>
    </div>
    @endif

    @php
        $activeBranchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $branch = $activeBranchId ? \App\Models\Branch::find($activeBranchId) : auth()->user()?->branches()?->first();
        $storeTitle = $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store');

        $flatQueue = [];
        foreach ($queue as $item) {
            $qty = isset($item['qty']) ? max(1, intval($item['qty'])) : 1;
            for ($i = 0; $i < $qty; $i++) {
                $flatQueue[] = $item;
            }
        }
        $rowChunks = array_chunk($flatQueue, max(1, (int) $columns));
    @endphp

    @foreach ($rowChunks as $rowItems)
        <div class="sheet-row{{ $__isA4 ? ' a4-row' : '' }}{{ $loop->last ? ' last-row' : '' }}">
            <div class="sheet-offset-wrap">
                <table class="label-table">
                    <tr>
                        @for ($colIdx = 0; $colIdx < $columns; $colIdx++)
                            @php $item = $rowItems[$colIdx] ?? null; @endphp
                            <td style="width: {{ $label_width }}mm; padding: 0; border: none; vertical-align: top;">
                                @if ($item !== null)
                                    @php
                                        $hasDiscountItem = (!empty($item['has_discount']) || !empty($item['has_event_discount']))
                                            && isset($item['promo_price'])
                                            && (int) $item['promo_price'] < (int) ($item['price'] ?? 0);
                                        $isPromoItem = $hasDiscountItem && !empty($item['has_event_discount']);
                                        $showSku = (bool) ($show_sku ?? true);
                                        $showCode = (bool) ($show_code ?? true);
                                        $rawBarcode = trim((string) ($item['barcode'] ?? ''));
                                        $rawSku = trim((string) ($item['sku'] ?? ''));
                                        $barcodeCode = $rawBarcode !== '' ? $rawBarcode : ($rawSku !== '' ? $rawSku : '00000');
                                        $__hasVerticalSku = $__isCompact && $showSku && $rawSku !== '';
                                        $__compactActiveRows = ($isPromoItem || $show_store ? 1 : 0)
                                            + ($show_name ? 1 : 0)
                                            + ($showCode ? 1 : 0)
                                            + (!$__hasVerticalSku && $showSku && $rawSku !== '' && (!$showCode || $rawSku !== $barcodeCode) ? 1 : 0)
                                            + ($show_price ? ($hasDiscountItem ? 2 : 1) : 0);
                                        $__compactTierClass = $__isCompact
                                            ? ($__compactActiveRows <= 3 ? ' compact-rows-3' : ($__compactActiveRows === 4 ? ' compact-rows-4' : ' compact-rows-5'))
                                            : '';
                                        $__compactBarH = $__isExtraTallCompact
                                            ? ($__compactActiveRows <= 3 ? 8.5 : ($__compactActiveRows === 4 ? 7.5 : 6.5))
                                            : ($__isCompactTall
                                                ? ($__compactActiveRows <= 3 ? 5.6 : ($__compactActiveRows === 4 ? 4.8 : 4.2))
                                                : ($__compactActiveRows <= 3 ? 5.0 : ($__compactActiveRows === 4 ? 4.2 : 3.6)));
                                        $__compactBarW = $__hasVerticalSku ? round(($label_width - ($__skuStripWidthMm + 0.2)) * 0.92, 1) : round($label_width * 0.86, 1);
                                        $__quietZone = $__hasVerticalSku ? 3 : ($__isCompact ? 6 : 10);
                                    @endphp
                                    <div class="label-card{{ $__compactTierClass }}{{ $isPromoItem ? ' promo-card' : '' }}">
                                        <table class="label-card-inner">
                                            <tr>
                                                @if ($__hasVerticalSku)
                                                    <td class="sku-vertical-cell" style="width: {{ $__skuStripWidthMm }}mm; height: {{ $__innerCellHeightMm }}mm; vertical-align: middle; text-align: center; padding: 0; border: none;">
                                                        <div class="sku-vertical-wrap"><div class="sku-code sku-bold">{{ $rawSku }}</div></div>
                                                    </td>
                                                @endif
                                                <td>
                                                    @if ($isPromoItem)
                                                        <div class="sales-banner">SALE</div>
                                                    @elseif ($show_store)
                                                        <div class="store-name">{{ $storeTitle }}</div>
                                                    @endif
                                                    @if ($show_name)
                                                        @php
                                                            $displayLabelName = trim((string) ($item['barcode_name'] ?? '')) !== ''
                                                                ? trim((string) $item['barcode_name'])
                                                                : (string) ($item['name'] ?? '');
                                                        @endphp
                                                        <div class="product-name">{{ $displayLabelName }}</div>
                                                    @endif

                                                    <div class="barcode-wrapper">
                                                        @if ($__isPdf)
                                                            @php
                                                                $imgW = $__hasVerticalSku ? $__compactBarW : ($pdfBarcodeWidthMm ?? round($label_width * ($__isCompact ? 0.86 : 0.88), 1));
                                                                $imgH = $__isCompact ? $__compactBarH : ($pdfBarcodeHeightMm ?? max(8, round($label_height * 0.28, 1)));
                                                                $pngScale = $__isCompact ? 3 : 5;
                                                                $pngPxH = $__isCompact ? 90 : 120;
                                                                $pngBase64 = \App\Helpers\BarcodeHelper::generateCode128PngBase64($barcodeCode, $pngScale, $pngPxH, $__quietZone);
                                                            @endphp
                                                            <img src="data:image/png;base64,{{ $pngBase64 }}"
                                                                 style="width: {{ $imgW }}mm; height: {{ $imgH }}mm; display: block; margin: 0 auto;" />
                                                        @else
                                                            @php
                                                                $svgContent = \App\Helpers\BarcodeHelper::generateCode128Svg($barcodeCode, 240, $barcode_height, $__quietZone);
                                                                $svgDisplayH = $isPromoItem ? min($barcode_height, 40) : $barcode_height;
                                                            @endphp
                                                            @if ($__isCompact)
                                                                <img src="data:image/svg+xml;base64,{{ base64_encode($svgContent) }}"
                                                                     style="height: {{ $__compactBarH }}mm; width: {{ $__compactBarW }}mm; display: block; margin: 0 auto;" />
                                                            @else
                                                                <img src="data:image/svg+xml;base64,{{ base64_encode($svgContent) }}"
                                                                     style="height: {{ $svgDisplayH }}px; width: 88%; display: block; margin: 0 auto;" />
                                                            @endif
                                                        @endif
                                                    </div>

                                                    @if ($isPromoItem)
                                                        @if (!$__hasVerticalSku && $showSku && $rawSku !== '')
                                                            <div class="sku-code sku-bold">{{ $rawSku }}</div>
                                                        @endif
                                                        @if ($showCode && ($rawBarcode !== '' ? $rawBarcode !== ($showSku ? $rawSku : '') : (!$showSku || $__hasVerticalSku)))
                                                            <div class="sku-code">{{ $barcodeCode }}</div>
                                                        @endif
                                                    @else
                                                        @if ($showCode)
                                                            <div class="sku-code">{{ $barcodeCode }}</div>
                                                        @endif
                                                        @if (!$__hasVerticalSku && $showSku && $rawSku !== '' && (!$showCode || $rawSku !== $barcodeCode))
                                                            <div class="sku-code sku-bold">{{ $rawSku }}</div>
                                                        @endif
                                                    @endif
                                                    @if ($show_price)
                                                        @if ($hasDiscountItem)
                                                            <div class="price-promo-wrapper">
                                                                <div class="price-normal-strike">Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}</div>
                                                                <div class="price-promo">Rp {{ number_format($item['promo_price'], 0, ',', '.') }}</div>
                                                            </div>
                                                        @else
                                                            <div class="price">Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}</div>
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                @endif
                            </td>
                            @if ($colIdx < $columns - 1 && $gap_x > 0)
                                <td style="width: {{ $gap_x }}mm; padding: 0; border: none;"></td>
                            @endif
                        @endfor
                    </tr>
                </table>
            </div>
        </div>
    @endforeach

    @if (!$__isPdf)
    <script src="{{ asset('js/barcode-tspl-raster.js') }}?v={{ filemtime(public_path('js/barcode-tspl-raster.js')) }}"></script>
    <script>
        window.printQueueData = @json($queue);
        window.labelConfig = {
            width: {{ $label_width }},
            height: {{ $label_height }},
            columns: {{ $columns }},
            gapX: {{ $gap_x }},
            gapY: {{ $gap_y }},
            barcodeHeight: {{ $barcode_height }},
            fontSize: {{ (int) ($font_size ?? 10) }},
            offsetX: {{ $__offsetX }},
            offsetY: {{ $__offsetY }},
            showStore: {{ $show_store ? 'true' : 'false' }},
            showName: {{ $show_name ? 'true' : 'false' }},
            showCode: {{ ($show_code ?? true) ? 'true' : 'false' }},
            showSku: {{ ($show_sku ?? true) ? 'true' : 'false' }},
            showPrice: {{ $show_price ? 'true' : 'false' }},
            storeName: @json($storeTitle)
        };

        async function directPrintViaAgent() {
            const btn = document.getElementById('directPrintBtn');
            const notice = document.getElementById('agentStatusNotice');
            const agentUrl = (localStorage.getItem('diego_pos_agent_url') || 'http://127.0.0.1:18920').replace(/\/+$/, '');
            let printer = localStorage.getItem('diego_pos_barcode_printer');

            // Auto-detect printer from agent if not explicitly saved yet
            if (!printer) {
                try {
                    const pRes = await fetch(`${agentUrl}/api/printers`);
                    const pData = await pRes.json();
                    if (pData.status === 'success' && pData.printers.length > 0) {
                        printer = pData.printers.find(p => /xprinter|zebra|barcode|tsc|label|panda/i.test(p)) || pData.printers[0];
                        localStorage.setItem('diego_pos_barcode_printer', printer);
                    }
                } catch (_) {}
            }

            if (!printer) {
                if (notice) notice.innerText = '⚠️ Printer barcode belum terdeteksi. Silakan pilih di Pengaturan POS.';
                window.print();
                return;
            }

            if (btn) btn.innerText = 'Mencetak via Agent...';
            if (notice) notice.innerText = `Merender grafik 203 DPI & mengirim ke [${printer}]...`;

            let raster;
            try {
                if (!window.DiegoBarcodeRaster) {
                    throw new Error('Modul barcode-tspl-raster.js tidak tersedia.');
                }
                const flatItems = [];
                for (const item of window.printQueueData) {
                    const qty = Math.max(1, parseInt(item.qty || 1, 10));
                    for (let i = 0; i < qty; i++) {
                        flatItems.push(item);
                    }
                }
                raster = window.DiegoBarcodeRaster.buildTsplBase64(flatItems, window.labelConfig);
            } catch (renderErr) {
                console.warn('Barcode rasterization failed, falling back to browser print:', renderErr);
                if (notice) notice.innerText = '⚠️ Gagal merender grafik barcode, beralih ke preview dialog browser...';
                if (btn) btn.innerText = '⚡ DIRECT PRINT VIA AGENT';
                window.print();
                return;
            }

            try {
                const res = await fetch(`${agentUrl}/api/print/barcode`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        printer: printer,
                        base64_data: raster.base64,
                        title: 'Cetak Barcode POS'
                    })
                });
                const data = await res.json();
                if (res.ok && data.status === 'success') {
                    if (notice) notice.innerText = `✅ Berhasil dicetak langsung (${raster.rowCount} baris, ${raster.totalWidthMm}×${raster.labelHeight}mm) ke [${printer}]! Menutup halaman...`;
                    setTimeout(() => window.close(), 1000);
                    return;
                } else {
                    if (notice) notice.innerText = `❌ Gagal: ${data.message || 'Error driver printer'}`;
                }
            } catch (e) {
                console.warn('Agent direct print failed:', e);
                if (notice) notice.innerText = '🔴 Print Agent tidak aktif, beralih ke preview dialog browser...';
            }

            if (btn) btn.innerText = '⚡ DIRECT PRINT VIA AGENT';
            window.print();
        }

        window.onload = function() {
            const savedDirect = localStorage.getItem('diego_pos_direct_print_enabled');
            const isDirect = savedDirect !== null ? savedDirect === 'true' : true;
            if (isDirect) {
                directPrintViaAgent();
            } else {
                window.print();
            }
        };
    </script>
    @endif
</body>
</html>
