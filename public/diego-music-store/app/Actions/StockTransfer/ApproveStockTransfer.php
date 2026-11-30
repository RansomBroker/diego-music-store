<?php

namespace App\Actions\StockTransfer;

use App\Models\StockTransfer;
use Exception;
use Illuminate\Support\Facades\DB;

class ApproveStockTransfer
{
    /**
     * Approve transfer from PENDING and automatically move to IN_TRANSIT
     * so the receiving branch can confirm receipt upon arrival.
     */
    public function execute(StockTransfer $transfer): StockTransfer
    {
        if ($transfer->status !== 'PENDING') {
            throw new Exception("Hanya transfer dengan status PENDING yang dapat disetujui (approve).");
        }

        return DB::transaction(function () use ($transfer) {
            $now = now();
            $transfer->update([
                'status' => 'IN_TRANSIT',
                'approved_at' => $now,
                'in_transit_at' => $now,
            ]);

            return $transfer;
        });
    }
}
