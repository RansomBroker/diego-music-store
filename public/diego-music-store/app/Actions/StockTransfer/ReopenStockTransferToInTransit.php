<?php

namespace App\Actions\StockTransfer;

use App\Actions\PosOtp\VerifyPosCheckoutOtp;
use App\Helpers\PosOtpHelper;
use App\Models\InventoryFifoLayer;
use App\Models\PosActionOtpLog;
use App\Models\ProductBranchStock;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReopenStockTransferToInTransit
{
    public function __construct(
        private readonly RevertStockTransferEffects $revertEffects,
    ) {}

    /**
     * Hard gate check: true if any item from this COMPLETED transfer has been sold or consumed in the destination branch.
     */
    public static function hasConsumedInboundStock(StockTransfer $transfer): bool
    {
        if ($transfer->status !== 'COMPLETED' || ! $transfer->to_branch_id) {
            return false;
        }

        $consumedLayerExists = InventoryFifoLayer::query()
            ->where('source_type', StockTransfer::class)
            ->where('source_id', $transfer->id)
            ->where('branch_id', $transfer->to_branch_id)
            ->where(function ($q): void {
                $q->whereColumn('qty_remaining', '<', 'qty_initial')
                    ->orWhereHas('allocations');
            })
            ->exists();

        if ($consumedLayerExists) {
            return true;
        }

        $transfer->loadMissing('items');
        $destVariantIds = [];
        foreach ($transfer->items as $item) {
            $destVariantId = (int) ($item->resolved_destination_variant_id ?: $item->product_variant_id);
            $qtyReceived = (int) ($item->qty_received !== null ? $item->qty_received : $item->qty);
            if ($destVariantId <= 0 || $qtyReceived <= 0) {
                continue;
            }
            $destVariantIds[] = $destVariantId;
            $currentStock = (int) ProductBranchStock::where('branch_id', $transfer->to_branch_id)
                ->where('product_variant_id', $destVariantId)
                ->value('stock');
            if ($currentStock < $qtyReceived) {
                return true;
            }
        }

        $destVariantIds = array_values(array_unique($destVariantIds));
        if ($destVariantIds !== []) {
            $maxTransferInId = StockMovement::query()
                ->where('reference_type', StockTransfer::class)
                ->where('reference_id', $transfer->id)
                ->where('branch_id', $transfer->to_branch_id)
                ->where('type', 'in')
                ->max('id');

            $saleAfterTransfer = StockMovement::query()
                ->where('branch_id', $transfer->to_branch_id)
                ->where('type', 'out')
                ->where('reference_type', Sale::class)
                ->whereIn('product_variant_id', $destVariantIds)
                ->when(
                    $maxTransferInId,
                    fn ($q) => $q->where('id', '>', (int) $maxTransferInId),
                    fn ($q) => $transfer->completed_at ? $q->where('created_at', '>=', $transfer->completed_at) : $q->whereRaw('1 = 0'),
                )
                ->exists();

            if ($saleAfterTransfer) {
                return true;
            }
        }

        return false;
    }

    public static function resetItemReceivingFields(StockTransfer $transfer): void
    {
        $transfer->items()->update([
            'qty_received' => null,
            'discrepancy_qty' => 0,
            'discrepancy_status' => null,
            'discrepancy_note' => null,
            'sku_rule_detected' => null,
            'sku_resolution_action' => null,
            'resolved_branch_sku' => null,
            'resolved_destination_variant_id' => null,
            'resolution_note' => null,
        ]);
    }

    /**
     * Revert a COMPLETED transfer back to IN_TRANSIT so the destination branch can re-receive it cleanly via UI.
     */
    public function execute(StockTransfer $transfer, ?string $otpCode = null, ?User $actor = null): StockTransfer
    {
        if ($transfer->status !== 'COMPLETED') {
            throw new Exception('Hanya transfer dengan status COMPLETED yang dapat dibatalkan penerimaannya.');
        }

        if (self::hasConsumedInboundStock($transfer)) {
            throw new Exception('Penerimaan transfer tidak dapat dibatalkan karena barang yang ditransfer sudah terjual atau terpakai di cabang tujuan.');
        }

        $actor ??= Auth::user();
        $verifiedOtp = null;
        if ($actor && PosOtpHelper::requiresOtp($actor)) {
            $verifiedOtp = app(VerifyPosCheckoutOtp::class)->validateCode((string) ($otpCode ?? ''));
        }

        return DB::transaction(function () use ($transfer, $verifiedOtp, $actor): StockTransfer {
            $this->revertEffects->execute($transfer);
            self::resetItemReceivingFields($transfer);

            $transfer->update([
                'status' => 'IN_TRANSIT',
                'completed_at' => null,
                'received_by' => null,
            ]);

            if ($verifiedOtp) {
                PosActionOtpLog::create([
                    'pos_action_otp_id' => $verifiedOtp->id,
                    'user_id' => $actor?->id,
                    'branch_id' => $transfer->to_branch_id ?: $transfer->from_branch_id,
                    'action' => 'reopen_stock_transfer',
                    'sale_id' => null,
                    'invoice_number' => $transfer->transfer_number,
                    'used_at' => now(),
                ]);
            }

            return $transfer->fresh(['items', 'fromBranch', 'toBranch']);
        });
    }
}
