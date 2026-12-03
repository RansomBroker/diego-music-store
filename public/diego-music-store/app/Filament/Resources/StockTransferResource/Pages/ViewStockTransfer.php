<?php

namespace App\Filament\Resources\StockTransferResource\Pages;

use App\Actions\StockTransfer\ApproveStockTransfer;
use App\Actions\StockTransfer\CancelStockTransfer;
use App\Actions\StockTransfer\CompleteStockTransfer;
use App\Actions\StockTransfer\SubmitStockTransfer;
use App\Filament\Resources\StockTransferResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewStockTransfer extends ViewRecord
{
    protected static string $resource = StockTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('ajukan')
                ->label('Ajukan')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->visible(fn ($record) => $record->status === 'DRAFT' && StockTransferResource::canEdit($record))
                ->requiresConfirmation()
                ->modalHeading('Ajukan Transfer Barang')
                ->modalDescription('Apakah Anda yakin ingin mengajukan transfer ini ke status PENDING?')
                ->action(function ($record) {
                    abort_unless(StockTransferResource::canEdit($record), 403);
                    try {
                        app(SubmitStockTransfer::class)->execute($record);
                        Notification::make()->title('Transfer Berhasil Diajukan')->success()->send();
                        $this->refreshFormData(['status', 'submitted_at']);
                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal Mengajukan')->body($e->getMessage())->danger()->send();
                    }
                }),

            Actions\Action::make('approve')
                ->label('Approve & Kirim')
                ->icon('heroicon-o-check-circle')
                ->color('info')
                ->visible(fn ($record) => $record->status === 'PENDING' && StockTransferResource::canEdit($record))
                ->requiresConfirmation()
                ->modalHeading('Setujui & Kirim Transfer Barang')
                ->modalDescription('Transfer yang disetujui akan otomatis berstatus IN TRANSIT dan tampil di cabang penerima untuk dikonfirmasi saat barang tiba. Lanjutkan?')
                ->action(function ($record) {
                    abort_unless(StockTransferResource::canEdit($record), 403);
                    try {
                        app(ApproveStockTransfer::class)->execute($record);
                        Notification::make()
                            ->title('Transfer Disetujui (In Transit)')
                            ->body('Status transfer kini IN TRANSIT dan siap diterima oleh cabang tujuan.')
                            ->success()
                            ->send();
                        $this->refreshFormData(['status', 'approved_at', 'in_transit_at']);
                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal Menyetujui')->body($e->getMessage())->danger()->send();
                    }
                }),

            StockTransferResource::makeReceiveAction(function (): void {
                $this->refreshFormData(['status', 'completed_at', 'received_by', 'journal_entry_id', 'total_qty', 'total_cost']);
            }),

            Actions\Action::make('cancel')
                ->label('Batalkan')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn ($record) => in_array($record->status, ['DRAFT', 'PENDING']) && StockTransferResource::canEdit($record))
                ->requiresConfirmation()
                ->modalHeading('Batalkan Transfer')
                ->modalDescription('Apakah Anda yakin ingin membatalkan transaksi transfer ini?')
                ->action(function ($record) {
                    abort_unless(StockTransferResource::canEdit($record), 403);
                    try {
                        app(CancelStockTransfer::class)->execute($record);
                        Notification::make()->title('Transfer Dibatalkan')->success()->send();
                        $this->refreshFormData(['status', 'cancelled_at']);
                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal Membatalkan')->body($e->getMessage())->danger()->send();
                    }
                }),

            Actions\EditAction::make()
                ->visible(fn ($record) => in_array($record->status, ['DRAFT']) && StockTransferResource::canEdit($record)),
        ];
    }
}
