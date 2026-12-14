<?php

namespace App\Actions\Sales;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Models\Account;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\PricingTier;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesQuotation;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CreatePOSSale
{
    /**
     * Execute the POS Checkout process.
     *
     * @param  array  $data
     * @return Sale
     */
    public function execute(array $data): Sale
    {
        \App\Helpers\PermissionHelper::enforceActionPermission(Auth::user(), 'fo.pos.checkout');
        abort_unless(Auth::check(), 403);
        $allowedBranchIds = \App\Helpers\BranchHelper::getAllowedBranchesQuery()
            ->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $branchId = (int) ($data['branch_id'] ?? 0);
        abort_unless(in_array($branchId, $allowedBranchIds, true), 403);
        if (!empty($data['cash_session_id'])) {
            abort_unless(CashSession::query()->whereKey($data['cash_session_id'])
                ->where('branch_id', $branchId)->where('status', 'open')->exists(), 403);
        }

        return DB::transaction(function () use ($data, $branchId) {
            $items = $data['items'] ?? [];
            if (empty($items)) {
                throw new \Exception('Keranjang belanja kosong.');
            }

            // Branch was validated against the authenticated user's allowed branches above.
            $salesRepId = $data['sales_rep_id'] ?? Auth::id();
            $customerId = $data['customer_id'] ?? null;
            $paymentMethod = $data['payment_method'] ?? 'cash';
            
            $subtotal = 0;
            $discountAmount = intval($data['discount_amount'] ?? 0);
            $taxAmount = intval($data['tax_amount'] ?? 0);

            // 1. Generate Invoice Number
            $invoiceNumber = Sale::generateInvoiceNumber($data['sale_category'] ?? null, $branchId);

            // 2. Pre-calculate subtotal
            $processedItems = [];
            $itemTierIds = [];
            foreach ($items as $item) {
                $variant = ProductVariant::findOrFail($item['variant_id']);
                $qty = intval($item['qty'] ?? 1);
                $unitPrice = intval($item['price'] ?? $variant->price);
                $itemDiscount = intval($item['discount_amount'] ?? 0);
                $itemTierId = (!empty($item['pricing_tier_id']) && is_numeric($item['pricing_tier_id']))
                    ? (PricingTier::resolveIdForBranch((int) $item['pricing_tier_id'], $branchId) ?? (int) $item['pricing_tier_id'])
                    : null;
                if ($itemTierId) {
                    $itemTierIds[] = $itemTierId;
                }
                
                $itemTotal = ($unitPrice * $qty) - $itemDiscount;
                $subtotal += $itemTotal;

                $processedItems[] = [
                    'variant' => $variant,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $itemDiscount,
                    'total_price' => $itemTotal,
                    'notes' => $item['notes'] ?? null,
                    'sales_rep_id' => $item['sales_rep_id'] ?? null,
                    'technician_id' => !empty($item['technician_id']) ? (int) $item['technician_id'] : null,
                    'pricing_tier_id' => $itemTierId,
                ];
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

            $grandTotal = $subtotal - $discountAmount + $taxAmount;

            $isPiutang = str_contains(strtolower($paymentMethod), 'piutang') || strtolower($paymentMethod) === 'credit';
            $creditAmount = 0;
            if (!empty($data['payments'])) {
                foreach ($data['payments'] as $pay) {
                    if (strtolower($pay['method']) === 'credit' || str_contains(strtolower($pay['method']), 'piutang')) {
                        $creditAmount += floatval($pay['amount']);
                    }
                }
            }
            if ($isPiutang && $creditAmount <= 0) {
                $creditAmount = $grandTotal;
            }

            $saleQuotation = null;
            if (! empty($data['sales_quotation_id'])) {
                $saleQuotation = SalesQuotation::query()
                    ->whereKey((int) $data['sales_quotation_id'])
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->first();

                if (! $saleQuotation) {
                    throw new \Exception('Penawaran Harga (SQ) tidak ditemukan untuk cabang ini.');
                }

                if ($saleQuotation->status !== 'approved') {
                    throw new \Exception("Penawaran Harga {$saleQuotation->quotation_number} sudah berstatus {$saleQuotation->status} dan tidak dapat diterbitkan ulang.");
                }
            }

            $saleStatus = ($isPiutang || $creditAmount > 0) ? 'pending' : 'completed';

            // 3. Create Sale Header
            $defaultPaid = $isPiutang ? max(0, $grandTotal - (int) $creditAmount) : $grandTotal;
            $sale = Sale::create([
                'branch_id' => $branchId,
                'cash_session_id' => $data['cash_session_id'] ?? null,
                'customer_id' => $customerId,
                'sales_rep_id' => $salesRepId,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => intval($data['paid_amount'] ?? $defaultPaid),
                'change_amount' => max(0, intval($data['change_amount'] ?? 0)),
                'payment_method' => $paymentMethod,
                'status' => $saleStatus,
                'created_by' => Auth::id(),
                'sale_category' => $data['sale_category'] ?? 'Store',
                'pricing_tier_id' => $salePricingTierId,
                'sales_quotation_id' => $saleQuotation?->id,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($saleQuotation) {
                $saleQuotation->update(['status' => 'closed']);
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

            // 4. Create Sale Items and handle Stock Deduction & FIFO Movement
            $totalCOGS = 0;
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

                    $totalCOGS += $fifo['total_cost'];
                }
            }

            // 5. Automatic Journal Entry Creation
            $journalNo = JournalEntry::resolveBranchPrefix($branchId ? (int) $branchId : null) . '-POS-' . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $journalEntry = JournalEntry::create([
                'branch_id' => $branchId,
                'entry_no' => $journalNo,
                'date' => $data['invoice_date'] ?? now()->toDateString(),
                'description' => "Penjualan Kasir POS: No. Invoice {$invoiceNumber}",
                'reference_type' => 'Sales',
                'reference_id' => $sale->id,
                'status' => 'posted',
                'created_by' => Auth::id(),
                'posted_at' => now(),
                'posted_by' => Auth::id(),
            ]);

            // Resolve Account Helper strictly scoped to the sale's branch
            $resolveAccount = function($code, $defaultName, $classification) use ($branchId) {
                return \App\Helpers\AccountHelper::resolveAccountId($code, $defaultName, $classification, $branchId);
            };

            // 5a. Debit: Receivables or Bank or Cash (supporting Split Payment)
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

            // 5b. Credit: Sales Revenue & Output VAT (PPN Keluaran)
            $salesAccId = $resolveAccount('411101001', 'PENJUALAN', 'Revenue');
            $netSales = max(0, $grandTotal - $taxAmount);

            JournalItem::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $salesAccId,
                'debit' => 0,
                'credit' => $netSales,
                'notes' => "Pendapatan Penjualan POS",
            ]);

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

            // 5c. COGS Journal (if physical goods sold)
            if ($totalCOGS > 0) {
                $cogsAccId = $resolveAccount('511501001', 'HARGA POKOK PENJUALAN', 'Expense');
                $inventoryAccId = \App\Helpers\AccountHelper::resolveBranchInventoryAccountId($branchId);

                // Debit COGS
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $cogsAccId,
                    'debit' => $totalCOGS,
                    'credit' => 0,
                    'notes' => "HPP Penjualan POS",
                ]);

                // Credit Inventory
                JournalItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $inventoryAccId,
                    'debit' => 0,
                    'credit' => $totalCOGS,
                    'notes' => "Pengurangan Persediaan POS",
                ]);
            }

            // 6. Link existing Service Order when checkout originates from Manajemen Service (Terbitkan Struk)
            // One-off walk-in services paid directly at POS intentionally do NOT auto-generate a ServiceOrder.
            if (! empty($data['service_order_id'])) {
                $serviceOrder = \App\Models\ServiceOrder::where('branch_id', $branchId)
                    ->find((int) $data['service_order_id']);
                if ($serviceOrder) {
                    $serviceOrder->update([
                        'sale_id' => $sale->id,
                        'total_cost' => floatval($sale->grand_total),
                        'status' => 'picked_up',
                        'completion_date' => $serviceOrder->completion_date ?: now(),
                    ]);
                }
            }

            // 7. Calculate and log Sales Commission (Fail-safe for POS checkout)
            if ($sale->sales_rep_id) {
                try {
                    $salesRepUser = \App\Models\User::find($sale->sales_rep_id);
                    $employee = $salesRepUser?->employee ?: ($salesRepUser ? \App\Models\Employee::where('user_id', $salesRepUser->id)->first() : null);
                    if ($employee) {
                        app(\App\Actions\Commission\CalculateSaleCommission::class)->execute($sale, $employee);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Gagal menghitung komisi penjualan transaksi #{$sale->id}: " . $e->getMessage());
                }
            }

            return $sale;
        });
    }
}
