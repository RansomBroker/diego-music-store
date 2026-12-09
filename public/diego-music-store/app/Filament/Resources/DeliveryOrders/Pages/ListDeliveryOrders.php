<?php

namespace App\Filament\Resources\DeliveryOrders\Pages;

use App\Actions\DeliveryOrder\CreateDeliveryOrder as CreateDeliveryOrderAction;
use App\Filament\Resources\DeliveryOrders\DeliveryOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListDeliveryOrders extends ListRecords
{
    protected static string $resource = DeliveryOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat DO Masuk')
                ->modalWidth('7xl')
                ->using(fn (array $data): Model => app(CreateDeliveryOrderAction::class)->execute($data))
                ->successNotificationTitle('Surat Jalan (DO) berhasil dibuat.'),
        ];
    }
}
