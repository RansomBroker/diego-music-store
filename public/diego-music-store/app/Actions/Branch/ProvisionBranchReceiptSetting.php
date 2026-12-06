<?php

namespace App\Actions\Branch;

use App\Models\Branch;
use App\Models\ReceiptSetting;

class ProvisionBranchReceiptSetting
{
    /**
     * Clone the primary branch's ReceiptSetting template (all categories: struk, bill, invoice, penawaran)
     * into a newly created or unprovisioned branch so its Struk & Tagihan work immediately while
     * remaining completely isolated per branch_id.
     */
    public function execute(Branch $branch, ?ReceiptSetting $sourceTemplate = null): ReceiptSetting
    {
        $existing = ReceiptSetting::query()->where('branch_id', $branch->id)->first();
        if ($existing) {
            return $existing;
        }

        $sourceTemplate ??= ReceiptSetting::query()
            ->with('branch')
            ->where('branch_id', '!=', $branch->id)
            ->orderBy('branch_id')
            ->first();

        $newDisplayName = $branch->store_name ?: $branch->name;
        $replaceStoreNames = function (?string $text) use ($sourceTemplate, $newDisplayName): string {
            $val = (string) ($text ?? '');
            if (! $sourceTemplate || $val === '') {
                return $val;
            }

            $sourceNames = array_values(array_filter(array_unique([
                $sourceTemplate->store_display_name,
                $sourceTemplate->branch?->store_name,
                $sourceTemplate->branch?->name,
            ])));

            foreach ($sourceNames as $oldName) {
                if ($oldName && mb_strtolower($oldName) !== mb_strtolower($newDisplayName)) {
                    $val = str_ireplace($oldName, $newDisplayName, $val);
                }
            }

            return $val;
        };

        if ($sourceTemplate) {
            $sourceCats = ReceiptSetting::normalizeCategorySettings(
                is_array($sourceTemplate->category_settings) ? $sourceTemplate->category_settings : null,
                $sourceTemplate->paper_width ?: '80mm',
                $sourceTemplate->legacyDefaultsArray()
            );

            $clonedCategorySettings = [];
            foreach (array_keys(ReceiptSetting::CATEGORIES) as $catKey) {
                $cat = $sourceCats[$catKey];
                $clonedCategorySettings[$catKey] = [
                    'paper_width' => $cat['paper_width'],
                    'logo_size' => (int) ($cat['logo_size'] ?? 44),
                    'store_display_name' => $newDisplayName,
                    'header_text' => $replaceStoreNames($cat['header_text'] ?? ''),
                    'footer_text' => $replaceStoreNames($cat['footer_text'] ?? ''),
                    'invoice_footer_notes' => ! empty($branch->bank_info)
                        ? trim((string) $branch->bank_info)
                        : $replaceStoreNames($cat['invoice_footer_notes'] ?? ''),
                    'show_logo' => (bool) ($cat['show_logo'] ?? true),
                    'show_customer' => (bool) ($cat['show_customer'] ?? true),
                    'show_cashier' => (bool) ($cat['show_cashier'] ?? true),
                    'show_tax_details' => (bool) ($cat['show_tax_details'] ?? true),
                ];
            }

            $strukCfg = $clonedCategorySettings['struk'];
            $invoiceCfg = $clonedCategorySettings['invoice'];

            return ReceiptSetting::create([
                'branch_id' => $branch->id,
                'store_display_name' => $strukCfg['store_display_name'],
                'paper_width' => $strukCfg['paper_width'] ?: '80mm',
                'category_settings' => $clonedCategorySettings,
                'show_logo' => (bool) $strukCfg['show_logo'],
                'show_cashier' => (bool) $strukCfg['show_cashier'],
                'show_customer' => (bool) $strukCfg['show_customer'],
                'show_tax_details' => (bool) $strukCfg['show_tax_details'],
                'header_text' => $strukCfg['header_text'],
                'footer_text' => $strukCfg['footer_text'],
                'invoice_footer_notes' => $invoiceCfg['invoice_footer_notes'],
            ]);
        }

        $defaultHeader = trim((string) ($branch->receipt_header ?? '')) !== ''
            ? trim((string) $branch->receipt_header)
            : 'Selamat datang!';
        $defaultFooter = trim((string) ($branch->receipt_footer ?? '')) !== ''
            ? trim((string) $branch->receipt_footer)
            : "Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.\nSimpan struk ini sebagai bukti pembayaran resmi.";
        $defaultInvoiceNotes = ! empty($branch->bank_info) ? trim((string) $branch->bank_info) : '';

        $defaultCategories = ReceiptSetting::defaultCategorySettings('80mm', [
            'store_display_name' => $newDisplayName,
            'header_text' => $defaultHeader,
            'footer_text' => $defaultFooter,
            'invoice_footer_notes' => $defaultInvoiceNotes,
            'show_logo' => true,
            'show_customer' => true,
            'show_cashier' => true,
            'show_tax_details' => true,
        ]);

        return ReceiptSetting::create([
            'branch_id' => $branch->id,
            'store_display_name' => $newDisplayName,
            'paper_width' => '80mm',
            'category_settings' => $defaultCategories,
            'show_logo' => true,
            'show_cashier' => true,
            'show_customer' => true,
            'show_tax_details' => true,
            'header_text' => $defaultHeader,
            'footer_text' => $defaultFooter,
            'invoice_footer_notes' => $defaultInvoiceNotes,
        ]);
    }
}

