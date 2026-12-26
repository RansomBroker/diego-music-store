<?php

namespace App\Actions\OperationalType;

use App\Models\OperationalType;
use App\Models\SaleItem;
use InvalidArgumentException;

class DeleteOperationalType
{
    public function execute(OperationalType $operationalType): void
    {
        $isUsed = SaleItem::query()
            ->where('operational_type', $operationalType->code)
            ->whereHas('sale', fn ($q) => $q->where('branch_id', $operationalType->branch_id))
            ->exists();

        if ($isUsed) {
            throw new InvalidArgumentException(
                "Jenis operasional '{$operationalType->name}' sudah digunakan pada transaksi. Nonaktifkan saja daripada menghapus."
            );
        }

        $operationalType->delete();
    }
}

