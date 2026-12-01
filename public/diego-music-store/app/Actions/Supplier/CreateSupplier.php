<?php

namespace App\Actions\Supplier;

use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class CreateSupplier
{
    /**
     * Execute the action to create a supplier.
     *
     * @param  array<string, mixed>  $data
     * @return Supplier
     */
    public function execute(array $data): Supplier
    {
        $status = strtoupper((string) ($data['status'] ?? Supplier::STATUS_SUPPLIER));
        if ($status === Supplier::STATUS_VENDOR) {
            $code = trim((string) ($data['payable_account_code'] ?? ''));
            $data['payable_account_code'] = array_key_exists($code, Supplier::vendorPayableAccountOptions())
                ? $code
                : Supplier::PAYABLE_CODE_OTHER;
        } else {
            $data['payable_account_code'] = null;
        }

        return DB::transaction(function () use ($data) {
            return Supplier::create($data);
        });
    }
}
