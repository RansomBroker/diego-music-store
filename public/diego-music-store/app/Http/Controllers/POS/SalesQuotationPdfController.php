<?php

namespace App\Http\Controllers\POS;

use App\Actions\Sales\GenerateSalesQuotationPdf;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\SalesQuotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SalesQuotationPdfController extends Controller
{
    public function show(SalesQuotation $salesQuotation, Request $request, GenerateSalesQuotationPdf $generator)
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $canViewFo = PermissionHelper::canAccessFrontofficeFeature($user, 'fo.sales_quotations.view');
        $canViewBo = PermissionHelper::canAccessBackofficeFeature($user, 'bo.sales_quotations.view');
        abort_unless($canViewFo || $canViewBo, 403);

        $activeBranchId = BranchHelper::getActiveBranchId();
        abort_unless((int) $salesQuotation->branch_id === (int) $activeBranchId, 403);

        $generated = $generator->execute($salesQuotation);

        if ($request->query('mode') === 'html') {
            return view('pos.sales-quotation-pdf', $generated['data']);
        }

        if ($request->boolean('download')) {
            return $generated['pdf']->download($generated['filename']);
        }

        return $generated['pdf']->stream($generated['filename']);
    }
}

