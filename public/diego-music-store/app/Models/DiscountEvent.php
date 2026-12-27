<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class DiscountEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'min_margin_percent',
        'max_discount_percent',
        'max_discount_amount',
        'included_categories',
        'included_sale_categories',
        'min_product_price',
        'is_active',
        'description',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'min_margin_percent' => 'float',
        'max_discount_percent' => 'float',
        'max_discount_amount' => 'integer',
        'included_categories' => 'array',
        'included_sale_categories' => 'array',
        'min_product_price' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $event): void {
            if ($event->branch_id) {
                self::forgetBranchCache((int) $event->branch_id);
            }
            if ($event->wasChanged('branch_id') && $event->getOriginal('branch_id')) {
                self::forgetBranchCache((int) $event->getOriginal('branch_id'));
            }
        });

        static::deleted(function (self $event): void {
            if ($event->branch_id) {
                self::forgetBranchCache((int) $event->branch_id);
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function cacheKeyForBranch(int $branchId): string
    {
        return "active_discount_event_branch_{$branchId}";
    }

    public static function forgetBranchCache(int $branchId): void
    {
        Cache::forget(self::cacheKeyForBranch($branchId));
    }

    public static function activeForBranch(?int $branchId): ?self
    {
        if (! $branchId || $branchId <= 0) {
            return null;
        }

        $cached = Cache::remember(
            self::cacheKeyForBranch($branchId),
            now()->addHours(12),
            static function () use ($branchId): self|false {
                $event = self::query()
                    ->where('branch_id', $branchId)
                    ->where('is_active', true)
                    ->orderByDesc('id')
                    ->first();

                return $event ?? false;
            }
        );

        return $cached instanceof self ? $cached : null;
    }

    public function matchesProductCategory(?string $category): bool
    {
        $included = array_values(array_filter(array_map(
            static fn ($item): string => strtolower(trim((string) $item)),
            is_array($this->included_categories) ? $this->included_categories : []
        ), static fn (string $item): bool => $item !== ''));

        if (empty($included)) {
            return true;
        }

        $productCategory = strtolower(trim((string) $category));
        if ($productCategory === '') {
            return false;
        }

        return in_array($productCategory, $included, true);
    }

    public function matchesSaleCategory(?string $saleCategory): bool
    {
        $included = array_values(array_filter(array_map(
            static fn ($item): string => strtolower(trim((string) $item)),
            is_array($this->included_sale_categories) ? $this->included_sale_categories : []
        ), static fn (string $item): bool => $item !== ''));

        if (empty($included)) {
            return true;
        }

        if ($saleCategory === null || trim($saleCategory) === '') {
            return true;
        }

        return in_array(strtolower(trim($saleCategory)), $included, true);
    }

    public function matchesProductPrice(int $basePrice): bool
    {
        $minPrice = $this->min_product_price !== null ? (int) $this->min_product_price : 0;
        if ($minPrice <= 0) {
            return true;
        }

        return $basePrice >= $minPrice;
    }

    public function formatCategoryScopeLabel(): string
    {
        $cats = array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            is_array($this->included_categories) ? $this->included_categories : []
        ), static fn (string $item): bool => $item !== ''));

        if (empty($cats)) {
            return 'Semua Kategori';
        }

        if (count($cats) <= 2) {
            return implode(', ', $cats);
        }

        return count($cats) . ' Kategori';
    }

    public function formatSaleCategoryScopeLabel(): string
    {
        $cats = array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            is_array($this->included_sale_categories) ? $this->included_sale_categories : []
        ), static fn (string $item): bool => $item !== ''));

        if (empty($cats)) {
            return 'Semua Penjualan';
        }

        if (count($cats) <= 2) {
            return implode(', ', $cats);
        }

        return count($cats) . ' Kategori';
    }

    public function formatMaxDiscountLabel(bool $includeNominalCap = true): string
    {
        $max = max(0.0, (float) $this->max_discount_percent);
        $formatted = fmod($max, 1.0) === 0.0
            ? (string) (int) $max
            : rtrim(rtrim(number_format($max, 2, ',', '.'), '0'), ',');

        $label = "Up To {$formatted}%";

        if ($includeNominalCap && $this->max_discount_amount && (int) $this->max_discount_amount > 0) {
            $label .= ' (Maks. ' . FormatHelper::rupiah((int) $this->max_discount_amount) . ')';
        }

        return $label;
    }
}

