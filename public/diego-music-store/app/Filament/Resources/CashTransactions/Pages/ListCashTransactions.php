<?php

namespace App\Filament\Resources\CashTransactions\Pages;

use App\Actions\CashManagement\CreateCashTransaction as CreateActionClass;
use App\Filament\Resources\CashTransactions\CashTransactionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListCashTransactions extends ListRecords
{
    protected static string $resource = CashTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('4xl')
                ->using(fn (array $data): Model => app(CreateActionClass::class)->execute($data))
                ->successNotificationTitle('Transaksi Kas & Bank berhasil dibuat.'),
        ];
    }
}
