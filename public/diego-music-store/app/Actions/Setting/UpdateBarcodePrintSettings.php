<?php

namespace App\Actions\Setting;

use App\Models\Branch;
use App\Models\ReceiptSetting;
use Illuminate\Support\Facades\DB;

class UpdateBarcodePrintSettings
{
    /**
     * Update or create branch-isolated barcode label & paper format settings
     * stored inside ReceiptSetting.category_settings['barcode'] without
     * altering document categories (struk, bill, invoice, penawaran).
     */
    public function execute(?int $branchId, array $barcodeData): ReceiptSetting
    {
        return DB::transaction(function () use ($branchId, $barcodeData) {
            $setting = ReceiptSetting::firstOrNew(['branch_id' => $branchId]);

            if (! $setting->exists) {
                $branch = $branchId ? Branch::find($branchId) : null;
                $defaultStoreName = $branch?->store_name ?? $branch?->name ?? 'Diego Music Store';
                $defaultHeader = trim((string) ($branch?->receipt_header ?? '')) !== ''
                    ? trim((string) $branch->receipt_header)
                    : 'Selamat datang!';
                $defaultFooter = trim((string) ($branch?->receipt_footer ?? '')) !== ''
                    ? trim((string) $branch->receipt_footer)
                    : 'Terima Kasih atas Kunjungan Anda. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.';
                $defaultInvoiceNotes = trim((string) ($branch?->bank_info ?? ''));

                $legacyDefaults = [
                    'store_display_name' => $defaultStoreName,
                    'header_text' => $defaultHeader,
                    'footer_text' => $defaultFooter,
                    'invoice_footer_notes' => $defaultInvoiceNotes,
                    'show_logo' => true,
                    'show_customer' => true,
                    'show_cashier' => true,
                    'show_tax_details' => true,
                ];
                $legacyPaperWidth = '80mm';
                $existingCategories = null;
            } else {
                $legacyDefaults = $setting->legacyDefaultsArray();
                $legacyPaperWidth = $setting->paper_width ?: '80mm';
                $existingCategories = is_array($setting->category_settings) ? $setting->category_settings : null;
            }

            $categorySettings = ReceiptSetting::normalizeCategorySettings(
                $existingCategories,
                $legacyPaperWidth,
                $legacyDefaults
            );

            $categorySettings['barcode'] = ReceiptSetting::normalizeBarcodeSettings($barcodeData);

            $strukCfg = $categorySettings['struk'];
            $invoiceCfg = $categorySettings['invoice'];

            $setting->fill([
                'store_display_name' => $strukCfg['store_display_name'],
                'header_text' => $strukCfg['header_text'],
                'footer_text' => $strukCfg['footer_text'],
                'paper_width' => $strukCfg['paper_width'] ?? $legacyPaperWidth,
                'category_settings' => $categorySettings,
                'show_logo' => (bool) $strukCfg['show_logo'],
                'show_customer' => (bool) $strukCfg['show_customer'],
                'show_cashier' => (bool) $strukCfg['show_cashier'],
                'show_tax_details' => (bool) $strukCfg['show_tax_details'],
                'invoice_footer_notes' => $invoiceCfg['invoice_footer_notes'],
            ]);

            $setting->save();

            return $setting;
        });
    }
}

