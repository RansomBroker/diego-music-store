<?php

namespace App\Actions\Sales;

use App\Models\Branch;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class GenerateSaleDocumentPdf
{
    public function executeForSale(Sale $sale, string $format = 'struk'): Response
    {
        $sale->loadMissing([
            'branch',
            'customer',
            'salesRep',
            'creator',
            'cashSession.user',
            'payments.paymentMethod.parent',
            'items.variant.product',
            'items.salesRep',
        ]);

        $normalizedFormat = $this->normalizeFormat($format, 'struk');
        if ($normalizedFormat === 'bill' && $sale->status !== 'pending') {
            $normalizedFormat = 'struk';
        }
        $setting = ReceiptSetting::where('branch_id', $sale->branch_id)->first();
        $safeInvoice = $this->sanitizeFilenamePart((string) $sale->invoice_number);

        if ($normalizedFormat === 'struk') {
            $strukCfg = $setting
                ? $setting->getCategoryConfig('struk')
                : ReceiptSetting::defaultCategorySettings('80mm')['struk'];
            $paperWidth = (string) ($strukCfg['paper_width'] ?? '80mm');

            $pdf = Pdf::loadView('pos.receipt-pdf', [
                'sale' => $sale,
                'setting' => $setting,
            ]);
            $this->applyPaperSize($pdf, $paperWidth, $sale->items->count(), 'struk');

            return $this->streamPdf($pdf, "Struk-{$safeInvoice}.pdf", $paperWidth);
        }

        $draft = $this->buildDraftFromSale($sale);

        return $this->renderDraftPdf($draft, $normalizedFormat, $setting, false, $sale->status);
    }

    public function executeForTestInvoice(Branch $branch, ?ReceiptSetting $setting = null): Response
    {
        $setting ??= ReceiptSetting::where('branch_id', $branch->id)->first();
        $invCfg = $setting
            ? $setting->getCategoryConfig('invoice')
            : ReceiptSetting::defaultCategorySettings('A5')['invoice'];
        $showTax = (bool) ($invCfg['show_tax_details'] ?? true);

        $subtotal = 1750000;
        $taxAmount = $showTax ? (int) round($subtotal * 0.11) : 0;
        $grandTotal = $subtotal + $taxAmount;

        $sampleItem = (object) [
            'quantity' => 1,
            'unit_price' => $subtotal,
            'discount_amount' => 0,
            'total_price' => $subtotal,
            'notes' => 'Contoh cetak invoice PDF via Diego Print Agent',
            'variant' => (object) [
                'name' => 'Natural',
                'product' => (object) [
                    'name' => 'Gitar Yamaha F310',
                ],
            ],
        ];

        $draft = (object) [
            'invoice_number' => 'INV-TEST-0001',
            'created_at' => now(),
            'branch' => $branch,
            'customer_name' => 'Pelanggan Uji Coba',
            'cashier_name' => Auth::user()?->name ?? 'Kasir Demo',
            'salesRep' => Auth::user() ?? (object) ['name' => 'Sales Demo'],
            'items' => [$sampleItem],
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
            'payment_method' => 'Cash',
        ];

        return $this->renderDraftPdf($draft, 'invoice', $setting, false, 'completed');
    }

    public function executeForDraft(object $draft, string $format = 'bill'): Response
    {
        $normalizedFormat = $this->normalizeFormat($format, 'bill');
        if ($normalizedFormat === 'struk') {
            $normalizedFormat = 'bill';
        }

        $branchId = $draft->branch?->id ?? null;
        $setting = $branchId ? ReceiptSetting::where('branch_id', $branchId)->first() : null;

        return $this->renderDraftPdf($draft, $normalizedFormat, $setting, true, null);
    }

    public function buildDraftFromSale(Sale $sale): object
    {
        return (object) [
            'invoice_number' => $sale->invoice_number,
            'created_at' => $sale->created_at ?? now(),
            'branch' => $sale->branch,
            'customer_name' => $sale->customer ? $sale->customer->name : 'Umum / Walk-in',
            'cashier_name' => $sale->receipt_cashier_name,
            'salesRep' => $sale->salesRep ?? Auth::user(),
            'items' => $sale->items,
            'subtotal' => (int) $sale->subtotal,
            'discount_amount' => (int) $sale->discount_amount,
            'tax_amount' => (int) $sale->tax_amount,
            'grand_total' => (int) $sale->grand_total,
            'payment_method' => $sale->payment_method_display ?: 'LUNAS / CASH',
        ];
    }

    private function renderDraftPdf(
        object $draft,
        string $format,
        ?ReceiptSetting $setting,
        bool $isDraft,
        ?string $saleStatus
    ): Response {
        $categoryKey = in_array($format, ['bill', 'invoice', 'penawaran'], true) ? $format : 'bill';
        $catCfg = $setting
            ? $setting->getCategoryConfig($categoryKey)
            : ReceiptSetting::defaultCategorySettings($categoryKey === 'bill' ? '80mm' : ($categoryKey === 'invoice' ? 'A5' : 'A4'))[$categoryKey];
        $paperWidth = (string) ($catCfg['paper_width'] ?? ($categoryKey === 'bill' ? '80mm' : ($categoryKey === 'invoice' ? 'A5' : 'A4')));
        $items = $draft->items ?? [];
        $itemCount = is_countable($items) ? count($items) : 0;

        $pdf = Pdf::setOption('isRemoteEnabled', false)
            ->loadView('pos.receipt-draft-pdf', [
                'draft' => $draft,
                'format' => $categoryKey,
                'setting' => $setting,
                'catCfg' => $catCfg,
                'isDraft' => $isDraft,
                'saleStatus' => $saleStatus,
            ]);

        $this->applyPaperSize($pdf, $paperWidth, $itemCount, $categoryKey);

        $prefix = match ($categoryKey) {
            'invoice' => 'Invoice',
            'penawaran' => 'Penawaran',
            default => 'Bill',
        };
        $safeInvoice = $this->sanitizeFilenamePart((string) ($draft->invoice_number ?? 'DOK'));

        return $this->streamPdf($pdf, "{$prefix}-{$safeInvoice}.pdf", $paperWidth);
    }

    public function executeOperationalForSale(Sale $sale): Response
    {
        $sale->loadMissing([
            'branch',
            'customer',
            'salesRep',
            'creator',
            'items' => fn ($q) => $q->whereNotNull('operational_type')->with(['variant.product', 'salesRep']),
        ]);

        $setting = ReceiptSetting::where('branch_id', $sale->branch_id)->first();
        $catCfg = $setting
            ? $setting->getCategoryConfig('invoice')
            : ReceiptSetting::defaultCategorySettings('A5')['invoice'];

        $items = $sale->items;
        $nominalTotal = $items->sum(fn ($it) => (int) $it->unit_price * (int) $it->quantity);
        $documentTitle = \App\Models\OperationalType::resolveDocumentTitleForSale($sale);

        $pdf = Pdf::setOption('isRemoteEnabled', false)
            ->loadView('pos.operational-invoice-pdf', [
                'sale' => $sale,
                'items' => $items,
                'nominalTotal' => (int) $nominalTotal,
                'documentTitle' => $documentTitle,
                'setting' => $setting,
                'catCfg' => $catCfg,
            ]);

        $paperWidth = (string) ($catCfg['paper_width'] ?? 'A5');
        $resolvedPaperWidth = in_array($paperWidth, ['A4', 'A5', 'Letter'], true) ? $paperWidth : 'A5';
        $this->applyPaperSize($pdf, $resolvedPaperWidth, $items->count(), 'invoice');

        $safeInvoice = $this->sanitizeFilenamePart((string) $sale->invoice_number);

        return $this->streamPdf($pdf, "Operasional-{$safeInvoice}.pdf", $resolvedPaperWidth);
    }

    private function applyPaperSize($pdf, string $paperWidth, int $itemCount, string $format): void
    {
        if ($paperWidth === '58mm') {
            $height = max(440, 260 + ($itemCount * 45));
            $pdf->setPaper([0, 0, 164.41, $height], 'portrait');

            return;
        }

        if ($paperWidth === '80mm') {
            $height = max(480, 260 + ($itemCount * 45));
            $pdf->setPaper([0, 0, 226.77, $height], 'portrait');

            return;
        }

        if ($paperWidth === 'A5') {
            $pdf->setPaper('a5', 'portrait');

            return;
        }

        if ($paperWidth === 'Letter') {
            $pdf->setPaper('letter', 'portrait');

            return;
        }

        $pdf->setPaper('a4', 'portrait');
    }

    private function normalizeFormat(string $format, string $default): string
    {
        $normalized = strtolower(trim($format));

        return in_array($normalized, ['struk', 'bill', 'invoice', 'penawaran'], true)
            ? $normalized
            : $default;
    }

    private function sanitizeFilenamePart(string $value): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_-]/', '-', trim($value));

        return $clean !== '' ? $clean : 'document';
    }

    private function streamPdf($pdf, string $filename, ?string $paperWidth = null): Response
    {
        $headers = ['Content-Type' => 'application/pdf'];
        if ($paperWidth !== null && $paperWidth !== '') {
            $headers['X-Document-Paper-Size'] = $paperWidth;
        }

        return response()->streamDownload(
            static fn () => print($pdf->output()),
            $filename,
            $headers
        );
    }
}

