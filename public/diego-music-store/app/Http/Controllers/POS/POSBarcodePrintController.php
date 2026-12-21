<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class POSBarcodePrintController extends Controller
{
    private function resolvePayload(Request $request): array
    {
        $payload = null;

        if ($request->filled('token')) {
            $payload = cache()->get($request->query('token'));
        } elseif ($request->filled('data')) {
            $decoded = base64_decode($request->query('data'), true);
            $payload = $decoded ? json_decode($decoded, true) : null;
        }

        if (!$payload || !is_array($payload)) {
            abort(404, 'Data barcode tidak ditemukan atau sesi pencetakan telah kedaluwarsa. Silakan cetak ulang.');
        }

        return $payload;
    }

    public function show(Request $request)
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.barcode_print.view'), 403);

        $payload = $this->resolvePayload($request);
        $params = \App\Helpers\ProductHelper::resolveLayoutParams($payload);

        return view('pos.barcode-print-sheet', array_merge($params, [
            'queue' => $payload['queue'] ?? [],
        ]));
    }

    public function downloadPdf(Request $request)
    {
        abort_unless(\App\Helpers\PermissionHelper::canAccessFrontofficeFeature(auth()->user(), 'fo.barcode_print.view'), 403);

        $payload = $this->resolvePayload($request);

        return \App\Helpers\ProductHelper::generateBarcodePdfResponse(
            $payload['queue'] ?? [],
            $payload
        );
    }
}
