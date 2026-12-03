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
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $fontSize }};
            line-height: 1.4;
            color: #000;
            background: #fff;
            padding: 16px;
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
            font-weight: bold;
        }
        .header {
            margin-bottom: 15px;
        }
        .store-name {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }
        .double-divider {
            border-top: 2px double #000;
            margin: 8px 0;
        }
        .grid {
            display: flex;
            justify-content: space-between;
        }
        .item-row {
            margin-bottom: 6px;
        }
        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 10px;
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

    <div class="no-print" style="margin-bottom: 20px; text-align: center;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">CETAK</button>
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer; margin-left: 8px;">TUTUP</button>
        <hr>
    </div>

    <div class="header text-center">
        @php
            $headerNote = $strukHeaderText ?? $sale->resolveReceiptHeader($setting);
            $footerNote = $strukFooterText ?? ($sale->resolveReceiptFooter($setting) ?: 'Terima Kasih atas Kunjungan Anda');
        @endphp
        @if ($strukShowLogo && !empty($sale->branch->logo_path))
            <img src="{{ \Illuminate\Support\Facades\Storage::url($sale->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; margin-bottom: 8px;"><br>
        @endif
        <span class="store-name">{{ $strukDisplayName }}</span><br>
        @if (!empty($headerNote))
            <div style="font-size: 11px; font-style: italic; margin-bottom: 4px;">{!! nl2br(e($headerNote)) !!}</div>
        @endif
        <span>{{ $sale->branch->name }}</span><br>
        <span>Telp: {{ $sale->branch->phone }}</span>
    </div>

    <div class="double-divider"></div>

    <div class="grid">
        <span>No. Faktur:</span>
        <span class="bold">{{ $sale->invoice_number }}</span>
    </div>
    <div class="grid">
        <span>Tanggal:</span>
        <span>{{ $sale->created_at->format('d/m/Y H:i') }}</span>
    </div>
    @if ($strukShowCashier)
        <div class="grid">
            <span>Kasir:</span>
            <span>{{ $sale->receipt_cashier_name }}</span>
        </div>
    @endif
    @if ($strukShowCustomer)
        <div class="grid">
            <span>Pelanggan:</span>
            <span>{{ $sale->customer ? $sale->customer->name : 'Umum / Walk-in' }}</span>
        </div>
    @endif

    <div class="divider"></div>

    <!-- Items Section -->
    <div class="bold" style="margin-bottom: 5px;">Rincian Belanja:</div>
    @php $totalItemsQty = 0; @endphp
    @foreach ($sale->items as $item)
        @php $totalItemsQty += $item->quantity; @endphp
        <div class="item-row">
            <div>[{{ $item->variant->sku ?? '-' }}] {{ $item->variant->product->name }} {{ $item->variant->name ? '('.$item->variant->name.')' : '' }}</div>
            <div class="grid">
                <span>  {{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                <span>Rp {{ number_format($item->total_price, 0, ',', '.') }}</span>
            </div>
            @if ($item->discount_amount > 0)
                <div class="grid text-right" style="font-size: 11px; color: #555;">
                    <span>  (Diskon Item)</span>
                    <span>-Rp {{ number_format($item->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>
    @endforeach

    <div class="divider"></div>

    <div class="grid">
        <span>Subtotal:</span>
        <span>Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</span>
    </div>
    @if ($sale->discount_amount > 0)
        <div class="grid">
            <span>Diskon:</span>
            <span>-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
        </div>
    @endif
    @if ($strukShowTax && $sale->tax_amount > 0)
        <div class="grid">
            <span>PPN (11%):</span>
            <span>Rp {{ number_format($sale->tax_amount, 0, ',', '.') }}</span>
        </div>
    @endif
    <div class="double-divider"></div>
    <div class="grid bold" style="font-size: 13px;">
        <span>Total Akhir:</span>
        <span>Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</span>
    </div>
    <div class="divider"></div>
    <div class="grid">
        <span>Total Qty Barang:</span>
        <span class="bold">{{ $totalItemsQty }} Item</span>
    </div>

    <div class="divider"></div>
    <div class="bold" style="margin-bottom: 4px;">Metode & Rincian Bayar:</div>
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
            <div class="grid">
                <span>{{ $paymentName }}:</span>
                <span>Rp {{ number_format($jp['amount'], 0, ',', '.') }}</span>
            </div>
        @endforeach
    @else
        <div class="grid">
            <span>Pembayaran:</span>
            @php
                $receiptPaymentDisplay = $sale->payment_method_display;
            @endphp
            <span class="bold">{{ strtoupper($receiptPaymentDisplay) === 'KAS' ? 'CASH' : strtoupper($receiptPaymentDisplay) }}</span>
        </div>
    @endif

    @if ($sale->usesCashPayment())
        @if ((int) ($sale->paid_amount ?? 0) > 0)
            <div class="grid">
                <span>Dibayar:</span>
                <span>Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="grid bold">
            <span>Kembalian:</span>
            <span>Rp {{ number_format((int) ($sale->change_amount ?? 0), 0, ',', '.') }}</span>
        </div>
    @endif

    @if ($sale->status === 'pending' || (str_contains(strtolower($sale->payment_method), 'piutang') && !str_contains(strtolower($sale->payment_method), 'lunas')))
        <div class="grid bold" style="margin-top: 4px; color: #b45309;">
            <span>Status Transaksi:</span>
            <span>BELUM LUNAS (PIUTANG)</span>
        </div>
    @endif

    @php
        $serviceOrders = \App\Models\ServiceOrder::where('sale_id', $sale->id)->get();
    @endphp

    @if ($serviceOrders->isNotEmpty())
        <div class="double-divider"></div>
        <div class="text-center bold" style="font-size: 11px; margin-bottom: 4px;">INFORMASI BARANG SERVICE</div>
        @foreach ($serviceOrders as $so)
            <div class="divider"></div>
            <div class="grid">
                <span>No. Tiket:</span>
                <span class="bold">{{ $so->ticket_code }}</span>
            </div>
            <div class="grid">
                <span>Unit/Alat:</span>
                <span>{{ $so->device_name }}</span>
            </div>
            <div class="grid">
                <span>Status:</span>
                <span class="bold">{{ $so->status_label }}</span>
            </div>
            <div class="text-center" style="margin-top: 8px; margin-bottom: 8px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode($so->tracking_url) }}" alt="QR Code Tracking" style="width: 80px; height: 80px;"><br>
                <span style="font-size: 9px; word-break: break-all;">Lacak Progress: {{ $so->tracking_url }}</span>
            </div>
        @endforeach
    @endif

    @if ($sale->receipt_sales_rep_name)
        <div class="divider"></div>
        <div class="grid">
            <span>Sales:</span>
            <span>{{ $sale->receipt_sales_rep_name }}</span>
        </div>
    @endif

    <div class="footer">
        {!! nl2br(e($footerNote)) !!}<br><br>
    </div>


</body>
</html>
