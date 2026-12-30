<?php

namespace App\Actions\Branch;

use App\Actions\OperationalType\ResolveOrCreateOperationalExpenseAccount;
use App\Models\Account;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Models\LoyaltySetting;
use App\Models\OperationalType;
use App\Models\PricingTier;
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
                'cash_rounding_direction' => \App\Helpers\CashRoundingHelper::normalizeDirection(
                    $data['cash_rounding_direction'] ?? Branch::query()->orderBy('id')->value('cash_rounding_direction')
                ),
                'cash_rounding_unit' => \App\Helpers\CashRoundingHelper::normalizeUnit(
                    isset($data['cash_rounding_unit'])
                        ? (int) $data['cash_rounding_unit']
                        : (int) (Branch::query()->orderBy('id')->value('cash_rounding_unit') ?? \App\Helpers\CashRoundingHelper::DEFAULT_UNIT)
                ),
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

            // 3. Auto-generate branch-isolated ReceiptSetting cloning existing primary branch template
            app(ProvisionBranchReceiptSetting::class)->execute($branch);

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

            // 4c-2. Clone branch-isolated operational master data (OperationalType incl. isolated branch COA accounts)
            $templateOpBranchId = Branch::query()
                ->where('id', '!=', $branch->id)
                ->whereHas('operationalTypes')
                ->orderBy('id')
                ->value('id');

            if ($templateOpBranchId) {
                $templateOpTypes = OperationalType::query()
                    ->with('account')
                    ->where('branch_id', $templateOpBranchId)
                    ->orderBy('id')
                    ->get();

                $resolveExpenseAccount = app(ResolveOrCreateOperationalExpenseAccount::class);
                foreach ($templateOpTypes as $templateOpType) {
                    $targetAccount = null;
                    if ($templateOpType->account && ! empty($templateOpType->account->code)) {
                        $targetAccount = Account::query()
                            ->where('branch_id', $branch->id)
                            ->where('code', $templateOpType->account->code)
                            ->where('is_header', false)
                            ->first();
                    }

                    if (! $targetAccount && $templateOpType->account && ! empty($templateOpType->account->name)) {
                        $targetAccount = $resolveExpenseAccount->execute(
                            branchId: (int) $branch->id,
                            newAccountName: $templateOpType->account->name,
                        );
                    }

                    OperationalType::firstOrCreate(
                        [
                            'branch_id' => $branch->id,
                            'code' => $templateOpType->code,
                        ],
                        [
                            'name' => $templateOpType->name,
                            'document_title' => $templateOpType->document_title ?: OperationalType::DEFAULT_DOCUMENT_TITLE,
                            'account_id' => $targetAccount?->id,
                            'is_active' => (bool) $templateOpType->is_active,
                        ]
                    );
                }
            } else {
                OperationalType::ensureDefaultsForBranch((int) $branch->id);
            }
            OperationalType::forgetBranchCache((int) $branch->id);

            // 4d. Clone branch-isolated operational master data (DiscountEvent, cloned inactive for safety)
            $templateEventBranchId = Branch::query()
                ->where('id', '!=', $branch->id)
                ->whereHas('discountEvents')
                ->orderBy('id')
                ->value('id');

            $templateEvents = $templateEventBranchId
                ? DiscountEvent::query()->where('branch_id', $templateEventBranchId)->orderBy('id')->get()
                : collect();

            foreach ($templateEvents as $templateEvent) {
                DiscountEvent::firstOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'name' => $templateEvent->name,
                    ],
                    [
                        'min_margin_percent' => (float) $templateEvent->min_margin_percent,
                        'max_discount_percent' => (float) $templateEvent->max_discount_percent,
                        'max_discount_amount' => $templateEvent->max_discount_amount !== null ? (int) $templateEvent->max_discount_amount : null,
                        'included_categories' => is_array($templateEvent->included_categories) && ! empty($templateEvent->included_categories)
                            ? array_values($templateEvent->included_categories)
                            : null,
                        'included_sale_categories' => is_array($templateEvent->included_sale_categories) && ! empty($templateEvent->included_sale_categories)
                            ? array_values($templateEvent->included_sale_categories)
                            : null,
                        'min_product_price' => $templateEvent->min_product_price !== null ? (int) $templateEvent->min_product_price : null,
                        'is_active' => false,
                        'description' => $templateEvent->description,
                    ]
                );
            }
            DiscountEvent::forgetBranchCache((int) $branch->id);

            // 4e. Clone branch-isolated LoyaltySetting
            $templateLoyaltyBranchId = Branch::query()
                ->where('id', '!=', $branch->id)
                ->whereHas('loyaltySetting')
                ->orderBy('id')
                ->value('id');

            $templateLoyalty = $templateLoyaltyBranchId
                ? LoyaltySetting::query()->where('branch_id', $templateLoyaltyBranchId)->first()
                : null;

            LoyaltySetting::firstOrCreate(
                ['branch_id' => $branch->id],
                [
                    'is_enabled' => $templateLoyalty ? (bool) $templateLoyalty->is_enabled : true,
                    'earn_spend_amount' => $templateLoyalty ? (int) $templateLoyalty->earn_spend_amount : LoyaltySetting::DEFAULT_EARN_SPEND_AMOUNT,
                    'earn_points' => $templateLoyalty ? (int) $templateLoyalty->earn_points : LoyaltySetting::DEFAULT_EARN_POINTS,
                    'point_value_rupiah' => $templateLoyalty ? (int) $templateLoyalty->point_value_rupiah : LoyaltySetting::DEFAULT_POINT_VALUE_RUPIAH,
                    'min_spend_to_redeem' => $templateLoyalty ? (int) $templateLoyalty->min_spend_to_redeem : LoyaltySetting::DEFAULT_MIN_SPEND_TO_REDEEM,
                    'default_membership_days' => $templateLoyalty ? $templateLoyalty->default_membership_days : LoyaltySetting::DEFAULT_MEMBERSHIP_DAYS,
                ]
            );
            LoyaltySetting::forgetBranchCache((int) $branch->id);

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
