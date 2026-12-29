<?php

namespace App\Actions\StockTransfer;

use App\Models\ProductBranchStock;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;

class AnalyzeStockTransferItemSkuConflict
{
    public const RULE_1_SYNC = 'rule_1_sync';
    public const RULE_2_CONFLICT = 'rule_2_conflict';
    public const RULE_3_AUTO_COPY = 'rule_3_auto_copy';
    public const RULE_4_EXACT = 'rule_4_exact';
    public const RULE_5_DUPLICATE_NAME = 'rule_5_duplicate_name';

    /**
     * Build pre-analyzed form rows for the StockTransfer receive modal, including duplicate-target detection.
     *
     * @return list<array<string, mixed>>
     */
    public function buildReceiveFormItems(StockTransfer $transfer): array
    {
        $transfer->loadMissing(['fromBranch', 'toBranch', 'items.productVariant.product']);
        $analyses = [];
        $targetCounts = [];

        foreach ($transfer->items as $item) {
            $analysis = $this->execute($transfer, $item);
            $analyses[$item->id] = $analysis;
            if (! empty($analysis['branch_stock_id'])) {
                $bsId = (int) $analysis['branch_stock_id'];
                $targetCounts[$bsId] = ($targetCounts[$bsId] ?? 0) + 1;
            }
        }

        $items = [];
        foreach ($transfer->items as $item) {
            $analysis = $analyses[$item->id];
            $bsId = (int) ($analysis['branch_stock_id'] ?? 0);
            $items[] = [
                'item_id' => $item->id,
                'product_name' => $analysis['source_name'],
                'sku' => $analysis['source_sku'],
                'qty_sent' => (int) $item->qty,
                'qty_received' => null,
                'sku_rule' => $analysis['rule'],
                'rule_label' => $analysis['label'],
                'rule_description' => $analysis['description'],
                'branch_name' => $analysis['branch_name'],
                'branch_sku' => $analysis['branch_sku'],
                'allow_sync' => $analysis['allow_sync'],
                'allow_separate' => $analysis['allow_separate'],
                'allow_overwrite_incoming_sku' => $analysis['allow_overwrite_incoming_sku'] ?? false,
                'allow_overwrite_branch_sku' => $analysis['allow_overwrite_branch_sku'] ?? false,
                'requires_action' => $analysis['requires_action'],
                'has_duplicate_target' => $bsId > 0 && ($targetCounts[$bsId] ?? 0) > 1,
                'resolution' => null,
            ];
        }

        return $items;
    }

