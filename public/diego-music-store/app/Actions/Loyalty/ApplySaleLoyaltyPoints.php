<?php

namespace App\Actions\Loyalty;

use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ApplySaleLoyaltyPoints
{
    /**
     * Apply loyalty redemption and/or earning inside an active DB transaction.
     */
    public function execute(Sale $sale, int $pointsRedeemed = 0, int $discountAmount = 0): Sale
    {
        if ($sale->is_operational_only || ! $sale->customer_id) {
            $sale->update([
                'loyalty_points_earned' => 0,
                'loyalty_points_redeemed' => 0,
                'loyalty_discount_amount' => 0,
                'loyalty_points_balance_after' => null,
            ]);

            return $sale;
        }

        $branchId = (int) $sale->branch_id;
        $customerId = (int) $sale->customer_id;
        $pointsRedeemed = max(0, $pointsRedeemed);
        $discountAmount = max(0, $discountAmount);
        $userId = Auth::id() ?? $sale->created_by;

        $membership = CustomerBranchLoyalty::query()
            ->where('branch_id', $branchId)
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->first();

        if (! $membership || ! $membership->isCurrentlyActive()) {
            if ($pointsRedeemed > 0) {
                throw new InvalidArgumentException('Pelanggan bukan member loyalti aktif di cabang ini sehingga tidak dapat menukar poin.');
            }

            $sale->update([
                'loyalty_points_earned' => 0,
                'loyalty_points_redeemed' => 0,
                'loyalty_discount_amount' => 0,
                'loyalty_points_balance_after' => $membership ? max(0, (int) $membership->points_balance) : null,
            ]);

            return $sale;
        }

        $setting = LoyaltySetting::forBranch($branchId);
        $balance = (int) $membership->points_balance;

        // Step A: Redeem points
        if ($pointsRedeemed > 0) {
            if ($pointsRedeemed > $balance) {
                throw new InvalidArgumentException("Saldo poin tidak mencukupi untuk penukaran {$pointsRedeemed} poin.");
            }

            $before = $balance;
            $balance -= $pointsRedeemed;

            LoyaltyPointTransaction::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'customer_branch_loyalty_id' => $membership->id,
                'sale_id' => $sale->id,
                'type' => LoyaltyPointTransaction::TYPE_REDEEM,
                'points' => -$pointsRedeemed,
                'balance_before' => $before,
                'balance_after' => $balance,
                'monetary_value' => $discountAmount,
                'description' => "Penukaran {$pointsRedeemed} poin pada Invoice {$sale->invoice_number}",
                'created_by' => $userId,
            ]);
        }

        // Step B: Earn points only when sale is completed
        $earnedPoints = 0;
        if ($sale->status === 'completed' && $setting->is_enabled) {
            $earnedPoints = $setting->calculateEarnedPoints((int) $sale->grand_total);
            if ($earnedPoints > 0) {
                $before = $balance;
                $balance += $earnedPoints;

                LoyaltyPointTransaction::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customerId,
                    'customer_branch_loyalty_id' => $membership->id,
                    'sale_id' => $sale->id,
                    'type' => LoyaltyPointTransaction::TYPE_EARN,
                    'points' => $earnedPoints,
                    'balance_before' => $before,
                    'balance_after' => $balance,
                    'monetary_value' => (int) $sale->grand_total,
                    'description' => "Perolehan poin dari Invoice {$sale->invoice_number}",
                    'created_by' => $userId,
                ]);
            }
        }

        $membership->update([
            'points_balance' => $balance,
            'updated_by' => $userId,
        ]);

        $sale->update([
            'loyalty_points_earned' => $earnedPoints,
            'loyalty_points_redeemed' => $pointsRedeemed,
            'loyalty_discount_amount' => $discountAmount,
            'loyalty_points_balance_after' => $balance,
        ]);

        return $sale;
    }
}

