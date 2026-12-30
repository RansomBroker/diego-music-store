<?php

namespace App\Helpers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ProductVariant;
use App\Models\ProductBranchStock;
use App\Models\CashTransaction;
use App\Models\JournalEntry;
use App\Models\JournalItem;
use App\Models\Account;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportHelper
{
    /**
     * Apply comprehensive sales filters to Eloquent query.
     */
    private static function applySalesFilters($query, array $filters = []): void
    {
        if (empty($filters['includeOperationalOnly'])) {
            $query->where('is_operational_only', false);
        }
        if (!empty($filters['dateFrom'])) {
            $query->whereDate('invoice_date', '>=', $filters['dateFrom']);
        }
        if (!empty($filters['dateTo'])) {
            $query->whereDate('invoice_date', '<=', $filters['dateTo']);
        }
        if (!empty($filters['branchId'])) {
            $query->where('branch_id', $filters['branchId']);
        } elseif (!empty($filters['branchIds']) && is_array($filters['branchIds'])) {
            $query->whereIn('branch_id', array_map('intval', $filters['branchIds']));
        }
        if (!empty($filters['customerId'])) {
            $query->where('customer_id', $filters['customerId']);
        }
        if (!empty($filters['paymentMethod'])) {
            if (is_array($filters['paymentMethod'])) {
                $query->where(function ($q) use ($filters) {
                    foreach ($filters['paymentMethod'] as $method) {
                        $q->orWhere('payment_method', 'like', "%{$method}%");
                    }
                });
            } else {
                $query->where('payment_method', 'like', "%{$filters['paymentMethod']}%");
            }
        }
        if (!empty($filters['salesRepId'])) {
            $query->where('sales_rep_id', $filters['salesRepId']);
        }
        if (!empty($filters['cashierId'])) {
            $query->where('created_by', $filters['cashierId']);
        }

        $rawSaleCategories = [];
        if (!empty($filters['saleCategories'])) {
            $rawSaleCategories = is_array($filters['saleCategories']) ? $filters['saleCategories'] : [$filters['saleCategories']];
        } elseif (!empty($filters['saleCategory'])) {
            $rawSaleCategories = is_array($filters['saleCategory']) ? $filters['saleCategory'] : [$filters['saleCategory']];
        }
        $rawSaleCategories = array_values(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $rawSaleCategories
        ), fn ($v) => $v !== ''));

        if ($rawSaleCategories !== []) {
            $numericCategoryIds = array_values(array_unique(array_map(
                'intval',
                array_filter($rawSaleCategories, fn ($v) => ctype_digit($v))
            )));
            $normalizedNames = array_values(array_unique(array_map(
                fn ($v) => mb_strtolower($v),
                $rawSaleCategories
            )));

            $categoryQuery = \App\Models\SaleCategory::query();
            if (!empty($filters['branchId'])) {
                $categoryQuery->where('branch_id', (int) $filters['branchId']);
            } elseif (!empty($filters['branchIds']) && is_array($filters['branchIds'])) {
                $categoryQuery->whereIn('branch_id', array_map('intval', $filters['branchIds']));
            }

            $matchedIds = [];
            if ($normalizedNames !== []) {
                $placeholders = implode(', ', array_fill(0, count($normalizedNames), '?'));
                $matchedIds = (clone $categoryQuery)
                    ->whereRaw("LOWER(TRIM(name)) IN ({$placeholders})", $normalizedNames)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            $allCategoryIds = array_values(array_unique(array_merge($numericCategoryIds, $matchedIds)));

            $query->where(function ($sub) use ($allCategoryIds, $normalizedNames) {
                if ($allCategoryIds !== []) {
                    $sub->whereIn('sale_category_id', $allCategoryIds);
                }
                if ($normalizedNames !== []) {
                    $placeholders = implode(', ', array_fill(0, count($normalizedNames), '?'));
                    $method = $allCategoryIds !== [] ? 'orWhereRaw' : 'whereRaw';
                    $sub->{$method}("LOWER(TRIM(sale_category)) IN ({$placeholders})", $normalizedNames);
                }
            });
        }
        if (!empty($filters['productCategory'])) {
            $query->whereHas('items.variant.product', fn($pq) => $pq->where('category', $filters['productCategory']));
        }
        if (!empty($filters['productId'])) {
            $query->whereHas('items.variant', fn($vq) => $vq->where('product_id', $filters['productId']));
        }
        if (!empty($filters['search'])) {
            $s = '%' . trim($filters['search']) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', $s)
                  ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', $s))
                  ->orWhereHas('salesRep', fn($sq) => $sq->where('name', 'like', $s))
                  ->orWhereHas('items.variant', fn($vq) => $vq->where('name', 'like', $s)->orWhere('sku', 'like', $s))
                  ->orWhereHas('items.variant.product', fn($pq) => $pq->where('name', 'like', $s));
            });
        }
    }

    /**
     * Get Sales Summary and Breakdown for a given date range and optional filters.
     */
    public static function getSalesReport(array|string|null $dateFromOrFilters = null, ?string $dateTo = null, ?int $branchId = null, ?string $search = null): array
    {
        $filters = is_array($dateFromOrFilters) ? $dateFromOrFilters : [
            'dateFrom' => $dateFromOrFilters,
            'dateTo'   => $dateTo,
            'branchId' => $branchId,
            'search'   => $search,
        ];

        $query = Sale::with(['customer.pricingTier', 'pricingTier', 'salesRep', 'items.variant.product', 'items.pricingTier', 'branch'])
            ->where('status', 'completed');

        static::applySalesFilters($query, $filters);

        $sortDir = (($filters['sortOrder'] ?? 'newest') === 'oldest') ? 'asc' : 'desc';
        $sales = $query->orderBy('invoice_date', $sortDir)->orderBy('created_at', $sortDir)->orderBy('id', $sortDir)->get();
        $user = Auth::user();

        $nonCensoredSales = $sales->filter(fn (Sale $sale) => ! PriceCensorHelper::isSaleCensored($sale, $user))->values();
        $censoredCount = $sales->count() - $nonCensoredSales->count();

        $totalTransactions = $nonCensoredSales->count();
        $totalSubtotal = $nonCensoredSales->sum('subtotal');
        $totalDiscount = $nonCensoredSales->sum('discount_amount');
        $totalTax = $nonCensoredSales->sum('tax_amount');
        $grandTotal = $nonCensoredSales->sum('grand_total');

        // Use recorded FIFO COGS snapshot when available, falling back to branch HPP for legacy/service items
        // Operational items are excluded from sales COGS (booked as operational stock expense).
        $totalCOGS = 0;
        foreach ($nonCensoredSales as $sale) {
            foreach ($sale->items as $item) {
                if ($item->isOperational()) {
                    continue;
                }
                $variant = $item->variant;
                if ((int) ($item->cogs_total ?? 0) > 0) {
                    $totalCOGS += (int) $item->cogs_total;
                } elseif ($variant && ! $variant->product?->isService()) {
                    $hpp = $variant->hppForBranch($sale->branch_id) ?: $variant->costPriceForBranch($sale->branch_id) ?: 0;
                    $totalCOGS += ($hpp * $item->quantity);
                }
            }
        }

        $grossProfit = $grandTotal - $totalCOGS;
        $profitMargin = $grandTotal > 0 ? round(($grossProfit / $grandTotal) * 100, 1) : 0;

        return [
            'sales'                  => $sales,
            'total_transactions'     => $totalTransactions,
            'raw_total_transactions' => $sales->count(),
            'censored_count'         => $censoredCount,
            'total_subtotal'         => $totalSubtotal,
            'total_discount'         => $totalDiscount,
            'total_tax'              => $totalTax,
            'grand_total'            => $grandTotal,
            'total_cogs'             => $totalCOGS,
            'gross_profit'           => $grossProfit,
            'profit_margin'          => $profitMargin,
        ];
    }

    /**
     * Get Accounts Receivable (Piutang Usaha) Aging & Outstanding Report.
     */
    public static function getARAgingReport(
        ?int $branchId = null,
        ?string $search = null,
        ?int $customerId = null,
        ?string $agingGroupFilter = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        // Query sales with credit or piutang payment method
        $query = Sale::with(['customer.pricingTier', 'pricingTier', 'items.pricingTier', 'branch'])
            ->where(function ($q) {
                $q->where('payment_method', 'like', '%piutang%')
                  ->orWhere('status', '!=', 'completed');
            });

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($dateFrom) {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }

        if (!empty($search)) {
            $s = '%' . trim($search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', $s)
                  ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', $s));
            });
        }

        $sales = $query->latest('invoice_date')->get();

        $arItems = [];
        $totalOutstanding = 0;
        $aging0to30 = 0;
        $aging31to60 = 0;
        $aging61to90 = 0;
        $agingOver90 = 0;

        $today = Carbon::today();

        foreach ($sales as $sale) {
            $outstanding = $sale->getPiutangAmount();
            $settledAmount = max(0, floatval($sale->grand_total) - $outstanding);

            if ($outstanding <= 0) {
                continue; // Fully paid
            }

            $invDate = Carbon::parse($sale->invoice_date);
            $ageDays = max(0, $invDate->diffInDays($today));

            if ($ageDays <= 30) {
                $agingGroup = '0 - 30 Hari';
                $agingGroupKey = '0-30';
                $aging0to30 += $outstanding;
            } elseif ($ageDays <= 60) {
                $agingGroup = '31 - 60 Hari';
                $agingGroupKey = '31-60';
                $aging31to60 += $outstanding;
            } elseif ($ageDays <= 90) {
                $agingGroup = '61 - 90 Hari';
                $agingGroupKey = '61-90';
                $aging61to90 += $outstanding;
            } else {
                $agingGroup = '> 90 Hari';
                $agingGroupKey = 'over-90';
                $agingOver90 += $outstanding;
            }

            if (!empty($agingGroupFilter) && $agingGroupFilter !== $agingGroupKey) {
                continue;
            }

            $totalOutstanding += $outstanding;
            $isCensored = PriceCensorHelper::isSaleCensored($sale, Auth::user());

            $arItems[] = [
                'sale'            => $sale,
                'sale_id'         => $sale->id,
                'invoice_number'  => $sale->invoice_number,
                'customer_name'   => $sale->customer->name ?? 'Walk-in / Umum',
                'invoice_date'    => $sale->invoice_date->format('d/m/Y'),
                'due_date'        => $invDate->copy()->addDays(30)->format('d/m/Y'),
                'grand_total'     => floatval($sale->grand_total),
                'paid_amount'     => $settledAmount,
                'outstanding'     => $outstanding,
                'age_days'        => $ageDays,
                'aging_group'     => $agingGroup,
                'aging_group_key' => $agingGroupKey,
                'is_censored'     => $isCensored,
            ];
        }

        return [
            'items'             => $arItems,
            'total_outstanding' => $totalOutstanding,
            'aging_0_30'        => $aging0to30,
            'aging_31_60'       => $aging31to60,
            'aging_61_90'       => $aging61to90,
            'aging_over_90'     => $agingOver90,
            'count_invoices'    => count($arItems),
        ];
    }

    /**
     * Get AR Settlement (Pelunasan Piutang) Report.
     */
    public static function getARSettlementReport(?string $dateFrom, ?string $dateTo, ?int $branchId = null, ?string $search = null): array
    {
        $query = JournalEntry::with(['items.account', 'branch'])
            ->whereIn('reference_type', ['AR_Payment', 'Sales'])
            ->where('status', 'posted')
            ->where('description', 'like', '%Pelunasan Piutang%');

        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }
        if (!empty($search)) {
            $s = '%' . trim($search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('entry_no', 'like', $s)
                  ->orWhere('description', 'like', $s);
            });
        }

        $entries = $query->latest('date')->get();

        $saleIds = $entries->pluck('reference_id')->filter()->unique()->values()->all();
        $salesById = $saleIds !== []
            ? Sale::with(['customer.pricingTier', 'pricingTier', 'items.pricingTier'])->whereIn('id', $saleIds)->get()->keyBy('id')
            : collect();
        $user = Auth::user();

        $settlements = [];
        $totalSettled = 0;

        foreach ($entries as $entry) {
            $debitItem = $entry->items->firstWhere('debit', '>', 0);
            $creditItem = $entry->items->firstWhere('credit', '>', 0);
            $amount = $debitItem ? $debitItem->debit : ($creditItem ? $creditItem->credit : 0);

            $sale = $salesById->get($entry->reference_id);
            $isCensored = $sale ? PriceCensorHelper::isSaleCensored($sale, $user) : false;

            $totalSettled += $amount;

            $settlements[] = [
                'entry_no'      => $entry->entry_no,
                'date'          => Carbon::parse($entry->date)->format('d/m/Y'),
                'customer_name' => $sale?->customer?->name ?? 'Umum / Walk-in',
                'invoice_no'    => $sale?->invoice_number ?? '-',
                'account_name'  => $debitItem?->account?->name ?? 'Kas / Bank',
                'amount'        => $amount,
                'description'   => $entry->description,
                'is_censored'   => $isCensored,
            ];
        }

        return [
            'settlements'   => $settlements,
            'total_settled' => $totalSettled,
            'total_count'   => count($settlements),
        ];
    }

    /**
     * Get Daily Cash Report (Buku Kas & Arus Kas Harian).
     */
    public static function getDailyCashReport(?string $dateFrom, ?string $dateTo, ?int $branchId = null): array
    {
        $query = CashTransaction::frontOfficePettyCash()
            ->with(['creator', 'user', 'cashSession.branch', 'sourceAccount', 'destinationAccount'])
            ->where(function ($q) {
                $q->where('status', 'posted')->orWhereNull('status');
            });

        if ($dateFrom) {
            $query->where(function ($q) use ($dateFrom) {
                $q->whereDate('transaction_date', '>=', $dateFrom)
                    ->orWhere(function ($sub) use ($dateFrom) {
                        $sub->whereNull('transaction_date')
                            ->whereDate('created_at', '>=', $dateFrom);
                    });
            });
        }
        if ($dateTo) {
            $query->where(function ($q) use ($dateTo) {
                $q->whereDate('transaction_date', '<=', $dateTo)
                    ->orWhere(function ($sub) use ($dateTo) {
                        $sub->whereNull('transaction_date')
                            ->whereDate('created_at', '<=', $dateTo);
                    });
            });
        }
        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                    ->orWhereHas('cashSession', fn ($sq) => $sq->where('branch_id', $branchId));
            });
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->get();

        $inTypes = ['in', 'inflow', 'cash_in'];
        $outTypes = ['out', 'outflow', 'cash_out', 'expense'];
        $transferTypes = ['transfer'];

        $totalInflow = (float) $transactions->whereIn('type', $inTypes)->sum('amount');
        $totalOutflow = (float) $transactions->whereIn('type', $outTypes)->sum('amount');
        $totalTransfer = (float) $transactions->whereIn('type', $transferTypes)->sum('amount');
        $netCashFlow = $totalInflow - $totalOutflow;

        return [
            'transactions'   => $transactions,
            'total_inflow'   => $totalInflow,
            'total_outflow'  => $totalOutflow,
            'total_transfer' => $totalTransfer,
            'net_cash_flow'  => $netCashFlow,
            'total_count'    => $transactions->count(),
        ];
    }

    /**
     * Get Inventory Stock & Price Valuation Report.
     */
    public static function getStockValuationReport(?int $branchId = null, ?string $search = null, ?string $category = null): array
    {
        $query = ProductVariant::with(['product', 'branchStocks']);

        if (!empty($search)) {
            $s = '%' . trim($search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('sku', 'like', $s)
                  ->orWhere('barcode', 'like', $s)
                  ->orWhere('name', 'like', $s)
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', $s));
            });
        }

        $variants = $query->get();

        $stockItems = [];
        $totalQty = 0;
        $totalHppValuation = 0;
        $totalRetailValuation = 0;

        foreach ($variants as $variant) {
            if ($branchId) {
                $stock = $variant->stockForBranch($branchId);
            } else {
                $stock = $variant->branchStocks->sum('stock');
            }

            $hpp = $variant->hpp ?: ($variant->cost_price ?: 0);
            $price = $variant->price ?: 0;

            $totalHppItem = $stock * $hpp;
            $totalRetailItem = $stock * $price;

            $totalQty += $stock;
            $totalHppValuation += $totalHppItem;
            $totalRetailValuation += $totalRetailItem;

            $stockItems[] = [
                'sku'                   => $variant->sku ?: ('SKU-' . $variant->id),
                'barcode'               => $variant->barcode ?: '-',
                'product_name'          => $variant->product->name . ($variant->name ? ' (' . $variant->name . ')' : ''),
                'type'                  => strtoupper($variant->product->type),
                'stock'                 => $stock,
                'hpp'                   => $hpp,
                'price'                 => $price,
                'total_hpp_valuation'   => $totalHppItem,
                'total_retail_valuation'=> $totalRetailItem,
            ];
        }

        $potentialProfit = $totalRetailValuation - $totalHppValuation;

        return [
            'items'                     => $stockItems,
            'total_sku'                 => count($stockItems),
            'total_qty'                 => $totalQty,
            'total_hpp_valuation'       => $totalHppValuation,
            'total_retail_valuation'    => $totalRetailValuation,
            'potential_profit'          => $potentialProfit,
        ];
    }

    /**
     * Get Daily Sales Detail Report (Flattened Item level details).
     */
    public static function getDailySalesDetailReport(array|string|null $dateFromOrFilters = null, ?string $dateTo = null, ?int $branchId = null, ?string $search = null): array
    {
        $filters = is_array($dateFromOrFilters) ? $dateFromOrFilters : [
            'dateFrom' => $dateFromOrFilters,
            'dateTo'   => $dateTo,
            'branchId' => $branchId,
            'search'   => $search,
        ];

        $query = Sale::with(['customer.pricingTier', 'pricingTier', 'salesRep', 'creator', 'branch', 'items.variant.product', 'items.pricingTier', 'items.salesRep'])
            ->where('status', 'completed');

        static::applySalesFilters($query, $filters);

        $sortDir = (($filters['sortOrder'] ?? 'newest') === 'oldest') ? 'asc' : 'desc';
        $sales = $query->orderBy('invoice_date', $sortDir)->orderBy('created_at', $sortDir)->orderBy('id', $sortDir)->get();
        $user = Auth::user();

        $detailItems = [];
        $grandTotalSum = 0;
        $totalQtySum = 0;
        $totalDiscountSum = 0;
        $totalTaxSum = 0;
        $censoredCount = 0;

        foreach ($sales as $sale) {
            $isSaleCensored = PriceCensorHelper::isSaleCensored($sale, $user);
            if ($isSaleCensored) {
                $censoredCount++;
            } else {
                $grandTotalSum += floatval($sale->grand_total);
                $totalTaxSum += floatval($sale->tax_amount);
            }

            $matchingItems = $sale->items->filter(function ($item) use ($filters) {
                if (!empty($filters['productId'])) {
                    return $item->variant?->product_id == $filters['productId'];
                }
                return true;
            })->values();

            $itemCount = max(1, $matchingItems->count());

            foreach ($matchingItems as $idx => $item) {
                $variant = $item->variant;
                $productName = $variant?->product?->name ?? 'Barang';
                if ($variant && !empty($variant->name)) {
                    $productName .= ' (' . $variant->name . ')';
                }
                $sku = $variant?->sku ?? $variant?->barcode ?? '-';

                $qty = intval($item->quantity);
                $unitPrice = floatval($item->unit_price);
                $discount = floatval($item->discount_amount);
                $subtotal = floatval($item->total_price);

                $totalQtySum += $qty;
                if (! $isSaleCensored) {
                    $totalDiscountSum += $discount;
                }

                $itemSalesRepName = null;
                if (! empty($item->sales_rep_id) && (int) $item->sales_rep_id !== (int) $sale->sales_rep_id) {
                    $itemSalesRepName = $item->salesRep?->name ?: null;
                }

                $detailItems[] = [
                    'sale_id'          => $sale->id,
                    'invoice_date'     => $sale->invoice_date->format('d/m/Y'),
                    'invoice_time'     => $sale->created_at ? $sale->created_at->format('H:i') : '',
                    'sale_category'    => $sale->sale_category ?? 'Retail',
                    'invoice_number'   => $sale->invoice_number,
                    'customer_name'    => $sale->customer->name ?? 'UMUM',
                    'cashier_name'     => $sale->creator->name ?? 'Kasir',
                    'sales_rep_name'   => $sale->salesRep->name ?? '-',
                    'item_sales_rep_name' => $itemSalesRepName,
                    'payment_method'   => $sale->payment_method ?? 'Tunai',
                    'sku'              => $sku,
                    'product_name'     => $productName,
                    'quantity'         => $qty,
                    'unit_price'       => $unitPrice,
                    'discount_amount'  => $discount,
                    'tax_amount'       => floatval($sale->tax_amount),
                    'subtotal'         => $subtotal,
                    'grand_total'      => floatval($sale->grand_total),
                    'notes'            => $item->notes ?: ($sale->notes ?? '-'),
                    'operational_type' => $item->operational_type,
                    'operational_type_label' => $item->operational_type_label,
                    'is_first_item'    => ($idx === 0),
                    'rowspan'          => $itemCount,
                    'is_censored'      => $isSaleCensored,
                ];
            }
        }

        return [
            'items'               => $detailItems,
            'total_transactions'  => $sales->count() - $censoredCount,
            'censored_count'      => $censoredCount,
            'total_qty'           => $totalQtySum,
            'total_discount'      => $totalDiscountSum,
            'total_tax'           => $totalTaxSum,
            'grand_total'         => $grandTotalSum,
        ];
    }

    /**
     * Get Daily Sales Per Day Report (Grouped by Date).
     */
    public static function getDailySalesPerDayReport(array|string|null $dateFromOrFilters = null, ?string $dateTo = null, ?int $branchId = null): array
    {
        $filters = is_array($dateFromOrFilters) ? $dateFromOrFilters : [
            'dateFrom' => $dateFromOrFilters,
            'dateTo'   => $dateTo,
            'branchId' => $branchId,
        ];

        $query = Sale::with(['customer.pricingTier', 'pricingTier', 'items.pricingTier'])
            ->where('status', 'completed');

        static::applySalesFilters($query, $filters);

        $sortDir = (($filters['sortOrder'] ?? 'oldest') === 'oldest') ? 'asc' : 'desc';
        $sales = $query->orderBy('invoice_date', $sortDir)->get();
        $user = Auth::user();

        $grouped = $sales->groupBy(fn($s) => $s->invoice_date->format('Y-m-d'));

        $items = [];
        $totalGrandTotal = 0;
        $totalSubtotal = 0;
        $totalDiscount = 0;
        $totalTax = 0;
        $totalInvoices = 0;
        $totalCensored = 0;

        foreach ($grouped as $dateStr => $daySales) {
            $nonCensoredDaySales = $daySales->filter(fn (Sale $s) => ! PriceCensorHelper::isSaleCensored($s, $user));
            $dayCensoredCount = $daySales->count() - $nonCensoredDaySales->count();

            $invCount = $daySales->count();
            $sub = $nonCensoredDaySales->sum('subtotal');
            $disc = $nonCensoredDaySales->sum('discount_amount');
            $tax = $nonCensoredDaySales->sum('tax_amount');
            $grand = $nonCensoredDaySales->sum('grand_total');

            $totalInvoices += $nonCensoredDaySales->count();
            $totalCensored += $dayCensoredCount;
            $totalSubtotal += $sub;
            $totalDiscount += $disc;
            $totalTax += $tax;
            $totalGrandTotal += $grand;

            $items[] = [
                'date'            => Carbon::parse($dateStr)->format('d/m/Y'),
                'raw_date'        => $dateStr,
                'invoice_count'   => $invCount,
                'censored_count'  => $dayCensoredCount,
                'all_censored'    => $dayCensoredCount > 0 && $nonCensoredDaySales->isEmpty(),
                'subtotal'        => $sub,
                'discount_amount' => $disc,
                'tax_amount'      => $tax,
                'grand_total'     => $grand,
            ];
        }

        return [
            'items'            => $items,
            'total_invoices'   => $totalInvoices,
            'censored_count'   => $totalCensored,
            'total_subtotal'   => $totalSubtotal,
            'total_discount'   => $totalDiscount,
            'total_tax'        => $totalTax,
            'total_grand_total'=> $totalGrandTotal,
        ];
    }

    /**
     * Get Daily Sales Per Nota Report.
     */
    public static function getDailySalesPerNotaReport(array|string|null $dateFromOrFilters = null, ?string $dateTo = null, ?int $branchId = null, ?string $search = null): array
    {
        $filters = is_array($dateFromOrFilters) ? $dateFromOrFilters : [
            'dateFrom' => $dateFromOrFilters,
            'dateTo'   => $dateTo,
            'branchId' => $branchId,
            'search'   => $search,
        ];

        $query = Sale::with(['customer.pricingTier', 'pricingTier', 'salesRep', 'creator', 'items.pricingTier'])
            ->where('status', 'completed');

        static::applySalesFilters($query, $filters);

        $sortDir = (($filters['sortOrder'] ?? 'newest') === 'oldest') ? 'asc' : 'desc';
        $sales = $query->orderBy('invoice_date', $sortDir)->orderBy('created_at', $sortDir)->orderBy('id', $sortDir)->get();
        $user = Auth::user();

        $items = [];
        $totalSubtotal = 0;
        $totalDiscount = 0;
        $totalTax = 0;
        $totalGrandTotal = 0;
        $censoredCount = 0;

        foreach ($sales as $sale) {
            $sub = floatval($sale->subtotal);
            $disc = floatval($sale->discount_amount);
            $tax = floatval($sale->tax_amount);
            $grand = floatval($sale->grand_total);
            $isCensored = PriceCensorHelper::isSaleCensored($sale, $user);

            if ($isCensored) {
                $censoredCount++;
            } else {
                $totalSubtotal += $sub;
                $totalDiscount += $disc;
                $totalTax += $tax;
                $totalGrandTotal += $grand;
            }

            $items[] = [
                'sale_id'         => $sale->id,
                'invoice_number'  => $sale->invoice_number,
                'date'            => $sale->invoice_date->format('d/m/Y'),
                'invoice_time'    => $sale->created_at ? $sale->created_at->format('H:i') : '',
                'sale_category'   => $sale->sale_category ?? 'Retail',
                'customer_name'   => $sale->customer->name ?? 'UMUM',
                'cashier_name'    => $sale->creator->name ?? 'Kasir',
                'sales_rep_name'  => $sale->salesRep->name ?? '-',
                'payment_method'  => $sale->payment_method ?? 'Tunai',
                'item_count'      => $sale->items->count(),
                'subtotal'        => $sub,
                'discount_amount' => $disc,
                'tax_amount'      => $tax,
                'grand_total'     => $grand,
                'is_censored'     => $isCensored,
            ];
        }

        return [
            'items'            => $items,
            'total_invoices'   => count($items) - $censoredCount,
            'censored_count'   => $censoredCount,
            'total_subtotal'   => $totalSubtotal,
            'total_discount'   => $totalDiscount,
            'total_tax'        => $totalTax,
            'total_grand_total'=> $totalGrandTotal,
        ];
    }

    /**
     * Get Daily Sales Top Selling Products Report.
     */
    public static function getDailySalesTopSellingReport(array|string|null $dateFromOrFilters = null, ?string $dateTo = null, ?int $branchId = null, ?string $search = null): array
    {
        $filters = is_array($dateFromOrFilters) ? $dateFromOrFilters : [
            'dateFrom' => $dateFromOrFilters,
            'dateTo'   => $dateTo,
            'branchId' => $branchId,
            'search'   => $search,
        ];

        $query = SaleItem::with(['variant.product', 'sale.pricingTier', 'sale.customer.pricingTier', 'sale.items.pricingTier']);

        if (!empty($filters['productId'])) {
            $query->whereHas('variant', fn($vq) => $vq->where('product_id', $filters['productId']));
        }

        $query->whereNull('operational_type');
        $query->whereHas('sale', function ($sq) use ($filters) {
            $sq->where('status', 'completed');
            static::applySalesFilters($sq, $filters);
        });

        $saleItems = $query->get();
        $user = Auth::user();

        $grouped = $saleItems->groupBy('product_variant_id');

        $items = [];
        $grandTotalQty = 0;
        $grandTotalRevenue = 0;

        foreach ($grouped as $variantId => $groupItems) {
            $first = $groupItems->first();
            $variant = $first?->variant;
            $productName = $variant?->product?->name ?? 'Barang';
            if ($variant && !empty($variant->name)) {
                $productName .= ' (' . $variant->name . ')';
            }
            $sku = $variant?->sku ?? $variant?->barcode ?? '-';
            $categoryName = $variant?->product?->category ?? 'Umum';

            $totalQty = $groupItems->sum('quantity');
            $totalRevenue = 0;
            $censoredItemCount = 0;
            foreach ($groupItems as $saleItem) {
                if (PriceCensorHelper::isSaleItemCensored($saleItem, $saleItem->sale, $user)) {
                    $censoredItemCount++;
                } else {
                    $totalRevenue += floatval($saleItem->total_price);
                }
            }

            $grandTotalQty += $totalQty;
            $grandTotalRevenue += $totalRevenue;

            $items[] = [
                'sku'             => $sku,
                'product_name'    => $productName,
                'category_name'   => $categoryName,
                'total_qty'       => $totalQty,
                'total_revenue'   => $totalRevenue,
                'censored_count'  => $censoredItemCount,
                'is_censored'     => $censoredItemCount > 0 && $censoredItemCount === $groupItems->count(),
            ];
        }

        // Sort by total_qty descending
        usort($items, fn($a, $b) => $b['total_qty'] <=> $a['total_qty']);

        return [
            'items'              => $items,
            'total_products'     => count($items),
            'grand_total_qty'    => $grandTotalQty,
            'grand_total_revenue'=> $grandTotalRevenue,
        ];
    }

    /**
     * Get Laporan Manajemen Operasional (items marked Operasional Toko, Complimentary, or CSR).
     * Includes both 100% operational transactions and operational items inside mixed transactions.
     */
    public static function getOperationalReport(array $filters = []): array
    {
        $query = Sale::with([
            'branch',
            'customer',
            'creator',
            'salesRep',
            'items' => function ($iq) use ($filters) {
                $iq->whereNotNull('operational_type')
                    ->when(! empty($filters['operationalType']), fn ($q) => $q->where('operational_type', $filters['operationalType']))
                    ->with(['variant.product', 'salesRep']);
            },
        ])
            ->where('status', '!=', 'cancelled')
            ->whereHas('items', function ($iq) use ($filters) {
                $iq->whereNotNull('operational_type')
                    ->when(! empty($filters['operationalType']), fn ($q) => $q->where('operational_type', $filters['operationalType']));
            });

        if (! empty($filters['dateFrom'])) {
            $query->whereDate('invoice_date', '>=', $filters['dateFrom']);
        }
        if (! empty($filters['dateTo'])) {
            $query->whereDate('invoice_date', '<=', $filters['dateTo']);
        }
        if (! empty($filters['branchId'])) {
            $query->where('branch_id', (int) $filters['branchId']);
        } elseif (! empty($filters['branchIds']) && is_array($filters['branchIds'])) {
            $query->whereIn('branch_id', array_map('intval', $filters['branchIds']));
        }
        if (! empty($filters['search'])) {
            $s = '%' . trim((string) $filters['search']) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', $s)
                    ->orWhere('notes', 'like', $s)
                    ->orWhere('operational_purpose', 'like', $s)
                    ->orWhere('operational_recipient', 'like', $s)
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', $s))
                    ->orWhereHas('items.variant', fn ($vq) => $vq->where('name', 'like', $s)->orWhere('sku', 'like', $s))
                    ->orWhereHas('items.variant.product', fn ($pq) => $pq->where('name', 'like', $s));
            });
        }

        $sortDir = (($filters['sortOrder'] ?? 'newest') === 'oldest') ? 'asc' : 'desc';
        $sales = $query->orderBy('invoice_date', $sortDir)->orderBy('id', $sortDir)->get();

        $rows = [];
        $totalQty = 0;
        $totalNominal = 0;
        $byType = [];
        if (! empty($filters['branchId'])) {
            foreach (\App\Models\OperationalType::getCachedForBranch((int) $filters['branchId'], false) as $ot) {
                $byType[(string) $ot->code] = ['label' => (string) $ot->name, 'qty' => 0, 'nominal' => 0];
            }
        } elseif (! empty($filters['branchIds']) && is_array($filters['branchIds'])) {
            foreach (array_map('intval', $filters['branchIds']) as $bid) {
                foreach (\App\Models\OperationalType::getCachedForBranch($bid, false) as $ot) {
                    $code = (string) $ot->code;
                    if (! isset($byType[$code])) {
                        $byType[$code] = ['label' => (string) $ot->name, 'qty' => 0, 'nominal' => 0];
                    }
                }
            }
        }

        foreach ($sales as $sale) {
            $opItems = $sale->items;
            $itemCount = $opItems->count();
            $saleNominalTotal = $opItems->sum(fn (SaleItem $it) => (int) $it->unit_price * (int) $it->quantity);

            foreach ($opItems as $idx => $item) {
                $variant = $item->variant;
                $productName = $variant?->product?->name ?? 'Barang';
                if ($variant && ! empty($variant->name)) {
                    $productName .= ' (' . $variant->name . ')';
                }
                $qty = (int) $item->quantity;
                $unitPrice = (int) $item->unit_price;
                $nominal = $unitPrice * $qty;
                $opType = (string) $item->operational_type;
                $opLabel = $item->operational_type_label ?? $opType;

                $totalQty += $qty;
                $totalNominal += $nominal;
                if (! isset($byType[$opType])) {
                    $byType[$opType] = ['label' => $opLabel, 'qty' => 0, 'nominal' => 0];
                }
                $byType[$opType]['qty'] += $qty;
                $byType[$opType]['nominal'] += $nominal;

                $rows[] = [
                    'sale_id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'invoice_date' => $sale->invoice_date?->format('d/m/Y') ?? '-',
                    'invoice_time' => $sale->created_at?->format('H:i') ?? '',
                    'branch_name' => $sale->branch?->name ?? '-',
                    'customer_name' => $sale->customer?->name ?? 'Umum / Internal',
                    'cashier_name' => $sale->creator?->name ?? '-',
                    'is_operational_only' => (bool) $sale->is_operational_only,
                    'sku' => $variant?->sku ?? '-',
                    'product_name' => $productName,
                    'operational_type' => $opType,
                    'operational_type_label' => $item->operational_type_label ?? $opType,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'nominal_total' => $nominal,
                    'sale_nominal_total' => (int) $saleNominalTotal,
                    'operational_purpose' => $sale->operational_purpose,
                    'operational_recipient' => $sale->operational_recipient,
                    'notes' => $item->notes ?: ($sale->notes ?: '-'),
                    'is_first_item' => $idx === 0,
                    'rowspan' => $itemCount,
                ];
            }
        }

        return [
            'items' => $rows,
            'total_transactions' => $sales->count(),
            'total_qty' => $totalQty,
            'total_nominal' => $totalNominal,
            'by_type' => $byType,
        ];
    }
}

