<?php

namespace App\Actions\DiscountEvent;

use App\Models\DiscountEvent;
use Illuminate\Support\Facades\DB;

class ToggleDiscountEventActive
{
    public function execute(DiscountEvent $event, bool $isActive): DiscountEvent
    {
        return DB::transaction(function () use ($event, $isActive): DiscountEvent {
            $branchId = (int) $event->branch_id;

            if ($isActive) {
                DiscountEvent::query()
                    ->where('branch_id', $branchId)
                    ->whereKeyNot($event->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $event->refresh();
            $event->update(['is_active' => $isActive]);

            DiscountEvent::forgetBranchCache($branchId);

            return $event->fresh();
        });
    }
}
