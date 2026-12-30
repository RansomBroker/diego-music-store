<?php

namespace App\Actions\Loyalty;

use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ActivateCustomerLoyalty
{
    public function execute(
        int $branchId,
        Customer $customer,
        ?string $expiresAt = null,
        ?int $initialPoints = null,
        ?string $notes = null,
        bool $allowCashier = false,
    ): CustomerBranchLoyalty {
        $requiredPermissions = $allowCashier
            ? ['fo.pos.checkout', 'fo.customers.edit', 'fo.loyalty.manage', 'bo.loyalty.manage']
            : ['bo.loyalty.manage', 'fo.loyalty.manage'];
        PermissionHelper::enforceActionPermission(Auth::user(), $requiredPermissions);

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

        $hasManagePermission = ! Auth::check() || PermissionHelper::can(Auth::user(), ['bo.loyalty.manage', 'fo.loyalty.manage']);
        if ($initialPoints !== null && $initialPoints < 0) {
            throw new InvalidArgumentException('Poin awal tidak boleh negatif.');
        }

        return DB::transaction(function () use (
            $branchId,
            $customer,
            $expiresAt,
            $initialPoints,
            $notes,
            $hasManagePermission
        ): CustomerBranchLoyalty {
            $setting = LoyaltySetting::forBranch($branchId);

            $membership = CustomerBranchLoyalty::query()
                ->where('branch_id', $branchId)
                ->where('customer_id', $customer->id)
                ->lockForUpdate()
                ->first();

            $resolvedExpiresAt = null;
            if (filled($expiresAt)) {
                $resolvedExpiresAt = Carbon::parse($expiresAt)->toDateString();
            } elseif (! $membership || $membership->isExpired()) {
                $resolvedExpiresAt = $setting->resolveDefaultExpiresAt()?->toDateString();
            } else {
                $resolvedExpiresAt = $membership->expires_at?->toDateString();
            }

            $userId = Auth::id();

            if (! $membership) {
                $membership = CustomerBranchLoyalty::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customer->id,
                    'is_active' => true,
                    'points_balance' => 0,
                    'joined_at' => now()->toDateString(),
                    'expires_at' => $resolvedExpiresAt,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            } else {
                $membership->update([
                    'is_active' => true,
                    'joined_at' => $membership->joined_at ?? now()->toDateString(),
                    'expires_at' => $resolvedExpiresAt,
                    'updated_by' => $userId,
                ]);
            }

            if ($initialPoints !== null && $initialPoints > 0 && $hasManagePermission) {
                $before = (int) $membership->points_balance;
                $after = $before + $initialPoints;

                $membership->update([
                    'points_balance' => $after,
                    'updated_by' => $userId,
                ]);

                LoyaltyPointTransaction::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customer->id,
                    'customer_branch_loyalty_id' => $membership->id,
                    'type' => LoyaltyPointTransaction::TYPE_MANUAL_ADD,
                    'points' => $initialPoints,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'monetary_value' => $setting->calculateRedemptionDiscount($initialPoints),
                    'description' => filled($notes) ? trim($notes) : 'Penambahan poin saat aktivasi member',
                    'created_by' => $userId,
                ]);
            }

            if (! $customer->is_loyalty_member) {
                $customer->update(['is_loyalty_member' => true]);
            }

            return $membership->fresh();
        });
    }
}

