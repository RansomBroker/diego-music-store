<?php

namespace App\Actions\Customer;

use App\Helpers\BranchHelper;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltySetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UpdateCustomer
{
    /**
     * Execute the action to update a customer and sync branch-isolated loyalty membership.
     * Note: loyalty points cannot be adjusted from customer update — use Loyalty Program actions.
     *
     * @param  Customer  $customer
     * @param  array<string, mixed>  $data
     * @return Customer
     */
    public function execute(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $branchId = isset($data['branch_id']) && (int) $data['branch_id'] > 0
                ? (int) $data['branch_id']
                : (Auth::check() ? BranchHelper::getActiveBranchId() : null);

            $hasLoyaltyExpiresAt = array_key_exists('loyalty_expires_at', $data);
            $loyaltyExpiresAt = $data['loyalty_expires_at'] ?? null;
            $hasLoyaltyMemberFlag = array_key_exists('is_loyalty_member', $data);

            unset($data['branch_id'], $data['loyalty_expires_at'], $data['loyalty_points']);

            $customer->update($data);

            if ($branchId && $hasLoyaltyMemberFlag) {
                $isMember = (bool) $data['is_loyalty_member'];
                $setting = LoyaltySetting::forBranch((int) $branchId);

                $membership = CustomerBranchLoyalty::query()
                    ->where('branch_id', (int) $branchId)
                    ->where('customer_id', $customer->id)
                    ->lockForUpdate()
                    ->first();

                if ($isMember) {
                    $resolvedExpiresAt = null;
                    if ($hasLoyaltyExpiresAt && filled($loyaltyExpiresAt)) {
                        $resolvedExpiresAt = Carbon::parse($loyaltyExpiresAt)->toDateString();
                    } elseif ($hasLoyaltyExpiresAt) {
                        $resolvedExpiresAt = null;
                    } elseif (! $membership || $membership->isExpired()) {
                        $resolvedExpiresAt = $setting->resolveDefaultExpiresAt()?->toDateString();
                    } else {
                        $resolvedExpiresAt = $membership->expires_at?->toDateString();
                    }

                    if (! $membership) {
                        CustomerBranchLoyalty::create([
                            'branch_id' => (int) $branchId,
                            'customer_id' => $customer->id,
                            'is_active' => true,
                            'points_balance' => 0,
                            'joined_at' => now()->toDateString(),
                            'expires_at' => $resolvedExpiresAt,
                            'created_by' => Auth::id(),
                            'updated_by' => Auth::id(),
                        ]);
                    } else {
                        $membership->update([
                            'is_active' => true,
                            'joined_at' => $membership->joined_at ?? now()->toDateString(),
                            'expires_at' => $resolvedExpiresAt,
                            'updated_by' => Auth::id(),
                        ]);
                    }
                } elseif ($membership) {
                    $updates = [
                        'is_active' => false,
                        'updated_by' => Auth::id(),
                    ];
                    if ($hasLoyaltyExpiresAt) {
                        $updates['expires_at'] = filled($loyaltyExpiresAt) ? Carbon::parse($loyaltyExpiresAt)->toDateString() : null;
                    }
                    $membership->update($updates);
                }
            }

            return $customer;
        });
    }
}
