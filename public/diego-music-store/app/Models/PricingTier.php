<?php

namespace App\Models;

use App\Helpers\BranchHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricingTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'description',
        'price_follows_hpp',
        'censor_prices',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'price_follows_hpp' => 'boolean',
        'censor_prices' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (PricingTier $tier): void {
            if (! empty($tier->branch_id)) {
                return;
            }

            $branchId = null;
            if (auth()->check()) {
                try {
                    $branchId = BranchHelper::getActiveBranchId();
                } catch (\Throwable) {
                    $branchId = null;
                }
            }

            if (! $branchId) {
                $branchId = Branch::query()->where('is_active', true)->orderBy('id')->value('id')
                    ?? Branch::query()->orderBy('id')->value('id');
            }

            if ($branchId) {
                $tier->branch_id = (int) $branchId;
            }
        });

        $clearCache = static function (PricingTier $tier): void {
            static::forgetBranchCache($tier->branch_id ? (int) $tier->branch_id : null);
            $originalBranchId = $tier->getOriginal('branch_id');
            if ($originalBranchId && (int) $originalBranchId !== (int) $tier->branch_id) {
                static::forgetBranchCache((int) $originalBranchId);
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function branchCacheKey(?int $branchId): string
    {
        return $branchId ? "pos_pricing_tiers_branch_{$branchId}" : 'pos_pricing_tiers_branch_all';
    }

    public static function forgetBranchCache(?int $branchId = null): void
    {
        cache()->forget(static::branchCacheKey($branchId));
        cache()->forget('pos_pricing_tiers_branch_all');
        cache()->forget('pos_pricing_tiers');
    }

    /**
     * Get cached pricing tiers strictly scoped to a specific branch.
     *
     * @return Collection<int, PricingTier>
     */
    public static function getCachedForBranch(?int $branchId): Collection
    {
        return cache()->remember(static::branchCacheKey($branchId), 86400, function () use ($branchId) {
            return static::query()
                ->when($branchId, fn (Builder $q) => $q->where('branch_id', $branchId))
                ->orderBy('id')
                ->get();
        });
    }

    /**
     * Resolve a PricingTier for a target branch (falls back by tier name if the ID belongs to another branch).
     */
    public static function resolveForBranch(?int $pricingTierId, ?int $branchId): ?self
    {
        if (! $pricingTierId) {
            return null;
        }

        if (! $branchId) {
            return static::find($pricingTierId);
        }

        $branchTiers = static::getCachedForBranch($branchId);
        $direct = $branchTiers->firstWhere('id', $pricingTierId);
        if ($direct) {
            return $direct;
        }

        $source = static::find($pricingTierId);
        if (! $source) {
            return null;
        }

        $targetName = mb_strtolower(trim((string) $source->name));

        return $branchTiers->first(
            fn (self $tier) => mb_strtolower(trim((string) $tier->name)) === $targetName
        );
    }

    public static function resolveIdForBranch(?int $pricingTierId, ?int $branchId): ?int
    {
        return static::resolveForBranch($pricingTierId, $branchId)?->id;
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if (! $branchId) {
            return $query;
        }

        return $query->where('branch_id', $branchId);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the prices associated with this tier.
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductTierPrice::class);
    }
}
