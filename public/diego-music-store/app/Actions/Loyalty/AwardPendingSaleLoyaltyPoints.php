<?php

namespace App\Actions\Loyalty;

use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;

class AwardPendingSaleLoyaltyPoints
{
    /**
     * Award points when a credit/piutang sale becomes fully paid (completed). Idempotent.
     */
    public function execute(Sale $sale): int
    {
        if (
            $sale->is_operational_only
            || ! $sale->customer_id
            || $sale->status !== 'completed'
            || (int) $sale->loyalty_points_earned > 0
        ) {
            return 0;
        }

        $alreadyEarned = LoyaltyPointTransaction::query()
            ->where('sale_id', $sale->id)
            ->where('type', LoyaltyPointTransaction::TYPE_EARN)
            ->exists();
        if ($alreadyEarned) {
            return 0;
        }

        $branchId = (int) $sale->branch_id;
        $customerId = (int) $sale->customer_id;
        $setting = LoyaltySetting::forBranch($branchId);
        if (! $setting->is_enabled) {
            return 0;
        }

        $membership = CustomerBranchLoyalty::query()
            ->where('branch_id', $branchId)
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->first();

        if (! $membership || ! $membership->isCurrentlyActive()) {
            return 0;
        }

        $earnedPoints = $setting->calculateEarnedPoints((int) $sale->grand_total);
        if ($earnedPoints <= 0) {
            return 0;
        }

        $before = (int) $membership->points_balance;
        $after = $before + $earnedPoints;
        $userId = Auth::id() ?? $sale->created_by;

        $membership->update([
            'points_balance' => $after,
            'updated_by' => $userId,
        ]);

        LoyaltyPointTransaction::create([
            'branch_id' => $branchId,
            'customer_id' => $customerId,
            'customer_branch_loyalty_id' => $membership->id,
            'sale_id' => $sale->id,
            'type' => LoyaltyPointTransaction::TYPE_EARN,
            'points' => $earnedPoints,
            'balance_before' => $before,
            'balance_after' => $after,
            'monetary_value' => (int) $sale->grand_total,
            'description' => "Perolehan poin saat pelunasan piutang Invoice {$sale->invoice_number}",
            'created_by' => $userId,
        ]);

        $sale->update([
            'loyalty_points_earned' => $earnedPoints,
            'loyalty_points_balance_after' => $after,
        ]);

        return $earnedPoints;
    }
}

