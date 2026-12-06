<?php

namespace App\Actions\SaleCategory;

use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\SaleCategory;
use Illuminate\Support\Facades\DB;

class CreateSaleCategory
{
    /**
     * Execute the action to create a sale category scoped to a branch.
     *
     * @param  array<string, mixed>  $data
     * @return SaleCategory
     */
    public function execute(array $data): SaleCategory
    {
        return DB::transaction(function () use ($data) {
            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            if (! $branchId && auth()->check()) {
                try {
                    $branchId = BranchHelper::getActiveBranchId();
                } catch (\Throwable) {
                    $branchId = null;
                }
            }
            if (! $branchId) {
                $branchId = Branch::query()->where('is_active', true)->orderBy('id')->value('id')
                    ?? Branch::query()->orderBy('id')->value('id');
            }
            if ($branchId) {
                $data['branch_id'] = (int) $branchId;
            }

            $isDefault = (bool) ($data['is_default'] ?? false);
            $data['is_default'] = $isDefault;
            $data['show_in_sales_report_default'] = (bool) ($data['show_in_sales_report_default'] ?? false);

            if ($isDefault) {
                SaleCategory::query()
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            return SaleCategory::create($data);
        });
    }
}
