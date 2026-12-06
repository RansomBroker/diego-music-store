@php
    $setting = \App\Models\ReceiptSetting::where('branch_id', $sale->branch_id)->first();
    $strukCfg = $setting ? $setting->getCategoryConfig('struk') : \App\Models\ReceiptSetting::defaultCategorySettings('80mm')['struk'];
    $paperWidth = $strukCfg['paper_width'] ?: '80mm';
    $logoSize = (int) ($strukCfg['logo_size'] ?? 44);
    $strukDisplayName = filled($strukCfg['store_display_name'] ?? null) ? $strukCfg['store_display_name'] : ($sale->branch->store_name ?: 'Diego Music Store');
    $strukHeaderText = filled($strukCfg['header_text'] ?? null) ? $strukCfg['header_text'] : null;
    $strukFooterText = filled($strukCfg['footer_text'] ?? null) ? $strukCfg['footer_text'] : null;
    $strukShowLogo = (bool) ($strukCfg['show_logo'] ?? true);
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
        '58mm' => '2mm',
        'A5' => '8mm',
        'A4', 'Letter' => '12mm',
        default => '3mm',
    };
    $fontSize = match ($paperWidth) {
        '58mm' => '10.5px',
        'A5' => '12px',
        'A4', 'Letter' => '13px',
        default => '12px',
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
            margin: {{ $pageMargin }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: {{ $fontSize }};
            line-height: 1.4;
            color: #0f172a;
            background: #fff;
            padding: 18px;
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
            font-weight: 700;
        }
        .semibold {
            font-weight: 600;
        }
        .muted {
            color: #475569;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #0f172a;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header > * + * {
            margin-top: 2px;
        }
        .store-name {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }
        .header-sub {
            font-size: 10px;
            color: #475569;
            font-style: italic;
        }
        .header-meta {
            font-size: 10px;
            color: #0f172a;
        }
        .section {
            border-bottom: 1px dashed #0f172a;
            padding-bottom: 8px;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .section-strong {
            border-bottom: 2px dashed #0f172a;
            padding-bottom: 8px;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }
        .row + .row {
            margin-top: 3px;
        }
        .nowrap {
            white-space: nowrap;
        }
        .item-row + .item-row {
            margin-top: 6px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            font-weight: 700;
            font-size: 14px;
            padding-top: 4px;
            margin-top: 4px;
        }
        .footer {
            margin-top: 10px;
            padding-top: 4px;
            text-align: center;
            font-size: 10px;
            line-height: 1.35;
            color: #334155;
        }
        @media print {
            body {
                padding: 0;
                margin: 0 auto;
                width: {{ $maxWidth }};
                max-width: {{ $maxWidth }};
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
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer; margin-left: 8px;">TUTUP</button>
        <hr style="margin-top: 12px;">
    </div>

    @php
        $headerNote = $strukHeaderText ?? $sale->resolveReceiptHeader($setting);
        $footerNote = $strukFooterText ?? ($sale->resolveReceiptFooter($setting) ?: 'Terima Kasih atas Kunjungan Anda.');
    @endphp

    <!-- Header Toko -->
    <div class="header">
        @if ($strukShowLogo && !empty($sale->branch->logo_path))
            <div style="margin-bottom: 4px;">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($sale->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; object-fit: contain;">
            </div>
        @endif
        <div class="store-name">{{ $strukDisplayName }}</div>
        @if (!empty($headerNote))
            <div class="header-sub">{!! nl2br(e($headerNote)) !!}</div>
        @endif
        <div class="header-meta">{{ $sale->branch->name }}</div>
        @if (!empty($sale->branch->address))
            <div class="header-meta muted">{{ $sale->branch->address }}</div>
        @endif
        <div class="header-meta">Telp: {{ $sale->branch->phone }}</div>
    </div>

    <!-- Meta Transaksi -->
    <div class="section">
        <div class="row">
            <span>No:</span>
            <span class="bold text-right">{{ $sale->invoice_number }}</span>
        </div>
        <div class="row">
            <span>Tgl:</span>
            <span class="text-right nowrap">{{ $sale->created_at->format('d/m/Y H:i') }}</span>
        </div>
        @if ($strukShowCashier)
            <div class="row">
                <span>Kasir:</span>
                <span class="text-right">{{ $sale->receipt_cashier_name }}</span>
            </div>
        @endif
        @if ($strukShowCustomer)
            <div class="row">
                <span>Pelanggan:</span>
                <span class="text-right">{{ $sale->customer ? $sale->customer->name : 'Umum / Walk-in' }}</span>
            </div>
        @endif
    </div>

    <!-- Rincian Item -->
    <div class="section">
        @php $totalItemsQty = 0; @endphp
        @foreach ($sale->items as $item)
            @php $totalItemsQty += $item->quantity; @endphp
            <div class="item-row">
                <div>
                    @if (!empty($item->variant?->sku))
                        <span class="muted">[{{ $item->variant->sku }}]</span>
                    @endif
                    {{ $item->variant->product->name }} {{ $item->variant->name ? '('.$item->variant->name.')' : '' }}
                </div>
                <div class="row">
                    <span class="nowrap">{{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span class="nowrap semibold">Rp {{ number_format($item->total_price, 0, ',', '.') }}</span>
                </div>
                @if ($item->discount_amount > 0)
                    <div class="row muted" style="font-size: 10px;">
                        <span>(Diskon Item)</span>
                        <span class="nowrap">-Rp {{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if (filled(trim((string) ($item->notes ?? ''))))
                    <div class="muted" style="font-size: 10px; font-style: italic; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; margin-top: 2px;">
                        Catatan: {{ trim((string) $item->notes) }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Ringkasan Total -->
    <div class="section-strong">
        <div class="row">
            <span>Subtotal:</span>
            <span class="nowrap">Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</span>
        </div>
        @if ($sale->discount_amount > 0)
            <div class="row">
                <span>Diskon:</span>
                <span class="nowrap">-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if ($strukShowTax && $sale->tax_amount > 0)
            <div class="row">
                <span>PPN (11%):</span>
                <span class="nowrap">Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="total-row">
            <span>Total:</span>
            <span class="nowrap">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</span>
        </div>
        <div class="row" style="margin-top: 4px; font-size: 10px;">
            <span class="muted">Total Qty:</span>
            <span class="semibold">{{ $totalItemsQty }} Item</span>
        </div>
    </div>

    <!-- Metode & Rincian Bayar -->
    <div class="section">
        @php
            $journalEntry = \App\Models\JournalEntry::with('items.account')->where('reference_type', 'Sales')->where('reference_id', $sale->id)->first();
            $journalPayments = [];
            if ($journalEntry) {
                foreach ($journalEntry->items as $ji) {
                    if ($ji->debit > 0 && $ji->account && $ji->account->classification === 'asset') {
                        $journalPayments[] = [
                            'name' => $ji->account->name,
                            'notes' => $ji->notes,
                            'amount' => $ji->debit
                        ];
                    }
                }
            }
        @endphp

        @if (!empty($journalPayments))
            @foreach ($journalPayments as $jp)
                @php
                    $paymentName = $jp['name'];
                    if (strtolower($paymentName) === 'kas') {
                        $paymentName = 'Cash';
                    }
                @endphp
                <div class="row">
                    <span>{{ $paymentName }}:</span>
                    <span class="nowrap semibold">Rp {{ number_format($jp['amount'], 0, ',', '.') }}</span>
                </div>
            @endforeach
        @else
            <div class="row">
                <span>Pembayaran:</span>
                @php
                    $receiptPaymentDisplay = $sale->payment_method_display;
                @endphp
                <span class="bold">{{ strtoupper($receiptPaymentDisplay) === 'KAS' ? 'CASH' : strtoupper($receiptPaymentDisplay) }}</span>
            </div>
        @endif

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

        @if ($sale->status === 'pending' || (str_contains(strtolower($sale->payment_method), 'piutang') && !str_contains(strtolower($sale->payment_method), 'lunas')))
            <div class="row bold" style="margin-top: 4px; color: #b45309;">
                <span>Status:</span>
                <span>BELUM LUNAS (PIUTANG)</span>
            </div>
        @endif
    </div>

    @php
        $serviceOrders = \App\Models\ServiceOrder::where('sale_id', $sale->id)->get();
    @endphp

    @if ($serviceOrders->isNotEmpty())
        <div class="section">
            <div class="text-center bold" style="font-size: 11px; margin-bottom: 6px;">INFORMASI BARANG SERVICE</div>
            @foreach ($serviceOrders as $so)
                <div style="padding-top: 4px; border-top: 1px dashed #94a3b8; margin-top: 4px;">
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

    @if ($sale->receipt_sales_rep_name)
        <div class="section">
            <div class="row">
                <span>Sales:</span>
                <span class="text-right">{{ $sale->receipt_sales_rep_name }}</span>
            </div>
        </div>
    @endif

    <div class="footer">
        {!! nl2br(e($footerNote)) !!}
    </div>

</body>
</html>
