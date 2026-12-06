<?php

namespace App\Filament\Resources\PricingTiers;

use App\Filament\Resources\PricingTiers\Pages\ListPricingTiers;
use App\Filament\Resources\PricingTiers\Schemas\PricingTierForm;
use App\Filament\Resources\PricingTiers\Tables\PricingTiersTable;
use App\Models\PricingTier;
use App\Filament\Concerns\HasResourcePermissions;
use App\Helpers\BranchHelper;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PricingTierResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.pricing_tiers';

    protected static ?string $model = PricingTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return 'Master Data';
    }

    public static function form(Schema $schema): Schema
    {
        return PricingTierForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PricingTiersTable::configure($table);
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPricingTiers::route('/'),
        ];
    }
}
