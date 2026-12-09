<?php

namespace App\Filament\Resources\StockOpnames\Tables;

use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockOpnamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('opname_number')
                    ->label('Nomor Opname')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('opname_date')
                    ->label('Tanggal Opname')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'completed' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'completed' => 'Completed',
                        default => ucfirst($state),
                    }),
            ])
            ->actions([
                EditAction::make()
                    ->modalWidth('7xl')
                    ->mutateRecordDataUsing(function (\Illuminate\Database\Eloquent\Model $record, array $data): array {
                        $data['items'] = $record->items->map(fn ($item) => [
                            'product_variant_id' => $item->product_variant_id,
                            'system_qty' => $item->system_qty,
                            'physical_qty' => $item->physical_qty,
                            'difference' => $item->difference,
                        ])->toArray();

                        return $data;
                    })
                    ->using(fn (\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model => app(\App\Actions\StockOpname\UpdateStockOpname::class)->execute($record, $data))
                    ->successNotificationTitle('Stok Opname berhasil diperbarui.'),
                \Filament\Actions\DeleteAction::make()
                    ->visible(fn ($record) => $record->status === 'draft' && \App\Filament\Resources\StockOpnames\StockOpnameResource::canDelete($record))
                    ->successNotificationTitle('Draft Stok Opname berhasil dihapus.'),
                Action::make('kartu_stok')
                    ->label('Kartu Stok')
                    ->icon('heroicon-o-queue-list')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === 'completed')
                    ->url(fn ($record) => StockMovementResource::getUrl('index', [
                        'reference_type' => 'Opname',
                        'reference_id' => $record->id,
                    ])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }
}
