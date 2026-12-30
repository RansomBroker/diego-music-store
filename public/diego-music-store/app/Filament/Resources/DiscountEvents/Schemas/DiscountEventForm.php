<?php

namespace App\Filament\Resources\DiscountEvents\Schemas;

use App\Helpers\BranchHelper;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\SaleCategory;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class DiscountEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('branch_id')
                    ->default(function (): ?int {
                        if (! auth()->check()) {
                            return null;
                        }
                        try {
                            return BranchHelper::getActiveBranchId();
                        } catch (\Throwable) {
                            return null;
                        }
                    }),

                TextInput::make('name')
                    ->label('Nama Event')
                    ->placeholder('Contoh: Promo Natal & Tahun Baru')
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        table: DiscountEvent::class,
                        column: 'name',
                        ignoreRecord: true,
                        modifyRuleUsing: function (Unique $rule): Unique {
                            if (! auth()->check()) {
                                return $rule;
                            }
                            try {
                                return $rule->where('branch_id', BranchHelper::getActiveBranchId());
                            } catch (\Throwable) {
                                return $rule;
                            }
                        }
                    ),

                TextInput::make('min_margin_percent')
                    ->label('Minimal Margin Keuntungan (%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99.99)
                    ->step(0.01)
                    ->default(20)
                    ->suffix('%')
                    ->required()
                    ->helperText('Batas minimum margin dari harga jual netto (Harga Min = HPP ÷ (1 - Margin%)). Produk di bawah batas ini tidak mendapat diskon (0%).'),

                TextInput::make('max_discount_percent')
                    ->label('Batas Maksimal Diskon / Up To (%)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(100)
                    ->step(0.01)
                    ->default(50)
                    ->suffix('%')
                    ->required()
                    ->helperText('Diskon tiap produk otomatis dihitung berdasarkan margin dan dibatasi maksimal sebesar angka ini (dibulatkan ke bawah ke angka bulat). Produk yang sudah memiliki diskon asli lebih besar atau sama dengan hasil event akan otomatis tetap memakai diskon aslinya.'),

                TextInput::make('max_discount_amount')
                    ->label('Maksimal Potongan Nominal (Rp)')
                    ->rupiah()
                    ->nullable()
                    ->minValue(0)
                    ->placeholder('Contoh: 1.500.000 (kosongkan jika tanpa batas)')
                    ->helperText('Opsional: pembatas nominal potongan terbesar per item (misal Rp 1.500.000). Jika potongan dari % diskon melebihi angka ini, potongan otomatis dibatasi sebesar nominal ini. Kosongkan jika tanpa batas.'),

                Radio::make('category_scope')
                    ->label('Cakupan Kategori Produk')
                    ->options([
                        'all' => 'Semua Kategori',
                        'selected' => 'Kategori Tertentu Saja',
                    ])
                    ->inline()
                    ->default('all')
                    ->live()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Radio $component, ?DiscountEvent $record): void {
                        $component->state(
                            is_array($record?->included_categories) && ! empty($record->included_categories)
                                ? 'selected'
                                : 'all'
                        );
                    })
                    ->afterStateUpdated(function ($state, callable $set): void {
                        if ($state === 'all') {
                            $set('included_categories', []);
                        }
                    }),

                Select::make('included_categories')
                    ->label('Kategori yang Didiskon')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(function (): array {
                        if (! auth()->check()) {
                            return [];
                        }
                        try {
                            $branchId = BranchHelper::getActiveBranchId();
                        } catch (\Throwable) {
                            return [];
                        }

                        return Product::query()
                            ->whereHas('variants.branchStocks', fn ($q) => $q->where('branch_id', $branchId))
                            ->whereNotNull('category')
                            ->where('category', '!=', '')
                            ->distinct()
                            ->orderBy('category')
                            ->pluck('category', 'category')
                            ->all();
                    })
                    ->visible(fn (callable $get): bool => $get('category_scope') === 'selected')
                    ->required(fn (callable $get): bool => $get('category_scope') === 'selected')
                    ->dehydrateStateUsing(fn ($state, callable $get): ?array => $get('category_scope') === 'selected'
                        ? (array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), (array) $state))) ?: null)
                        : null)
                    ->helperText('Hanya produk dalam kategori yang dipilih di cabang ini yang terdampak event diskon.'),

                Radio::make('sale_category_scope')
                    ->label('Cakupan Kategori Penjualan')
                    ->options([
                        'all' => 'Semua Kategori Penjualan',
                        'selected' => 'Kategori Penjualan Tertentu Saja',
                    ])
                    ->inline()
                    ->default('all')
                    ->live()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Radio $component, ?DiscountEvent $record): void {
                        $component->state(
                            is_array($record?->included_sale_categories) && ! empty($record->included_sale_categories)
                                ? 'selected'
                                : 'all'
                        );
                    })
                    ->afterStateUpdated(function ($state, callable $set): void {
                        if ($state === 'all') {
                            $set('included_sale_categories', []);
                        }
                    }),

                Select::make('included_sale_categories')
                    ->label('Kategori Penjualan yang Didiskon')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(function (): array {
                        if (! auth()->check()) {
                            return [];
                        }
                        try {
                            $branchId = BranchHelper::getActiveBranchId();
                        } catch (\Throwable) {
                            return [];
                        }

                        return SaleCategory::query()
                            ->where('branch_id', $branchId)
                            ->orderBy('name')
                            ->pluck('name', 'name')
                            ->all();
                    })
                    ->visible(fn (callable $get): bool => $get('sale_category_scope') === 'selected')
                    ->required(fn (callable $get): bool => $get('sale_category_scope') === 'selected')
                    ->dehydrateStateUsing(fn ($state, callable $get): ?array => $get('sale_category_scope') === 'selected'
                        ? (array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), (array) $state))) ?: null)
                        : null)
                    ->helperText('Event diskon hanya berlaku untuk kategori penjualan yang dipilih (misal: Store saja, tidak untuk Distribusi).'),

                TextInput::make('min_product_price')
                    ->label('Harga Minimal Produk Terdampak (Rp)')
                    ->rupiah()
                    ->nullable()
                    ->minValue(0)
                    ->placeholder('Contoh: 500.000 (kosongkan jika semua harga)')
                    ->helperText('Opsional: produk dengan harga jual di bawah nominal ini tidak mendapat diskon event. Kosongkan jika berlaku untuk semua harga.'),

                Toggle::make('is_active')
                    ->label('Aktifkan Event di Cabang Ini')
                    ->helperText('Maksimal hanya 1 event yang aktif per cabang. Mengaktifkan event ini akan otomatis menonaktifkan event lain di cabang yang sama.')
                    ->default(false),

                Textarea::make('description')
                    ->label('Catatan / Deskripsi')
                    ->placeholder('Opsional: keterangan periode atau ketentuan promo...')
                    ->rows(3)
                    ->maxLength(1000),
            ]);
    }
}

