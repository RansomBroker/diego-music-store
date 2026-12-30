<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class LoyaltySetting extends Model
{
    use HasFactory;

    public const DEFAULT_EARN_SPEND_AMOUNT = 50000;
    public const DEFAULT_EARN_POINTS = 1;
    public const DEFAULT_POINT_VALUE_RUPIAH = 1000;
    public const DEFAULT_MIN_SPEND_TO_REDEEM = 200000;
    public const DEFAULT_MEMBERSHIP_DAYS = 365;

    protected $fillable = [
        'branch_id',
        'is_enabled',
        'earn_spend_amount',
        'earn_points',
        'point_value_rupiah',
        'min_spend_to_redeem',
        'default_membership_days',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'is_enabled' => 'boolean',
        'earn_spend_amount' => 'integer',
        'earn_points' => 'integer',
        'point_value_rupiah' => 'integer',
        'min_spend_to_redeem' => 'integer',
        'default_membership_days' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            if ($setting->branch_id) {
                self::forgetBranchCache((int) $setting->branch_id);
            }
            if ($setting->wasChanged('branch_id') && $setting->getOriginal('branch_id')) {
                self::forgetBranchCache((int) $setting->getOriginal('branch_id'));
            }
        });

        static::deleted(function (self $setting): void {
            if ($setting->branch_id) {
                self::forgetBranchCache((int) $setting->branch_id);
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public static function cacheKeyForBranch(int $branchId): string
    {
        return "loyalty_setting_branch_{$branchId}";
    }

    public static function forgetBranchCache(int $branchId): void
    {
        Cache::forget(self::cacheKeyForBranch($branchId));
    }

    public static function forBranch(?int $branchId): self
    {
        if (! $branchId || $branchId <= 0) {
            return new self([
                'is_enabled' => false,
                'earn_spend_amount' => self::DEFAULT_EARN_SPEND_AMOUNT,
                'earn_points' => self::DEFAULT_EARN_POINTS,
                'point_value_rupiah' => self::DEFAULT_POINT_VALUE_RUPIAH,
                'min_spend_to_redeem' => self::DEFAULT_MIN_SPEND_TO_REDEEM,
                'default_membership_days' => self::DEFAULT_MEMBERSHIP_DAYS,
            ]);
        }

        return Cache::remember(
            self::cacheKeyForBranch($branchId),
            now()->addMinutes(30),
            function () use ($branchId): self {
                return self::query()->firstOrCreate(
                    ['branch_id' => $branchId],
                    [
                        'is_enabled' => true,
                        'earn_spend_amount' => self::DEFAULT_EARN_SPEND_AMOUNT,
                        'earn_points' => self::DEFAULT_EARN_POINTS,
                        'point_value_rupiah' => self::DEFAULT_POINT_VALUE_RUPIAH,
                        'min_spend_to_redeem' => self::DEFAULT_MIN_SPEND_TO_REDEEM,
                        'default_membership_days' => self::DEFAULT_MEMBERSHIP_DAYS,
                    ]
                );
            }
        );
    }

    public function calculateEarnedPoints(int $grandTotal): int
    {
        if (! $this->is_enabled || $this->earn_spend_amount <= 0 || $this->earn_points <= 0 || $grandTotal < $this->earn_spend_amount) {
            return 0;
        }

        return intdiv($grandTotal, (int) $this->earn_spend_amount) * (int) $this->earn_points;
    }

    public function calculateRedemptionDiscount(int $points): int
    {
        return max(0, $points) * max(0, (int) $this->point_value_rupiah);
    }

    public function resolveDefaultExpiresAt(?CarbonInterface $from = null): ?Carbon
    {
        $days = (int) ($this->default_membership_days ?? 0);
        if ($days <= 0) {
            return null;
        }

        return Carbon::instance(($from ?? now())->toDateTimeImmutable())->addDays($days)->startOfDay();
    }
}

