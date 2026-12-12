<?php

namespace App\Actions\StockTransfer;

use App\Actions\Branch\EnsureBranchCoaAccounts;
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

                // Ambil nilai unit_cost dari item (yang disnapshot waktu transfer dibuat)
                $unitCost = (float) $item->unit_cost;
                $originLineTotal = (float) ($qtySent * $unitCost);
                $destLineTotal = (float) ($qtyReceived * $unitCost);
                $totalValue += $originLineTotal;

                // Pengurangan Stok Cabang Asal (sebesar qty dikirim)
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $fromBranch->id,
                    'type' => 'out',
                    'quantity' => $qtySent,
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'description' => "Transfer Keluar ke {$toBranch->name} (No: {$transfer->transfer_number})",
                    'unit_cost' => $unitCost,
                    'total_cost' => $originLineTotal,
                ]);

                // Tentukan varian target di cabang penerima (mendukung record produk terpisah antar cabang dengan branch_sku sama)
                $destVariantId = (int) ($item->resolved_destination_variant_id ?: $variant->id);
                $destVariant = $destVariantId === (int) $variant->id
                    ? $variant
                    : (\App\Models\ProductVariant::with('product')->find($destVariantId) ?? $variant);

                // Penambahan Stok Cabang Tujuan (sebesar qty diterima fisik)
                if ($qtyReceived > 0) {
                    StockMovement::create([
                        'product_variant_id' => $destVariant->id,
                        'branch_id' => $toBranch->id,
                        'type' => 'in',
                        'quantity' => $qtyReceived,
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'description' => "Transfer Masuk dari {$fromBranch->name} (No: {$transfer->transfer_number})" . ($discrepancyStatus !== 'match' ? " — {$discrepancyNote}" : ''),
                        'unit_cost' => $unitCost,
                        'total_cost' => $destLineTotal,
                    ]);
                }

                // Update saldo qty fisik di ProductBranchStock
                // Kurangi dari asal
                $originStock = $variant->branchStocks()->firstOrCreate(
                    ['branch_id' => $fromBranch->id],
                    [
                        'stock' => 0,
                        'hpp' => (int) $unitCost,
                        'branch_sku' => $variant->sku,
                        'branch_product_name' => $variant->product?->name,
                    ]
                );
                $originStock->decrement('stock', $qtySent);

                // Tambah ke tujuan (Auto Copy metadata SKU & Nama jika baru, atau update varian eksisting cabang penerima)
                $destStock = $destVariant->branchStocks()->firstOrCreate(
                    ['branch_id' => $toBranch->id],
                    [
                        'stock' => 0,
                        'hpp' => (int) $unitCost,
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
                $transferUnitCost = (int) round($unitCost);

                if ($qtyReceived > 0 && $transferUnitCost > 0) {
                    if ($oldDestStock > 0 && $oldDestHpp > 0) {
                        $destStock->hpp = (int) round(
                            (($oldDestStock * $oldDestHpp) + ($qtyReceived * $transferUnitCost))
                            / ($oldDestStock + $qtyReceived)
                        );
                    } else {
                        // Old stock depleted/zero: replace stale HPP with incoming transfer unit cost.
                        $destStock->hpp = $transferUnitCost;
                    }
                } elseif (! $destStock->hpp || $destStock->hpp == 0) {
                    $destStock->hpp = $transferUnitCost;
                }

                if ($qtyReceived > 0) {
                    $destStock->increment('stock', $qtyReceived);
                }
                $destStock->save();

                // Ensure destination branch has isolated ProductBranchPrice and sync updated weighted HPP
                // without overwriting existing destination selling price or cost_price.
                $existingDestBranchPrice = ProductBranchPrice::where('product_variant_id', $destVariant->id)
                    ->where('branch_id', $toBranch->id)
                    ->first();
                $sourcePricing = $variant->getBranchPricing($fromBranch->id);
                $resolvedDestHpp = (int) ($destStock->hpp ?: $transferUnitCost);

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
