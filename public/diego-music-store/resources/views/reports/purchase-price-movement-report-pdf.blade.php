<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pergerakan Harga Beli - {{ now()->format('d/m/Y') }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #111827;
            margin: 0;
            padding: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
            border-bottom: 2px solid #111827;
            padding-bottom: 6px;
        }
        .company-name {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }
        .report-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .report-meta {
            font-size: 9px;
            color: #374151;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th {
            font-size: 8px;
            text-transform: uppercase;
            border-bottom: 1.5px solid #111827;
            padding: 4px;
            text-align: left;
            background-color: #f3f4f6;
        }
        table.data-table td {
            padding: 3.5px 4px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .subtotal-box {
            background-color: #f3f4f6;
            border: 1.5px solid #111827;
            padding: 6px 10px;
            font-weight: bold;
            font-size: 9.5px;
            margin-top: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="company-name">DIEGO MUSIC STORE</div>
        <div class="report-title">LAPORAN PERGERAKAN HARGA BELI BARANG</div>
        <div class="report-meta">
            Cabang: <strong>{{ $data['branch_name'] }}</strong>
            &bull; Golongan: <strong>{{ $data['category'] }}</strong>
            &bull; Supplier: <strong>{{ $data['supplier_name'] }}</strong>
            &bull; Dicetak Pada: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 10%;">SKU</th>
                <th style="width: 22%;">Nama Barang</th>
                <th style="width: 12%;">Golongan</th>
                <th style="width: 8%;" class="text-right">Stok</th>
                @if ($canViewCost)
                    <th style="width: 11%;" class="text-right">Harga Beli (HPP)</th>
                    <th style="width: 11%;" class="text-right">Netto Terakhir</th>
                    <th style="width: 8%;" class="text-center">Perubahan</th>
                @endif
                <th style="width: 14%;">Faktur Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['rows'] as $row)
                <tr>
                    <td class="text-center">{{ $row['no'] }}</td>
                    <td class="font-bold">{{ $row['sku'] }}</td>
                    <td class="font-bold">{{ $row['full_name'] }}</td>
                    <td>{{ $row['category'] }}</td>
                    <td class="text-right font-bold">{{ number_format($row['stock'], 0, ',', '.') }} {{ $row['unit'] }}</td>
                    @if ($canViewCost)
                        <td class="text-right">{{ number_format($row['hpp'], 0, ',', '.') }}</td>
                        <td class="text-right font-bold">
                            {{ $row['last_net_cost'] !== null ? number_format($row['last_net_cost'], 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-center">
                            @if ($row['trend'] === 'up')
                                +{{ number_format($row['price_change_percent'], 1, ',', '.') }}%
                            @elseif ($row['trend'] === 'down')
                                {{ number_format($row['price_change_percent'], 1, ',', '.') }}%
                            @elseif ($row['trend'] === 'same')
                                Tetap
                            @else
                                -
                            @endif
                        </td>
                    @endif
                    <td>
                        @if ($row['purchase_count'] > 0)
                            {{ $row['last_purchase_date'] }} &bull; {{ $row['last_invoice_number'] }} ({{ $row['purchase_count'] }}x)
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canViewCost ? 9 : 6 }}" class="text-center" style="color: #6b7280; font-style: italic;">
                        Tidak ada data pergerakan harga beli sesuai filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="subtotal-box">
        RINGKASAN: {{ number_format($data['total_variants'], 0, ',', '.') }} Variasi Barang
        &bull; {{ number_format($data['variants_with_purchases'], 0, ',', '.') }} Barang Ada Riwayat Beli
        &bull; Total {{ number_format($data['total_purchase_lines'], 0, ',', '.') }} Baris Faktur
    </div>

</body>
</html>

