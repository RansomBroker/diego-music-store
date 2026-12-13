<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_invoice_id',
        'product_variant_id',
        'unit_id',
        'quantity',
        'price',
        'discount_type',
        'discount_value',
        'discount_amount',
        'subtotal',
        'unit_hpp',
        'cogs_total',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'integer',
        'discount_value' => 'integer',
        'discount_amount' => 'integer',
        'subtotal' => 'integer',
        'unit_hpp' => 'integer',
        'cogs_total' => 'integer',
    ];

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
