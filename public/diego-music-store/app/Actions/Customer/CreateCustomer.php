<?php

namespace App\Actions\Customer;

use App\Helpers\BranchHelper;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltySetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateCustomer
{
    /**
     * Execute the action to create a customer and sync branch-isolated loyalty membership.
     * Note: loyalty points cannot be set or adjusted from customer creation — use Loyalty Program actions.
     *
     * @param  array<string, mixed>  $data
     * @return Customer
     */
    public function execute(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            $branchId = isset($data['branch_id']) && (int) $data['branch_id'] > 0
                ? (int) $data['branch_id']
                : (Auth::check() ? BranchHelper::getActiveBranchId() : null);

            $hasLoyaltyExpiresAt = array_key_exists('loyalty_expires_at', $data);
            $loyaltyExpiresAt = $data['loyalty_expires_at'] ?? null;
            $hasLoyaltyMemberFlag = array_key_exists('is_loyalty_member', $data);

            unset($data['branch_id'], $data['loyalty_expires_at'], $data['loyalty_points']);
            $data['loyalty_points'] = 0;
            $data['is_loyalty_member'] = (bool) ($data['is_loyalty_member'] ?? false);

            $customer = Customer::create($data);

            if ($branchId && $hasLoyaltyMemberFlag && (bool) $data['is_loyalty_member']) {
                $setting = LoyaltySetting::forBranch((int) $branchId);
                $expiresAt = ($hasLoyaltyExpiresAt && filled($loyaltyExpiresAt))
                    ? Carbon::parse($loyaltyExpiresAt)->toDateString()
                    : $setting->resolveDefaultExpiresAt()?->toDateString();

                CustomerBranchLoyalty::create([
                    'branch_id' => (int) $branchId,
                    'customer_id' => $customer->id,
                    'is_active' => true,
                    'points_balance' => 0,
                    'joined_at' => now()->toDateString(),
                    'expires_at' => $expiresAt,
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
            }

            return $customer;
        });
    }
}
