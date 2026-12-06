<?php

namespace App\Helpers;

use App\Models\Customer;
use App\Models\PricingTier;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PriceCensorHelper
{
    public const MASK = '****';

    /**
     * Check whether the given user can view prices on censored pricing tiers.
     */
    public static function canViewCensoredPrices(?User $user = null): bool
    {
        $user = $user ?? Auth::user();

        return PermissionHelper::can($user, 'fo.pos.view_censored_prices');
    }

    /**
     * Get censored PricingTier IDs, optionally scoped to a branch via branch cache.
     *
     * @return array<int, int>
     */
    public static function getCensoredTierIds(?int $branchId = null): array
    {
        if ($branchId !== null) {
            return PricingTier::getCachedForBranch($branchId)
                ->where('censor_prices', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        return PricingTier::query()
            ->where('censor_prices', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Determine whether a specific PricingTier (ID or model) should be censored for the user.
     */
    public static function isPricingTierCensored(int|string|PricingTier|null $tierOrId, ?User $user = null, ?int $branchId = null): bool
    {
        if (static::canViewCensoredPrices($user)) {
            return false;
        }

        if (! $tierOrId || $tierOrId === 'custom') {
            return false;
        }

        if ($tierOrId instanceof PricingTier) {
            $tier = ($branchId && $tierOrId->branch_id && (int) $tierOrId->branch_id !== $branchId)
                ? (PricingTier::resolveForBranch((int) $tierOrId->id, $branchId) ?? $tierOrId)
                : $tierOrId;

            return (bool) $tier->censor_prices;
        }

        $tierId = (int) $tierOrId;
        if ($tierId <= 0) {
            return false;
        }

        if ($branchId !== null) {
            $branchTiers = PricingTier::getCachedForBranch($branchId);
            $direct = $branchTiers->firstWhere('id', $tierId);
            if ($direct) {
                return (bool) $direct->censor_prices;
            }

            $resolved = PricingTier::resolveForBranch($tierId, $branchId);
            if ($resolved) {
                return (bool) $resolved->censor_prices;
            }
        }

        return (bool) PricingTier::query()->whereKey($tierId)->value('censor_prices');
    }

    /**
     * Determine whether a Customer belongs to a censored PricingTier for the active/given branch.
     */
    public static function isCustomerCensored(?Customer $customer, ?User $user = null, ?int $branchId = null): bool
    {
        if (! $customer || ! $customer->pricing_tier_id) {
            return false;
        }

        if (static::canViewCensoredPrices($user)) {
            return false;
        }

        return static::isPricingTierCensored((int) $customer->pricing_tier_id, $user, $branchId);
    }

    /**
     * Determine whether a Sale must be censored for the user.
     * Priority: sale.pricing_tier_id -> any sale_items.pricing_tier_id -> legacy fallback customer.pricing_tier_id.
     */
    public static function isSaleCensored(?Sale $sale, ?User $user = null): bool
    {
        if (! $sale || static::canViewCensoredPrices($user)) {
            return false;
        }

        $branchId = $sale->branch_id ? (int) $sale->branch_id : null;

        if ($sale->pricing_tier_id && static::isPricingTierCensored((int) $sale->pricing_tier_id, $user, $branchId)) {
            return true;
        }

        $items = $sale->relationLoaded('items')
            ? $sale->items
            : $sale->items()->select(['id', 'sale_id', 'pricing_tier_id'])->get();

        $hasAnyItemTier = false;
        foreach ($items as $item) {
            if ($item->pricing_tier_id) {
                $hasAnyItemTier = true;
                if (static::isPricingTierCensored((int) $item->pricing_tier_id, $user, $branchId)) {
                    return true;
                }
            }
        }

        // Legacy fallback when transaction was recorded without pricing_tier_id on sale or items
        if ($sale->pricing_tier_id === null && ! $hasAnyItemTier) {
            $customer = $sale->relationLoaded('customer')
                ? $sale->customer
                : ($sale->customer_id ? $sale->customer()->first(['id', 'pricing_tier_id']) : null);

            if ($customer && $customer->pricing_tier_id && static::isPricingTierCensored((int) $customer->pricing_tier_id, $user, $branchId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether a SaleItem must be censored for the user.
     */
    public static function isSaleItemCensored(SaleItem $item, ?Sale $sale = null, ?User $user = null): bool
    {
        if (static::canViewCensoredPrices($user)) {
            return false;
        }

        $sale = $sale ?? ($item->relationLoaded('sale') ? $item->sale : $item->sale()->first());
        $branchId = $sale?->branch_id ? (int) $sale->branch_id : null;

        if ($item->pricing_tier_id && static::isPricingTierCensored((int) $item->pricing_tier_id, $user, $branchId)) {
            return true;
        }

        return $sale ? static::isSaleCensored($sale, $user) : false;
    }

    public static function formatRupiah(int|float|null $amount, bool $censored): string
    {
        return $censored ? self::MASK : FormatHelper::rupiah((float) ($amount ?? 0));
    }

    public static function formatDiscount(int|float|null $amount, bool $censored): string
    {
        if ($censored) {
            return self::MASK;
        }

        $value = (float) ($amount ?? 0);

        return $value > 0 ? '-Rp ' . number_format($value, 0, ',', '.') : '-';
    }
}

