<?php

namespace App\Filament\Resources\SupplierPayments\Tables;

use App\Actions\SupplierPayment\CancelSupplierPayment;
use App\Actions\SupplierPayment\UpdateSupplierPayment as UpdateSupplierPaymentAction;
use App\Filament\Resources\JournalEntries\JournalEntryResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SupplierPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment_no')
                    ->label('No. Pembayaran')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('payment_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('account.name')
                    ->label('Kas / Bank')
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->label('Metode')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Total Bayar')
                    ->money('idr')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'posted' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'posted' => 'Posted',
                        'cancelled' => 'Batal',
                        default => ucfirst($state),
                    }),
            ])
            ->actions([
                EditAction::make()
                    ->modalWidth(Width::Screen)
                    ->visible(fn ($record) => $record->status === 'draft' && \App\Filament\Resources\SupplierPayments\SupplierPaymentResource::canEdit($record))
                    ->mutateRecordDataUsing(function (Model $record, array $data): array {
                        /** @var \App\Models\SupplierPayment $payment */
                        $payment = $record;
                        $existing = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::formatExistingItems($payment);
                        $other = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::buildUnpaidItems(
                            (int) $payment->supplier_id,
                            $payment->branch_id ? (int) $payment->branch_id : null,
                            $existing['keys']
                        );

                        $data['items'] = array_merge($existing['items'], $other);

                        return $data;
                    })
                    ->using(fn (Model $record, array $data): Model => app(UpdateSupplierPaymentAction::class)->execute($record, $data))
                    ->successNotificationTitle('Pelunasan Hutang Supplier berhasil diperbarui.'),

                ViewAction::make()
                    ->modalWidth(Width::Screen)
                    ->visible(fn ($record) => $record->status !== 'draft')
                    ->mutateRecordDataUsing(function (Model $record, array $data): array {
                        /** @var \App\Models\SupplierPayment $payment */
                        $payment = $record;
                        $existing = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::formatExistingItems($payment);
                        $data['items'] = $existing['items'];

                        return $data;
                    }),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['draft', 'posted']) && \App\Filament\Resources\SupplierPayments\SupplierPaymentResource::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Pembayaran Supplier')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan pembayaran ini? Saldo hutang supplier akan diperbarui dan jurnal akan dibatalkan.')
                    ->action(function ($record) {
                        abort_unless(\App\Filament\Resources\SupplierPayments\SupplierPaymentResource::canEdit($record), 403);
                        app(CancelSupplierPayment::class)->execute($record);
                        Notification::make()
                            ->title('Pembayaran Supplier Berhasil Dibatalkan')
                            ->success()
                            ->send();
                    }),

                DeleteAction::make()
                    ->visible(fn ($record) => $record->status === 'draft' && \App\Filament\Resources\SupplierPayments\SupplierPaymentResource::canDelete($record))
                    ->successNotificationTitle('Draft Pelunasan Hutang berhasil dihapus.'),

                Action::make('lihat_jurnal')
                    ->label('Jurnal')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn ($record) => $record->status === 'posted')
                    ->url(fn ($record) => JournalEntryResource::getUrl('index', [
                        'search' => $record->journal_no,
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
