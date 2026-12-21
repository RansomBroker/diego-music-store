<?php

namespace App\Filament\Resources\DiscountEvents\Schemas;

use App\Helpers\BranchHelper;
use App\Models\DiscountEvent;
use Filament\Forms\Components\Hidden;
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
                    ->helperText('Diskon tiap produk otomatis dihitung berdasarkan margin dan dibatasi maksimal sebesar angka ini (dibulatkan ke bawah ke angka bulat).'),

                TextInput::make('max_discount_amount')
                    ->label('Maksimal Potongan Nominal (Rp)')
                    ->rupiah()
                    ->nullable()
                    ->minValue(0)
                    ->placeholder('Contoh: 1.500.000 (kosongkan jika tanpa batas)')
                    ->helperText('Opsional: pembatas nominal potongan terbesar per item (misal Rp 1.500.000). Jika potongan dari % diskon melebihi angka ini, potongan otomatis dibatasi sebesar nominal ini. Kosongkan jika tanpa batas.'),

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

