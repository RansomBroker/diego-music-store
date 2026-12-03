<?php

namespace App\Actions\Setting;

use App\Models\ReceiptSetting;
use Illuminate\Support\Facades\DB;

class UpdateReceiptSettings
{
    /**
     * Execute updating or creating receipt & invoice settings for a branch.
     *
     * @param int|null $branchId
     * @param array $data
     * @return ReceiptSetting
     */
    public function execute(?int $branchId, array $data): ReceiptSetting
    {
        return DB::transaction(function () use ($branchId, $data) {
            $setting = ReceiptSetting::firstOrNew(['branch_id' => $branchId]);

            $legacyDefaults = [
                'store_display_name' => $data['store_display_name'] ?? $setting->store_display_name ?? '',
                'header_text' => $data['header_text'] ?? $setting->header_text ?? '',
                'footer_text' => $data['footer_text'] ?? $setting->footer_text ?? '',
                'invoice_footer_notes' => $data['invoice_footer_notes'] ?? $setting->invoice_footer_notes ?? '',
                'show_logo' => $data['show_logo'] ?? $setting->show_logo ?? true,
                'show_customer' => $data['show_customer'] ?? $setting->show_customer ?? true,
                'show_cashier' => $data['show_cashier'] ?? $setting->show_cashier ?? true,
                'show_tax_details' => $data['show_tax_details'] ?? $setting->show_tax_details ?? true,
            ];

            $categorySettings = ReceiptSetting::normalizeCategorySettings(
                is_array($data['category_settings'] ?? null) ? $data['category_settings'] : $setting->category_settings,
                $data['paper_width'] ?? $setting->paper_width ?? '80mm',
                $legacyDefaults
            );

            $strukCfg = $categorySettings['struk'];
            $invoiceCfg = $categorySettings['invoice'];

            $setting->fill([
                'store_display_name'   => $strukCfg['store_display_name'] ?: ($data['store_display_name'] ?? null),
                'header_text'          => $strukCfg['header_text'] !== '' ? $strukCfg['header_text'] : ($data['header_text'] ?? null),
                'footer_text'          => $strukCfg['footer_text'] !== '' ? $strukCfg['footer_text'] : ($data['footer_text'] ?? null),
                'paper_width'          => $strukCfg['paper_width'] ?? ($data['paper_width'] ?? '80mm'),
                'category_settings'    => $categorySettings,
                'show_logo'            => (bool) $strukCfg['show_logo'],
                'show_customer'        => (bool) $strukCfg['show_customer'],
                'show_cashier'         => (bool) $strukCfg['show_cashier'],
                'show_tax_details'     => (bool) $strukCfg['show_tax_details'],
                'invoice_footer_notes' => $invoiceCfg['invoice_footer_notes'] !== '' ? $invoiceCfg['invoice_footer_notes'] : ($data['invoice_footer_notes'] ?? null),
            ]);

            $setting->save();

            return $setting;
        });
    }
}
