<?php

namespace App\Filament\Resources\DiscountEvents\Tables;

use App\Actions\DiscountEvent\DeleteDiscountEvent;
use App\Actions\DiscountEvent\SaveDiscountEvent;
use App\Actions\DiscountEvent\ToggleDiscountEventActive;
use App\Helpers\FormatHelper;
use App\Models\DiscountEvent;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DiscountEventsTable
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
                    ->label('Nama Event')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('min_margin_percent')
                    ->label('Min. Margin')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => rtrim(rtrim(number_format((float) $state, 2, ',', '.'), '0'), ',') . '%'),

                TextColumn::make('max_discount_percent')
                    ->label('Batas Diskon')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->formatStateUsing(fn (DiscountEvent $record): string => $record->formatMaxDiscountLabel(includeNominalCap: false)),

                TextColumn::make('max_discount_amount')
                    ->label('Maks. Potongan')
                    ->badge()
                    ->color(fn ($state): string => $state && (int) $state > 0 ? 'warning' : 'gray')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => $state && (int) $state > 0 ? FormatHelper::rupiah((int) $state) : 'Tanpa batas'),

                TextColumn::make('included_categories')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (DiscountEvent $record): string => is_array($record->included_categories) && ! empty($record->included_categories) ? 'info' : 'gray')
                    ->state(fn (DiscountEvent $record): string => $record->formatCategoryScopeLabel())
                    ->tooltip(function (DiscountEvent $record): ?string {
                        $cats = is_array($record->included_categories) ? $record->included_categories : [];
                        return count($cats) > 2 ? implode(', ', $cats) : null;
                    }),

                TextColumn::make('included_sale_categories')
                    ->label('Kategori Penjualan')
                    ->badge()
                    ->color(fn (DiscountEvent $record): string => is_array($record->included_sale_categories) && ! empty($record->included_sale_categories) ? 'info' : 'gray')
                    ->state(fn (DiscountEvent $record): string => $record->formatSaleCategoryScopeLabel())
                    ->tooltip(function (DiscountEvent $record): ?string {
                        $cats = is_array($record->included_sale_categories) ? $record->included_sale_categories : [];
                        return count($cats) > 2 ? implode(', ', $cats) : null;
                    }),

                TextColumn::make('min_product_price')
                    ->label('Min. Harga Produk')
                    ->badge()
                    ->color(fn ($state): string => $state && (int) $state > 0 ? 'info' : 'gray')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => $state && (int) $state > 0 ? FormatHelper::rupiah((int) $state) : 'Semua harga'),

                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->updateStateUsing(function (DiscountEvent $record, $state, $livewire): bool {
                        $updated = app(ToggleDiscountEventActive::class)->execute($record, (bool) $state);
                        if (method_exists($livewire, 'resetTable')) {
                            $livewire->resetTable();
                        }

                        return (bool) $updated->is_active;
                    }),

                TextColumn::make('description')
                    ->label('Catatan')
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->actions([
                EditAction::make()
                    ->modalWidth('xl')
                    ->using(fn (DiscountEvent $record, array $data): DiscountEvent => app(SaveDiscountEvent::class)->execute($data, $record)),
                DeleteAction::make()
                    ->using(fn (DiscountEvent $record) => app(DeleteDiscountEvent::class)->execute($record)),
            ])
            ->bulkActions([]);
    }
}

