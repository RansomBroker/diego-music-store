<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Helpers\BranchHelper;
use App\Models\Product;
use BackedEnum;
use App\Filament\Concerns\HasResourcePermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.products';

    protected static ?string $model = \App\Models\ProductVariant::class;

    protected static ?string $navigationLabel = 'Produk';
    
    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    protected static ?string $recordTitleAttribute = 'sku';

    public static function getNavigationGroup(): ?string
    {
        return 'Master Data';
    }

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! auth()->check()) {
            return $query;
        }

        $activeBranchId = BranchHelper::getActiveBranchId();

        return $query
            ->with([
                'branchPrices' => fn ($q) => $q->where('branch_id', $activeBranchId),
                'branchStocks' => fn ($q) => $q->where('branch_id', $activeBranchId),
                'tierPrices',
            ])
            ->whereHas('branchStocks', fn (Builder $bs) => $bs->where('branch_id', $activeBranchId));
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
            'index' => ListProducts::route('/'),
        ];
    }
}

