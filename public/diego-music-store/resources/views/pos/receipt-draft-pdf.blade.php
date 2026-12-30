@php
    $categoryKey = in_array($format ?? 'bill', ['bill', 'invoice', 'penawaran'], true) ? $format : 'bill';
    $defaultPaper = match ($categoryKey) {
        'bill' => '80mm',
        'invoice' => 'A5',
        default => 'A4',
    };
    $cfg = $catCfg ?? ($setting ? $setting->getCategoryConfig($categoryKey) : \App\Models\ReceiptSetting::defaultCategorySettings($defaultPaper)[$categoryKey]);
    $paperWidth = $cfg['paper_width'] ?: $defaultPaper;
    $logoSize = (int) ($cfg['logo_size'] ?? ($categoryKey === 'bill' ? 40 : ($categoryKey === 'invoice' ? 44 : 54)));
    $isA5Invoice = $categoryKey === 'invoice' && $paperWidth === 'A5';

    $logoFullPath = (! empty($draft->branch?->logo_path))
        ? storage_path('app/public/' . ltrim((string) $draft->branch->logo_path, '/'))
        : null;
    $showLogo = (bool) ($cfg['show_logo'] ?? true) && $logoFullPath && is_file($logoFullPath);
    $storeDisplayName = \App\Helpers\ReceiptFormatterHelper::resolveStoreDisplayName($setting ?? null, $cfg, $draft->branch, $showLogo);
    $headerNote = $setting
        ? (filled($cfg['header_text'] ?? null) ? $cfg['header_text'] : null)
        : ($draft->branch?->receipt_header ?: null);
    $footerNote = $setting
        ? (filled($cfg['footer_text'] ?? null) ? $cfg['footer_text'] : 'Harap simpan dokumen ini sebagai referensi.')
        : ($draft->branch?->receipt_footer ?: 'Harap simpan dokumen ini sebagai referensi.');
    $invoiceFooterNotes = filled($cfg['invoice_footer_notes'] ?? null) ? $cfg['invoice_footer_notes'] : null;

    $showCashier = (bool) ($cfg['show_cashier'] ?? true);
    $showCustomer = (bool) ($cfg['show_customer'] ?? true);
    $showTaxDetails = (bool) ($cfg['show_tax_details'] ?? true);

    $docTitle = match ($categoryKey) {
        'invoice' => 'INVOICE',
        'penawaran' => 'PENAWARAN HARGA',
        default => ! empty($isDraft) ? 'DRAFT TAGIHAN' : 'TAGIHAN / BILL',
    };

    $statusBadge = match ($categoryKey) {
        'penawaran' => ['label' => 'PENAWARAN', 'bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe'],
        'invoice' => ($saleStatus === 'pending')
            ? ['label' => 'BELUM LUNAS', 'bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a']
            : (($saleStatus === 'cancelled')
                ? ['label' => 'DIBATALKAN', 'bg' => '#fef2f2', 'color' => '#dc2626', 'border' => '#fecaca']
                : ['label' => 'LUNAS / PAID', 'bg' => '#ecfdf5', 'color' => '#047857', 'border' => '#a7f3d0']),
        default => null,
    };

    $cashierName = $draft->cashier_name ?? ($draft->salesRep?->name ?? '-');
    $createdAtText = $draft->created_at ? $draft->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    $items = $draft->items ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} #{{ $draft->invoice_number }}</title>
    <style>
        @page {
            margin: {{ $categoryKey === 'bill' && in_array($paperWidth, ['58mm', '80mm'], true) ? '4px 8px' : ($isA5Invoice ? '8mm' : '24px 28px') }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 0;
            background: #fff;
            font-size: {{ $categoryKey === 'bill' ? ($paperWidth === '58mm' ? '8px' : '9px') : ($isA5Invoice ? '9px' : '11px') }};
            line-height: {{ $categoryKey === 'bill' ? '1.2' : '1.35' }};
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .danger { color: #dc2626; }
        .divider-solid { border-top: 1px solid #cbd5e1; margin: 4px 0; }
        .divider-dashed { border-top: 1px dashed #64748b; margin: 3px 0; }
        .divider-double { border-top: 1.5px solid #0f172a; margin: 3px 0; }
        .banner-bill {
            background: #0f172a;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
            padding: 3px 5px;
            font-size: 9.5px;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .doc-table thead { display: table-header-group; }
        .doc-table tr { page-break-inside: avoid; }
        .doc-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            font-size: {{ $isA5Invoice ? '8.5px' : '10px' }};
            padding: {{ $isA5Invoice ? '4px 5px' : '7px 8px' }};
            border: 1px solid #cbd5e1;
        }
        .doc-table td {
            padding: {{ $isA5Invoice ? '4px 5px' : '7px 8px' }};
            border: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: {{ $isA5Invoice ? '8.5px' : '10.5px' }};
        }
        .closing-block {
            page-break-inside: avoid;
        }
        .summary-box td {
            padding: {{ $isA5Invoice ? '2px 4px' : '4px 6px' }};
            font-size: {{ $isA5Invoice ? '8.5px' : '10.5px' }};
        }
        .summary-total td {
            padding: {{ $isA5Invoice ? '4px 4px' : '7px 6px' }};
            border-top: 1.5px solid #0f172a;
            font-size: {{ $isA5Invoice ? '10.5px' : '13px' }};
            font-weight: bold;
        }
        .note-box {
            margin-top: {{ $isA5Invoice ? '10px' : '16px' }};
            padding: {{ $isA5Invoice ? '6px 8px' : '10px 12px' }};
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: {{ $isA5Invoice ? '8px' : '9.5px' }};
            color: #475569;
        }
        .footer {
            margin-top: 6px;
            text-align: center;
            font-size: 8px;
            line-height: 1.25;
            color: #64748b;
        }
    </style>
</head>
<body>
    @if ($categoryKey === 'bill')
        <div class="banner-bill">{{ $docTitle }}</div>

        <div class="text-center" style="margin-bottom: 3px;">
            @if ($showLogo)
                <img src="file://{{ $logoFullPath }}" alt="Logo" style="max-height: {{ $logoSize }}px; margin-bottom: 2px;"><br>
            @endif
            @if (filled($storeDisplayName))
                <div class="bold" style="font-size: 11px; text-transform: uppercase;">{{ $storeDisplayName }}</div>
            @endif
            @if (! empty($headerNote))
                <div class="muted" style="font-size: 8px; font-style: italic;">{!! nl2br(e($headerNote)) !!}</div>
            @endif
            @if (! empty($draft->branch?->address))
                <div class="muted" style="font-size: 8px;">{{ $draft->branch->address }}</div>
            @endif
            @if (! empty($draft->branch?->phone))
                <div style="font-size: 8px;">Telp: {{ $draft->branch->phone }}</div>
            @endif
        </div>

        <div class="divider-dashed"></div>

        <table>
            <tr>
                <td class="text-left muted" style="width: 35%; padding: 1px 0;">No. Ref</td>
                <td class="text-right bold" style="padding: 1px 0;">{{ $draft->invoice_number }}</td>
            </tr>
            <tr>
                <td class="text-left muted" style="padding: 1px 0;">Tanggal</td>
                <td class="text-right" style="padding: 1px 0;">{{ $createdAtText }}</td>
            </tr>
            @if ($showCashier)
                <tr>
                    <td class="text-left muted" style="padding: 1px 0;">Kasir</td>
                    <td class="text-right" style="padding: 1px 0;">{{ $cashierName }}</td>
                </tr>
            @endif
            @php
                $billCustPdf = trim((string) ($draft->customer_name ?? ''));
                $isBillWalkInPdf = $billCustPdf === '' || strcasecmp($billCustPdf, 'Umum / Walk-in') === 0 || strcasecmp($billCustPdf, 'Umum') === 0;
            @endphp
            @if ($showCustomer && ! $isBillWalkInPdf)
                <tr>
                    <td class="text-left muted" style="padding: 1px 0;">Pelanggan</td>
                    <td class="text-right" style="padding: 1px 0;">{{ $billCustPdf }}</td>
                </tr>
            @endif
        </table>

        <div class="divider-dashed"></div>

        @php
            $totalItemsQtyBill = 0;
            $totalItemDiscountBill = 0;
        @endphp
        <table>
            @foreach ($items as $item)
                @php
                    $qty = (int) ($item->quantity ?? 0);
                    $unitPrice = (int) ($item->unit_price ?? 0);
                    $discountAmt = (int) ($item->discount_amount ?? 0);
                    $lineTotal = (int) ($item->total_price ?? 0);
                    $productName = $item->variant?->product?->name ?? 'Produk';
                    $variantName = $item->variant?->name ?? '';
                    $totalItemsQtyBill += $qty;
                    $totalItemDiscountBill += $discountAmt;
                @endphp
                <tr>
                    <td colspan="2" style="padding: 2px 0 0 0; font-weight: bold;">
                        {{ $productName }}{{ $variantName !== '' ? " ({$variantName})" : '' }}
                    </td>
                </tr>
                <tr>
                    <td class="text-left muted" style="padding: 0 0 2px 0;">
                        {{ $qty }} x Rp {{ number_format($unitPrice, 0, ',', '.') }}
                    </td>
                    <td class="text-right" style="padding: 0 0 2px 0;">
                        Rp {{ number_format($lineTotal, 0, ',', '.') }}
                    </td>
                </tr>
                @if ($discountAmt > 0)
                    <tr>
                        <td class="text-left muted" style="padding: 0 0 2px 6px; font-size: 8px;">(Diskon Item)</td>
                        <td class="text-right danger" style="padding: 0 0 2px 0; font-size: 8px;">-Rp {{ number_format($discountAmt, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if (filled(trim((string) ($item->notes ?? ''))))
                    <tr>
                        <td colspan="2" class="muted" style="padding: 0 0 3px 6px; font-size: 8px; font-style: italic;">
                            Catatan: {{ trim((string) $item->notes) }}
                        </td>
                    </tr>
                @endif
            @endforeach
        </table>

        <div class="divider-dashed"></div>

        @php
            $billPdfHasDisc = (int) ($draft->discount_amount ?? 0) > 0;
            $billPdfHasTax = $showTaxDetails && (int) ($draft->tax_amount ?? 0) > 0;
            $billPdfShowSubtotal = $billPdfHasDisc || $billPdfHasTax;
            $billPdfSavings = $totalItemDiscountBill + (int) ($draft->discount_amount ?? 0);
        @endphp
        <table>
            @if ($billPdfShowSubtotal)
                <tr>
                    <td class="text-left" style="padding: 1px 0;">Subtotal</td>
                    <td class="text-right" style="padding: 1px 0;">Rp {{ number_format((int) ($draft->subtotal ?? 0), 0, ',', '.') }}</td>
                </tr>
            @endif
            @if ($billPdfHasDisc)
                <tr>
                    <td class="text-left" style="padding: 1px 0;">Diskon</td>
                    <td class="text-right danger" style="padding: 1px 0;">-Rp {{ number_format((int) $draft->discount_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if ($billPdfHasTax)
                <tr>
                    <td class="text-left" style="padding: 1px 0;">PPN (11%)</td>
                    <td class="text-right" style="padding: 1px 0;">Rp {{ number_format((int) $draft->tax_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td class="text-left bold" style="font-size: 10.5px; padding: 2px 0 1px 0;">Total Akhir</td>
                <td class="text-right bold" style="font-size: 10.5px; padding: 2px 0 1px 0;">Rp {{ number_format((int) ($draft->grand_total ?? 0), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-left muted" style="padding: 1px 0; font-size: 8px;">Total Qty Barang</td>
                <td class="text-right bold" style="padding: 1px 0; font-size: 8px;">{{ $totalItemsQtyBill }} Item</td>
            </tr>
            @if ($billPdfSavings > 0)
                <tr>
                    <td class="text-left bold" style="padding: 1px 0; font-size: 8px;">Anda Hemat</td>
                    <td class="text-right bold" style="padding: 1px 0; font-size: 8px;">Rp {{ number_format($billPdfSavings, 0, ',', '.') }}</td>
                </tr>
            @endif
        </table>

        @if (! empty($isDraft))
            <div style="margin-top: 8px; border: 1px solid #0f172a; padding: 4px; text-align: center; font-weight: bold; font-size: 8.5px;">
                BUKAN BUKTI PEMBAYARAN RESMI
            </div>
        @endif

        <div class="footer">
            {!! nl2br(e($footerNote)) !!}
            @if (! empty($invoiceFooterNotes))
                <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed #94a3b8;">
                    {!! nl2br(e($invoiceFooterNotes)) !!}
                </div>
            @endif
        </div>
    @else
        <!-- Invoice (A5 Portrait default) / Penawaran (A4) Layout -->
        <table style="border-bottom: 1.5px solid #0f172a; padding-bottom: {{ $isA5Invoice ? '6px' : '12px' }}; margin-bottom: {{ $isA5Invoice ? '8px' : '16px' }};">
            <tr>
                <td style="width: 60%; vertical-align: top; padding-bottom: {{ $isA5Invoice ? '6px' : '12px' }};">
                    @if ($showLogo)
                        <img src="file://{{ $logoFullPath }}" alt="Logo" style="max-height: {{ $logoSize }}px; margin-bottom: 3px;"><br>
                    @endif
                    @if (filled($storeDisplayName))
                        <div class="bold" style="font-size: {{ $isA5Invoice ? '13px' : '18px' }}; color: #0f172a; text-transform: uppercase;">{{ $storeDisplayName }}</div>
                    @endif
                    @if (! empty($headerNote))
                        <div class="muted" style="font-size: {{ $isA5Invoice ? '8px' : '10px' }}; font-style: italic; margin-top: 1px;">{!! nl2br(e($headerNote)) !!}</div>
                    @endif
                    <div style="font-size: {{ $isA5Invoice ? '8px' : '10px' }}; color: #334155; margin-top: 2px;">
                        @if (! empty($draft->branch?->address))
                            {{ $draft->branch->address }}<br>
                        @endif
                        @if (! empty($draft->branch?->phone))
                            Telp: {{ $draft->branch->phone }}
                        @endif
                    </div>
                </td>
                <td class="text-right" style="width: 40%; vertical-align: top; padding-bottom: {{ $isA5Invoice ? '6px' : '12px' }};">
                    <div class="bold" style="font-size: {{ $isA5Invoice ? '15px' : '20px' }}; color: #0f172a; letter-spacing: 0.5px;">{{ $docTitle }}</div>
                    <div style="font-size: {{ $isA5Invoice ? '8.5px' : '11px' }}; margin-top: 2px;">No. Ref: <strong>{{ $draft->invoice_number }}</strong></div>
                    <div style="font-size: {{ $isA5Invoice ? '8px' : '10.5px' }}; color: #475569; margin-top: 1px;">Tanggal: {{ $createdAtText }}</div>
                    @if ($statusBadge)
                        <div style="display: inline-block; margin-top: 4px; padding: {{ $isA5Invoice ? '2px 7px' : '4px 10px' }}; font-size: {{ $isA5Invoice ? '8px' : '10px' }}; font-weight: bold; background: {{ $statusBadge['bg'] }}; color: {{ $statusBadge['color'] }}; border: 1px solid {{ $statusBadge['border'] }};">
                            {{ $statusBadge['label'] }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        @if ($showCashier || $showCustomer)
            <table style="margin-bottom: 16px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        @if ($showCashier)
                            <div class="muted" style="font-size: 9px; text-transform: uppercase; font-weight: bold;">Disiapkan Oleh</div>
                            <div class="bold" style="font-size: 11.5px; margin-top: 2px;">{{ $cashierName }}</div>
                            <div class="muted" style="font-size: 10px;">Staff Penjualan / Kasir</div>
                        @endif
                    </td>
                    <td class="text-right" style="width: 50%; vertical-align: top;">
                        @if ($showCustomer)
                            <div class="muted" style="font-size: 9px; text-transform: uppercase; font-weight: bold;">Ditujukan Kepada</div>
                            <div class="bold" style="font-size: 11.5px; margin-top: 2px;">{{ $draft->customer_name ?? 'Umum / Walk-in' }}</div>
                            <div class="muted" style="font-size: 10px;">Pelanggan</div>
                        @endif
                    </td>
                </tr>
            </table>
        @endif

        <table class="doc-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 6%;">No.</th>
                    <th class="text-left" style="width: 40%;">Deskripsi Produk</th>
                    <th class="text-center" style="width: 8%;">Qty</th>
                    <th class="text-right" style="width: 16%;">Harga Satuan</th>
                    <th class="text-right" style="width: 14%;">Diskon</th>
                    <th class="text-right" style="width: 16%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @php $totalItemsQtyDoc = 0; @endphp
                @foreach ($items as $idx => $item)
                    @php
                        $qty = (int) ($item->quantity ?? 0);
                        $unitPrice = (int) ($item->unit_price ?? 0);
                        $discountAmt = (int) ($item->discount_amount ?? 0);
                        $lineTotal = (int) ($item->total_price ?? 0);
                        $productName = $item->variant?->product?->name ?? 'Produk';
                        $variantName = $item->variant?->name ?? '';
                        $totalItemsQtyDoc += $qty;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <div class="bold">{{ $productName }}</div>
                            @if ($variantName !== '')
                                <div class="muted" style="font-size: 9px;">Varian: {{ $variantName }}</div>
                            @endif
                            @if (filled(trim((string) ($item->notes ?? ''))))
                                <div class="muted" style="font-size: 9px; font-style: italic; margin-top: 2px;">
                                    Catatan: {{ trim((string) $item->notes) }}
                                </div>
                            @endif
                        </td>
                        <td class="text-center">{{ $qty }}</td>
                        <td class="text-right">Rp {{ number_format($unitPrice, 0, ',', '.') }}</td>
                        <td class="text-right {{ $discountAmt > 0 ? 'danger' : 'muted' }}">
                            {{ $discountAmt > 0 ? '-Rp ' . number_format($discountAmt, 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-right bold">Rp {{ number_format($lineTotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="closing-block">
            <table style="margin-top: {{ $isA5Invoice ? '8px' : '14px' }};">
                <tr>
                    <td style="width: 55%; vertical-align: bottom;">
                        <div class="muted" style="font-size: {{ $isA5Invoice ? '8px' : '9.5px' }};">Total Qty Barang:</div>
                        <div class="bold" style="font-size: {{ $isA5Invoice ? '11px' : '14px' }}; margin-top: 1px;">{{ $totalItemsQtyDoc }} Item</div>
                        @if (! empty($draft->payment_method) && $categoryKey === 'invoice')
                            <div class="muted" style="font-size: {{ $isA5Invoice ? '8px' : '9.5px' }}; margin-top: 4px;">Metode Pembayaran: <strong>{{ $draft->payment_method }}</strong></div>
                        @endif
                    </td>
                    <td style="width: 45%; vertical-align: top;">
                        <table class="summary-box">
                            <tr>
                                <td class="muted">Subtotal</td>
                                <td class="text-right bold">Rp {{ number_format((int) ($draft->subtotal ?? 0), 0, ',', '.') }}</td>
                            </tr>
                            @if ((int) ($draft->discount_amount ?? 0) > 0)
                                <tr>
                                    <td class="muted">Diskon Global</td>
                                    <td class="text-right bold danger">-Rp {{ number_format((int) $draft->discount_amount, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if ($showTaxDetails && (int) ($draft->tax_amount ?? 0) > 0)
                                <tr>
                                    <td class="muted">PPN (11%)</td>
                                    <td class="text-right bold">Rp {{ number_format((int) $draft->tax_amount, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            <tr class="summary-total">
                                <td>Total Akhir</td>
                                <td class="text-right">Rp {{ number_format((int) ($draft->grand_total ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            @if (! empty($invoiceFooterNotes) || ! empty($footerNote))
                <div class="note-box">
                    @if (! empty($invoiceFooterNotes))
                        <div class="bold" style="color: #0f172a; margin-bottom: 2px;">Catatan Pembayaran / Tagihan</div>
                        <div>{!! nl2br(e($invoiceFooterNotes)) !!}</div>
                    @endif
                    @if (! empty($footerNote))
                        <div style="margin-top: {{ ! empty($invoiceFooterNotes) ? '4px' : '0' }}; font-style: italic;">{!! nl2br(e($footerNote)) !!}</div>
                    @endif
                </div>
            @endif

            @if ($categoryKey === 'invoice')
                <table style="margin-top: {{ $isA5Invoice ? '16px' : '28px' }}; font-size: {{ $isA5Invoice ? '8.5px' : '10px' }};">
                    <tr>
                        <td class="text-center" style="width: 50%; vertical-align: top;">
                            <div style="margin-bottom: {{ $isA5Invoice ? '32px' : '48px' }};">Penerima</div>
                            <div style="border-bottom: 1px solid #0f172a; width: 110px; margin: 0 auto;"></div>
                        </td>
                        <td class="text-center" style="width: 50%; vertical-align: top;">
                            <div style="margin-bottom: {{ $isA5Invoice ? '32px' : '48px' }};">Hormat Kami</div>
                            <div style="border-bottom: 1px solid #0f172a; width: 110px; margin: 0 auto;"></div>
                        </td>
                    </tr>
                </table>
            @endif
        </div>
    @endif
</body>
</html>

