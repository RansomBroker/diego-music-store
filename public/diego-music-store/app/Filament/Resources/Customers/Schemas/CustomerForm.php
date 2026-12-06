<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use App\Filament\Components\CreatableSelect;
use App\Helpers\BranchHelper;
use App\Models\CustomerLabel;
use App\Models\PricingTier;
use App\Models\SaleCategory;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Informasi Kontak')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Nama Pelanggan'),

                        TextInput::make('phone')
                            ->tel()
                            ->unique(ignoreRecord: true)
                            ->label('Nomor Telepon')
                            ->placeholder('e.g., 08123456789'),

                        TextInput::make('email')
                            ->email()
                            ->maxLength(255)
                            ->label('Email'),

                        DatePicker::make('date_of_birth')
                            ->label('Tanggal Lahir'),

                        CreatableSelect::make('customer_label_id')
                            ->options(fn () => CustomerLabel::pluck('name', 'id')->toArray())
                            ->label('Label Pelanggan'),

                        Textarea::make('address')
                            ->maxLength(500)
                            ->rows(3)
                            ->label('Alamat'),
                    ])
                    ->columnSpan(1),

                Section::make('Program Loyalty')
                    ->schema([
                        Toggle::make('is_loyalty_member')
                            ->label('Loyalty Member')
                            ->default(false),

                        TextInput::make('loyalty_points')
                            ->numeric()
                            ->default(0)
                            ->label('Poin Belanja'),

                        Select::make('pricing_tier_id')
                            ->options(function (): array {
                                $branchId = null;
                                if (auth()->check()) {
                                    try {
                                        $branchId = BranchHelper::getActiveBranchId();
                                    } catch (\Throwable) {
                                        $branchId = null;
                                    }
                                }

                                return PricingTier::forBranch($branchId)->orderBy('name')->pluck('name', 'id')->toArray();
                            })
                            ->formatStateUsing(function ($state) {
                                if (! $state || ! auth()->check()) {
                                    return $state;
                                }
                                try {
                                    $branchId = BranchHelper::getActiveBranchId();

                                    return PricingTier::resolveIdForBranch((int) $state, $branchId) ?? $state;
                                } catch (\Throwable) {
                                    return $state;
                                }
                            })
                            ->label('Tingkat Harga Default')
                            ->placeholder('Pilih tingkat harga...')
                            ->nullable(),

                        Select::make('sale_category_id')
                            ->options(function (): array {
                                $branchId = null;
                                if (auth()->check()) {
                                    try {
                                        $branchId = BranchHelper::getActiveBranchId();
                                    } catch (\Throwable) {
                                        $branchId = null;
                                    }
                                }

                                return SaleCategory::forBranch($branchId)->orderBy('name')->pluck('name', 'id')->toArray();
                            })
                            ->formatStateUsing(function ($state) {
                                if (! $state || ! auth()->check()) {
                                    return $state;
                                }
                                try {
                                    $branchId = BranchHelper::getActiveBranchId();

                                    return SaleCategory::resolveIdForBranch((int) $state, $branchId) ?? $state;
                                } catch (\Throwable) {
                                    return $state;
                                }
                            })
                            ->label('Kategori Penjualan Default')
                            ->placeholder('Pilih kategori penjualan...')
                            ->nullable(),
                    ])
                    ->columnSpan(1),
            ]);
    }
}
