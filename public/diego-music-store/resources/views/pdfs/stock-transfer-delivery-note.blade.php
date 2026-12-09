<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan Transfer {{ $transfer->transfer_number }}</title>
    <style>
        @page { margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.45;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .muted { color: #64748b; }
        .doc-banner {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            text-align: center;
            font-weight: bold;
            padding: 7px;
            border-radius: 6px;
            letter-spacing: 0.8px;
            font-size: 12px;
            margin-bottom: 14px;
        }
        .store-title { font-size: 17px; font-weight: bold; color: #0f172a; margin-bottom: 2px; }
        .divider { border-top: 1px solid #cbd5e1; margin: 12px 0; }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 9px 11px;
        }
        .info-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .items-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            padding: 7px 6px;
            text-align: left;
            font-size: 10px;
        }
        .items-table td {
            border: 1px solid #e2e8f0;
            padding: 6px;
            vertical-align: top;
        }
        .sig-table { margin-top: 28px; }
        .sig-table td {
            width: 25%;
            text-align: center;
            vertical-align: top;
            padding: 0 6px;
        }
        .sig-role { font-weight: bold; font-size: 10.5px; color: #0f172a; }
        .sig-space { height: 58px; }
        .sig-name {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: bold;
            font-size: 10px;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="doc-banner">SURAT JALAN TRANSFER ANTAR CABANG</div>

    <table>
        <tr>
            <td style="width: 60%; vertical-align: top;">
                @if ($showLogo)
                    <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: {{ $logoSize }}px; max-width: 170px; margin-bottom: 5px; display: block;">
                @endif
                <div class="store-title">{{ $storeDisplayName }}</div>
                @if (! empty($headerNote))
                    <div class="muted" style="font-style: italic; margin-bottom: 2px;">{!! nl2br(e($headerNote)) !!}</div>
                @endif
                @if ($fromBranch?->address)
                    <div class="muted">{{ $fromBranch->address }}</div>
                @endif
                @if ($fromBranch?->phone)
                    <div class="muted">Telp: {{ $fromBranch->phone }}</div>
                @endif
            </td>
            <td style="width: 40%; vertical-align: top; text-align: right;">
                <div style="font-size: 13px; font-weight: bold; color: #1d4ed8;">No. {{ $transfer->transfer_number }}</div>
                <div>Tanggal: <span class="bold">{{ $transfer->transfer_date?->format('d/m/Y') ?? '-' }}</span></div>
                <div>Status: <span class="bold">{{ strtoupper((string) $transfer->status) }}</span></div>
                <div>Total Qty: <span class="bold">{{ number_format((int) $transfer->total_qty, 0, ',', '.') }} Unit</span></div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table style="margin-bottom: 14px;">
        <tr>
            <td style="width: 50%; padding-right: 8px; vertical-align: top;">
                <div class="info-card">
                    <div class="info-label">Cabang Pengirim (Asal)</div>
                    <div class="bold" style="font-size: 12px;">{{ $fromBranch?->name ?? '-' }}</div>
                    @if ($fromBranch?->address)
                        <div class="muted" style="font-size: 10px;">{{ $fromBranch->address }}</div>
                    @endif
                    @if ($fromBranch?->phone)
                        <div class="muted" style="font-size: 10px;">Telp: {{ $fromBranch->phone }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 50%; padding-left: 8px; vertical-align: top;">
                <div class="info-card">
                    <div class="info-label">Cabang Penerima (Tujuan)</div>
                    <div class="bold" style="font-size: 12px;">{{ $toBranch?->name ?? '-' }}</div>
                    @if ($toBranch?->address)
                        <div class="muted" style="font-size: 10px;">{{ $toBranch->address }}</div>
                    @endif
                    @if ($toBranch?->phone)
                        <div class="muted" style="font-size: 10px;">Telp: {{ $toBranch->phone }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 32px; text-align: center;">No</th>
                <th style="width: 110px;">SKU</th>
                <th>Nama Barang</th>
                <th style="width: 75px; text-align: center;">Qty Kirim</th>
                <th style="width: 65px; text-align: center;">Satuan</th>
                <th style="width: 90px; text-align: center;">Cek Fisik</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td style="font-family: 'DejaVu Sans Mono', monospace; font-size: 10px;">{{ $row['sku'] }}</td>
                    <td>
                        <span class="bold">{{ $row['name'] }}</span>
                        @if ($row['variant'])
                            <div class="muted" style="font-size: 9.5px;">Varian: {{ $row['variant'] }}</div>
                        @endif
                    </td>
                    <td class="text-center bold">{{ number_format($row['qty'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ $row['unit'] }}</td>
                    <td class="text-center">
                        {{ $row['qty_received'] !== null ? number_format($row['qty_received'], 0, ',', '.') : '[    ]' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (! empty($transfer->description))
        <div class="info-card" style="margin-top: 12px;">
            <div class="info-label">Catatan Pengiriman</div>
            <div>{!! nl2br(e($transfer->description)) !!}</div>
        </div>
    @endif

    <!-- Blok Konfirmasi 4 Tanda Tangan -->
    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role">Manager Toko</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ filled($signers['manager']) ? $signers['manager'] : '( ........................ )' }}</div>
            </td>
            <td>
                <div class="sig-role">Bag. Gudang</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ filled($signers['warehouse']) ? $signers['warehouse'] : '( ........................ )' }}</div>
            </td>
            <td>
                <div class="sig-role">Supir</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ filled($signers['driver']) ? $signers['driver'] : '( ........................ )' }}</div>
            </td>
            <td>
                <div class="sig-role">Penerima</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ filled($signers['receiver']) ? $signers['receiver'] : '( ........................ )' }}</div>
            </td>
        </tr>
    </table>

    @if (! empty($footerNote))
        <div class="muted text-center" style="margin-top: 18px; font-size: 9.5px; font-style: italic;">
            {!! nl2br(e($footerNote)) !!}
        </div>
    @endif
</body>
</html>