    public function execute(StockTransfer $transfer, StockTransferItem $item): array
    {
        $item->loadMissing('productVariant.product');

        $variant = $item->productVariant;
        $fromBranchId = (int) $transfer->from_branch_id;
        $toBranchId = (int) $transfer->to_branch_id;

        $originStock = $variant
            ? ProductBranchStock::where('branch_id', $fromBranchId)
                ->where('product_variant_id', $variant->id)
                ->first()
            : null;

        $sourceSku = strtoupper(trim((string) ($originStock?->branch_sku ?: $variant?->sku ?? '')));
        $sourceName = trim((string) ($originStock?->branch_product_name ?: $variant?->product?->name ?? ''));
        $sourceFullName = $this->appendVariantIfDistinct($sourceName, $variant?->name, parentheses: true);
        $sourceComparableName = $this->appendVariantIfDistinct($sourceName, $variant?->name, parentheses: false);

        // 1. Cari stok di cabang penerima yang memakai SKU sama (prioritas branch_sku, lalu productVariant.sku)
        $matchingBranchStock = ProductBranchStock::with('productVariant.product')
            ->where('branch_id', $toBranchId)
            ->where(function ($q) use ($sourceSku, $variant) {
                if ($sourceSku !== '') {
                    $q->whereRaw('UPPER(TRIM(branch_sku)) = ?', [$sourceSku]);
                }
                if ($variant) {
                    $q->orWhere('product_variant_id', $variant->id);
                }
            })
            ->get()
            ->sortByDesc(function (ProductBranchStock $bs) use ($sourceSku, $variant) {
                if ($sourceSku !== '' && strtoupper(trim((string) $bs->branch_sku)) === $sourceSku && (int) $bs->product_variant_id !== (int) $variant?->id) {
                    return 3;
                }
                if ($sourceSku !== '' && strtoupper(trim((string) $bs->branch_sku)) === $sourceSku) {
                    return 2;
                }
                return 1;
            })
            ->first();

        // 2. Jika SKU tidak ditemukan, cek Aturan 5: Nama Barang Sama/Mirip di cabang penerima tapi SKU Berbeda!
        if (! $matchingBranchStock) {
            $duplicateNameStock = $this->findDuplicateByName($toBranchId, $sourceComparableName, $sourceSku);
            if ($duplicateNameStock) {
                $dupSku = strtoupper(trim((string) ($duplicateNameStock->branch_sku ?: $duplicateNameStock->productVariant?->sku ?: '')));
                $dupBaseName = trim((string) ($duplicateNameStock->branch_product_name ?: $duplicateNameStock->productVariant?->product?->name ?: ''));
                $dupName = $this->appendVariantIfDistinct($dupBaseName, $duplicateNameStock->productVariant?->name, parentheses: true);

                return [
                    'rule' => self::RULE_5_DUPLICATE_NAME,
                    'label' => 'Barang Duplikat (Nama Sama/Mirip, Beda SKU)',
                    'description' => "Ditemukan barang bernama mirip di cabang penerima: \"{$dupName}\" dengan SKU {$dupSku} (SKU masuk: {$sourceSku}). Pilih samakan SKU (record produk tetap terpisah per cabang) atau Pisahkan jika barang berbeda.",
                    'requires_action' => true,
                    'allow_sync' => false,
                    'allow_separate' => true,
                    'allow_overwrite_incoming_sku' => true,
                    'allow_overwrite_branch_sku' => true,
                    'source_sku' => $sourceSku,
                    'source_name' => $sourceFullName,
                    'branch_sku' => $dupSku,
                    'branch_name' => $dupName,
                    'branch_stock_id' => $duplicateNameStock->id,
                    'branch_variant_id' => $duplicateNameStock->product_variant_id,
                    'branch_current_stock' => (int) $duplicateNameStock->stock,
                ];
            }

            // Aturan 3: Kode Produk Baru + Barang Baru -> Cabang Auto Copy
            return [
                'rule' => self::RULE_3_AUTO_COPY,
                'label' => 'Barang Baru (Auto Copy)',
                'description' => 'Kode SKU & barang belum ada di cabang penerima. Sistem akan otomatis menyalin produk ini ke cabang penerima saat diterima.',
                'requires_action' => false,
                'allow_sync' => false,
                'allow_separate' => false,
                'allow_overwrite_incoming_sku' => false,
                'allow_overwrite_branch_sku' => false,
                'source_sku' => $sourceSku,
                'source_name' => $sourceFullName,
                'branch_sku' => null,
                'branch_name' => null,
                'branch_stock_id' => null,
                'branch_variant_id' => null,
                'branch_current_stock' => 0,
            ];
        }

        $branchSku = strtoupper(trim((string) ($matchingBranchStock->branch_sku ?: $matchingBranchStock->productVariant?->sku ?: $sourceSku)));
        $branchProductName = trim((string) ($matchingBranchStock->branch_product_name ?: $matchingBranchStock->productVariant?->product?->name ?: ''));
        $isSameVariant = (int) $matchingBranchStock->product_variant_id === (int) $variant?->id;

        // Aturan 4: SKU sama & nama sama persis (termasuk bila record variant terpisah tapi branch_sku sudah disamakan) -> 100% Aman
        if ($branchSku === $sourceSku && $branchProductName === $sourceName) {
            return [
                'rule' => self::RULE_4_EXACT,
                'label' => '100% Aman',
                'description' => 'Kode SKU, nama, dan barang sama persis. Langsung lewat proses transfer.',
                'requires_action' => false,
                'allow_sync' => false,
                'allow_separate' => false,
                'allow_overwrite_incoming_sku' => false,
                'allow_overwrite_branch_sku' => false,
                'source_sku' => $sourceSku,
                'source_name' => $sourceFullName,
                'branch_sku' => $branchSku,
                'branch_name' => $branchProductName,
                'branch_stock_id' => $matchingBranchStock->id,
                'branch_variant_id' => $matchingBranchStock->product_variant_id,
                'branch_current_stock' => (int) $matchingBranchStock->stock,
            ];
        }

        // Evaluasi kemiripan nama (untuk membedakan Aturan 1 vs Aturan 2)
        $isSameProductDifferentName = $this->isLikelySameProduct($sourceName, $branchProductName);

        if ($isSameProductDifferentName) {
            return [
                'rule' => self::RULE_1_SYNC,
                'label' => 'Perlu Sinkronisasi (Beda Nama/Huruf)',
                'description' => "SKU sama ({$sourceSku}), barang terlihat sama namun nama di cabang \"{$branchProductName}\" berbeda dengan Pusat \"{$sourceName}\". Klik Sinkronisasi untuk menyamakan, atau Pisahkan jika barang sebenarnya berbeda.",
                'requires_action' => true,
                'allow_sync' => true,
                'allow_separate' => true,
                'allow_overwrite_incoming_sku' => false,
                'allow_overwrite_branch_sku' => false,
                'source_sku' => $sourceSku,
                'source_name' => $sourceFullName,
                'branch_sku' => $branchSku,
                'branch_name' => $branchProductName,
                'branch_stock_id' => $matchingBranchStock->id,
                'branch_variant_id' => $matchingBranchStock->product_variant_id,
                'branch_current_stock' => (int) $matchingBranchStock->stock,
            ];
        }

        // Aturan 2: Kode Produk Sama + Barang Berbeda
        return [
            'rule' => self::RULE_2_CONFLICT,
            'label' => 'Konflik SKU (Barang Berbeda)',
            'description' => "SKU {$sourceSku} di cabang dipakai oleh barang berbeda (\"{$branchProductName}\"). Klik Pisahkan: Pusat mengambil alih SKU {$sourceSku}, dan barang lama cabang akan otomatis mendapat SKU baru.",
            'requires_action' => true,
            'allow_sync' => false,
            'allow_separate' => true,
            'allow_overwrite_incoming_sku' => false,
            'allow_overwrite_branch_sku' => false,
            'source_sku' => $sourceSku,
            'source_name' => $sourceFullName,
            'branch_sku' => $branchSku,
            'branch_name' => $branchProductName,
            'branch_stock_id' => $matchingBranchStock->id,
            'branch_variant_id' => $matchingBranchStock->product_variant_id,
            'branch_current_stock' => (int) $matchingBranchStock->stock,
        ];
    }

