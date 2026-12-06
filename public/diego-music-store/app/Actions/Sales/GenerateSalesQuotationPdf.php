<?php

namespace App\Actions\Sales;

use App\Models\ReceiptSetting;
use App\Models\SalesQuotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateSalesQuotationPdf
{
    /**
     * Build resolved view data + DomPDF instance using the branch's ReceiptSetting ('penawaran').
     *
     * @return array{pdf: \Barryvdh\DomPDF\PDF, data: array<string, mixed>, filename: string}
     */
    public function execute(SalesQuotation $salesQuotation): array
    {
        $salesQuotation->loadMissing([
            'branch',
            'customer',
            'createdBy',
            'items.productVariant.product.unit',
            'items.unit',
        ]);

        $setting = ReceiptSetting::where('branch_id', $salesQuotation->branch_id)->first();
        $catCfg = $setting
            ? $setting->getCategoryConfig('penawaran')
            : ReceiptSetting::defaultCategorySettings('A4')['penawaran'];

        $paperWidth = $catCfg['paper_width'] ?: 'A4';
        $logoSize = (int) ($catCfg['logo_size'] ?? 56);
        $branch = $salesQuotation->branch;

        $logoBase64 = null;
        if ((bool) ($catCfg['show_logo'] ?? true) && ! empty($branch?->logo_path)) {
            try {
                if (Storage::disk('public')->exists($branch->logo_path)) {
                    $raw = Storage::disk('public')->get($branch->logo_path);
                    $ext = strtolower(pathinfo($branch->logo_path, PATHINFO_EXTENSION) ?: 'png');
                    $mime = $ext === 'jpg' ? 'image/jpeg' : "image/{$ext}";
                    $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            } catch (\Throwable) {
                $logoBase64 = null;
            }
        }

        $data = [
            'quotation' => $salesQuotation,
            'branch' => $branch,
            'catCfg' => $catCfg,
            'paperWidth' => $paperWidth,
            'logoSize' => $logoSize,
            'logoBase64' => $logoBase64,
            'storeDisplayName' => filled($catCfg['store_display_name'] ?? null)
                ? $catCfg['store_display_name']
                : ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store')),
            'headerNote' => $setting
                ? (filled($catCfg['header_text'] ?? null) ? $catCfg['header_text'] : null)
                : ($branch?->receipt_header ?: null),
            'footerNote' => $setting
                ? (filled($catCfg['footer_text'] ?? null) ? $catCfg['footer_text'] : null)
                : ($branch?->receipt_footer ?: null),
            'invoiceFooterNotes' => filled($catCfg['invoice_footer_notes'] ?? null)
                ? $catCfg['invoice_footer_notes']
                : null,
            'showLogo' => (bool) ($catCfg['show_logo'] ?? true) && ! empty($logoBase64),
            'showCashier' => (bool) ($catCfg['show_cashier'] ?? true),
            'showCustomer' => (bool) ($catCfg['show_customer'] ?? true),
            'showTaxDetails' => (bool) ($catCfg['show_tax_details'] ?? true),
        ];

        $pdf = Pdf::loadView('pos.sales-quotation-pdf', $data);

        match ($paperWidth) {
            '58mm' => $pdf->setPaper([0, 0, 164.41, 620], 'portrait'),
            '80mm' => $pdf->setPaper([0, 0, 226.77, 680], 'portrait'),
            'A5' => $pdf->setPaper('a5', 'portrait'),
            'Letter' => $pdf->setPaper('letter', 'portrait'),
            default => $pdf->setPaper('a4', 'portrait'),
        };

        return [
            'pdf' => $pdf,
            'data' => $data,
            'filename' => 'Penawaran-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $salesQuotation->quotation_number) . '.pdf',
        ];
    }
}

