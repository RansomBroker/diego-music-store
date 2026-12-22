<?php

namespace App\Filament\Resources\ReceiptSettings\Schemas;

use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\ReceiptSetting;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReceiptSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        $categoryFields = [];
        $defaults = ReceiptSetting::defaultCategorySettings('80mm');

        foreach (ReceiptSetting::DOCUMENT_CATEGORIES as $catKey => $catLabel) {
            $isCat = fn ($get) => ($get('active_category') ?: 'struk') === $catKey;

            $categoryFields[] = Select::make("category_settings.{$catKey}.paper_width")
                ->label("Ukuran Kertas — {$catLabel}")
                ->options(ReceiptSetting::PAPER_WIDTH_OPTIONS)
                ->default($defaults[$catKey]['paper_width'])
                ->selectablePlaceholder(false)
                ->required()
                ->live()
                ->visible($isCat)
                ->dehydratedWhenHidden()
                ->afterStateUpdated(function ($state, callable $set) use ($catKey) {
                    if ($catKey === 'struk' && $state) {
                        $set('paper_width', $state);
                    }
                });

            $categoryFields[] = TextInput::make("category_settings.{$catKey}.logo_size")
                ->label("Ukuran Logo (px) — {$catLabel}")
                ->numeric()
                ->minValue(20)
                ->maxValue(140)
                ->suffix('px')
                ->default($defaults[$catKey]['logo_size'])
                ->required()
                ->live(onBlur: true)
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = TextInput::make("category_settings.{$catKey}.store_display_name")
                ->label("Judul Utama — {$catLabel}")
                ->placeholder('Contoh: Diego Music Store')
                ->maxLength(255)
                ->live(onBlur: true)
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = TextInput::make("category_settings.{$catKey}.header_text")
                ->label("Pesan Header / Sambutan — {$catLabel}")
                ->placeholder('Contoh: Selamat Datang! Layanan Musik Terbaik')
                ->maxLength(500)
                ->live(onBlur: true)
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = Toggle::make("category_settings.{$catKey}.show_logo")
                ->label('Tampilkan Logo Toko')
                ->default(true)
                ->live()
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = Toggle::make("category_settings.{$catKey}.show_customer")
                ->label($catKey === 'penawaran' ? 'Tampilkan Ditujukan Kepada (Pelanggan)' : 'Tampilkan Nama Pelanggan')
                ->default(true)
                ->live()
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = Toggle::make("category_settings.{$catKey}.show_cashier")
                ->label($catKey === 'penawaran' ? 'Tampilkan Disiapkan Oleh (Kasir/Sales)' : 'Tampilkan Nama Kasir')
                ->default(true)
                ->live()
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = Toggle::make("category_settings.{$catKey}.show_tax_details")
                ->label('Tampilkan Detail PPN / Pajak')
                ->default(true)
                ->live()
                ->visible($isCat)
                ->dehydratedWhenHidden();

            $categoryFields[] = Textarea::make("category_settings.{$catKey}.footer_text")
                ->label("Catatan Kaki (Footer) — {$catLabel}")
                ->rows(2)
                ->maxLength(500)
                ->live(onBlur: true)
                ->columnSpanFull()
                ->visible($isCat)
                ->dehydratedWhenHidden();

            if ($catKey !== 'struk') {
                $extraNotesLabel = match ($catKey) {
                    'bill' => 'Info Rekening / Catatan Pembayaran Tagihan',
                    'invoice' => 'Catatan Pembayaran / Info Rekening Invoice',
                    'penawaran' => 'Catatan Pembayaran / Syarat Penawaran',
                    default => "Catatan Tambahan — {$catLabel}",
                };

                $categoryFields[] = Textarea::make("category_settings.{$catKey}.invoice_footer_notes")
                    ->label($extraNotesLabel)
                    ->rows(2)
                    ->maxLength(1000)
                    ->live(onBlur: true)
                    ->columnSpanFull()
                    ->visible($isCat)
                    ->dehydratedWhenHidden();
            }
        }

        $isBarcode = fn ($get) => ($get('active_category') ?: 'struk') === 'barcode';
        $barcodeDefaults = ReceiptSetting::defaultBarcodeSettings();

        $categoryFields[] = Select::make('category_settings.barcode.layout')
            ->label('Preset Tata Letak Stiker Barcode')
            ->options(ReceiptSetting::BARCODE_LAYOUT_OPTIONS)
            ->default($barcodeDefaults['layout'])
            ->selectablePlaceholder(false)
            ->required()
            ->live()
            ->columnSpanFull()
            ->visible($isBarcode)
            ->dehydratedWhenHidden()
            ->afterStateUpdated(function ($state, callable $set) {
                $preset = ReceiptSetting::barcodePresetDimensions((string) $state);
                if ($preset !== null) {
                    foreach ($preset as $dimKey => $dimVal) {
                        $set("category_settings.barcode.{$dimKey}", $dimVal);
                    }
                }
            });

        $barcodeNumberFields = [
            'label_width' => ['label' => 'Lebar Stiker (mm)', 'min' => 10, 'max' => 200],
            'label_height' => ['label' => 'Tinggi Stiker (mm)', 'min' => 10, 'max' => 200],
            'columns' => ['label' => 'Kolom (1-5)', 'min' => 1, 'max' => 5],
            'gap_x' => ['label' => 'Jarak X (mm)', 'min' => 0, 'max' => 50],
            'gap_y' => ['label' => 'Jarak Y (mm)', 'min' => 0, 'max' => 50],
            'font_size' => ['label' => 'Ukuran Font (px)', 'min' => 7, 'max' => 16],
            'barcode_height' => ['label' => 'Tinggi Barcode (px)', 'min' => 20, 'max' => 70],
        ];
        foreach ($barcodeNumberFields as $bKey => $meta) {
            $categoryFields[] = TextInput::make("category_settings.barcode.{$bKey}")
                ->label($meta['label'])
                ->numeric()
                ->minValue($meta['min'])
                ->maxValue($meta['max'])
                ->default($barcodeDefaults[$bKey])
                ->required()
                ->live(onBlur: true)
                ->visible($isBarcode)
                ->dehydratedWhenHidden()
                ->afterStateUpdated(fn (callable $set) => $set('category_settings.barcode.layout', 'custom'));
        }

        $barcodeToggles = [
            'show_store' => 'Tampilkan Nama Toko',
            'show_name' => 'Tampilkan Nama Produk',
            'show_price' => 'Tampilkan Harga Jual',
            'show_code' => 'Tampilkan Kode Barcode',
            'show_sku' => 'Tampilkan SKU',
        ];

        $categoryFields[] = TextInput::make('category_settings.barcode.offset_x')
            ->label('Kalibrasi Offset X (mm)')
            ->helperText('Negatif (-) geser kiri, positif (+) geser kanan.')
            ->numeric()
            ->step(0.5)
            ->minValue(-15)
            ->maxValue(15)
            ->default(0)
            ->live(onBlur: true)
            ->visible($isBarcode)
            ->dehydratedWhenHidden();

        $categoryFields[] = TextInput::make('category_settings.barcode.offset_y')
            ->label('Kalibrasi Offset Y (mm)')
            ->helperText('Negatif (-) geser atas, positif (+) geser bawah.')
            ->numeric()
            ->step(0.5)
            ->minValue(-15)
            ->maxValue(15)
            ->default(0)
            ->live(onBlur: true)
            ->visible($isBarcode)
            ->dehydratedWhenHidden();
        foreach ($barcodeToggles as $tKey => $tLabel) {
            $categoryFields[] = Toggle::make("category_settings.barcode.{$tKey}")
                ->label($tLabel)
                ->default($barcodeDefaults[$tKey])
                ->live()
                ->visible($isBarcode)
                ->dehydratedWhenHidden();
        }

        return $schema
            ->columns(1)
            ->components([
                Grid::make([
                    'default' => 1,
                    'lg' => 5,
                ])
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(1)
                            ->columnSpan([
                                'default' => 1,
                                'lg' => 3,
                            ])
                            ->schema([
                                Section::make('Cabang & Pengaturan per Kategori')
                                    ->schema([
                                        Select::make('branch_id')
                                            ->label('Cabang')
                                            ->options(fn () => BranchHelper::getAllowedBranchesQuery()->pluck('name', 'id'))
                                            ->default(fn () => auth()->check() ? BranchHelper::getActiveBranchId() : null)
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->unique(table: 'receipt_settings', column: 'branch_id', ignoreRecord: true)
                                            ->disabled(fn ($record) => $record !== null)
                                            ->dehydrated()
                                            ->live(),

                                        ToggleButtons::make('active_category')
                                            ->label('Pilih Kategori Struk / Tagihan')
                                            ->options(ReceiptSetting::CATEGORIES)
                                            ->default('struk')
                                            ->inline()
                                            ->dehydrated(false)
                                            ->live(),

                                        Grid::make(2)
                                            ->schema($categoryFields),
                                    ]),
                            ]),

                        Section::make('Live Preview Struk & Tagihan')
                            ->columnSpan([
                                'default' => 1,
                                'lg' => 2,
                            ])
                            ->schema([
                                Placeholder::make('receipt_preview')
                                    ->hiddenLabel()
                                    ->content(function ($get, $component) {
                                        $containerStatePath = trim((string) $component->getContainer()->getStatePath(), '.');
                                        $syncCategoryState = $containerStatePath !== ''
                                            ? "{$containerStatePath}.active_category"
                                            : 'active_category';

                                        return view('backoffice.receipt-settings.live-preview', [
                                            'branchId' => $get('branch_id'),
                                            'store_display_name' => $get('store_display_name') ?? '',
                                            'header_text' => $get('header_text') ?? '',
                                            'footer_text' => $get('footer_text') ?? '',
                                            'invoice_footer_notes' => $get('invoice_footer_notes') ?? '',
                                            'paper_width' => $get('category_settings.struk.paper_width') ?: ($get('paper_width') ?: '80mm'),
                                            'category_settings' => $get('category_settings') ?: ReceiptSetting::defaultCategorySettings($get('paper_width') ?: '80mm'),
                                            'activeCategory' => $get('active_category') ?: 'struk',
                                            'syncCategoryState' => $syncCategoryState,
                                            'show_logo' => (bool) ($get('show_logo') ?? true),
                                            'show_customer' => (bool) ($get('show_customer') ?? true),
                                            'show_cashier' => (bool) ($get('show_cashier') ?? true),
                                            'show_tax_details' => (bool) ($get('show_tax_details') ?? true),
                                        ]);
                                    }),
                            ]),
                    ]),
            ]);
    }
}

