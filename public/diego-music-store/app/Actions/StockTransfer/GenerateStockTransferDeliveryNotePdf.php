<?php

namespace App\Actions\StockTransfer;

use App\Models\ProductBranchStock;
use App\Models\ReceiptSetting;
use App\Models\StockTransfer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateStockTransferDeliveryNotePdf
{
    /**
     * Resolve default signer names for a StockTransfer delivery note.
     *
     * @return array{manager: string, warehouse: string, driver: string, receiver: string}
     */
    public static function resolveDefaultSigners(StockTransfer $transfer): array
    {
        $transfer->loadMissing(['fromBranch.manager', 'toBranch.manager', 'receivedBy']);

        $defaultManager = $transfer->sj_manager_name
            ?: ($transfer->fromBranch?->manager?->name
                ?: ($transfer->fromBranch?->store_name ?: ($transfer->fromBranch?->name ?: '')));

        $defaultReceiver = $transfer->sj_receiver_name
            ?: ($transfer->receivedBy?->name
                ?: ($transfer->toBranch?->manager?->name
                    ?: ($transfer->toBranch?->name ?: '')));

        return [
            'manager' => (string) $defaultManager,
            'warehouse' => (string) ($transfer->sj_warehouse_name ?? ''),
            'driver' => (string) ($transfer->sj_driver_name ?? ''),
            'receiver' => (string) $defaultReceiver,
        ];
    }

    /**
     * Generate DomPDF Surat Jalan Transfer Antar Cabang using the origin branch's ReceiptSetting.
     *
     * @param  array{manager?: ?string, warehouse?: ?string, driver?: ?string, receiver?: ?string}  $signersOverride
     * @return array{pdf: \Barryvdh\DomPDF\PDF, data: array<string, mixed>, filename: string}
     */
    public function execute(StockTransfer $transfer, array $signersOverride = []): array
    {
        $transfer->loadMissing([
            'fromBranch.manager',
            'toBranch.manager',
            'receivedBy',
            'items.productVariant.product.unit',
        ]);

        $fromBranch = $transfer->fromBranch;
        $setting = $fromBranch ? ReceiptSetting::where('branch_id', $fromBranch->id)->first() : null;
        $catCfg = $setting
            ? $setting->getCategoryConfig('invoice')
            : ReceiptSetting::defaultCategorySettings('A4')['invoice'];

        $logoSize = (int) ($catCfg['logo_size'] ?? 56);
        $logoBase64 = null;
        if ((bool) ($catCfg['show_logo'] ?? true) && ! empty($fromBranch?->logo_path)) {
            try {
                if (Storage::disk('public')->exists($fromBranch->logo_path)) {
                    $raw = Storage::disk('public')->get($fromBranch->logo_path);
                    $ext = strtolower(pathinfo($fromBranch->logo_path, PATHINFO_EXTENSION) ?: 'png');
                    $mime = $ext === 'jpg' ? 'image/jpeg' : "image/{$ext}";
                    $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            } catch (\Throwable) {
                $logoBase64 = null;
            }
        }

        $defaults = self::resolveDefaultSigners($transfer);
        $signers = [
            'manager' => array_key_exists('manager', $signersOverride) ? trim((string) ($signersOverride['manager'] ?? '')) : $defaults['manager'],
            'warehouse' => array_key_exists('warehouse', $signersOverride) ? trim((string) ($signersOverride['warehouse'] ?? '')) : $defaults['warehouse'],
            'driver' => array_key_exists('driver', $signersOverride) ? trim((string) ($signersOverride['driver'] ?? '')) : $defaults['driver'],
            'receiver' => array_key_exists('receiver', $signersOverride) ? trim((string) ($signersOverride['receiver'] ?? '')) : $defaults['receiver'],
        ];

        $originStocks = ProductBranchStock::where('branch_id', $transfer->from_branch_id)
            ->whereIn('product_variant_id', $transfer->items->pluck('product_variant_id'))
            ->get()
            ->keyBy('product_variant_id');

        $items = $transfer->items->map(function ($item) use ($originStocks) {
            $variant = $item->productVariant;
            $bs = $originStocks->get($item->product_variant_id);
            $sku = filled($bs?->branch_sku) ? $bs->branch_sku : ($variant?->sku ?: '-');
            $name = filled($bs?->branch_product_name) ? $bs->branch_product_name : ($variant?->product?->name ?: 'Produk');
            $variantLabel = ($variant?->name && $variant->name !== 'Default') ? $variant->name : null;
            $unit = $variant?->product?->unit?->code ?: 'Pcs';

            return [
                'sku' => $sku,
                'name' => $name,
                'variant' => $variantLabel,
                'qty' => (int) $item->qty,
                'qty_received' => $item->qty_received !== null ? (int) $item->qty_received : null,
                'unit' => $unit,
            ];
        })->values()->all();

        $data = [
            'transfer' => $transfer,
            'fromBranch' => $fromBranch,
            'toBranch' => $transfer->toBranch,
            'items' => $items,
            'signers' => $signers,
            'storeDisplayName' => filled($catCfg['store_display_name'] ?? null)
                ? $catCfg['store_display_name']
                : ($fromBranch?->store_name ?: ($fromBranch?->name ?: 'Diego Music Store')),
            'headerNote' => $setting
                ? (filled($catCfg['header_text'] ?? null) ? $catCfg['header_text'] : null)
                : ($fromBranch?->receipt_header ?: null),
            'footerNote' => $setting
                ? (filled($catCfg['footer_text'] ?? null) ? $catCfg['footer_text'] : null)
                : ($fromBranch?->receipt_footer ?: null),
            'showLogo' => (bool) ($catCfg['show_logo'] ?? true) && ! empty($logoBase64),
            'logoBase64' => $logoBase64,
            'logoSize' => $logoSize,
        ];

        $pdf = Pdf::loadView('pdfs.stock-transfer-delivery-note', $data)->setPaper('a4', 'portrait');

        return [
            'pdf' => $pdf,
            'data' => $data,
            'filename' => 'Surat-Jalan-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $transfer->transfer_number) . '.pdf',
        ];
    }
}

