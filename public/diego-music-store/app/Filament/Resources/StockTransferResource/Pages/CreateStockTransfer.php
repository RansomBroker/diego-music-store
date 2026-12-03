<?php

namespace App\Filament\Resources\StockTransferResource\Pages;

use App\Filament\Resources\StockTransferResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use App\Models\StockTransfer;

class CreateStockTransfer extends CreateRecord
{
    protected static string $resource = StockTransferResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['transfer_number'] = StockTransfer::generateTransferNumber();
        $data['total_qty'] = 0;
        $data['total_cost'] = 0;
        $data['status'] = 'DRAFT';

        return $data;
    }

    protected function afterCreate(): void
    {
        $items = $this->record->items()->get();
        $this->record->update([
            'total_qty' => (int) $items->sum('qty'),
            'total_cost' => (float) $items->sum('total_cost'),
        ]);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Simpan Draft');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
