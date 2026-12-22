<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Barcode Label Produk</title>
    @php
        $__isPdf = $isPdf ?? false;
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
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: {{ $__isPdf ? '0' : '10px' }};
            background: #fff;
            color: #000;
        }
        .label-card {
            border: 1.5px solid #111;
            padding: 5px 6px 6px 6px;
            text-align: center;
            box-sizing: border-box;
            background: #fff;
            page-break-inside: avoid;
            width: {{ $label_width }}mm;
            max-width: {{ $label_width }}mm;
            min-height: {{ $label_height }}mm;
            overflow: hidden;
            display: inline-block;
            vertical-align: top;
        }
        .store-name {
            font-size: {{ max($font_size - 2, 7) }}px;
            font-weight: bold;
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
            font-weight: bold;
            max-width: 100%;
            margin-top: 1px;
            line-height: 1.25;
            @if (!$__isPdf)
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            @else
            height: {{ round($font_size * 3.0) }}px;
            margin-bottom: 2px;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
            @endif
        }
        .barcode-wrapper {
            width: 100%;
            text-align: center;
            margin: 3px 0 2px 0;
        }
        .sku-code {
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ max($font_size - 2, 7) }}px;
            font-weight: bold;
            letter-spacing: 1.5px;
            line-height: 1.2;
        }
        .price {
            font-size: {{ $font_size }}px;
            font-weight: 800;
            border-top: 1px solid #333;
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
            border-top: 1px solid #333;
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
        @page {
            @if (($layout ?? '') === 'a4')
            size: A4 portrait;
            margin: 8mm;
            @elseif ($columns == 1)
            size: {{ $label_width }}mm {{ $label_height }}mm;
            margin: 2mm 0mm;
            @else
            size: auto;
            margin: 2mm 0mm;
            @endif
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    @if (!$__isPdf)
    <div class="no-print" style="margin-bottom: 20px; text-align: center; background: #f8fafc; padding: 12px; border-bottom: 1px solid #e2e8f0;">
        <button onclick="window.print()" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #2563eb; color: #fff; border: none; border-radius: 6px;">CETAK PREVIEW BROWSER</button>
        <button id="directPrintBtn" onclick="directPrintViaAgent()" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #059669; color: #fff; border: none; border-radius: 6px; margin-left: 8px;">⚡ DIRECT PRINT VIA AGENT</button>
        <a href="{{ route('pos.barcode-print.pdf', request()->only(['token', 'data'])) }}" style="padding: 8px 20px; font-weight: bold; font-size: 13px; cursor: pointer; background: #dc2626; color: #fff; border: none; border-radius: 6px; margin-left: 8px; text-decoration: none; display: inline-block;">DOWNLOAD PDF</a>
        <button onclick="window.close()" style="padding: 8px 16px; font-size: 13px; cursor: pointer; margin-left: 8px; background: #64748b; color: #fff; border: none; border-radius: 6px;">TUTUP</button>
        <div id="agentStatusNotice" style="font-size: 11px; color: #64748b; margin-top: 6px;"></div>
    </div>
    @endif

    @php
        $activeBranchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
        $branch = $activeBranchId ? \App\Models\Branch::find($activeBranchId) : auth()->user()?->branches()?->first();
        $storeTitle = $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store');

        $flatQueue = [];
        foreach ($queue as $item) {
            $qty = isset($item['qty']) ? intval($item['qty']) : 1;
            for ($i = 0; $i < $qty; $i++) {
                $flatQueue[] = $item;
            }
        }
    @endphp

    <table style="width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: {{ $gap_x }}mm {{ $gap_y }}mm; border: none; margin: 0; padding: 0;">
        @foreach (array_chunk($flatQueue, $columns) as $rowItems)
            <tr>
                @foreach ($rowItems as $item)
                    <td style="width: {{ 100 / $columns }}%; padding: 0; border: none; vertical-align: top; text-align: center;">
                        @php
                            $isPromoItem = !empty($item['has_event_discount'])
                                && isset($item['promo_price'])
                                && (int) $item['promo_price'] < (int) ($item['price'] ?? 0);
                            $showSku = (bool) ($show_sku ?? true);
                            $showCode = (bool) ($show_code ?? true);
                            $rawBarcode = trim((string) ($item['barcode'] ?? ''));
                            $rawSku = trim((string) ($item['sku'] ?? ''));
                            $barcodeCode = $rawBarcode !== '' ? $rawBarcode : ($rawSku !== '' ? $rawSku : '00000');
                        @endphp
                        <div class="label-card">
                            @if ($isPromoItem)
                                <div class="sales-banner">SALE</div>
                            @elseif ($show_store)
                                <div class="store-name">{{ $storeTitle }}</div>
                            @endif
                            @if ($show_name)
                                <div class="product-name">{{ $item['name'] }}</div>
                            @endif

                            <div class="barcode-wrapper">
                                @if ($__isPdf)
                                    @php
                                        $imgW = $pdfBarcodeWidthMm ?? round($label_width * 0.88, 1);
                                        $imgH = $pdfBarcodeHeightMm ?? max(8, round($label_height * 0.28, 1));
                                        $pngBase64 = \App\Helpers\BarcodeHelper::generateCode128PngBase64($barcodeCode, 3, 90);
                                    @endphp
                                    <img src="data:image/png;base64,{{ $pngBase64 }}"
                                         style="width: {{ $imgW }}mm; height: {{ $imgH }}mm; display: block; margin: 0 auto;" />
                                @else
                                    @php
                                        $svgContent = \App\Helpers\BarcodeHelper::generateCode128Svg($barcodeCode, 200, $barcode_height);
                                    @endphp
                                    <img src="data:image/svg+xml;base64,{{ base64_encode($svgContent) }}"
                                         style="height: {{ $barcode_height }}px; width: 90%; display: inline-block;" />
                                @endif
                            </div>

                            @if ($isPromoItem)
                                @if ($showSku && $rawSku !== '')
                                    <div class="sku-code">{{ $rawSku }}</div>
                                @endif
                                @if ($showCode && ($rawBarcode !== '' ? $rawBarcode !== ($showSku ? $rawSku : '') : !$showSku))
                                    <div class="sku-code">{{ $barcodeCode }}</div>
                                @endif
                            @else
                                @if ($showCode)
                                    <div class="sku-code">{{ $barcodeCode }}</div>
                                @endif
                                @if ($showSku && $rawSku !== '' && (!$showCode || $rawSku !== $barcodeCode))
                                    <div class="sku-code">{{ $rawSku }}</div>
                                @endif
                            @endif
                            @if ($show_price)
                                @if ($isPromoItem)
                                    <div class="price-promo-wrapper">
                                        <div class="price-normal-strike">Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}</div>
                                        <div class="price-promo">Rp {{ number_format($item['promo_price'], 0, ',', '.') }}</div>
                                    </div>
                                @else
                                    <div class="price">Rp {{ number_format($item['price'] ?? 0, 0, ',', '.') }}</div>
                                @endif
                            @endif
                        </div>
                    </td>
                @endforeach
                @if (count($rowItems) < $columns)
                    @for ($i = 0; $i < ($columns - count($rowItems)); $i++)
                        <td style="width: {{ 100 / $columns }}%; border: none;"></td>
                    @endfor
                @endif
            </tr>
        @endforeach
    </table>

    @if (!$__isPdf)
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
            offsetX: {{ (float) ($offset_x ?? 0) }},
            offsetY: {{ (float) ($offset_y ?? 0) }},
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
            if (notice) notice.innerText = `Mengirim perintah cetak langsung ke [${printer}]...`;

            // Build multi-column TSPL command format (Xprinter, TSC, Zebra - 203 DPI / 8 dots per mm)
            const cfg = window.labelConfig;
            const labelWidth = Math.max(10, parseInt(cfg.width || 33, 10));
            const labelHeight = Math.max(10, parseInt(cfg.height || 15, 10));
            const cols = Math.max(1, parseInt(cfg.columns || 1, 10));
            const gapX = Math.max(0, parseInt(cfg.gapX || 0, 10));
            const gapY = Math.max(0, parseInt(cfg.gapY || 0, 10));
            const cfgBarH = parseInt(cfg.barcodeHeight || 35, 10);

            const totalWidthMm = (cols * labelWidth) + (Math.max(0, cols - 1) * gapX);
            const dotsPerMm = 8;
            const colWidthDots = labelWidth * dotsPerMm;
            const colHeightDots = labelHeight * dotsPerMm;
            const isCompact = (labelHeight <= 20 || labelWidth <= 36);
            const font = isCompact ? '1' : '2';
            const charWidth = isCompact ? 12 : 16;
            const glyphH = isCompact ? 12 : 20;
            const lineH = isCompact ? 14 : 22;
            const barGap = isCompact ? 4 : 6;
            const padX = 8;
            const padBarX = 4;
            const maxChars = Math.max(8, Math.floor((colWidthDots - (padX * 2)) / charWidth));
            const narrowBar = (!isCompact && colWidthDots >= 360) ? 2 : 1;

            const activeTextLines = (cfg.showStore ? 1 : 0) + (cfg.showName ? 1 : 0) + (cfg.showCode ? 1 : 0) + (cfg.showSku ? 1 : 0) + (cfg.showPrice ? 1 : 0);
            const availableBarH = colHeightDots - (activeTextLines * lineH) - 10;
            const barH = Math.max(24, Math.min(cfgBarH, availableBarH));

            const sanitize = (str) => {
                const s = String(str || '').replace(/"/g, "'").trim();
                if (s.length <= maxChars) return s;
                return s.substring(0, Math.max(1, maxChars - 2)).trimEnd() + '..';
            };
            const estimateBarcodeModules = (c) => {
                const s = String(c || '');
                const len = s.length;
                if (len >= 4 && /^\d+$/.test(s)) {
                    return (Math.floor(len / 2) * 11) + (len % 2 ? 22 : 0) + 35;
                }
                return (11 * len) + 35;
            };
            const offsetXDots = Math.round((parseFloat(cfg.offsetX || 0)) * dotsPerMm);
            const offsetYDots = Math.round((parseFloat(cfg.offsetY || 0)) * dotsPerMm);
            const centerTextX = (originX, text) => Math.max(0, originX + Math.max(padX, Math.floor((colWidthDots - (String(text).length * charWidth)) / 2)) + offsetXDots);
            const resolveBarLayout = (originX, code) => {
                const rawModules = estimateBarcodeModules(code);
                const itemNarrowBar = ((rawModules * 2) <= (colWidthDots - 12)) ? 2 : 1;
                const barW = Math.min(colWidthDots - (padBarX * 2), rawModules * itemNarrowBar);
                const bx = Math.max(0, originX + Math.max(padBarX, Math.floor((colWidthDots - barW) / 2)) + offsetXDots);
                return { bx, itemNarrowBar };
            };

            const flatItems = [];
            for (const item of window.printQueueData) {
                const qty = Math.max(1, parseInt(item.qty || 1, 10));
                for (let i = 0; i < qty; i++) {
                    flatItems.push(item);
                }
            }

            let tspl = `SIZE ${totalWidthMm} mm, ${labelHeight} mm\nGAP ${gapY} mm, 0 mm\nDIRECTION 1\n`;
            for (let r = 0; r < flatItems.length; r += cols) {
                const rowItems = flatItems.slice(r, r + cols);
                tspl += `CLS\n`;
                for (let col = 0; col < rowItems.length; col++) {
                    const item = rowItems[col];
                    const colOriginX = col * (labelWidth + gapX) * dotsPerMm;
                    const isPromo = Boolean(item.has_event_discount && item.promo_price != null && parseInt(item.promo_price, 10) < parseInt(item.price || 0, 10));
                    const effectivePrice = isPromo ? parseInt(item.promo_price, 10) : parseInt(item.price || 0, 10);
                    const hasPrice = Boolean(cfg.showPrice && effectivePrice);
                    const showHeader = isPromo || cfg.showStore;
                    const rawBarcode = String(item.barcode || '').trim();
                    const rawSku = String(item.sku || '').trim();
                    const code = (rawBarcode || rawSku || '00000').replace(/"/g, "'");
                    const codeLines = [];
                    if (isPromo) {
                        if (cfg.showSku && rawSku !== '') codeLines.push(rawSku);
                        if (cfg.showCode && (rawBarcode !== '' ? rawBarcode !== (cfg.showSku ? rawSku : '') : !cfg.showSku)) codeLines.push(code);
                    } else {
                        if (cfg.showCode) codeLines.push(code);
                        if (cfg.showSku && rawSku !== '' && (!cfg.showCode || rawSku !== code)) codeLines.push(rawSku);
                    }
                    const totalContentH = (showHeader ? lineH : 0)
                        + (cfg.showName ? lineH : 0)
                        + barH
                        + ((codeLines.length > 0 || hasPrice) ? barGap : 0)
                        + (codeLines.length > 0 ? (codeLines.length * (hasPrice ? lineH : glyphH)) : 0)
                        + (hasPrice ? glyphH : 0);
                    let y = Math.max(2, Math.floor((colHeightDots - totalContentH) / 2));

                    if (showHeader) {
                        const st = sanitize(isPromo ? 'SALE' : cfg.storeName);
                        tspl += `TEXT ${centerTextX(colOriginX, st)},${Math.max(0, y + offsetYDots)},"${font}",0,1,1,"${st}"\n`;
                        y += lineH;
                    }
                    if (cfg.showName) {
                        const nm = sanitize(item.name);
                        tspl += `TEXT ${centerTextX(colOriginX, nm)},${Math.max(0, y + offsetYDots)},"${font}",0,1,1,"${nm}"\n`;
                        y += lineH;
                    }
                    const { bx, itemNarrowBar } = resolveBarLayout(colOriginX, code);
                    tspl += `BARCODE ${bx},${Math.max(0, y + offsetYDots)},"128",${barH},0,0,${itemNarrowBar},${itemNarrowBar},"${code}"\n`;
                    y += barH + barGap;
                    for (const line of codeLines) {
                        const cd = sanitize(line.replace(/"/g, "'"));
                        tspl += `TEXT ${centerTextX(colOriginX, cd)},${Math.max(0, y + offsetYDots)},"${font}",0,1,1,"${cd}"\n`;
                        y += lineH;
                    }
                    if (hasPrice) {
                        const priceText = sanitize(`Rp ${effectivePrice.toLocaleString('id-ID')}`);
                        tspl += `TEXT ${centerTextX(colOriginX, priceText)},${Math.max(0, y + offsetYDots)},"${font}",0,1,1,"${priceText}"\n`;
                    }
                }
                tspl += `PRINT 1,1\n`;
            }

            try {
                const res = await fetch(`${agentUrl}/api/print/barcode`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        printer: printer,
                        raw_commands: tspl,
                        title: 'Cetak Barcode POS'
                    })
                });
                const data = await res.json();
                if (res.ok && data.status === 'success') {
                    if (notice) notice.innerText = `✅ Berhasil dicetak langsung ke [${printer}]! Menutup halaman...`;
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
