@php
    $setting = \App\Models\ReceiptSetting::where('branch_id', $sale->branch_id)->first();
    $strukCfg = $setting ? $setting->getCategoryConfig('struk') : \App\Models\ReceiptSetting::defaultCategorySettings('80mm')['struk'];
    $paperWidth = $strukCfg['paper_width'] ?: '80mm';
    $logoSize = (int) ($strukCfg['logo_size'] ?? 44);
    $strukShowLogo = (bool) ($strukCfg['show_logo'] ?? true);
    $strukHasLogo = $strukShowLogo && ! empty($sale->branch->logo_path);
    $strukDisplayName = \App\Helpers\ReceiptFormatterHelper::resolveStoreDisplayName($setting, $strukCfg, $sale->branch, $strukHasLogo);
    $strukShowCashier = (bool) ($strukCfg['show_cashier'] ?? true);
    $strukShowCustomer = (bool) ($strukCfg['show_customer'] ?? true);
    $strukShowTax = (bool) ($strukCfg['show_tax_details'] ?? true);
    $maxWidth = match ($paperWidth) {
        '58mm' => '54mm',
        'A5' => '136mm',
        'A4' => '186mm',
        'Letter' => '192mm',
        default => '74mm',
    };
    $pageSize = match ($paperWidth) {
        '58mm' => '58mm auto',
        'A5' => 'A5 portrait',
        'A4' => 'A4 portrait',
        'Letter' => 'letter portrait',
        default => '80mm auto',
    };
    $pageMargin = match ($paperWidth) {
        '58mm' => '1mm 1.5mm',
        'A5' => '8mm',
        'A4', 'Letter' => '10mm',
        default => '1mm 2mm',
    };
    $fontSize = match ($paperWidth) {
        '58mm' => '10.5px',
        'A5' => '11.5px',
        'A4', 'Letter' => '12.5px',
        default => '12px',
    };
    $isThermal = in_array($paperWidth, ['58mm', '80mm'], true);
    $lineWidth = \App\Helpers\ReceiptFormatterHelper::resolveLineWidth($paperWidth);
    $printMaxWidth = match ($paperWidth) {
        '58mm' => '46mm',
        '80mm' => '70mm',
        default => '100%',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #{{ $sale->invoice_number }}</title>
    <style>
        @page {
            size: {{ $pageSize }};
            margin: {{ $isThermal ? '0' : $pageMargin }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: {{ $fontSize }};
            font-weight: 400;
            line-height: 1.35;
            color: #000000;
            background: #fff;
            padding: 10px;
            width: 100%;
            max-width: {{ $maxWidth }};
            margin: 0 auto;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .bold {
            font-weight: 400;
        }
        .semibold {
            font-weight: 400;
        }
        .muted {
            color: #000000;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000000;
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .header > * + * {
            margin-top: 1px;
        }
        .store-name {
            font-size: {{ $fontSize }};
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: 0;
        }
        .header-sub {
            font-size: {{ $fontSize }};
            font-weight: 400;
            color: #000000;
            font-style: normal;
        }
        .header-meta {
            font-size: {{ $fontSize }};
            font-weight: 400;
            color: #000000;
        }
        .section {
            border-bottom: 1px dashed #000000;
            padding-bottom: 4px;
            margin-bottom: 4px;
            font-size: {{ $fontSize }};
            font-weight: 400;
        }
        .section-strong {
            border-bottom: 1px dashed #000000;
            padding-bottom: 4px;
            margin-bottom: 4px;
            font-size: {{ $fontSize }};
            font-weight: 400;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }
        .row > :first-child {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        .row + .row {
            margin-top: 1px;
        }
        .nowrap {
            white-space: nowrap;
        }
        .item-row + .item-row {
            margin-top: 3px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
            font-weight: 400;
            font-size: {{ $fontSize }};
            padding-top: 1px;
            margin-top: 1px;
        }
        .footer {
            margin-top: 5px;
            padding-top: 2px;
            text-align: center;
            font-size: {{ $fontSize }};
            font-weight: 400;
            line-height: 1.35;
            color: #000000;
        }
        @media print {
            html, body {
                width: 100%;
                max-width: {{ $printMaxWidth }};
                margin: 0 auto;
                padding: {{ $isThermal ? '1mm 0' : '0' }};
                overflow-x: hidden;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 16px; text-align: center;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">CETAK</button>
        <a href="{{ route('pos.receipt.pdf', ['sale' => $sale->id, 'format' => 'struk']) }}" style="display: inline-block; padding: 8px 16px; font-weight: bold; cursor: pointer; margin-left: 8px; background: #dc2626; color: #fff; text-decoration: none; border-radius: 4px;">SIMPAN PDF</a>
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer; margin-left: 8px;">TUTUP</button>
        <hr style="margin-top: 12px;">
    </div>

    @php
        $headerNote = $setting
            ? (filled($strukCfg['header_text'] ?? null) ? $strukCfg['header_text'] : null)
            : $sale->resolveReceiptHeader(null);
        $footerNote = ($setting
            ? (filled($strukCfg['footer_text'] ?? null) ? $strukCfg['footer_text'] : null)
            : $sale->resolveReceiptFooter(null)) ?: 'Terima Kasih atas Kunjungan Anda.';
    @endphp

    <!-- Header Toko -->
    <div class="header">
        @if ($strukHasLogo)
            <div style="margin: 0; padding: 0; line-height: 0;">
                <img src="{{ \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoUrl($sale->branch->logo_path) }}" alt="Logo" style="display: block; margin: 0 auto 2px auto; max-height: {{ $logoSize }}px; max-width: 100%; object-fit: contain;">
            </div>
        @endif
        @if (filled($strukDisplayName))
            <div class="store-name">{{ $strukDisplayName }}</div>
        @endif
        @if (!empty($headerNote))
            <div class="header-sub">{!! nl2br(e($headerNote)) !!}</div>
        @endif
        @if (!empty($sale->branch->address))
            @foreach (\App\Helpers\ReceiptFormatterHelper::formatAddressLines((string) $sale->branch->address, $lineWidth) as $addrLine)
                <div class="header-meta muted">{{ $addrLine }}</div>
            @endforeach
        @endif
        @if (!empty($sale->branch->phone))
            <div class="header-meta">Telp: {{ $sale->branch->phone }}</div>
        @endif
    </div>

    <!-- Meta Transaksi -->
    <div class="section">
        <div class="row">
            <span>No. Faktur:</span>
            <span class="bold text-right">{{ $sale->invoice_number }}</span>
        </div>
        <div class="row">
            <span>Tanggal:</span>
            <span class="text-right nowrap">{{ $sale->created_at->format('d/m/Y H:i') }}</span>
        </div>
        @if ($strukShowCashier)
            <div class="row">
                <span>Kasir:</span>
                <span class="text-right">{{ $sale->receipt_cashier_name }}</span>
            </div>
        @endif
        @if ($strukShowCustomer && $sale->customer && filled($sale->customer->name))
            <div class="row">
                <span>Pelanggan:</span>
                <span class="text-right">{{ $sale->customer->name }}</span>
            </div>
        @endif
    </div>

    <!-- Rincian Item -->
    <div class="section">
        @php
            $totalItemsQty = 0;
            $totalItemDiscount = 0;
        @endphp
        @foreach ($sale->items as $item)
            @php
                $totalItemsQty += $item->quantity;
                $totalItemDiscount += (int) $item->discount_amount;
            @endphp
            <div class="item-row">
                <div>
                    {{ $item->variant->product->name }} {{ $item->variant->name ? '('.$item->variant->name.')' : '' }}
                </div>
                <div class="row">
                    <span class="nowrap">{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span class="nowrap semibold">Rp {{ number_format($item->total_price, 0, ',', '.') }}</span>
                </div>
                @if ($item->discount_amount > 0)
                    <div class="row muted">
                        <span>(Diskon Item)</span>
                        <span class="nowrap">-Rp {{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if (filled(trim((string) ($item->notes ?? ''))))
                    <div class="muted" style="white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; margin-top: 1px;">
                        Catatan: {{ trim((string) $item->notes) }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Ringkasan Total -->
    @php
        $hasGlobalDiscount = (int) $sale->discount_amount > 0;
        $hasPointDiscount = (int) ($sale->loyalty_discount_amount ?? 0) > 0;
        $hasDisplayedTax = $strukShowTax && (int) $sale->tax_amount > 0;
        $totalSavings = $totalItemDiscount + (int) $sale->discount_amount + (int) ($sale->loyalty_discount_amount ?? 0);
    @endphp
    <div class="section-strong">
        <div class="row">
            <span>Subtotal:</span>
            <span class="nowrap">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</span>
        </div>
        @if ($hasGlobalDiscount)
            <div class="row">
                <span>Diskon:</span>
                <span class="nowrap">-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ($hasPointDiscount)
            <div class="row">
                <span>Potongan Poin ({{ number_format((int) $sale->loyalty_points_redeemed, 0, ',', '.') }}):</span>
                <span class="nowrap">-Rp {{ number_format((int) $sale->loyalty_discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ($hasDisplayedTax)
            <div class="row">
                <span>PPN (11%):</span>
                <span class="nowrap">Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ((int) ($sale->rounding_amount ?? 0) !== 0)
            <div class="row">
                <span>Pembulatan:</span>
                <span class="nowrap">{{ \App\Helpers\CashRoundingHelper::formatSigned((int) $sale->rounding_amount) }}</span>
            </div>
        @endif
        <div class="total-row">
            <span>TOTAL:</span>
            <span class="nowrap">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</span>
        </div>
        <div class="row" style="margin-top: 1px;">
            <span class="muted">Total Qty:</span>
            <span class="semibold">{{ $totalItemsQty }} Item</span>
        </div>
    </div>

    <!-- Metode, Rincian Bayar & Sales (gabung tanpa kotak terpisah) -->
    @php
        $paymentMethodLabel = collect($sale->getReceiptPaymentLines())
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($paymentMethodLabel === '') {
            $paymentMethodLabel = trim((string) ($sale->payment_method_display ?: 'Cash'));
        }
    @endphp
    <div class="section">
        <div class="row">
            <span>Pembayaran:</span>
            <span class="bold">{{ $paymentMethodLabel }}</span>
        </div>

        @if ($sale->usesCashPayment())
            @if ((int) ($sale->paid_amount ?? 0) > 0)
                <div class="row">
                    <span>Dibayar:</span>
                    <span class="nowrap">Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="row bold">
                <span>Kembalian:</span>
                <span class="nowrap">Rp {{ number_format((int) ($sale->change_amount ?? 0), 0, ',', '.') }}</span>
            </div>
        @endif

        @if ($totalSavings > 0)
            <div class="row">
                <span>Anda Hemat:</span>
                <span class="nowrap">Rp {{ number_format($totalSavings, 0, ',', '.') }}</span>
            </div>
        @endif

        @if ($sale->receipt_sales_rep_name)
            <div class="row">
                <span>Sales:</span>
                <span class="text-right">{{ $sale->receipt_sales_rep_name }}</span>
            </div>
        @endif

        @php
            $loyaltyEarned = (int) ($sale->loyalty_points_earned ?? 0);
            $loyaltyRedeemed = (int) ($sale->loyalty_points_redeemed ?? 0);
            $hasLoyaltyInfo = $loyaltyEarned > 0 || $loyaltyRedeemed > 0 || $sale->loyalty_points_balance_after !== null;
            $loyaltyBalanceAfter = $sale->loyalty_points_balance_after !== null
                ? (int) $sale->loyalty_points_balance_after
                : ($sale->customer?->loyaltyPointsForBranch((int) $sale->branch_id) ?? 0);
        @endphp
        @if ($hasLoyaltyInfo)
            <div style="margin-top: 3px; padding-top: 3px; border-top: 1px dashed #000000;">
                @if ($loyaltyRedeemed > 0)
                    <div class="row">
                        <span>Poin Ditukar:</span>
                        <span class="nowrap">-{{ number_format($loyaltyRedeemed, 0, ',', '.') }} Poin</span>
                    </div>
                @endif
                @if ($loyaltyEarned > 0)
                    <div class="row">
                        <span>Poin Didapat:</span>
                        <span class="nowrap">+{{ number_format($loyaltyEarned, 0, ',', '.') }} Poin</span>
                    </div>
                @endif
                <div class="row bold">
                    <span>Total Poin:</span>
                    <span class="nowrap">{{ number_format($loyaltyBalanceAfter, 0, ',', '.') }} Poin</span>
                </div>
            </div>
        @endif

        @if ($sale->status === 'pending' || (str_contains(strtolower($sale->payment_method), 'piutang') && !str_contains(strtolower($sale->payment_method), 'lunas')))
            <div class="row bold" style="margin-top: 2px;">
                <span>Status:</span>
                <span>BELUM LUNAS (PIUTANG)</span>
            </div>
        @endif
    </div>

    @php
        $serviceOrders = \App\Models\ServiceOrder::where('sale_id', $sale->id)
            ->whereNotIn('status', ['picked_up', 'cancelled'])
            ->get();
    @endphp

    @if ($serviceOrders->isNotEmpty())
        <div class="section">
            <div class="text-center bold" style="margin-bottom: 6px;">INFORMASI BARANG SERVICE</div>
            @foreach ($serviceOrders as $so)
                <div style="padding-top: 4px; border-top: 1px dashed #000000; margin-top: 4px;">
                    <div class="row">
                        <span>No. Tiket:</span>
                        <span class="bold">{{ $so->ticket_code }}</span>
                    </div>
                    <div class="row">
                        <span>Unit/Alat:</span>
                        <span class="text-right">{{ $so->device_name }}</span>
                    </div>
                    <div class="row">
                        <span>Status:</span>
                        <span class="bold">{{ $so->status_label }}</span>
                    </div>
                    <div class="text-center" style="margin-top: 6px; margin-bottom: 4px;">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode($so->tracking_url) }}" alt="QR Code Tracking" style="width: 80px; height: 80px;"><br>
                        <span style="font-size: 9px; word-break: break-all;">Lacak Progress: {{ $so->tracking_url }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="footer">
        {!! nl2br(e($footerNote)) !!}
    </div>

</body>
</html>
