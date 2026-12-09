<?php

namespace App\Http\Controllers\BackOffice;

use App\Actions\StockTransfer\GenerateStockTransferDeliveryNotePdf;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StockTransferPdfController extends Controller
{
    public function deliveryNote(StockTransfer $stockTransfer, Request $request, GenerateStockTransferDeliveryNotePdf $generator)
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);
        abort_unless(PermissionHelper::canAccessBackofficeFeature($user, 'bo.stock_transfers.view'), 403);

        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $canAccessTransfer = in_array((int) $stockTransfer->from_branch_id, $allowedBranchIds, true)
            || in_array((int) $stockTransfer->to_branch_id, $allowedBranchIds, true);
        abort_unless($canAccessTransfer, 403);

        $override = [];
        foreach (['manager', 'warehouse', 'driver', 'receiver'] as $key) {
            if ($request->has($key)) {
                $override[$key] = (string) $request->query($key, '');
            }
        }

        $generated = $generator->execute($stockTransfer, $override);

        if ($request->query('mode') === 'html') {
            return view('pdfs.stock-transfer-delivery-note', $generated['data']);
        }

        if ($request->boolean('download')) {
            return $generated['pdf']->download($generated['filename']);
        }

        return $generated['pdf']->stream($generated['filename']);
    }
}

