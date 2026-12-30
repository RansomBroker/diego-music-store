<?php

namespace App\Actions\Loyalty;

use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltySetting;
use InvalidArgumentException;

class ValidateAndPrepareRedemption
{
    /**
     * @return array{points_redeemed: int, discount_amount: int, setting: LoyaltySetting, membership: ?CustomerBranchLoyalty}
     */
    public function execute(
        int $branchId,
        ?int $customerId,
        int $requestedPoints,
        int $subtotalAfterRegularDiscount,
    ): array {
        $setting = LoyaltySetting::forBranch($branchId);
        $requestedPoints = max(0, $requestedPoints);

        if ($requestedPoints === 0) {
            return [
                'points_redeemed' => 0,
                'discount_amount' => 0,
                'setting' => $setting,
                'membership' => $customerId
                    ? CustomerBranchLoyalty::query()
                        ->where('branch_id', $branchId)
                        ->where('customer_id', $customerId)
                        ->first()
                    : null,
            ];
        }

        if (! $setting->is_enabled) {
            throw new InvalidArgumentException('Program loyalti sedang dinonaktifkan untuk cabang ini.');
        }

        if (! $customerId) {
            throw new InvalidArgumentException('Pilih pelanggan member aktif untuk menukar poin loyalti.');
        }

        $membership = CustomerBranchLoyalty::query()
            ->where('branch_id', $branchId)
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->first();

        if (! $membership || ! $membership->is_active) {
            throw new InvalidArgumentException('Pelanggan belum terdaftar sebagai member loyalti aktif di cabang ini.');
        }

        if ($membership->isExpired()) {
            $expStr = $membership->expires_at?->format('d/m/Y') ?? '-';
            throw new InvalidArgumentException("Masa aktif member pelanggan telah berakhir pada {$expStr}.");
        }

        $eligibleSpend = max(0, $subtotalAfterRegularDiscount);
        if ((int) $setting->min_spend_to_redeem > 0 && $eligibleSpend < (int) $setting->min_spend_to_redeem) {
            $minFormatted = number_format((int) $setting->min_spend_to_redeem, 0, ',', '.');
            throw new InvalidArgumentException("Minimal belanja Rp {$minFormatted} untuk dapat menukar poin loyalti.");
        }

        if ($requestedPoints > (int) $membership->points_balance) {
            throw new InvalidArgumentException("Jumlah poin yang ditukar ({$requestedPoints}) melebihi saldo poin aktif ({$membership->points_balance}).");
        }

        $pointValue = max(1, (int) $setting->point_value_rupiah);
        $maxPointsByBill = intdiv($eligibleSpend, $pointValue);
        if ($requestedPoints > $maxPointsByBill) {
            throw new InvalidArgumentException("Maksimal poin yang dapat ditukar untuk tagihan ini adalah {$maxPointsByBill} poin.");
        }

        $discountAmount = $setting->calculateRedemptionDiscount($requestedPoints);

        return [
            'points_redeemed' => $requestedPoints,
            'discount_amount' => $discountAmount,
            'setting' => $setting,
            'membership' => $membership,
        ];
    }
}

