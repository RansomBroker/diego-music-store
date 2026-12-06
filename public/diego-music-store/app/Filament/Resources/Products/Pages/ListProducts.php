<?php

namespace App\Filament\Resources\Products\Pages;

use App\Actions\Product\CreateProduct as CreateProductAction;
use App\Actions\Product\RestoreBranchPricesFromExcel;
use App\Filament\Resources\Products\ProductResource;
use App\Helpers\BranchHelper;
use App\Models\Branch;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->modalWidth('8xl')
                ->using(fn (array $data): Model => app(CreateProductAction::class)->execute($data)->variants()->first()),
            Action::make('importProducts')
                ->label('Import Excel / CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->visible(fn (): bool => ProductResource::canCreate())
                ->modalHeading('Import Data Produk & Saldo Awal Stok')
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalFooterActions([])
                ->modalContent(fn () => view('filament.components.product-import-modal')),
            Action::make('restoreBranchPrices')
                ->label('Pulihkan Harga Cabang (Excel)')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn (): bool => ProductResource::canCreate())
                ->modalHeading('Pulihkan Harga Cabang dari Excel')
                ->modalDescription(function (): string {
                    $branch = Branch::find(BranchHelper::getActiveBranchId());
                    $branchLabel = $branch ? "{$branch->name} (#{$branch->id})" : 'Cabang Aktif';

                    return "Target cabang aktif: {$branchLabel}. Proses ini hanya memperbarui harga cabang aktif tanpa mengubah harga cabang lain maupun transaksi lama.";
                })
                ->modalWidth('lg')
                ->modalSubmitActionLabel('Proses Pemulihan')
                ->form([
                    FileUpload::make('excel_file')
                        ->label('File Excel / CSV')
                        ->disk('local')
                        ->directory('temp-branch-price-restore')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                            'text/plain',
                        ])
                        ->required(),
                    TextInput::make('exclude_skus')
                        ->label('SKU Dikecualikan (pisahkan koma)')
                        ->default('SG-1862,DMS-P-D0708')
                        ->helperText('SKU pada daftar ini dilewati otomatis saat pemulihan.'),
                    Toggle::make('dry_run')
                        ->label('Mode Simulasi (Dry-Run — Cek dulu tanpa mengubah database)')
                        ->default(true)
                        ->helperText('Matikan switch ini jika sudah yakin ingin menyimpan perubahan harga ke cabang aktif.'),
                ])
                ->action(function (array $data): void {
                    $branchId = BranchHelper::getActiveBranchId();
                    $relativePath = (string) ($data['excel_file'] ?? '');
                    $fullPath = Storage::disk('local')->path($relativePath);
                    $dryRun = (bool) ($data['dry_run'] ?? true);
                    $excludeSkus = array_values(array_filter(array_map(
                        'trim',
                        explode(',', (string) ($data['exclude_skus'] ?? ''))
                    )));

                    try {
                        $result = app(RestoreBranchPricesFromExcel::class)->execute(
                            $branchId,
                            $fullPath,
                            $dryRun,
                            $excludeSkus
                        );

                        $modeLabel = $dryRun ? 'Simulasi (Dry-Run)' : 'Berhasil Dipulihkan';
                        $body = sprintf(
                            'Cabang: %s | Total Baris: %d | Cocok: %d | Diperbarui: %d | Tetap: %d | Dikecualikan: %d | Tidak Cocok: %d',
                            $result['branch_name'],
                            $result['total_rows'],
                            $result['matched'],
                            $result['updated'],
                            $result['unchanged'],
                            $result['excluded'],
                            $result['unmatched']
                        );

                        Notification::make()
                            ->title("Pemulihan Harga — {$modeLabel}")
                            ->body($body)
                            ->color($dryRun ? 'info' : 'success')
                            ->persistent()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Memulihkan Harga Cabang')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    } finally {
                        if ($relativePath !== '' && Storage::disk('local')->exists($relativePath)) {
                            Storage::disk('local')->delete($relativePath);
                        }
                    }
                }),
        ];
    }
}


