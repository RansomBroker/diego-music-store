<?php

namespace App\Filament\Resources\AttendanceRadiuses;

use App\Filament\Resources\AttendanceRadiuses\Pages\ListAttendanceRadiuses;
use App\Models\Branch;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use App\Filament\Concerns\HasResourcePermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AttendanceRadiusResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.attendance_radiuses';
    protected static bool $hasCreatePermission = false;
    protected static bool $hasDeletePermission = false;

    protected static ?string $model = Branch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Radius Presensi';

    protected static ?string $pluralModelLabel = 'Radius Presensi Cabang';

    protected static ?string $modelLabel = 'Radius Presensi Cabang';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return 'Manajemen Karyawan';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->disabled()
                    ->label('Nama Cabang'),

                TextInput::make('attendance_radius_meters')
                    ->numeric()
                    ->required()
                    ->default(100)
                    ->label('Radius Toleransi Absensi (Meter)')
                    ->helperText('Batas jarak maksimal karyawan dari lokasi cabang saat Clock In / Out'),

                TextInput::make('latitude')
                    ->numeric()
                    ->step('any')
                    ->required()
                    ->label('Koordinat Latitude GPS')
                    ->placeholder('-0.03470087552402962')
                    ->helperText('Bisa diketik/tempel manual atau klik peta di bawah'),

                TextInput::make('longitude')
                    ->numeric()
                    ->step('any')
                    ->required()
                    ->label('Koordinat Longitude GPS')
                    ->placeholder('109.33239215349418')
                    ->helperText('Peta otomatis menyesuaikan saat koordinat diubah'),

                ViewField::make('leaflet_map')
                    ->view('filament.components.leaflet-map-picker')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Cabang'),

                TextColumn::make('store_name')
                    ->searchable()
                    ->label('Nama Toko / Outlet'),

                TextColumn::make('address')
                    ->limit(40)
                    ->label('Alamat Cabang'),

                TextColumn::make('latitude')
                    ->numeric(decimalPlaces: 6)
                    ->label('Latitude'),

                TextColumn::make('longitude')
                    ->numeric(decimalPlaces: 6)
                    ->label('Longitude'),

                TextColumn::make('attendance_radius_meters')
                    ->badge()
                    ->color('info')
                    ->suffix(' Meter')
                    ->sortable()
                    ->label('Radius Toleransi'),

                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Status Operasional'),
            ])
            ->actions([
                \Filament\Actions\EditAction::make()
                    ->label('Edit Radius')
                    ->color('warning')
                    ->icon(Heroicon::OutlinedMapPin),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceRadiuses::route('/'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        if ($activeBranchId) {
            return $query->where('id', $activeBranchId);
        }

        $user = auth()->user();
        if ($user && !\App\Helpers\BranchHelper::canAccessAllBranches($user)) {
            return $query->whereIn('id', $user->branches()->pluck('branches.id'));
        }

        return $query;
    }
}
