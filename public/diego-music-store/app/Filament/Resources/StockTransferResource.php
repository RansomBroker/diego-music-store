<?php

namespace App\Filament\Resources;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\StockTransfer\AnalyzeStockTransferItemSkuConflict;
use App\Actions\StockTransfer\ApproveStockTransfer;
use App\Actions\StockTransfer\CancelStockTransfer;
use App\Actions\StockTransfer\CompleteStockTransfer;
use App\Actions\StockTransfer\DeleteStockTransfer;
use App\Actions\StockTransfer\ReopenStockTransferToInTransit;
use App\Actions\StockTransfer\RevertStockTransferEffects;
use App\Actions\StockTransfer\SubmitStockTransfer;
use App\Filament\Resources\StockTransferResource\Pages;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\PosOtpHelper;
use App\Helpers\ProductHelper;
use App\Models\Branch;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\StockTransfer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use App\Filament\Concerns\HasResourcePermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StockTransferResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'bo.stock_transfers';

    protected static ?string $model = StockTransfer::class;

    protected static string|UnitEnum|null $navigationGroup = 'Persediaan';
    protected static ?string $modelLabel = 'Transfer Antar Cabang';
    protected static ?string $pluralModelLabel = 'Transfer Antar Cabang';
    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->schema([
                Section::make('Informasi Transfer')
                    ->columns(2)
                    ->schema([
                        TextInput::make('transfer_number')
                            ->label('No Transfer')
                            ->default(fn () => StockTransfer::generateTransferNumber())
                            ->disabled()
                            ->dehydrated(false),

                        DatePicker::make('transfer_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->required(),

                        Select::make('from_branch_id')
                            ->label('Cabang Asal')
                            ->options(fn () => BranchHelper::getAllowedBranchesQuery()->pluck('name', 'id'))
                            ->default(fn () => auth()->check() ? BranchHelper::getActiveBranchId() : null)
                            ->searchable()
                            ->preload()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function (Set $set) {
                                $set('to_branch_id', null);
                            }),

                        Select::make('to_branch_id')
                            ->label('Cabang Tujuan')
                            ->options(function (Get $get) {
                                $from = $get('from_branch_id');
                                $query = Branch::where('is_active', true);
                                if ($from) {
                                    $query->where('id', '!=', $from);
                                }
                                return $query->pluck('name', 'id');
                            })
                            ->searchable()
                            ->preload()
                            ->required(),

                        Textarea::make('description')
                            ->label('Alasan / Deskripsi')
                            ->placeholder('Contoh: Pemindahan stok untuk kebutuhan display cabang Pontianak...')
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Produk')
                    ->description('Pilih produk yang akan dipindahkan beserta kuantitas dan harga pokok (HPP)')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->schema([
                                Select::make('product_variant_id')
                                    ->label('Produk')
                                    ->searchable()
                                    ->placeholder('Ketik nama produk, SKU, atau barcode...')
                                    ->getSearchResultsUsing(function (string $search, Get $get): array {
                                        $fromBranchId = $get('../../from_branch_id') ?: (auth()->check() ? BranchHelper::getActiveBranchId() : null);
                                        $tokens = array_values(array_filter(preg_split('/\s+/', trim($search)) ?: []));

                                        return ProductVariant::with([
                                            'product',
                                            'branchStocks' => fn ($bs) => $fromBranchId ? $bs->where('branch_id', $fromBranchId) : $bs,
                                        ])
                                            ->where('is_active', true)
                                            ->when($fromBranchId, fn ($q) => $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $fromBranchId)))
                                            ->when($tokens !== [], function ($q) use ($tokens, $fromBranchId) {
                                                foreach ($tokens as $tok) {
                                                    $q->where(function ($sub) use ($tok, $fromBranchId) {
                                                        $sub->where('sku', 'like', "%{$tok}%")
                                                            ->orWhere('barcode', 'like', "%{$tok}%")
                                                            ->orWhere('name', 'like', "%{$tok}%")
                                                            ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$tok}%"))
                                                            ->when($fromBranchId, fn ($q2) => $q2->orWhereHas('branchStocks', fn ($bs) => $bs
                                                                ->where('branch_id', $fromBranchId)
                                                                ->where(fn ($b) => $b->where('branch_sku', 'like', "%{$tok}%")
                                                                    ->orWhere('branch_product_name', 'like', "%{$tok}%"))));
                                                    });
                                                }
                                            })
                                            ->limit(50)
                                            ->get()
                                            ->mapWithKeys(fn ($variant) => [$variant->id => ProductHelper::formatVariantTransferLabel($variant, $fromBranchId ? (int) $fromBranchId : null)])
                                            ->all();
                                    })
                                    ->getOptionLabelUsing(function ($value, Get $get): ?string {
                                        $fromBranchId = $get('../../from_branch_id') ?: (auth()->check() ? BranchHelper::getActiveBranchId() : null);
                                        $variant = ProductVariant::with([
                                            'product',
                                            'branchStocks' => fn ($bs) => $fromBranchId ? $bs->where('branch_id', $fromBranchId) : $bs,
                                        ])->find($value);

                                        return $variant ? ProductHelper::formatVariantTransferLabel($variant, $fromBranchId ? (int) $fromBranchId : null) : null;
                                    })
                                    ->required()
                                    ->reactive()
                                    ->columnSpan(4)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        if ($state) {
                                            $variant = ProductVariant::find($state);
                                            $fromBranchId = (int) ($get('../../from_branch_id') ?? 0);

                                            $branchStock = $fromBranchId > 0
                                                ? ProductBranchStock::where('product_variant_id', $state)
                                                    ->where('branch_id', $fromBranchId)
                                                    ->first()
                                                : null;

                                            $fallbackHpp = (int) ($branchStock?->hpp ?: ($variant?->hppForBranch($fromBranchId ?: null) ?: ($variant?->cost_price ?: 0)));
                                            $qty = max(1, (int) ($get('qty') ?? 1));

                                            if ($fromBranchId > 0) {
                                                $preview = app(ConsumeFifoLayers::class)->preview($fromBranchId, (int) $state, $qty, $fallbackHpp, latestFirst: true);
                                                $set('unit_cost', (float) $preview['effective_unit_cost']);
                                                $set('total_cost', (float) $preview['total_cost']);
                                            } else {
                                                $set('unit_cost', (float) $fallbackHpp);
                                                $set('total_cost', (float) ($fallbackHpp * $qty));
                                            }
                                        }
                                    }),

                                Placeholder::make('stok_asal')
                                    ->label('Stok Asal')
                                    ->columnSpan(2)
                                    ->content(function (Get $get) {
                                        $variantId = $get('product_variant_id');
                                        $fromBranchId = $get('../../from_branch_id');
                                        
                                        if (!$variantId || !$fromBranchId) {
                                            return '-';
                                        }
                                        
                                        $variant = ProductVariant::find($variantId);
                                        if (!$variant) {
                                            return '-';
                                        }
                                        
                                        $stock = $variant->stockForBranch((int) $fromBranchId);
                                        return number_format($stock) . ' unit';
                                    }),

                                TextInput::make('qty')
                                    ->label('Qty')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->default(1)
                                    ->reactive()
                                    ->columnSpan(2)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        $qty = (int) ($state ?? 0);
                                        $variantId = (int) ($get('product_variant_id') ?? 0);
                                        $fromBranchId = (int) ($get('../../from_branch_id') ?? 0);

                                        if ($variantId > 0 && $fromBranchId > 0 && $qty > 0) {
                                            $fallback = (int) \App\Helpers\FormatHelper::parseRupiah($get('unit_cost'));
                                            $preview = app(ConsumeFifoLayers::class)->preview($fromBranchId, $variantId, $qty, $fallback, latestFirst: true);
                                            $set('unit_cost', (float) $preview['effective_unit_cost']);
                                            $set('total_cost', (float) $preview['total_cost']);

                                            return;
                                        }

                                        $unitCost = \App\Helpers\FormatHelper::parseRupiah($get('unit_cost'));
                                        $set('total_cost', $unitCost * $qty);
                                    }),

                                TextInput::make('unit_cost')
                                    ->label('HPP (Unit Cost)')
                                    ->rupiah()
                                    ->required()
                                    ->reactive()
                                    ->columnSpan(2)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        $unitCost = \App\Helpers\FormatHelper::parseRupiah($state);
                                        $qty = (int) ($get('qty') ?? 0);
                                        $set('total_cost', $unitCost * $qty);
                                    }),

                                TextInput::make('total_cost')
                                    ->label('Total Nilai')
                                    ->rupiah()
                                    ->required()
                                    ->readOnly()
                                    ->columnSpan(2),
                            ])
                            ->columns(12)
                            ->defaultItems(1)
                            ->disableItemMovement()
                            ->addActionLabel('+ Tambah Produk'),

                        Section::make('Ringkasan Transfer')
                            ->columns(2)
                            ->schema([
                                Placeholder::make('summary_total_qty')
                                    ->label('Total Kuantitas (Qty)')
                                    ->content(function (Get $get) {
                                        $items = $get('items') ?? [];
                                        $totalQty = 0;
                                        foreach ($items as $item) {
                                            $totalQty += (int) ($item['qty'] ?? 0);
                                        }
                                        return number_format($totalQty) . ' item';
                                    }),

                                Placeholder::make('summary_total_cost')
                                    ->label('Total Nilai HPP')
                                    ->content(function (Get $get) {
                                        $items = $get('items') ?? [];
                                        $totalCost = 0;
                                        foreach ($items as $item) {
                                            $qty = (int) ($item['qty'] ?? 0);
                                            $cost = \App\Helpers\FormatHelper::parseRupiah($item['unit_cost'] ?? 0);
                                            $totalCost += ($qty * $cost);
                                        }
                                        return 'Rp ' . number_format($totalCost, 0, ',', '.');
                                    }),
                            ]),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transfer_number')
                    ->label('No Transfer')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold),

                Tables\Columns\TextColumn::make('transfer_date')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('fromBranch.name')
                    ->label('Cabang Asal')
                    ->sortable(),

                Tables\Columns\TextColumn::make('toBranch.name')
                    ->label('Cabang Tujuan')
                    ->sortable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Total Item')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('total_qty')
                    ->label('Total Qty')
                    ->numeric()
                    ->alignRight(),

                Tables\Columns\TextColumn::make('total_cost')
                    ->label('Nilai HPP')
                    ->money('IDR')
                    ->alignRight()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'IN_TRANSIT' => 'In Transit',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'DRAFT' => 'gray',
                        'PENDING' => 'warning',
                        'APPROVED', 'IN_TRANSIT' => 'info',
                        'COMPLETED' => 'success',
                        'CANCELLED' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'DRAFT' => 'Draft',
                        'PENDING' => 'Pending',
                        'IN_TRANSIT' => 'In Transit',
                        'APPROVED' => 'Approved',
                        'COMPLETED' => 'Completed',
                        'CANCELLED' => 'Cancelled',
                    ]),

                Tables\Filters\SelectFilter::make('from_branch_id')
                    ->label('Cabang Asal')
                    ->relationship('fromBranch', 'name'),

                Tables\Filters\SelectFilter::make('to_branch_id')
                    ->label('Cabang Tujuan')
                    ->relationship('toBranch', 'name'),

                Tables\Filters\Filter::make('transfer_date')
                    ->label('Rentang Tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('transfer_date', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('transfer_date', '<=', $date));
                    }),
            ])
            ->actionsColumnLabel('Aksi')
            ->actions([
                Action::make('ajukan')
                    ->label('Ajukan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->button()
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => $record->status === 'DRAFT' && static::isOriginBranch($record) && static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Ajukan Transfer Barang')
                    ->modalDescription('Apakah Anda yakin ingin mengajukan transfer ini ke status PENDING?')
                    ->action(function (StockTransfer $record) {
                        abort_unless(static::isOriginBranch($record) && static::canEdit($record), 403);
                        try {
                            app(SubmitStockTransfer::class)->execute($record);
                            Notification::make()->title('Transfer Berhasil Diajukan')->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Gagal Mengajukan')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('approve')
                    ->label('Approve & Kirim')
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->button()
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => $record->status === 'PENDING' && static::isOriginBranch($record) && static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Setujui & Kirim Transfer Barang')
                    ->modalDescription('Transfer yang disetujui akan otomatis berstatus IN TRANSIT dan tampil di cabang penerima untuk dikonfirmasi saat barang tiba. Lanjutkan?')
                    ->action(function (StockTransfer $record) {
                        abort_unless(static::isOriginBranch($record) && static::canEdit($record), 403);
                        try {
                            app(ApproveStockTransfer::class)->execute($record);
                            Notification::make()
                                ->title('Transfer Disetujui (In Transit)')
                                ->body('Status transfer kini IN TRANSIT dan siap diterima oleh cabang tujuan.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Gagal Menyetujui')->body($e->getMessage())->danger()->send();
                        }
                    }),

                static::makeReceiveAction()
                    ->button()
                    ->size('xs'),

                Action::make('batalkan_penerimaan')
                    ->label('Batalkan Penerimaan')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color(fn (StockTransfer $record): string => ReopenStockTransferToInTransit::hasConsumedInboundStock($record) ? 'gray' : 'warning')
                    ->button()
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => $record->status === 'COMPLETED' && (static::isOriginBranch($record) || static::isDestinationBranch($record)) && static::canEdit($record))
                    ->disabled(fn (StockTransfer $record): bool => ReopenStockTransferToInTransit::hasConsumedInboundStock($record))
                    ->tooltip(fn (StockTransfer $record): ?string => ReopenStockTransferToInTransit::hasConsumedInboundStock($record) ? 'Tidak dapat dibatalkan: barang dari transfer ini sudah terjual atau terpakai di cabang tujuan.' : null)
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Penerimaan & Kembalikan ke In Transit')
                    ->modalDescription('Stok kedua cabang, layer FIFO, SKU cabang yang tertimpa, dan jurnal akuntansi transfer ini akan dikembalikan ke kondisi sebelum diterima. Status akan kembali ke IN TRANSIT agar dapat diterima ulang. Lanjutkan?')
                    ->form(fn (): array => PosOtpHelper::requiresOtp(auth()->user()) ? [
                        TextInput::make('otp_code')
                            ->label('PIN / OTP Owner (6 Digit)')
                            ->placeholder('Masukkan 6 digit kode PIN/OTP')
                            ->helperText('Minta kode PIN/OTP 6 digit aktif dari Owner di Dashboard Backoffice.')
                            ->maxLength(6)
                            ->required(),
                    ] : [])
                    ->action(function (StockTransfer $record, array $data) {
                        abort_unless((static::isOriginBranch($record) || static::isDestinationBranch($record)) && static::canEdit($record), 403);
                        try {
                            app(ReopenStockTransferToInTransit::class)->execute($record, $data['otp_code'] ?? null, auth()->user());
                            Notification::make()->title('Penerimaan Dibatalkan')->body('Status kembali IN TRANSIT. Cabang tujuan dapat menerima barang ulang.')->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Gagal Membatalkan Penerimaan')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('print_delivery_note')
                    ->label('Surat Jalan')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => $record->status !== 'CANCELLED')
                    ->modalHeading('Konfirmasi Tanda Tangan Surat Jalan')
                    ->modalDescription('Periksa atau edit nama penandatangan di bawah ini sebelum mencetak PDF Surat Jalan.')
                    ->modalSubmitActionLabel('Cetak PDF Surat Jalan')
                    ->fillForm(function (StockTransfer $record): array {
                        $defaults = \App\Actions\StockTransfer\GenerateStockTransferDeliveryNotePdf::resolveDefaultSigners($record);

                        return [
                            'sj_manager_name' => $defaults['manager'],
                            'sj_warehouse_name' => $defaults['warehouse'],
                            'sj_driver_name' => $defaults['driver'],
                            'sj_receiver_name' => $defaults['receiver'],
                        ];
                    })
                    ->form([
                        TextInput::make('sj_manager_name')
                            ->label('Manager Toko (Pengirim)')
                            ->placeholder('Nama Manager Toko')
                            ->maxLength(150),
                        TextInput::make('sj_warehouse_name')
                            ->label('Bag. Gudang')
                            ->placeholder('Nama Petugas Gudang')
                            ->maxLength(150),
                        TextInput::make('sj_driver_name')
                            ->label('Supir')
                            ->placeholder('Nama Supir / Kurir')
                            ->maxLength(150),
                        TextInput::make('sj_receiver_name')
                            ->label('Penerima (Cabang Tujuan)')
                            ->placeholder('Nama Penerima Cabang Tujuan')
                            ->maxLength(150),
                    ])
                    ->action(function (StockTransfer $record, array $data) {
                        $record->update([
                            'sj_manager_name' => trim((string) ($data['sj_manager_name'] ?? '')) ?: null,
                            'sj_warehouse_name' => trim((string) ($data['sj_warehouse_name'] ?? '')) ?: null,
                            'sj_driver_name' => trim((string) ($data['sj_driver_name'] ?? '')) ?: null,
                            'sj_receiver_name' => trim((string) ($data['sj_receiver_name'] ?? '')) ?: null,
                        ]);

                        $generated = app(\App\Actions\StockTransfer\GenerateStockTransferDeliveryNotePdf::class)->execute($record->fresh());

                        return response()->streamDownload(
                            fn () => print($generated['pdf']->output()),
                            $generated['filename'],
                            ['Content-Type' => 'application/pdf']
                        );
                    }),

                ViewAction::make()
                    ->label('Lihat')
                    ->size('xs')
                    ->modalWidth('7xl')
                    ->modalHeading(fn (StockTransfer $record): string => "Detail Transfer {$record->transfer_number}"),

                EditAction::make()
                    ->label('Edit')
                    ->size('xs')
                    ->modalWidth('7xl')
                    ->modalHeading(fn (StockTransfer $record): string => "Edit Transfer {$record->transfer_number}")
                    ->visible(fn (StockTransfer $record): bool => static::isOriginBranch($record) && static::canEdit($record))
                    ->before(function (StockTransfer $record): void {
                        abort_unless(static::isOriginBranch($record) && static::canEdit($record), 403);
                        if ($record->status === 'COMPLETED') {
                            app(RevertStockTransferEffects::class)->execute($record);
                            ReopenStockTransferToInTransit::resetItemReceivingFields($record);
                        }
                    })
                    ->after(function (StockTransfer $record): void {
                        $record->refresh();
                        $items = $record->items()->get();
                        $record->update([
                            'total_qty' => (int) $items->sum('qty'),
                            'total_cost' => (float) $items->sum('total_cost'),
                        ]);

                        if ($record->status === 'COMPLETED') {
                            $record->update(['status' => 'IN_TRANSIT']);
                            app(CompleteStockTransfer::class)->execute(
                                $record->fresh(),
                                [],
                                $record->received_by ?? auth()->id()
                            );
                        }
                    }),

                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => in_array($record->status, ['DRAFT', 'PENDING']) && static::isOriginBranch($record) && static::canEdit($record))
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Transfer')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan transaksi transfer ini?')
                    ->action(function (StockTransfer $record) {
                        abort_unless(static::isOriginBranch($record) && static::canEdit($record), 403);
                        try {
                            app(CancelStockTransfer::class)->execute($record);
                            Notification::make()->title('Transfer Dibatalkan')->success()->send();
                        } catch (\Exception $e) {
                            Notification::make()->title('Gagal Membatalkan')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('lihat_jurnal')
                    ->label('Jurnal')
                    ->icon('heroicon-o-book-open')
                    ->size('xs')
                    ->url(function (StockTransfer $record): string {
                        $activeBranchId = (int) BranchHelper::getActiveBranchId();
                        $branchJournal = \App\Models\JournalEntry::query()
                            ->where('reference_type', StockTransfer::class)
                            ->where('reference_id', $record->id)
                            ->where('branch_id', $activeBranchId)
                            ->first() ?? $record->journalEntry;

                        return \App\Filament\Resources\JournalEntries\JournalEntryResource::getUrl('index') . '?tableSearch=' . urlencode($branchJournal?->entry_no ?? '');
                    })
                    ->openUrlInNewTab()
                    ->visible(fn (StockTransfer $record): bool => $record->status === 'COMPLETED' && $record->journal_entry_id !== null),

                Action::make('lihat_pergerakan_stok')
                    ->label('Stok')
                    ->icon('heroicon-o-arrows-right-left')
                    ->size('xs')
                    ->url(fn (StockTransfer $record): string => \App\Filament\Resources\StockMovements\StockMovementResource::getUrl('index') . "?reference_type=" . urlencode(StockTransfer::class) . "&reference_id={$record->id}")
                    ->openUrlInNewTab()
                    ->visible(fn (StockTransfer $record): bool => $record->status === 'COMPLETED'),

                DeleteAction::make()
                    ->label('Hapus')
                    ->size('xs')
                    ->visible(fn (StockTransfer $record): bool => static::isOriginBranch($record) && static::canDelete($record))
                    ->modalDescription(fn (StockTransfer $record): string => $record->status === 'COMPLETED'
                        ? 'Transfer ini sudah COMPLETED. Menghapusnya akan otomatis mengembalikan stok kedua cabang dan menghapus jurnal akuntansi terkait. Lanjutkan?'
                        : 'Apakah Anda yakin ingin menghapus data transfer ini?')
                    ->using(function (StockTransfer $record): void {
                        abort_unless(static::isOriginBranch($record) && static::canDelete($record), 403);
                        app(DeleteStockTransfer::class)->execute($record);
                    }),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tabs\Tab::make('Detail')
                            ->schema([
                                Section::make('Informasi Transfer')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('transfer_number')->label('No Transfer')->weight(FontWeight::Bold),
                                        TextEntry::make('transfer_date')->label('Tanggal')->date('d/m/Y'),
                                        TextEntry::make('fromBranch.name')->label('Cabang Asal'),
                                        TextEntry::make('toBranch.name')->label('Cabang Tujuan'),
                                        TextEntry::make('status')
                                            ->badge()
                                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                                'IN_TRANSIT' => 'In Transit',
                                                default => $state,
                                            })
                                            ->color(fn (string $state): string => match ($state) {
                                                'DRAFT' => 'gray',
                                                'PENDING' => 'warning',
                                                'APPROVED', 'IN_TRANSIT' => 'info',
                                                'COMPLETED' => 'success',
                                                'CANCELLED' => 'danger',
                                                default => 'gray',
                                            }),
                                        TextEntry::make('total_qty')->label('Total Qty')->numeric(),
                                        TextEntry::make('total_cost')->label('Total Nilai HPP')->money('IDR'),
                                        TextEntry::make('description')->label('Alasan / Deskripsi')->columnSpanFull()->placeholder('-'),
                                    ]),
                            ]),

                        Tabs\Tab::make('Barang')
                            ->schema([
                                RepeatableEntry::make('items')
                                    ->label('Daftar Produk yang Ditransfer')
                                    ->schema([
                                        TextEntry::make('productVariant.product.name')
                                            ->label('Produk')
                                            ->getStateUsing(fn ($record): string => $record->productVariant ? $record->productVariant->displayNameWithVariant() : '-'),
                                        TextEntry::make('productVariant.sku')
                                            ->label('SKU')
                                            ->getStateUsing(fn ($record): string => $record->productVariant ? ($record->productVariant->skuForBranch($record->stockTransfer?->from_branch_id) ?: '-') : '-'),
                                        TextEntry::make('qty')->label('Qty Dikirim')->numeric(),
                                        TextEntry::make('qty_received')->label('Qty Diterima')->numeric()->placeholder('-'),
                                        TextEntry::make('discrepancy_note')
                                            ->label('Temuan Selisih')
                                            ->badge()
                                            ->color(fn ($record): string => match ($record->discrepancy_status) {
                                                'shortage' => 'warning',
                                                'excess' => 'danger',
                                                'match' => 'success',
                                                default => 'gray',
                                            })
                                            ->placeholder('-'),
                                        TextEntry::make('resolution_note')
                                            ->label('Resolusi SKU')
                                            ->placeholder('-')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(5),

                                Section::make('Ringkasan')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('total_qty')->label('Total Qty')->numeric(),
                                        TextEntry::make('total_cost')->label('Total Nilai HPP')->money('IDR'),
                                    ]),
                            ]),

                        Tabs\Tab::make('Accounting')
                            ->schema([
                                Section::make('Informasi Jurnal Umum')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('journalEntry.entry_no')
                                            ->label('No Journal')
                                            ->weight(FontWeight::Bold)
                                            ->placeholder('Belum ada jurnal'),

                                        TextEntry::make('journalEntry.date')
                                            ->label('Tanggal Jurnal')
                                            ->date('d/m/Y')
                                            ->placeholder('-'),
                                    ]),

                                Section::make('Pencatatan Keuangan Sisi Cabang Asal')
                                    ->description(fn ($record) => $record?->fromBranch ? "Cabang Asal: {$record->fromBranch->name}" : '')
                                    ->schema([
                                        RepeatableEntry::make('journalEntry.items')
                                            ->label('Jurnal Cabang Asal')
                                            ->getStateUsing(function ($record) {
                                                if (!$record) return [];
                                                $originJournal = \App\Models\JournalEntry::query()
                                                    ->where('reference_type', StockTransfer::class)
                                                    ->where('reference_id', $record->id)
                                                    ->where('branch_id', $record->from_branch_id)
                                                    ->first() ?? $record->journalEntry;
                                                if (!$originJournal) return [];
                                                return $originJournal->items()
                                                    ->with('account')
                                                    ->get();
                                            })
                                            ->schema([
                                                TextEntry::make('account.name')->label('Nama Akun'),
                                                TextEntry::make('notes')->label('Keterangan'),
                                                TextEntry::make('debit')->label('Debit')->money('IDR'),
                                                TextEntry::make('credit')->label('Credit')->money('IDR'),
                                            ])
                                            ->columns(4),
                                    ])
                                    ->visible(fn ($record) => $record?->journal_entry_id !== null),

                                Section::make('Pencatatan Keuangan Sisi Cabang Tujuan')
                                    ->description(fn ($record) => $record?->toBranch ? "Cabang Tujuan: {$record->toBranch->name}" : '')
                                    ->schema([
                                        RepeatableEntry::make('journalEntry.items')
                                            ->label('Jurnal Cabang Tujuan')
                                            ->getStateUsing(function ($record) {
                                                if (!$record) return [];
                                                $destJournal = \App\Models\JournalEntry::query()
                                                    ->where('reference_type', StockTransfer::class)
                                                    ->where('reference_id', $record->id)
                                                    ->where('branch_id', $record->to_branch_id)
                                                    ->first();
                                                if (!$destJournal) return [];
                                                return $destJournal->items()
                                                    ->with('account')
                                                    ->get();
                                            })
                                            ->schema([
                                                TextEntry::make('account.name')->label('Nama Akun'),
                                                TextEntry::make('notes')->label('Keterangan'),
                                                TextEntry::make('debit')->label('Debit')->money('IDR'),
                                                TextEntry::make('credit')->label('Credit')->money('IDR'),
                                            ])
                                            ->columns(4),
                                    ])
                                    ->visible(fn ($record) => $record?->journal_entry_id !== null),
                            ]),

                        Tabs\Tab::make('Activity')
                            ->schema([
                                Section::make('Riwayat Waktu Transaksi')
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('created_at')->label('Dibuat Pada')->dateTime('d/m/Y H:i:s'),
                                        TextEntry::make('submitted_at')->label('Diajukan Pada')->dateTime('d/m/Y H:i:s')->placeholder('-'),
                                        TextEntry::make('approved_at')->label('Disetujui Pada')->dateTime('d/m/Y H:i:s')->placeholder('-'),
                                        TextEntry::make('in_transit_at')->label('Mulai In Transit')->dateTime('d/m/Y H:i:s')->placeholder('-'),
                                        TextEntry::make('completed_at')->label('Diterima / Selesai Pada')->dateTime('d/m/Y H:i:s')->placeholder('-'),
                                        TextEntry::make('receivedBy.name')->label('Diterima Oleh')->placeholder('-'),
                                        TextEntry::make('cancelled_at')->label('Dibatalkan Pada')->dateTime('d/m/Y H:i:s')->placeholder('-'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function makeReceiveAction(?callable $afterComplete = null): Action
    {
        return Action::make('terima_barang')
            ->label('Terima Barang')
            ->icon('heroicon-o-inbox-arrow-down')
            ->color('success')
            ->visible(function (StockTransfer $record): bool {
                if (! in_array($record->status, ['IN_TRANSIT', 'APPROVED'], true) || ! static::canEdit($record)) {
                    return false;
                }

                return static::isDestinationBranch($record);
            })
            ->modalWidth('7xl')
            ->modalHeading('Terima Barang Transfer Antar Cabang')
            ->modalSubmitActionLabel('Konfirmasi Terima Barang')
            ->modalCancelActionLabel('Batal')
            ->fillForm(fn (StockTransfer $record): array => [
                'items' => app(AnalyzeStockTransferItemSkuConflict::class)->buildReceiveFormItems($record),
            ])
            ->form(fn (StockTransfer $record): array => [
                Placeholder::make('receive_header')
                    ->hiddenLabel()
                    ->content(view('backoffice.stock-transfers.receive-header', [
                        'transfer' => $record->loadMissing(['fromBranch', 'toBranch']),
                    ])),

                Repeater::make('items')
                    ->label('Daftar Produk yang Ditransfer')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->schema([
                        Hidden::make('item_id'),
                        Hidden::make('sku_rule'),
                        Hidden::make('rule_label'),
                        Hidden::make('rule_description'),
                        Hidden::make('branch_name'),
                        Hidden::make('branch_sku'),
                        Hidden::make('allow_sync'),
                        Hidden::make('allow_separate'),
                        Hidden::make('allow_overwrite_incoming_sku'),
                        Hidden::make('allow_overwrite_branch_sku'),
                        Hidden::make('requires_action'),
                        Hidden::make('has_duplicate_target'),

                        TextInput::make('product_name')
                            ->label(fn (Get $get): string => $get('requires_action') ? 'Nama Barang (Bisa Diedit)' : 'Nama Barang')
                            ->disabled(fn (Get $get): bool => ! (bool) $get('requires_action'))
                            ->dehydrated(fn (Get $get): bool => (bool) $get('requires_action'))
                            ->columnSpan(3),

                        Select::make('resolution')
                            ->label('Aksi Resolusi SKU')
                            ->native(false)
                            ->placeholder(function (Get $get): string {
                                if ($get('requires_action')) {
                                    return '-- Pilih Tindakan SKU --';
                                }

                                return match ($get('sku_rule')) {
                                    AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY => 'Otomatis: Auto Copy',
                                    AnalyzeStockTransferItemSkuConflict::RULE_4_EXACT => 'Otomatis: 100% Aman',
                                    default => 'Otomatis',
                                };
                            })
                            ->options(function (Get $get): array {
                                $opts = [];
                                if ($get('allow_overwrite_incoming_sku')) {
                                    $opts['overwrite_incoming_sku'] = 'Timpa dengan SKU Barang Masuk (' . ($get('sku') ?: '-') . ')';
                                }
                                if ($get('allow_overwrite_branch_sku')) {
                                    $opts['overwrite_branch_sku'] = 'Timpa dengan SKU Barang Asal Cabang (' . ($get('branch_sku') ?: '-') . ')';
                                }
                                if ($get('allow_sync')) {
                                    $opts['sync'] = 'Sinkronisasi (Samakan dengan Pusat)';
                                }
                                if ($get('allow_separate')) {
                                    if ($get('sku_rule') === AnalyzeStockTransferItemSkuConflict::RULE_5_DUPLICATE_NAME) {
                                        $opts['keep_separate'] = 'Pisahkan (Buat Barang Baru)';
                                    } else {
                                        $opts['separate'] = 'Pisahkan (Generate SKU Baru Cabang)';
                                    }
                                }

                                return $opts;
                            })
                            ->disabled(fn (Get $get): bool => ! (bool) $get('requires_action'))
                            ->dehydrated(fn (Get $get): bool => (bool) $get('requires_action'))
                            ->required(fn (Get $get): bool => (bool) $get('requires_action'))
                            ->columnSpan(4),

                        TextInput::make('sku')
                            ->label('SKU')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(2),

                        TextInput::make('qty_sent')
                            ->label('Kirim')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(1),

                        TextInput::make('qty_received')
                            ->label('Terima')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->placeholder('Qty')
                            ->live()
                            ->columnSpan(1),

                        Placeholder::make('discrepancy_preview')
                            ->label('Status')
                            ->content(fn (Get $get) => view('backoffice.stock-transfers.receive-discrepancy-badge', [
                                'qtySent' => $get('qty_sent'),
                                'qtyReceived' => $get('qty_received'),
                            ]))
                            ->columnSpan(1),

                        Placeholder::make('sku_rule_info')
                            ->hiddenLabel()
                            ->content(fn (Get $get) => view('backoffice.stock-transfers.receive-sku-rule-banner', [
                                'rule' => $get('sku_rule'),
                                'label' => $get('rule_label'),
                                'description' => $get('rule_description'),
                                'branchName' => $get('branch_name'),
                                'branchSku' => $get('branch_sku'),
                                'hasDuplicateTarget' => (bool) $get('has_duplicate_target'),
                            ]))
                            ->columnSpanFull(),
                    ])
                    ->columns(12),
            ])
            ->action(function (StockTransfer $record, array $data) use ($afterComplete) {
                abort_unless(static::isDestinationBranch($record) && static::canEdit($record), 403);
                try {
                    $receivedItems = [];
                    foreach ($data['items'] ?? [] as $row) {
                        $itemId = (int) ($row['item_id'] ?? 0);
                        if ($itemId > 0) {
                            $receivedItems[$itemId] = [
                                'qty_received' => $row['qty_received'] ?? null,
                                'resolution' => $row['resolution'] ?? null,
                                'resolved_name' => $row['product_name'] ?? null,
                            ];
                        }
                    }

                    $completed = app(CompleteStockTransfer::class)->execute($record, $receivedItems, auth()->id());
                    $findingsCount = $completed->items()->where('discrepancy_status', '!=', 'match')->count();

                    Notification::make()
                        ->title('Barang Berhasil Diterima')
                        ->body($findingsCount > 0
                            ? "Stok & jurnal telah diposting dengan {$findingsCount} item tercatat memiliki temuan selisih qty."
                            : 'Stok telah dipindahkan dan Jurnal Akuntansi berhasil diposting.')
                        ->success()
                        ->send();

                    if ($afterComplete) {
                        $afterComplete($completed);
                    }
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Gagal Menerima Barang')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    protected static function isOriginBranch(StockTransfer $record): bool
    {
        return (int) $record->from_branch_id === (int) BranchHelper::getActiveBranchId();
    }

    protected static function isDestinationBranch(StockTransfer $record): bool
    {
        return (int) $record->to_branch_id === (int) BranchHelper::getActiveBranchId();
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();

        return parent::getEloquentQuery()
            ->where(function (\Illuminate\Database\Eloquent\Builder $query) use ($activeBranchId) {
                $query->where('from_branch_id', $activeBranchId)
                    ->orWhere(function (\Illuminate\Database\Eloquent\Builder $incoming) use ($activeBranchId) {
                        $incoming->where('to_branch_id', $activeBranchId)
                            ->where('status', '!=', 'DRAFT');
                    });
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockTransfers::route('/'),
        ];
    }
}
