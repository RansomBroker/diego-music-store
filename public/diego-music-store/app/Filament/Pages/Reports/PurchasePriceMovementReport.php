<?php

namespace App\Filament\Pages\Reports;

use App\Actions\Procurement\GeneratePurchasePriceMovementReport;
use App\Actions\Procurement\GetProductPurchasePriceHistory;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Product;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PurchasePriceMovementReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static \UnitEnum|string|null $navigationGroup = 'Pembelian';

    protected static ?string $navigationLabel = 'Laporan Harga Beli';

    protected static ?string $title = 'Laporan Pergerakan Harga Beli';

    protected string $view = 'filament.pages.reports.purchase-price-movement-report';

    public ?array $data = [];

    public bool $showPurchaseHistoryModal = false;

    public ?array $selectedPurchaseVariant = null;

    public array $purchaseHistoryRows = [];

    public array $purchaseHistorySummary = [];

    public static function canAccess(): bool
    {
        return PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.reports.purchase_price_movement');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function mount(): void
    {
        $this->form->fill([
            'branch_id' => BranchHelper::getActiveBranchId(),
            'category' => null,
            'supplier_id' => null,
            'from_date' => null,
            'to_date' => null,
            'only_with_purchases' => '0',
            'search' => null,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printPdf')
                ->label('Cetak / PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('success')
                ->extraAttributes([
                    'class' => '!text-white dark:!text-white',
                ])
                ->action('printPdf'),

            Action::make('exportExcel')
                ->label('Ekspor Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action('exportExcel'),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $categories = Product::query()
            ->where('type', 'physical')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category', 'category')
            ->toArray();

        $canAllBranches = BranchHelper::canAccessAllBranches(auth()->user());

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Parameter & Filter Laporan Pergerakan Harga Beli')
                    ->compact()
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'sm' => 4,
                        ])->schema([
                            Select::make('branch_id')
                                ->label('Filter Cabang')
                                ->options(fn () => BranchHelper::getAllowedBranchesQuery()->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => BranchHelper::getActiveBranchId())
                                ->placeholder($canAllBranches ? 'Semua Cabang (Konsolidasi)' : null)
                                ->selectablePlaceholder($canAllBranches)
                                ->searchable()
                                ->live(),

                            Select::make('category')
                                ->label('Golongan / Kategori')
                                ->options($categories)
                                ->placeholder('Semua Golongan / Kategori')
                                ->searchable()
                                ->live(),

                            Select::make('supplier_id')
                                ->label('Filter Supplier')
                                ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id'))
                                ->placeholder('Semua Supplier')
                                ->searchable()
                                ->live(),

                            Select::make('only_with_purchases')
                                ->label('Tampilkan Barang')
                                ->options([
                                    '0' => 'Semua Barang Aktif',
                                    '1' => 'Hanya Ada Riwayat Pembelian',
                                ])
                                ->default('0')
                                ->selectablePlaceholder(false)
                                ->live(),

                            DatePicker::make('from_date')
                                ->label('Dari Tanggal Faktur (Opsional)')
                                ->live(),

                            DatePicker::make('to_date')
                                ->label('Sampai Tanggal Faktur (Opsional)')
                                ->live(),

                            TextInput::make('search')
                                ->label('Pencarian Barang')
                                ->placeholder('Cari Nama Barang / SKU / Barcode / Merk...')
                                ->columnSpan(2)
                                ->live(debounce: 500),
                        ]),
                    ]),
            ]);
    }

    public function getReportDataProperty(): array
    {
        $state = $this->form->getRawState();

        $requestedBranchId = ! empty($state['branch_id']) ? (int) $state['branch_id'] : null;
        $scope = BranchHelper::resolveAuthorizedBranchScope($requestedBranchId, auth()->user());

        return (new GeneratePurchasePriceMovementReport())->execute(
            branchId: $scope['branch_id'],
            category: $state['category'] ?? null,
            supplierId: ! empty($state['supplier_id']) ? (int) $state['supplier_id'] : null,
            fromDate: $state['from_date'] ?? null,
            toDate: $state['to_date'] ?? null,
            onlyWithPurchases: ($state['only_with_purchases'] ?? '0') === '1',
            search: $state['search'] ?? null,
            allowedBranchIds: $scope['allowed_branch_ids'],
        );
    }

    public function openPriceHistory(int $variantId): void
    {
        if (! PermissionHelper::can(auth()->user(), 'inventory.view_cost')) {
            return;
        }

        $state = $this->form->getRawState();
        $requestedBranchId = ! empty($state['branch_id']) ? (int) $state['branch_id'] : null;
        $scope = BranchHelper::resolveAuthorizedBranchScope($requestedBranchId, auth()->user());

        $result = (new GetProductPurchasePriceHistory())->execute(
            productVariantId: $variantId,
            branchId: $scope['branch_id'],
            fromDate: $state['from_date'] ?? null,
            toDate: $state['to_date'] ?? null,
            supplierId: ! empty($state['supplier_id']) ? (int) $state['supplier_id'] : null,
            allowedBranchIds: $scope['allowed_branch_ids'],
        );

        if (! $result['variant']) {
            $this->closePurchaseHistory();

            return;
        }

        $this->selectedPurchaseVariant = $result['variant'];
        $this->purchaseHistoryRows = $result['history'];
        $this->purchaseHistorySummary = $result['summary'];
        $this->showPurchaseHistoryModal = true;
    }

    public function closePurchaseHistory(): void
    {
        $this->showPurchaseHistoryModal = false;
        $this->selectedPurchaseVariant = null;
        $this->purchaseHistoryRows = [];
        $this->purchaseHistorySummary = [];
    }

    public function printPdf()
    {
        $data = $this->report_data;
        $canViewCost = PermissionHelper::can(auth()->user(), 'inventory.view_cost');

        $pdf = Pdf::loadView('reports.purchase-price-movement-report-pdf', [
            'data' => $data,
            'canViewCost' => $canViewCost,
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'Laporan-Pergerakan-Harga-Beli-' . now()->format('Ymd-His') . '.pdf'
        );
    }

    public function exportExcel()
    {
        $data = $this->report_data;
        $canViewCost = PermissionHelper::can(auth()->user(), 'inventory.view_cost');
        $filename = 'Laporan-Pergerakan-Harga-Beli-' . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data, $canViewCost): void {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, ['DIEGO MUSIC STORE - LAPORAN PERGERAKAN HARGA BELI']);
            fputcsv($file, ['Cabang:', $data['branch_name']]);
            fputcsv($file, ['Golongan / Kategori:', $data['category']]);
            fputcsv($file, ['Supplier:', $data['supplier_name']]);
            fputcsv($file, ['Tanggal Dicetak:', now()->format('d/m/Y H:i')]);
            fputcsv($file, []);

            $headerColumns = ['No', 'SKU', 'Barcode', 'Nama Barang', 'Golongan / Kategori', 'Merk', 'Jumlah Stok', 'Satuan'];
            if ($canViewCost) {
                $headerColumns = array_merge($headerColumns, [
                    'Harga Beli Dasar (Rp)',
                    'Harga Beli HPP (Rp)',
                    'Harga Netto Terakhir (Rp)',
                    'Harga Netto Sebelumnya (Rp)',
                    'Selisih Harga (Rp)',
                    'Perubahan (%)',
                ]);
            }
            $headerColumns = array_merge($headerColumns, ['Tgl Pembelian Terakhir', 'No. Faktur Terakhir', 'Supplier Terakhir', 'Jml Faktur']);
            fputcsv($file, $headerColumns);

            foreach ($data['rows'] as $row) {
                $csvRow = [
                    $row['no'],
                    $row['sku'],
                    $row['barcode'],
                    $row['full_name'],
                    $row['category'],
                    $row['brand'],
                    $row['stock'],
                    $row['unit'],
                ];

                if ($canViewCost) {
                    $csvRow = array_merge($csvRow, [
                        $row['cost_price'],
                        $row['hpp'],
                        $row['last_net_cost'] ?? '-',
                        $row['prev_net_cost'] ?? '-',
                        $row['purchase_count'] >= 2 ? $row['price_change'] : 0,
                        $row['purchase_count'] >= 2 ? $row['price_change_percent'] : 0,
                    ]);
                }

                $csvRow = array_merge($csvRow, [
                    $row['last_purchase_date'] ?? '-',
                    $row['last_invoice_number'] ?? '-',
                    $row['last_supplier_name'] ?? '-',
                    $row['purchase_count'],
                ]);

                fputcsv($file, $csvRow);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}

