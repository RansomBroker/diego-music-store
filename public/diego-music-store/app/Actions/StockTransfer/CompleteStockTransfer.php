<?php

namespace App\Actions\StockTransfer;

use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\RecordFifoLayer;
use App\Models\Account;
use App\Models\ProductBranchPrice;
use App\Models\StockTransfer;
use App\Models\StockMovement;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class CompleteStockTransfer
{
    /**
     * Selesaikan penerimaan transfer antar cabang (dari IN_TRANSIT atau APPROVED ke COMPLETED).
     *
     * @param  StockTransfer  $transfer
     * @param  array<int, array{qty_received?: int|string, resolution?: ?string}>  $receivedItems
     * @param  int|null  $receivedBy
     */
    public function execute(StockTransfer $transfer, array $receivedItems = [], ?int $receivedBy = null): StockTransfer
    {
        if (! in_array($transfer->status, ['IN_TRANSIT', 'APPROVED'], true)) {
            throw new Exception("Hanya transfer dengan status IN_TRANSIT atau APPROVED yang dapat diterima dan diselesaikan.");
        }

        return DB::transaction(function () use ($transfer, $receivedItems, $receivedBy) {
            $transfer->load(['fromBranch', 'toBranch', 'items.productVariant.product']);

            $fromBranch = $transfer->fromBranch;
            $toBranch = $transfer->toBranch;
            $analyzer = app(AnalyzeStockTransferItemSkuConflict::class);
            $resolver = app(ResolveStockTransferSkuConflict::class);
            $consumeFifo = app(ConsumeFifoLayers::class);
            $recordFifo = app(RecordFifoLayer::class);

            // 1. Validasi COA
            if (!$fromBranch->inventory_account_id || !$fromBranch->interbranch_receivable_account_id) {
                throw new Exception("Cabang Asal ({$fromBranch->name}) belum memiliki pengaturan Akun COA yang lengkap untuk proses transfer.");
            }
            if (!$toBranch->inventory_account_id || !$toBranch->interbranch_payable_account_id) {
                throw new Exception("Cabang Tujuan ({$toBranch->name}) belum memiliki pengaturan Akun COA yang lengkap untuk proses transfer.");
            }

            // 2. Buat Journal Entry Berpasangan (Dual Balanced Journals)
            // 2a. Jurnal Sisi Cabang Pengirim (Origin)
            $originJournal = JournalEntry::create([
                'entry_no' => JournalEntry::generateEntryNo($fromBranch->id),
                'date' => $transfer->transfer_date,
                'description' => "Jurnal Transfer Keluar: {$transfer->transfer_number} ({$fromBranch->name} -> {$toBranch->name})",
                'reference_type' => StockTransfer::class,
                'reference_id' => $transfer->id,
                'status' => 'posted',
                'branch_id' => $fromBranch->id,
                'posted_at' => now(),
            ]);

            // 2b. Jurnal Sisi Cabang Penerima (Destination)
            $destJournal = JournalEntry::create([
                'entry_no' => JournalEntry::generateEntryNo($toBranch->id),
                'date' => $transfer->transfer_date,
                'description' => "Jurnal Transfer Masuk: {$transfer->transfer_number} (dari {$fromBranch->name})",
                'reference_type' => StockTransfer::class,
                'reference_id' => $transfer->id,
                'status' => 'posted',
                'branch_id' => $toBranch->id,
                'posted_at' => now(),
            ]);

            $totalValue = 0;

            // 3a. Snapshot analisis SKU seluruh item sebelum mutasi ProductBranchStock cabang penerima dimulai,
            // agar item yang baru di-Auto Copy / disinkronkan di awal batch tidak memicu false-positive pada item berikutnya.
            $preAnalyses = [];
            foreach ($transfer->items as $item) {
                $preAnalyses[$item->id] = $analyzer->execute($transfer, $item);
            }

            // 3a-guard. Cegah 2+ item dalam 1 transfer menimpa ProductBranchStock tujuan yang sama.
            $claimedDestBranchStocks = [];
            foreach ($transfer->items as $checkItem) {
                $checkAnalysis = $preAnalyses[$checkItem->id] ?? null;
                $checkInput = $receivedItems[$checkItem->id] ?? null;
                $checkResolution = $checkInput['resolution'] ?? null;

                if (
                    $checkAnalysis
                    && in_array($checkResolution, ['overwrite_incoming_sku', 'overwrite_branch_sku'], true)
                    && ! empty($checkAnalysis['branch_stock_id'])
                ) {
                    $targetBsId = (int) $checkAnalysis['branch_stock_id'];
                    if (isset($claimedDestBranchStocks[$targetBsId])) {
                        throw new Exception(
                            "Konflik target produk penerima: item [{$checkAnalysis['source_sku']}] {$checkAnalysis['source_name']} "
                            . "tidak dapat menimpa produk tujuan yang sama ({$checkAnalysis['branch_name']} / {$checkAnalysis['branch_sku']}) "
                            . "dengan item lain dalam transfer ini. Pilih 'Pisahkan (Buat Barang Baru)' untuk item yang berbeda."
                        );
                    }
                    $claimedDestBranchStocks[$targetBsId] = $checkItem->id;
                }
            }

            // 3b. Proses Resolusi SKU, Temuan Selisih Qty, & Stock Movements
            foreach ($transfer->items as $item) {
                $variant = $item->productVariant;
                $itemInput = $receivedItems[$item->id] ?? null;

                // Qty diterima: wajib diisi manual ketika modal penerimaan dipakai; fallback ke qty kirim untuk pemanggilan langsung legacy
                $qtySent = (int) $item->qty;
                if ($itemInput !== null && array_key_exists('qty_received', $itemInput)) {
                    if ($itemInput['qty_received'] === null || $itemInput['qty_received'] === '') {
                        throw new Exception("Qty diterima untuk produk {$variant->product->name} ({$variant->sku}) wajib diisi manual.");
                    }
                    $qtyReceived = (int) $itemInput['qty_received'];
                    if ($qtyReceived < 0) {
                        throw new Exception("Qty diterima untuk produk {$variant->product->name} tidak boleh negatif.");
                    }
                } else {
                    $qtyReceived = $qtySent;
                }

                // Evaluasi Aturan Transfer SKU (Aturan 1–5) menggunakan snapshot pra-mutasi
                $analysis = $preAnalyses[$item->id];
                $chosenResolution = $itemInput['resolution'] ?? null;
                $customProductName = isset($itemInput['resolved_name']) && trim((string) $itemInput['resolved_name']) !== ''
                    ? trim((string) $itemInput['resolved_name'])
                    : null;

                if ($analysis['requires_action'] && empty($item->sku_resolution_action)) {
                    if (in_array($chosenResolution, ['sync', 'separate', 'overwrite_incoming_sku', 'overwrite_branch_sku', 'keep_separate'], true)) {
                        $resolver->execute($transfer, $item, $chosenResolution, $customProductName, $analysis);
                        $item->refresh();
                    } elseif ($itemInput !== null) {
                        throw new Exception("Produk [{$variant->sku}] {$variant->product->name} memerlukan tindakan ({$analysis['label']}) sebelum diterima.");
                    }
                } elseif (empty($item->sku_resolution_action)) {
                    $defaultAction = $analysis['rule'] === AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY
                        ? 'auto_copied'
                        : 'direct';
                    $item->update([
                        'sku_rule_detected' => $analysis['rule'],
                        'sku_resolution_action' => $defaultAction,
                        'resolved_destination_variant_id' => $analysis['rule'] === AnalyzeStockTransferItemSkuConflict::RULE_4_EXACT
                            ? ($analysis['branch_variant_id'] ?? null)
                            : null,
                        'resolution_note' => $analysis['description'],
                    ]);
                }

                // Catat temuan selisih qty diterima vs qty dikirim
                $discrepancyQty = $qtyReceived - $qtySent;
                if ($discrepancyQty < 0) {
                    $discrepancyStatus = 'shortage';
                    $discrepancyNote = 'Qty diterima kurang ' . abs($discrepancyQty) . " unit (dikirim {$qtySent}, diterima {$qtyReceived})";
                } elseif ($discrepancyQty > 0) {
                    $discrepancyStatus = 'excess';
                    $discrepancyNote = "Qty diterima lebih {$discrepancyQty} unit (dikirim {$qtySent}, diterima {$qtyReceived})";
                } else {
                    $discrepancyStatus = 'match';
                    $discrepancyNote = 'Sesuai';
                }

                $item->update([
                    'qty_received' => $qtyReceived,
                    'discrepancy_qty' => $discrepancyQty,
                    'discrepancy_status' => $discrepancyStatus,
                    'discrepancy_note' => $discrepancyNote,
                ]);

                // Ambil fallback unit_cost dari item (untuk kasus stok baseline kosong)
                $fallbackUnitCost = (int) round((float) $item->unit_cost);

                // Pengurangan Stok Cabang Asal (sebesar qty dikirim) & konsumsi batch FIFO tertua
                $originStock = $variant->branchStocks()->firstOrCreate(
                    ['branch_id' => $fromBranch->id],
                    [
                        'stock' => 0,
                        'hpp' => $fallbackUnitCost,
                        'branch_sku' => $variant->sku,
                        'branch_product_name' => $variant->product?->name,
                    ]
                );
                $originStockBefore = (int) $originStock->stock;
                $originStock->decrement('stock', $qtySent);

                $originFallbackCost = $fallbackUnitCost > 0
                    ? $fallbackUnitCost
                    : (int) ($originStock->hpp ?: $variant->hppForBranch($fromBranch->id) ?: 0);

                $outMovement = StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $fromBranch->id,
                    'type' => 'out',
                    'quantity' => $qtySent,
                    'unit_cost' => $originFallbackCost,
                    'hpp' => $originFallbackCost,
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'description' => "Transfer Keluar ke {$toBranch->name} (No: {$transfer->transfer_number})",
                    'total_cost' => (float) ($qtySent * $originFallbackCost),
                ]);

                $fifoOut = $consumeFifo->execute(
                    branchId: (int) $fromBranch->id,
                    variantId: (int) $variant->id,
                    qty: $qtySent,
                    fallbackUnitCost: $originFallbackCost,
                    stockBeforeDeduction: $originStockBefore,
                    stockMovement: $outMovement,
                    latestFirst: true,
                );

                $originLineTotal = (float) $fifoOut['total_cost'];
                $effectiveUnitCost = (int) $fifoOut['effective_unit_cost'];
                $totalValue += $originLineTotal;

                $item->update([
                    'unit_cost' => $effectiveUnitCost,
                    'total_cost' => $originLineTotal,
                ]);

                // Tentukan varian target di cabang penerima (mendukung record produk terpisah antar cabang dengan branch_sku sama)
                $destVariantId = (int) ($item->resolved_destination_variant_id ?: $variant->id);
                $destVariant = $destVariantId === (int) $variant->id
                    ? $variant
                    : (\App\Models\ProductVariant::with('product')->find($destVariantId) ?? $variant);

                // Siapkan rincian layer FIFO tujuan sesuai batch asal yang terpotong (urut terbaru -> lebih lama)
                $destSlices = [];
                $remainingToReceive = $qtyReceived;
                $lastSliceCost = $effectiveUnitCost;
                foreach ($fifoOut['allocations'] as $alloc) {
                    if ($remainingToReceive <= 0) {
                        break;
                    }
                    $take = min($remainingToReceive, (int) $alloc['quantity']);
                    if ($take <= 0) {
                        continue;
                    }
                    $lastSliceCost = (int) $alloc['unit_cost'];
                    $destSlices[] = ['quantity' => $take, 'unit_cost' => $lastSliceCost];
                    $remainingToReceive -= $take;
                }
                if ($remainingToReceive > 0) {
                    $destSlices[] = ['quantity' => $remainingToReceive, 'unit_cost' => $lastSliceCost];
                }
                $latestSliceCost = (int) ($destSlices[0]['unit_cost'] ?? $effectiveUnitCost);
                $destLineTotal = (float) array_sum(array_map(fn ($s) => $s['quantity'] * $s['unit_cost'], $destSlices));
                $destEffectiveUnitCost = $qtyReceived > 0 ? (int) round($destLineTotal / $qtyReceived) : $effectiveUnitCost;

                // Tambah ke tujuan (Auto Copy metadata SKU & Nama jika baru, atau catat multi-layer FIFO di cabang penerima)
                $destStock = $destVariant->branchStocks()->firstOrCreate(
                    ['branch_id' => $toBranch->id],
                    [
                        'stock' => 0,
                        'hpp' => $latestSliceCost,
                        'branch_sku' => $originStock->branch_sku ?: $destVariant->sku,
                        'branch_product_name' => $customProductName ?: ($destVariant->product?->name ?: $variant->product?->name),
                    ]
                );

                if (empty($destStock->branch_sku)) {
                    $destStock->branch_sku = $originStock->branch_sku ?: $destVariant->sku;
                }
                if (empty($destStock->branch_product_name)) {
                    $destStock->branch_product_name = $customProductName ?: ($destVariant->product?->name ?: $variant->product?->name);
                }

                $oldDestStock = (int) $destStock->stock;
                $oldDestHpp = (int) $destStock->hpp;
                $existingDestBranchPrice = ProductBranchPrice::where('product_variant_id', $destVariant->id)
                    ->where('branch_id', $toBranch->id)
                    ->first();

                if ($qtyReceived > 0) {
                    $destStock->increment('stock', $qtyReceived);
                }
                $destStock->save();

                if ($qtyReceived > 0) {
                    $inMovement = StockMovement::create([
                        'product_variant_id' => $destVariant->id,
                        'branch_id' => $toBranch->id,
                        'type' => 'in',
                        'quantity' => $qtyReceived,
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'description' => "Transfer Masuk dari {$fromBranch->name} (No: {$transfer->transfer_number})" . ($discrepancyStatus !== 'match' ? " — {$discrepancyNote}" : ''),
                        'unit_cost' => $destEffectiveUnitCost,
                        'hpp' => $latestSliceCost,
                        'total_cost' => $destLineTotal,
                    ]);

                    $receivedAnchor = now();
                    $orderedSlices = array_values(array_reverse($destSlices));
                    foreach ($orderedSlices as $sliceIdx => $slice) {
                        $recordFifo->execute(
                            branchId: (int) $toBranch->id,
                            variantId: (int) $destVariant->id,
                            qty: (int) $slice['quantity'],
                            unitCost: (int) $slice['unit_cost'],
                            sourceType: StockTransfer::class,
                            sourceId: (int) $transfer->id,
                            stockMovementId: (int) $inMovement->id,
                            receivedAt: $receivedAnchor,
                            stockBeforeAdd: $sliceIdx === 0 ? $oldDestStock : null,
                            fallbackExistingHpp: $sliceIdx === 0 ? $oldDestHpp : null,
                            updatePricingTiers: true,
                            notes: "Transfer masuk {$transfer->transfer_number} dari {$fromBranch->name}",
                        );
                    }
                }

                // Ensure destination branch has isolated ProductBranchPrice and synced latest HPP without overwriting existing selling price or cost_price
                $destStock->refresh();
                $sourcePricing = $variant->getBranchPricing($fromBranch->id);
                $resolvedDestHpp = (int) ($latestSliceCost > 0 ? $latestSliceCost : ($destStock->hpp ?: $effectiveUnitCost));
                if ($qtyReceived > 0 && (int) $destStock->hpp !== $resolvedDestHpp) {
                    $destStock->update(['hpp' => $resolvedDestHpp]);
                }

                ProductBranchPrice::updateOrCreate(
                    [
                        'product_variant_id' => $destVariant->id,
                        'branch_id' => $toBranch->id,
                    ],
                    [
                        'price' => $existingDestBranchPrice ? (int) $existingDestBranchPrice->price : $sourcePricing['price'],
                        'cost_price' => $existingDestBranchPrice ? (int) $existingDestBranchPrice->cost_price : $sourcePricing['cost_price'],
                        'hpp' => $resolvedDestHpp,
                        'discount_value' => $existingDestBranchPrice ? (float) $existingDestBranchPrice->discount_value : $sourcePricing['discount_value'],
                        'discount_type' => $existingDestBranchPrice?->discount_type ?: $sourcePricing['discount_type'],
                        'tax_value' => $existingDestBranchPrice ? (float) $existingDestBranchPrice->tax_value : $sourcePricing['tax_value'],
                        'tax_type' => $existingDestBranchPrice?->tax_type ?: $sourcePricing['tax_type'],
                    ]
                );
            }

            // 4. Proses Jurnal Items (Pola Simetris 2 Buku Besar)
            // Resolve counterparty detail accounts when branch uses the inter-branch header hierarchy
            $linkedReceivable = Account::find($fromBranch->interbranch_receivable_account_id);
            $originReceivableAccountId = ($linkedReceivable && ($linkedReceivable->is_header || $linkedReceivable->code === EnsureBranchCoaAccounts::INTERBRANCH_RECEIVABLE_HEADER_CODE))
                ? EnsureBranchCoaAccounts::resolveInterbranchReceivableAccount($fromBranch, $toBranch)->id
                : $fromBranch->interbranch_receivable_account_id;

            $linkedPayable = Account::find($toBranch->interbranch_payable_account_id);
            $destPayableAccountId = ($linkedPayable && ($linkedPayable->is_header || $linkedPayable->code === EnsureBranchCoaAccounts::INTERBRANCH_PAYABLE_HEADER_CODE))
                ? EnsureBranchCoaAccounts::resolveInterbranchPayableAccount($toBranch, $fromBranch)->id
                : $toBranch->interbranch_payable_account_id;

            // --- Sisi Buku Besar Cabang Asal ($fromBranch) ---
            JournalItem::create([
                'journal_entry_id' => $originJournal->id,
                'account_id' => $originReceivableAccountId,
                'notes' => "Piutang Mutasi Antar Cabang - {$toBranch->name} ({$transfer->transfer_number})",
                'debit' => $totalValue,
                'credit' => 0,
            ]);
            JournalItem::create([
                'journal_entry_id' => $originJournal->id,
                'account_id' => $fromBranch->inventory_account_id,
                'notes' => "Persediaan Barang Dagang ({$fromBranch->name}) - Keluar ke {$toBranch->name}",
                'debit' => 0,
                'credit' => $totalValue,
            ]);

            // --- Sisi Buku Besar Cabang Tujuan ($toBranch) ---
            JournalItem::create([
                'journal_entry_id' => $destJournal->id,
                'account_id' => $toBranch->inventory_account_id,
                'notes' => "Persediaan Barang Dagang ({$toBranch->name}) - Masuk dari {$fromBranch->name}",
                'debit' => $totalValue,
                'credit' => 0,
            ]);
            JournalItem::create([
                'journal_entry_id' => $destJournal->id,
                'account_id' => $destPayableAccountId,
                'notes' => "Hutang Mutasi Antar Cabang - {$fromBranch->name} ({$transfer->transfer_number})",
                'debit' => 0,
                'credit' => $totalValue,
            ]);

            // 5. Update Status Transfer
            $transfer->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
                'received_by' => $receivedBy ?? Auth::id(),
                'journal_entry_id' => $originJournal->id,
                'total_qty' => (int) $transfer->items->sum('qty'),
                'total_cost' => $totalValue,
            ]);

            return $transfer;
        });
    }
}
