@php
    $setting = \App\Models\ReceiptSetting::where('branch_id', $draft->branch?->id)->first();
    $categoryKey = in_array($format, ['bill', 'invoice', 'penawaran'], true) ? $format : 'bill';
    $defaultPaper = match ($categoryKey) {
        'bill' => '80mm',
        'invoice' => 'A5',
        default => 'A4',
    };
    $catCfg = $setting ? $setting->getCategoryConfig($categoryKey) : \App\Models\ReceiptSetting::defaultCategorySettings('80mm')[$categoryKey];
    $paperWidth = $catCfg['paper_width'] ?: $defaultPaper;
    $logoSize = (int) ($catCfg['logo_size'] ?? ($categoryKey === 'bill' ? 44 : ($categoryKey === 'invoice' ? 48 : 56)));
    $billMaxWidth = match ($paperWidth) {
        '58mm' => '54mm',
        'A5' => '136mm',
        'A4' => '186mm',
        'Letter' => '192mm',
        default => '74mm',
    };
    $billPageSize = match ($paperWidth) {
        '58mm' => '58mm auto',
        'A5' => 'A5 portrait',
        'A4' => 'A4 portrait',
        'Letter' => 'letter portrait',
        default => '80mm auto',
    };
    $billPageMargin = match ($paperWidth) {
        '58mm' => '1mm 1.5mm',
        'A5' => '8mm',
        'A4', 'Letter' => '10mm',
        default => '1mm 2mm',
    };
    $billFontSize = match ($paperWidth) {
        '58mm' => '10px',
        'A5' => '11.5px',
        'A4', 'Letter' => '12.5px',
        default => '11px',
    };
    $isBillThermal = in_array($paperWidth, ['58mm', '80mm'], true);
    $billPrintMaxWidth = match ($paperWidth) {
        '58mm' => '46mm',
        '80mm' => '70mm',
        default => '100%',
    };
    $invoicePageSize = match ($paperWidth) {
        'Letter' => 'letter portrait',
        'A4' => 'A4 portrait',
        default => 'A5 portrait',
    };
    $invoicePageMargin = $paperWidth === 'A5' ? '8mm' : '10mm';
    $invoiceContainerWidth = match ($paperWidth) {
        'Letter' => '215.9mm',
        'A4' => '210mm',
        default => '148mm',
    };
    $invoiceContainerMinHeight = match ($paperWidth) {
        'Letter' => '279.4mm',
        'A4' => '297mm',
        default => '210mm',
    };
    $showLogo = (bool) ($catCfg['show_logo'] ?? true) && ! empty($draft->branch?->logo_path);
    $storeDisplayName = \App\Helpers\ReceiptFormatterHelper::resolveStoreDisplayName($setting, $catCfg, $draft->branch, $showLogo);
    $headerNote = $setting
        ? (filled($catCfg['header_text'] ?? null) ? $catCfg['header_text'] : null)
        : ($draft->branch?->receipt_header ?: null);
    $footerNote = $setting
        ? (filled($catCfg['footer_text'] ?? null) ? $catCfg['footer_text'] : 'Harap simpan lembar tagihan ini untuk kasir.')
        : ($draft->branch?->receipt_footer ?: 'Harap simpan lembar tagihan ini untuk kasir.');
    $invoiceFooterNotes = filled($catCfg['invoice_footer_notes'] ?? null) ? $catCfg['invoice_footer_notes'] : null;
    $showCashier = (bool) ($catCfg['show_cashier'] ?? true);
    $showCustomer = (bool) ($catCfg['show_customer'] ?? true);
    $showTaxDetails = (bool) ($catCfg['show_tax_details'] ?? true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        @if($format === 'penawaran')
            Penawaran Harga #{{ $draft->invoice_number }}
        @elseif($format === 'bill')
            Bill / Tagihan #{{ $draft->invoice_number }}
        @else
            Invoice #{{ $draft->invoice_number }}
        @endif
    </title>
    <style>
        /* Shared and Bill Styles */
        @if ($format === 'bill')
            @page {
                size: {{ $billPageSize }};
                margin: {{ $isBillThermal ? '0' : $billPageMargin }};
            }
            * { box-sizing: border-box; }
            body {
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                font-size: {{ $billFontSize }};
                line-height: 1.2;
                color: #0f172a;
                background: #fff;
                padding: 10px;
                width: 100%;
                max-width: {{ $billMaxWidth }};
                margin: 0 auto;
            }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .bold { font-weight: 700; }
            .semibold { font-weight: 600; }
            .muted { color: #475569; }
            .nowrap { white-space: nowrap; }
            .header { margin-bottom: 4px; }
            .store-name { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; }
            .divider { border-top: 1px dashed #0f172a; margin: 4px 0; }
            .double-divider { border-top: 1px dashed #0f172a; margin: 4px 0; }
            .grid { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
            .grid > :first-child { min-width: 0; overflow-wrap: anywhere; }
            .grid + .grid { margin-top: 1px; }
            .item-row { margin-bottom: 3px; }
            .footer { margin-top: 6px; text-align: center; font-size: 9.5px; line-height: 1.25; color: #334155; }
            .draft-banner { background-color: #0f172a; color: #fff; text-align: center; font-weight: 700; padding: 3px; margin-bottom: 4px; font-size: 10.5px; }
        @elseif ($format === 'invoice')
            /* Clean A5 Portrait invoice layout (paginated per page) */
            @page { size: {{ $invoicePageSize }}; margin: {{ $invoicePageMargin }}; }
            * { box-sizing: border-box; }
            body {
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                font-size: 10px;
                line-height: 1.35;
                color: #0f172a;
                background: #f1f5f9;
                margin: 0;
                padding: 16px;
            }
            .large-container {
                width: {{ $invoiceContainerWidth }};
                min-height: {{ $invoiceContainerMinHeight }};
                margin: 0 auto;
                background: #ffffff;
                padding: {{ $invoicePageMargin }};
                border: 1px solid #cbd5e1;
                box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
            }
            .large-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                border-bottom: 1.5px solid #0f172a;
                padding-bottom: 8px;
                margin-bottom: 10px;
            }
            .large-brand { flex: 1; min-width: 0; }
            .large-doc { text-align: right; flex-shrink: 0; }
            .large-badge {
                display: inline-block;
                padding: 2px 8px;
                border: 1.5px solid #0f172a;
                font-weight: 700;
                font-size: 9px;
                margin-top: 4px;
                border-radius: 3px;
                letter-spacing: 0.04em;
            }
            .large-badge-pending {
                border-color: #b45309;
                color: #b45309;
                background: #fffbeb;
            }
            .large-info {
                display: flex;
                justify-content: space-between;
                gap: 12px;
                margin-bottom: 8px;
                font-size: 9.5px;
            }
            table.large-table {
                width: 100%;
                table-layout: fixed;
                border-collapse: collapse;
                margin-bottom: 10px;
                font-size: 9px;
            }
            table.large-table thead { display: table-header-group; }
            table.large-table tbody tr { break-inside: avoid; page-break-inside: avoid; }
            table.large-table th {
                background: #f1f5f9;
                border: 1px solid #94a3b8;
                padding: 4px 5px;
                font-size: 8.5px;
                text-transform: uppercase;
                letter-spacing: 0.02em;
            }
            table.large-table td {
                border: 1px solid #cbd5e1;
                padding: 4px 5px;
                vertical-align: top;
                word-wrap: break-word;
                overflow-wrap: anywhere;
            }
            .invoice-closing {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .invoice-summary-wrap {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                margin-top: 6px;
            }
            .invoice-summary-table {
                width: 45%;
                max-width: 220px;
                border-collapse: collapse;
                font-size: 9.5px;
            }
            .invoice-summary-table td { padding: 2px 4px; }
            .invoice-summary-total td {
                border-top: 1.5px solid #0f172a;
                padding-top: 4px;
                font-size: 11.5px;
                font-weight: 700;
            }
            .invoice-notes {
                margin-top: 10px;
                padding: 6px 8px;
                border: 1px dashed #64748b;
                font-size: 9px;
                color: #334155;
            }
            .invoice-signatures {
                display: flex;
                justify-content: space-between;
                margin-top: 18px;
                padding: 0 24px;
                font-size: 9.5px;
            }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .bold { font-weight: bold; }
        @else
            /* Modern A4 styling */
            body {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                font-size: 13px;
                line-height: 1.5;
                color: #334155;
                background: #f8fafc;
                margin: 0;
                padding: 40px;
            }
            .page-container {
                max-width: 800px;
                margin: 0 auto;
                background: #ffffff;
                padding: 40px;
                border-radius: 16px;
                box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05), 0 2px 4px -2px rgb(0 0 0 / 0.05);
                border: 1px solid #e2e8f0;
            }
            .header-container {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                border-bottom: 2px solid #f1f5f9;
                padding-bottom: 24px;
                margin-bottom: 24px;
            }
            .store-info h1 {
                font-size: 24px;
                font-weight: 800;
                color: #1e293b;
                margin: 0 0 8px 0;
                letter-spacing: -0.025em;
            }
            .store-info p {
                margin: 2px 0;
                color: #64748b;
            }
            .document-title {
                text-align: right;
            }
            .document-title h2 {
                font-size: 20px;
                font-weight: 800;
                color: #3b82f6;
                margin: 0 0 8px 0;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }
            .document-title p {
                margin: 2px 0;
                color: #475569;
                font-weight: 600;
            }
            .details-container {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 24px;
                margin-bottom: 32px;
            }
            .details-box {
                background: #f8fafc;
                padding: 16px;
                border-radius: 12px;
                border: 1px solid #f1f5f9;
            }
            .details-box h3 {
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                color: #64748b;
                margin: 0 0 8px 0;
                font-weight: 700;
            }
            .details-box p {
                margin: 4px 0;
                color: #1e293b;
            }
            .details-box .val {
                font-weight: 600;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 32px;
            }
            th {
                background: #f8fafc;
                color: #475569;
                font-weight: 700;
                text-transform: uppercase;
                font-size: 11px;
                letter-spacing: 0.05em;
                padding: 12px 16px;
                text-align: left;
                border-bottom: 2px solid #e2e8f0;
            }
            td {
                padding: 16px;
                border-bottom: 1px solid #f1f5f9;
                color: #334155;
            }
            .item-name {
                font-weight: 600;
                color: #1e293b;
            }
            .item-desc {
                font-size: 11px;
                color: #64748b;
                margin-top: 4px;
            }
            .summary-container {
                display: flex;
                justify-content: flex-end;
                margin-bottom: 40px;
            }
            .summary-table {
                width: 320px;
                margin-bottom: 0;
            }
            .summary-table td {
                padding: 8px 0;
                border-bottom: 1px solid #f1f5f9;
            }
            .summary-table tr:last-child td {
                border-bottom: none;
                font-size: 16px;
                font-weight: 800;
                color: #1e293b;
                padding-top: 12px;
            }
            .signature-section {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 80px;
                margin-top: 60px;
                text-align: center;
            }
            .signature-box {
                border-top: 1px solid #cbd5e1;
                padding-top: 8px;
                width: 200px;
                margin: 0 auto;
                color: #64748b;
                font-weight: 600;
            }
            .watermark-banner {
                background-color: #fef2f2;
                border: 1px solid #fecaca;
                color: #dc2626;
                text-align: center;
                font-weight: 800;
                padding: 12px;
                border-radius: 12px;
                margin-bottom: 24px;
                font-size: 14px;
                letter-spacing: 0.05em;
                text-transform: uppercase;
            }
        @endif
        @media print {
            @if ($format === 'bill')
                html, body {
                    background: #ffffff;
                    width: 100%;
                    max-width: {{ $billPrintMaxWidth }};
                    margin: 0 auto;
                    padding: {{ $isBillThermal ? '1mm 2mm' : '0' }};
                    overflow-x: hidden;
                }
            @else
                html, body {
                    background: #ffffff;
                    width: 100%;
                    margin: 0;
                    padding: 0;
                }
            @endif
            .large-container {
                width: 100%;
                max-width: 100%;
                min-height: auto;
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .page-container {
                border: none;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    @php
        $pdfUrl = isset($sale) && $sale
            ? route('pos.receipt.pdf', ['sale' => $sale->id, 'format' => $format])
            : route('pos.receipt-draft.pdf', request()->only(['data', 'format']));
    @endphp
    <div class="no-print" style="margin-bottom: 20px; text-align: center; max-width: 800px; margin-left: auto; margin-right: auto; background: white; padding: 15px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);">
        @if ($format === 'invoice')
            <button type="button" id="btn-direct-print-invoice" onclick="directPrintInvoicePdf()" style="padding: 10px 20px; font-weight: bold; background: #059669; color: white; border: none; border-radius: 8px; cursor: pointer; margin-right: 12px; font-family: sans-serif;">&#9889; DIRECT PRINT VIA AGENT</button>
        @endif
        <button onclick="window.print()" style="padding: 10px 20px; font-weight: bold; background: #3b82f6; color: white; border: none; border-radius: 8px; cursor: pointer; transition: background 0.2s; font-family: sans-serif;">CETAK DOKUMEN</button>
        <a href="{{ $pdfUrl }}" style="display: inline-block; padding: 10px 20px; font-weight: bold; background: #dc2626; color: white; border: none; border-radius: 8px; cursor: pointer; margin-left: 12px; text-decoration: none; font-family: sans-serif;">SIMPAN PDF</a>
        <button onclick="window.close()" style="padding: 10px 20px; font-weight: bold; background: #edf2f7; color: #4a5568; border: none; border-radius: 8px; cursor: pointer; margin-left: 12px; font-family: sans-serif;">TUTUP HALAMAN</button>
    </div>
    @if ($format === 'invoice')
        <script src="{{ asset('js/receipt-escpos-raster.js') }}?v={{ filemtime(public_path('js/receipt-escpos-raster.js')) }}"></script>
        <script>
            async function directPrintInvoicePdf() {
                const btn = document.getElementById('btn-direct-print-invoice');
                const originalText = btn ? btn.textContent : '';
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Mengirim PDF...';
                }
                try {
                    const agentUrl = (localStorage.getItem('diego_pos_agent_url') || 'http://127.0.0.1:18920').replace(/\/+$/, '');
                    let targetPrinter = localStorage.getItem('diego_pos_invoice_printer');

                    const statusRes = await fetch(`${agentUrl}/api/status`, { signal: AbortSignal.timeout(1500) });
                    if (!statusRes.ok) {
                        throw new Error('Agent offline');
                    }

                    if (!targetPrinter) {
                        const pRes = await fetch(`${agentUrl}/api/printers`);
                        const pData = await pRes.json();
                        if (pData.status === 'success' && Array.isArray(pData.printers) && pData.printers.length > 0) {
                            const nonThermal = pData.printers.filter(p => !/pos|58|80|barcode|tsc|zebra|xprinter|ttp|bp-eco/i.test(p));
                            targetPrinter = nonThermal.find(p => /brother|canon|epson|hp|laser|deskjet|inkjet|office/i.test(p))
                                || nonThermal[0]
                                || '';
                            if (targetPrinter) {
                                localStorage.setItem('diego_pos_invoice_printer', targetPrinter);
                            }
                        }
                    }

                    if (!targetPrinter) {
                        throw new Error('Printer invoice belum dipilih');
                    }

                    const pdfRes = await fetch(@json($pdfUrl), { headers: { 'Accept': 'application/pdf' } });
                    if (!pdfRes.ok) {
                        throw new Error('Gagal mengunduh PDF invoice');
                    }

                    const paperSize = pdfRes.headers.get('X-Document-Paper-Size') || @json($paperWidth);
                    const buffer = await pdfRes.arrayBuffer();
                    const pdfBase64 = window.DiegoReceiptEscPos.arrayBufferToBase64(buffer);

                    const printRes = await fetch(`${agentUrl}/api/print/invoice`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            printer: targetPrinter,
                            pdf_base64: pdfBase64,
                            paper_size: paperSize,
                            title: @json('Invoice #' . ($draft->invoice_number ?? 'DOK')),
                        })
                    });

                    if (!printRes.ok) {
                        const errData = await printRes.json().catch(() => ({}));
                        throw new Error(errData.message || 'Gagal mengirim ke printer');
                    }

                    if (btn) btn.textContent = 'Terkirim ke ' + targetPrinter;
                    setTimeout(() => {
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = originalText;
                        }
                    }, 2000);
                    return;
                } catch (err) {
                    console.warn('Direct print invoice PDF fallback to window.print():', err);
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = originalText;
                    }
                    window.print();
                }
            }
        </script>
    @endif

    @if ($format === 'bill')
        @php
            $isPersistedSale = isset($sale) && $sale !== null;
        @endphp
        <!-- Bill layout (same as old bill) -->
        <div class="draft-banner">
            {{ $isPersistedSale ? 'TAGIHAN / BILL' : 'DRAFT TAGIHAN' }}
        </div>

        <div class="header text-center">
            @if ($showLogo)
                <div style="margin: 0; padding: 0; line-height: 0;">
                    <img src="{{ \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoUrl($draft->branch->logo_path) }}" alt="Logo" style="display: block; margin: 0 auto 2px auto; max-height: {{ $logoSize }}px; max-width: 100%; object-fit: contain;">
                </div>
            @endif
            @if (filled($storeDisplayName))
                <div class="store-name">{{ $storeDisplayName }}</div>
            @endif
            @if (! empty($headerNote))
                <div style="font-size: 9.5px; font-style: italic; margin-bottom: 2px;">{!! nl2br(e($headerNote)) !!}</div>
            @endif
            @if (! empty($draft->branch?->address))
                <div style="font-size: 9.5px;">{{ $draft->branch->address }}</div>
            @endif
            @if (! empty($draft->branch?->phone))
                <span style="font-size: 9.5px;">Telp: {{ $draft->branch->phone }}</span>
            @endif
        </div>

        <div class="double-divider"></div>

        <div class="grid">
            <span>No. Ref:</span>
            <span class="bold">{{ $draft->invoice_number }}</span>
        </div>
        <div class="grid">
            <span>Tanggal:</span>
            <span>{{ $draft->created_at->format('d/m/Y H:i') }}</span>
        </div>
        @if ($showCashier)
            <div class="grid">
                <span>Kasir:</span>
                <span>{{ $draft->cashier_name ?? $draft->salesRep->name }}</span>
            </div>
        @endif
        @php
            $billCustomerName = trim((string) ($draft->customer_name ?? ''));
            $isBillWalkIn = $billCustomerName === '' || strcasecmp($billCustomerName, 'Umum / Walk-in') === 0 || strcasecmp($billCustomerName, 'Umum') === 0;
        @endphp
        @if ($showCustomer && ! $isBillWalkIn)
            <div class="grid">
                <span>Pelanggan:</span>
                <span>{{ $billCustomerName }}</span>
            </div>
        @endif

        <div class="divider"></div>
        @php
            $totalItemsQtyBill = 0;
            $totalItemDiscountBill = 0;
        @endphp
        @foreach ($draft->items as $item)
            @php
                $totalItemsQtyBill += $item->quantity;
                $totalItemDiscountBill += (int) ($item->discount_amount ?? 0);
            @endphp
            <div class="item-row">
                <div>{{ $item->variant->product->name }} {{ $item->variant->name ? '('.$item->variant->name.')' : '' }}</div>
                <div class="grid">
                    <span class="nowrap">{{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span class="nowrap semibold">Rp {{ number_format($item->total_price, 0, ',', '.') }}</span>
                </div>
                @if ($item->discount_amount > 0)
                    <div class="grid text-right" style="font-size: 9.5px; color: #555;">
                        <span>(Diskon Item)</span>
                        <span>-Rp {{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if (filled(trim((string) ($item->notes ?? ''))))
                    <div style="font-size: 9.5px; font-style: italic; color: #555; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; margin-top: 1px;">
                        Catatan: {{ trim((string) $item->notes) }}
                    </div>
                @endif
            </div>
        @endforeach

        <div class="divider"></div>
        @php
            $billHasGlobalDisc = (int) ($draft->discount_amount ?? 0) > 0;
            $billHasTax = $showTaxDetails && (int) ($draft->tax_amount ?? 0) > 0;
            $billTotalSavings = $totalItemDiscountBill + (int) ($draft->discount_amount ?? 0);
        @endphp
        <div class="grid">
            <span>Subtotal:</span>
            <span class="nowrap">Rp {{ number_format($draft->subtotal, 0, ',', '.') }}</span>
        </div>
        @if ($billHasGlobalDisc)
            <div class="grid">
                <span>Diskon:</span>
                <span>-Rp {{ number_format($draft->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ($billHasTax)
            <div class="grid">
                <span>PPN (11%):</span>
                <span>Rp {{ number_format($draft->tax_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="grid bold" style="font-size: 12.5px; margin-top: 2px;">
            <span>Total Akhir:</span>
            <span>Rp {{ number_format($draft->grand_total, 0, ',', '.') }}</span>
        </div>
        <div class="grid" style="font-size: 9.5px;">
            <span>Total Qty Barang:</span>
            <span class="bold">{{ $totalItemsQtyBill }} Item</span>
        </div>
        @if ($billTotalSavings > 0)
            <div class="grid" style="font-size: 9.5px;">
                <span>Anda Hemat:</span>
                <span class="nowrap">Rp {{ number_format($billTotalSavings, 0, ',', '.') }}</span>
            </div>
        @endif

        @if (! $isPersistedSale)
            <div class="divider"></div>
            <div class="grid text-center bold" style="justify-content: center; font-size: 9.5px; border: 1px solid #000; padding: 3px;">
                BUKAN BUKTI PEMBAYARAN RESMI
            </div>
        @endif

        <div class="footer">
            {!! nl2br(e($footerNote)) !!}
            @if (! empty($invoiceFooterNotes))
                <div style="margin-top: 4px; padding-top: 4px; border-top: 1px dashed #000;">
                    {!! nl2br(e($invoiceFooterNotes)) !!}
                </div>
            @endif
        </div>
    @elseif ($format === 'invoice')
        <div class="large-container">
            <div class="large-header">
                <div class="large-brand">
                    @if ($showLogo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($draft->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 140px; object-fit: contain; margin-bottom: 3px;"><br>
                    @endif
                    @if (filled($storeDisplayName))
                        <div class="bold" style="font-size: 14px; text-transform: uppercase;">{{ $storeDisplayName }}</div>
                    @endif
                    @if (! empty($headerNote))
                        <div style="font-size: 9px; font-style: italic; color: #475569; margin-top: 1px;">{!! nl2br(e($headerNote)) !!}</div>
                    @endif
                    @if (! empty($draft->branch?->address))
                        <div style="font-size: 9px; color: #475569; margin-top: 1px;">{{ $draft->branch->address }}</div>
                    @endif
                    @if (! empty($draft->branch?->phone))
                        <div style="font-size: 9px; color: #475569;">Telp: {{ $draft->branch->phone }}</div>
                    @endif
                </div>
                <div class="large-doc">
                    <h2 style="margin: 0; font-size: 16px; text-transform: uppercase; letter-spacing: 0.04em;">INVOICE</h2>
                    <div style="font-size: 9.5px; margin-top: 2px;"><span class="bold">No. Ref:</span> {{ $draft->invoice_number }}</div>
                    <div style="font-size: 9px; color: #475569;"><span class="bold">Tanggal:</span> {{ $draft->created_at->format('d/m/Y H:i') }}</div>
                    @if (isset($sale) && $sale?->status === 'pending')
                        <div class="large-badge large-badge-pending">BELUM LUNAS</div>
                    @else
                        <div class="large-badge">LUNAS / PAID</div>
                    @endif
                </div>
            </div>

            @if ($showCashier || $showCustomer)
                <div class="large-info">
                    <div>
                        @if ($showCashier)
                            <div><span class="bold">Kasir:</span> {{ $draft->cashier_name ?? $draft->salesRep->name }}</div>
                        @endif
                    </div>
                    <div class="text-right">
                        @if ($showCustomer)
                            <div><span class="bold">Pelanggan:</span> {{ $draft->customer_name }}</div>
                        @endif
                    </div>
                </div>
            @endif

            <table class="large-table">
                <thead>
                    <tr>
                        <th style="width: 6%;" class="text-center">No.</th>
                        <th style="width: 40%;">Deskripsi Produk</th>
                        <th style="width: 8%;" class="text-center">Qty</th>
                        <th style="width: 16%;" class="text-right">Harga</th>
                        <th style="width: 14%;" class="text-right">Diskon</th>
                        <th style="width: 16%;" class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalItemsQtyInvoice = 0; @endphp
                    @foreach ($draft->items as $idx => $item)
                        @php $totalItemsQtyInvoice += $item->quantity; @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                {{ $item->variant->product->name }}
                                @if ($item->variant->name)
                                    ({{ $item->variant->name }})
                                @endif
                                @if (filled(trim((string) ($item->notes ?? ''))))
                                    <div style="font-size: 8.5px; font-style: italic; color: #475569; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; margin-top: 1px;">
                                        Catatan: {{ trim((string) $item->notes) }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-right" style="white-space: nowrap;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="text-right" style="white-space: nowrap;">
                                @if ($item->discount_amount > 0)
                                    -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-right bold" style="white-space: nowrap;">Rp {{ number_format($item->total_price, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="invoice-closing">
                <div class="invoice-summary-wrap">
                    <div style="font-size: 9.5px;">
                        <div class="bold">Total Qty Barang: {{ $totalItemsQtyInvoice }} Item</div>
                        @if (! empty($draft->payment_method))
                            <div style="color: #475569; margin-top: 2px;">Pembayaran: <strong>{{ $draft->payment_method }}</strong></div>
                        @endif
                    </div>
                    <table class="invoice-summary-table">
                        <tr>
                            <td>Subtotal</td>
                            <td class="text-right bold" style="white-space: nowrap;">Rp {{ number_format($draft->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if ($draft->discount_amount > 0)
                            <tr>
                                <td>Diskon Global</td>
                                <td class="text-right bold" style="white-space: nowrap;">-Rp {{ number_format($draft->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if ($showTaxDetails && $draft->tax_amount > 0)
                            <tr>
                                <td>PPN (11%)</td>
                                <td class="text-right bold" style="white-space: nowrap;">Rp {{ number_format($draft->tax_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr class="invoice-summary-total">
                            <td>Total Akhir</td>
                            <td class="text-right" style="white-space: nowrap;">Rp {{ number_format($draft->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>

                @if (! empty($invoiceFooterNotes) || ! empty($footerNote))
                    <div class="invoice-notes">
                        @if (! empty($invoiceFooterNotes))
                            <div class="bold" style="margin-bottom: 2px;">Catatan Pembayaran / Invoice:</div>
                            <div>{!! nl2br(e($invoiceFooterNotes)) !!}</div>
                        @endif
                        @if (! empty($footerNote))
                            <div style="margin-top: {{ ! empty($invoiceFooterNotes) ? '4px' : '0' }}; font-style: italic;">{!! nl2br(e($footerNote)) !!}</div>
                        @endif
                    </div>
                @endif

                <div class="invoice-signatures">
                    <div class="text-center">
                        <div style="margin-bottom: 36px;">Penerima</div>
                        <div style="border-bottom: 1px solid #0f172a; width: 120px;"></div>
                    </div>
                    <div class="text-center">
                        <div style="margin-bottom: 36px;">Hormat Kami</div>
                        <div style="border-bottom: 1px solid #0f172a; width: 120px;"></div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Modern A4 layout for Penawaran and Tagihan -->
        <div class="page-container">
            
            @if($format === 'penawaran')
                <div class="watermark-banner">
                    DOKUMEN PENAWARAN HARGA
                </div>
            @endif

            <div class="header-container">
                <div class="store-info">
                    @if ($showLogo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($draft->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; margin-bottom: 8px;">
                    @endif
                    @if (filled($storeDisplayName))
                        <h1>{{ $storeDisplayName }}</h1>
                    @endif
                    @if (! empty($headerNote))
                        <p style="font-style: italic;">{!! nl2br(e($headerNote)) !!}</p>
                    @endif
                    @if (! empty($draft->branch?->address))
                        <p>{{ $draft->branch->address }}</p>
                    @endif
                    @if (! empty($draft->branch?->phone))
                        <p>Telepon: {{ $draft->branch->phone }}</p>
                    @endif
                </div>
                <div class="document-title">
                    <h2>
                        @if($format === 'penawaran')
                            PENAWARAN HARGA
                        @elseif($format === 'tagihan')
                            DRAFT INVOICE
                        @else
                            INVOICE
                        @endif
                    </h2>
                    <p>No. Ref: <span style="font-family: monospace;">{{ $draft->invoice_number }}</span></p>
                    <p>Tanggal: {{ $draft->created_at->format('d F Y H:i') }}</p>
                </div>
            </div>

            @if ($showCashier || $showCustomer)
                <div class="details-container">
                    @if ($showCashier)
                        <div class="details-box">
                            <h3>Disiapkan Oleh</h3>
                            <p class="val">{{ $draft->salesRep->name }}</p>
                            <p>Staff Penjualan / Kasir</p>
                            <p>Cabang: {{ $draft->branch->name }}</p>
                        </div>
                    @endif
                    @if ($showCustomer)
                        <div class="details-box">
                            <h3>Ditujukan Kepada</h3>
                            <p class="val">{{ $draft->customer_name }}</p>
                            <p>Pelanggan</p>
                        </div>
                    @endif
                </div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">No.</th>
                        <th>Deskripsi Produk</th>
                        <th style="width: 80px; text-align: center;">Jumlah</th>
                        <th style="width: 120px; text-align: right;">Harga Satuan</th>
                        <th style="width: 100px; text-align: right;">Diskon</th>
                        <th style="width: 140px; text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalItemsQtyModern = 0; @endphp
                    @foreach ($draft->items as $idx => $item)
                        @php $totalItemsQtyModern += $item->quantity; @endphp
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td>
                                <div class="item-name">{{ $item->variant->product->name }}</div>
                                @if ($item->variant->name)
                                    <div class="item-desc">Varian: {{ $item->variant->name }}</div>
                                @endif
                                @if (filled(trim((string) ($item->notes ?? ''))))
                                    <div class="item-desc" style="font-style: italic; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; margin-top: 2px;">
                                        Catatan: {{ trim((string) $item->notes) }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: center;">{{ $item->quantity }}</td>
                            <td style="text-align: right;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td style="text-align: right; color: #dc2626;">
                                @if ($item->discount_amount > 0)
                                    -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td style="text-align: right;" class="bold">Rp {{ number_format($item->total_price, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="summary-container" style="justify-content: space-between; align-items: flex-end;">
                <div>
                    <div style="font-weight: 600; color: #475569; margin-bottom: 8px;">Total Qty Barang:</div>
                    <div style="font-size: 18px; font-weight: 800; color: #1e293b;">{{ $totalItemsQtyModern }} Item</div>
                </div>
                <table class="summary-table">
                    <tbody>
                        <tr>
                            <td style="color: #64748b;">Subtotal</td>
                            <td style="text-align: right; font-weight: 600;">Rp {{ number_format($draft->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if ($draft->discount_amount > 0)
                            <tr>
                                <td style="color: #64748b;">Diskon Global</td>
                                <td style="text-align: right; font-weight: 600; color: #dc2626;">-Rp {{ number_format($draft->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if ($showTaxDetails && $draft->tax_amount > 0)
                        <tr>
                            <td style="color: #64748b;">PPN (11%)</td>
                            <td style="text-align: right; font-weight: 600;">Rp {{ number_format($draft->tax_amount, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td>Total Akhir</td>
                            <td style="text-align: right;">Rp {{ number_format($draft->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if (! empty($invoiceFooterNotes) || ! empty($footerNote))
                <div style="margin-top: 24px; padding: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 12px; color: #475569;">
                    @if (! empty($invoiceFooterNotes))
                        <div style="font-weight: 700; color: #1e293b; margin-bottom: 4px;">Catatan Pembayaran / Tagihan</div>
                        <div>{!! nl2br(e($invoiceFooterNotes)) !!}</div>
                    @endif
                    @if (! empty($footerNote))
                        <div style="margin-top: 8px; font-style: italic; color: #64748b;">{!! nl2br(e($footerNote)) !!}</div>
                    @endif
                </div>
            @endif

        </div>
    @endif


</body>
</html>
