<?php

namespace App\Actions\Loyalty;

use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\SalesReturn;
use Illuminate\Support\Facades\Auth;

class ClawbackReturnLoyaltyPoints
{
    /**
     * Proportionally claw back earned points when a sales return is posted.
     */
    public function execute(SalesReturn $salesReturn): int
    {
        $sale = $salesReturn->sale;
        if (
            ! $sale
            || ! $sale->customer_id
            || (int) $sale->loyalty_points_earned <= 0
            || (int) $sale->grand_total <= 0
            || (int) $salesReturn->total_refund <= 0
        ) {
            return 0;
        }

        $alreadyClawedForThisReturn = LoyaltyPointTransaction::query()
            ->where('sales_return_id', $salesReturn->id)
            ->where('type', LoyaltyPointTransaction::TYPE_RETURN_CLAWBACK)
            ->exists();
        if ($alreadyClawedForThisReturn) {
            return 0;
        }

        $membership = CustomerBranchLoyalty::query()
            ->where('branch_id', (int) $sale->branch_id)
            ->where('customer_id', (int) $sale->customer_id)
            ->lockForUpdate()
            ->first();

        if (! $membership) {
            return 0;
        }

        $alreadyClawedForSale = (int) abs((int) LoyaltyPointTransaction::query()
            ->where('sale_id', $sale->id)
            ->where('type', LoyaltyPointTransaction::TYPE_RETURN_CLAWBACK)
            ->sum('points'));

        $remainingEarned = max(0, (int) $sale->loyalty_points_earned - $alreadyClawedForSale);
        if ($remainingEarned <= 0) {
            return 0;
        }

        $ratio = min(1.0, max(0.0, ((float) $salesReturn->total_refund) / ((float) $sale->grand_total)));
        $proportional = (int) round(((int) $sale->loyalty_points_earned) * $ratio);
        $clawback = min($proportional, $remainingEarned, max(0, (int) $membership->points_balance));

        if ($clawback <= 0) {
            return 0;
        }

        $before = (int) $membership->points_balance;
        $after = $before - $clawback;
        $userId = Auth::id() ?? $salesReturn->created_by;

        $membership->update([
            'points_balance' => $after,
            'updated_by' => $userId,
        ]);

        LoyaltyPointTransaction::create([
            'branch_id' => (int) $sale->branch_id,
            'customer_id' => (int) $sale->customer_id,
            'customer_branch_loyalty_id' => $membership->id,
            'sale_id' => $sale->id,
            'sales_return_id' => $salesReturn->id,
            'type' => LoyaltyPointTransaction::TYPE_RETURN_CLAWBACK,
            'points' => -$clawback,
            'balance_before' => $before,
            'balance_after' => $after,
            'monetary_value' => (int) $salesReturn->total_refund,
            'description' => "Penarikan proporsional {$clawback} poin karena Retur {$salesReturn->return_number} (Invoice {$sale->invoice_number})",
            'created_by' => $userId,
        ]);

        return $clawback;
    }
}

