@php
    $cfg = $catCfg ?? ($setting ? $setting->getCategoryConfig('invoice') : \App\Models\ReceiptSetting::defaultCategorySettings('A5')['invoice']);
    $paperWidth = $cfg['paper_width'] ?? 'A5';
    $opPageSize = match ($paperWidth) {
        'Letter' => 'letter portrait',
        'A4' => 'A4 portrait',
        default => 'A5 portrait',
    };
    $opPageMargin = $paperWidth === 'A5' ? '8mm' : '12mm';
    $opSheetMaxWidth = $paperWidth === 'A5' ? '148mm' : '820px';
    $showLogo = (bool) ($cfg['show_logo'] ?? true) && ! empty($sale->branch?->logo_path);
    $storeDisplayName = \App\Helpers\ReceiptFormatterHelper::resolveStoreDisplayName($setting ?? null, $cfg, $sale->branch, $showLogo);
    $headerNote = $setting
        ? (filled($cfg['header_text'] ?? null) ? $cfg['header_text'] : null)
        : ($sale->branch?->receipt_header ?: null);
    $footerNote = $setting
        ? (filled($cfg['footer_text'] ?? null) ? $cfg['footer_text'] : 'Dokumen ini merupakan bukti pengeluaran stok operasional.')
        : ($sale->branch?->receipt_footer ?: 'Dokumen ini merupakan bukti pengeluaran stok operasional.');
    $logoSize = (int) ($cfg['logo_size'] ?? 48);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $documentTitle ?? \App\Models\OperationalType::DEFAULT_DOCUMENT_TITLE }} #{{ $sale->invoice_number }}</title>
    <style>
        @page { size: {{ $opPageSize }}; margin: {{ $opPageMargin }}; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: {{ $paperWidth === 'A5' ? '10px' : '12px' }};
            color: #0f172a;
            background: #f8fafc;
            margin: 0;
            padding: 18px;
        }
        .sheet {
            max-width: {{ $opSheetMaxWidth }};
            margin: 0 auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: {{ $paperWidth === 'A5' ? '14px 16px' : '28px 32px' }};
        }
        thead { display: table-header-group; }
        tbody tr, .summary-box, .signatures { page-break-inside: avoid; break-inside: avoid; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .store-title { font-size: 18px; font-weight: 800; text-transform: uppercase; margin: 0; }
        .muted { color: #475569; font-size: 11px; margin-top: 3px; }
        .doc-badge {
            display: inline-block;
            background: #f3e8ff;
            color: #6b21a8;
            border: 1px solid #d8b4fe;
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 24px;
            margin-bottom: 18px;
            font-size: 12px;
        }
        .meta-row strong { display: inline-block; width: 130px; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; font-size: 11.5px; }
        th { background: #f1f5f9; text-align: left; font-weight: 700; text-transform: uppercase; font-size: 10.5px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .summary-box {
            margin-top: 14px;
            margin-left: auto;
            width: 340px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            background: #faf5ff;
        }
        .summary-line { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px; }
        .summary-total { font-size: 14px; font-weight: 800; color: #581c87; border-top: 1px solid #d8b4fe; padding-top: 6px; margin-top: 6px; }
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
            margin-top: 42px;
            text-align: center;
            font-size: 11px;
        }
        .sig-space { height: 60px; }
        .sig-line { border-top: 1px solid #334155; padding-top: 4px; font-weight: 700; }
        .footer { margin-top: 24px; text-align: center; font-size: 10.5px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 10px; }
        .print-bar {
            max-width: 820px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #0f172a;
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-pdf { background: #6b21a8; border-color: #6b21a8; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; border-radius: 0; padding: 0; max-width: 100%; }
            .print-bar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="print-bar">
        <a href="{{ route('pos.receipt.operational.pdf', $sale) }}" class="btn btn-pdf">Download PDF</a>
        <button type="button" class="btn" onclick="window.print()">Cetak Dokumen</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div style="display: flex; gap: 12px; align-items: center;">
                @if ($showLogo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($sale->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 120px; object-fit: contain;" />
                @endif
                <div>
                    @if (filled($storeDisplayName))
                        <h1 class="store-title">{{ $storeDisplayName }}</h1>
                    @endif
                    @if ($sale->branch?->address)
                        <div class="muted">{{ $sale->branch->address }}</div>
                    @endif
                    @if ($sale->branch?->phone)
                        <div class="muted">Telp: {{ $sale->branch->phone }}</div>
                    @endif
                    @if ($headerNote)
                        <div class="muted">{{ $headerNote }}</div>
                    @endif
                </div>
            </div>
            <div style="text-align: right;">
                <span class="doc-badge">{{ strtoupper($documentTitle ?? \App\Models\OperationalType::DEFAULT_DOCUMENT_TITLE) }}</span>
                <div style="font-size: 14px; font-weight: 800; margin-top: 6px;">{{ $sale->invoice_number }}</div>
                <div class="muted">Tanggal: {{ $sale->invoice_date?->format('d/m/Y') ?? now()->format('d/m/Y') }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-row"><strong>Cabang:</strong> {{ $sale->branch?->name ?? '-' }}</div>
            <div class="meta-row"><strong>Petugas / Kasir:</strong> {{ $sale->creator?->name ?? '-' }}</div>
            <div class="meta-row"><strong>Penerima / Ket.:</strong> {{ $sale->operational_recipient ?: ($sale->customer?->name ?? 'Internal / Operasional') }}</div>
            @if ($sale->operational_purpose)
                <div class="meta-row" style="grid-column: 1 / -1;"><strong>Tujuan:</strong> {{ $sale->operational_purpose }}</div>
            @endif
            @if ($sale->notes)
                <div class="meta-row" style="grid-column: 1 / -1;"><strong>Catatan:</strong> {{ $sale->notes }}</div>
            @endif
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 36px;" class="text-center">No</th>
                    <th style="width: 110px;">Kode / SKU</th>
                    <th>Nama Barang</th>
                    <th style="width: 130px;">Tujuan</th>
                    <th style="width: 55px;" class="text-center">Qty</th>
                    <th style="width: 120px;" class="text-right">Harga Jual</th>
                    <th style="width: 130px;" class="text-right">Nilai Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $idx => $item)
                    @php
                        $productName = $item->variant?->product?->name ?? 'Barang';
                        if ($item->variant && ! empty($item->variant->name)) {
                            $productName .= ' (' . $item->variant->name . ')';
                        }
                        $nominal = (int) $item->unit_price * (int) $item->quantity;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item->variant?->sku ?? '-' }}</td>
                        <td>
                            <strong>{{ $productName }}</strong>
                            @if ($item->notes)
                                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">{{ $item->notes }}</div>
                            @endif
                        </td>
                        <td>{{ $item->operational_type_label }}</td>
                        <td class="text-center"><strong>{{ $item->quantity }}</strong></td>
                        <td class="text-right">Rp {{ number_format((int) $item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-right"><strong>Rp {{ number_format($nominal, 0, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-box">
            <div class="summary-line">
                <span>Total Item Operasional</span>
                <strong>{{ $items->sum('quantity') }} pcs</strong>
            </div>
            <div class="summary-line">
                <span>Tagihan Kasir (Non-Omzet)</span>
                <strong>Rp 0</strong>
            </div>
            <div class="summary-line summary-total">
                <span>Total Nilai Nominal Harga Jual</span>
                <span>Rp {{ number_format($nominalTotal, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="signatures">
            <div>
                <div>Dibuat Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $sale->creator?->name ?? 'Petugas' }}</div>
            </div>
            <div>
                <div>Penerima,</div>
                <div class="sig-space"></div>
                <div class="sig-line">( ......................... )</div>
            </div>
            <div>
                <div>Disetujui Oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-line">Owner / Manager</div>
            </div>
        </div>

        <div class="footer">
            {{ $footerNote }}
        </div>
    </div>
</body>
</html>

