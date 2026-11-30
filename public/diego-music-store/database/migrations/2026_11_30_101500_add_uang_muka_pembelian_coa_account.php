<?php

use App\Models\Account;
use App\Models\Branch;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Provision header 112300000 (UANG MUKA PEMBELIAN) and detail account 112301001 (UANG MUKA PEMBELIAN)
     * for global COA and all existing branches.
     */
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $branchIds = array_merge([null], Branch::query()->pluck('id')->all());

        foreach ($branchIds as $branchId) {
            $rootAssetQuery = Account::query()->where('code', '100000000');
            if ($branchId === null) {
                $rootAssetQuery->whereNull('branch_id');
            } else {
                $rootAssetQuery->where('branch_id', $branchId);
            }
            $rootAsset = $rootAssetQuery->first();

            $header = Account::updateOrCreate(
                [
                    'code' => '112300000',
                    'branch_id' => $branchId,
                ],
                [
                    'name' => 'UANG MUKA PEMBELIAN',
                    'classification' => 'asset',
                    'account_subtype' => 'purchase_advance',
                    'normal_balance' => 'debit',
                    'is_header' => true,
                    'parent_id' => $rootAsset?->id,
                    'is_active' => true,
                ]
            );

            Account::updateOrCreate(
                [
                    'code' => '112301001',
                    'branch_id' => $branchId,
                ],
                [
                    'name' => 'UANG MUKA PEMBELIAN',
                    'classification' => 'asset',
                    'account_subtype' => 'purchase_advance',
                    'normal_balance' => 'debit',
                    'is_header' => false,
                    'parent_id' => $header->id,
                    'is_active' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        // Non-destructive no-op to preserve journal integrity.
    }
};

