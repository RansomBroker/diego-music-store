<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommissionScheme extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'employee_id',
        'name',
        'calculation_type',
        'rate',
        'applies_to',
        'target_product_id',
        'target_sale_category_id',
        'min_monthly_sales_target',
        'tiers',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'min_monthly_sales_target' => 'decimal:2',
        'tiers' => 'array',
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'commission_scheme_employee');
    }

    public function targetProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }

    public function targetCategory(): BelongsTo
    {
        return $this->belongsTo(SaleCategory::class, 'target_sale_category_id');
    }

    public function commissionLogs(): HasMany
    {
        return $this->hasMany(SalesCommissionLog::class, 'commission_scheme_id');
    }

    /**
     * Normalize configured commission tiers sorted ascending by min_monthly_sales.
     * Falls back to single-tier from min_monthly_sales_target when tiers JSON is empty.
     *
     * @return array<int, array{name: string, min_monthly_sales: float, rate: float}>
     */
    public function getNormalizedTiers(): array
    {
        $rawTiers = is_array($this->tiers) ? $this->tiers : [];
        $normalized = [];

        foreach ($rawTiers as $idx => $tier) {
            if (! is_array($tier)) {
                continue;
            }

            $minSales = (float) ($tier['min_monthly_sales'] ?? 0);
            $rate = (float) ($tier['rate'] ?? 0);
            $name = trim((string) ($tier['name'] ?? ''));

            if ($minSales <= 0 && $rate <= 0 && $name === '') {
                continue;
            }

            $normalized[] = [
                'name' => $name !== '' ? $name : 'Tier ' . (count($normalized) + 1),
                'min_monthly_sales' => max(0.0, $minSales),
                'rate' => max(0.0, $rate),
            ];
        }

        if ($normalized === [] && (float) $this->min_monthly_sales_target > 0) {
            $normalized[] = [
                'name' => $this->name ?: 'Tier 1',
                'min_monthly_sales' => (float) $this->min_monthly_sales_target,
                'rate' => (float) $this->rate,
            ];
        }

        usort(
            $normalized,
            fn (array $a, array $b): int => $a['min_monthly_sales'] <=> $b['min_monthly_sales']
        );

        return array_values($normalized);
    }

    /**
     * Resolve the single highest unlocked tier (non-stacking) for a given monthly sales total.
     *
     * @return array{
     *   has_tiers: bool,
     *   is_unlocked: bool,
     *   active_tier: array{name: string, min_monthly_sales: float, rate: float}|null,
     *   next_tier: array{name: string, min_monthly_sales: float, rate: float}|null,
     *   first_tier: array{name: string, min_monthly_sales: float, rate: float}|null,
     *   effective_rate: float,
     *   tiers: array<int, array{name: string, min_monthly_sales: float, rate: float}>
     * }
     */
    public function resolveTierForMonthlySales(float $monthlySales): array
    {
        $tiers = $this->getNormalizedTiers();

        if ($tiers === []) {
            return [
                'has_tiers' => false,
                'is_unlocked' => true,
                'active_tier' => null,
                'next_tier' => null,
                'first_tier' => null,
                'effective_rate' => (float) $this->rate,
                'tiers' => [],
            ];
        }

        $activeTier = null;
        $nextTier = null;

        foreach ($tiers as $tier) {
            if ($monthlySales >= $tier['min_monthly_sales']) {
                $activeTier = $tier;
            } elseif ($nextTier === null) {
                $nextTier = $tier;
            }
        }

        return [
            'has_tiers' => true,
            'is_unlocked' => $activeTier !== null,
            'active_tier' => $activeTier,
            'next_tier' => $nextTier,
            'first_tier' => $tiers[0],
            'effective_rate' => $activeTier ? (float) $activeTier['rate'] : 0.0,
            'tiers' => $tiers,
        ];
    }
}