    private function findDuplicateByName(int $toBranchId, string $sourceComparableName, string $sourceSku): ?ProductBranchStock
    {
        if (trim($sourceComparableName) === '') {
            return null;
        }

        $candidates = ProductBranchStock::with('productVariant.product')
            ->where('branch_id', $toBranchId)
            ->get();

        $bestMatch = null;
        $bestScore = 0.0;
        $normSource = $this->normalizeComparableName($sourceComparableName);

        foreach ($candidates as $bs) {
            $candSku = strtoupper(trim((string) ($bs->branch_sku ?: $bs->productVariant?->sku ?: '')));
            if ($candSku === $sourceSku) {
                continue;
            }
            $candBaseName = trim((string) ($bs->branch_product_name ?: $bs->productVariant?->product?->name ?: ''));
            $candComparableName = $this->appendVariantIfDistinct($candBaseName, $bs->productVariant?->name, parentheses: false);
            if (
                $candComparableName === ''
                || $this->hasConflictingNumbers($sourceComparableName, $candComparableName)
                || $this->hasConflictingModelOrVariantTokens($sourceComparableName, $candComparableName)
            ) {
                continue;
            }
            $normCand = $this->normalizeComparableName($candComparableName);
            if ($normCand === $normSource) {
                return $bs;
            }
            similar_text($normSource, $normCand, $percent);
            if ($percent >= 78.0 && $percent > $bestScore) {
                $bestScore = $percent;
                $bestMatch = $bs;
            }
        }

        return $bestMatch;
    }

