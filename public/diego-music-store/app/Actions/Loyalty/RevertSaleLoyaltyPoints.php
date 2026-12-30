<?php

namespace App\Actions\Loyalty;

use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;

class RevertSaleLoyaltyPoints
{
    /**
     * Reverse previously earned/redeemed points for a sale (used on POS edit and delete).
     */
    public function execute(Sale $sale, string $reasonType = LoyaltyPointTransaction::TYPE_SALE_VOID_REVERSAL): void
    {
        if (! $sale->customer_id) {
            return;
        }

        $earned = max(0, (int) $sale->loyalty_points_earned);
        $redeemed = max(0, (int) $sale->loyalty_points_redeemed);

        $alreadyClawedBack = (int) abs((int) LoyaltyPointTransaction::query()
            ->where('sale_id', $sale->id)
            ->where('type', LoyaltyPointTransaction::TYPE_RETURN_CLAWBACK)
            ->sum('points'));

        $netEarnedToRevert = max(0, $earned - $alreadyClawedBack);

        if ($netEarnedToRevert === 0 && $redeemed === 0) {
            return;
        }

        $membership = CustomerBranchLoyalty::query()
            ->where('branch_id', (int) $sale->branch_id)
            ->where('customer_id', (int) $sale->customer_id)
            ->lockForUpdate()
            ->first();

        if (! $membership) {
            return;
        }

        $userId = Auth::id();
        $balance = (int) $membership->points_balance;
        $label = $reasonType === LoyaltyPointTransaction::TYPE_SALE_EDIT_REVERSAL
            ? 'Koreksi edit'
            : 'Pembatalan';

        // 1. Refund redeemed points first so balance stays accurate
        if ($redeemed > 0) {
            $before = $balance;
            $balance += $redeemed;

            LoyaltyPointTransaction::create([
                'branch_id' => (int) $sale->branch_id,
                'customer_id' => (int) $sale->customer_id,
                'customer_branch_loyalty_id' => $membership->id,
                'sale_id' => $sale->id,
                'type' => $reasonType,
                'points' => $redeemed,
                'balance_before' => $before,
                'balance_after' => $balance,
                'monetary_value' => (int) $sale->loyalty_discount_amount,
                'description' => "{$label} transaksi {$sale->invoice_number}: pengembalian {$redeemed} poin yang ditukar",
                'created_by' => $userId,
            ]);
        }

        // 2. Claw back net earned points (floor balance at 0)
        if ($netEarnedToRevert > 0) {
            $deducted = min($balance, $netEarnedToRevert);
            if ($deducted > 0) {
                $before = $balance;
                $balance -= $deducted;

                LoyaltyPointTransaction::create([
                    'branch_id' => (int) $sale->branch_id,
                    'customer_id' => (int) $sale->customer_id,
                    'customer_branch_loyalty_id' => $membership->id,
                    'sale_id' => $sale->id,
                    'type' => $reasonType,
                    'points' => -$deducted,
                    'balance_before' => $before,
                    'balance_after' => $balance,
                    'monetary_value' => (int) $sale->grand_total,
                    'description' => "{$label} transaksi {$sale->invoice_number}: penarikan {$deducted} poin yang didapat",
                    'created_by' => $userId,
                ]);
            }
        }

        $membership->update([
            'points_balance' => max(0, $balance),
            'updated_by' => $userId,
        ]);

        if ($reasonType === LoyaltyPointTransaction::TYPE_SALE_EDIT_REVERSAL) {
            $sale->update([
                'loyalty_points_earned' => 0,
                'loyalty_points_redeemed' => 0,
                'loyalty_discount_amount' => 0,
            ]);
        }
    }
}

