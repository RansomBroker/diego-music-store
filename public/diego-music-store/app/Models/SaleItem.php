<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    public const OPERATIONAL_TYPES = [
        'operasional_toko' => 'Operasional Toko',
        'complimentary' => 'Complimentary',
        'csr' => 'CSR',
    ];

    protected $fillable = [
        'sale_id',
        'product_variant_id',
        'quantity',
        'unit_price',
        'discount_amount',
        'total_price',
        'unit_hpp',
        'cogs_total',
        'notes',
        'operational_type',
        'sales_rep_id',
        'technician_id',
        'pricing_tier_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'discount_amount' => 'integer',
        'total_price' => 'integer',
        'unit_hpp' => 'integer',
        'cogs_total' => 'integer',
        'technician_id' => 'integer',
        'pricing_tier_id' => 'integer',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function productVariant(): BelongsTo
    {
        return $this->variant();
    }

    public function returnItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SalesReturnItem::class, 'sale_item_id');
    }

    public function getReturnedQtyAttribute(): int
    {
        return $this->returnItems()->sum('quantity');
    }

    public function getAvailableQtyForReturnAttribute(): int
    {
        return max(0, $this->quantity - $this->returned_qty);
    }

    public function salesRep(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function pricingTier(): BelongsTo
    {
        return $this->belongsTo(PricingTier::class, 'pricing_tier_id');
    }

    public function isOperational(): bool
    {
        return filled($this->operational_type);
    }

    public function getOperationalTypeLabelAttribute(): ?string
    {
        if (! $this->isOperational()) {
            return null;
        }

        $code = (string) $this->operational_type;
        $branchId = $this->relationLoaded('sale')
            ? $this->sale?->branch_id
            : ($this->sale_id ? Sale::query()->whereKey($this->sale_id)->value('branch_id') : null);

        $resolved = OperationalType::resolveByCodeForBranch($code, $branchId ? (int) $branchId : null);
        if ($resolved) {
            return $resolved->name;
        }

        return self::OPERATIONAL_TYPES[$code] ?? \Illuminate\Support\Str::headline($code);
    }
}
