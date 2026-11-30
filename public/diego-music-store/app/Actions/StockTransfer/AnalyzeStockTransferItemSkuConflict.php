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

    /**
     * Analisa satu item transfer terhadap data produk/SKU di cabang penerima
     * sesuai 4 Aturan Transfer Antar Cabang (PUSAT -> CABANG).
     *
     * @return array{
     *     rule: string,
     *     label: string,
     *     description: string,
     *     requires_action: bool,
     *     allow_sync: bool,
     *     allow_separate: bool,
     *     source_sku: string,
     *     source_name: string,
     *     branch_sku: ?string,
     *     branch_name: ?string,
     *     branch_stock_id: ?int,
     *     branch_variant_id: ?int,
     *     branch_current_stock: int
     * }
     */
    public function execute(StockTransfer $transfer, StockTransferItem $item): array
    {
        $item->loadMissing('productVariant.product');

        $variant = $item->productVariant;
        $toBranchId = (int) $transfer->to_branch_id;
        $sourceSku = strtoupper(trim((string) ($variant?->sku ?? '')));
        $sourceName = trim((string) ($variant?->product?->name ?? ''));
        $sourceFullName = $sourceName . ($variant?->name ? " ({$variant->name})" : '');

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
                // Prioritaskan record dengan branch_sku yang bentrok dari varian lain agar konflik selalu terdeteksi
                if ($sourceSku !== '' && strtoupper(trim((string) $bs->branch_sku)) === $sourceSku && (int) $bs->product_variant_id !== (int) $variant?->id) {
                    return 3;
                }
                if ($sourceSku !== '' && strtoupper(trim((string) $bs->branch_sku)) === $sourceSku) {
                    return 2;
                }
                return 1;
            })
            ->first();

        // Aturan 3: Kode Produk Baru + Barang Baru -> Cabang Auto Copy
        if (! $matchingBranchStock) {
            return [
                'rule' => self::RULE_3_AUTO_COPY,
                'label' => 'Barang Baru (Auto Copy)',
                'description' => 'Kode SKU & barang belum ada di cabang penerima. Sistem akan otomatis menyalin produk ini ke cabang penerima saat diterima.',
                'requires_action' => false,
                'allow_sync' => false,
                'allow_separate' => false,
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

        // Aturan 4: Kode Produk Sama + Nama & Barang Sama persis -> 100% Aman
        if ($isSameVariant && $branchProductName === $sourceName) {
            return [
                'rule' => self::RULE_4_EXACT,
                'label' => '100% Aman',
                'description' => 'Kode SKU, nama, dan barang sama persis. Langsung lewat proses transfer.',
                'requires_action' => false,
                'allow_sync' => false,
                'allow_separate' => false,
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
            // Aturan 1: Kode Produk Sama + Barang Sama (hanya beda huruf/ejaan nama) -> Sinkronisasi (atau Pisahkan jika ternyata beda)
            return [
                'rule' => self::RULE_1_SYNC,
                'label' => 'Perlu Sinkronisasi (Beda Nama/Huruf)',
                'description' => "SKU sama ({$sourceSku}), barang terlihat sama namun nama di cabang \"{$branchProductName}\" berbeda dengan Pusat \"{$sourceName}\". Klik Sinkronisasi untuk menyamakan, atau Pisahkan jika barang sebenarnya berbeda.",
                'requires_action' => true,
                'allow_sync' => true,
                'allow_separate' => true,
                'source_sku' => $sourceSku,
                'source_name' => $sourceFullName,
                'branch_sku' => $branchSku,
                'branch_name' => $branchProductName,
                'branch_stock_id' => $matchingBranchStock->id,
                'branch_variant_id' => $matchingBranchStock->product_variant_id,
                'branch_current_stock' => (int) $matchingBranchStock->stock,
            ];
        }

        // Aturan 2: Kode Produk Sama + Barang Berbeda -> Pusat ambil alih SKU, Cabang generate SKU baru untuk barang lama
        return [
            'rule' => self::RULE_2_CONFLICT,
            'label' => 'Konflik SKU (Barang Berbeda)',
            'description' => "SKU {$sourceSku} di cabang dipakai oleh barang berbeda (\"{$branchProductName}\"). Klik Pisahkan: Pusat mengambil alih SKU {$sourceSku}, dan barang lama cabang akan otomatis mendapat SKU baru.",
            'requires_action' => true,
            'allow_sync' => false,
            'allow_separate' => true,
            'source_sku' => $sourceSku,
            'source_name' => $sourceFullName,
            'branch_sku' => $branchSku,
            'branch_name' => $branchProductName,
            'branch_stock_id' => $matchingBranchStock->id,
            'branch_variant_id' => $matchingBranchStock->product_variant_id,
            'branch_current_stock' => (int) $matchingBranchStock->stock,
        ];
    }

    private function isLikelySameProduct(string $sourceName, string $branchName): bool
    {
        if ($sourceName === '' || $branchName === '') {
            return false;
        }

        // Beda kapitalisasi / spasi berlebih saja
        $normSource = mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', $sourceName) ?? $sourceName);
        $normBranch = mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', $branchName) ?? $branchName);

        if ($normSource === $normBranch) {
            return true;
        }

        similar_text($normSource, $normBranch, $percent);

        return $percent >= 65.0;
    }
}

