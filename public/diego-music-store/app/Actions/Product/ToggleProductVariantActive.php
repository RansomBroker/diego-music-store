<?php

namespace App\Actions\Product;

use App\Helpers\BranchHelper;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\ProductAvailableNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ToggleProductVariantActive
{
    /**
     * Toggle ProductVariant active status and dispatch "Produk Tersedia" notification
     * ONLY on transition from inactive (false) -> active (true), strictly scoped to the branch.
     */
    public function execute(ProductVariant $variant, bool $isActive, ?int $branchId = null): ProductVariant
    {
        $targetBranchId = $branchId;
        if (! $targetBranchId && auth()->check()) {
            try {
                $targetBranchId = BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $targetBranchId = null;
            }
        }
        if (! $targetBranchId) {
            $targetBranchId = ProductBranchStock::where('product_variant_id', $variant->id)->value('branch_id');
        }

        return DB::transaction(function () use ($variant, $isActive, $targetBranchId): ProductVariant {
            $lockedVariant = ProductVariant::with('product')->lockForUpdate()->findOrFail($variant->id);
            $wasActive = (bool) $lockedVariant->is_active;

            $lockedVariant->update(['is_active' => $isActive]);

            if ($isActive && $lockedVariant->product && ! $lockedVariant->product->is_active) {
                $lockedVariant->product->update(['is_active' => true]);
            }

            // Only notify when transitioning from inactive -> active
            if (! $wasActive && $isActive) {
                $branchStock = $targetBranchId
                    ? ProductBranchStock::where('product_variant_id', $lockedVariant->id)
                        ->where('branch_id', (int) $targetBranchId)
                        ->first()
                    : null;

                $displayName = $branchStock?->branch_product_name
                    ?: trim(($lockedVariant->product?->name ?? 'Produk') . ($lockedVariant->name && $lockedVariant->name !== 'Default' ? ' - ' . $lockedVariant->name : ''));
                $branchSku = $branchStock?->branch_sku ?: $lockedVariant->sku;

                $recipients = User::query()
                    ->where('is_active', true)
                    ->when($targetBranchId, function ($q) use ($targetBranchId) {
                        $q->where(function ($sub) use ($targetBranchId) {
                            $sub->whereHas('employee', fn ($eq) => $eq->where('branch_id', (int) $targetBranchId)->where('is_active', true))
                                ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', (int) $targetBranchId));
                        });
                    })
                    ->get()
                    ->unique('id')
                    ->values();

                if ($recipients->isNotEmpty()) {
                    Notification::send(
                        $recipients,
                        new ProductAvailableNotification(
                            $lockedVariant,
                            $targetBranchId ? (int) $targetBranchId : null,
                            $displayName,
                            $branchSku
                        )
                    );
                }
            }

            return $lockedVariant->fresh(['product']);
        });
    }
}

