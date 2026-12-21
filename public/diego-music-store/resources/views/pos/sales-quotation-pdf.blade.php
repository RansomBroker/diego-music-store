@php
    $isThermal = in_array($paperWidth, ['58mm', '80mm'], true);
    $marginCss = match ($paperWidth) {
        '58mm' => '4mm',
        '80mm' => '6mm',
        'A5' => '10mm',
        default => '14mm',
    };
    $baseFontSize = match ($paperWidth) {
        '58mm' => '9px',
        '80mm' => '10px',
        'A5' => '11px',
        default => '12px',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penawaran Harga {{ $quotation->quotation_number }}</title>
    <style>
        @page {
            margin: {{ $marginCss }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: {{ $baseFontSize }};
            line-height: 1.45;
            color: #334155;
            margin: 0;
            padding: 0;
        }
        .header-table, .meta-table, .items-table, .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .master-banner {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            text-align: center;
            font-weight: bold;
            padding: {{ $isThermal ? '5px 4px' : '8px 10px' }};
            border-radius: 8px;
            letter-spacing: 0.6px;
            font-size: {{ $isThermal ? '10px' : '11.5px' }};
            margin-bottom: {{ $isThermal ? '10px' : '16px' }};
        }
        .store-title {
            font-size: {{ $isThermal ? '13px' : '18px' }};
            font-weight: bold;
            color: #1e293b;
            margin: 0 0 2px 0;
        }
        .doc-title {
            font-size: {{ $isThermal ? '11.5px' : '15px' }};
            font-weight: bold;
            color: #2563eb;
            letter-spacing: 0.4px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .divider {
            border-top: 1px solid #e2e8f0;
            margin: 12px 0;
        }
        .dashed-divider {
            border-top: 1px dashed #64748b;
            margin: 8px 0;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 10px 12px;
        }
        .info-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #94a3b8;
            margin-bottom: 3px;
        }
        .items-table th {
            background: #f8fafc;
            color: #64748b;
            font-weight: bold;
            border-bottom: 1.5px solid #e2e8f0;
            padding: 7px 8px;
            text-align: left;
            font-size: {{ $isThermal ? '8.5px' : '10.5px' }};
        }
        .items-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            color: #1e293b;
        }
        .footer-card {
            margin-top: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: {{ $isThermal ? '8.5px' : '10.5px' }};
        }
    </style>
</head>
<body>
    <div class="master-banner">DOKUMEN PENAWARAN HARGA</div>

    @if ($isThermal)
        <div class="text-center">
            @if ($showLogo)
                <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; margin-bottom: 4px;">
            @endif
            <div class="store-title">{{ $storeDisplayName }}</div>
            @if (! empty($headerNote))
                <div class="muted" style="font-style: italic;">{!! nl2br(e($headerNote)) !!}</div>
            @endif
            @if ($branch?->name)
                <div class="bold">{{ $branch->name }}</div>
            @endif
            @if ($branch?->address)
                <div>{{ $branch->address }}</div>
            @endif
            @if ($branch?->phone)
                <div>Telp: {{ $branch->phone }}</div>
            @endif
        </div>

        <div class="dashed-divider"></div>
        <div class="text-center bold">PENAWARAN HARGA</div>
        <div class="text-center">{{ $quotation->quotation_number }}</div>
        <div class="text-center muted">
            {{ $quotation->quotation_date?->format('d M Y') ?? '-' }}
            @if ($quotation->valid_until)
                | s/d {{ $quotation->valid_until->format('d M Y') }}
            @endif
        </div>

        @if ($showCashier || $showCustomer)
            <div class="dashed-divider"></div>
            @if ($showCashier)
                <div><span class="muted">Disiapkan Oleh:</span> {{ $quotation->createdBy?->name ?? '-' }}</div>
            @endif
            @if ($showCustomer)
                <div><span class="muted">Ditujukan Kepada:</span> <span class="bold">{{ $quotation->display_customer_name }}</span></div>
            @endif
        @endif

        <div class="dashed-divider"></div>
        @foreach ($quotation->items as $item)
            @php
                $vName = $item->productVariant?->product?->name ?? 'Produk';
                $variantLabel = ($item->productVariant?->name && $item->productVariant?->name !== 'Default') ? " ({$item->productVariant->name})" : '';
            @endphp
            <div style="margin-bottom: 5px;">
                <div class="bold">{{ $vName }}{{ $variantLabel }}</div>
                <table class="header-table">
                    <tr>
                        <td>{{ $item->quantity }} x Rp {{ number_format($item->price, 0, ',', '.') }}
                            @if ($item->discount_amount > 0)
                                <span class="muted">(Disc -Rp {{ number_format($item->discount_amount, 0, ',', '.') }})</span>
                            @endif
                        </td>
                        <td class="text-right bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        @endforeach

        <div class="dashed-divider"></div>
        <table class="totals-table">
            <tr>
                <td>Subtotal</td>
                <td class="text-right">Rp {{ number_format($quotation->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if ($quotation->discount_amount > 0)
                <tr>
                    <td>Diskon Global</td>
                    <td class="text-right">-Rp {{ number_format($quotation->discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if ($showTaxDetails && $quotation->tax_amount > 0)
                <tr>
                    <td>PPN ({{ $quotation->tax_rate }}%)</td>
                    <td class="text-right">Rp {{ number_format($quotation->tax_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td class="bold" style="padding-top: 4px; font-size: 11px;">Total Akhir</td>
                <td class="text-right bold" style="padding-top: 4px; font-size: 11px;">Rp {{ number_format($quotation->grand_total, 0, ',', '.') }}</td>
            </tr>
        </table>
    @else
        <!-- Header 2 Kolom (Sesuai Master Live Preview Penawaran) -->
        <table class="header-table">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    @if ($showLogo)
                        <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 180px; margin-bottom: 6px; display: block;">
                    @endif
                    <div class="store-title">{{ $storeDisplayName }}</div>
                    @if (! empty($headerNote))
                        <div class="muted" style="font-style: italic; margin-bottom: 3px;">{!! nl2br(e($headerNote)) !!}</div>
                    @endif
                    @if ($branch?->name)
                        <div class="bold" style="color: #475569;">{{ $branch->name }}</div>
                    @endif
                    @if ($branch?->address)
                        <div class="muted">{{ $branch->address }}</div>
                    @endif
                    @if ($branch?->phone)
                        <div class="muted">Telp: {{ $branch->phone }}</div>
                    @endif
                </td>
                <td style="width: 40%; vertical-align: top; text-align: right;">
                    <div class="doc-title">PENAWARAN HARGA</div>
                    <div style="color: #475569; font-weight: bold;">{{ $quotation->quotation_number }}</div>
                    <div class="muted">{{ $quotation->quotation_date?->format('d M Y') ?? '-' }}</div>
                    @if ($quotation->valid_until)
                        <div class="muted" style="font-size: 10.5px;">Berlaku s/d {{ $quotation->valid_until->format('d M Y') }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <!-- Info Cards: Disiapkan Oleh & Ditujukan Kepada -->
        @if ($showCashier || $showCustomer)
            <table class="meta-table" style="margin-bottom: 16px;">
                <tr>
                    @if ($showCashier)
                        <td style="width: {{ $showCustomer ? '50%' : '100%' }}; vertical-align: top; padding-right: {{ $showCustomer ? '8px' : '0' }};">
                            <div class="info-card">
                                <div class="info-label">Disiapkan Oleh</div>
                                <div class="bold" style="color: #1e293b;">{{ $quotation->createdBy?->name ?? 'Kasir' }}</div>
                            </div>
                        </td>
                    @endif
                    @if ($showCustomer)
                        <td style="width: {{ $showCashier ? '50%' : '100%' }}; vertical-align: top; padding-left: {{ $showCashier ? '8px' : '0' }};">
                            <div class="info-card">
                                <div class="info-label">Ditujukan Kepada</div>
                                <div class="bold" style="color: #1e293b;">{{ $quotation->display_customer_name }}</div>
                                @if ($quotation->customer?->phone)
                                    <div class="muted" style="font-size: 10.5px;">Telp: {{ $quotation->customer->phone }}</div>
                                @endif
                                @if ($quotation->customer?->address)
                                    <div class="muted" style="font-size: 10.5px;">{{ $quotation->customer->address }}</div>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            </table>
        @endif

        <!-- Tabel Rincian Produk (Clean, Sesuai Master Preview) -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th style="width: 68px; text-align: center;">Qty</th>
                    <th style="width: 105px; text-align: right;">Harga Satuan</th>
                    <th style="width: 90px; text-align: right;">Diskon</th>
                    <th style="width: 115px; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quotation->items as $item)
                    @php
                        $productName = $item->productVariant?->product?->name ?? 'Produk';
                        $variantName = ($item->productVariant?->name && $item->productVariant?->name !== 'Default') ? $item->productVariant->name : null;
                        $unitName = $item->unit?->code ?? $item->productVariant?->product?->unit?->code ?? '';
                    @endphp
                    <tr>
                        <td>
                            <span class="bold">{{ $productName }}</span>
                            @if ($variantName)
                                <div class="muted" style="font-size: 10px;">{{ $variantName }}</div>
                            @endif
                            @if (! empty($item->notes))
                                <div class="muted" style="font-size: 10px; font-style: italic;">{{ $item->notes }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }}{{ $unitName ? ' ' . $unitName : '' }}</td>
                        <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="text-right">
                            @if ((int) $item->discount_amount > 0)
                                -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                                @if ($item->discount_type === 'percent' && (int) $item->discount_value > 0)
                                    <div class="muted" style="font-size: 9.5px;">({{ $item->discount_value }}%)</div>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Ringkasan Total (Kanan, Sesuai Master Preview) -->
        <table class="header-table" style="margin-top: 14px;">
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    @if (! empty($quotation->notes))
                        <div class="info-card">
                            <div class="info-label">Catatan Penawaran</div>
                            <div>{!! nl2br(e($quotation->notes)) !!}</div>
                        </div>
                    @endif
                </td>
                <td style="width: 45%; vertical-align: top; padding-left: 16px;">
                    <table class="totals-table">
                        <tr>
                            <td class="muted" style="padding: 3px 0;">Subtotal</td>
                            <td class="text-right bold" style="padding: 3px 0;">Rp {{ number_format($quotation->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if ($quotation->discount_amount > 0)
                            <tr>
                                <td class="muted" style="padding: 3px 0;">Diskon Global</td>
                                <td class="text-right bold" style="padding: 3px 0;">-Rp {{ number_format($quotation->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if ($showTaxDetails && $quotation->tax_amount > 0)
                            <tr>
                                <td class="muted" style="padding: 3px 0;">PPN ({{ $quotation->tax_rate }}%)</td>
                                <td class="text-right bold" style="padding: 3px 0;">Rp {{ number_format($quotation->tax_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="bold" style="padding: 6px 0; border-top: 1px solid #cbd5e1; color: #0f172a; font-size: 13px;">Total Akhir</td>
                            <td class="text-right bold" style="padding: 6px 0; border-top: 1px solid #cbd5e1; color: #0f172a; font-size: 13px;">Rp {{ number_format($quotation->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($invoiceFooterNotes) || ! empty($footerNote))
        <div class="footer-card">
            @if (! empty($invoiceFooterNotes))
                <div class="bold" style="color: #1e293b; margin-bottom: 3px;">Catatan Pembayaran / Tagihan</div>
                <div style="color: #475569;">{!! nl2br(e($invoiceFooterNotes)) !!}</div>
            @endif
            @if (! empty($footerNote))
                <div class="muted" style="{{ ! empty($invoiceFooterNotes) ? 'margin-top: 6px;' : '' }} font-style: italic;">{!! nl2br(e($footerNote)) !!}</div>
            @endif
        </div>
    @endif
</body>
</html>
