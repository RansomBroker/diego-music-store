<?php

namespace App\Actions\StockTransfer;

use App\Actions\Product\ReserveNextSku;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResolveStockTransferSkuConflict
{
    public function __construct(
        private readonly AnalyzeStockTransferItemSkuConflict $analyzer,
        private readonly ReserveNextSku $reserveNextSku
    ) {}

    /**
     * Eksekusi resolusi konflik SKU untuk satu item transfer:
     * - 'sync'     : Aturan 1 — Sinkronisasi nama & SKU cabang mengikuti Pusat
     * - 'separate' : Aturan 2 — Pusat ambil alih SKU, barang lama cabang digenerate SKU baru
     *
     * @return array{action: string, resolved_branch_sku: ?string, note: string}
     */
    public function execute(StockTransfer $transfer, StockTransferItem $item, string $action): array
    {
        if (! in_array($action, ['sync', 'separate'], true)) {
            throw new InvalidArgumentException("Aksi resolusi SKU tidak valid: {$action}");
        }

        return DB::transaction(function () use ($transfer, $item, $action): array {
            $analysis = $this->analyzer->execute($transfer, $item);
            $variant = $item->productVariant()->with('product')->firstOrFail();
            $toBranchId = (int) $transfer->to_branch_id;
            $sourceSku = strtoupper(trim((string) $variant->sku));
            $sourceName = trim((string) $variant->product->name);

            $branchStock = $analysis['branch_stock_id']
                ? ProductBranchStock::with('productVariant.product')->find($analysis['branch_stock_id'])
                : null;

            if ($action === 'sync') {
                if ($branchStock) {
                    if ((int) $branchStock->product_variant_id !== (int) $variant->id) {
                        // Gabungkan stok cabang dari varian lama yang sama barangnya ke varian Pusat
                        $oldStockQty = (int) $branchStock->stock;
                        $oldHpp = (int) $branchStock->hpp;
                        $branchStock->delete();

                        $targetStock = ProductBranchStock::firstOrCreate(
                            [
                                'branch_id' => $toBranchId,
                                'product_variant_id' => $variant->id,
                            ],
                            [
                                'stock' => 0,
                                'hpp' => $oldHpp ?: (int) $variant->hpp,
                            ]
                        );
                        $targetStock->update([
                            'stock' => (int) $targetStock->stock + $oldStockQty,
                            'branch_sku' => $sourceSku,
                            'branch_product_name' => $sourceName,
                        ]);
                    } else {
                        $branchStock->update([
                            'branch_sku' => $sourceSku,
                            'branch_product_name' => $sourceName,
                        ]);
                    }
                }

                $note = "Disinkronkan ke master Pusat: [{$sourceSku}] {$sourceName}"
                    . ($analysis['branch_name'] ? " (sebelumnya: \"{$analysis['branch_name']}\")" : '');

                $item->update([
                    'sku_rule_detected' => $analysis['rule'],
                    'sku_resolution_action' => 'synced',
                    'resolved_branch_sku' => null,
                    'resolution_note' => $note,
                ]);

                return [
                    'action' => 'synced',
                    'resolved_branch_sku' => null,
                    'note' => $note,
                ];
            }

            // Action = 'separate' (Aturan 2: Pusat ambil alih SKU, barang lama cabang generate SKU baru)
            $newBranchSku = $this->reserveNextSku->execute(branchId: $toBranchId);
            $oldBranchName = $analysis['branch_name'] ?: ($branchStock?->productVariant?->product?->name ?: 'Produk Lama Cabang');

            if ($branchStock) {
                if ((int) $branchStock->product_variant_id !== (int) $variant->id) {
                    // Varian lama berbeda -> pindahkan SKU lokal (dan SKU varian jika eksklusif milik cabang ini) ke SKU baru
                    $oldVariant = $branchStock->productVariant;
                    $branchStock->update([
                        'branch_sku' => $newBranchSku,
                        'branch_product_name' => $oldBranchName,
                    ]);

                    if ($oldVariant) {
                        $usedInOtherBranches = ProductBranchStock::where('product_variant_id', $oldVariant->id)
                            ->where('branch_id', '!=', $toBranchId)
                            ->exists();

                        if (! $usedInOtherBranches) {
                            $oldVariant->update(['sku' => $newBranchSku]);
                        }
                    }
                } else {
                    // Kasus berada di varian yang sama namun nama berbeda dan user memilih Pisahkan:
                    // Buat produk & varian baru untuk barang lama milik cabang, pindahkan stok lamanya ke sana
                    $oldQty = (int) $branchStock->stock;
                    $oldHpp = (int) $branchStock->hpp;

                    $separatedProduct = Product::create([
                        'name' => $oldBranchName,
                        'type' => $variant->product->type ?? 'physical',
                        'category' => $variant->product->category,
                        'brand' => $variant->product->brand,
                        'unit_id' => $variant->product->unit_id,
                        'is_active' => true,
                        'inventory_account_id' => $variant->product->inventory_account_id,
                        'sales_account_id' => $variant->product->sales_account_id,
                        'cogs_account_id' => $variant->product->cogs_account_id,
                    ]);

                    $separatedVariant = ProductVariant::create([
                        'product_id' => $separatedProduct->id,
                        'sku' => $newBranchSku,
                        'name' => $variant->name,
                        'price' => $variant->price,
                        'cost_price' => $variant->cost_price,
                        'hpp' => $oldHpp ?: $variant->hpp,
                        'is_active' => true,
                    ]);

                    ProductBranchStock::create([
                        'product_variant_id' => $separatedVariant->id,
                        'branch_id' => $toBranchId,
                        'branch_sku' => $newBranchSku,
                        'branch_product_name' => $oldBranchName,
                        'stock' => $oldQty,
                        'hpp' => $oldHpp,
                    ]);

                    $sourcePricing = $variant->getBranchPricing($toBranchId);
                    ProductBranchPrice::firstOrCreate(
                        [
                            'product_variant_id' => $separatedVariant->id,
                            'branch_id' => $toBranchId,
                        ],
                        [
                            'price' => $sourcePricing['price'],
                            'cost_price' => $sourcePricing['cost_price'],
                            'hpp' => $oldHpp ?: $sourcePricing['hpp'],
                            'discount_value' => $sourcePricing['discount_value'],
                            'discount_type' => $sourcePricing['discount_type'],
                            'tax_value' => $sourcePricing['tax_value'],
                            'tax_type' => $sourcePricing['tax_type'],
                        ]
                    );

                    // Reset stok varian Pusat di cabang penerima agar bersih diambil alih Pusat sebelum menerima transfer
                    $branchStock->update([
                        'stock' => 0,
                        'branch_sku' => $sourceSku,
                        'branch_product_name' => $sourceName,
                    ]);
                }
            }

            $note = "Dipisahkan: Pusat mengambil alih SKU {$sourceSku} ({$sourceName}); barang lama cabang \"{$oldBranchName}\" mendapat SKU baru {$newBranchSku}.";

            $item->update([
                'sku_rule_detected' => $analysis['rule'],
                'sku_resolution_action' => 'separated',
                'resolved_branch_sku' => $newBranchSku,
                'resolution_note' => $note,
            ]);

            return [
                'action' => 'separated',
                'resolved_branch_sku' => $newBranchSku,
                'note' => $note,
            ];
        });
    }
}

