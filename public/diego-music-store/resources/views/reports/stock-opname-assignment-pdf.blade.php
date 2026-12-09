<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Stok Opname - {{ $period->name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #111827; margin: 0; padding: 14px; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 14px; }
        .header h1 { font-size: 13pt; margin: 0 0 2px 0; text-transform: uppercase; }
        .header .sub { font-size: 8.5pt; color: #374151; }
        .title-box { text-align: center; margin-bottom: 14px; }
        .title-box h2 { font-size: 12pt; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .title-box .meta { font-size: 8.5pt; margin-top: 4px; color: #374151; }
        .section { margin-bottom: 18px; page-break-inside: avoid; }
        .section-bar { background: #f3f4f6; border: 1px solid #9ca3af; border-bottom: none; padding: 6px 8px; font-size: 8.5pt; }
        .section-bar strong { color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #9ca3af; padding: 4px 6px; font-size: 8.5pt; }
        th { background: #e5e7eb; text-align: left; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .empty { text-align: center; font-style: italic; color: #6b7280; padding: 10px; }
    </style>
</head>
<body>
    @php
        $receiptSetting = \App\Models\ReceiptSetting::where('branch_id', $branch?->id)->first();
        $storeName = $receiptSetting?->store_name ?: ($branch?->store_name ?: ($branch?->name ?: 'DIEGO MUSIC STORE'));
        $storeAddress = $receiptSetting?->store_address ?: ($branch?->address ?: '-');
        $storePhone = $receiptSetting?->store_phone ?: ($branch?->phone ?: '-');
    @endphp

    <div class="header">
        <h1>{{ $storeName }}</h1>
        <div class="sub">Cabang: {{ $branch?->name ?? '-' }} | {{ $storeAddress }} | Telp: {{ $storePhone }}</div>
    </div>

    <div class="title-box">
        <h2>Daftar Lembar Kerja Stok Opname</h2>
        <div class="meta">
            Periode: <strong>{{ $period->name }}</strong>
            ({{ $period->period?->translatedFormat('F Y') ?? '-' }})
            &nbsp;|&nbsp; Dicetak: {{ $generated_at->format('d/m/Y H:i') }}
        </div>
    </div>

    @forelse ($sections as $section)
        <div class="section">
            <div class="section-bar">
                <strong>Lokasi:</strong> {{ $section['location'] }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Kategori Tugas:</strong> {{ $section['category_label'] }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Karyawan:</strong> {{ $section['assignee'] }}
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <strong>Total SKU:</strong> {{ count($section['rows']) }}
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 28px;" class="text-center">No</th>
                        <th style="width: 110px;">SKU</th>
                        <th>Nama Barang</th>
                        <th style="width: 110px;">Kategori</th>
                        <th style="width: 70px;" class="text-right">Stok Sistem</th>
                        <th style="width: 75px;" class="text-right">Fisik</th>
                        <th style="width: 65px;" class="text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($section['rows'] as $i => $row)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>{{ $row['sku'] }}</td>
                            <td>{{ $row['product_name'] }}</td>
                            <td>{{ $row['category'] }}</td>
                            <td class="text-right">{{ $row['system_qty'] !== null ? number_format($row['system_qty'], 0, ',', '.') : '' }}</td>
                            <td class="text-right">{{ $row['physical_qty'] !== null ? number_format($row['physical_qty'], 0, ',', '.') : '' }}</td>
                            <td class="text-right">{{ $row['difference'] !== null ? number_format($row['difference'], 0, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">Tidak ada barang fisik yang sesuai kategori penugasan ini pada cabang aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @empty
        <p class="empty">Belum ada penugasan lokasi/kategori pada periode ini.</p>
    @endforelse
</body>
</html>

