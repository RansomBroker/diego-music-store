@php
    $storeName = $setting?->store_display_name ?: ($sale->branch?->store_name ?: ($sale->branch?->name ?: 'Diego Music Store'));
    $branchName = $sale->branch?->name ?? 'Cabang Pusat';
    $storeAddress = $sale->branch?->address ?? '';
    $storePhone = $sale->branch?->phone ?: ($sale->branch?->fonnte_whatsapp_number ?? '');
    $headerNote = $sale->resolveReceiptHeader($setting ?? null);
    $footerNote = $sale->resolveReceiptFooter($setting ?? null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk #{{ $sale->invoice_number }}</title>
    <style>
        @page {
            margin: 10px 12px;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9.5px;
            line-height: 1.35;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .store-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .store-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-bottom: 1px;
        }
        .divider-solid {
            border-top: 1px solid #cbd5e1;
            margin: 6px 0;
        }
        .divider-dashed {
            border-top: 1px dashed #94a3b8;
            margin: 6px 0;
        }
        .divider-double {
            border-top: 2px double #64748b;
            margin: 6px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 1.5px 0;
            vertical-align: top;
        }
        .item-name {
            font-weight: bold;
            color: #0f172a;
            font-size: 9.5px;
        }
        .item-calc {
            font-size: 8.5px;
            color: #64748b;
        }
        .total-row td {
            padding: 3px 0;
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .footer {
            margin-top: 12px;
            text-align: center;
            font-size: 8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <!-- Store Header -->
    <div class="text-center" style="margin-bottom: 6px;">
        <div class="store-title">{{ $storeName }}</div>
        @if (!empty($headerNote))
            <div class="store-sub" style="font-style: italic;">{!! nl2br(e($headerNote)) !!}</div>
        @endif
        @if ($branchName !== $storeName)
            <div class="store-sub font-bold">{{ $branchName }}</div>
        @endif
        @if (!empty($storeAddress))
            <div class="store-sub">{{ $storeAddress }}</div>
        @endif
        @if (!empty($storePhone))
            <div class="store-sub">Telp/WA: {{ $storePhone }}</div>
        @endif
    </div>

    <div class="divider-double"></div>

    <!-- Meta Info -->
    <table>
        <tr>
            <td class="text-left" style="width: 32%; color: #64748b;">No. Faktur</td>
            <td class="text-right font-bold">#{{ $sale->invoice_number }}</td>
        </tr>
        <tr>
            <td class="text-left" style="color: #64748b;">Tanggal</td>
            <td class="text-right">{{ $sale->created_at ? $sale->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</td>
        </tr>
        @if ($setting?->show_cashier ?? true)
            <tr>
                <td class="text-left" style="color: #64748b;">Kasir</td>
                <td class="text-right">{{ $sale->receipt_cashier_name }}</td>
            </tr>
        @endif
        @if ($setting?->show_customer ?? true)
            <tr>
                <td class="text-left" style="color: #64748b;">Pelanggan</td>
                <td class="text-right font-bold">{{ $sale->customer?->name ?? 'Umum / Walk-in' }}</td>
            </tr>
        @endif
    </table>

    <div class="divider-dashed"></div>

    <!-- Items -->
    <table>
        <thead>
            <tr>
                <th class="text-left" style="font-size: 8.5px; color: #64748b; padding-bottom: 4px;">ITEM</th>
                <th class="text-right" style="font-size: 8.5px; color: #64748b; padding-bottom: 4px;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                @php
                    $prodName = $item->variant?->product?->name ?? 'Produk';
                    $varName = $item->variant?->name ?? '';
                    $fullName = $prodName . ($varName && $varName !== 'Default' ? " ({$varName})" : '');
                @endphp
                <tr>
                    <td class="item-name" colspan="2">{{ $fullName }}</td>
                </tr>
                <tr>
                    <td class="item-calc">
                        {{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                        @if ($item->discount_amount > 0)
                            <span style="color: #dc2626;">(Disc -Rp {{ number_format($item->discount_amount, 0, ',', '.') }})</span>
                        @endif
                    </td>
                    <td class="text-right font-bold">
                        Rp {{ number_format($item->total_price, 0, ',', '.') }}
                    </td>
                </tr>
                @if (filled(trim((string) ($item->notes ?? ''))))
                    <tr>
                        <td colspan="2" style="font-size: 8.5px; color: #475569; font-style: italic; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; padding-bottom: 4px;">
                            Catatan: {{ trim((string) $item->notes) }}
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="divider-dashed"></div>

    <!-- Totals -->
    <table>
        <tr>
            <td class="text-left" style="color: #64748b;">Subtotal</td>
            <td class="text-right">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if ($sale->discount_amount > 0)
            <tr>
                <td class="text-left" style="color: #16a34a;">Diskon Faktur</td>
                <td class="text-right" style="color: #16a34a;">-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if (($setting?->show_tax_details ?? true) && $sale->tax_amount > 0)
            <tr>
                <td class="text-left" style="color: #64748b;">PPN (11%)</td>
                <td class="text-right">+Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td class="text-left divider-double">TOTAL AKHIR</td>
            <td class="text-right divider-double">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
        </tr>
        @foreach ($sale->getReceiptPaymentLines() as $paymentLine)
            <tr>
                @if ($paymentLine['amount'] !== null)
                    <td class="text-left" style="color: #64748b; padding-top: 4px;">{{ $paymentLine['name'] }}</td>
                    <td class="text-right font-bold" style="padding-top: 4px;">Rp {{ number_format($paymentLine['amount'], 0, ',', '.') }}</td>
                @else
                    <td class="text-left" style="color: #64748b; padding-top: 4px;">Metode Bayar</td>
                    <td class="text-right font-bold" style="padding-top: 4px;">{{ $paymentLine['name'] }}</td>
                @endif
            </tr>
        @endforeach
        @if ($sale->usesCashPayment())
            @if ((int) ($sale->paid_amount ?? 0) > 0)
                <tr>
                    <td class="text-left" style="color: #64748b;">Dibayar</td>
                    <td class="text-right">Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td class="text-left font-bold" style="color: #0f172a;">Kembalian</td>
                <td class="text-right font-bold" style="color: #0f172a;">Rp {{ number_format((int) ($sale->change_amount ?? 0), 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ($sale->receipt_sales_rep_name)
            <tr>
                <td class="text-left" style="color: #64748b;">Sales</td>
                <td class="text-right">{{ $sale->receipt_sales_rep_name }}</td>
            </tr>
        @endif
    </table>

    <div class="divider-solid"></div>

    <!-- Footer -->
    <div class="footer">
        @if (!empty($footerNote))
            <div>{!! nl2br(e($footerNote)) !!}</div>
        @else
            <div class="font-bold">Terima kasih atas kunjungan & pembelian Anda!</div>
            <div style="margin-top: 2px;">Barang yang telah dibeli tidak dapat ditukar/dikembalikan tanpa bukti struk ini.</div>
        @endif
        <div style="margin-top: 6px; font-size: 7.5px; color: #94a3b8;">
            Dicetak secara digital oleh {{ $storeName ?? ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store')) }} POS
        </div>
    </div>
</body>
</html>
