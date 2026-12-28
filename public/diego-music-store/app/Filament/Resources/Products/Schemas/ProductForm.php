<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Components\CreatableSelect;
use App\Helpers\FormatHelper;
use App\Helpers\PricingTierHelper;
use App\Helpers\ProductHelper;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rules\Unique;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        // 1. Fetch dynamic pricing tiers strictly scoped to active branch
        $activeBranchId = null;
        if (auth()->check()) {
            try {
                $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
            } catch (\Throwable) {
                $activeBranchId = null;
            }
        }
        $pricingTiers = PricingTier::forBranch($activeBranchId)->orderBy('id')->get();

        $skuUniqueRule = function (Unique $rule, $record) {
            if ($record) {
                $product = $record instanceof \App\Models\ProductVariant ? $record->product : $record;
                if ($product) {
                    $variantIds = $product->variants()->pluck('id')->toArray();
                    return $rule->whereNotIn('id', $variantIds);
                }
            }
            return $rule;
        };

        // Build fresh field factories per tab/repeater so tabs never collide on shared component references
        $singleTierOverrides = self::buildTierOverrideHiddenFields($pricingTiers);
        $singleTierFields = self::buildTierFields($pricingTiers, isVariantRow: false, contextKey: 'single');
        $serviceTierOverrides = self::buildTierOverrideHiddenFields($pricingTiers);
        $serviceTierFields = self::buildTierFields($pricingTiers, isVariantRow: false, contextKey: 'service');
        $bundleTierOverrides = self::buildTierOverrideHiddenFields($pricingTiers);
        $bundleTierFields = self::buildTierFields($pricingTiers, isVariantRow: false, contextKey: 'bundle');
        $variantTierOverrides = self::buildTierOverrideHiddenFields($pricingTiers);
        $variantTierFields = self::buildTierFields($pricingTiers, isVariantRow: true, contextKey: 'variant');

        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Produk')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Detail Produk')
                            ->icon('heroicon-o-cube')
                            ->schema([
                                Grid::make(['default' => 1, 'lg' => 12])
                                    ->columnSpanFull()
                                    ->schema([
                                        Group::make([
                                            Section::make('Informasi Umum')
                                ->compact()
                                ->schema([
                                    Grid::make(['default' => 1, 'sm' => 2])
                                        ->schema([
                                            TextInput::make('name')
                                                ->required()
                                                ->maxLength(255)
                                                ->columnSpanFull()
                                                ->label('Nama Produk'),

                                        Select::make('type')
                                            ->required()
                                            ->options([
                                                'physical' => 'Barang Fisik',
                                                'bundle' => 'Produk Bundling',
                                                'service' => 'Jasa / Layanan',
                                            ])
                                            ->default('physical')
                                            ->reactive()
                                            ->label('Tipe Produk'),

                                        Select::make('unit_id')
                                            ->options(fn () => \App\Models\Unit::where('is_active', true)->whereNull('base_unit_id')->pluck('name', 'id'))
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->label('Satuan Produk'),

                                        CreatableSelect::make('category')
                                            ->options(fn () => Product::whereNotNull('category')->distinct()->pluck('category', 'category')->toArray())
                                            ->label('Kategori'),

                                        CreatableSelect::make('brand')
                                            ->options(fn () => Product::whereNotNull('brand')->distinct()->pluck('brand', 'brand')->toArray())
                                            ->label('Merk'),

                                        CreatableSelect::make('supplier_id')
                                            ->options(fn () => \App\Models\Supplier::pluck('name', 'id')->toArray())
                                            ->label('Supplier'),

                                        TextInput::make('minimum_stock')
                                            ->numeric()
                                            ->default(0)
                                            ->label('Stok Minimum'),

                                        FileUpload::make('image_path')
                                            ->image()
                                            ->disk('public')
                                            ->visibility('public')
                                            ->directory('products')
                                            ->label('Foto Produk'),

                                        Toggle::make('is_active')
                                            ->default(true)
                                            ->label('Status Aktif')
                                            ->inline(false),
                                    ]),

                                    Textarea::make('description')
                                        ->rows(2)
                                        ->maxLength(1000)
                                        ->label('Deskripsi Produk'),
                                ]),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 5]),

                        Group::make([
                Section::make('Varian / Spesifikasi & Harga')
                    ->compact()
                    ->visible(fn ($get): bool => ($get('type') ?? 'physical') === 'physical')
                    ->schema([
                                Toggle::make('has_variants')
                                    ->label('Produk ini memiliki beberapa varian (warna, ukuran, dll.)')
                                    ->reactive(),

                                // If has_variants = true
                                Group::make([
                                    Placeholder::make('variant_headers')
                                        ->hiddenLabel()
                                        ->content(fn () => view('backoffice.products.variant-table-header', [
                                            'pricingTiers' => $pricingTiers,
                                        ]))
                                        ->extraAttributes(function () use ($pricingTiers) {
                                            $canViewCost = \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost');
                                            $baseWidth = $canViewCost ? 1682 : 1292;
                                            return [
                                                'style' => 'min-width: ' . ($baseWidth + (140 * count($pricingTiers)) + 56) . 'px;'
                                            ];
                                        }),

                                    Repeater::make('variants')
                                        ->hiddenLabel()
                                        ->reorderable(false)
                                        ->schema([
                                            Hidden::make('id'),
                                            ...$variantTierOverrides,
                                            Group::make([
                                                TextInput::make('name')
                                                    ->required()
                                                    ->hiddenLabel()
                                                    ->placeholder('Nama Varian'),

                                                TextInput::make('sku')
                                                    ->unique(ProductVariant::class, 'sku', ignoreRecord: false, modifyRuleUsing: $skuUniqueRule)
                                                    ->placeholder(fn () => 'Auto (' . ProductHelper::peekNextSku() . ')')
                                                    ->hiddenLabel(),

                                                TextInput::make('barcode')
                                                    ->default(fn () => ProductHelper::generateUniqueBarcode())
                                                    ->hiddenLabel()
                                                    ->placeholder('Barcode'),

                                                TextInput::make('barcode_name')
                                                    ->maxLength(120)
                                                    ->hiddenLabel()
                                                    ->placeholder('Nama Singkat Barcode'),

                                                TextInput::make('cost_price')
                                                    ->rupiah()
                                                    ->required(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost'))
                                                    ->live(onBlur: true)
                                                    ->afterStateUpdated(function ($get, $set) use ($pricingTiers) {
                                                        $hpp = (int) round(FormatHelper::parseRupiah($get('cost_price')))
                                                            + (int) round(FormatHelper::parseRupiah($get('estimated_shipping')));
                                                        $set('hpp', $hpp);
                                                        self::syncAutoTierPrices($get, $set, $pricingTiers);
                                                    })
                                                    ->hiddenLabel()
                                                    ->placeholder('Harga Beli')
                                                    ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                                TextInput::make('price')
                                                    ->rupiah()
                                                    ->required()
                                                    ->live(onBlur: true)
                                                    ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                        self::syncAutoTierPrices($get, $set, $pricingTiers);
                                                    })
                                                    ->hiddenLabel()
                                                    ->placeholder('Harga Jual'),

                                                TextInput::make('estimated_shipping')
                                                    ->rupiah()
                                                    ->readOnly()
                                                    ->dehydrated(false)
                                                    ->default(0)
                                                    ->hiddenLabel()
                                                    ->placeholder('Ongkir')
                                                    ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                                TextInput::make('hpp')
                                                    ->rupiah()
                                                    ->readOnly()
                                                    ->hiddenLabel()
                                                    ->placeholder('HPP')
                                                    ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                                TextInput::make('discount_value')
                                                    ->rupiah(prefix: false, condition: fn ($get): bool => ($get('discount_type') ?? 'percent') !== 'percent')
                                                    ->default(0)
                                                    ->hiddenLabel()
                                                    ->placeholder('Diskon')
                                                    ->prefixAction(
                                                        Action::make('toggleDiscountType')
                                                            ->link()
                                                            ->label(fn ($get) => ($get('discount_type') ?? 'percent') === 'percent' ? '%' : 'Rp')
                                                            ->action(function ($set, $get) {
                                                                $newType = ($get('discount_type') ?? 'percent') === 'percent' ? 'fixed' : 'percent';
                                                                $set('discount_type', $newType);
                                                            })
                                                    ),

                                                Hidden::make('discount_type')
                                                    ->default('percent'),

                                                TextInput::make('tax_value')
                                                    ->rupiah(prefix: false, condition: fn ($get): bool => ($get('tax_type') ?? 'percent') !== 'percent')
                                                    ->default(0)
                                                    ->hiddenLabel()
                                                    ->placeholder('PPN')
                                                    ->prefixAction(
                                                        Action::make('toggleTaxType')
                                                            ->link()
                                                            ->label(fn ($get) => $get('tax_type') === 'percent' ? '%' : 'Rp')
                                                            ->action(function ($set, $get) {
                                                                $newType = $get('tax_type') === 'percent' ? 'fixed' : 'percent';
                                                                $set('tax_type', $newType);
                                                            })
                                                    ),

                                                Hidden::make('tax_type')
                                                    ->default('percent'),

                                                Toggle::make('allow_manual_discount')
                                                    ->label('Diskon Manual POS')
                                                    ->default(true)
                                                    ->inline(false),

                                                ...$variantTierFields
                                            ])
                                            ->columns(1)
                                            ->extraAttributes([
                                                'class' => 'variant-grid'
                                            ])
                                        ])
                                        ->columns(1)
                                        ->extraAttributes([
                                            'style' => 'min-width: ' . (1682 + (140 * count($pricingTiers)) + 56) . 'px;'
                                        ]),
                                ])
                                ->visible(fn ($get): bool => (bool) $get('has_variants'))
                                ->extraAttributes([
                                    'class' => 'overflow-x-auto pb-4 variant-table-container',
                                    'style' => 'width: 100%;',
                                    'x-data' => '{}',
                                    'x-on:scroll' => "\$el.querySelectorAll('[data-frozen-header]').forEach(function(el){ el.style.transform = 'translateX(' + \$el.scrollLeft + 'px)'; })",
                                ]),

                                // If has_variants = false
                                Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])
                                    ->visible(fn ($get): bool => ! $get('has_variants'))
                                    ->schema([
                                        TextInput::make('sku')
                                            ->unique(ProductVariant::class, 'sku', ignoreRecord: false, modifyRuleUsing: $skuUniqueRule)
                                            ->placeholder(fn () => 'Otomatis (contoh: ' . ProductHelper::peekNextSku() . ')')
                                            ->helperText('Kosongkan agar SKU diisi otomatis berurutan saat disimpan.')
                                            ->label('SKU (Barcode/Kode Barang)'),

                                        TextInput::make('barcode')
                                            ->default(fn () => ProductHelper::generateUniqueBarcode())
                                            ->label('Barcode EAN/UPC'),

                                        TextInput::make('barcode_name')
                                            ->maxLength(120)
                                            ->label('Nama Singkat Barcode')
                                            ->placeholder('Opsional (kosong = pakai Nama Produk)')
                                            ->helperText('Nama ringkas yang tampil saat cetak label barcode.'),

                                        TextInput::make('cost_price')
                                            ->rupiah()
                                            ->required(fn ($get): bool => ! $get('has_variants') && \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost'))
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers) {
                                                $hpp = (int) round(FormatHelper::parseRupiah($get('cost_price')))
                                                    + (int) round(FormatHelper::parseRupiah($get('estimated_shipping')));
                                                $set('hpp', $hpp);
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('Harga Beli Dasar')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('price')
                                            ->rupiah()
                                            ->required(fn ($get): bool => ! $get('has_variants'))
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('Harga Jual Dasar'),

                                        TextInput::make('estimated_shipping')
                                            ->rupiah()
                                            ->readOnly()
                                            ->dehydrated(false)
                                            ->default(0)
                                            ->label('Estimasi Ongkir per Unit')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('hpp')
                                            ->rupiah()
                                            ->readOnly()
                                            ->label('HPP Awal setelah Ongkir')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('discount_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('discount_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Diskon Produk')
                                            ->prefixAction(
                                                Action::make('toggleSingleDiscountType')
                                                    ->link()
                                                    ->label(fn ($get) => ($get('discount_type') ?? 'percent') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = ($get('discount_type') ?? 'percent') === 'percent' ? 'fixed' : 'percent';
                                                        $set('discount_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('discount_type')
                                            ->default('percent'),

                                        TextInput::make('tax_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('tax_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Pajak (PPN)')
                                            ->prefixAction(
                                                Action::make('toggleSingleTaxType')
                                                    ->link()
                                                    ->label(fn ($get) => $get('tax_type') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = $get('tax_type') === 'percent' ? 'fixed' : 'percent';
                                                        $set('tax_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('tax_type')
                                            ->default('percent'),

                                        Toggle::make('allow_manual_discount')
                                            ->label('Izinkan Diskon Manual di POS')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Group::make([
                                    Placeholder::make('single_tier_prices_title')
                                        ->hiddenLabel()
                                        ->content(fn () => new \Illuminate\Support\HtmlString('<div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 mt-6 border-b pb-2 border-gray-200 dark:border-gray-700">Harga Tingkatan (Tier Prices)</div>')),
                                    ...$singleTierOverrides,
                                    Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])
                                        ->schema($singleTierFields),
                                ])
                                ->visible(fn ($get): bool => ! $get('has_variants')),
                            ]),

                Section::make('Detail Jasa & Harga')
                    ->compact()
                    ->visible(fn ($get): bool => $get('type') === 'service')
                    ->schema([
                                Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])
                                    ->schema([
                                        TextInput::make('sku')
                                            ->unique(ProductVariant::class, 'sku', ignoreRecord: false, modifyRuleUsing: $skuUniqueRule)
                                            ->placeholder(fn () => 'Otomatis (contoh: ' . ProductHelper::peekNextSku() . ')')
                                            ->helperText('Kosongkan agar SKU diisi otomatis berurutan saat disimpan.')
                                            ->label('SKU (Kode Jasa)'),

                                        TextInput::make('barcode')
                                            ->default(fn () => ProductHelper::generateUniqueBarcode())
                                            ->label('Barcode EAN/UPC'),

                                        TextInput::make('barcode_name')
                                            ->maxLength(120)
                                            ->label('Nama Singkat Barcode')
                                            ->placeholder('Opsional (kosong = pakai Nama Produk)')
                                            ->helperText('Nama ringkas yang tampil saat cetak label barcode.'),

                                        TextInput::make('cost_price')
                                            ->rupiah()
                                            ->label('Biaya/Modal Jasa')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('price')
                                            ->rupiah()
                                            ->required(fn ($get): bool => $get('type') === 'service')
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('Harga Jual Dasar'),

                                        TextInput::make('hpp')
                                            ->rupiah()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('HPP Jasa')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('discount_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('discount_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Diskon Jasa')
                                            ->prefixAction(
                                                Action::make('toggleJasaDiscountType')
                                                    ->link()
                                                    ->label(fn ($get) => ($get('discount_type') ?? 'percent') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = ($get('discount_type') ?? 'percent') === 'percent' ? 'fixed' : 'percent';
                                                        $set('discount_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('discount_type')
                                            ->default('percent'),

                                        TextInput::make('tax_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('tax_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Pajak (PPN)')
                                            ->prefixAction(
                                                Action::make('toggleJasaTaxType')
                                                    ->link()
                                                    ->label(fn ($get) => $get('tax_type') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = $get('tax_type') === 'percent' ? 'fixed' : 'percent';
                                                        $set('tax_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('tax_type')
                                            ->default('percent'),

                                        Toggle::make('allow_manual_discount')
                                            ->label('Izinkan Diskon Manual di POS')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Section::make('Harga Tingkatan (Tier Prices) untuk Jasa')
                                    ->compact()
                                    ->schema([
                                        ...$serviceTierOverrides,
                                        Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])->schema($serviceTierFields),
                                    ]),
                            ]),

                Section::make('Komponen Bundling & Harga')
                    ->compact()
                    ->visible(fn ($get): bool => $get('type') === 'bundle')
                    ->schema([
                                Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])
                                    ->schema([
                                        TextInput::make('sku')
                                            ->unique(ProductVariant::class, 'sku', ignoreRecord: false, modifyRuleUsing: $skuUniqueRule)
                                            ->placeholder(fn () => 'Otomatis (contoh: ' . ProductHelper::peekNextSku() . ')')
                                            ->helperText('Kosongkan agar SKU diisi otomatis berurutan saat disimpan.')
                                            ->label('SKU Paket (Bundling)'),

                                        TextInput::make('barcode')
                                            ->default(fn () => ProductHelper::generateUniqueBarcode())
                                            ->label('Barcode EAN/UPC'),

                                        TextInput::make('barcode_name')
                                            ->maxLength(120)
                                            ->label('Nama Singkat Barcode')
                                            ->placeholder('Opsional (kosong = pakai Nama Produk)')
                                            ->helperText('Nama ringkas yang tampil saat cetak label barcode.'),

                                        TextInput::make('cost_price')
                                            ->rupiah()
                                            ->label('Harga Beli Dasar Paket')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('price')
                                            ->rupiah()
                                            ->required(fn ($get): bool => $get('type') === 'bundle')
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('Harga Jual Paket'),

                                        TextInput::make('hpp')
                                            ->rupiah()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function ($get, $set) use ($pricingTiers): void {
                                                self::syncAutoTierPrices($get, $set, $pricingTiers);
                                            })
                                            ->label('HPP Awal Paket')
                                            ->visible(fn () => \App\Helpers\PermissionHelper::can(auth()->user(), 'inventory.view_cost')),

                                        TextInput::make('discount_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('discount_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Diskon Paket')
                                            ->prefixAction(
                                                Action::make('toggleBundleDiscountType')
                                                    ->link()
                                                    ->label(fn ($get) => ($get('discount_type') ?? 'percent') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = ($get('discount_type') ?? 'percent') === 'percent' ? 'fixed' : 'percent';
                                                        $set('discount_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('discount_type')
                                            ->default('percent'),

                                        TextInput::make('tax_value')
                                            ->rupiah(prefix: false, condition: fn ($get): bool => ($get('tax_type') ?? 'percent') !== 'percent')
                                            ->default(0)
                                            ->label('Pajak (PPN)')
                                            ->prefixAction(
                                                Action::make('toggleBundleTaxType')
                                                    ->link()
                                                    ->label(fn ($get) => $get('tax_type') === 'percent' ? '%' : 'Rp')
                                                    ->action(function ($set, $get) {
                                                        $newType = $get('tax_type') === 'percent' ? 'fixed' : 'percent';
                                                        $set('tax_type', $newType);
                                                    })
                                            ),

                                        Hidden::make('tax_type')
                                            ->default('percent'),

                                        Toggle::make('allow_manual_discount')
                                            ->label('Izinkan Diskon Manual di POS')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Group::make([
                                    Placeholder::make('bundle_tier_prices_title')
                                        ->hiddenLabel()
                                        ->content(fn () => new \Illuminate\Support\HtmlString('<div class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3 mt-6 border-b pb-2 border-gray-200 dark:border-gray-700">Harga Tingkatan (Tier Prices) untuk Paket</div>')),
                                    ...$bundleTierOverrides,
                                    Grid::make(['default' => 1, 'sm' => 2, 'xl' => 3])
                                        ->schema($bundleTierFields),
                                 ]),

                                Group::make([
                                    Placeholder::make('bundle_headers')
                                        ->hiddenLabel()
                                        ->content(fn () => view('backoffice.products.bundle-table-header')),

                                    Repeater::make('bundle_items')
                                        ->hiddenLabel()
                                        ->reorderable(false)
                                        ->schema([
                                            Group::make([
                                                Select::make('child_variant_id')
                                                    ->required()
                                                    ->options(function () {
                                                        return ProductVariant::whereHas('product', function ($q) {
                                                            $q->whereIn('type', ['physical', 'service']);
                                                        })
                                                        ->get()
                                                        ->mapWithKeys(function ($v) {
                                                            $name = $v->product->name . ($v->name ? ' (' . $v->name . ')' : '');
                                                            return [$v->id => $name . ' [' . ($v->sku ?? 'No SKU') . ']'];
                                                        });
                                                    })
                                                    ->searchable()
                                                    ->preload()
                                                    ->hiddenLabel()
                                                    ->placeholder('Pilih Produk Fisik/Jasa'),

                                                TextInput::make('quantity')
                                                    ->numeric()
                                                    ->required()
                                                    ->default(1)
                                                    ->minValue(1)
                                                    ->hiddenLabel()
                                                    ->placeholder('Qty'),
                                            ])
                                            ->columns(1)
                                            ->extraAttributes([
                                                'class' => 'bundle-grid'
                                            ])
                                        ])
                                        ->columns(1),
                                ])
                                ->extraAttributes([
                                    'class' => 'bundle-table-container',
                                    'style' => 'width: 100%;',
                                    'x-data' => '{}',
                                    'x-on:scroll' => "\$el.querySelectorAll('[data-frozen-header]').forEach(function(el){ el.style.transform = 'translateX(' + \$el.scrollLeft + 'px)'; })",
                                ]),
                            ]),
                        ])
                        ->columnSpan(['default' => 1, 'lg' => 7]),
                    ]),
                Section::make('Akuntansi (COA)')
                    ->compact()
                    ->collapsible()
                    ->columnSpanFull()
                    ->hidden()
                    ->schema([
                        Grid::make(['default' => 1, 'sm' => 3])
                            ->schema([
                                        Select::make('inventory_account_id')
                                            ->label('Akun Persediaan')
                                            ->options(function () {
                                                $branchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
                                                return \App\Models\Account::where('is_active', true)
                                                    ->where('is_header', false)
                                                    ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                                                    ->orderBy('code')
                                                    ->get()
                                                    ->mapWithKeys(fn($a) => [$a->id => "{$a->code} - {$a->name}"]);
                                            })
                                            ->placeholder('Pilih Akun Persediaan (Default: COA Cabang)')
                                            ->searchable()
                                            ->preload(),

                                        Select::make('sales_account_id')
                                            ->label('Akun Penjualan')
                                            ->options(function () {
                                                $branchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
                                                return \App\Models\Account::where('is_active', true)
                                                    ->where('is_header', false)
                                                    ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                                                    ->orderBy('code')
                                                    ->get()
                                                    ->mapWithKeys(fn($a) => [$a->id => "{$a->code} - {$a->name}"]);
                                            })
                                            ->placeholder('Pilih Akun Penjualan (Default: 411101001)')
                                            ->searchable()
                                            ->preload(),

                                        Select::make('cogs_account_id')
                                            ->label('Akun HPP')
                                            ->options(function () {
                                                $branchId = auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null;
                                                return \App\Models\Account::where('is_active', true)
                                                    ->where('is_header', false)
                                                    ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                                                    ->orderBy('code')
                                                    ->get()
                                                    ->mapWithKeys(fn($a) => [$a->id => "{$a->code} - {$a->name}"]);
                                            })
                                            ->placeholder('Pilih Akun HPP (Default: 511501001)')
                                            ->searchable()
                                            ->preload(),
                                    ]),
                            ]),
                        ]),
                        Tab::make('Kartu Stok')
                            ->icon('heroicon-o-clipboard-document-list')
                            ->visible(fn (string $context): bool => $context === 'edit')
                            ->schema([
                                Placeholder::make('stock_movement_history')
                                    ->label('Riwayat Pergerakan Stok (Kartu Stok)')
                                    ->content(function ($record) {
                                        if (!$record) return 'Belum ada data.';

                                        $product = $record instanceof \App\Models\ProductVariant ? $record->product : $record;
                                        if (!$product) return 'Belum ada data.';

                                        $variantIds = $product->variants()->pluck('id')->toArray();
                                        $movements = StockMovement::whereIn('product_variant_id', $variantIds)
                                            ->with(['productVariant', 'branch', 'fifoAllocations'])
                                            ->latest()
                                            ->get();

                                        $fifoLayers = \App\Models\InventoryFifoLayer::whereIn('product_variant_id', $variantIds)
                                            ->where('qty_remaining', '>', 0)
                                            ->with(['productVariant', 'branch'])
                                            ->orderBy('received_at')
                                            ->orderBy('id')
                                            ->get();

                                        if ($movements->isEmpty() && $fifoLayers->isEmpty()) {
                                            return 'Belum ada riwayat pergerakan stok untuk produk ini.';
                                        }

                                        return view('backoffice.products.stock-movements-table', [
                                            'movements' => $movements,
                                            'fifoLayers' => $fifoLayers,
                                        ]);
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * Recalculate non-overridden automatic pricing tiers when base price or HPP changes.
     */
    protected static function syncAutoTierPrices($get, $set, Collection $pricingTiers): void
    {
        $basePrice = (int) round(FormatHelper::parseRupiah($get('price')));
        $hpp = (int) round(FormatHelper::parseRupiah($get('hpp')));

        foreach ($pricingTiers as $tier) {
            $mode = $tier->resolvedPricingMode();
            if ($mode === PricingTier::MODE_FOLLOW_HPP) {
                $set('tier_prices.' . $tier->id, $hpp);
            } elseif ($mode === PricingTier::MODE_FOLLOW_BASE_PRICE) {
                $set('tier_prices.' . $tier->id, $basePrice);
            } elseif ($mode === PricingTier::MODE_BASE_PRICE_PERCENTAGE) {
                $isOverride = filter_var($get('tier_price_overrides.' . $tier->id), FILTER_VALIDATE_BOOLEAN);
                if (! $isOverride) {
                    $set('tier_prices.' . $tier->id, PricingTierHelper::calculatePrice($tier, $basePrice, $hpp));
                }
            }
        }
    }

    /**
     * Build hidden manual-override state fields per tier.
     *
     * @return array<int, Hidden>
     */
    protected static function buildTierOverrideHiddenFields(Collection $pricingTiers): array
    {
        $fields = [];
        foreach ($pricingTiers as $tier) {
            $fields[] = Hidden::make('tier_price_overrides.' . $tier->id)
                ->default(false);
        }

        return $fields;
    }

    /**
     * Build tier price TextInput fields with mode hints, override tracking, and Reset Harga action.
     *
     * @return array<int, TextInput>
     */
    protected static function buildTierFields(Collection $pricingTiers, bool $isVariantRow, string $contextKey): array
    {
        $fields = [];

        foreach ($pricingTiers as $tier) {
            $field = TextInput::make('tier_prices.' . $tier->id)
                ->rupiah()
                ->readOnly(fn (): bool => $tier->isAutoReadOnlyInProductForm());

            if ($isVariantRow) {
                $field->hiddenLabel()->placeholder($tier->name);
            } else {
                $field->label('Harga Tier: ' . $tier->name);
            }

            if ($tier->isFollowHppMode() && ! $isVariantRow) {
                $field->helperText('Otomatis mengikuti HPP');
            } elseif ($tier->isFollowBasePriceMode() && ! $isVariantRow) {
                $field->helperText('Otomatis mengikuti Harga Jual Dasar');
            } elseif ($tier->isBasePricePercentageMode()) {
                $pctText = PricingTierHelper::formatPercentage($tier->percentage_markup);

                $resetAction = Action::make("reset_tier_price_{$contextKey}_{$tier->id}")
                    ->label('Reset Harga')
                    ->icon('heroicon-o-arrow-path')
                    ->link()
                    ->size('xs')
                    ->color('warning')
                    ->tooltip("Kembalikan nominal ke HPP + {$pctText}%")
                    ->action(function ($get, $set) use ($tier): void {
                        $basePrice = (int) round(FormatHelper::parseRupiah($get('price')));
                        $hpp = (int) round(FormatHelper::parseRupiah($get('hpp')));
                        $set('tier_prices.' . $tier->id, PricingTierHelper::calculatePrice($tier, $basePrice, $hpp));
                        $set('tier_price_overrides.' . $tier->id, false);
                    });

                $belowComponents = $isVariantRow
                    ? [$resetAction]
                    : [
                        Text::make(function ($get) use ($tier, $pctText): string {
                            $isOverride = filter_var($get('tier_price_overrides.' . $tier->id), FILTER_VALIDATE_BOOLEAN);

                            return $isOverride
                                ? "Override manual aktif (rumus default: HPP + {$pctText}%)"
                                : "Otomatis: HPP + {$pctText}% (dapat diubah manual)";
                        }),
                        $resetAction,
                    ];

                $field
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $get, $set) use ($tier): void {
                        $basePrice = (int) round(FormatHelper::parseRupiah($get('price')));
                        $hpp = (int) round(FormatHelper::parseRupiah($get('hpp')));
                        $expectedAuto = PricingTierHelper::calculatePrice($tier, $basePrice, $hpp);
                        $typed = FormatHelper::parseNullableRupiah($state);

                        $set('tier_price_overrides.' . $tier->id, $typed !== null && $typed !== $expectedAuto);
                    })
                    ->belowContent($belowComponents);
            }

            $fields[] = $field;
        }

        return $fields;
    }
}
