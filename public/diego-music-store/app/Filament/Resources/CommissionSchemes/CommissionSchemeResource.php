<?php

namespace App\Filament\Resources\CommissionSchemes;

use App\Filament\Resources\CommissionSchemes\Pages\ListCommissionSchemes;
use App\Models\CommissionScheme;
use BackedEnum;
use Filament\Forms;
use App\Filament\Concerns\HasResourcePermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class CommissionSchemeResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.commission_schemes';

    protected static ?string $model = CommissionScheme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Skema & Aturan Komisi';

    protected static ?string $pluralModelLabel = 'Skema Komisi';

    protected static ?string $modelLabel = 'Skema Komisi';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return 'Manajemen Karyawan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->default(fn () => \App\Helpers\BranchHelper::getActiveBranchId())
                    ->nullable()
                    ->placeholder('Semua Cabang'),
                Forms\Components\Select::make('employees')
                    ->label('Staf Karyawan Spesifik (Multiple Choice / Opsional)')
                    ->relationship(
                        name: 'employees',
                        titleAttribute: 'name',
                        modifyQueryUsing: function (\Illuminate\Database\Eloquent\Builder $query, $record) {
                            $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
                            if ($activeBranchId) {
                                $query->where('branch_id', $activeBranchId);
                            }
                            return $query->whereDoesntHave('commissionSchemes', function ($q) use ($record) {
                                if ($record) {
                                    $q->where('commission_schemes.id', '!=', $record->id);
                                }
                            });
                        }
                    )
                    ->multiple()
                    ->preload()
                    ->placeholder('Kosongkan untuk semua staf karyawan (Umum)'),
                Forms\Components\TextInput::make('name')
                    ->label('Nama Skema')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('calculation_type')
                    ->label('Tipe Kalkulasi')
                    ->options([
                        'percentage' => 'Persentase (%)',
                        'fixed_amount' => 'Nominal Flat (Rp)',
                    ])
                    ->live()
                    ->required()
                    ->default('percentage'),
                Forms\Components\TextInput::make('rate')
                    ->label('Nilai / Rate')
                    ->rupiah(condition: fn ($get): bool => ($get('calculation_type') ?? 'percentage') === 'fixed_amount')
                    ->suffix(fn ($get) => ($get('calculation_type') ?? 'percentage') === 'percentage' ? '%' : null)
                    ->required()
                    ->default(2.0),
                Forms\Components\Select::make('applies_to')
                    ->label('Target Penerapan')
                    ->options([
                        'all_sales' => 'Semua Transaksi Sales',
                        'category' => 'Spesifik Kategori Penjualan',
                        'product' => 'Spesifik Produk Tertentu',
                    ])
                    ->required()
                    ->default('all_sales'),
                Forms\Components\Select::make('target_product_id')
                    ->label('Produk Target')
                    ->relationship('targetProduct', 'name')
                    ->nullable(),
                Forms\Components\Select::make('target_sale_category_id')
                    ->label('Kategori Target')
                    ->options(function ($get): array {
                        $branchId = $get('branch_id') ? (int) $get('branch_id') : null;
                        if (! $branchId && auth()->check()) {
                            try {
                                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
                            } catch (\Throwable) {
                                $branchId = null;
                            }
                        }

                        return \App\Models\SaleCategory::forBranch($branchId)->orderBy('name')->pluck('name', 'id')->toArray();
                    })
                    ->formatStateUsing(function ($state, $get) {
                        if (! $state) {
                            return $state;
                        }
                        $branchId = $get('branch_id') ? (int) $get('branch_id') : null;
                        if (! $branchId && auth()->check()) {
                            try {
                                $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
                            } catch (\Throwable) {
                                $branchId = null;
                            }
                        }

                        return \App\Models\SaleCategory::resolveIdForBranch((int) $state, $branchId) ?? $state;
                    })
                    ->nullable(),
                Forms\Components\TextInput::make('min_monthly_sales_target')
                    ->label('Minimal Omset Bulanan')
                    ->rupiah()
                    ->default(0),
                Forms\Components\Repeater::make('tiers')
                    ->label('Tingkatan / Tier Komisi (Opsional — Non-Stacking)')
                    ->helperText('Jika diisi, hanya 1 tier tertinggi yang syarat minimal omzetnya tercapai yang digunakan (tier bawah otomatis hangus).')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Tier')
                            ->required()
                            ->placeholder('Tier 1')
                            ->maxLength(100),
                        Forms\Components\TextInput::make('min_monthly_sales')
                            ->label('Min. Omzet Bulanan')
                            ->rupiah()
                            ->required()
                            ->default(0),
                        Forms\Components\TextInput::make('rate')
                            ->label('Tarif / Nominal')
                            ->numeric()
                            ->step(0.01)
                            ->required()
                            ->default(0),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->reorderable(false)
                    ->nullable(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Skema')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->default('Semua Cabang'),
                Tables\Columns\TextColumn::make('calculation_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'percentage' ? 'Persentase (%)' : 'Flat (Rp)'),
                Tables\Columns\TextColumn::make('rate')
                    ->label('Rate')
                    ->formatStateUsing(function ($record) {
                        if (! empty($record->tiers)) {
                            $tiers = $record->getNormalizedTiers();
                            return count($tiers) . ' Tier (' . collect($tiers)->map(fn ($t) => $record->calculation_type === 'percentage' ? $t['rate'] . '%' : 'Rp ' . number_format($t['rate'], 0, ',', '.'))->implode(' → ') . ')';
                        }

                        return $record->calculation_type === 'percentage'
                            ? $record->rate . '%'
                            : 'Rp ' . number_format($record->rate, 0, ',', '.');
                    }),
                Tables\Columns\TextColumn::make('applies_to')
                    ->label('Target Penerapan')
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean(),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommissionSchemes::route('/'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        if ($activeBranchId) {
            return $query->where(function ($q) use ($activeBranchId) {
                $q->where('branch_id', $activeBranchId)
                  ->orWhereNull('branch_id');
            });
        }

        $user = auth()->user();
        if ($user && !\App\Helpers\BranchHelper::canAccessAllBranches($user)) {
            $userBranchIds = $user->branches()->pluck('branches.id');
            return $query->where(function ($q) use ($userBranchIds) {
                $q->whereIn('branch_id', $userBranchIds)
                  ->orWhereNull('branch_id');
            });
        }

        return $query;
    }
}
