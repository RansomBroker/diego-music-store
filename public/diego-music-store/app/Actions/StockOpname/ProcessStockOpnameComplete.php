<?php

namespace App\Actions\StockOpname;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\RecordFifoLayer;
use App\Models\StockOpname;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProcessStockOpnameComplete
{
    /**
     * Execute the transition to complete a Stock Opname.
     * Updates branch stock to physical quantity and records stock movements.
     *
     * @param  StockOpname  $opname
     * @return void
     */
    public function execute(StockOpname $opname): void
    {
        DB::transaction(function () use ($opname) {
            // Guard clause: status must be draft
            if ($opname->status !== 'draft') {
                throw new InvalidArgumentException('Hanya stok opname dengan status draft yang dapat diselesaikan.');
            }

            // Process each item
            $recordFifo = app(RecordFifoLayer::class);
            $consumeFifo = app(ConsumeFifoLayers::class);
            $adjustmentValues = [];

            foreach ($opname->items as $item) {
                // Find or create product branch stock record
                $branchStock = ProductBranchStock::firstOrCreate([
                    'branch_id' => $opname->branch_id,
                    'product_variant_id' => $item->product_variant_id,
                ], [
                    'stock' => 0,
                    'hpp' => $item->cost_price ?: ($item->productVariant->hppForBranch($opname->branch_id) ?? 0),
                ]);

                $stockBefore = (int) $branchStock->stock;

                // Update stock quantity to match physical quantity
                $branchStock->update([
                    'stock' => $item->physical_qty,
                ]);

                // Log discrepancy to stock movements & update FIFO layers
                $diff = $item->difference;
                if ($diff !== 0) {
                    $fallbackHpp = (int) ($branchStock->hpp ?: ($item->cost_price ?: ($item->productVariant->hppForBranch($opname->branch_id) ?? 0)));
                    $movement = StockMovement::create([
                        'product_variant_id' => $item->product_variant_id,
                        'branch_id' => $opname->branch_id,
                        'type' => $diff > 0 ? 'in' : 'out',
                        'quantity' => abs($diff),
                        'unit_cost' => $fallbackHpp,
                        'hpp' => $fallbackHpp,
                        'reference_type' => 'Opname',
                        'reference_id' => $opname->id,
                    ]);

                    if ($diff > 0) {
                        $surplusCost = (int) ($item->cost_price ?: $fallbackHpp);
                        $recordFifo->execute(
                            branchId: (int) $opname->branch_id,
                            variantId: (int) $item->product_variant_id,
                            qty: (int) $diff,
                            unitCost: $surplusCost,
                            sourceType: 'Opname',
                            sourceId: (int) $opname->id,
                            stockMovementId: (int) $movement->id,
                            receivedAt: now(),
                            stockBeforeAdd: $stockBefore,
                            fallbackExistingHpp: $fallbackHpp,
                            updatePricingTiers: false,
                            notes: "Surplus Opname {$opname->opname_number}",
                        );
                        $movement->update(['unit_cost' => $surplusCost, 'hpp' => $surplusCost]);
                        $adjustmentValues[$item->id] = (int) ($diff * $surplusCost);
                    } else {
                        $fifo = $consumeFifo->execute(
                            branchId: (int) $opname->branch_id,
                            variantId: (int) $item->product_variant_id,
                            qty: abs((int) $diff),
                            fallbackUnitCost: $fallbackHpp,
                            stockBeforeDeduction: $stockBefore,
                            stockMovement: $movement,
                        );
                        $adjustmentValues[$item->id] = (int) $fifo['total_cost'];
                    }
                }
            }

            // Update status to completed
            $opname->update([
                'status' => 'completed',
            ]);

            // Create automatic journal entry if there are differences
            $hasDifferences = false;
            foreach ($opname->items as $item) {
                if ($item->difference !== 0) {
                    $hasDifferences = true;
                    break;
                }
            }

            if ($hasDifferences) {
                $journalEntry = \App\Models\JournalEntry::create([
                    'branch_id' => $opname->branch_id,
                    'date' => now()->format('Y-m-d'),
                    'description' => "Penyesuaian Stok Opname otomatis: No. Dokumen {$opname->opname_number}",
                    'reference_type' => 'Opname',
                    'reference_id' => $opname->id,
                    'status' => 'posted',
                    'created_by' => \Illuminate\Support\Facades\Auth::id(),
                    'posted_at' => now(),
                    'posted_by' => \Illuminate\Support\Facades\Auth::id(),
                ]);

                $opnameBranchId = $opname->branch_id ? (int) $opname->branch_id : null;
                $resolveAccount = function($code, $defaultName = 'Default Account', $classification = 'Asset') use ($opnameBranchId) {
                    return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $opnameBranchId);
                };
                $branchInventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($opnameBranchId);

                foreach ($opname->items as $item) {
                    $diff = $item->difference;
                    if ($diff === 0) {
                        continue;
                    }

                    // Retrieve branch stock HPP to calculate value
                    $branchStock = ProductBranchStock::where([
                        'branch_id' => $opname->branch_id,
                        'product_variant_id' => $item->product_variant_id,
                    ])->first();

                    $hpp = $branchStock ? $branchStock->hpp : ($item->cost_price ?: ($item->productVariant->hpp ?? 0));
                    $value = $adjustmentValues[$item->id] ?? (abs($diff) * $hpp);

                    if ($value <= 0) {
                        continue;
                    }

                    $inventoryAccId = $branchInventoryAccId;
                    $adjustmentAccId = $resolveAccount('631101003', 'SELISIH PENYESUAIAN STOK', 'expense');

                    if ($diff > 0) {
                        // Surplus: Debit Persediaan, Kredit Selisih Penyesuaian Stok
                        \App\Models\JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $inventoryAccId,
                            'debit' => $value,
                            'credit' => 0,
                            'notes' => "Surplus Opname " . $item->productVariant->sku,
                        ]);

                        \App\Models\JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $adjustmentAccId,
                            'debit' => 0,
                            'credit' => $value,
                            'notes' => "Selisih Penyesuaian Stok Surplus Opname " . $item->productVariant->sku,
                        ]);
                    } else {
                        // Deficit: Debit Selisih Penyesuaian Stok, Kredit Persediaan
                        \App\Models\JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $adjustmentAccId,
                            'debit' => $value,
                            'credit' => 0,
                            'notes' => "Selisih Penyesuaian Stok Defisit Opname " . $item->productVariant->sku,
                        ]);

                        \App\Models\JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $inventoryAccId,
                            'debit' => 0,
                            'credit' => $value,
                            'notes' => "Pengurangan Persediaan Defisit Opname",
                        ]);
                    }
                }
            }
        });
    }
}
