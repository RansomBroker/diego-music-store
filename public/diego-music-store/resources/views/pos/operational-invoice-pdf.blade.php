@php
    $cfg = $catCfg ?? ($setting ? $setting->getCategoryConfig('invoice') : \App\Models\ReceiptSetting::defaultCategorySettings('A4')['invoice']);
    $storeDisplayName = filled($cfg['store_display_name'] ?? null)
        ? $cfg['store_display_name']
        : ($sale->branch?->store_name ?: ($sale->branch?->name ?: 'Diego Music Store'));
    $headerNote = $setting
        ? (filled($cfg['header_text'] ?? null) ? $cfg['header_text'] : null)
        : ($sale->branch?->receipt_header ?: null);
    $footerNote = $setting
        ? (filled($cfg['footer_text'] ?? null) ? $cfg['footer_text'] : 'Dokumen ini merupakan bukti pengeluaran stok operasional.')
        : ($sale->branch?->receipt_footer ?: 'Dokumen ini merupakan bukti pengeluaran stok operasional.');
    $logoFullPath = (! empty($sale->branch?->logo_path))
        ? storage_path('app/public/' . ltrim((string) $sale->branch->logo_path, '/'))
        : null;
    $showLogo = (bool) ($cfg['show_logo'] ?? true) && $logoFullPath && is_file($logoFullPath);
    $logoSize = (int) ($cfg['logo_size'] ?? 52);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? \App\Models\OperationalType::DEFAULT_DOCUMENT_TITLE }} #{{ $sale->invoice_number }}</title>
    <style>
        @page { margin: 24px 28px; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            background: #fff;
            line-height: 1.4;
        }
        table { width: 100%; border-collapse: collapse; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .muted { color: #64748b; font-size: 9.5px; }
        .badge {
            display: inline-block;
            background: #f3e8ff;
            color: #6b21a8;
            border: 1px solid #d8b4fe;
            padding: 3px 8px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .doc-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            font-size: 9.5px;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
        }
        .doc-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <table style="border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px;">
        <tr>
            <td style="vertical-align: top;">
                @if ($showLogo)
                    <img src="{{ $logoFullPath }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 120px; margin-bottom: 4px;" />
                @endif
                <div style="font-size: 15px; font-weight: bold; text-transform: uppercase;">{{ $storeDisplayName }}</div>
                @if ($sale->branch?->address)
                    <div class="muted">{{ $sale->branch->address }}</div>
                @endif
                @if ($sale->branch?->phone)
                    <div class="muted">Telp: {{ $sale->branch->phone }}</div>
                @endif
                @if ($headerNote)
                    <div class="muted">{{ $headerNote }}</div>
                @endif
            </td>
            <td style="vertical-align: top; text-align: right; width: 240px;">
                <span class="badge">{{ strtoupper($documentTitle ?? \App\Models\OperationalType::DEFAULT_DOCUMENT_TITLE) }}</span>
                <div style="font-size: 13px; font-weight: bold; margin-top: 5px;">{{ $sale->invoice_number }}</div>
                <div class="muted">Tanggal: {{ $sale->invoice_date?->format('d/m/Y') ?? now()->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <table style="margin-bottom: 14px; font-size: 10px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div><strong>Cabang:</strong> {{ $sale->branch?->name ?? '-' }}</div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div><strong>Petugas / Kasir:</strong> {{ $sale->creator?->name ?? '-' }}</div>
                <div><strong>Penerima / Ket.:</strong> {{ $sale->operational_recipient ?: ($sale->customer?->name ?? 'Internal / Operasional') }}</div>
            </td>
        </tr>
        @if ($sale->operational_purpose)
            <tr>
                <td colspan="2" style="padding-top: 4px;"><strong>Tujuan:</strong> {{ $sale->operational_purpose }}</td>
            </tr>
        @endif
        @if ($sale->notes)
            <tr>
                <td colspan="2" style="padding-top: 4px;"><strong>Catatan:</strong> {{ $sale->notes }}</td>
            </tr>
        @endif
    </table>

    <table class="doc-table">
        <thead>
            <tr>
                <th style="width: 28px;" class="text-center">No</th>
                <th style="width: 90px;">Kode / SKU</th>
                <th>Nama Barang</th>
                <th style="width: 105px;">Tujuan</th>
                <th style="width: 40px;" class="text-center">Qty</th>
                <th style="width: 95px;" class="text-right">Harga Jual</th>
                <th style="width: 105px;" class="text-right">Nilai Nominal</th>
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
                            <div class="muted">{{ $item->notes }}</div>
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

    <table style="margin-top: 12px;">
        <tr>
            <td></td>
            <td style="width: 280px; border: 1px solid #d8b4fe; background: #faf5ff; padding: 8px 10px;">
                <table style="font-size: 10px;">
                    <tr>
                        <td>Total Item Operasional</td>
                        <td class="text-right"><strong>{{ $items->sum('quantity') }} pcs</strong></td>
                    </tr>
                    <tr>
                        <td>Tagihan Kasir (Non-Omzet)</td>
                        <td class="text-right"><strong>Rp 0</strong></td>
                    </tr>
                    <tr>
                        <td style="border-top: 1px solid #d8b4fe; padding-top: 5px; font-weight: bold; color: #581c87;">Total Nilai Nominal Harga Jual</td>
                        <td class="text-right" style="border-top: 1px solid #d8b4fe; padding-top: 5px; font-weight: bold; color: #581c87;">Rp {{ number_format($nominalTotal, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table style="margin-top: 34px; text-align: center; font-size: 10px;">
        <tr>
            <td style="width: 33%;">
                Dibuat Oleh,<br><br><br><br>
                <span style="border-top: 1px solid #334155; display: inline-block; min-width: 120px; padding-top: 3px; font-weight: bold;">{{ $sale->creator?->name ?? 'Petugas' }}</span>
            </td>
            <td style="width: 33%;">
                Penerima,<br><br><br><br>
                <span style="border-top: 1px solid #334155; display: inline-block; min-width: 120px; padding-top: 3px; font-weight: bold;">( ...................... )</span>
            </td>
            <td style="width: 33%;">
                Disetujui Oleh,<br><br><br><br>
                <span style="border-top: 1px solid #334155; display: inline-block; min-width: 120px; padding-top: 3px; font-weight: bold;">Owner / Manager</span>
            </td>
        </tr>
    </table>

    <div style="margin-top: 20px; text-align: center; font-size: 9px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 8px;">
        {{ $footerNote }}
    </div>
</body>
</html>

