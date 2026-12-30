<?php

namespace App\Actions\Sales;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\RestoreFifoAllocations;
use App\Actions\Loyalty\ApplySaleLoyaltyPoints;
use App\Actions\Loyalty\RevertSaleLoyaltyPoints;
use App\Actions\Loyalty\ValidateAndPrepareRedemption;
use App\Helpers\CashRoundingHelper;
use App\Models\Account;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\OperationalType;
use App\Models\PricingTier;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class UpdatePOSSale
{
    /**
     * Execute the POS Update Checkout process.
     *
     * @param  Sale   $sale
     * @param  array  $data
     * @return Sale
     */
    public function execute(Sale $sale, array $data): Sale
    {
        \App\Helpers\PermissionHelper::enforceActionPermission(Auth::user(), 'fo.pos.edit_sale');
        abort_unless(Auth::check(), 403);
        if (\App\Helpers\PosOtpHelper::requiresOtp(Auth::user())) {
            abort_unless(
                \App\Helpers\PosOtpHelper::hasValidEditSaleSession((int) $sale->id, Auth::user()),
                403,
                'Otorisasi OTP dari Owner diperlukan untuk mengubah transaksi ini.'
            );
        }
        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        abort_unless(in_array((int) $sale->branch_id, $allowedBranchIds, true), 403);

        $updatedSale = DB::transaction(function () use ($sale, $data) {
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new \Exception('Keranjang belanja kosong.');
            }

            $branchId = $sale->branch_id; // Keep branch unchanged
            $salesRepId = $data['sales_rep_id'] ?? $sale->sales_rep_id;
            $customerId = $data['customer_id'] ?? null;
            $paymentMethod = $data['payment_method'] ?? 'cash';
            
            $subtotal = 0;
            $discountAmount = intval($data['discount_amount'] ?? 0);
            $taxAmount = intval($data['tax_amount'] ?? 0);

            // 1. Revert Old Stock Mutations
            foreach ($sale->items as $item) {
                $variant = $item->variant;
                if ($variant && $variant->product->isPhysical()) {
                    $branchStock = ProductBranchStock::where('product_variant_id', $variant->id)
                        ->where('branch_id', $branchId)
                        ->first();
                    if ($branchStock) {
                        $branchStock->update([
                            'stock' => $branchStock->stock + $item->quantity,
                        ]);
                    }
                }
            }

            // 2. Restore FIFO allocations & Delete Old Stock Movements
            $oldMovements = StockMovement::where('reference_type', 'POS')
                ->where('reference_id', $sale->id)
                ->get();
            if ($oldMovements->isNotEmpty()) {
                app(RestoreFifoAllocations::class)->execute($oldMovements);
                StockMovement::whereIn('id', $oldMovements->pluck('id'))->delete();
            }

            // 3. Delete Old Journal Entries & Items
            $oldJournalEntries = JournalEntry::where('reference_type', 'Sales')
                ->where('reference_id', $sale->id)
                ->get();
            foreach ($oldJournalEntries as $je) {
                $je->items()->delete();
                $je->delete();
            }

            // 4. Delete Old Sale Items & Payments
            $sale->items()->delete();
            $sale->payments()->delete();

            // 4b. Reverse old loyalty points before recalculating
            app(RevertSaleLoyaltyPoints::class)->execute($sale, \App\Models\LoyaltyPointTransaction::TYPE_SALE_EDIT_REVERSAL);

            // 5. Pre-calculate new subtotal & operational classification
            $processedItems = [];
            $itemTierIds = [];
            $operationalCount = 0;
            foreach ($items as $item) {
                $variant = ProductVariant::findOrFail($item['variant_id']);
                $qty = intval($item['qty'] ?? 1);
                $unitPrice = intval($item['price'] ?? $variant->priceForBranch($branchId));
                $gross = $unitPrice * $qty;

                $rawOpType = isset($item['operational_type']) ? trim((string) $item['operational_type']) : '';
                $opType = $rawOpType !== '' ? $rawOpType : null;
                $opAccountId = null;
                $opTypeName = null;
                if ($opType !== null) {
                    $opTypeModel = OperationalType::resolveByCodeForBranch($opType, $branchId);
                    if (! $opTypeModel || ! $opTypeModel->is_active) {
                        throw new \InvalidArgumentException("Jenis operasional '{$opType}' tidak valid atau nonaktif untuk cabang ini.");
                    }
                    $opAccount = $opTypeModel->account_id
                        ? Account::query()->where('branch_id', $branchId)->where('is_header', false)->find($opTypeModel->account_id)
                        : null;
                    if (! $opAccount) {
                        throw new \InvalidArgumentException("Jenis operasional '{$opTypeModel->name}' belum memiliki akun COA yang valid untuk cabang ini. Silakan atur akun COA di Master Jenis Operasional.");
                    }
                    $opAccountId = (int) $opAccount->id;
                    $opTypeName = (string) $opTypeModel->name;
                }

                if ($opType !== null) {
                    $operationalCount++;
                    $itemDiscount = $gross;
                    $itemTotal = 0;
                } else {
                    $itemDiscount = intval($item['discount_amount'] ?? 0);
                    $itemTotal = $gross - $itemDiscount;
                    $subtotal += $itemTotal;
                }

                $itemTierId = (!empty($item['pricing_tier_id']) && is_numeric($item['pricing_tier_id']))
                    ? (PricingTier::resolveIdForBranch((int) $item['pricing_tier_id'], $branchId) ?? (int) $item['pricing_tier_id'])
                    : null;
                if ($itemTierId) {
                    $itemTierIds[] = $itemTierId;
                }

                $processedItems[] = [
                    'variant' => $variant,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $itemDiscount,
                    'total_price' => $itemTotal,
                    'notes' => $item['notes'] ?? null,
                    'operational_type' => $opType,
                    'operational_account_id' => $opAccountId,
                    'operational_type_name' => $opTypeName,
                    'sales_rep_id' => $item['sales_rep_id'] ?? null,
                    'technician_id' => !empty($item['technician_id']) ? (int) $item['technician_id'] : null,
                    'pricing_tier_id' => $itemTierId,
                ];
            }

            $isOperationalOnly = $operationalCount > 0 && $operationalCount === count($processedItems);
            $requestedRedeemPoints = intval($data['loyalty_points_redeemed'] ?? 0);
            $loyaltyPointsRedeemed = 0;
            $loyaltyDiscountAmount = 0;
            $roundingAmount = 0;
            $preRoundingGrandTotal = 0;
            $paymentsPayload = is_array($data['payments'] ?? null) ? $data['payments'] : [];

            if ($isOperationalOnly) {
                $discountAmount = 0;
                $taxAmount = 0;
                $subtotal = 0;
                $grandTotal = 0;
                $paymentMethod = 'Operasional';
            } else {
                if ($requestedRedeemPoints > 0) {
                    $redemption = app(ValidateAndPrepareRedemption::class)->execute(
                        branchId: $branchId,
                        customerId: $customerId ? (int) $customerId : null,
                        requestedPoints: $requestedRedeemPoints,
                        subtotalAfterRegularDiscount: max(0, $subtotal - $discountAmount),
                    );
                    $loyaltyPointsRedeemed = (int) $redemption['points_redeemed'];
                    $loyaltyDiscountAmount = (int) $redemption['discount_amount'];
                }

                $preRoundingGrandTotal = max(0, $subtotal - $discountAmount - $loyaltyDiscountAmount + $taxAmount);

                if (CashRoundingHelper::isPureCashPaymentsPayload($paymentsPayload, (string) $paymentMethod)) {
                    if (array_key_exists('rounding_direction', $data)) {
                        $roundingDirection = CashRoundingHelper::normalizeDirection($data['rounding_direction']);
                        $roundingUnit = CashRoundingHelper::normalizeUnit(isset($data['rounding_unit']) ? (int) $data['rounding_unit'] : CashRoundingHelper::DEFAULT_UNIT);
                        $roundingAmount = CashRoundingHelper::calculate($preRoundingGrandTotal, $roundingDirection, $roundingUnit);
                    } elseif (array_key_exists('rounding_amount', $data)) {
                        $rawRounding = intval($data['rounding_amount']);
                        $roundingAmount = ($preRoundingGrandTotal + $rawRounding) < 0 ? -$preRoundingGrandTotal : $rawRounding;
                    }
                }

                $grandTotal = max(0, $preRoundingGrandTotal + $roundingAmount);
            }

            $salePricingTierId = (!empty($data['pricing_tier_id']) && is_numeric($data['pricing_tier_id']))
                ? (PricingTier::resolveIdForBranch((int) $data['pricing_tier_id'], $branchId) ?? (int) $data['pricing_tier_id'])
                : null;
            if ($salePricingTierId === null && $itemTierIds !== []) {
                $censoredInBranch = PricingTier::getCachedForBranch($branchId)
                    ->where('censor_prices', true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $matchedCensored = array_values(array_intersect($itemTierIds, $censoredInBranch));
                $salePricingTierId = $matchedCensored[0] ?? $itemTierIds[0];
            }
            if ($salePricingTierId === null && $customerId) {
                $custTierId = Customer::query()->whereKey($customerId)->value('pricing_tier_id');
                if ($custTierId) {
                    $salePricingTierId = PricingTier::resolveIdForBranch((int) $custTierId, $branchId) ?? (int) $custTierId;
                }
            }

            $isPiutang = ! $isOperationalOnly && (str_contains(strtolower($paymentMethod), 'piutang') || strtolower($paymentMethod) === 'credit');
            $creditAmount = 0;
            if (! $isOperationalOnly && ! empty($data['payments'])) {
                foreach ($data['payments'] as $pay) {
                    if (strtolower($pay['method']) === 'credit' || str_contains(strtolower($pay['method']), 'piutang')) {
                        $creditAmount += floatval($pay['amount']);
                    }
                }
            }
            if ($isPiutang && $creditAmount <= 0) {
                $creditAmount = $grandTotal;
            }

            $saleStatus = (! $isOperationalOnly && ($isPiutang || $creditAmount > 0)) ? 'pending' : 'completed';

            // 6. Update Sale Header (keep invoice number unchanged)
            $defaultPaid = $isOperationalOnly ? 0 : ($isPiutang ? max(0, $grandTotal - (int) $creditAmount) : $grandTotal);
            $sale->update([
                'customer_id' => $customerId,
                'sales_rep_id' => $salesRepId,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'loyalty_points_redeemed' => $loyaltyPointsRedeemed,
                'loyalty_discount_amount' => $loyaltyDiscountAmount,
                'tax_amount' => $taxAmount,
                'rounding_amount' => $roundingAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $isOperationalOnly ? 0 : intval($data['paid_amount'] ?? $defaultPaid),
                'change_amount' => $isOperationalOnly ? 0 : max(0, intval($data['change_amount'] ?? 0)),
                'payment_method' => $paymentMethod,
                'status' => $saleStatus,
                'is_operational_only' => $isOperationalOnly,
                'operational_purpose' => $isOperationalOnly ? (filled($data['operational_purpose'] ?? null) ? trim((string) $data['operational_purpose']) : null) : null,
                'operational_recipient' => $isOperationalOnly ? (filled($data['operational_recipient'] ?? null) ? trim((string) $data['operational_recipient']) : null) : null,
                'sale_category' => $data['sale_category'] ?? 'Store',
                'pricing_tier_id' => $salePricingTierId,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! $isOperationalOnly) {
                app(ApplySaleLoyaltyPoints::class)->execute($sale, $loyaltyPointsRedeemed, $loyaltyDiscountAmount);
            } else {
                $sale->update([
                    'loyalty_points_earned' => 0,
                    'loyalty_points_redeemed' => 0,
                    'loyalty_discount_amount' => 0,
                    'loyalty_points_balance_after' => null,
                ]);
            }

            if ($creditAmount > 0 && $customerId) {
                try {
                    $customer = \App\Models\Customer::find($customerId);
                    if ($customer && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'outstanding_debt')) {
                        $customer->increment('outstanding_debt', $creditAmount);
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning('Could not update outstanding_debt: ' . $e->getMessage());
                }
            }

            // 7. Create New Sale Items and handle Stock Deduction & FIFO Movement
            $salesCOGS = 0;
            $operationalCOGS = 0;
            $operationalCogsByAccount = [];
            $consumeFifo = app(ConsumeFifoLayers::class);
            foreach ($processedItems as $pi) {
                $variant = $pi['variant'];
                $qty = $pi['qty'];

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $qty,
                    'unit_price' => $pi['unit_price'],
                    'discount_amount' => $pi['discount_amount'],
                    'total_price' => $pi['total_price'],
                    'notes' => $pi['notes'],
                    'operational_type' => $pi['operational_type'] ?? null,
                    'sales_rep_id' => $pi['sales_rep_id'],
                    'technician_id' => $pi['technician_id'] ?? null,
                    'pricing_tier_id' => $pi['pricing_tier_id'] ?? $salePricingTierId,
                ]);

                // Check and handle physical inventory deductions
                if ($variant->product->isPhysical()) {
                    $branchStock = ProductBranchStock::firstOrCreate([
                        'product_variant_id' => $variant->id,
                        'branch_id' => $branchId,
                    ], [
                        'stock' => 0,
                        'hpp' => $variant->hppForBranch($branchId) ?: $variant->cost_price ?: 0,
                    ]);

                    $stockBefore = (int) $branchStock->stock;
                    if ($stockBefore < $qty) {
                        throw new \Exception("Stok barang {$variant->product->name} ({$variant->name}) tidak mencukupi. Sisa stok: {$branchStock->stock}.");
                    }

                    // Deduct stock
                    $branchStock->update([
                        'stock' => $stockBefore - $qty,
                    ]);

                    $fallbackHpp = (int) ($branchStock->hpp ?: $variant->hppForBranch($branchId) ?: $variant->cost_price ?: 0);

                    // Log Stock Movement & consume oldest FIFO layers
                    $movement = StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'branch_id' => $branchId,
                        'type' => 'out',
                        'quantity' => $qty,
                        'unit_cost' => $fallbackHpp,
                        'hpp' => $fallbackHpp,
                        'reference_type' => 'POS',
                        'reference_id' => $sale->id,
                    ]);

                    $fifo = $consumeFifo->execute(
                        branchId: (int) $branchId,
                        variantId: (int) $variant->id,
                        qty: (int) $qty,
                        fallbackUnitCost: $fallbackHpp,
                        stockBeforeDeduction: $stockBefore,
                        stockMovement: $movement,
                    );

                    $saleItem->update([
                        'unit_hpp' => $fifo['effective_unit_cost'],
                        'cogs_total' => $fifo['total_cost'],
                    ]);

                    if (! empty($pi['operational_type'])) {
                        $operationalCOGS += $fifo['total_cost'];
                        $opAccKey = (int) $pi['operational_account_id'];
                        if (! isset($operationalCogsByAccount[$opAccKey])) {
                            $operationalCogsByAccount[$opAccKey] = ['amount' => 0, 'labels' => []];
                        }
                        $operationalCogsByAccount[$opAccKey]['amount'] += $fifo['total_cost'];
                        if (! empty($pi['operational_type_name'])) {
                            $operationalCogsByAccount[$opAccKey]['labels'][] = $pi['operational_type_name'];
                        }
                    } else {
                        $salesCOGS += $fifo['total_cost'];
                    }
                }
            }

            // 8. Automatic Journal Entry Creation
            $shouldCreateJournal = ! $isOperationalOnly || $operationalCOGS > 0;
            if ($shouldCreateJournal) {
                $journalNo = JournalEntry::resolveBranchPrefix($branchId ? (int) $branchId : null) . ($isOperationalOnly ? '-OPS-' : '-POS-') . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                $journalEntry = JournalEntry::create([
                    'branch_id' => $branchId,
                    'entry_no' => $journalNo,
                    'date' => $data['invoice_date'] ?? now()->toDateString(),
                    'description' => $isOperationalOnly
                        ? "Pengeluaran Stok Operasional POS (Update): No. {$sale->invoice_number}"
                        : "Penjualan Kasir POS (Update): No. Invoice {$sale->invoice_number}",
                    'reference_type' => 'Sales',
                    'reference_id' => $sale->id,
                    'status' => 'posted',
                    'created_by' => Auth::id(),
                    'posted_at' => now(),
                    'posted_by' => Auth::id(),
                ]);

                // Resolve Account Helper strictly scoped to the sale's branch
                $resolveAccount = function ($code, $defaultName, $classification) use ($branchId) {
                    return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $branchId);
                };

                if (! $isOperationalOnly) {
                    // 8a. Debit: Receivables or Bank or Cash (supporting Split Payment)
                    $payments = $data['payments'] ?? [
                        ['method' => $paymentMethod, 'amount' => $grandTotal, 'ref' => null]
                    ];

                    foreach ($payments as $pay) {
                        $payMethod = $pay['method'];
                        $payAmount = intval($pay['amount']);
                        $payRef = $pay['ref'] ?? null;

                        if ($payAmount <= 0) {
                            continue;
                        }

                        $dbMethod = \App\Models\PaymentMethod::resolveForCheckout($payMethod, $pay['sub_method'] ?? null);
                        if ($dbMethod) {
                            $debitAccId = \App\Helpers\AccountHelper::resolveAccountForBranch($dbMethod->getEffectiveAccountId(), $branchId)
                                ?: $resolveAccount('111101001', 'KAS', 'Asset');
                            $methodName = $dbMethod->formatCheckoutLabel($payRef);
                        } else {
                            if ($payMethod === 'credit') {
                                $debitAccId = $resolveAccount('111301001', 'PIUTANG DAGANG', 'Asset');
                                $methodName = 'Piutang';
                            } elseif ($payMethod === 'debit') {
                                $debitAccId = $resolveAccount('111201001', 'BANK BCA', 'Asset');
                                $methodName = 'Debit BCA' . ($payRef ? " (Ref: {$payRef})" : '');
                            } else {
                                $debitAccId = $resolveAccount('111101001', 'KAS', 'Asset');
                                $methodName = 'Tunai';
                            }
                        }

                        \App\Models\SalePayment::create([
                            'sale_id' => $sale->id,
                            'payment_method_id' => $dbMethod?->id,
                            'amount' => $payAmount,
                            'reference' => $payRef,
                        ]);

                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $debitAccId,
                            'debit' => $payAmount,
                            'credit' => 0,
                            'notes' => "Penerimaan POS - {$methodName}",
                        ]);
                    }

                    // 8b. Debit: Sales Discount (Loyalty) & Round Down Expense; Credit: Sales Revenue, Output VAT & Round Up Income
                    if ($loyaltyDiscountAmount > 0) {
                        $salesDiscountAccId = $resolveAccount('411301001', 'POTONGAN PENJUALAN', 'Revenue');
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $salesDiscountAccId,
                            'debit' => $loyaltyDiscountAmount,
                            'credit' => 0,
                            'notes' => "Potongan Penjualan (Tukar {$loyaltyPointsRedeemed} Poin Loyalti) - {$sale->invoice_number}",
                        ]);
                    }

                    if ($roundingAmount < 0) {
                        $roundingExpenseAccId = $resolveAccount('631101005', 'Selisih Pembayaran', 'Expense');
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $roundingExpenseAccId,
                            'debit' => abs($roundingAmount),
                            'credit' => 0,
                            'notes' => "Pembulatan Cash (Round Down) - {$sale->invoice_number}",
                        ]);
                    } elseif ($roundingAmount > 0) {
                        $roundingIncomeAccId = $resolveAccount('631101002', 'PENDAPATAN LAIN LAIN', 'Revenue');
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $roundingIncomeAccId,
                            'debit' => 0,
                            'credit' => $roundingAmount,
                            'notes' => "Pembulatan Cash (Round Up) - {$sale->invoice_number}",
                        ]);
                    }

                    $salesAccId = $resolveAccount('411101001', 'PENJUALAN', 'Revenue');
                    $netSales = max(0, $preRoundingGrandTotal - $taxAmount) + $loyaltyDiscountAmount;

                    if ($netSales > 0) {
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $salesAccId,
                            'debit' => 0,
                            'credit' => $netSales,
                            'notes' => "Pendapatan Penjualan POS",
                        ]);
                    }

                    if ($taxAmount > 0) {
                        $taxAccId = $resolveAccount('211201001', 'HUTANG PPN (PPN KELUARAN)', 'Liability');
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => $taxAccId,
                            'debit' => 0,
                            'credit' => $taxAmount,
                            'notes' => "PPN Keluaran POS",
                        ]);
                    }
                }

                $inventoryAccId = ($salesCOGS > 0 || $operationalCOGS > 0)
                    ? \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($branchId)
                    : null;

                // 8c. COGS Journal (regular sales items only)
                if ($salesCOGS > 0 && $inventoryAccId) {
                    $cogsAccId = $resolveAccount('511501001', 'HARGA POKOK PENJUALAN', 'Expense');

                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $cogsAccId,
                        'debit' => $salesCOGS,
                        'credit' => 0,
                        'notes' => "HPP Penjualan POS",
                    ]);

                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $inventoryAccId,
                        'debit' => 0,
                        'credit' => $salesCOGS,
                        'notes' => "Pengurangan Persediaan POS",
                    ]);
                }

                // 8d. Operational Stock Expense Journal (per operational type COA, NEVER booked into HPP / no fallback)
                if ($operationalCOGS > 0 && $inventoryAccId) {
                    foreach ($operationalCogsByAccount as $opExpenseAccId => $entry) {
                        $entryAmount = (int) ($entry['amount'] ?? 0);
                        if ($entryAmount <= 0) {
                            continue;
                        }
                        $labelText = implode(', ', array_unique($entry['labels'] ?? []));
                        JournalItem::create([
                            'journal_entry_id' => $journalEntry->id,
                            'account_id' => (int) $opExpenseAccId,
                            'debit' => $entryAmount,
                            'credit' => 0,
                            'notes' => $labelText !== ''
                                ? "Beban Operasional Stok ({$labelText})"
                                : "Beban Operasional Stok (Non-Penjualan)",
                        ]);
                    }

                    JournalItem::create([
                        'journal_entry_id' => $journalEntry->id,
                        'account_id' => $inventoryAccId,
                        'debit' => 0,
                        'credit' => $operationalCOGS,
                        'notes' => "Pengurangan Persediaan Operasional POS",
                    ]);
                }
            }

            // Calculate and update Sales Commission (Fail-safe; skip pure operational)
            if (! $isOperationalOnly && $sale->sales_rep_id) {
                try {
                    $salesRepUser = \App\Models\User::find($sale->sales_rep_id);
                    $employee = $salesRepUser?->employee ?: ($salesRepUser ? \App\Models\Employee::where('user_id', $salesRepUser->id)->first() : null);
                    if ($employee) {
                        app(\App\Actions\Commission\CalculateSaleCommission::class)->execute($sale, $employee);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Gagal memperbarui komisi penjualan transaksi #{$sale->id}: " . $e->getMessage());
                }
            }

            return $sale;
        });

        \App\Helpers\PosOtpHelper::consumeEditSaleSession((int) $sale->id);

        return $updatedSale;
    }
}
