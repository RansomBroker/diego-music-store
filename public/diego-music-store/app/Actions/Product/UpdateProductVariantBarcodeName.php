<?php

namespace App\Actions\Product;

use App\Models\ProductVariant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateProductVariantBarcodeName
{
    /**
     * Update the short barcode label name for a product variant.
     * Enforces active branch visibility when $branchId is supplied.
     */
    public function execute(ProductVariant $variant, ?string $barcodeName, ?int $branchId = null): ProductVariant
    {
        if ($branchId !== null && ! $variant->branchStocks()->where('branch_id', $branchId)->exists()) {
            throw new AuthorizationException('Varian produk tidak terdaftar pada cabang aktif.');
        }

        $cleaned = trim((string) ($barcodeName ?? ''));
        $normalized = $cleaned !== '' ? mb_substr($cleaned, 0, 120) : null;

        return DB::transaction(function () use ($variant, $normalized): ProductVariant {
            $variant->update([
                'barcode_name' => $normalized,
            ]);

            return $variant->refresh();
        });
    }
}

