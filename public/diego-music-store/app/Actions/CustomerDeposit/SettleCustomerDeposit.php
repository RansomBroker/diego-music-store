<?php

namespace App\Actions\CustomerDeposit;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerDeposit;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\ProductVariant;
use App\Models\ProductBranchStock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SettleCustomerDeposit
{
    /**
     * Execute settlement (Pelunasan) of customer deposit.
     * Moves funds from Penitipan Dana + remaining cash to Sales Revenue (Pendapatan).
     */
    public function execute(CustomerDeposit $deposit, array $data, ?User $user = null): CustomerDeposit
    {
        \App\Helpers\PermissionHelper::enforceActionPermission($user ?: Auth::user(), 'fo.customer_deposits.edit');
        abort_unless((int) $deposit->branch_id === (int) \App\Helpers\BranchHelper::getActiveBranchId(), 403);

        return DB::transaction(function () use ($deposit, $data, $user) {
            if (!$deposit->isPending()) {
                throw new InvalidArgumentException('Hanya deposit berstatus pending yang dapat dilunasi.');
            }

            $user = $user ?: Auth::user();
            $userId = $user?->id;
            $customer = $deposit->customer;

            $settlementAccountId = $data['settlement_account_id'] ?? $deposit->account_id;
            $settlementMethod = $data['settlement_payment_method'] ?? 'Tunai';
            $settlementRef = $data['settlement_reference'] ?? null;
            $settlementNotes = $data['settlement_notes'] ?? null;
            $settledAt = now();

            $depositAmount = floatval($deposit->deposit_amount);
            $remainingAmount = floatval($deposit->remaining_amount);
            $totalAmount = floatval($deposit->total_amount);

            // 1. Resolve Accounts strictly for the deposit's branch
            // Penitipan Dana (Liability)
            $penitipanDanaAcc = \App\Helpers\AccountHelper::findByCode('211601004', $deposit->branch_id)
                ?: Account::firstOrCreate(
                    ['code' => '211601004', 'branch_id' => $deposit->branch_id],
                    [
                        'name' => 'HUTANG PENITIPAN DANA PELANGGAN',
                        'classification' => 'liability',
                        'account_subtype' => 'other_payable',
                        'normal_balance' => 'credit',
                        'is_header' => false,
                        'is_active' => true,
                    ]
                );

            // Pendapatan Penjualan (Revenue / Pemasukan) mapped to deposit's branch
            $salesAcc = null;
            if ($deposit->product && $deposit->product->sales_account_id) {
                $mappedSalesAccId = \App\Helpers\AccountHelper::resolveAccountForBranch($deposit->product->sales_account_id, $deposit->branch_id);
                $salesAcc = $mappedSalesAccId ? Account::find($mappedSalesAccId) : null;
            }
            if (!$salesAcc) {
                $salesAcc = \App\Helpers\AccountHelper::findByCode('411101001', $deposit->branch_id)
                    ?: Account::firstOrCreate(
                        ['code' => '411101001', 'branch_id' => $deposit->branch_id],
                        [
                            'name' => 'PENJUALAN',
                            'classification' => 'revenue',
                            'account_subtype' => 'sales',
                            'normal_balance' => 'credit',
                            'is_header' => false,
                            'is_active' => true,
                        ]
                    );
            }

            // Kas / Bank for remaining payment
            $cashAcc = null;
            if ($remainingAmount > 0) {
                if ($settlementAccountId) {
                    $cashAcc = Account::find($settlementAccountId);
                }
                if (!$cashAcc) {
                    $cashAcc = Account::where('classification', 'asset')
                        ->where('is_header', false)
                        ->when($deposit->branch_id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $deposit->branch_id)->orWhereNull('branch_id')))
                        ->where(function ($q) {
                            $q->where('code', '111101001')->orWhere('code', '1-1000')->orWhere('name', 'like', '%kas%');
                        })
                        ->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$deposit->branch_id])
                        ->first();
                }
            }

            // 2. Create Settlement Journal Entry
            $journalNo = JournalEntry::resolveBranchPrefix($deposit->branch_id ? (int) $deposit->branch_id : null) . '-DEP-SETTLE-' . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            $journalEntry = JournalEntry::create([
                'branch_id' => $deposit->branch_id,
                'entry_no' => $journalNo,
                'date' => now()->toDateString(),
                'description' => "Pelunasan Pesanan/Deposit {$deposit->deposit_number} - Pelanggan: {$deposit->display_customer_name} ({$deposit->product_name})",
                'reference_type' => 'CustomerDepositSettlement',
                'reference_id' => $deposit->id,
                'status' => 'posted',
                'created_by' => $userId ?: 1,
                'posted_at' => now(),
                'posted_by' => $userId ?: 1,
            ]);

            // 2a. Debit: Penitipan Dana (sebesar deposit awal yang dititipkan)
            if ($depositAmount > 0) {
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $penitipanDanaAcc->id,
                    'debit' => $depositAmount,
                    'credit' => 0,
                    'notes' => "Pemindahan Titipan Dana ke Pendapatan - {$deposit->deposit_number}",
                ]);
            }

            // 2b. Debit: Kas/Bank Pelunasan (sebesar sisa harga yang baru dibayarkan)
            if ($remainingAmount > 0 && $cashAcc) {
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $cashAcc->id,
                    'debit' => $remainingAmount,
                    'credit' => 0,
                    'notes' => "Penerimaan Sisa Pelunasan {$deposit->deposit_number} ({$settlementMethod})",
                ]);
            }

            // 2c. Kredit: Pendapatan Penjualan (sebesar total harga pesanan)
            JournalItem::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $salesAcc->id,
                'debit' => 0,
                'credit' => $totalAmount,
                'notes' => "Pendapatan Penjualan Pelunasan Pesanan {$deposit->deposit_number}",
            ]);

            // 2d. Inventory deduction and COGS Journal (if physical goods are sold/handed over)
            $variant = null;
            if ($deposit->product_variant_id) {
                $variant = ProductVariant::with('product')->find($deposit->product_variant_id);
            }

            if ($variant && ($variant->product?->isPhysical() ?? true)) {
                $qty = max(1, intval($deposit->qty));
                $branchStock = ProductBranchStock::firstOrCreate([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $deposit->branch_id,
                ], [
                    'stock' => 0,
                    'hpp' => $variant->hppForBranch($deposit->branch_id) ?: ($variant->cost_price ?: 0),
                ]);

                $stockBefore = (int) $branchStock->stock;
                $fallbackHpp = (int) ($branchStock->hpp ?: ($variant->hppForBranch($deposit->branch_id) ?: ($variant->cost_price ?: 0)));

                // Deduct stock
                $branchStock->decrement('stock', $qty);

                // Create Stock Movement OUT & consume oldest FIFO layers
                $movement = StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $deposit->branch_id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'original_quantity' => $qty,
                    'unit_cost' => $fallbackHpp,
                    'hpp' => $fallbackHpp,
                    'reference_type' => 'CustomerDepositSettlement',
                    'reference_id' => $deposit->id,
                ]);

                $fifo = app(ConsumeFifoLayers::class)->execute(
                    branchId: (int) $deposit->branch_id,
                    variantId: (int) $variant->id,
                    qty: $qty,
                    fallbackUnitCost: $fallbackHpp,
                    stockBeforeDeduction: $stockBefore,
                    stockMovement: $movement,
                );

                $totalHpp = (float) $fifo['total_cost'];

                if ($totalHpp > 0) {
                    $cogsAccId = \App\Helpers\AccountHelper::resolveAccountForBranch($variant->product?->cogs_account_id, $deposit->branch_id)
                        ?: \App\Helpers\AccountHelper::resolveAccountId('511501001', 'HARGA POKOK PENJUALAN', 'Expense', $deposit->branch_id);
                    $inventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($deposit->branch_id);

                    // Debit: COGS / HPP
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $cogsAccId,
                        'debit' => $totalHpp,
                        'credit' => 0,
                        'notes' => "HPP Penyerahan Barang Deposit {$deposit->deposit_number} ({$variant->product?->name})",
                    ]);

                    // Credit: Persediaan Barang Dagang
                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $inventoryAccId,
                        'debit' => 0,
                        'credit' => $totalHpp,
                        'notes' => "Pengurangan Persediaan Penyerahan Barang Deposit {$deposit->deposit_number}",
                    ]);
                }
            }

            // 3. Update Deposit Status
            $deposit->update([
                'status' => 'settled',
                'settled_at' => $settledAt,
                'settled_by' => $userId ?: 1,
                'settlement_account_id' => $cashAcc?->id ?: $settlementAccountId,
                'settlement_payment_method' => $settlementMethod,
                'settlement_reference' => $settlementRef,
                'settlement_notes' => $settlementNotes,
                'settlement_journal_entry_id' => $journalEntry->id,
            ]);

            // 4. Decrement Customer deposit balance since it's now utilized
            if ($customer && $depositAmount > 0 && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'deposit_balance')) {
                $customer->decrement('deposit_balance', min($customer->deposit_balance, $depositAmount));
            }

            return $deposit;
        });
    }
}
