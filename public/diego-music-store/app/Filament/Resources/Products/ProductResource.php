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

        if (! auth()->check() || BranchHelper::canAccessAllBranches()) {
            return $query;
        }

        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()->pluck('branches.id')->all();

        if ($allowedBranchIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $branchScope) use ($allowedBranchIds) {
            $branchScope->whereHas('product', fn (Builder $pq) => $pq->where('type', 'service'))
                ->orWhereHas('branchStocks', fn (Builder $bs) => $bs->whereIn('branch_id', $allowedBranchIds));
        });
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