    private function appendVariantIfDistinct(string $baseName, ?string $variantName, bool $parentheses): string
    {
        $base = trim($baseName);
        $variant = trim((string) ($variantName ?? ''));

        if ($variant === '' || in_array(mb_strtolower($variant), ['default', 'standard', 'standar', 'regular', 'reguler'], true)) {
            return $base;
        }

        if ($base !== '' && preg_match('/(?:^|[\s\-\(\[])' . preg_quote($variant, '/') . '(?:$|[\s\-\)\]])/i', $base) === 1) {
            return $base;
        }

        if ($base === '') {
            return $variant;
        }

        return $parentheses ? "{$base} ({$variant})" : "{$base} {$variant}";
    }

    private function normalizeComparableName(string $name): string
    {
        $tokens = $this->tokenizeForComparison($name);

        return implode('', $tokens);
    }

    /**
     * @return list<string>
     */
    private function tokenizeForComparison(string $name): array
    {
        $lower = mb_strtolower($name);
        $merged = preg_replace('/\b([a-z]{1,3})[\s\-]+(\d+[a-z]?)\b/i', '$1$2', $lower) ?? $lower;
        $parts = preg_split('/[^a-z0-9]+/i', $merged) ?: [];

        $tokens = [];
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (ctype_digit($part)) {
                $part = ltrim($part, '0') ?: '0';
            }
            $tokens[] = $part;
        }

        $tokens = array_values(array_unique($tokens));
        sort($tokens);

        return $tokens;
    }

    private function hasConflictingModelOrVariantTokens(string $nameA, string $nameB): bool
    {
        $tokensA = $this->tokenizeForComparison($nameA);
        $tokensB = $this->tokenizeForComparison($nameB);

        $alphaNumA = array_values(array_filter(
            $tokensA,
            static fn (string $tok): bool => preg_match('/[a-z]/', $tok) === 1 && preg_match('/\d/', $tok) === 1
        ));
        $alphaNumB = array_values(array_filter(
            $tokensB,
            static fn (string $tok): bool => preg_match('/[a-z]/', $tok) === 1 && preg_match('/\d/', $tok) === 1
        ));

        if ($alphaNumA !== [] && $alphaNumB !== [] && $alphaNumA !== $alphaNumB) {
            return true;
        }

        $diff = array_merge(array_diff($tokensA, $tokensB), array_diff($tokensB, $tokensA));
        foreach ($diff as $tok) {
            if (mb_strlen($tok) >= 1 && mb_strlen($tok) <= 3) {
                return true;
            }
        }

        return false;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', $name) ?? $name);
    }

    private function isLikelySameProduct(string $sourceName, string $branchName): bool
    {
        if ($sourceName === '' || $branchName === '') {
            return false;
        }

        if ($this->hasConflictingNumbers($sourceName, $branchName)) {
            return false;
        }

        $normSource = $this->normalizeName($sourceName);
        $normBranch = $this->normalizeName($branchName);

        if ($normSource === $normBranch) {
            return true;
        }

        similar_text($normSource, $normBranch, $percent);

        return $percent >= 65.0;
    }

    /**
     * Ekstrak token angka (dinormalisasi tanpa leading zero) untuk membedakan
     * tipe/seri/ukuran produk (mis. QA150 10-50 vs QA160 011-052, SA120 vs SA180).
     *
     * @return list<string>
     */
    private function extractNormalizedNumbers(string $name): array
    {
        preg_match_all('/\d+/', $name, $matches);
        $numbers = array_map(
            static fn (string $num): string => ltrim($num, '0') ?: '0',
            $matches[0] ?? []
        );
        sort($numbers);

        return $numbers;
    }

    private function hasConflictingNumbers(string $nameA, string $nameB): bool
    {
        $numsA = $this->extractNormalizedNumbers($nameA);
        $numsB = $this->extractNormalizedNumbers($nameB);

        if ($numsA === [] || $numsB === []) {
            return false;
        }

        return $numsA !== $numsB;
    }
}
