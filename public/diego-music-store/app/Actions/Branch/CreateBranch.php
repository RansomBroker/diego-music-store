<?php

namespace App\Actions\Branch;

use App\Models\Branch;
use App\Models\PricingTier;
use App\Models\ReceiptSetting;
use App\Models\SaleCategory;
use App\Models\ProductVariant;
use App\Models\ProductBranchStock;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateBranch
{
    /**
     * Execute new Branch creation with automatic initial configuration:
     * - Creates Branch model
     * - Attaches Owner / Admin users to pivot branch_user
     * - Creates default ReceiptSetting for the new branch
     * - Does NOT clone existing products/variants from other branches (strict per-branch catalog)
     *
     * @param array $data
     * @return Branch
     */
    public static function execute(array $data, ?array &$skuRegenerationResult = null): Branch
    {
        return DB::transaction(function () use ($data, &$skuRegenerationResult) {
            // 1. Create Branch record
            $branch = Branch::create([
                'name'           => $data['name'],
                'store_name'     => $data['store_name'] ?? 'Diego Music Store',
                'sku_prefix'     => $data['sku_prefix'] ?? null,
                'journal_prefix' => $data['journal_prefix'] ?? null,
                'logo_path'      => $data['logo_path'] ?? null,
                'address'        => $data['address'] ?? null,
                'phone'          => $data['phone'] ?? null,
                'email'          => $data['email'] ?? null,
                'city'           => $data['city'] ?? null,
                'province'       => $data['province'] ?? null,
                'postal_code'    => $data['postal_code'] ?? null,
                'npwp'           => $data['npwp'] ?? null,
                'bank_info'      => $data['bank_info'] ?? null,
                'receipt_header' => $data['receipt_header'] ?? null,
                'receipt_footer' => $data['receipt_footer'] ?? null,
                'shift_start_time' => $data['shift_start_time'] ?? '09:00:00',
                'shift_end_time'   => $data['shift_end_time'] ?? '17:00:00',
                'shift_schedules'  => $data['shift_schedules'] ?? null,
                'manager_id'     => $data['manager_id'] ?? null,
                'is_active'      => $data['is_active'] ?? true,
                'monthly_off_days_quota' => $data['monthly_off_days_quota'] ?? 4,
                'inventory_account_id' => $data['inventory_account_id'] ?? null,
                'interbranch_receivable_account_id' => $data['interbranch_receivable_account_id'] ?? null,
                'interbranch_payable_account_id' => $data['interbranch_payable_account_id'] ?? null,
            ]);

            // Provision full 97 COA accounts for the new branch automatically
            app(\App\Actions\Branch\ProvisionBranchCoaAccounts::class)->execute($branch);

            // 2. Attach Owner / Admin users to branch_user pivot automatically
            $adminUserIds = User::whereHas('roles', function ($q) {
                $q->whereIn('name', ['owner', 'admin', 'super_admin', 'Owner', 'Admin', 'Super Admin']);
            })->pluck('id')->toArray();

            $staffIds = [];
            if (!empty($data['users']) && is_array($data['users'])) {
                $staffIds = $data['users'];
            } elseif (!empty($data['user_ids']) && is_array($data['user_ids'])) {
                $staffIds = $data['user_ids'];
            }

            $assignUserIds = array_unique(array_merge($adminUserIds, $staffIds));

            if (!empty($assignUserIds)) {
                $branch->users()->syncWithoutDetaching($assignUserIds);
            }

            // 3. Auto-generate branch-isolated ReceiptSetting using primary branch as template
            //    while customizing branch store name & bank info.
            $primaryTemplate = ReceiptSetting::query()
                ->with('branch')
                ->where('branch_id', '!=', $branch->id)
                ->orderBy('branch_id')
                ->first();

            $newDisplayName = $branch->store_name ?: $branch->name;
            $replaceStoreNames = function (?string $text) use ($primaryTemplate, $newDisplayName): string {
                $val = (string) ($text ?? '');
                if (! $primaryTemplate || $val === '') {
                    return $val;
                }
                $primaryNames = array_values(array_filter(array_unique([
                    $primaryTemplate->store_display_name,
                    $primaryTemplate->branch?->store_name,
                    $primaryTemplate->branch?->name,
                ])));
                foreach ($primaryNames as $oldName) {
                    if ($oldName && mb_strtolower($oldName) !== mb_strtolower($newDisplayName)) {
                        $val = str_ireplace($oldName, $newDisplayName, $val);
                    }
                }
                return $val;
            };

            $templateHeader = $replaceStoreNames($primaryTemplate?->header_text ?: 'Terima Kasih Atas Kunjungan Anda');
            $templateFooter = $replaceStoreNames(
                $primaryTemplate?->footer_text
                    ?: "Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.\nSimpan struk ini sebagai bukti pembayaran resmi."
            );
            $templateInvoiceNotes = ! empty($branch->bank_info)
                ? trim((string) $branch->bank_info)
                : $replaceStoreNames($primaryTemplate?->invoice_footer_notes);

            $clonedCategorySettings = ReceiptSetting::normalizeCategorySettings(
                is_array($primaryTemplate?->category_settings) ? $primaryTemplate->category_settings : null,
                $primaryTemplate?->paper_width ?: '80mm',
                [
                    'store_display_name' => $newDisplayName,
                    'header_text' => $templateHeader,
                    'footer_text' => $templateFooter,
                    'invoice_footer_notes' => $templateInvoiceNotes,
                    'show_logo' => $primaryTemplate ? (bool) $primaryTemplate->show_logo : true,
                    'show_cashier' => $primaryTemplate ? (bool) $primaryTemplate->show_cashier : true,
                    'show_customer' => $primaryTemplate ? (bool) $primaryTemplate->show_customer : true,
                    'show_tax_details' => $primaryTemplate ? (bool) $primaryTemplate->show_tax_details : true,
                ]
            );

            foreach (array_keys(ReceiptSetting::CATEGORIES) as $catKey) {
                $clonedCategorySettings[$catKey]['store_display_name'] = $newDisplayName;
                $clonedCategorySettings[$catKey]['header_text'] = $replaceStoreNames($clonedCategorySettings[$catKey]['header_text'] ?? $templateHeader);
                $clonedCategorySettings[$catKey]['footer_text'] = $replaceStoreNames($clonedCategorySettings[$catKey]['footer_text'] ?? $templateFooter);
                $clonedCategorySettings[$catKey]['invoice_footer_notes'] = ! empty($branch->bank_info)
                    ? trim((string) $branch->bank_info)
                    : $replaceStoreNames($clonedCategorySettings[$catKey]['invoice_footer_notes'] ?? $templateInvoiceNotes);
            }

            ReceiptSetting::firstOrCreate(
                ['branch_id' => $branch->id],
                [
                    'store_display_name'   => $newDisplayName,
                    'paper_width'          => $clonedCategorySettings['struk']['paper_width'] ?? ($primaryTemplate?->paper_width ?: '80mm'),
                    'category_settings'    => $clonedCategorySettings,
                    'show_logo'            => $primaryTemplate ? (bool) $primaryTemplate->show_logo : true,
                    'show_cashier'         => $primaryTemplate ? (bool) $primaryTemplate->show_cashier : true,
                    'show_customer'        => $primaryTemplate ? (bool) $primaryTemplate->show_customer : true,
                    'show_tax_details'     => $primaryTemplate ? (bool) $primaryTemplate->show_tax_details : true,
                    'header_text'          => $templateHeader,
                    'footer_text'          => $templateFooter,
                    'invoice_footer_notes' => ! empty($branch->bank_info) ? trim((string) $branch->bank_info) : $templateInvoiceNotes,
                ]
            );

            // 4. Strict per-branch catalog isolation: new branches start with 0 products
            //    until items are imported, created, purchased, or transferred in.

            // 4b. Clone branch-isolated operational master data (PricingTier incl. censor_prices, pricing_mode & percentage_markup)
            $templateBranchId = Branch::query()
                ->where('id', '!=', $branch->id)
                ->whereHas('pricingTiers')
                ->orderBy('id')
                ->value('id');

            $templateTiers = $templateBranchId
                ? PricingTier::query()->where('branch_id', $templateBranchId)->orderBy('id')->get()
                : PricingTier::query()->whereNull('branch_id')->orderBy('id')->get();

            foreach ($templateTiers as $templateTier) {
                PricingTier::firstOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name' => $templateTier->name,
                    ],
                    [
                        'description' => $templateTier->description,
                        'pricing_mode' => $templateTier->resolvedPricingMode(),
                        'percentage_markup' => (float) ($templateTier->percentage_markup ?? 0),
                        'price_follows_hpp' => (bool) $templateTier->price_follows_hpp,
                        'censor_prices' => (bool) $templateTier->censor_prices,
                    ]
                );
            }
            PricingTier::forgetBranchCache((int) $branch->id);

            // 4c. Clone branch-isolated operational master data (SaleCategory incl. is_default & show_in_sales_report_default)
            $templateCatBranchId = Branch::query()
                ->where('id', '!=', $branch->id)
                ->whereHas('saleCategories')
                ->orderBy('id')
                ->value('id');

            $templateCategories = $templateCatBranchId
                ? SaleCategory::query()->where('branch_id', $templateCatBranchId)->orderBy('id')->get()
                : SaleCategory::query()->whereNull('branch_id')->orderBy('id')->get();

            foreach ($templateCategories as $templateCategory) {
                SaleCategory::firstOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name' => $templateCategory->name,
                    ],
                    [
                        'prefix' => $templateCategory->prefix,
                        'start_alphabet' => $templateCategory->start_alphabet ?? 'A',
                        'end_alphabet' => $templateCategory->end_alphabet ?? 'Z',
                        'digit_length' => (int) ($templateCategory->digit_length ?? 4),
                        'is_default' => (bool) $templateCategory->is_default,
                        'show_in_sales_report_default' => (bool) ($templateCategory->show_in_sales_report_default ?? false),
                    ]
                );
            }
            SaleCategory::forgetBranchCache((int) $branch->id);

            if (! empty($data['regenerate_skus_on_save'])) {
                $skuRegenerationResult = app(RegenerateBranchProductSkus::class)->execute(
                    branch: $branch,
                    prefixOverride: $data['sku_prefix'] ?? $branch->sku_prefix,
                    scope: $data['sku_regenerate_scope'] ?? RegenerateBranchProductSkus::SCOPE_ALL,
                    mode: $data['sku_regenerate_mode'] ?? RegenerateBranchProductSkus::MODE_MISSING_PREFIX,
                    format: $data['sku_regenerate_format'] ?? RegenerateBranchProductSkus::FORMAT_KEEP_SUFFIX,
                    savePrefixToBranch: true,
                );
            }

            $effectivePrefix = $branch->sku_prefix ?: ($data['sku_prefix'] ?? null);
            if (! empty($effectivePrefix)) {
                app(\App\Actions\Product\SyncSkuSequenceFromExisting::class)->execute(
                    prefix: (string) $effectivePrefix,
                    floorNumber: is_numeric($data['sku_last_number'] ?? null)
                        ? (int) $data['sku_last_number']
                        : null,
                    branchId: (int) $branch->id,
                );
            }

            cache()->forget('pos_branches');

            return $branch;
        });
    }
}
