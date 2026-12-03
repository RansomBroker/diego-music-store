<?php

namespace App\Actions\StockTransfer;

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

            foreach ($transfer->items as $item) {
                $variantId = (int) $item->product_variant_id;
                if ($variantId <= 0) {
                    continue;
                }

                $qtySent = (int) $item->qty;
                $qtyReceived = $item->qty_received !== null ? (int) $item->qty_received : $qtySent;

                if ($qtySent > 0 && $transfer->from_branch_id) {
                    $originStock = ProductBranchStock::where('branch_id', $transfer->from_branch_id)
                        ->where('product_variant_id', $variantId)
                        ->first();

                    if ($originStock) {
                        $originStock->increment('stock', $qtySent);
                    }
                }

                if ($qtyReceived > 0 && $transfer->to_branch_id) {
                    $destStock = ProductBranchStock::where('branch_id', $transfer->to_branch_id)
                        ->where('product_variant_id', $variantId)
                        ->first();

                    if ($destStock) {
                        $destStock->decrement('stock', $qtyReceived);
                    }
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

