<?php

namespace App\Http\Controllers\POS;

use App\Actions\Sales\GenerateSaleDocumentPdf;
use App\Http\Controllers\Controller;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use App\Models\ServiceOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class POSReceiptController extends Controller
{
    /**
     * Show the printable thermal receipt, bill, or invoice for a specific sale.
     */
    public function show(Sale $sale, Request $request, GenerateSaleDocumentPdf $pdfGenerator)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.print', 'fo.transactions.view']), 403);
        abort_unless((int) $sale->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product', 'items.salesRep']);

        $format = strtolower(trim((string) $request->query('format', 'struk')));
        if ($format === 'invoice' || ($format === 'bill' && $sale->status === 'pending')) {
            return view('pos.receipt-draft', [
                'draft' => $pdfGenerator->buildDraftFromSale($sale),
                'format' => $format,
                'sale' => $sale,
            ]);
        }

        return view('pos.receipt', [
            'sale' => $sale,
        ]);
    }

    /**
     * Download PDF for a persisted sale document (struk, bill, or invoice).
     */
    public function downloadPdf(Sale $sale, Request $request, GenerateSaleDocumentPdf $pdfGenerator)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.print', 'fo.transactions.view']), 403);
        abort_unless((int) $sale->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        $format = (string) $request->query('format', 'struk');

        return $pdfGenerator->executeForSale($sale, $format);
    }

    /**
     * Show the printable Operational Stock Detail / Invoice with nominal selling values.
     */
    public function operational(Sale $sale)
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.print', 'fo.transactions.view', 'fo.reports.operational']), 403);
        abort_unless((int) $sale->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        $sale->load([
            'branch',
            'customer',
            'salesRep',
            'creator',
            'items' => fn ($q) => $q->whereNotNull('operational_type')->with(['variant.product', 'salesRep']),
        ]);

        abort_if($sale->items->isEmpty(), 404, 'Transaksi ini tidak memiliki item operasional.');

        $setting = ReceiptSetting::where('branch_id', $sale->branch_id)->first();
        $catCfg = $setting
            ? $setting->getCategoryConfig('invoice')
            : ReceiptSetting::defaultCategorySettings('A4')['invoice'];

        $nominalTotal = $sale->items->sum(fn ($it) => (int) $it->unit_price * (int) $it->quantity);
        $documentTitle = \App\Models\OperationalType::resolveDocumentTitleForSale($sale);

        return view('pos.operational-invoice', [
            'sale' => $sale,
            'items' => $sale->items,
            'nominalTotal' => (int) $nominalTotal,
            'documentTitle' => $documentTitle,
            'setting' => $setting,
            'catCfg' => $catCfg,
        ]);
    }

    /**
     * Download PDF for Operational Stock Detail / Invoice with nominal selling values.
     */
    public function downloadOperationalPdf(Sale $sale, GenerateSaleDocumentPdf $pdfGenerator)
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.print', 'fo.transactions.view', 'fo.reports.operational']), 403);
        abort_unless((int) $sale->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        $hasOp = $sale->items()->whereNotNull('operational_type')->exists();
        abort_if(! $hasOp, 404, 'Transaksi ini tidak memiliki item operasional.');

        return $pdfGenerator->executeOperationalForSale($sale);
    }

    /**
     * Return clean thermal plain-text receipt formatted according to branch ReceiptSetting
     * for Direct Print Agent (ESC/POS).
     */
    public function rawText(Sale $sale, Request $request)
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.print', 'fo.transactions.view']), 403);
        abort_unless((int) $sale->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'cashSession.user', 'payments.paymentMethod.parent', 'items.variant.product', 'items.salesRep']);

        $setting = \App\Models\ReceiptSetting::where('branch_id', $sale->branch_id)->first();

        if ($request->query('format') === 'json' || $request->wantsJson()) {
            $strukCfg = $setting
                ? $setting->getCategoryConfig('struk')
                : ReceiptSetting::defaultCategorySettings($setting?->paper_width ?: '80mm')['struk'];
            $showLogo = (bool) ($strukCfg['show_logo'] ?? true) && ! empty($sale->branch?->logo_path);
            $rawText = \App\Helpers\ReceiptFormatterHelper::formatThermalText($sale, $setting, $showLogo);

            return response()->json([
                'raw_text' => $rawText,
                'receipt_data' => \App\Helpers\ReceiptFormatterHelper::buildStructuredReceiptData($sale, $setting, $showLogo),
                'show_logo' => $showLogo,
                'logo_url' => $showLogo ? \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoUrl($sale->branch->logo_path) : null,
                'logo_data_uri' => $showLogo ? \App\Helpers\ReceiptFormatterHelper::resolveLogoDataUri($sale->branch->logo_path) : null,
                'logo_size' => (int) ($strukCfg['logo_size'] ?? 44),
                'paper_width' => (string) ($strukCfg['paper_width'] ?? $setting?->paper_width ?? '80mm'),
            ]);
        }

        $rawText = \App\Helpers\ReceiptFormatterHelper::formatThermalText($sale, $setting);

        return response($rawText, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Build a normalized draft object and format from base64-encoded query payload.
     *
     * @return array{draft: object, format: string}
     */
    private function buildDraftFromRequest(Request $request): array
    {
        $data = json_decode(base64_decode((string) $request->query('data')), true);
        if (!$data || !is_array($data)) {
            abort(400, 'Invalid data.');
        }

        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        abort_unless((int) ($data['branch_id'] ?? 0) === (int) $activeBranchId, 403);
        abort_unless(isset($data['cart']) && is_array($data['cart']), 400, 'Invalid cart data.');

        $branch = \App\Models\Branch::findOrFail($activeBranchId);
        $customerName = $data['customer_name'] ?? 'Umum / Walk-in';

        $items = [];
        foreach ($data['cart'] as $item) {
            $variant = \App\Models\ProductVariant::with('product')->find($item['variant_id']);
            if ($variant) {
                $items[] = (object) [
                    'quantity' => $item['qty'],
                    'unit_price' => $item['price'],
                    'total_price' => ($item['price'] * $item['qty']) - ($item['discount_amount'] ?? 0),
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'notes' => $item['notes'] ?? null,
                    'variant' => $variant,
                ];
            }
        }

        $invoiceNumber = !empty($data['invoice_number'])
            ? $data['invoice_number']
            : 'DRAFT-' . now()->format('YmdHis');

        $draft = (object) [
            'invoice_number' => $invoiceNumber,
            'created_at' => now(),
            'branch' => $branch,
            'customer_name' => $customerName,
            'salesRep' => Auth::user(),
            'items' => $items,
            'subtotal' => collect($items)->sum(fn ($i) => ($i->unit_price * $i->quantity) - $i->discount_amount),
            'discount_amount' => intval($data['discount_amount'] ?? 0) + intval($data['point_discount_amount'] ?? 0),
            'tax_amount' => intval($data['tax_amount'] ?? 0),
            'grand_total' => max(0, intval($data['grand_total'] ?? 0)),
            'payment_method' => 'PREVIEW TAGIHAN',
        ];

        return [
            'draft' => $draft,
            'format' => (string) $request->query('format', 'bill'),
        ];
    }

    /**
     * Show the printable draft thermal receipt.
     */
    public function showDraft(Request $request)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.pos.print'), 403);

        $resolved = $this->buildDraftFromRequest($request);

        return view('pos.receipt-draft', $resolved);
    }

    /**
     * Download PDF for a draft bill / invoice / penawaran from POS cart.
     */
    public function downloadDraftPdf(Request $request, GenerateSaleDocumentPdf $pdfGenerator)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.pos.print'), 403);

        $resolved = $this->buildDraftFromRequest($request);

        return $pdfGenerator->executeForDraft($resolved['draft'], $resolved['format']);
    }

    /**
     * Download PDF for a sample test invoice matching the active branch ReceiptSetting.
     */
    public function testInvoicePdf(GenerateSaleDocumentPdf $pdfGenerator)
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.receipt_settings.view', 'fo.pos.print']), 403);

        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $branch = \App\Models\Branch::findOrFail($activeBranchId);
        $setting = ReceiptSetting::where('branch_id', $branch->id)->first();

        return $pdfGenerator->executeForTestInvoice($branch, $setting);
    }

    /**
     * Show the printable service ticket receipt (1 QR Code tracking, without prices).
     */
    public function showServiceTicket(ServiceOrder $serviceOrder)
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized.');
        }

        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(Auth::user(), ['fo.pos.view', 'fo.service.view', 'fo.pos.print']), 403);
        abort_unless(
            \App\Helpers\BranchHelper::getAllowedBranchesQuery()->where('branches.id', $serviceOrder->branch_id)->exists(),
            403
        );

        $serviceOrder->load(['branch', 'customer', 'technician', 'items.variant.product']);
        $setting = ReceiptSetting::where('branch_id', $serviceOrder->branch_id)->first();

        return view('pos.service-ticket', [
            'serviceOrder' => $serviceOrder,
            'setting' => $setting,
        ]);
    }
}
