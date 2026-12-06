<?php

namespace App\Filament\Resources\Payrolls\Schemas;

use App\Helpers\FormatHelper;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PayrollItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(static::getComponents());
    }

    public static function getComponents(): array
    {
        return [
            Section::make('Pendapatan & Tunjangan (Penambahan)')
                ->description('Komponen penambah gaji karyawan')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('basic_salary')
                                ->label('Gaji Pokok')
                                ->rupiah()
                                ->default(0)
                                ->required()
                                ->live(onBlur: true),

                            TextInput::make('allowance_amount')
                                ->label('Tunjangan Tetap / Tambahan')
                                ->rupiah()
                                ->default(0)
                                ->live(onBlur: true),

                            TextInput::make('overtime_amount')
                                ->label('Tunjangan Lembur')
                                ->rupiah()
                                ->default(0)
                                ->live(onBlur: true),

                            TextInput::make('commission_amount')
                                ->label('Komisi Penjualan Sales')
                                ->rupiah()
                                ->default(0)
                                ->live(onBlur: true),

                            TextInput::make('kpi_bonus_amount')
                                ->label('Bonus Pencapaian KPI')
                                ->rupiah()
                                ->default(0)
                                ->columnSpanFull()
                                ->live(onBlur: true),
                        ]),
                ]),

            Section::make('Potongan & Denda (Pengurangan)')
                ->description('Komponen pengurang gaji karyawan')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('violation_deduction_amount')
                                ->label('Denda Presensi & Keterlambatan')
                                ->rupiah()
                                ->default(0)
                                ->live(onBlur: true),

                            TextInput::make('other_deduction_amount')
                                ->label('Potongan Lainnya / Kasbon')
                                ->rupiah()
                                ->default(0)
                                ->live(onBlur: true),
                        ]),
                ]),

            Section::make('Catatan Penyesuaian')
                ->schema([
                    Textarea::make('notes')
                        ->label('Catatan Keterangan Penyesuaian')
                        ->placeholder('Contoh: Penyesuaian bonus lembur proyek khusus atau pelunasan kasbon...')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Ringkasan Gaji Bersih (Take Home Pay)')
                ->schema([
                    Placeholder::make('net_salary_summary')
                        ->label('')
                        ->content(function ($get) {
                            $basic = FormatHelper::parseRupiah($get('basic_salary'));
                            $allowance = FormatHelper::parseRupiah($get('allowance_amount'));
                            $overtime = FormatHelper::parseRupiah($get('overtime_amount'));
                            $commission = FormatHelper::parseRupiah($get('commission_amount'));
                            $kpi = FormatHelper::parseRupiah($get('kpi_bonus_amount'));

                            $violation = FormatHelper::parseRupiah($get('violation_deduction_amount'));
                            $otherDeduction = FormatHelper::parseRupiah($get('other_deduction_amount'));

                            $totalEarnings = $basic + $allowance + $overtime + $commission + $kpi;
                            $totalDeductions = $violation + $otherDeduction;
                            $netSalary = max(0.0, $totalEarnings - $totalDeductions);

                            return view('filament.pages.payroll.components.edit-summary-banner', [
                                'totalEarnings'   => $totalEarnings,
                                'totalDeductions' => $totalDeductions,
                                'netSalary'       => $netSalary,
                            ]);
                        })
                        ->columnSpanFull(),
                ]),
        ];
    }
}
