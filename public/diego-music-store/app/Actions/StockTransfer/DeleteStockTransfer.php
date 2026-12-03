<?php

namespace App\Actions\StockTransfer;

use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;

class DeleteStockTransfer
{
    public function __construct(
        private readonly RevertStockTransferEffects $revertEffects,
    ) {}

    /**
     * Delete a StockTransfer in any status.
     * If COMPLETED, automatically reverts branch stocks, stock movements, and dual journals first.
     */
    public function execute(StockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer): void {
            if ($transfer->status === 'COMPLETED') {
                $this->revertEffects->execute($transfer);
            }

            $transfer->items()->delete();
            $transfer->delete();
        });
    }
}

