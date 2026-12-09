<?php

namespace App\Filament\Resources\PricingTiers\Tables;

use App\Helpers\PricingTierHelper;
use App\Models\PricingTier;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PricingTiersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->badge()
                    ->color('info'),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Tier Name'),

                TextColumn::make('description')
                    ->limit(100)
                    ->label('Description'),

                TextColumn::make('pricing_mode')
                    ->label('Mode Harga')
                    ->badge()
                    ->getStateUsing(fn (PricingTier $record): string => PricingTierHelper::modeLabel($record))
                    ->color(fn (PricingTier $record): string => PricingTierHelper::modeBadgeColor($record)),

                ToggleColumn::make('censor_prices')
                    ->label('Sensor Harga'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created At'),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make()
                    ->modalWidth('xl'),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
