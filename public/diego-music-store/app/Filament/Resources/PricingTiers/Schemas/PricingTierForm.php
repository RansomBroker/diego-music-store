<?php

namespace App\Filament\Resources\PricingTiers\Schemas;

use App\Helpers\BranchHelper;
use App\Models\PricingTier;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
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

                Select::make('pricing_mode')
                    ->label('Mode Harga Tier')
                    ->options(PricingTier::PRICING_MODES)
                    ->default(PricingTier::MODE_MANUAL)
                    ->required()
                    ->native(false)
                    ->live(),

                TextInput::make('percentage_markup')
                    ->label('Persentase Markup (+%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1000)
                    ->step(0.01)
                    ->default(0)
                    ->suffix('%')
                    ->required(fn (Get $get): bool => $get('pricing_mode') === PricingTier::MODE_BASE_PRICE_PERCENTAGE)
                    ->visible(fn (Get $get): bool => $get('pricing_mode') === PricingTier::MODE_BASE_PRICE_PERCENTAGE)
                    ->helperText('Otomatis menghitung harga tier = round(Harga Jual Dasar × (1 + % / 100)). Tetap bisa di-override manual per produk.'),

                Toggle::make('censor_prices')
                    ->label('Sensor Harga di Front Office')
                    ->helperText('Menyensor nominal harga, diskon, subtotal, & total transaksi bertier ini menjadi **** di POS Kasir, Daftar Transaksi, Laporan Penjualan, dan halaman Front Office lainnya untuk role tanpa hak akses lihat harga tersensor.')
                    ->default(false),
            ]);
    }
}
