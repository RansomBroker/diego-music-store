<?php

namespace App\Models;

use App\Helpers\BranchHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'prefix',
        'start_alphabet',
        'end_alphabet',
        'digit_length',
        'is_default',
        'show_in_sales_report_default',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'digit_length' => 'integer',
        'is_default' => 'boolean',
        'show_in_sales_report_default' => 'boolean',
    ];

    /**
     * Auto-scope new categories to active branch and invalidate branch caches on change.
     */
    protected static function booted(): void
    {
        static::creating(function (SaleCategory $category): void {
            if (! empty($category->branch_id)) {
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
                $category->branch_id = (int) $branchId;
            }
        });

        $clearCache = static function (SaleCategory $category): void {
            static::forgetBranchCache($category->branch_id ? (int) $category->branch_id : null);
            $originalBranchId = $category->getOriginal('branch_id');
            if ($originalBranchId && (int) $originalBranchId !== (int) $category->branch_id) {
                static::forgetBranchCache((int) $originalBranchId);
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function branchCacheKey(?int $branchId): string
    {
        return $branchId ? "pos_sale_categories_branch_{$branchId}" : 'pos_sale_categories_branch_all';
    }

    public static function forgetBranchCache(?int $branchId = null): void
    {
        cache()->forget(static::branchCacheKey($branchId));
        cache()->forget('pos_sale_categories_branch_all');
        cache()->forget('pos_sale_categories');
    }

    /**
     * Get cached sale categories strictly scoped to a branch (default POS category first).
     *
     * @return Collection<int, SaleCategory>
     */
    public static function getCachedForBranch(?int $branchId): Collection
    {
        return cache()->remember(static::branchCacheKey($branchId), 600, function () use ($branchId) {
            return static::query()
                ->when($branchId, fn (Builder $q) => $q->where('branch_id', $branchId))
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get();
        });
    }

    /**
     * Resolve a SaleCategory for a target branch (falls back by category name if the ID belongs to another branch).
     */
    public static function resolveForBranch(?int $saleCategoryId, ?int $branchId): ?self
    {
        if (! $saleCategoryId) {
            return null;
        }

        if (! $branchId) {
            return static::find($saleCategoryId);
        }

        $branchCategories = static::getCachedForBranch($branchId);
        $direct = $branchCategories->firstWhere('id', $saleCategoryId);
        if ($direct) {
            return $direct;
        }

        $source = static::find($saleCategoryId);
        if (! $source) {
            return null;
        }

        return static::resolveByNameForBranch($source->name, $branchId);
    }

    public static function resolveByNameForBranch(?string $name, ?int $branchId): ?self
    {
        $normalized = mb_strtolower(trim((string) $name));
        if ($normalized === '') {
            return null;
        }

        $categories = $branchId ? static::getCachedForBranch($branchId) : static::query()->orderBy('id')->get();

        return $categories->first(
            fn (self $category) => mb_strtolower(trim((string) $category->name)) === $normalized
        );
    }

    public static function resolveIdForBranch(?int $saleCategoryId, ?int $branchId): ?int
    {
        return static::resolveForBranch($saleCategoryId, $branchId)?->id;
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

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'sale_category_id');
    }

    public function commissionSchemes(): HasMany
    {
        return $this->hasMany(CommissionScheme::class, 'target_sale_category_id');
    }

    /**
     * Customers that default to this sale category.
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'sale_category_id');
    }
}
