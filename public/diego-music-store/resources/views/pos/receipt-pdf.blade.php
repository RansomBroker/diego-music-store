@php
    $strukCfg = $setting
        ? $setting->getCategoryConfig('struk')
        : \App\Models\ReceiptSetting::defaultCategorySettings('80mm')['struk'];
    $logoSize = (int) ($strukCfg['logo_size'] ?? 40);
    $logoFullPath = (! empty($sale->branch?->logo_path))
        ? \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoPath($sale->branch->logo_path)
        : null;
    $showLogo = (bool) ($strukCfg['show_logo'] ?? true) && $logoFullPath && is_file($logoFullPath);
    $storeName = \App\Helpers\ReceiptFormatterHelper::resolveStoreDisplayName($setting ?? null, $strukCfg, $sale->branch, $showLogo);
    $storeAddress = $sale->branch?->address ?? '';
    $storePhone = $sale->branch?->phone ?: ($sale->branch?->fonnte_whatsapp_number ?? '');
    $headerNote = $sale->resolveReceiptHeader($setting ?? null);
    $footerNote = $sale->resolveReceiptFooter($setting ?? null);
    $showCashier = (bool) ($strukCfg['show_cashier'] ?? ($setting?->show_cashier ?? true));
    $showCustomer = (bool) ($strukCfg['show_customer'] ?? ($setting?->show_customer ?? true));
    $showTax = (bool) ($strukCfg['show_tax_details'] ?? ($setting?->show_tax_details ?? true));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk #{{ $sale->invoice_number }}</title>
    <style>
        @page {
            margin: 4px 8px;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9px;
            line-height: 1.2;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .store-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 1px;
        }
        .store-sub {
            font-size: 8px;
            color: #64748b;
            margin-bottom: 0;
        }
        .divider-dashed {
            border-top: 1px dashed #64748b;
            margin: 3px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 1px 0;
            vertical-align: top;
        }
        .item-name {
            font-weight: bold;
            color: #0f172a;
            font-size: 9px;
        }
        .item-calc {
            font-size: 8px;
            color: #64748b;
        }
        .total-row td {
            padding: 2px 0 1px 0;
            font-size: 10.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .footer {
            margin-top: 5px;
            text-align: center;
            font-size: 8px;
            line-height: 1.25;
            color: #475569;
        }
    </style>
</head>
<body>
    <!-- Store Header -->
    <div class="text-center" style="margin-bottom: 3px;">
        @if ($showLogo)
            <img src="file://{{ $logoFullPath }}" alt="Logo" style="display: block; margin: 0 auto 2px auto; max-height: {{ $logoSize }}px; max-width: 100%;">
        @endif
        @if (filled($storeName))
            <div class="store-title">{{ $storeName }}</div>
        @endif
        @if (!empty($headerNote))
            <div class="store-sub" style="font-style: italic;">{!! nl2br(e($headerNote)) !!}</div>
        @endif
        @if (!empty($storeAddress))
            <div class="store-sub">{{ $storeAddress }}</div>
        @endif
        @if (!empty($storePhone))
            <div class="store-sub">Telp: {{ $storePhone }}</div>
        @endif
    </div>

    <div class="divider-dashed"></div>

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
        @if ($showCashier)
            <tr>
                <td class="text-left" style="color: #64748b;">Kasir</td>
                <td class="text-right">{{ $sale->receipt_cashier_name }}</td>
            </tr>
        @endif
        @if ($showCustomer && $sale->customer && filled($sale->customer->name))
            <tr>
                <td class="text-left" style="color: #64748b;">Pelanggan</td>
                <td class="text-right font-bold">{{ $sale->customer->name }}</td>
            </tr>
        @endif
    </table>

    <div class="divider-dashed"></div>

    <!-- Items -->
    @php
        $totalItemsQtyPdf = 0;
        $totalItemDiscountPdf = 0;
    @endphp
    <table>
        <tbody>
            @foreach ($sale->items as $item)
                @php
                    $totalItemsQtyPdf += (int) $item->quantity;
                    $totalItemDiscountPdf += (int) $item->discount_amount;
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
                        <td colspan="2" style="font-size: 8px; color: #475569; font-style: italic; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; padding-bottom: 2px;">
                            Catatan: {{ trim((string) $item->notes) }}
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="divider-dashed"></div>

    <!-- Totals + Payment + Sales -->
    @php
        $hasGlobalDiscountPdf = (int) $sale->discount_amount > 0;
        $hasPointDiscountPdf = (int) ($sale->loyalty_discount_amount ?? 0) > 0;
        $hasDisplayedTaxPdf = $showTax && (int) $sale->tax_amount > 0;
        $totalSavingsPdf = $totalItemDiscountPdf + (int) $sale->discount_amount + (int) ($sale->loyalty_discount_amount ?? 0);
        $paymentMethodLabel = collect($sale->getReceiptPaymentLines())
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($paymentMethodLabel === '') {
            $paymentMethodLabel = trim((string) ($sale->payment_method_display ?: 'Cash'));
        }
    @endphp
    <table>
        <tr>
            <td class="text-left" style="color: #64748b;">Subtotal</td>
            <td class="text-right">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if ($hasGlobalDiscountPdf)
            <tr>
                <td class="text-left" style="color: #16a34a;">Diskon Faktur</td>
                <td class="text-right" style="color: #16a34a;">-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ($hasPointDiscountPdf)
            <tr>
                <td class="text-left" style="color: #16a34a;">Potongan Poin ({{ number_format((int) $sale->loyalty_points_redeemed, 0, ',', '.') }})</td>
                <td class="text-right" style="color: #16a34a;">-Rp {{ number_format((int) $sale->loyalty_discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ($hasDisplayedTaxPdf)
            <tr>
                <td class="text-left" style="color: #64748b;">PPN (11%)</td>
                <td class="text-right">+Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ((int) ($sale->rounding_amount ?? 0) !== 0)
            <tr>
                <td class="text-left" style="color: #64748b;">Pembulatan</td>
                <td class="text-right">{{ \App\Helpers\CashRoundingHelper::formatSigned((int) $sale->rounding_amount) }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td class="text-left">TOTAL</td>
            <td class="text-right">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="text-left" style="font-size: 8px; color: #64748b;">Total Qty</td>
            <td class="text-right" style="font-size: 8px;">{{ $totalItemsQtyPdf }} Item</td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 2px 0;"><div class="divider-dashed" style="margin: 0;"></div></td>
        </tr>
        <tr>
            <td class="text-left" style="color: #64748b;">Pembayaran</td>
            <td class="text-right font-bold">{{ $paymentMethodLabel }}</td>
        </tr>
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
        @if ($totalSavingsPdf > 0)
            <tr>
                <td class="text-left" style="color: #64748b;">Anda Hemat</td>
                <td class="text-right">Rp {{ number_format($totalSavingsPdf, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if ($sale->receipt_sales_rep_name)
            <tr>
                <td class="text-left" style="color: #64748b;">Sales</td>
                <td class="text-right">{{ $sale->receipt_sales_rep_name }}</td>
            </tr>
        @endif
        @php
            $loyaltyEarnedPdf = (int) ($sale->loyalty_points_earned ?? 0);
            $loyaltyRedeemedPdf = (int) ($sale->loyalty_points_redeemed ?? 0);
            $hasLoyaltyInfoPdf = $loyaltyEarnedPdf > 0 || $loyaltyRedeemedPdf > 0 || $sale->loyalty_points_balance_after !== null;
            $loyaltyBalanceAfterPdf = $sale->loyalty_points_balance_after !== null
                ? (int) $sale->loyalty_points_balance_after
                : ($sale->customer?->loyaltyPointsForBranch((int) $sale->branch_id) ?? 0);
        @endphp
        @if ($hasLoyaltyInfoPdf)
            <tr>
                <td colspan="2" style="padding: 2px 0;"><div class="divider-dashed" style="margin: 0;"></div></td>
            </tr>
            @if ($loyaltyRedeemedPdf > 0)
                <tr>
                    <td class="text-left" style="color: #64748b;">Poin Ditukar</td>
                    <td class="text-right">-{{ number_format($loyaltyRedeemedPdf, 0, ',', '.') }} Poin</td>
                </tr>
            @endif
            @if ($loyaltyEarnedPdf > 0)
                <tr>
                    <td class="text-left" style="color: #64748b;">Poin Didapat</td>
                    <td class="text-right">+{{ number_format($loyaltyEarnedPdf, 0, ',', '.') }} Poin</td>
                </tr>
            @endif
            <tr>
                <td class="text-left font-bold" style="color: #0f172a;">Total Poin</td>
                <td class="text-right font-bold" style="color: #0f172a;">{{ number_format($loyaltyBalanceAfterPdf, 0, ',', '.') }} Poin</td>
            </tr>
        @endif
    </table>

    <div class="divider-dashed"></div>

    <!-- Footer -->
    <div class="footer">
        @if (!empty($footerNote))
            <div>{!! nl2br(e($footerNote)) !!}</div>
        @else
            <div class="font-bold">Terima kasih atas kunjungan & pembelian Anda!</div>
        @endif
    </div>
</body>
</html>
