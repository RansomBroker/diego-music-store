<?php

namespace App\Actions\DiscountEvent;

use App\Helpers\BranchHelper;
use App\Models\DiscountEvent;
use Illuminate\Support\Facades\DB;

class SaveDiscountEvent
{
    public function execute(array $data, ?DiscountEvent $record = null): DiscountEvent
    {
        return DB::transaction(function () use ($data, $record): DiscountEvent {
            $previousBranchId = $record?->branch_id ? (int) $record->branch_id : null;
            $branchId = isset($data['branch_id']) && $data['branch_id']
                ? (int) $data['branch_id']
                : ($previousBranchId ?? BranchHelper::getActiveBranchId());

            $isActive = (bool) ($data['is_active'] ?? ($record?->is_active ?? false));

            $payload = [
                'branch_id' => $branchId,
                'name' => trim((string) ($data['name'] ?? '')),
                'min_margin_percent' => round(max(0.0, min(99.99, (float) ($data['min_margin_percent'] ?? 0))), 2),
                'max_discount_percent' => round(max(0.0, min(100.0, (float) ($data['max_discount_percent'] ?? 0))), 2),
                'is_active' => $isActive,
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
            ];

            if ($isActive) {
                DiscountEvent::query()
                    ->where('branch_id', $branchId)
                    ->when($record?->exists, fn ($q) => $q->whereKeyNot($record->id))
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            if ($record?->exists) {
                $record->update($payload);
                $saved = $record->fresh();
            } else {
                $saved = DiscountEvent::create($payload);
            }

            if ($previousBranchId && $previousBranchId !== $branchId) {
                DiscountEvent::forgetBranchCache($previousBranchId);
            }
            DiscountEvent::forgetBranchCache($branchId);

            return $saved;
        });
    }
}

