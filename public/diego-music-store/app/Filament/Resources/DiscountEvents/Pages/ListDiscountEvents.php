<?php

namespace App\Filament\Resources\DiscountEvents\Pages;

use App\Actions\DiscountEvent\SaveDiscountEvent;
use App\Filament\Resources\DiscountEvents\DiscountEventResource;
use App\Models\DiscountEvent;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDiscountEvents extends ListRecords
{
    protected static string $resource = DiscountEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('xl')
                ->using(fn (array $data): DiscountEvent => app(SaveDiscountEvent::class)->execute($data)),
        ];
    }
}

