<?php

namespace App\Helpers;

use App\Models\ProductVariant;
use App\Models\Unit;

class UnitHelper
{
    /**
     * Kembalikan seluruh opsi satuan aktif untuk dropdown Pembelian / PO.
     * Satuan default produk & satuan turunannya (base_unit_id) diprioritaskan di atas,
     * diikuti seluruh satuan aktif lainnya (Set, Unit, Pack, dll.) secara alfabetis.
     * Jika ada satuan historis ($currentUnitId) yang kini non-aktif, tetap disertakan.
     *
     * @return array<int, string>
     */
    public static function getOptionsForVariant(?int $variantId = null, ?int $currentUnitId = null): array
    {
        $productUnit = null;
        if ($variantId) {
            $variant = ProductVariant::with('product.unit')->find($variantId);
            $productUnit = $variant?->product?->unit;
        }

        $baseUnitId = $productUnit ? ($productUnit->base_unit_id ?: $productUnit->id) : null;

        $units = Unit::query()
            ->where(function ($query) use ($currentUnitId) {
                $query->where('is_active', true);
                if ($currentUnitId) {
                    $query->orWhere('id', $currentUnitId);
                }
            })
            ->orderBy('name')
            ->get();

        $sorted = $units->sortBy(function (Unit $unit) use ($productUnit, $baseUnitId): string {
            if ($productUnit && $unit->id === $productUnit->id) {
                return '0_' . strtolower($unit->name);
            }
            if ($baseUnitId && ($unit->id === $baseUnitId || $unit->base_unit_id === $baseUnitId)) {
                return '1_' . strtolower($unit->name);
            }

            return '2_' . strtolower($unit->name);
        });

        return $sorted->mapWithKeys(function (Unit $unit): array {
            return [$unit->id => self::formatLabel($unit)];
        })->toArray();
    }

    public static function formatLabel(?Unit $unit): string
    {
        if (! $unit) {
            return '-';
        }

        $label = $unit->name;
        $factor = (float) ($unit->conversion_factor ?? 1);
        if ($unit->base_unit_id || $factor > 1) {
            $factorStr = rtrim(rtrim(number_format($factor, 2, '.', ''), '0'), '.');
            $label .= " (isi {$factorStr})";
        }
        if (! $unit->is_active) {
            $label .= ' [Non-Aktif]';
        }

        return $label;
    }

    public static function calculateQtyBase(float $qty, ?int $unitId): float
    {
        if ($qty <= 0) {
            return 0.0;
        }

        $unit = $unitId ? Unit::find($unitId) : null;
        $factor = max(1.0, (float) ($unit?->conversion_factor ?? 1));

        return round($qty * $factor, 2);
    }
}

