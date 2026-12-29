<?php

namespace App\Actions\StockTransfer;

use App\Actions\Inventory\RestoreFifoAllocations;
use App\Actions\Inventory\RevertFifoInboundLayers;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;

class RevertStockTransferEffects
{
    /**
     * Revert stock balances, stock movements, and dual journal entries created by a COMPLETED transfer.
     * Used before deleting or re-posting an edited COMPLETED StockTransfer.
     */
    public function execute(StockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer): void {
            $transfer->loadMissing(['items.productVariant']);

            if ($transfer->to_branch_id) {
                app(RevertFifoInboundLayers::class)->execute(
                    sourceType: StockTransfer::class,
                    sourceId: (int) $transfer->id,
                    branchId: (int) $transfer->to_branch_id,
                    updatePricingTiers: true,
                    consumedErrorMessage: 'Stok yang diterima dari transfer ini sudah terpakai transaksi keluar di cabang tujuan sehingga transfer tidak dapat di-edit atau dihapus.',
                );
            }

            $outMovements = StockMovement::query()
                ->where('reference_type', StockTransfer::class)
                ->where('reference_id', $transfer->id)
                ->where('type', 'out')
                ->get();
            if ($outMovements->isNotEmpty()) {
                app(RestoreFifoAllocations::class)->execute($outMovements);
            }

            foreach ($transfer->items as $item) {
                $variantId = (int) $item->product_variant_id;
                if ($variantId <= 0) {
                    continue;
                }

                $qtySent = (int) $item->qty;
                $qtyReceived = $item->qty_received !== null ? (int) $item->qty_received : $qtySent;

                $originStock = null;
                if ($transfer->from_branch_id) {
                    $originStock = ProductBranchStock::where('branch_id', $transfer->from_branch_id)
                        ->where('product_variant_id', $variantId)
                        ->first();

                    if ($qtySent > 0 && $originStock) {
                        $originStock->increment('stock', $qtySent);
                    }
                }

                $destVariantId = (int) ($item->resolved_destination_variant_id ?: $variantId);
                $destStock = null;
                if ($transfer->to_branch_id) {
                    $destStock = ProductBranchStock::where('branch_id', $transfer->to_branch_id)
                        ->where('product_variant_id', $destVariantId)
                        ->first();

                    if ($qtyReceived > 0 && $destStock) {
                        $destStock->decrement('stock', $qtyReceived);
                    }
                }

                $resolvedBranchSku = strtoupper(trim((string) ($item->resolved_branch_sku ?? '')));
                $oldSkuFromNote = null;
                if (filled($item->resolution_note) && preg_match('/:\s*([A-Za-z0-9\-_]+)\s*→/u', (string) $item->resolution_note, $matches) === 1) {
                    $oldSkuFromNote = strtoupper(trim($matches[1]));
                }

                if (
                    $item->sku_resolution_action === 'overwritten_incoming_sku'
                    && $destStock
                    && $resolvedBranchSku !== ''
                    && strtoupper(trim((string) ($destStock->branch_sku ?? ''))) === $resolvedBranchSku
                ) {
                    $destVariant = $destStock->productVariant()->with('product')->first();
                    $variantGlobalSku = strtoupper(trim((string) ($destVariant?->sku ?? '')));
                    $restoredSku = ($oldSkuFromNote !== null && $oldSkuFromNote !== '' && $oldSkuFromNote !== $variantGlobalSku)
                        ? $oldSkuFromNote
                        : null;

                    $updates = ['branch_sku' => $restoredSku];
                    if ($destVariant?->product?->name) {
                        $updates['branch_product_name'] = null;
                    }
                    $destStock->update($updates);
                }

                if (
                    $item->sku_resolution_action === 'overwritten_branch_sku'
                    && $originStock
                    && $resolvedBranchSku !== ''
                    && strtoupper(trim((string) ($originStock->branch_sku ?? ''))) === $resolvedBranchSku
                ) {
                    $originVariantSku = strtoupper(trim((string) ($item->productVariant?->sku ?? '')));
                    $restoredOriginSku = ($oldSkuFromNote !== null && $oldSkuFromNote !== '' && $oldSkuFromNote !== $originVariantSku)
                        ? $oldSkuFromNote
                        : null;

                    $originStock->update(['branch_sku' => $restoredOriginSku]);
                }
            }

            StockMovement::query()
                ->where('reference_type', StockTransfer::class)
                ->where('reference_id', $transfer->id)
                ->delete();

            $journalIds = JournalEntry::query()
                ->where(function ($q) use ($transfer): void {
                    $q->where(function ($sub) use ($transfer): void {
                        $sub->where('reference_type', StockTransfer::class)
                            ->where('reference_id', $transfer->id);
                    });

                    if ($transfer->journal_entry_id) {
                        $q->orWhere('id', $transfer->journal_entry_id);
                    }
                })
                ->pluck('id')
                ->all();

            if ($journalIds !== []) {
                JournalItem::whereIn('journal_entry_id', $journalIds)->delete();
                JournalEntry::whereIn('id', $journalIds)->delete();
            }

            if ($transfer->journal_entry_id !== null) {
                $transfer->update(['journal_entry_id' => null]);
            }
        });
    }
}

