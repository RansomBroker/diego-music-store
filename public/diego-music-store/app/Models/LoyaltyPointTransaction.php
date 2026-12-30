<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyPointTransaction extends Model
{
    use HasFactory;

    public const TYPE_EARN = 'earn';
    public const TYPE_REDEEM = 'redeem';
    public const TYPE_MANUAL_ADD = 'manual_add';
    public const TYPE_MANUAL_DEDUCT = 'manual_deduct';
    public const TYPE_MANUAL_SET = 'manual_set';
    public const TYPE_RETURN_CLAWBACK = 'return_clawback';
    public const TYPE_SALE_VOID_REVERSAL = 'sale_void_reversal';
    public const TYPE_SALE_EDIT_REVERSAL = 'sale_edit_reversal';

    protected $fillable = [
        'branch_id',
        'customer_id',
        'customer_branch_loyalty_id',
        'sale_id',
        'sales_return_id',
        'type',
        'points',
        'balance_before',
        'balance_after',
        'monetary_value',
        'description',
        'created_by',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'customer_id' => 'integer',
        'customer_branch_loyalty_id' => 'integer',
        'sale_id' => 'integer',
        'sales_return_id' => 'integer',
        'points' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
        'monetary_value' => 'integer',
        'created_by' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(CustomerBranchLoyalty::class, 'customer_branch_loyalty_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForBranch(Builder $query, int $branchId): Builder
    {
        return $query->where('branch_id', $branchId);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_EARN => 'Dapat Poin',
            self::TYPE_REDEEM => 'Tukar Poin',
            self::TYPE_MANUAL_ADD => 'Tambah Manual',
            self::TYPE_MANUAL_DEDUCT => 'Kurang Manual',
            self::TYPE_MANUAL_SET => 'Set Saldo Awal/Manual',
            self::TYPE_RETURN_CLAWBACK => 'Penarikan Retur',
            self::TYPE_SALE_VOID_REVERSAL => 'Pembatalan Transaksi',
            self::TYPE_SALE_EDIT_REVERSAL => 'Koreksi Edit Transaksi',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->typeLabel();
    }
}

