<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use App\Models\Supplier;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Informasi Utama')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Nama Supplier / Vendor'),

                        Select::make('status')
                            ->label('Jenis / Status')
                            ->options(function (?Supplier $record): array {
                                $options = [
                                    Supplier::STATUS_SUPPLIER => 'SUPPLIER',
                                    Supplier::STATUS_VENDOR => 'VENDOR',
                                ];
                                if ($record && filled($record->status) && ! array_key_exists($record->status, $options)) {
                                    $options[$record->status] = $record->status;
                                }

                                return $options;
                            })
                            ->default(Supplier::STATUS_SUPPLIER)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, callable $set, $get): void {
                                if (strtoupper((string) $state) === Supplier::STATUS_VENDOR) {
                                    if (blank($get('payable_account_code'))) {
                                        $set('payable_account_code', Supplier::PAYABLE_CODE_OTHER);
                                    }
                                } else {
                                    $set('payable_account_code', null);
                                }
                            })
                            ->native(false),

                        Select::make('payable_account_code')
                            ->label('Akun COA Hutang (Vendor)')
                            ->options(Supplier::vendorPayableAccountOptions())
                            ->default(Supplier::PAYABLE_CODE_OTHER)
                            ->visible(fn ($get): bool => strtoupper((string) $get('status')) === Supplier::STATUS_VENDOR)
                            ->required(fn ($get): bool => strtoupper((string) $get('status')) === Supplier::STATUS_VENDOR)
                            ->dehydrated()
                            ->native(false)
                            ->helperText('Default ke Hutang Lain-Lain (211601001). Pilih Hutang Ongkir (211601002) khusus untuk vendor ekspedisi/ongkir.'),

                        TextInput::make('contact_person')
                            ->maxLength(255)
                            ->label('Contact Person'),

                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(255)
                            ->label('Nomor Telepon'),

                        TextInput::make('email')
                            ->email()
                            ->maxLength(255)
                            ->label('Email'),

                        Textarea::make('address')
                            ->maxLength(500)
                            ->rows(3)
                            ->label('Alamat'),
                    ])
                    ->columnSpan(1),

                Section::make('Keuangan & Rekening Bank')
                    ->schema([
                        TextInput::make('bank_name')
                            ->maxLength(255)
                            ->label('Nama Bank'),

                        TextInput::make('bank_account_number')
                            ->maxLength(255)
                            ->label('Nomor Rekening'),

                        TextInput::make('bank_account_name')
                            ->maxLength(255)
                            ->label('Atas Nama Rekening'),
                    ])
                    ->columnSpan(1),
            ]);
    }
}
