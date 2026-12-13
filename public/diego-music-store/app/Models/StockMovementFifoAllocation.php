<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovementFifoAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_movement_id',
        'fifo_layer_id',
        'branch_id',
        'product_variant_id',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected $casts = [
        'stock_movement_id' => 'integer',
        'fifo_layer_id' => 'integer',
        'branch_id' => 'integer',
        'product_variant_id' => 'integer',
        'quantity' => 'integer',
        'unit_cost' => 'integer',
        'total_cost' => 'integer',
    ];

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    public function fifoLayer(): BelongsTo
    {
        return $this->belongsTo(InventoryFifoLayer::class, 'fifo_layer_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}

