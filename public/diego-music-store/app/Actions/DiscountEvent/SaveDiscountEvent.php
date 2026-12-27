<?php

namespace App\Actions\DiscountEvent;

use App\Helpers\BranchHelper;
use App\Helpers\FormatHelper;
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

            $rawMaxAmount = $data['max_discount_amount'] ?? null;
            $parsedMaxAmount = is_string($rawMaxAmount)
                ? FormatHelper::parseNullableRupiah($rawMaxAmount, 0)
                : (is_numeric($rawMaxAmount) ? (float) $rawMaxAmount : null);
            $maxDiscountAmount = ($parsedMaxAmount !== null && $parsedMaxAmount > 0)
                ? (int) round($parsedMaxAmount)
                : null;

            $categoryScope = $data['category_scope'] ?? null;
            if ($categoryScope === 'all') {
                $includedCategories = null;
            } else {
                $rawCategories = $data['included_categories'] ?? null;
                $normalizedCategories = is_array($rawCategories)
                    ? array_values(array_unique(array_filter(
                        array_map(static fn ($item): string => trim((string) $item), $rawCategories),
                        static fn (string $item): bool => $item !== ''
                    )))
                    : [];
                $includedCategories = ! empty($normalizedCategories) ? $normalizedCategories : null;
            }

            $saleCategoryScope = $data['sale_category_scope'] ?? null;
            if ($saleCategoryScope === 'all') {
                $includedSaleCategories = null;
            } else {
                $rawSaleCategories = $data['included_sale_categories'] ?? null;
                $normalizedSaleCategories = is_array($rawSaleCategories)
                    ? array_values(array_unique(array_filter(
                        array_map(static fn ($item): string => trim((string) $item), $rawSaleCategories),
                        static fn (string $item): bool => $item !== ''
                    )))
                    : [];
                $includedSaleCategories = ! empty($normalizedSaleCategories) ? $normalizedSaleCategories : null;
            }

            $rawMinPrice = $data['min_product_price'] ?? null;
            $parsedMinPrice = is_string($rawMinPrice)
                ? FormatHelper::parseNullableRupiah($rawMinPrice, 0)
                : (is_numeric($rawMinPrice) ? (float) $rawMinPrice : null);
            $minProductPrice = ($parsedMinPrice !== null && $parsedMinPrice > 0)
                ? (int) round($parsedMinPrice)
                : null;

            $payload = [
                'branch_id' => $branchId,
                'name' => trim((string) ($data['name'] ?? '')),
                'min_margin_percent' => round(max(0.0, min(99.99, (float) ($data['min_margin_percent'] ?? 0))), 2),
                'max_discount_percent' => round(max(0.0, min(100.0, (float) ($data['max_discount_percent'] ?? 0))), 2),
                'max_discount_amount' => $maxDiscountAmount,
                'included_categories' => $includedCategories,
                'included_sale_categories' => $includedSaleCategories,
                'min_product_price' => $minProductPrice,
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

