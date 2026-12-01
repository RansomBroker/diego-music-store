<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPaymentItem extends Model
{
    use HasFactory;

    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_SHIPPING = 'shipping';

    protected $fillable = [
        'supplier_payment_id',
        'purchase_transaction_id',
        'item_type',
        'amount_due',
        'amount_paid',
    ];

    protected $casts = [
        'amount_due' => 'integer',
        'amount_paid' => 'integer',
    ];

    public function isShipping(): bool
    {
        return ($this->item_type ?? self::TYPE_PURCHASE) === self::TYPE_SHIPPING;
    }

    public function supplierPayment(): BelongsTo
    {
        return $this->belongsTo(SupplierPayment::class);
    }

    public function purchaseTransaction(): BelongsTo
    {
        return $this->belongsTo(PurchaseTransaction::class);
    }
}
