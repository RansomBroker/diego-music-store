<?php

namespace App\Filament\Resources\DiscountEvents;

use App\Filament\Concerns\HasResourcePermissions;
use App\Filament\Resources\DiscountEvents\Pages\ListDiscountEvents;
use App\Filament\Resources\DiscountEvents\Schemas\DiscountEventForm;
use App\Filament\Resources\DiscountEvents\Tables\DiscountEventsTable;
use App\Helpers\BranchHelper;
use App\Models\DiscountEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DiscountEventResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.discount_events';

    protected static ?string $model = DiscountEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Event Diskon';

    protected static ?string $modelLabel = 'Event Diskon';

    protected static ?string $pluralModelLabel = 'Event Diskon';

    public static function getNavigationGroup(): ?string
    {
        return 'Master Data';
    }

    public static function form(Schema $schema): Schema
    {
        return DiscountEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiscountEventsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! auth()->check()) {
            return $query;
        }

        $activeBranchId = BranchHelper::getActiveBranchId();

        return $query->where('branch_id', $activeBranchId);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscountEvents::route('/'),
        ];
    }
}

