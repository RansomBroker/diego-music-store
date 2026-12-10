<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'branch_id',
        'created_by_id',
        'po_number',
        'currency',
        'payment_term',
        'order_date',
        'eta_date',
        'status', // draft, approved, closed
        'total_amount',
        'discount_amount',
        'discount_type',
        'discount_value',
        'other_cost',
        'tax_mode', // GLOBAL, ITEM
        'tax_rate',
        'tax_amount',
        'grand_total',
        'shipping_borne_by',
        'shipping_carrier_name',
        'shipping_receipt_no',
        'shipping_vendor_id',
        'shipping_payment_account_id',
        'notes',
        'enable_tax',
        'enable_item_discount',
        'item_discount_type',
        'dp_amount',
        'dp_account_id',
        'dp_paid_at',
        'dp_journal_no',
        'dp_journal_entry_id',
        'dp_reference_no',
        'dp_notes',
    ];

    protected $casts = [
        'order_date' => 'date',
        'eta_date' => 'date',
        'dp_paid_at' => 'date',
        'dp_amount' => 'integer',
        'total_amount' => 'integer',
        'discount_amount' => 'integer',
        'discount_value' => 'integer',
        'other_cost' => 'integer',
        'tax_rate' => 'integer',
        'tax_amount' => 'integer',
        'grand_total' => 'integer',
        'enable_tax' => 'boolean',
        'enable_item_discount' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($purchaseOrder) {
            if (empty($purchaseOrder->po_number)) {
                $purchaseOrder->po_number = static::generatePoNumber();
            }
        });
    }

    public function dpJournalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'dp_journal_entry_id');
    }

    public static function generatePoNumber(?int $branchId = null): string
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
        $prefix = $branchTag !== '' ? 'PO-' . $branchTag . '-' . $date . '-' : 'PO-' . $date . '-';

        $lastPo = static::where('po_number', 'like', $prefix . '%')
            ->orderBy('po_number', 'desc')
            ->first();

        if ($lastPo) {
            $lastNum = intval(substr($lastPo->po_number, strlen($prefix)));
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function purchaseTransactions(): HasMany
    {
        return $this->hasMany(PurchaseTransaction::class, 'po_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function shippingPaymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'shipping_payment_account_id');
    }

    public function shippingVendor(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'shipping_vendor_id');
    }

    public function dpAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'dp_account_id');
    }

    public function hasPostedDp(): bool
    {
        return !empty($this->dp_journal_entry_id) || !empty($this->dp_journal_no);
    }

    public function getAllocatedDpAmount(?int $excludePurchaseTransactionId = null): int
    {
        $query = $this->purchaseTransactions()
            ->where('status', '!=', 'cancelled');

        if ($excludePurchaseTransactionId !== null) {
            $query->where('id', '!=', $excludePurchaseTransactionId);
        }

        return (int) $query->sum('down_payment_amount');
    }

    public function getRemainingDpAmount(?int $excludePurchaseTransactionId = null): int
    {
        if (!$this->hasPostedDp() && intval($this->dp_amount ?? 0) <= 0) {
            return 0;
        }

        $totalDp = intval($this->dp_amount ?? 0);
        if ($totalDp <= 0) {
            return 0;
        }

        return max(0, $totalDp - $this->getAllocatedDpAmount($excludePurchaseTransactionId));
    }

    public function getRemainingDpAmountAttribute(): int
    {
        return $this->getRemainingDpAmount();
    }
}
