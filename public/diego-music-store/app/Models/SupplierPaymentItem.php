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
        'adjustment_amount',
        'is_final_settlement',
    ];

    protected $casts = [
        'amount_due' => 'integer',
        'amount_paid' => 'integer',
        'adjustment_amount' => 'integer',
        'is_final_settlement' => 'boolean',
    ];

    public function isShipping(): bool
    {
        return ($this->item_type ?? self::TYPE_PURCHASE) === self::TYPE_SHIPPING;
    }

    /**
     * Resolve adjustment amount & final settlement flag for a payment line item.
     *
     * - For shipping items:
     *   - amount_paid > amount_due  => adjustment = +(amount_paid - amount_due), is_final_settlement = true
     *   - amount_paid < amount_due && is_final_settlement => adjustment = -(amount_due - amount_paid)
     *   - otherwise => adjustment = 0
     *
     * @return array{adjustment_amount: int, is_final_settlement: bool}
     */
    public static function resolveShippingAdjustment(string $itemType, int $amountDue, int $amountPaid, bool $isFinalSettlement = false): array
    {
        if ($itemType !== self::TYPE_SHIPPING || $amountDue <= 0) {
            return [
                'adjustment_amount' => 0,
                'is_final_settlement' => false,
            ];
        }

        if ($amountPaid > $amountDue) {
            return [
                'adjustment_amount' => $amountPaid - $amountDue,
                'is_final_settlement' => true,
            ];
        }

        if ($amountPaid < $amountDue && $isFinalSettlement) {
            return [
                'adjustment_amount' => $amountPaid - $amountDue,
                'is_final_settlement' => true,
            ];
        }

        return [
            'adjustment_amount' => 0,
            'is_final_settlement' => $amountPaid === $amountDue,
        ];
    }

    /**
     * Principal payable amount settled by this item (reduces Utang Dagang / Utang Ongkir).
     */
    public function settledPayableAmount(): int
    {
        return max(0, (int) $this->amount_paid - (int) ($this->adjustment_amount ?? 0));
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
