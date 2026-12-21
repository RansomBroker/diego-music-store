<?php

namespace App\Actions\DiscountEvent;

use App\Models\DiscountEvent;
use Illuminate\Support\Facades\DB;

class DeleteDiscountEvent
{
    public function execute(DiscountEvent $event): void
    {
        DB::transaction(function () use ($event): void {
            $branchId = (int) $event->branch_id;
            $event->delete();
            DiscountEvent::forgetBranchCache($branchId);
        });
    }
}

