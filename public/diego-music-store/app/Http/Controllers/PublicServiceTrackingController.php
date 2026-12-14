<?php

namespace App\Http\Controllers;

use App\Models\ReceiptSetting;
use App\Models\ServiceOrder;
use Illuminate\Support\Facades\Storage;

class PublicServiceTrackingController extends Controller
{
    /**
     * Show public tracking status page for a service ticket.
     *
     * @param string $ticketCode
     */
    public function show(string $ticketCode)
    {
        $serviceOrder = ServiceOrder::with(['branch', 'technician', 'sale', 'items'])
            ->where('ticket_code', $ticketCode)
            ->firstOrFail();

        // Mask phone number for privacy: 0812345678 -> 0812****5678
        $maskedPhone = '-';
        if (!empty($serviceOrder->customer_phone)) {
            $phone = $serviceOrder->customer_phone;
            $len = strlen($phone);
            if ($len > 6) {
                $maskedPhone = substr($phone, 0, 4) . str_repeat('*', max(2, $len - 6)) . substr($phone, -2);
            } else {
                $maskedPhone = $phone;
            }
        }

        $branch = $serviceOrder->branch;
        $receiptSetting = $branch ? ReceiptSetting::where('branch_id', $branch->id)->first() : null;
        $storeDisplayName = filled($receiptSetting?->store_display_name)
            ? $receiptSetting->store_display_name
            : ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'));
        $branchName = $branch?->name ?: $storeDisplayName;
        $branchLogoUrl = ! empty($branch?->logo_path) ? Storage::url($branch->logo_path) : null;

        return view('public-service-tracking', [
            'so'               => $serviceOrder,
            'maskedPhone'      => $maskedPhone,
            'storeDisplayName' => $storeDisplayName,
            'branchName'       => $branchName,
            'branchLogoUrl'    => $branchLogoUrl,
        ]);
    }
}
