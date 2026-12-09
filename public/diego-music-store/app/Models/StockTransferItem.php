<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_transfer_id',
        'product_variant_id',
        'qty',
        'qty_received',
        'discrepancy_qty',
        'discrepancy_status',
        'discrepancy_note',
        'sku_rule_detected',
        'sku_resolution_action',
        'resolved_branch_sku',
        'resolved_destination_variant_id',
        'resolution_note',
        'unit_cost',
        'total_cost',
    ];

    protected $casts = [
        'qty' => 'integer',
        'qty_received' => 'integer',
        'discrepancy_qty' => 'integer',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    /**
     * Get the parent stock transfer.
     */
    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
    }

    /**
     * Get the product variant.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
