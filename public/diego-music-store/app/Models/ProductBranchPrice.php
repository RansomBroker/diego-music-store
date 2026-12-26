<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBranchPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'branch_id',
        'price',
        'cost_price',
        'hpp',
        'discount_value',
        'discount_type',
        'tax_value',
        'tax_type',
        'allow_manual_discount',
    ];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'hpp' => 'integer',
        'discount_value' => 'float',
        'tax_value' => 'float',
        'allow_manual_discount' => 'boolean',
    ];

    /**
     * Get the product variant.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Get the branch.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
