<?php

namespace App\Filament\Resources\SupplierPayments\Pages;

use App\Filament\Resources\SupplierPayments\SupplierPaymentResource;
use App\Actions\SupplierPayment\UpdateSupplierPayment as UpdateSupplierPaymentAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use App\Actions\SupplierPayment\CancelSupplierPayment;

class EditSupplierPayment extends EditRecord
{
    protected static string $resource = SupplierPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancel')
                ->label('Batalkan Pembayaran')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => in_array($this->record->status, ['draft', 'posted']) && SupplierPaymentResource::canEdit($this->record))
                ->requiresConfirmation()
                ->modalHeading('Batalkan Pembayaran Supplier')
                ->modalDescription('Apakah Anda yakin ingin membatalkan pembayaran ini? Saldo hutang supplier akan diperbarui dan jurnal akan dibatalkan.')
                ->action(function () {
                    abort_unless(SupplierPaymentResource::canEdit($this->record), 403);
                    app(CancelSupplierPayment::class)->execute($this->record);
                    Notification::make()
                        ->title('Pembayaran Supplier Berhasil Dibatalkan')
                        ->success()
                        ->send();
                    $this->redirect($this->getResource()::getUrl('index'));
                }),
            DeleteAction::make()
                ->visible(fn ($record) => $record->status === 'draft' && SupplierPaymentResource::canDelete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var \App\Models\SupplierPayment $payment */
        $payment = $this->record;
        $existing = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::formatExistingItems($payment);
        $data['items'] = $existing['items'];

        if ($payment->status === 'draft') {
            $other = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::buildUnpaidItems(
                (int) $payment->supplier_id,
                $payment->branch_id ? (int) $payment->branch_id : null,
                $existing['keys']
            );
            $data['items'] = array_merge($data['items'], $other);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateSupplierPaymentAction::class)->execute($record, $data);
    }
}
