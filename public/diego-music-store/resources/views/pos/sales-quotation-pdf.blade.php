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
    $statusLabels = [
        'draft' => 'DRAFT',
        'sent' => 'TERKIRIM',
        'approved' => 'DISETUJUI',
        'rejected' => 'DITOLAK',
        'closed' => 'SELESAI (FAKTUR TERBIT)',
    ];
    $statusLabel = $statusLabels[$quotation->status] ?? strtoupper((string) $quotation->status);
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
            font-family: {{ $isThermal ? "'DejaVu Sans Mono', monospace" : "'DejaVu Sans', sans-serif" }};
            font-size: {{ $baseFontSize }};
            line-height: 1.45;
            color: #1e293b;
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
        .store-title {
            font-size: {{ $isThermal ? '13px' : '18px' }};
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 3px 0;
        }
        .doc-title {
            font-size: {{ $isThermal ? '12px' : '16px' }};
            font-weight: bold;
            color: #1d4ed8;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
        }
        .divider {
            border-top: 1px solid #cbd5e1;
            margin: 10px 0;
        }
        .dashed-divider {
            border-top: 1px dashed #64748b;
            margin: 8px 0;
        }
        .box {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 8px 10px;
            border-radius: 4px;
        }
        .items-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            border-bottom: 1.5px solid #cbd5e1;
            border-top: 1px solid #cbd5e1;
            padding: 6px 5px;
            text-align: left;
            font-size: {{ $isThermal ? '8.5px' : '10.5px' }};
        }
        .items-table td {
            padding: 6px 5px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        .notes-box {
            margin-top: 12px;
            border: 1px dashed #94a3b8;
            background: #f8fafc;
            padding: 8px 10px;
            font-size: {{ $isThermal ? '8.5px' : '10.5px' }};
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 9px;
            font-weight: bold;
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            color: #0f172a;
        }
    </style>
</head>
<body>
    @if ($isThermal)
        <div class="text-center">
            @if ($showLogo)
                <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; margin-bottom: 4px;">
            @endif
            <div class="store-title">{{ $storeDisplayName }}</div>
            @if (! empty($headerNote))
                <div class="muted" style="font-style: italic;">{!! nl2br(e($headerNote)) !!}</div>
            @endif
            @if ($branch?->address)
                <div>{{ $branch->address }}</div>
            @endif
            @if ($branch?->phone)
                <div>Telp: {{ $branch->phone }}</div>
            @endif
        </div>

        <div class="dashed-divider"></div>
        <div class="text-center bold">PENAWARAN HARGA ({{ $statusLabel }})</div>
        <div class="text-center">No: {{ $quotation->quotation_number }}</div>
        <div class="text-center muted">Tanggal: {{ $quotation->quotation_date?->format('d/m/Y') ?? '-' }}
            @if ($quotation->valid_until)
                | s/d {{ $quotation->valid_until->format('d/m/Y') }}
            @endif
        </div>

        @if ($showCustomer || $showCashier)
            <div class="dashed-divider"></div>
            @if ($showCustomer)
                <div><span class="muted">Kepada:</span> <span class="bold">{{ $quotation->display_customer_name }}</span></div>
            @endif
            @if ($showCashier)
                <div><span class="muted">Disiapkan:</span> {{ $quotation->createdBy?->name ?? '-' }}</div>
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
                <td class="bold" style="padding-top: 4px; font-size: 11px;">TOTAL PENAWARAN</td>
                <td class="text-right bold" style="padding-top: 4px; font-size: 11px;">Rp {{ number_format($quotation->grand_total, 0, ',', '.') }}</td>
            </tr>
        </table>
    @else
        <table class="header-table">
            <tr>
                <td style="width: 58%; vertical-align: top;">
                    @if ($showLogo)
                        <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 180px; margin-bottom: 6px; display: block;">
                    @endif
                    <div class="store-title">{{ $storeDisplayName }}</div>
                    @if (! empty($headerNote))
                        <div class="muted" style="font-style: italic; margin-bottom: 3px;">{!! nl2br(e($headerNote)) !!}</div>
                    @endif
                    @if ($branch?->address)
                        <div class="muted">{{ $branch->address }}</div>
                    @endif
                    @if ($branch?->phone)
                        <div class="muted">Telp: {{ $branch->phone }}</div>
                    @endif
                </td>
                <td style="width: 42%; vertical-align: top; text-align: right;">
                    <div class="doc-title">PENAWARAN HARGA</div>
                    <div>No. SQ: <span class="bold">{{ $quotation->quotation_number }}</span></div>
                    <div>Tanggal: {{ $quotation->quotation_date?->format('d F Y') ?? '-' }}</div>
                    @if ($quotation->valid_until)
                        <div>Berlaku s/d: <span class="bold">{{ $quotation->valid_until->format('d F Y') }}</span></div>
                    @endif
                    <div style="margin-top: 5px;"><span class="badge">{{ $statusLabel }}</span></div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        @if ($showCustomer || $showCashier)
            <table class="meta-table" style="margin-bottom: 12px;">
                <tr>
                    @if ($showCustomer)
                        <td style="width: {{ $showCashier ? '50%' : '100%' }}; vertical-align: top; padding-right: {{ $showCashier ? '8px' : '0' }};">
                            <div class="box">
                                <div class="muted" style="font-size: 9.5px; text-transform: uppercase; font-weight: bold;">Ditujukan Kepada</div>
                                <div class="bold" style="font-size: 12px; margin-top: 2px;">{{ $quotation->display_customer_name }}</div>
                                @if ($quotation->customer?->phone)
                                    <div class="muted">Telp/WA: {{ $quotation->customer->phone }}</div>
                                @endif
                                @if ($quotation->customer?->address)
                                    <div class="muted">{{ $quotation->customer->address }}</div>
                                @endif
                                @if (! $quotation->customer_id && $quotation->customer_name)
                                    <div class="muted" style="font-style: italic;">Prospek / Pelanggan Non-Member</div>
                                @endif
                            </div>
                        </td>
                    @endif
                    @if ($showCashier)
                        <td style="width: {{ $showCustomer ? '50%' : '100%' }}; vertical-align: top; padding-left: {{ $showCustomer ? '8px' : '0' }};">
                            <div class="box">
                                <div class="muted" style="font-size: 9.5px; text-transform: uppercase; font-weight: bold;">Disiapkan Oleh</div>
                                <div class="bold" style="font-size: 12px; margin-top: 2px;">{{ $quotation->createdBy?->name ?? 'Tim Penjualan' }}</div>
                                <div class="muted">Cabang: {{ $branch?->name ?? '-' }}</div>
                            </div>
                        </td>
                    @endif
                </tr>
            </table>
        @endif

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 30px; text-align: center;">No</th>
                    <th style="width: 95px;">SKU</th>
                    <th>Deskripsi Produk / Jasa</th>
                    <th style="width: 65px; text-align: center;">Qty</th>
                    <th style="width: 95px; text-align: right;">Harga Satuan</th>
                    <th style="width: 80px; text-align: right;">Diskon</th>
                    <th style="width: 105px; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quotation->items as $idx => $item)
                    @php
                        $productName = $item->productVariant?->product?->name ?? 'Produk';
                        $variantName = ($item->productVariant?->name && $item->productVariant?->name !== 'Default') ? $item->productVariant->name : null;
                        $unitName = $item->unit?->code ?? $item->productVariant?->product?->unit?->code ?? '';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td style="font-family: monospace;">{{ $item->productVariant?->sku ?? '-' }}</td>
                        <td>
                            <span class="bold">{{ $productName }}</span>
                            @if ($variantName)
                                <div class="muted" style="font-size: 9.5px;">Varian: {{ $variantName }}</div>
                            @endif
                            @if (! empty($item->notes))
                                <div class="muted" style="font-size: 9.5px; font-style: italic;">Catatan: {{ $item->notes }}</div>
                            @endif
                        </td>
                        <td class="text-center bold">{{ $item->quantity }} {{ $unitName }}</td>
                        <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="text-right">
                            @if ($item->discount_amount > 0)
                                -Rp {{ number_format($item->discount_amount, 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="header-table" style="margin-top: 12px;">
            <tr>
                <td style="width: 52%; vertical-align: top;">
                    @if (! empty($quotation->notes))
                        <div class="box">
                            <div class="bold" style="font-size: 10px; margin-bottom: 2px;">Catatan Penawaran:</div>
                            <div>{!! nl2br(e($quotation->notes)) !!}</div>
                        </div>
                    @endif
                </td>
                <td style="width: 48%; vertical-align: top; padding-left: 16px;">
                    <table class="totals-table">
                        <tr>
                            <td style="padding: 4px 0;">Subtotal</td>
                            <td class="text-right bold" style="padding: 4px 0;">Rp {{ number_format($quotation->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if ($quotation->discount_amount > 0)
                            <tr>
                                <td style="padding: 4px 0;">Diskon Global</td>
                                <td class="text-right bold" style="padding: 4px 0;">-Rp {{ number_format($quotation->discount_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if ($showTaxDetails && $quotation->tax_amount > 0)
                            <tr>
                                <td style="padding: 4px 0;">PPN ({{ $quotation->tax_rate }}%)</td>
                                <td class="text-right bold" style="padding: 4px 0;">Rp {{ number_format($quotation->tax_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="bold" style="padding: 7px 0; border-top: 1.5px solid #0f172a; font-size: 13px;">GRAND TOTAL</td>
                            <td class="text-right bold" style="padding: 7px 0; border-top: 1.5px solid #0f172a; font-size: 13px; color: #1d4ed8;">Rp {{ number_format($quotation->grand_total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($invoiceFooterNotes) || ! empty($footerNote))
        <div class="notes-box">
            @if (! empty($invoiceFooterNotes))
                <div class="bold" style="margin-bottom: 3px;">Catatan Pembayaran / Syarat Penawaran:</div>
                <div>{!! nl2br(e($invoiceFooterNotes)) !!}</div>
            @endif
            @if (! empty($footerNote))
                <div class="muted" style="margin-top: 5px; font-style: italic;">{!! nl2br(e($footerNote)) !!}</div>
            @endif
        </div>
    @endif

    @if (! $isThermal)
        <table class="header-table" style="margin-top: 28px;">
            <tr>
                <td class="text-center" style="width: 50%;">
                    <div class="muted">Disetujui Pelanggan,</div>
                    <div style="height: 55px;"></div>
                    <div style="border-top: 1px solid #334155; width: 160px; margin: 0 auto; padding-top: 4px;">
                        {{ $quotation->display_customer_name }}
                    </div>
                </td>
                <td class="text-center" style="width: 50%;">
                    <div class="muted">Hormat Kami,</div>
                    <div style="height: 55px;"></div>
                    <div style="border-top: 1px solid #334155; width: 160px; margin: 0 auto; padding-top: 4px;">
                        {{ $storeDisplayName }}
                    </div>
                </td>
            </tr>
        </table>
    @endif
</body>
</html>

