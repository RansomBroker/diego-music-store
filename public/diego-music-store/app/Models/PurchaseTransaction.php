<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_no',
        'transaction_date',
        'po_id',
        'supplier_id',
        'branch_id',
        'warehouse_id',
        'purchase_type', // Tunai, Kredit
        'payment_account_id',
        'invoice_number',
        'delivery_note_number',
        'invoice_date',
        'due_date',
        'subtotal',
        'discount',
        'discount_type',
        'discount_value',
        'shipping_cost',
        'other_cost',
        'tax_amount', // PPN
        'pph_amount', // PPh
        'grand_total',
        'status', // draft, posted, cancelled
        'shipping_borne_by',
        'shipping_carrier_name',
        'shipping_receipt_no',
        'shipping_vendor_id',
        'shipping_payment_account_id',
        'posted_at',
        'journal_no',
        'journal_entry_id',
        'created_by',
        'enable_tax',
        'enable_item_discount',
        'item_discount_type',
        'tax_invoice_no',
        'down_payment_amount',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'subtotal' => 'integer',
        'discount' => 'integer',
        'discount_value' => 'integer',
        'shipping_cost' => 'integer',
        'other_cost' => 'integer',
        'tax_amount' => 'integer',
        'pph_amount' => 'integer',
        'grand_total' => 'integer',
        'down_payment_amount' => 'integer',
        'enable_tax' => 'boolean',
        'enable_item_discount' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($pt) {
            if (empty($pt->transaction_no)) {
                $pt->transaction_no = static::generateTransactionNo();
            }
        });
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public static function generateTransactionNo(?int $branchId = null): string
    {
        if ($branchId === null && auth()->check()) {
            try {
                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $branchId = null;
            }
        }

        $date = now()->format('Ymd');
        $branchTag = Sale::resolveBranchInvoiceTag($branchId);
        $prefix = $branchTag !== '' ? 'PT-' . $branchTag . '-' . $date . '-' : 'PT-' . $date . '-';

        $lastPt = static::where('transaction_no', 'like', $prefix . '%')
            ->orderBy('transaction_no', 'desc')
            ->first();

        if ($lastPt) {
            $lastNum = intval(substr($lastPt->transaction_no, strlen($prefix)));
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'warehouse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseTransactionDetail::class);
    }

    public function supplierPaymentItems(): HasMany
    {
        return $this->hasMany(SupplierPaymentItem::class);
    }

    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public const TYPE_TUNAI = 'Tunai';
    public const TYPE_KREDIT = 'Kredit';
    public const TYPE_KONSINYASI = 'Konsinyasi';

    public function isConsignment(): bool
    {
        return $this->purchase_type === self::TYPE_KONSINYASI;
    }

    public function isPayableType(): bool
    {
        return in_array($this->purchase_type, [self::TYPE_KREDIT, self::TYPE_KONSINYASI], true);
    }

    /**
     * Get the remaining unpaid balance for this credit or consignment purchase transaction.
     */
    public function getRemainingUnpaidAmount(): int
    {
        if (! $this->isPayableType()) {
            return 0;
        }

        // Sum up all payments made for this purchase (goods invoice) from POSTED payments
        $paid = $this->supplierPaymentItems()
            ->where(function ($q) {
                $q->where('item_type', SupplierPaymentItem::TYPE_PURCHASE)
                    ->orWhereNull('item_type');
            })
            ->whereHas('supplierPayment', function ($query) {
                $query->where('status', 'posted');
            })
            ->sum('amount_paid');

        // Deduct posted purchase returns that reduce payable (invoice_deduction & consignment)
        $returnedDeductions = $this->purchaseReturns()
            ->where('status', 'posted')
            ->whereIn('return_type', ['invoice_deduction', 'consignment'])
            ->sum('total_amount');

        return max(0, $this->grand_total - ($this->down_payment_amount ?? 0) - $paid - $returnedDeductions);
    }

    /**
     * Get the remaining unpaid balance for third-party shipping vendor cost on this purchase transaction.
     */
    public function getRemainingShippingUnpaidAmount(): int
    {
        if (($this->shipping_borne_by ?? 'self_direct') !== 'third_party' || ! $this->shipping_vendor_id || (int) $this->shipping_cost <= 0) {
            return 0;
        }

        $settled = (int) $this->supplierPaymentItems()
            ->where('item_type', SupplierPaymentItem::TYPE_SHIPPING)
            ->whereHas('supplierPayment', function ($query) {
                $query->where('status', 'posted');
            })
            ->selectRaw('COALESCE(SUM(amount_paid - adjustment_amount), 0) as total_settled')
            ->value('total_settled');

        return max(0, (int) $this->shipping_cost - $settled);
    }

    public function shippingPaymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'shipping_payment_account_id');
    }

    public function shippingVendor(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'shipping_vendor_id');
    }
}
