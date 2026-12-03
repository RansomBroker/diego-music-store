<?php

namespace App\Filament\Resources\StockTransferResource\Pages;

use App\Filament\Resources\StockTransferResource;
use App\Models\StockTransfer;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStockTransfers extends ListRecords
{
    protected static string $resource = StockTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat Transfer Antar Cabang')
                ->modalHeading('Buat Transfer Antar Cabang')
                ->modalSubmitActionLabel('Simpan Draft')
                ->modalWidth('5xl')
                ->mutateFormDataUsing(function (array $data): array {
                    $data['transfer_number'] = StockTransfer::generateTransferNumber();
                    $data['total_qty'] = 0;
                    $data['total_cost'] = 0;
                    $data['status'] = 'DRAFT';

                    return $data;
                })
                ->after(function (StockTransfer $record): void {
                    $items = $record->items()->get();
                    $record->update([
                        'total_qty' => (int) $items->sum('qty'),
                        'total_cost' => (float) $items->sum('total_cost'),
                    ]);
                }),
        ];
    }
}
