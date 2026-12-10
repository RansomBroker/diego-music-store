<?php

namespace App\Actions\SupplierPayment;

use App\Models\SupplierPayment;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class ProcessSupplierPaymentComplete
{
    /**
     * Execute the transition to complete/post a Supplier Payment.
     * Updates supplier outstanding debt and records the journal entry.
     *
     * @param  SupplierPayment  $payment
     * @return void
     */
    public function execute(SupplierPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            // Guard clause: status must be draft
            if ($payment->status !== 'draft') {
                throw new InvalidArgumentException('Hanya pelunasan hutang dengan status draft yang dapat diposting.');
            }

            // Sum up total paid from items to verify it matches total_amount
            $payment->loadMissing('items.purchaseTransaction');
            $totalPaid = (int) $payment->items->sum('amount_paid');
            if ($totalPaid <= 0) {
                throw new InvalidArgumentException('Total pelunasan harus lebih besar dari 0.');
            }

            $consignmentPaid = 0;
            $tradePayablePaid = 0;
            $shippingAdjustmentNet = 0;

            foreach ($payment->items as $item) {
                $paidAmount = (int) $item->amount_paid;
                if ($paidAmount <= 0) {
                    continue;
                }

                $settledAmount = $item->settledPayableAmount();
                if ($item->isShipping()) {
                    $tradePayablePaid += $settledAmount;
                    $shippingAdjustmentNet += (int) ($item->adjustment_amount ?? 0);
                } elseif ($item->purchaseTransaction?->isConsignment()) {
                    $consignmentPaid += $settledAmount;
                } else {
                    $tradePayablePaid += $settledAmount;
                }
            }

            $totalSettledPayable = $tradePayablePaid + $consignmentPaid;

            // 1. Generate Journal Number using the payment's branch prefix
            $paymentBranchId = $payment->branch_id ? (int) $payment->branch_id : null;
            $journalNo = JournalEntry::generateEntryNo($paymentBranchId);

            // 2. Decrement supplier outstanding debt by settled principal payable (never goes negative on shipping overage)
            $supplier = $payment->supplier;
            if ($totalSettledPayable > 0 && $supplier) {
                $supplier->decrement('outstanding_debt', $totalSettledPayable);
            }

            // 3. Update status to posted
            $payment->update([
                'status' => 'posted',
                'posted_at' => now(),
                'journal_no' => $journalNo,
                'total_amount' => $totalPaid, // Sync total_amount in header
            ]);

            // 4. Create automatic journal entry
            $journalEntry = JournalEntry::create([
                'branch_id' => $payment->branch_id,
                'entry_no' => $journalNo,
                'date' => $payment->payment_date,
                'description' => "Pelunasan Hutang otomatis ke {$supplier->name}: No. Pembayaran {$payment->payment_no}",
                'reference_type' => 'SupplierPayment',
                'reference_id' => $payment->id,
                'status' => 'posted',
                'created_by' => Auth::id() ?? $payment->created_by,
                'posted_at' => now(),
                'posted_by' => Auth::id() ?? $payment->created_by,
            ]);

            $payment->update(['journal_entry_id' => $journalEntry->id]);

            // Resolve Account Helper strictly for the payment's branch
            $resolveAccount = function($code, $defaultName = 'Default Account', $classification = 'liability') use ($paymentBranchId) {
                return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $paymentBranchId);
            };

            $cashBankAccountId = $payment->account_id; // Cash/Bank account chosen in the payment form

            // Debit: Hutang Dagang / Hutang Lain-Lain / Hutang Ongkir (reducing payable)
            if ($tradePayablePaid > 0) {
                $payableCode = $supplier->resolvePayableAccountCode();
                $payableName = $supplier->resolvePayableAccountName();
                $apAccountId = \App\Helpers\AccountHelper::resolveAccountId(
                    $payableCode,
                    $payableName,
                    'liability',
                    $payment->branch_id ? (int) $payment->branch_id : null
                );
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $apAccountId,
                    'debit' => $tradePayablePaid,
                    'credit' => 0,
                    'notes' => "Pelunasan {$payableName} ke {$supplier->name}",
                ]);
            }

            // Debit: Hutang Konsinyasi (reducing consignment payable)
            if ($consignmentPaid > 0) {
                $consignmentAccountId = $resolveAccount('211101002', 'HUTANG KONSINYASI', 'liability');
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $consignmentAccountId,
                    'debit' => $consignmentPaid,
                    'credit' => 0,
                    'notes' => "Pelunasan Hutang Konsinyasi ke {$supplier->name}",
                ]);
            }

            // Selisih Estimasi Ongkir vs Tagihan Aktual Ekspedisi -> 511201001 BIAYA ANGKUT PEMBELIAN
            if ($shippingAdjustmentNet !== 0) {
                $freightAdjAccId = \App\Helpers\AccountHelper::resolveAccountId(
                    '511201001',
                    'BIAYA ANGKUT PEMBELIAN',
                    'cost',
                    $paymentBranchId
                );
                if ($shippingAdjustmentNet > 0) {
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $freightAdjAccId,
                        'debit' => $shippingAdjustmentNet,
                        'credit' => 0,
                        'notes' => "Selisih Tambah Ongkir Ekspedisi ({$supplier->name})",
                    ]);
                } else {
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $freightAdjAccId,
                        'debit' => 0,
                        'credit' => abs($shippingAdjustmentNet),
                        'notes' => "Selisih Kurang Ongkir Ekspedisi ({$supplier->name})",
                    ]);
                }
            }

            // Credit: Kas/Bank (reducing asset by actual cash paid)
            JournalItem::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $cashBankAccountId,
                'debit' => 0,
                'credit' => $totalPaid,
                'notes' => "Pengeluaran Kas/Bank via {$payment->payment_method}",
            ]);
        });
    }
}
