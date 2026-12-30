<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Actions\Customer\UpdateCustomer;
use App\Helpers\BranchHelper;
use App\Models\Customer;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Pelanggan'),

                TextColumn::make('phone')
                    ->searchable()
                    ->label('Telepon'),

                TextColumn::make('email')
                    ->searchable()
                    ->label('Email'),

                TextColumn::make('label.name')
                    ->badge()
                    ->color('info')
                    ->label('Label'),

                TextColumn::make('saleCategory.name')
                    ->badge()
                    ->color('warning')
                    ->label('Kategori Penjualan'),

                TextColumn::make('date_of_birth')
                    ->date()
                    ->sortable()
                    ->label('Tgl Lahir'),

                TextColumn::make('branch_loyalty_status')
                    ->label('Member (Cabang)')
                    ->badge()
                    ->state(function (Customer $record): string {
                        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;

                        return $record->loyaltyForBranch($branchId)?->statusLabel() ?? 'Umum';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Kadaluarsa' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('branch_loyalty_points')
                    ->label('Poin (Cabang)')
                    ->numeric()
                    ->state(function (Customer $record): int {
                        $branchId = auth()->check() ? BranchHelper::getActiveBranchId() : null;

                        return $record->loyaltyPointsForBranch($branchId);
                    }),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make()
                    ->modalWidth('2xl')
                    ->using(fn (Model $record, array $data): Model => app(UpdateCustomer::class)->execute($record, $data)),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
