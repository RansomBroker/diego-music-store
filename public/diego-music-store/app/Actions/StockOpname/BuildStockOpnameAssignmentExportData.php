<?php

namespace App\Actions\StockOpname;

use App\Models\ProductVariant;
use App\Models\StockOpnameAssignment;
use App\Models\StockOpnamePeriod;

class BuildStockOpnameAssignmentExportData
{
    /**
     * Menyusun data daftar barang stok opname per penugasan (Lokasi & Kategori) untuk Export PDF & Excel.
     * Terisolasi ketat pada branch_id milik periode stok opname.
     *
     * @return array<string, mixed>
     */
    public function execute(StockOpnamePeriod $period, ?int $assignmentId = null, bool $hideSystemStock = false): array
    {
        $period->loadMissing(['branch']);
        $branchId = (int) $period->branch_id;

        $assignments = StockOpnameAssignment::query()
            ->with(['preset', 'assignedUser', 'stockOpname.items'])
            ->where('stock_opname_period_id', $period->id)
            ->when($assignmentId, fn ($q) => $q->whereKey($assignmentId))
            ->orderBy('id')
            ->get();

        $sections = [];
        $flatRows = [];

        foreach ($assignments as $assignment) {
            $categories = $assignment->effectiveCategories();
            $normalizedCategories = array_map(fn (string $c) => mb_strtolower(trim($c)), $categories);

            $countedMap = [];
            if ($assignment->stockOpname) {
                foreach ($assignment->stockOpname->items as $item) {
                    $countedMap[(int) $item->product_variant_id] = $item;
                }
            }

            $variants = ProductVariant::query()
                ->select('product_variants.*')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->with([
                    'product:id,name,category,type',
                    'branchStocks' => fn ($q) => $q->where('branch_id', $branchId),
                ])
                ->where('products.type', 'physical')
                ->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId))
                ->when($normalizedCategories !== [], function ($query) use ($normalizedCategories) {
                    $placeholders = implode(',', array_fill(0, count($normalizedCategories), '?'));
                    $query->whereRaw("LOWER(TRIM(products.category)) IN ({$placeholders})", $normalizedCategories);
                })
                ->orderBy('products.category')
                ->orderBy('products.name')
                ->orderBy('product_variants.name')
                ->get();

            $locationName = $assignment->preset?->name ?? '-';
            $categoryLabel = $categories !== [] ? implode(', ', $categories) : 'Semua Kategori';
            $assigneeName = $assignment->assignedUser?->name ?? '-';

            $sectionRows = [];
            foreach ($variants as $variant) {
                $bs = $variant->branchStocks->first();
                $sku = filled($bs?->branch_sku) ? $bs->branch_sku : $variant->sku;
                $prodName = filled($bs?->branch_product_name) ? $bs->branch_product_name : ($variant->product?->name ?? '-');
                if ($variant->name && strtolower(trim($variant->name)) !== 'default') {
                    $prodName .= ' - ' . $variant->name;
                }
                $systemQty = $hideSystemStock ? null : (int) ($bs?->stock ?? 0);
                $counted = $countedMap[(int) $variant->id] ?? null;
                $physicalQty = $counted ? (int) $counted->physical_qty : null;
                $diff = ($counted && ! $hideSystemStock) ? (int) $counted->difference : null;

                $row = [
                    'location' => $locationName,
                    'assigned_categories' => $categoryLabel,
                    'assignee' => $assigneeName,
                    'sku' => $sku,
                    'product_name' => $prodName,
                    'category' => $variant->product?->category ?: 'Umum',
                    'system_qty' => $systemQty,
                    'physical_qty' => $physicalQty,
                    'difference' => $diff,
                ];

                $sectionRows[] = $row;
                $flatRows[] = $row;
            }

            $sections[] = [
                'assignment_id' => $assignment->id,
                'location' => $locationName,
                'categories' => $categories,
                'category_label' => $categoryLabel,
                'assignee' => $assigneeName,
                'status' => $assignment->status,
                'rows' => $sectionRows,
            ];
        }

        return [
            'period' => $period,
            'branch' => $period->branch,
            'sections' => $sections,
            'flat_rows' => $flatRows,
            'generated_at' => now(),
        ];
    }
}

