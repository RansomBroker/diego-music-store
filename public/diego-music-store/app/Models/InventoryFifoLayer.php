<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryFifoLayer extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'product_variant_id',
        'qty_initial',
        'qty_remaining',
        'unit_cost',
        'received_at',
        'source_type',
        'source_id',
        'stock_movement_id',
        'notes',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'product_variant_id' => 'integer',
        'qty_initial' => 'integer',
        'qty_remaining' => 'integer',
        'unit_cost' => 'integer',
        'received_at' => 'datetime',
        'source_id' => 'integer',
        'stock_movement_id' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockMovementFifoAllocation::class, 'fifo_layer_id');
    }

    public function getRemainingValueAttribute(): int
    {
        return (int) $this->qty_remaining * (int) $this->unit_cost;
    }
}

