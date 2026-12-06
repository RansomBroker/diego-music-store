<?php

namespace App\Actions\Notification;

use App\Actions\Sales\GenerateSalesQuotationPdf;
use App\Helpers\FonnteHelper;
use App\Helpers\FormatHelper;
use App\Models\Branch;
use App\Models\SalesQuotation;
use Illuminate\Support\Facades\Log;

class SendWhatsAppSalesQuotation
{
    /**
     * Send Sales Quotation PDF via WhatsApp synchronously using Fonnte.
     *
     * @return array{success: bool, status: bool, message: string, detail?: mixed}
     */
    public function execute(SalesQuotation $salesQuotation, ?string $targetPhone = null): array
    {
        $phone = trim((string) ($targetPhone ?: ($salesQuotation->customer?->phone ?? '')));
        if ($phone === '') {
            return [
                'success' => false,
                'status' => false,
                'message' => 'Nomor WhatsApp tujuan tidak ditemukan.',
            ];
        }

        $branch = $salesQuotation->branch ?: Branch::find($salesQuotation->branch_id);
        if (! $branch) {
            return [
                'success' => false,
                'status' => false,
                'message' => 'Data cabang penawaran tidak ditemukan.',
            ];
        }

        if (! $branch->is_whatsapp_enabled) {
            return [
                'success' => false,
                'status' => false,
                'message' => "Layanan WhatsApp dinonaktifkan untuk cabang {$branch->name}.",
            ];
        }

        $token = FonnteHelper::resolveToken($branch);
        if (empty($token)) {
            return [
                'success' => false,
                'status' => false,
                'message' => "Token API Fonnte belum dikonfigurasi untuk cabang {$branch->name}.",
            ];
        }

        $generated = app(GenerateSalesQuotationPdf::class)->execute($salesQuotation);
        $pdfContent = $generated['pdf']->output();
        $filename = $generated['filename'];
        $storeName = $generated['data']['storeDisplayName'] ?? ($branch->store_name ?: $branch->name);
        $customerName = $salesQuotation->display_customer_name;
        $validInfo = $salesQuotation->valid_until ? "\nBerlaku s/d: " . $salesQuotation->valid_until->format('d/m/Y') : '';

        $caption = "📄 *PENAWARAN HARGA - {$storeName}*\n"
            . "No. SQ: *{$salesQuotation->quotation_number}*\n"
            . 'Tanggal: ' . ($salesQuotation->quotation_date?->format('d/m/Y') ?? '-')
            . $validInfo . "\n"
            . 'Total: *' . FormatHelper::rupiah((int) $salesQuotation->grand_total) . "*\n\n"
            . "Halo {$customerName}, terlampir dokumen penawaran harga dari {$storeName} dalam format PDF.";

        $result = FonnteHelper::sendFileMessage($phone, $pdfContent, $filename, $caption, $token, $branch);
        $isSuccess = (bool) ($result['status'] ?? false);

        if (! $isSuccess) {
            Log::warning("Gagal mengirim PDF SQ {$salesQuotation->quotation_number} ke {$phone}: " . ($result['message'] ?? 'Unknown error'));
        }

        return [
            'success' => $isSuccess,
            'status' => $isSuccess,
            'message' => $result['message'] ?? ($isSuccess ? 'PDF Penawaran berhasil dikirim via WhatsApp.' : 'Gagal mengirim PDF Penawaran via WhatsApp.'),
            'detail' => $result['detail'] ?? null,
        ];
    }
}

