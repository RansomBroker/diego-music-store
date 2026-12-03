<?php

namespace App\Filament\Resources\StockTransferResource\Pages;

use App\Filament\Resources\StockTransferResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStockTransfer extends EditRecord
{
    protected static string $resource = StockTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn ($record) => in_array($record->status, ['DRAFT']) && StockTransferResource::canDelete($record)),
        ];
    }

    protected function afterSave(): void
    {
        $items = $this->record->items()->get();
        $this->record->update([
            'total_qty' => (int) $items->sum('qty'),
            'total_cost' => (float) $items->sum('total_cost'),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
