<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    /**
     * Execute the action to create a user and assign branches and roles.
     *
     * @param  array<string, mixed>  $data
     * @return User
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data) {
            // Extract relation arrays
            $branches = Arr::pull($data, 'branches', []);
            $roles = Arr::pull($data, 'roles', []);

            // Create the user record
            $user = User::create($data);

            // Sync relation data
            $user->branches()->sync($branches);
            $user->syncRoles($roles);

            // Sync auto-created Employee record with assigned branch & role
            $autoEmployee = $user->employee()->first();
            if ($autoEmployee) {
                if ($user->hasRole(['owner', 'Owner', 'super_admin', 'Super Admin'])) {
                    $autoEmployee->forceDelete();
                } elseif (!empty($branches)) {
                    $firstBranchId = (int) collect($branches)->first();
                    if ($firstBranchId > 0) {
                        $autoEmployee->update(['branch_id' => $firstBranchId]);
                    }
                }
            }

            return $user;
        });
    }
}
