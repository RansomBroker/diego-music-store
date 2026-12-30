<?php

namespace App\Actions\Procurement;

use App\Models\Branch;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use Illuminate\Support\Carbon;

class GenerateAccountsPayableReport
{
    /**
     * Execute Accounts Payable (Laporan Hutang Usaha) calculation.
     *
     * @param  string|null  $asOfDate
     * @param  int|null  $branchId
     * @param  int|null  $supplierId
     * @param  string  $overdueFilter ('all', 'current', 'overdue')
     * @param  string  $mode ('detail_invoice', 'summary_supplier', 'aging')
     * @param  string|null  $search
     * @param  string  $entityType ('all', 'supplier', 'vendor')
     * @return array
     */
    public function execute(
        ?string $asOfDate = null,
        ?int $branchId = null,
        ?int $supplierId = null,
        string $overdueFilter = 'all',
        string $mode = 'detail_invoice',
        ?string $search = null,
        string $entityType = 'all'
    ): array {
        $asOfDate = $asOfDate ?: now()->format('Y-m-d');
        $branch   = $branchId ? Branch::find($branchId) : null;
        $supplier = $supplierId ? Supplier::find($supplierId) : null;
        $entityType = strtolower(trim($entityType));
        if (! in_array($entityType, ['all', 'supplier', 'vendor'], true)) {
            $entityType = 'all';
        }
        $entityTypeLabel = match ($entityType) {
            'supplier' => 'Supplier',
            'vendor'   => 'Vendor',
            default    => 'Semua (Supplier & Vendor)',
        };

        $query = PurchaseTransaction::with(['supplier', 'branch', 'supplierPaymentItems.supplierPayment', 'purchaseReturns'])
            ->where('status', 'posted')
            ->whereIn('purchase_type', [PurchaseTransaction::TYPE_KREDIT, PurchaseTransaction::TYPE_KONSINYASI])
            ->whereDate('transaction_date', '<=', $asOfDate);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        if ($entityType === 'vendor') {
            $query->whereHas('supplier', fn ($sq) => $sq->whereRaw('UPPER(status) = ?', [Supplier::STATUS_VENDOR]));
        } elseif ($entityType === 'supplier') {
            $query->whereHas('supplier', fn ($sq) => $sq->where(function ($w) {
                $w->whereNull('status')->orWhereRaw('UPPER(status) != ?', [Supplier::STATUS_VENDOR]);
            }));
        }

        if ($search) {
            $s = trim($search);
            $query->where(function ($q) use ($s) {
                $q->where('transaction_no', 'LIKE', "%{$s}%")
                  ->orWhere('invoice_number', 'LIKE', "%{$s}%")
                  ->orWhereHas('supplier', function ($sq) use ($s) {
                      $sq->where('name', 'LIKE', "%{$s}%");
                  });
            });
        }

        $creditPurchases = $query->orderBy('due_date', 'asc')->orderBy('transaction_date', 'asc')->get();

        $invoices = [];
        $supplierSummaries = [];

        $totalInvoices = 0;
        $totalGrandTotal = 0.0;
        $totalPaid = 0.0;
        $totalUnpaid = 0.0;

        $totalCurrent = 0.0;
        $totalOverdue = 0.0;

        $agingBuckets = [
            'current'      => 0.0, // Belum Jatuh Tempo
            'aging_1_30'   => 0.0, // 1-30 Hari
            'aging_31_60'  => 0.0, // 31-60 Hari
            'aging_61_90'  => 0.0, // 61-90 Hari
            'aging_90_plus' => 0.0, // > 90 Hari
        ];

        $asOfCarbon = Carbon::parse($asOfDate)->startOfDay();

        foreach ($creditPurchases as $pt) {
            $grand = (float) $pt->grand_total;
            $downPayment = (float) ($pt->down_payment_amount ?? 0);

            // Sum payments made on or before $asOfDate (purchase goods items only)
            $paidPayments = (float) $pt->supplierPaymentItems
                ->filter(function ($item) use ($asOfDate) {
                    $pay = $item->supplierPayment;

                    return ! $item->isShipping()
                        && $pay
                        && $pay->status === 'posted'
                        && $pay->payment_date
                        && Carbon::parse($pay->payment_date)->format('Y-m-d') <= $asOfDate;
                })
                ->sum('amount_paid');

            // Deduct posted purchase returns that reduce payable (invoice_deduction & consignment) on or before $asOfDate
            $returnedDeductions = (float) $pt->purchaseReturns
                ->filter(function ($ret) use ($asOfDate) {
                    return $ret->status === 'posted'
                        && in_array($ret->return_type, ['invoice_deduction', 'consignment'], true)
                        && (! $ret->return_date || Carbon::parse($ret->return_date)->format('Y-m-d') <= $asOfDate);
                })
                ->sum('total_amount');

            $paid = min($grand, $downPayment + $paidPayments + $returnedDeductions);
            $unpaid = max(0, $grand - $paid);

            // Skip if fully paid on or before $asOfDate
            if ($unpaid <= 0.01) {
                continue;
            }

            // Calculate overdue days (Konsinyasi tanpa jatuh tempo tidak dihitung overdue)
            if ($pt->isConsignment() && ! $pt->due_date) {
                $dueDateFormatted = '-';
                $isOverdue = false;
                $overdueDays = 0;
            } else {
                $dueDate = $pt->due_date ? Carbon::parse($pt->due_date)->startOfDay() : Carbon::parse($pt->transaction_date)->startOfDay();
                $dueDateFormatted = $dueDate->format('Y-m-d');
                $isOverdue = $asOfCarbon->greaterThan($dueDate);
                $overdueDays = $isOverdue ? (int) $dueDate->diffInDays($asOfCarbon) : 0;
            }

            // Apply overdue filter
            if ($overdueFilter === 'current' && $isOverdue) {
                continue;
            }
            if ($overdueFilter === 'overdue' && !$isOverdue) {
                continue;
            }

            // Assign aging bucket
            $bucketKey = 'current';
            if ($isOverdue) {
                if ($overdueDays <= 30) {
                    $bucketKey = 'aging_1_30';
                } elseif ($overdueDays <= 60) {
                    $bucketKey = 'aging_31_60';
                } elseif ($overdueDays <= 90) {
                    $bucketKey = 'aging_61_90';
                } else {
                    $bucketKey = 'aging_90_plus';
                }
            }

            $agingBuckets[$bucketKey] += $unpaid;

            if ($isOverdue) {
                $totalOverdue += $unpaid;
            } else {
                $totalCurrent += $unpaid;
            }

            $totalInvoices++;
            $totalGrandTotal += $grand;
            $totalPaid += $paid;
            $totalUnpaid += $unpaid;

            $supplierStatus = $pt->supplier?->isVendor()
                ? Supplier::STATUS_VENDOR
                : Supplier::STATUS_SUPPLIER;

            $invData = [
                'id'              => $pt->id,
                'transaction_no'  => $pt->transaction_no,
                'invoice_number'  => $pt->invoice_number ?: '-',
                'purchase_type'   => $pt->purchase_type,
                'date'            => Carbon::parse($pt->transaction_date)->format('Y-m-d'),
                'due_date'        => $dueDateFormatted,
                'supplier_id'     => $pt->supplier_id,
                'supplier_name'   => $pt->supplier?->name ?? 'Umum',
                'supplier_status' => $supplierStatus,
                'supplier_phone'  => $pt->supplier?->phone ?? '-',
                'grand_total'     => $grand,
                'paid_amount'     => $paid,
                'unpaid_amount'   => $unpaid,
                'is_overdue'      => $isOverdue,
                'overdue_days'    => $overdueDays,
                'bucket'          => $bucketKey,
            ];

            $invoices[] = $invData;

            // Supplier Summary Grouping
            $supId = $pt->supplier_id;
            if (!isset($supplierSummaries[$supId])) {
                $supplierSummaries[$supId] = [
                    'supplier_id'     => $supId,
                    'supplier_name'   => $pt->supplier?->name ?? 'Umum',
                    'supplier_status' => $supplierStatus,
                    'supplier_phone'  => $pt->supplier?->phone ?? '-',
                    'count_invoices'  => 0,
                    'grand_total'     => 0.0,
                    'paid_amount'     => 0.0,
                    'unpaid_amount'   => 0.0,
                    'current'         => 0.0,
                    'aging_1_30'      => 0.0,
                    'aging_31_60'     => 0.0,
                    'aging_61_90'     => 0.0,
                    'aging_90_plus'   => 0.0,
                ];
            }

            $supplierSummaries[$supId]['count_invoices']++;
            $supplierSummaries[$supId]['grand_total']   += $grand;
            $supplierSummaries[$supId]['paid_amount']   += $paid;
            $supplierSummaries[$supId]['unpaid_amount'] += $unpaid;
            $supplierSummaries[$supId][$bucketKey]       += $unpaid;
        }

        // 2. Include unpaid third-party shipping vendor payables (Hutang Ongkir / Hutang Lain-Lain)
        $shippingQuery = PurchaseTransaction::with(['shippingVendor', 'branch', 'supplierPaymentItems.supplierPayment'])
            ->where('status', 'posted')
            ->where('shipping_borne_by', 'third_party')
            ->whereNotNull('shipping_vendor_id')
            ->where('shipping_cost', '>', 0)
            ->whereDate('transaction_date', '<=', $asOfDate);

        if ($branchId) {
            $shippingQuery->where('branch_id', $branchId);
        }

        if ($supplierId) {
            $shippingQuery->where('shipping_vendor_id', $supplierId);
        }

        if ($entityType === 'vendor') {
            $shippingQuery->whereHas('shippingVendor', fn ($sq) => $sq->whereRaw('UPPER(status) = ?', [Supplier::STATUS_VENDOR]));
        } elseif ($entityType === 'supplier') {
            $shippingQuery->whereHas('shippingVendor', fn ($sq) => $sq->where(function ($w) {
                $w->whereNull('status')->orWhereRaw('UPPER(status) != ?', [Supplier::STATUS_VENDOR]);
            }));
        }

        if ($search) {
            $s = trim($search);
            $shippingQuery->where(function ($q) use ($s) {
                $q->where('transaction_no', 'LIKE', "%{$s}%")
                  ->orWhere('invoice_number', 'LIKE', "%{$s}%")
                  ->orWhere('shipping_receipt_no', 'LIKE', "%{$s}%")
                  ->orWhereHas('shippingVendor', function ($sq) use ($s) {
                      $sq->where('name', 'LIKE', "%{$s}%");
                  });
            });
        }

        foreach ($shippingQuery->orderBy('due_date', 'asc')->orderBy('transaction_date', 'asc')->get() as $pt) {
            $grand = (float) $pt->shipping_cost;
            $paidPayments = (float) $pt->supplierPaymentItems
                ->filter(function ($item) use ($asOfDate) {
                    $pay = $item->supplierPayment;

                    return $item->isShipping()
                        && $pay
                        && $pay->status === 'posted'
                        && $pay->payment_date
                        && Carbon::parse($pay->payment_date)->format('Y-m-d') <= $asOfDate;
                })
                ->sum(fn ($item) => $item->settledPayableAmount());

            $paid = min($grand, $paidPayments);
            $unpaid = max(0, $grand - $paid);

            if ($unpaid <= 0.01) {
                continue;
            }

            $dueDate = $pt->due_date ? Carbon::parse($pt->due_date)->startOfDay() : Carbon::parse($pt->transaction_date)->startOfDay();
            $dueDateFormatted = $dueDate->format('Y-m-d');
            $isOverdue = $asOfCarbon->greaterThan($dueDate);
            $overdueDays = $isOverdue ? (int) $dueDate->diffInDays($asOfCarbon) : 0;

            if ($overdueFilter === 'current' && $isOverdue) {
                continue;
            }
            if ($overdueFilter === 'overdue' && !$isOverdue) {
                continue;
            }

            $bucketKey = 'current';
            if ($isOverdue) {
                if ($overdueDays <= 30) {
                    $bucketKey = 'aging_1_30';
                } elseif ($overdueDays <= 60) {
                    $bucketKey = 'aging_31_60';
                } elseif ($overdueDays <= 90) {
                    $bucketKey = 'aging_61_90';
                } else {
                    $bucketKey = 'aging_90_plus';
                }
            }

            $agingBuckets[$bucketKey] += $unpaid;
            if ($isOverdue) {
                $totalOverdue += $unpaid;
            } else {
                $totalCurrent += $unpaid;
            }

            $totalInvoices++;
            $totalGrandTotal += $grand;
            $totalPaid += $paid;
            $totalUnpaid += $unpaid;

            $vendorId = (int) $pt->shipping_vendor_id;
            $vendorName = $pt->shippingVendor?->name ?? ($pt->shipping_carrier_name ?: 'Vendor Ekspedisi');
            $vendorStatus = $pt->shippingVendor
                ? ($pt->shippingVendor->isVendor() ? Supplier::STATUS_VENDOR : Supplier::STATUS_SUPPLIER)
                : Supplier::STATUS_VENDOR;
            $vendorPhone = $pt->shippingVendor?->phone ?? '-';

            $receiptLabel = filled($pt->shipping_receipt_no)
                ? "Resi: {$pt->shipping_receipt_no}"
                : ($pt->invoice_number ?: '-');

            $invoices[] = [
                'id'                  => $pt->id,
                'transaction_no'      => $pt->transaction_no . ' (Ongkir)',
                'invoice_number'      => $receiptLabel,
                'shipping_receipt_no' => $pt->shipping_receipt_no,
                'purchase_type'       => 'Ongkir Pihak Ke-3',
                'date'                => Carbon::parse($pt->transaction_date)->format('Y-m-d'),
                'due_date'            => $dueDateFormatted,
                'supplier_id'         => $vendorId,
                'supplier_name'       => $vendorName,
                'supplier_status'     => $vendorStatus,
                'supplier_phone'      => $vendorPhone,
                'grand_total'         => $grand,
                'paid_amount'         => $paid,
                'unpaid_amount'       => $unpaid,
                'is_overdue'          => $isOverdue,
                'overdue_days'        => $overdueDays,
                'bucket'              => $bucketKey,
            ];

            if (!isset($supplierSummaries[$vendorId])) {
                $supplierSummaries[$vendorId] = [
                    'supplier_id'     => $vendorId,
                    'supplier_name'   => $vendorName,
                    'supplier_status' => $vendorStatus,
                    'supplier_phone'  => $vendorPhone,
                    'count_invoices'  => 0,
                    'grand_total'     => 0.0,
                    'paid_amount'     => 0.0,
                    'unpaid_amount'   => 0.0,
                    'current'         => 0.0,
                    'aging_1_30'      => 0.0,
                    'aging_31_60'     => 0.0,
                    'aging_61_90'     => 0.0,
                    'aging_90_plus'   => 0.0,
                ];
            }

            $supplierSummaries[$vendorId]['count_invoices']++;
            $supplierSummaries[$vendorId]['grand_total']   += $grand;
            $supplierSummaries[$vendorId]['paid_amount']   += $paid;
            $supplierSummaries[$vendorId]['unpaid_amount'] += $unpaid;
            $supplierSummaries[$vendorId][$bucketKey]       += $unpaid;
        }

        // Sort supplier summaries by name
        usort($supplierSummaries, function ($a, $b) {
            return strcmp($a['supplier_name'], $b['supplier_name']);
        });

        return [
            'as_of_date'         => $asOfDate,
            'branch_id'          => $branchId,
            'branch_name'        => $branch ? $branch->name : 'Semua Cabang',
            'supplier_id'        => $supplierId,
            'supplier_name'      => $supplier ? $supplier->name : 'Semua Supplier / Vendor',
            'entity_type'        => $entityType,
            'entity_type_label'  => $entityTypeLabel,
            'overdue_filter'     => $overdueFilter,
            'mode'               => $mode,
            'search'             => $search,
            'invoices'           => $invoices,
            'suppliers'          => array_values($supplierSummaries),
            'total_invoices'     => $totalInvoices,
            'total_grand_total'  => $totalGrandTotal,
            'total_paid'         => $totalPaid,
            'total_unpaid'       => $totalUnpaid,
            'total_current'      => $totalCurrent,
            'total_overdue'      => $totalOverdue,
            'aging_buckets'      => $agingBuckets,
        ];
    }
}
