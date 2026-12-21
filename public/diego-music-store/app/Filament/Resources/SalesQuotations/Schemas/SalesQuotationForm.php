<?php

namespace App\Filament\Resources\SalesQuotations\Schemas;

use App\Helpers\BranchHelper;
use App\Models\ProductVariant;
use App\Models\SalesQuotation;
use App\Models\Unit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SalesQuotationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Penawaran Harga (Sales Quotation)')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('quotation_number')
                                    ->label('No. Penawaran')
                                    ->default(fn () => SalesQuotation::generateQuotationNumber(BranchHelper::getActiveBranchId()))
                                    ->required()
                                    ->unique(
                                        'sales_quotations',
                                        'quotation_number',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn ($rule, $get) => $rule->where('branch_id', $get('branch_id') ?: BranchHelper::getActiveBranchId())
                                    )
                                    ->maxLength(100),

                                DatePicker::make('quotation_date')
                                    ->label('Tanggal Penawaran')
                                    ->default(now())
                                    ->required(),

                                DatePicker::make('valid_until')
                                    ->label('Berlaku Sampai')
                                    ->default(now()->addDays(14)),

                                Select::make('branch_id')
                                    ->label('Cabang')
                                    ->relationship('branch', 'name')
                                    ->default(fn () => BranchHelper::getActiveBranchId())
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        $set('quotation_number', SalesQuotation::generateQuotationNumber($state ? (int) $state : null));
                                    }),

                                Select::make('customer_id')
                                    ->label('Pelanggan Member (Opsional)')
                                    ->relationship('customer', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->placeholder('Pilih member atau isi nama bebas')
                                    ->live()
                                    ->requiredWithout('customer_name')
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        if ($state) {
                                            $set('customer_name', null);
                                        }
                                    }),

                                TextInput::make('customer_name')
                                    ->label('Nama Prospek / Pelanggan Bebas')
                                    ->placeholder('Isi jika belum terdaftar sebagai Member')
                                    ->maxLength(255)
                                    ->nullable()
                                    ->live()
                                    ->disabled(fn ($get): bool => filled($get('customer_id')))
                                    ->requiredWithout('customer_id'),

                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'sent' => 'Sent (Terkirim)',
                                        'approved' => 'Approved (Disetujui)',
                                        'rejected' => 'Rejected (Ditolak)',
                                        'closed' => 'Closed (Selesai)',
                                    ])
                                    ->default('draft')
                                    ->required(),
                            ]),

                        Textarea::make('notes')
                            ->label('Catatan / Syarat Penawaran')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Diskon & Pajak Header')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('discount_type')
                                    ->label('Tipe Diskon Global')
                                    ->options([
                                        'fixed' => 'Nominal (Rp)',
                                        'percent' => 'Persentase (%)',
                                    ])
                                    ->default('fixed')
                                    ->reactive(),

                                TextInput::make('discount_value')
                                    ->label('Nilai Diskon Global')
                                    ->rupiah(prefix: false, condition: fn ($get): bool => $get('discount_type') !== 'percent')
                                    ->default(0)
                                    ->prefix(fn ($get) => $get('discount_type') === 'percent' ? null : 'Rp')
                                    ->suffix(fn ($get) => $get('discount_type') === 'percent' ? '%' : null)
                                    ->reactive(),

                                TextInput::make('tax_rate')
                                    ->label('PPN Global (%)')
                                    ->numeric()
                                    ->default(0)
                                    ->suffix('%')
                                    ->reactive(),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Daftar Produk / Barang')
                    ->schema([
                        Repeater::make('items')
                            ->label('Item Penawaran')
                            ->schema([
                                Grid::make(6)
                                    ->schema([
                                        Select::make('product_variant_id')
                                            ->label('Produk / Varian')
                                            ->required()
                                            ->searchable()
                                            ->getSearchResultsUsing(function (string $search, $get): array {
                                                $branchId = $get('../../branch_id') ?: (auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null);

                                                return ProductVariant::query()
                                                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                                                    ->when($branchId, fn ($q) => $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId)))
                                                    ->where(function ($q) use ($search) {
                                                        $q->where('products.name', 'like', "%{$search}%")
                                                            ->orWhere('product_variants.name', 'like', "%{$search}%")
                                                            ->orWhere('product_variants.sku', 'like', "%{$search}%");
                                                    })
                                                    ->select('product_variants.id', 'products.name as product_name', 'product_variants.name as variant_name', 'product_variants.sku')
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(fn ($v) => [
                                                        $v->id => "[{$v->sku}] {$v->product_name}" . ($v->variant_name ? " - {$v->variant_name}" : "")
                                                    ])
                                                    ->toArray();
                                            })
                                            ->getOptionLabelUsing(fn ($value): ?string => 
                                                ($v = ProductVariant::find($value)) 
                                                    ? "[{$v->sku}] {$v->product->name}" . ($v->name ? " - {$v->name}" : "") 
                                                    : null
                                            )
                                            ->options(function ($get): array {
                                                $branchId = $get('../../branch_id') ?: (auth()->check() ? \App\Helpers\BranchHelper::getActiveBranchId() : null);

                                                return ProductVariant::query()
                                                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                                                    ->when($branchId, fn ($q) => $q->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $branchId)))
                                                    ->select('product_variants.id', 'products.name as product_name', 'product_variants.name as variant_name', 'product_variants.sku')
                                                    ->limit(50)
                                                    ->get()
                                                    ->mapWithKeys(fn ($v) => [
                                                        $v->id => "[{$v->sku}] {$v->product_name}" . ($v->variant_name ? " - {$v->variant_name}" : "")
                                                    ])
                                                    ->toArray();
                                            })
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                                if ($state) {
                                                    $branchId = $get('../../branch_id') ?: BranchHelper::getActiveBranchId();
                                                    $resolvedBranchId = $branchId ? (int) $branchId : null;
                                                    $v = ProductVariant::with([
                                                        'product',
                                                        'branchPrices' => fn ($q) => $q->when($resolvedBranchId, fn ($sq) => $sq->where('branch_id', $resolvedBranchId)),
                                                    ])->find($state);
                                                    if ($v) {
                                                        $branchPricing = $v->getBranchPricing($resolvedBranchId);
                                                        $rawDiscountValue = (float) ($branchPricing['discount_value'] ?? 0);
                                                        $hasDefaultDiscount = $rawDiscountValue > 0;
                                                        $discountType = $hasDefaultDiscount
                                                            ? (($branchPricing['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent')
                                                            : 'fixed';
                                                        $discountValue = $hasDefaultDiscount ? (int) round($rawDiscountValue) : 0;

                                                        $set('price', (int) ($branchPricing['price'] ?? $v->priceForBranch($resolvedBranchId)));
                                                        $set('discount_type', $discountType);
                                                        $set('discount_value', $discountValue);
                                                        $set('unit_id', $v->product->unit_id ?? null);
                                                    }
                                                }
                                            })
                                            ->columnSpan(2),

                                        TextInput::make('quantity')
                                            ->label('Qty')
                                            ->numeric()
                                            ->required()
                                            ->default(1)
                                            ->minValue(1),

                                        TextInput::make('price')
                                            ->label('Harga Jual @')
                                            ->rupiah()
                                            ->required(),

                                        Select::make('discount_type')
                                            ->label('Tipe Diskon')
                                            ->options([
                                                'fixed' => 'Nominal (Rp)',
                                                'percent' => 'Persentase (%)',
                                            ])
                                            ->default('fixed'),

                                        TextInput::make('discount_value')
                                            ->label('Diskon')
                                            ->numeric()
                                            ->default(0)
                                            ->minValue(0),
                                    ]),
                            ])
                            ->minItems(1)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
