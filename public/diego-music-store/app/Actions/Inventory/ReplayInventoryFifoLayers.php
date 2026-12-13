<?php

namespace App\Actions\Inventory;

use App\Models\InventoryFifoLayer;
use App\Models\JournalEntry;
use App\Models\ProductBranchStock;
use App\Models\SaleItem;
use App\Models\SalesInvoiceItem;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use App\Models\StockTransfer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReplayInventoryFifoLayers
{
    public function __construct(
        private readonly SyncBranchDisplayHpp $syncBranchDisplayHpp,
    ) {}

    /**
     * Replay seluruh mutasi stok historis secara kronologis untuk membangun ulang
     * layer FIFO, alokasi konsumsi, COGS sale_items, display HPP (batch masuk terbaru),
     * serta menyelaraskan jurnal COGS penjualan bila ada selisih dari metode Weighted Average lama.
     *
     * @return array{
     *     movements_replayed: int,
     *     layers_created: int,
     *     allocations_created: int,
     *     sales_cogs_adjusted: int,
     *     journals_adjusted: int
     * }
     */
    public function execute(bool $reconcileJournals = true): array
    {
        return DB::transaction(function () use ($reconcileJournals): array {
            StockMovementFifoAllocation::query()->delete();
            InventoryFifoLayer::query()->delete();

            $movements = StockMovement::query()
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            /** @var array<string, list<array{id: int, qty_remaining: int, unit_cost: int}>> $inMemoryLayers */
            $inMemoryLayers = [];
            /** @var array<string, list<array{unit_cost: int, quantity: int}>> $transferOutLayers */
            $transferOutLayers = [];
            /** @var array<int, array<int, array{qty: int, cogs_total: int}>> $posVariantCogs */
            $posVariantCogs = [];
            /** @var array<int, array<int, array{qty: int, cogs_total: int}>> $invoiceVariantCogs */
            $invoiceVariantCogs = [];
            /** @var array<int, int> $posTotalCogs */
            $posTotalCogs = [];
            /** @var array<int, bool> $posHasDiff */
            $posHasDiff = [];

            $layersCreated = 0;
            $allocationsCreated = 0;

            foreach ($movements as $movement) {
                $branchId = (int) $movement->branch_id;
                $variantId = (int) $movement->product_variant_id;
                if ($branchId <= 0 || $variantId <= 0 || (int) $movement->quantity <= 0) {
                    continue;
                }

                $pairKey = "{$branchId}:{$variantId}";
                $inMemoryLayers[$pairKey] = $inMemoryLayers[$pairKey] ?? [];
                $receivedAt = $movement->created_at ? Carbon::parse($movement->created_at) : now();
                $refType = (string) ($movement->reference_type ?: 'Manual');
                $refId = $movement->reference_id ? (int) $movement->reference_id : null;

                if (strtolower((string) $movement->type) === 'in') {
                    $isTransferIn = in_array($refType, [StockTransfer::class, 'StockTransfer'], true) && $refId !== null;
                    $transferKey = "{$refId}:{$variantId}";

                    if ($isTransferIn && ! empty($transferOutLayers[$transferKey])) {
                        $remainingToReceive = (int) $movement->quantity;
                        $lastLayerCost = (int) ($movement->unit_cost ?: $movement->hpp ?: 0);

                        foreach ($transferOutLayers[$transferKey] as $srcSlice) {
                            if ($remainingToReceive <= 0) {
                                break;
                            }
                            $take = min($remainingToReceive, (int) $srcSlice['quantity']);
                            if ($take <= 0) {
                                continue;
                            }
                            $lastLayerCost = (int) $srcSlice['unit_cost'];
                            $layer = InventoryFifoLayer::create([
                                'branch_id' => $branchId,
                                'product_variant_id' => $variantId,
                                'qty_initial' => $take,
                                'qty_remaining' => $take,
                                'unit_cost' => $lastLayerCost,
                                'received_at' => $receivedAt,
                                'source_type' => $refType,
                                'source_id' => $refId,
                                'stock_movement_id' => $movement->id,
                            ]);
                            $inMemoryLayers[$pairKey][] = [
                                'id' => (int) $layer->id,
                                'qty_remaining' => $take,
                                'unit_cost' => $lastLayerCost,
                            ];
                            $layersCreated++;
                            $remainingToReceive -= $take;
                        }

                        if ($remainingToReceive > 0) {
                            $layer = InventoryFifoLayer::create([
                                'branch_id' => $branchId,
                                'product_variant_id' => $variantId,
                                'qty_initial' => $remainingToReceive,
                                'qty_remaining' => $remainingToReceive,
                                'unit_cost' => $lastLayerCost,
                                'received_at' => $receivedAt,
                                'source_type' => $refType,
                                'source_id' => $refId,
                                'stock_movement_id' => $movement->id,
                            ]);
                            $inMemoryLayers[$pairKey][] = [
                                'id' => (int) $layer->id,
                                'qty_remaining' => $remainingToReceive,
                                'unit_cost' => $lastLayerCost,
                            ];
                            $layersCreated++;
                        }
                    } else {
                        $unitCost = (int) ($movement->unit_cost ?: $movement->hpp ?: 0);
                        $qty = (int) $movement->quantity;
                        $layer = InventoryFifoLayer::create([
                            'branch_id' => $branchId,
                            'product_variant_id' => $variantId,
                            'qty_initial' => $qty,
                            'qty_remaining' => $qty,
                            'unit_cost' => max(0, $unitCost),
                            'received_at' => $receivedAt,
                            'source_type' => $refType,
                            'source_id' => $refId,
                            'stock_movement_id' => $movement->id,
                        ]);
                        $inMemoryLayers[$pairKey][] = [
                            'id' => (int) $layer->id,
                            'qty_remaining' => $qty,
                            'unit_cost' => max(0, $unitCost),
                        ];
                        $layersCreated++;
                    }

                    continue;
                }

                // Outbound movement: consume oldest layers (or latest layers first for StockTransfer)
                $isTransferOut = in_array($refType, [StockTransfer::class, 'StockTransfer'], true) && $refId !== null;
                $need = (int) $movement->quantity;
                $fifoCost = 0;
                $slicesForTransfer = [];

                $layerIndexes = array_keys($inMemoryLayers[$pairKey]);
                if ($isTransferOut) {
                    $layerIndexes = array_reverse($layerIndexes);
                }

                foreach ($layerIndexes as $layerIdx) {
                    $memLayer = &$inMemoryLayers[$pairKey][$layerIdx];
                    if ($need <= 0) {
                        break;
                    }
                    if ($memLayer['qty_remaining'] <= 0) {
                        continue;
                    }

                    $take = min($need, $memLayer['qty_remaining']);
                    $memLayer['qty_remaining'] -= $take;
                    $need -= $take;
                    $lineCost = $take * $memLayer['unit_cost'];
                    $fifoCost += $lineCost;

                    InventoryFifoLayer::whereKey($memLayer['id'])->update([
                        'qty_remaining' => $memLayer['qty_remaining'],
                    ]);

                    StockMovementFifoAllocation::create([
                        'stock_movement_id' => $movement->id,
                        'fifo_layer_id' => $memLayer['id'],
                        'branch_id' => $branchId,
                        'product_variant_id' => $variantId,
                        'quantity' => $take,
                        'unit_cost' => $memLayer['unit_cost'],
                        'total_cost' => $lineCost,
                    ]);
                    $allocationsCreated++;

                    $slicesForTransfer[] = [
                        'unit_cost' => $memLayer['unit_cost'],
                        'quantity' => $take,
                    ];
                }
                unset($memLayer);

                if ($need > 0) {
                    $fallbackUnitCost = (int) ($movement->unit_cost ?: $movement->hpp ?: 0);
                    $fifoCost += $need * $fallbackUnitCost;
                    $slicesForTransfer[] = [
                        'unit_cost' => $fallbackUnitCost,
                        'quantity' => $need,
                    ];
                }

                if ($isTransferOut) {
                    $transferOutLayers["{$refId}:{$variantId}"] = array_reverse($slicesForTransfer);
                }

                $qty = (int) $movement->quantity;
                $effectiveUnitCost = $qty > 0 ? (int) round($fifoCost / $qty) : 0;
                $oldTotalCost = $qty * (int) ($movement->unit_cost ?: $movement->hpp ?: 0);

                if ($reconcileJournals && ($effectiveUnitCost !== (int) $movement->unit_cost || $effectiveUnitCost !== (int) $movement->hpp)) {
                    $movement->update([
                        'unit_cost' => $effectiveUnitCost,
                        'hpp' => $effectiveUnitCost,
                    ]);
                }

                if ($refType === 'POS' && $refId !== null) {
                    $posVariantCogs[$refId][$variantId] = [
                        'qty' => ($posVariantCogs[$refId][$variantId]['qty'] ?? 0) + $qty,
                        'cogs_total' => ($posVariantCogs[$refId][$variantId]['cogs_total'] ?? 0) + $fifoCost,
                    ];
                    $posTotalCogs[$refId] = ($posTotalCogs[$refId] ?? 0) + $fifoCost;
                    if (abs($oldTotalCost - $fifoCost) >= 1) {
                        $posHasDiff[$refId] = true;
                    }
                } elseif ($refType === 'SalesInvoice' && $refId !== null) {
                    $invoiceVariantCogs[$refId][$variantId] = [
                        'qty' => ($invoiceVariantCogs[$refId][$variantId]['qty'] ?? 0) + $qty,
                        'cogs_total' => ($invoiceVariantCogs[$refId][$variantId]['cogs_total'] ?? 0) + $fifoCost,
                    ];
                }
            }

            // Update SaleItem COGS snapshots
            foreach ($posVariantCogs as $saleId => $byVariant) {
                $items = SaleItem::where('sale_id', $saleId)->get();
                foreach ($items as $item) {
                    $vId = (int) $item->product_variant_id;
                    if (! isset($byVariant[$vId])) {
                        continue;
                    }
                    $info = $byVariant[$vId];
                    $unitHpp = $info['qty'] > 0 ? (int) round($info['cogs_total'] / $info['qty']) : 0;
                    $lineCogs = (int) round(($unitHpp * (int) $item->quantity));
                    if ($items->where('product_variant_id', $vId)->count() === 1) {
                        $lineCogs = (int) $info['cogs_total'];
                    }
                    $item->update([
                        'unit_hpp' => $unitHpp,
                        'cogs_total' => $lineCogs,
                    ]);
                }
            }

            foreach ($invoiceVariantCogs as $invoiceId => $byVariant) {
                $items = SalesInvoiceItem::where('sales_invoice_id', $invoiceId)->get();
                foreach ($items as $item) {
                    $vId = (int) $item->product_variant_id;
                    if (! isset($byVariant[$vId])) {
                        continue;
                    }
                    $info = $byVariant[$vId];
                    $unitHpp = $info['qty'] > 0 ? (int) round($info['cogs_total'] / $info['qty']) : 0;
                    $lineCogs = $items->where('product_variant_id', $vId)->count() === 1
                        ? (int) $info['cogs_total']
                        : (int) round($unitHpp * (int) $item->quantity);
                    $item->update([
                        'unit_hpp' => $unitHpp,
                        'cogs_total' => $lineCogs,
                    ]);
                }
            }

            // Reconcile JournalEntries for POS sales whose COGS changed under FIFO
            $journalsAdjusted = 0;
            if ($reconcileJournals) {
                foreach (array_keys($posHasDiff) as $saleId) {
                    $newCogs = (int) ($posTotalCogs[$saleId] ?? 0);
                    $entries = JournalEntry::with('items')
                        ->where('reference_type', 'Sales')
                        ->where('reference_id', $saleId)
                        ->get();

                    foreach ($entries as $entry) {
                        $cogsDebitItem = $entry->items->first(fn ($ji) => str_starts_with((string) $ji->notes, 'HPP Penjualan POS') && (float) $ji->debit > 0);
                        $invCreditItem = $entry->items->first(fn ($ji) => str_starts_with((string) $ji->notes, 'Pengurangan Persediaan POS') && (float) $ji->credit > 0);

                        if ($cogsDebitItem && $invCreditItem && (int) round((float) $cogsDebitItem->debit) !== $newCogs) {
                            $cogsDebitItem->update(['debit' => $newCogs, 'credit' => 0]);
                            $invCreditItem->update(['debit' => 0, 'credit' => $newCogs]);
                            $journalsAdjusted++;
                        }
                    }
                }
            }

            // Ensure baseline layer for any stock without movement history and sync display HPP to latest batch
            $branchStocks = ProductBranchStock::with('productVariant.product')->get();
            foreach ($branchStocks as $bs) {
                $bId = (int) $bs->branch_id;
                $vId = (int) $bs->product_variant_id;
                if ($bs->productVariant?->product?->isService()) {
                    continue;
                }

                if ((int) $bs->stock > 0) {
                    RecordFifoLayer::ensureBaselineLayer(
                        $bId,
                        $vId,
                        (int) $bs->stock,
                        (int) $bs->hpp,
                        $bs->created_at
                    );
                }

                $latestLayer = InventoryFifoLayer::query()
                    ->where('branch_id', $bId)
                    ->where('product_variant_id', $vId)
                    ->orderByDesc('received_at')
                    ->orderByDesc('id')
                    ->first();

                if ($latestLayer) {
                    $this->syncBranchDisplayHpp->execute(
                        branchId: $bId,
                        variantId: $vId,
                        unitCost: (int) $latestLayer->unit_cost,
                        updatePricingTiers: true,
                    );
                }
            }

            return [
                'movements_replayed' => $movements->count(),
                'layers_created' => $layersCreated,
                'allocations_created' => $allocationsCreated,
                'sales_cogs_adjusted' => count($posHasDiff),
                'journals_adjusted' => $journalsAdjusted,
            ];
        });
    }
}

