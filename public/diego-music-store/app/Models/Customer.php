<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'date_of_birth',
        'customer_label_id',
        'pricing_tier_id',
        'sale_category_id',
        'is_loyalty_member',
        'loyalty_points',
        'deposit_balance',
        'outstanding_debt',
    ];

    protected $casts = [
        'is_loyalty_member' => 'boolean',
        'loyalty_points' => 'integer',
        'date_of_birth' => 'date',
    ];

    /**
     * Get the customer's label.
     */
    public function label()
    {
        return $this->belongsTo(CustomerLabel::class, 'customer_label_id');
    }

    /**
     * Get the customer's pricing tier.
     */
    public function pricingTier()
    {
        return $this->belongsTo(PricingTier::class, 'pricing_tier_id');
    }

    /**
     * Get the customer's default sale category.
     */
    public function saleCategory()
    {
        return $this->belongsTo(SaleCategory::class, 'sale_category_id');
    }

    /**
     * Get the deposits associated with the customer.
     */
    public function deposits()
    {
        return $this->hasMany(CustomerDeposit::class);
    }

    /**
     * Get branch-isolated loyalty memberships for this customer.
     */
    public function branchLoyalties()
    {
        return $this->hasMany(CustomerBranchLoyalty::class);
    }

    /**
     * Get loyalty point transaction history for this customer.
     */
    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyPointTransaction::class);
    }

    /**
     * Resolve loyalty membership record for a specific branch.
     */
    public function loyaltyForBranch(?int $branchId): ?CustomerBranchLoyalty
    {
        if (! $branchId || $branchId <= 0) {
            return null;
        }

        if ($this->relationLoaded('branchLoyalties')) {
            return $this->branchLoyalties->firstWhere('branch_id', (int) $branchId);
        }

        return $this->branchLoyalties()->where('branch_id', (int) $branchId)->first();
    }

    public function isActiveLoyaltyMemberForBranch(?int $branchId): bool
    {
        return $this->loyaltyForBranch($branchId)?->isCurrentlyActive() ?? false;
    }

    public function loyaltyPointsForBranch(?int $branchId): int
    {
        $membership = $this->loyaltyForBranch($branchId);

        return $membership ? max(0, (int) $membership->points_balance) : 0;
    }

    /**
     * Calculate total outstanding piutang dynamically across all unpaid sales.
     */
    public function getTotalPiutangAttribute(): float
    {
        $unpaidSales = Sale::where('customer_id', $this->id)
            ->where(function ($q) {
                $q->where('payment_method', 'like', '%piutang%')
                  
                  ->orWhere('status', '!=', 'completed');
            })
            ->get();

        $total = 0;
        foreach ($unpaidSales as $sale) {
            $total += $sale->getPiutangAmount();
        }

        return max(0, $total ?: floatval($this->outstanding_debt ?? 0));
    }

    protected static function booted()
    {
        static::saving(function ($customer) {
            if ($customer->customer_label_id && !is_numeric($customer->customer_label_id)) {
                $labelName = $customer->customer_label_id;
                $key = \Illuminate\Support\Str::slug($labelName);

                $label = CustomerLabel::firstOrCreate(
                    ['key' => $key],
                    ['name' => $labelName]
                );

                $customer->customer_label_id = $label->id;
            }
        });
    }
}
