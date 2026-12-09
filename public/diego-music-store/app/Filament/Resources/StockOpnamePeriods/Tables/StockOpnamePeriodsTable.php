<?php

namespace App\Filament\Resources\StockOpnamePeriods\Tables;

use App\Actions\StockOpname\ActivateStockOpnamePeriod;
use App\Actions\StockOpname\FinalizeStockOpnamePeriod;
use App\Models\StockOpnameAssignment;
use App\Models\StockOpnamePeriod;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class StockOpnamePeriodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Periode')->searchable()->sortable(),
                TextColumn::make('branch.name')->label('Cabang')->sortable(),
                TextColumn::make('period')->label('Bulan')->date('F Y')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        StockOpnamePeriod::STATUS_DRAFT => 'gray',
                        StockOpnamePeriod::STATUS_ACTIVE => 'info',
                        StockOpnamePeriod::STATUS_REVIEW => 'warning',
                        StockOpnamePeriod::STATUS_COMPLETED => 'success',
                        StockOpnamePeriod::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('assignments_count')
                    ->counts('assignments')
                    ->label('Jumlah Tugas')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    StockOpnamePeriod::STATUS_DRAFT => 'Draft',
                    StockOpnamePeriod::STATUS_ACTIVE => 'Aktif',
                    StockOpnamePeriod::STATUS_REVIEW => 'Review',
                    StockOpnamePeriod::STATUS_COMPLETED => 'Selesai',
                    StockOpnamePeriod::STATUS_CANCELLED => 'Dibatalkan',
                ]),
            ])
            ->actions([
                ViewAction::make()
                    ->modalWidth('4xl'),

                EditAction::make()
                    ->modalWidth('4xl')
                    ->visible(fn (StockOpnamePeriod $record) => $record->status === StockOpnamePeriod::STATUS_DRAFT && \App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record))
                    ->mutateFormDataUsing(function (array $data, StockOpnamePeriod $record): array {
                        abort_unless(\App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record), 403);

                        $data['branch_id'] = $record->branch_id;
                        $data['period'] = $record->period->toDateString();
                        $data['status'] = $record->status;
                        $data['created_by'] = $record->created_by;

                        return $data;
                    }),

                Action::make('activate')
                    ->label('Aktifkan')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Aktifkan Periode Stock Opname?')
                    ->modalDescription('Setelah aktif, daftar penugasan dikunci dan tugas siap dikerjakan karyawan.')
                    ->visible(fn (StockOpnamePeriod $record) => $record->status === StockOpnamePeriod::STATUS_DRAFT && \App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record))
                    ->action(function (StockOpnamePeriod $record): void {
                        abort_unless(\App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record), 403);

                        try {
                            app(ActivateStockOpnamePeriod::class)->execute($record);

                            Notification::make()
                                ->title('Periode Stock Opname berhasil diaktifkan')
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Gagal mengaktifkan periode')
                                ->body(collect($e->errors())->flatten()->first() ?? 'Terjadi kesalahan validasi.')
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('export_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (StockOpnamePeriod $record) => $record->assignments()->exists())
                    ->action(function (StockOpnamePeriod $record) {
                        $payload = app(\App\Actions\StockOpname\BuildStockOpnameAssignmentExportData::class)->execute($record);
                        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.stock-opname-assignment-pdf', $payload)
                            ->setPaper('a4', 'portrait');
                        $filename = 'daftar-stok-opname-' . \Illuminate\Support\Str::slug($record->name) . '.pdf';

                        return response()->streamDownload(fn () => print($pdf->output()), $filename);
                    }),

                Action::make('export_excel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->visible(fn (StockOpnamePeriod $record) => $record->assignments()->exists())
                    ->action(function (StockOpnamePeriod $record) {
                        $payload = app(\App\Actions\StockOpname\BuildStockOpnameAssignmentExportData::class)->execute($record);
                        $filename = 'daftar-stok-opname-' . \Illuminate\Support\Str::slug($record->name) . '.xlsx';

                        return \Maatwebsite\Excel\Facades\Excel::download(
                            new \App\Exports\StockOpnameAssignmentExport($payload['flat_rows'], $record->name),
                            $filename
                        );
                    }),

                Action::make('review')
                    ->label('Review')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->url(fn (StockOpnamePeriod $record) => \App\Filament\Pages\StockOpnameReview::getUrl(['period_id' => $record->id]))
                    ->visible(fn (StockOpnamePeriod $record) => in_array($record->status, [StockOpnamePeriod::STATUS_REVIEW, StockOpnamePeriod::STATUS_ACTIVE]) && \App\Filament\Pages\StockOpnameReview::canAccess()),

                Action::make('finalize')
                    ->label('Finalisasi')
                    ->icon('heroicon-o-lock-closed')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Finalisasi Periode Stok Opname')
                    ->modalDescription('Finalisasi akan menjumlahkan hitungan fisik seluruh lokasi, menghitung selisih stok cabang, lalu menerbitkan penyesuaian stok dan jurnal akuntansi otomatis.')
                    ->modalSubmitActionLabel('Ya, Finalisasi')
                    ->visible(fn (StockOpnamePeriod $record) => in_array($record->status, [StockOpnamePeriod::STATUS_ACTIVE, StockOpnamePeriod::STATUS_REVIEW], true)
                        && $record->assignments()->exists()
                        && $record->assignments()->where('status', '!=', StockOpnameAssignment::STATUS_COMPLETED)->doesntExist()
                        && \App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), ['bo.stock_opname_periods.edit', 'bo.stock_opname_review.approve']))
                    ->action(function (StockOpnamePeriod $record): void {
                        abort_unless(\App\Helpers\PermissionHelper::canAccessBackofficeFeature(auth()->user(), ['bo.stock_opname_periods.edit', 'bo.stock_opname_review.approve']), 403);

                        try {
                            $opname = app(FinalizeStockOpnamePeriod::class)->execute($record);

                            Notification::make()
                                ->title('Periode Stock Opname berhasil difinalisasi')
                                ->body('Dokumen: ' . $opname->opname_number . '. Penyesuaian stok dan jurnal telah diproses.')
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Gagal memfinalisasi periode')
                                ->body(collect($e->errors())->flatten()->first() ?? 'Terjadi kesalahan validasi.')
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Periode Stock Opname?')
                    ->modalDescription('Periode ini akan ditandai dibatalkan dan tidak dapat dilanjutkan kembali.')
                    ->visible(fn (StockOpnamePeriod $record) => in_array($record->status, [StockOpnamePeriod::STATUS_DRAFT, StockOpnamePeriod::STATUS_ACTIVE]) && \App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record))
                    ->action(function (StockOpnamePeriod $record): void {
                        abort_unless(\App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canEdit($record), 403);

                        $record->update(['status' => StockOpnamePeriod::STATUS_CANCELLED]);

                        Notification::make()
                            ->title('Periode Stock Opname dibatalkan')
                            ->warning()
                            ->send();
                    }),

                DeleteAction::make()
                    ->visible(fn (StockOpnamePeriod $record) => $record->status === StockOpnamePeriod::STATUS_DRAFT
                        && $record->assignments()->doesntExist()
                        && \App\Filament\Resources\StockOpnamePeriods\StockOpnamePeriodResource::canDelete($record)),
            ]);
    }
}
