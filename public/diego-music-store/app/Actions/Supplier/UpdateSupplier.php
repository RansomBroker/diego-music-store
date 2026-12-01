<?php

namespace App\Actions\Supplier;

use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class UpdateSupplier
{
    /**
     * Execute the action to update a supplier.
     *
     * @param  Supplier  $supplier
     * @param  array<string, mixed>  $data
     * @return Supplier
     */
    public function execute(Supplier $supplier, array $data): Supplier
    {
        $status = strtoupper((string) ($data['status'] ?? $supplier->status ?? Supplier::STATUS_SUPPLIER));
        if ($status === Supplier::STATUS_VENDOR) {
            $code = trim((string) ($data['payable_account_code'] ?? $supplier->payable_account_code ?? ''));
            $data['payable_account_code'] = array_key_exists($code, Supplier::vendorPayableAccountOptions())
                ? $code
                : Supplier::PAYABLE_CODE_OTHER;
        } else {
            $data['payable_account_code'] = null;
        }

        return DB::transaction(function () use ($supplier, $data) {
            $supplier->update($data);
            return $supplier;
        });
    }
}
