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

class AdjustCustomerLoyaltyPoints
{
    public function execute(
        int $branchId,
        Customer $customer,
        string $mode,
        int $points = 0,
        ?string $expiresAt = null,
        ?bool $isActive = null,
        ?string $notes = null,
        bool $updateExpiresAt = false,
    ): CustomerBranchLoyalty {
        PermissionHelper::enforceActionPermission(Auth::user(), ['bo.loyalty.manage', 'fo.loyalty.manage']);

        if (Auth::check()) {
            $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()
                ->pluck('branches.id')
                ->map(fn ($id) => (int) $id)
                ->all();
            abort_unless(in_array($branchId, $allowedBranchIds, true), 403);
        }

        if (! in_array($mode, ['add', 'deduct', 'set', 'meta_only'], true)) {
            throw new InvalidArgumentException('Mode penyesuaian poin tidak valid.');
        }

        if ($mode !== 'meta_only' && $points < 0) {
            throw new InvalidArgumentException('Jumlah poin tidak boleh negatif.');
        }

        return DB::transaction(function () use (
            $branchId,
            $customer,
            $mode,
            $points,
            $expiresAt,
            $isActive,
            $notes,
            $updateExpiresAt
        ): CustomerBranchLoyalty {
            $setting = LoyaltySetting::forBranch($branchId);
            $userId = Auth::id();

            $membership = CustomerBranchLoyalty::query()
                ->where('branch_id', $branchId)
                ->where('customer_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                $membership = CustomerBranchLoyalty::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customer->id,
                    'is_active' => $isActive ?? true,
                    'points_balance' => 0,
                    'joined_at' => now()->toDateString(),
                    'expires_at' => $updateExpiresAt
                        ? (filled($expiresAt) ? Carbon::parse($expiresAt)->toDateString() : null)
                        : $setting->resolveDefaultExpiresAt()?->toDateString(),
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            }

            $before = (int) $membership->points_balance;
            $after = $before;
            $type = LoyaltyPointTransaction::TYPE_MANUAL_SET;
            $defaultDescription = 'Penyesuaian poin manual';

            if ($mode === 'add') {
                $after = $before + $points;
                $type = LoyaltyPointTransaction::TYPE_MANUAL_ADD;
                $defaultDescription = 'Penambahan poin manual oleh admin/owner';
            } elseif ($mode === 'deduct') {
                if ($points > $before) {
                    throw new InvalidArgumentException("Saldo poin tidak mencukupi. Saldo saat ini: {$before} poin.");
                }
                $after = $before - $points;
                $type = LoyaltyPointTransaction::TYPE_MANUAL_DEDUCT;
                $defaultDescription = 'Pengurangan poin manual oleh admin/owner';
            } elseif ($mode === 'set') {
                $after = $points;
                $type = LoyaltyPointTransaction::TYPE_MANUAL_SET;
                $defaultDescription = "Penyesuaian saldo poin dari {$before} ke {$after}";
            }

            $updates = [
                'points_balance' => $after,
                'updated_by' => $userId,
            ];

            if ($updateExpiresAt) {
                $updates['expires_at'] = filled($expiresAt) ? Carbon::parse($expiresAt)->toDateString() : null;
            }
            if ($isActive !== null) {
                $updates['is_active'] = $isActive;
            }

            $membership->update($updates);

            $delta = $after - $before;
            if ($mode !== 'meta_only' && $delta !== 0) {
                LoyaltyPointTransaction::create([
                    'branch_id' => $branchId,
                    'customer_id' => $customer->id,
                    'customer_branch_loyalty_id' => $membership->id,
                    'type' => $type,
                    'points' => $delta,
                    'balance_before' => $before,
                    'balance_after' => $after,
                    'monetary_value' => $setting->calculateRedemptionDiscount(abs($delta)),
                    'description' => filled($notes) ? trim($notes) : $defaultDescription,
                    'created_by' => $userId,
                ]);
            }

            if ($membership->is_active && ! $customer->is_loyalty_member) {
                $customer->update(['is_loyalty_member' => true]);
            }

            return $membership->fresh();
        });
    }
}

