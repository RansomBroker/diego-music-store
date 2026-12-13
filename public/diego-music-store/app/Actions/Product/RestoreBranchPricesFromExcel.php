<?php

namespace App\Actions\Product;

use App\Actions\Inventory\SyncBranchDisplayHpp;
use App\Helpers\SpreadsheetImportHelper;
use App\Models\Branch;
use App\Models\InventoryFifoLayer;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use Exception;
use Illuminate\Support\Facades\DB;

class RestoreBranchPricesFromExcel
{
    /**
     * Restore isolated branch prices (price, cost_price, hpp, discount_value) for a target branch from Excel/CSV.
     *
     * Never modifies product_variants global columns, other branches' prices, or historical sale_items.
     *
     * @param  int  $branchId
     * @param  string  $filePath
     * @param  bool  $dryRun
     * @param  array<int, string>  $excludeSkus
     * @return array{
     *     branch_id: int,
     *     branch_name: string,
     *     dry_run: bool,
     *     total_rows: int,
     *     matched: int,
     *     updated: int,
     *     unchanged: int,
     *     excluded: int,
     *     unmatched: int,
     *     changes: array<int, array<string, mixed>>,
     *     excluded_items: array<int, array<string, string>>,
     *     unmatched_items: array<int, array<string, string>>
     * }
     *
     * @throws Exception
     */
    public function execute(
        int $branchId,
        string $filePath,
        bool $dryRun = true,
        array $excludeSkus = ['SG-1862', 'DMS-P-D0708']
    ): array {
        if (! is_file($filePath)) {
            throw new Exception("File Excel/CSV tidak ditemukan: {$filePath}");
        }

        $branch = Branch::find($branchId);
        if (! $branch) {
            throw new Exception("Cabang dengan ID {$branchId} tidak ditemukan.");
        }

        $spreadsheet = SpreadsheetImportHelper::loadSpreadsheet($filePath);
        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        [$headerMap, $dataRows] = $this->extractHeaderAndRows($rawRows);
        if ($headerMap === null) {
            throw new Exception('Header kolom tidak dikenali. Pastikan kolom memuat KODE BARANG dan NAMA STOK.');
        }

        // Normalize excluded SKUs (strip spaces/hyphens too so DMS-PD0708 matches DMS-P-D0708)
        $excludedExact = [];
        $excludedCompact = [];
        foreach ($excludeSkus as $rawSku) {
            $clean = strtoupper(trim((string) $rawSku));
            if ($clean === '') {
                continue;
            }
            $excludedExact[$clean] = true;
            $excludedCompact[preg_replace('/[^A-Z0-9]/', '', $clean)] = true;
        }

        // Load all target branch stocks + variants + current branch prices in 1 query
        $branchStocks = ProductBranchStock::with([
            'productVariant.product',
            'productVariant.branchPrices' => fn ($q) => $q->where('branch_id', $branchId),
        ])
            ->where('branch_id', $branchId)
            ->get();

        $byBranchSku = [];
        $byVariantSku = [];
        $byBranchName = [];
        $byProductName = [];

        foreach ($branchStocks as $bs) {
            $variant = $bs->productVariant;
            if (! $variant) {
                continue;
            }
            if (filled($bs->branch_sku)) {
                $byBranchSku[strtoupper(trim((string) $bs->branch_sku))] = $bs;
            }
            if (filled($variant->sku)) {
                $byVariantSku[strtoupper(trim((string) $variant->sku))] = $bs;
            }
            if (filled($bs->branch_product_name)) {
                $byBranchName[mb_strtolower(trim((string) $bs->branch_product_name))] = $bs;
            }
            if (filled($variant->product?->name)) {
                $byProductName[mb_strtolower(trim((string) $variant->product->name))] = $bs;
            }
        }

        $prefix = strtoupper(trim((string) ($branch->sku_prefix ?? '')));
        $matched = 0;
        $updated = 0;
        $unchanged = 0;
        $excluded = 0;
        $unmatched = 0;
        $changes = [];
        $excludedItems = [];
        $unmatchedItems = [];
        $pendingWrites = [];

        foreach ($dataRows as $row) {
            $excelSku = trim((string) $this->col($row, $headerMap, 'sku', ''));
            $excelName = trim((string) $this->col($row, $headerMap, 'name', ''));
            if ($excelSku === '' && $excelName === '') {
                continue;
            }

            $formattedBranchSku = $this->formatSkuWithPrefix($excelSku, $prefix);
            $bs = $this->resolveBranchStockMatch(
                $excelSku,
                $formattedBranchSku,
                $excelName,
                $byBranchSku,
                $byVariantSku,
                $byBranchName,
                $byProductName
            );

            if (! $bs || ! $bs->productVariant) {
                $unmatched++;
                $unmatchedItems[] = ['excel_sku' => $excelSku, 'name' => $excelName];
                continue;
            }

            $variant = $bs->productVariant;
            $matched++;

            if ($this->isExcluded([$variant->sku, $bs->branch_sku, $excelSku], $excludedExact, $excludedCompact)) {
                $excluded++;
                $excludedItems[] = [
                    'sku' => (string) $variant->sku,
                    'excel_sku' => $excelSku,
                    'name' => $excelName ?: (string) ($variant->product?->name ?? ''),
                ];
                continue;
            }

            $excelCost = $this->parseNumber($this->col($row, $headerMap, 'cost_price', 0));
            $excelNetto = $this->parseNumber($this->col($row, $headerMap, 'netto', 0));
            $excelHet = $this->parseNumber($this->col($row, $headerMap, 'het', 0));
            $excelSell = $this->parseNumber($this->col($row, $headerMap, 'price', 0));
            $excelDisc = $this->parseNumber($this->col($row, $headerMap, 'discount', 0));

            $targetPrice = $excelSell > 0 ? $excelSell : $excelHet;
            $targetHpp = $excelNetto > 0 ? $excelNetto : $excelCost;

            $current = $variant->getBranchPricing($branchId);
            $newPrice = $targetPrice > 0 ? $targetPrice : $current['price'];
            $newCost = $excelCost > 0 ? $excelCost : $current['cost_price'];
            $newHpp = $targetHpp > 0 ? $targetHpp : $current['hpp'];

            $hasDiff = ($newPrice !== $current['price'])
                || ($newCost !== $current['cost_price'])
                || ($newHpp !== $current['hpp'])
                || ($variant->branchPriceRecord($branchId) === null);

            if (! $hasDiff) {
                $unchanged++;
                continue;
            }

            $updated++;
            $changes[] = [
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'excel_sku' => $excelSku,
                'name' => $excelName ?: ($variant->product?->name ?? ''),
                'old_price' => $current['price'],
                'new_price' => $newPrice,
                'old_cost' => $current['cost_price'],
                'new_cost' => $newCost,
                'old_hpp' => $current['hpp'],
                'new_hpp' => $newHpp,
            ];

            $pendingWrites[] = [
                'variant_id' => $variant->id,
                'branch_stock_id' => $bs->id,
                'is_service' => (bool) ($variant->product?->isService() ?? false),
                'price' => $newPrice,
                'cost_price' => $newCost,
                'hpp' => $newHpp,
                'discount_value' => $excelDisc > 0 ? (float) $excelDisc : $current['discount_value'],
                'discount_type' => $current['discount_type'],
                'tax_value' => $current['tax_value'],
                'tax_type' => $current['tax_type'],
            ];
        }

        if (! $dryRun && $pendingWrites !== []) {
            DB::transaction(function () use ($branchId, $pendingWrites) {
                foreach ($pendingWrites as $w) {
                    ProductBranchPrice::updateOrCreate(
                        [
                            'product_variant_id' => $w['variant_id'],
                            'branch_id' => $branchId,
                        ],
                        [
                            'price' => $w['price'],
                            'cost_price' => $w['cost_price'],
                            'hpp' => $w['is_service'] ? 0 : $w['hpp'],
                            'discount_value' => $w['discount_value'],
                            'discount_type' => $w['discount_type'],
                            'tax_value' => $w['tax_value'],
                            'tax_type' => $w['tax_type'],
                        ]
                    );

                    if (! $w['is_service'] && $w['hpp'] > 0) {
                        ProductBranchStock::whereKey($w['branch_stock_id'])
                            ->update(['hpp' => $w['hpp']]);

                        $existingLayers = InventoryFifoLayer::query()
                            ->where('branch_id', $branchId)
                            ->where('product_variant_id', $w['variant_id'])
                            ->get();

                        // Jika belum ada transaksi (hanya InitialStock / BaselineStock yang masih utuh), selaraskan unit_cost layer awal
                        if ($existingLayers->isNotEmpty()
                            && $existingLayers->every(fn ($l) => in_array($l->source_type, ['InitialStock', 'BaselineStock'], true) && (int) $l->qty_remaining === (int) $l->qty_initial)
                        ) {
                            InventoryFifoLayer::whereIn('id', $existingLayers->pluck('id')->all())
                                ->update(['unit_cost' => $w['hpp']]);
                        }

                        app(SyncBranchDisplayHpp::class)->execute($branchId, (int) $w['variant_id'], (int) $w['hpp']);
                    }
                }
            });
        }

        return [
            'branch_id' => $branchId,
            'branch_name' => $branch->name,
            'dry_run' => $dryRun,
            'total_rows' => count($dataRows),
            'matched' => $matched,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'excluded' => $excluded,
            'unmatched' => $unmatched,
            'changes' => $changes,
            'excluded_items' => $excludedItems,
            'unmatched_items' => $unmatchedItems,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array{0: array<string, string>|null, 1: array<int, array<string, mixed>>}
     */
    protected function extractHeaderAndRows(array $rawRows): array
    {
        $headerMap = null;
        $dataRows = [];

        foreach ($rawRows as $row) {
            if ($headerMap === null) {
                $candidate = [];
                foreach ($row as $colKey => $cell) {
                    $label = strtolower(trim((string) ($cell ?? '')));
                    if ($label === '') {
                        continue;
                    }
                    if (str_contains($label, 'kode barang') || $label === 'sku') {
                        $candidate['sku'] = (string) $colKey;
                    } elseif (str_contains($label, 'nama stok') || $label === 'nama' || $label === 'name') {
                        $candidate['name'] = (string) $colKey;
                    } elseif (str_contains($label, 'harga beli') || $label === 'cost_price') {
                        $candidate['cost_price'] = (string) $colKey;
                    } elseif (str_contains($label, 'netto') || $label === 'hpp') {
                        $candidate['netto'] = (string) $colKey;
                    } elseif ($label === 'het') {
                        $candidate['het'] = (string) $colKey;
                    } elseif (str_contains($label, 'harga jual') || $label === 'price') {
                        $candidate['price'] = (string) $colKey;
                    } elseif ($label === 'disc' || str_contains($label, 'diskon') || $label === 'discount') {
                        $candidate['discount'] = (string) $colKey;
                    }
                }
                if (isset($candidate['sku']) || isset($candidate['name'])) {
                    $headerMap = $candidate;
                }
            } else {
                $nonEmpty = array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== '');
                if ($nonEmpty !== []) {
                    $dataRows[] = $row;
                }
            }
        }

        return [$headerMap, $dataRows];
    }

    protected function col(array $row, array $headerMap, string $key, mixed $default = null): mixed
    {
        if (! isset($headerMap[$key])) {
            return $default;
        }

        return $row[$headerMap[$key]] ?? $default;
    }

    protected function parseNumber(mixed $val): int
    {
        if ($val === null || $val === '') {
            return 0;
        }
        if (is_int($val) || is_float($val)) {
            return (int) round((float) $val);
        }
        $clean = trim((string) $val);
        if (is_numeric($clean)) {
            return (int) round((float) $clean);
        }
        $digits = preg_replace('/[^0-9.-]/', '', $clean);

        return $digits !== '' && is_numeric($digits) ? (int) round((float) $digits) : 0;
    }

    protected function formatSkuWithPrefix(string $rawSku, string $prefix): string
    {
        $sku = strtoupper(trim($rawSku));
        if ($sku === '' || $prefix === '') {
            return $sku;
        }
        if (str_starts_with($sku, $prefix . '-')) {
            return $sku;
        }
        if (str_starts_with($sku, 'BRG')) {
            return $prefix . '-' . substr($sku, 3);
        }

        return $prefix . '-' . $sku;
    }

    /**
     * Resolve target branch stock safely so legacy prefix rewrites (e.g. BRG1867 -> SG-1867)
     * never collide with an unrelated branch product bearing that auto-SKU.
     *
     * @param  array<string, ProductBranchStock>  $byBranchSku
     * @param  array<string, ProductBranchStock>  $byVariantSku
     * @param  array<string, ProductBranchStock>  $byBranchName
     * @param  array<string, ProductBranchStock>  $byProductName
     */
    protected function resolveBranchStockMatch(
        string $excelSku,
        string $formattedBranchSku,
        string $excelName,
        array $byBranchSku,
        array $byVariantSku,
        array $byBranchName,
        array $byProductName
    ): ?ProductBranchStock {
        $rawUpper = strtoupper($excelSku);
        $normName = mb_strtolower(trim($excelName));

        $exactCandidate = $byBranchSku[$rawUpper] ?? $byVariantSku[$rawUpper] ?? null;
        if ($exactCandidate && $this->matchesProductName($exactCandidate, $normName)) {
            return $exactCandidate;
        }

        if ($normName !== '') {
            $nameCandidate = $byBranchName[$normName] ?? $byProductName[$normName] ?? null;
            if ($nameCandidate) {
                return $nameCandidate;
            }
        }

        if ($formattedBranchSku !== '') {
            $prefixedCandidate = $byBranchSku[$formattedBranchSku] ?? $byVariantSku[$formattedBranchSku] ?? null;
            if ($prefixedCandidate && $this->matchesProductName($prefixedCandidate, $normName)) {
                return $prefixedCandidate;
            }
        }

        return $exactCandidate;
    }

    protected function matchesProductName(ProductBranchStock $bs, string $normName): bool
    {
        if ($normName === '') {
            return true;
        }

        $branchName = mb_strtolower(trim((string) ($bs->branch_product_name ?? '')));
        $productName = mb_strtolower(trim((string) ($bs->productVariant?->product?->name ?? '')));
        $variantName = mb_strtolower(trim((string) ($bs->productVariant?->name ?? '')));
        $combinedName = $variantName !== '' ? "{$productName} ({$variantName})" : $productName;

        return $branchName === $normName
            || $productName === $normName
            || $combinedName === $normName;
    }

    protected function isExcluded(array $candidates, array $excludedExact, array $excludedCompact): bool
    {
        foreach ($candidates as $cand) {
            $clean = strtoupper(trim((string) ($cand ?? '')));
            if ($clean === '') {
                continue;
            }
            if (isset($excludedExact[$clean])) {
                return true;
            }
            $compact = preg_replace('/[^A-Z0-9]/', '', $clean);
            if ($compact !== '' && isset($excludedCompact[$compact])) {
                return true;
            }
        }

        return false;
    }
}
