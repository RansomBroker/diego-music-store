<?php

namespace App\Actions\Loyalty;

use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\LoyaltySetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateLoyaltySetting
{
    public function execute(int $branchId, array $data): LoyaltySetting
    {
        PermissionHelper::enforceActionPermission(Auth::user(), ['bo.loyalty.settings', 'fo.loyalty.settings']);

        if (Auth::check()) {
            $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();
            abort_unless(in_array($branchId, $allowedBranchIds, true), 403);
        }

        if ($branchId <= 0) {
            throw new InvalidArgumentException('Cabang tidak valid.');
        }

        $isEnabled = (bool) ($data['is_enabled'] ?? true);
        $earnSpendAmount = (int) ($data['earn_spend_amount'] ?? LoyaltySetting::DEFAULT_EARN_SPEND_AMOUNT);
        $earnPoints = (int) ($data['earn_points'] ?? LoyaltySetting::DEFAULT_EARN_POINTS);
        $pointValueRupiah = (int) ($data['point_value_rupiah'] ?? LoyaltySetting::DEFAULT_POINT_VALUE_RUPIAH);
        $minSpendToRedeem = (int) ($data['min_spend_to_redeem'] ?? 0);
        $rawDays = $data['default_membership_days'] ?? null;
        $defaultMembershipDays = ($rawDays === null || $rawDays === '' || (int) $rawDays <= 0)
            ? null
            : (int) $rawDays;

        if ($earnSpendAmount < 1) {
            throw new InvalidArgumentException('Minimal nominal kelipatan belanja harus lebih dari Rp 0.');
        }
        if ($earnPoints < 0) {
            throw new InvalidArgumentException('Jumlah poin per kelipatan tidak boleh negatif.');
        }
        if ($pointValueRupiah < 1) {
            throw new InvalidArgumentException('Nilai tukar rupiah per poin harus lebih dari Rp 0.');
        }
        if ($minSpendToRedeem < 0) {
            throw new InvalidArgumentException('Minimal belanja penukaran tidak boleh negatif.');
        }

        return DB::transaction(function () use (
            $branchId,
            $isEnabled,
            $earnSpendAmount,
            $earnPoints,
            $pointValueRupiah,
            $minSpendToRedeem,
            $defaultMembershipDays
        ): LoyaltySetting {
            $setting = LoyaltySetting::query()->updateOrCreate(
                ['branch_id' => $branchId],
                [
                    'is_enabled' => $isEnabled,
                    'earn_spend_amount' => $earnSpendAmount,
                    'earn_points' => $earnPoints,
                    'point_value_rupiah' => $pointValueRupiah,
                    'min_spend_to_redeem' => $minSpendToRedeem,
                    'default_membership_days' => $defaultMembershipDays,
                ]
            );

            LoyaltySetting::forgetBranchCache($branchId);

            return $setting->fresh();
        });
    }
}

