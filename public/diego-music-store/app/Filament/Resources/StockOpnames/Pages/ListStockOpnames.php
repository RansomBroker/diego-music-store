<?php

namespace App\Filament\Resources\StockOpnames\Pages;

use App\Actions\StockOpname\CreateStockOpname as CreateStockOpnameAction;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListStockOpnames extends ListRecords
{
    protected static string $resource = StockOpnameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('7xl')
                ->using(fn (array $data): Model => app(CreateStockOpnameAction::class)->execute($data))
                ->successNotificationTitle('Stok Opname berhasil dibuat.'),
        ];
    }
}
