<?php

namespace App\Filament\Resources\PricingTiers\Schemas;

use App\Helpers\BranchHelper;
use App\Models\PricingTier;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class PricingTierForm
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
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        table: PricingTier::class,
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
                    )
                    ->label('Pricing Tier Name')
                    ->placeholder('e.g., Emas, Perak, Grosir'),

                Textarea::make('description')
                    ->maxLength(500)
                    ->rows(3)
                    ->label('Description')
                    ->placeholder('Enter pricing tier description...'),

                Toggle::make('price_follows_hpp')
                    ->label('Harga mengikuti HPP Awal Setelah Ongkir')
                    ->default(false),

                Toggle::make('censor_prices')
                    ->label('Sensor Harga di Front Office')
                    ->helperText('Menyensor nominal harga, diskon, subtotal, & total transaksi bertier ini menjadi **** di POS Kasir, Daftar Transaksi, Laporan Penjualan, dan halaman Front Office lainnya untuk role tanpa hak akses lihat harga tersensor.')
                    ->default(false),
            ]);
    }
}
