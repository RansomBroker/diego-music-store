@php
    $setting = $setting ?? \App\Models\ReceiptSetting::where('branch_id', $serviceOrder->branch_id)->first();
    $strukCfg = $setting ? $setting->getCategoryConfig('struk') : \App\Models\ReceiptSetting::defaultCategorySettings('80mm')['struk'];
    $paperWidth = $strukCfg['paper_width'] ?: '80mm';
    $logoSize = (int) ($strukCfg['logo_size'] ?? 44);
    $strukDisplayName = filled($strukCfg['store_display_name'] ?? null) ? $strukCfg['store_display_name'] : ($serviceOrder->branch->store_name ?: 'Diego Music Store');
    $strukHeaderText = $setting && filled($strukCfg['header_text'] ?? null) ? $strukCfg['header_text'] : null;
    $strukFooterText = ($setting && filled($strukCfg['footer_text'] ?? null) ? $strukCfg['footer_text'] : null)
        ?: 'Simpan tiket ini untuk pengambilan & cek progres service.';
    $strukShowLogo = (bool) ($strukCfg['show_logo'] ?? true);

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
    <title>Tiket Service #{{ $serviceOrder->ticket_code }}</title>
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
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: 700; }
        .muted { color: #475569; }
        .header {
            text-align: center;
            border-bottom: 2px dashed #0f172a;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header > * + * { margin-top: 2px; }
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
        .row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }
        .row + .row { margin-top: 3px; }
        .nowrap { white-space: nowrap; }
        .item-row + .item-row { margin-top: 5px; }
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
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 16px; text-align: center;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; cursor: pointer;">CETAK</button>
        <button onclick="window.close()" style="padding: 8px 16px; cursor: pointer; margin-left: 8px;">TUTUP</button>
        <hr style="margin-top: 12px;">
    </div>

    <!-- Header Toko -->
    <div class="header">
        @if ($strukShowLogo && !empty($serviceOrder->branch->logo_path))
            <div style="margin-bottom: 4px;">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($serviceOrder->branch->logo_path) }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 100%; object-fit: contain;">
            </div>
        @endif
        <div class="store-name">{{ $strukDisplayName }}</div>
        @if (!empty($strukHeaderText))
            <div class="header-sub">{!! nl2br(e($strukHeaderText)) !!}</div>
        @endif
        <div class="header-meta">{{ $serviceOrder->branch->name }}</div>
        @if (!empty($serviceOrder->branch->address))
            <div class="header-meta muted">{{ $serviceOrder->branch->address }}</div>
        @endif
        @if (!empty($serviceOrder->branch->phone))
            <div class="header-meta">Telp: {{ $serviceOrder->branch->phone }}</div>
        @endif
    </div>

    <!-- Judul & Meta Tiket -->
    <div class="section">
        <div class="text-center bold" style="font-size: 12px; margin-bottom: 6px; letter-spacing: 0.03em;">
            TIKET SERVICE / TANDA TERIMA
        </div>
        <div class="row">
            <span>No. Tiket:</span>
            <span class="bold text-right">{{ $serviceOrder->ticket_code }}</span>
        </div>
        <div class="row">
            <span>Tanggal:</span>
            <span class="text-right nowrap">{{ $serviceOrder->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="row">
            <span>Pelanggan:</span>
            <span class="bold text-right">{{ $serviceOrder->customer_name }}</span>
        </div>
        @if ($serviceOrder->customer_phone)
            <div class="row">
                <span>No. HP:</span>
                <span class="text-right">{{ $serviceOrder->customer_phone }}</span>
            </div>
        @endif
        <div class="row">
            <span>Unit/Alat:</span>
            <span class="bold text-right">{{ $serviceOrder->device_name }}</span>
        </div>
        <div class="row">
            <span>Teknisi:</span>
            <span class="text-right">{{ $serviceOrder->technician_display_name }}</span>
        </div>
    </div>

    <!-- Daftar Layanan/Item (Tanpa Harga) -->
    @if ($serviceOrder->items->isNotEmpty())
        <div class="section">
            <div class="bold" style="font-size: 10px; margin-bottom: 4px; text-transform: uppercase;">Rincian Layanan / Item:</div>
            @foreach ($serviceOrder->items as $item)
                <div class="item-row">
                    <div>{{ $item->quantity }}x {{ $item->item_name }}</div>
                    @if (!empty($item->notes))
                        <div class="muted" style="font-size: 10px; padding-left: 8px;">Ket: {{ $item->notes }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <!-- 1 QR Code Tracking -->
    <div class="section text-center" style="padding-top: 4px;">
        <div class="bold" style="font-size: 10px; margin-bottom: 6px;">SCAN UNTUK CEK PROGRES SERVICE</div>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data={{ urlencode($serviceOrder->tracking_url) }}" alt="QR Code Tracking" style="width: 110px; height: 110px;"><br>
        <span class="bold" style="font-size: 11px;">{{ $serviceOrder->ticket_code }}</span><br>
        <span class="muted" style="font-size: 9px; word-break: break-all;">{{ $serviceOrder->tracking_url }}</span>
    </div>

    <div class="footer">
        {!! nl2br(e($strukFooterText)) !!}
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 250);
        });
    </script>
</body>
</html>

