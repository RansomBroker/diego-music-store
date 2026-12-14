<?php

namespace App\Actions\Notification;

use App\Helpers\BranchHelper;
use App\Helpers\FonnteHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\ServiceOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SendWhatsAppServiceTracking
{
    /**
     * Build prefilled WhatsApp tracking message for a service order.
     */
    public function buildDefaultMessage(ServiceOrder $serviceOrder): string
    {
        $serviceOrder->loadMissing(['branch', 'technician']);
        $branch = $serviceOrder->branch;
        $storeName = $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store');
        $storePhone = $branch?->phone ?: ($branch?->fonnte_whatsapp_number ?? '');

        $customerName = $serviceOrder->customer_name ?: 'Pelanggan';
        $technicianName = $serviceOrder->technician_display_name;

        $lines = [
            "Halo *{$customerName}* 👋",
            "Berikut informasi status service unit Anda di *{$storeName}*:",
            '',
            "🎫 No. Tiket : *{$serviceOrder->ticket_code}*",
            "🎸 Unit      : {$serviceOrder->device_name}",
            "🔧 Status    : *{$serviceOrder->status_label}*",
        ];

        if ($technicianName !== '' && $technicianName !== 'Belum ditentukan') {
            $lines[] = "👨‍🔧 Teknisi  : {$technicianName}";
        }

        $lines[] = '';
        $lines[] = 'Pantau progres pengerjaan service secara berkala melalui tautan berikut:';
        $lines[] = $serviceOrder->tracking_url;

        if (! empty($storePhone)) {
            $lines[] = '';
            $lines[] = "Hubungi kami ({$storePhone}) jika ada pertanyaan.";
        }

        $lines[] = "Terima kasih telah mempercayakan unit Anda kepada {$storeName}.";

        return implode("\n", $lines);
    }

    /**
     * Send editable tracking WhatsApp message using branch-isolated Fonnte config and device health check.
     *
     * @return array{success: bool, message: string, detail?: mixed}
     */
    public function execute(ServiceOrder $serviceOrder, string $phone, string $message): array
    {
        $user = Auth::user();
        abort_unless($user, 403);
        PermissionHelper::enforceActionPermission($user, 'fo.service.view');
        abort_unless(
            BranchHelper::getAllowedBranchesQuery()->where('branches.id', $serviceOrder->branch_id)->exists(),
            403
        );

        $cleanPhone = trim($phone);
        if ($cleanPhone === '') {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp pelanggan belum diisi.',
            ];
        }

        $cleanMessage = trim($message);
        if ($cleanMessage === '') {
            return [
                'success' => false,
                'message' => 'Isi pesan WhatsApp tidak boleh kosong.',
            ];
        }

        /** @var Branch|null $branch */
        $branch = $serviceOrder->branch;
        if (! $branch) {
            return [
                'success' => false,
                'message' => 'Cabang tiket service tidak ditemukan.',
            ];
        }

        // Strict per-branch isolation: only use this branch's Fonnte configuration (never fallback globally)
        $token = trim((string) ($branch->fonnte_token ?? ''));
        if (! $branch->is_whatsapp_enabled || $token === '') {
            return [
                'success' => false,
                'message' => "Gagal mengirim pesan, layanan WhatsApp Fonnte cabang {$branch->name} belum aktif atau token kosong. Periksa konfigurasi Fonnte.",
            ];
        }

        $deviceStatus = FonnteHelper::checkDeviceStatus($token, $branch);
        if (! ($deviceStatus['status'] ?? false)) {
            $reason = $deviceStatus['message'] ?? 'Perangkat tidak terhubung';
            return [
                'success' => false,
                'message' => "Gagal mengirim pesan, Fonnte cabang {$branch->name} tidak terhubung. Periksa konfigurasi Fonnte ({$reason}).",
            ];
        }

        $result = FonnteHelper::sendTextMessage($cleanPhone, $cleanMessage, $token, $branch);
        $isSuccess = (bool) ($result['status'] ?? false);

        if (! $isSuccess) {
            $errMsg = $result['message'] ?? 'Unknown error';
            Log::warning("Gagal mengirim pesan tracking WA service #{$serviceOrder->ticket_code} (Cabang #{$branch->id}): {$errMsg}");

            return [
                'success' => false,
                'message' => "Gagal mengirim pesan WhatsApp. Periksa konfigurasi Fonnte: {$errMsg}",
                'detail' => $result['detail'] ?? null,
            ];
        }

        return [
            'success' => true,
            'message' => "Pesan WhatsApp berhasil dikirim ke {$cleanPhone}.",
            'detail' => $result['detail'] ?? null,
        ];
    }
}

