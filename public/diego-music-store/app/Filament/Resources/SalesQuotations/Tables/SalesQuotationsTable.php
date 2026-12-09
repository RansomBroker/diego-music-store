<?php

namespace App\Filament\Resources\SalesQuotations\Tables;

use App\Actions\Notification\SendWhatsAppSalesQuotation;
use App\Actions\Sales\UpdateSalesQuotation;
use App\Models\SalesQuotation;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SalesQuotationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('quotation_number')
                    ->label('No. Penawaran')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('display_customer_name')
                    ->label('Pelanggan')
                    ->searchable(query: function ($query, string $search): void {
                        $query->where(function ($q) use ($search) {
                            $q->where('customer_name', 'like', "%{$search}%")
                                ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->description(fn (SalesQuotation $record): ?string => $record->customer_id ? null : 'Prospek / Non-Member'),

                TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('quotation_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('valid_until')
                    ->label('Berlaku s/d')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('grand_total')
                    ->label('Grand Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'sent' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'closed' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->actions([
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (SalesQuotation $record): string => route('pos.sales-quotations.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('download_pdf')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (SalesQuotation $record): string => route('pos.sales-quotations.pdf', ['salesQuotation' => $record, 'download' => 1]))
                    ->openUrlInNewTab(),
                Action::make('send_wa')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->form([
                        TextInput::make('phone')
                            ->label('Nomor WhatsApp Tujuan')
                            ->default(fn (SalesQuotation $record): ?string => $record->customer?->phone)
                            ->required()
                            ->placeholder('08xxxxxxxxxx / 628xxxxxxxxxx'),
                    ])
                    ->action(function (SalesQuotation $record, array $data): void {
                        $result = app(SendWhatsAppSalesQuotation::class)->execute($record, $data['phone'] ?? null);
                        if ($result['success'] ?? false) {
                            Notification::make()
                                ->title('PDF Penawaran terkirim via WhatsApp')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Gagal mengirim WhatsApp')
                                ->body($result['message'] ?? 'Terjadi kesalahan saat mengirim pesan.')
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make()
                    ->modalWidth('4xl')
                    ->mutateRecordDataUsing(function (Model $record, array $data): array {
                        $data['items'] = [];
                        foreach ($record->items as $item) {
                            $data['items'][] = [
                                'product_variant_id' => $item->product_variant_id,
                                'unit_id' => $item->unit_id,
                                'quantity' => $item->quantity,
                                'price' => $item->price,
                                'discount_type' => $item->discount_type,
                                'discount_value' => $item->discount_value,
                            ];
                        }
                        return $data;
                    })
                    ->using(fn (Model $record, array $data): Model => app(UpdateSalesQuotation::class)->execute($record, $data)),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
