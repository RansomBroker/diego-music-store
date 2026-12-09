<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockOpnameAssignmentExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function __construct(
        private readonly array $rows,
        private readonly string $sheetTitle = 'Daftar Stok Opname',
    ) {}

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '-', $this->sheetTitle) ?: 'Stok Opname', 0, 31);
    }

    public function headings(): array
    {
        return [
            'No',
            'Lokasi',
            'Kategori Tugas',
            'Karyawan',
            'SKU',
            'Nama Barang',
            'Kategori Produk',
            'Stok Sistem',
            'Hitungan Fisik',
            'Selisih',
        ];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $idx => $row) {
            $out[] = [
                $idx + 1,
                $row['location'] ?? '-',
                $row['assigned_categories'] ?? 'Semua Kategori',
                $row['assignee'] ?? '-',
                $row['sku'] ?? '-',
                $row['product_name'] ?? '-',
                $row['category'] ?? 'Umum',
                $row['system_qty'] !== null ? $row['system_qty'] : '',
                $row['physical_qty'] !== null ? $row['physical_qty'] : '',
                $row['difference'] !== null ? $row['difference'] : '',
            ];
        }

        return $out;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

