<?php

namespace App\Filament\Pages\Settings;

use App\Actions\Loyalty\ActivateCustomerLoyalty;
use App\Actions\Loyalty\AdjustCustomerLoyaltyPoints;
use App\Actions\Loyalty\UpdateLoyaltySetting;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class LoyaltyProgramPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \UnitEnum|string|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Program Loyalti';

    protected static ?string $title = 'Program Loyalti Poin';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedStar;

    protected string $view = 'filament.pages.settings.loyalty-program';

    public static function canAccess(): bool
    {
        return PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.loyalty.view');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getSubheading(): ?string
    {
        $branchName = $this->activeBranch?->name ?? 'Belum dipilih';

        return "Cabang Aktif (Terisolasi): {$branchName}";
    }

    public function getActiveBranchId(): int
    {
        return (int) (BranchHelper::getActiveBranchId() ?? 0);
    }

    public function getActiveBranchProperty(): ?Branch
    {
        $branchId = $this->getActiveBranchId();

        return $branchId > 0 ? Branch::find($branchId) : null;
    }

    public function getCanEditSettingsProperty(): bool
    {
        return PermissionHelper::canAccessBackofficeFeature(Auth::user(), 'bo.loyalty.settings');
    }

    public function getCanManageMembersProperty(): bool
    {
        return PermissionHelper::canAccessBackofficeFeature(Auth::user(), 'bo.loyalty.manage');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('programSettings')
                ->label('Pengaturan Program')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->visible(fn (): bool => $this->canEditSettings)
                ->modalHeading('Pengaturan Program Loyalti')
                ->modalDescription('Konfigurasi ini terisolasi khusus untuk cabang aktif saat ini.')
                ->modalWidth('2xl')
                ->modalSubmitActionLabel('Simpan Pengaturan')
                ->fillForm(function (): array {
                    $setting = LoyaltySetting::forBranch($this->getActiveBranchId());

                    return [
                        'is_enabled' => (bool) $setting->is_enabled,
                        'earn_spend_amount' => (int) $setting->earn_spend_amount,
                        'earn_points' => (int) $setting->earn_points,
                        'point_value_rupiah' => (int) $setting->point_value_rupiah,
                        'min_spend_to_redeem' => (int) $setting->min_spend_to_redeem,
                        'default_membership_days' => $setting->default_membership_days,
                    ];
                })
                ->form([
                    Toggle::make('is_enabled')
                        ->label('Aktifkan Program Loyalti di Cabang Ini')
                        ->helperText('Jika dimatikan, transaksi POS tidak memberi dan tidak menerima penukaran poin di cabang ini.')
                        ->default(true),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('earn_spend_amount')
                                ->label('Kelipatan Belanja Dapat Poin (Rp)')
                                ->helperText('Contoh: 50000 artinya setiap kelipatan Rp 50.000 mendapat poin.')
                                ->numeric()
                                ->minValue(1)
                                ->required()
                                ->default(50000),

                            TextInput::make('earn_points')
                                ->label('Jumlah Poin per Kelipatan')
                                ->helperText('Contoh: 1 poin per kelipatan belanja.')
                                ->numeric()
                                ->minValue(0)
                                ->required()
                                ->default(1),
                        ]),

                    Grid::make(3)
                        ->schema([
                            TextInput::make('point_value_rupiah')
                                ->label('Nilai Rupiah per 1 Poin (Rp)')
                                ->helperText('Contoh: 1000 artinya 1 poin = diskon Rp 1.000.')
                                ->numeric()
                                ->minValue(1)
                                ->required()
                                ->default(1000),

                            TextInput::make('min_spend_to_redeem')
                                ->label('Minimal Belanja Tukar Poin (Rp)')
                                ->helperText('Contoh: 200000 artinya minimal belanja Rp 200.000 baru bisa tukar poin.')
                                ->numeric()
                                ->minValue(0)
                                ->required()
                                ->default(200000),

                            TextInput::make('default_membership_days')
                                ->label('Masa Aktif Member Default (Hari)')
                                ->helperText('Kosongkan / 0 untuk tanpa batas waktu.')
                                ->numeric()
                                ->minValue(0)
                                ->nullable()
                                ->default(365),
                        ]),
                ])
                ->action(function (array $data): void {
                    abort_unless($this->canEditSettings, 403);

                    try {
                        app(UpdateLoyaltySetting::class)->execute($this->getActiveBranchId(), $data);
                        Notification::make()
                            ->title('Pengaturan Loyalti Disimpan')
                            ->body('Konfigurasi program loyalti untuk cabang ini telah diperbarui.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Menyimpan Pengaturan')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('addMember')
                ->label('Tambah / Beri Poin Member')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->visible(fn (): bool => $this->canManageMembers)
                ->modalHeading('Tambah / Beri Poin Member')
                ->modalDescription('Pilih pelanggan tujuan untuk diaktifkan sebagai member atau diberikan poin awal di cabang aktif.')
                ->modalWidth('lg')
                ->form(fn (): array => [
                    Select::make('customer_id')
                        ->label('Pelanggan Tujuan')
                        ->searchable()
                        ->required()
                        ->getSearchResultsUsing(function (string $search): array {
                            $term = '%' . trim($search) . '%';

                            return Customer::query()
                                ->where(fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('phone', 'like', $term))
                                ->orderBy('name')
                                ->limit(25)
                                ->get(['id', 'name', 'phone'])
                                ->mapWithKeys(fn (Customer $c) => [$c->id => $c->name . ($c->phone ? " ({$c->phone})" : '')])
                                ->all();
                        })
                        ->getOptionLabelUsing(function ($value): ?string {
                            $c = Customer::find($value);

                            return $c ? $c->name . ($c->phone ? " ({$c->phone})" : '') : null;
                        }),

                    TextInput::make('initial_points')
                        ->label('Poin Awal (Opsional)')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),

                    DatePicker::make('expires_at')
                        ->label('Tanggal Kadaluarsa Member (Opsional)')
                        ->helperText('Kosongkan bila member tidak memiliki batas waktu.')
                        ->default(fn () => LoyaltySetting::forBranch($this->getActiveBranchId())->resolveDefaultExpiresAt()?->toDateString()),

                    Textarea::make('notes')
                        ->label('Catatan / Keterangan')
                        ->rows(2)
                        ->placeholder('Alasan aktivasi / penambahan poin...'),
                ])
                ->action(function (array $data): void {
                    abort_unless($this->canManageMembers, 403);
                    $customer = Customer::find($data['customer_id'] ?? null);
                    if (! $customer) {
                        Notification::make()->title('Customer Tidak Ditemukan')->danger()->send();

                        return;
                    }

                    try {
                        app(ActivateCustomerLoyalty::class)->execute(
                            branchId: $this->getActiveBranchId(),
                            customer: $customer,
                            expiresAt: $data['expires_at'] ?? null,
                            initialPoints: max(0, (int) ($data['initial_points'] ?? 0)),
                            notes: filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                            allowCashier: false,
                        );

                        Notification::make()
                            ->title('Member Loyalti Disimpan')
                            ->body("Member & poin untuk {$customer->name} berhasil diperbarui.")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Memperbarui Loyalti')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => CustomerBranchLoyalty::query()
                ->with('customer')
                ->forBranch($this->getActiveBranchId()))
            ->defaultSort('points_balance', 'desc')
            ->emptyStateHeading('Belum ada member loyalti terdaftar di cabang ini')
            ->emptyStateDescription('Aktifkan member dari halaman Pelanggan atau tombol Tambah / Beri Poin Member di atas.')
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('customer.phone')
                    ->label('No. HP')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (CustomerBranchLoyalty $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Kadaluarsa' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('expires_at')
                    ->label('Masa Aktif')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('Tanpa Batas'),

                TextColumn::make('points_balance')
                    ->label('Saldo Poin')
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->badge()
                    ->color('warning'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Member')
                    ->options([
                        'active' => 'Aktif',
                        'expired' => 'Kadaluarsa',
                        'inactive' => 'Nonaktif',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        $today = now()->toDateString();

                        return match ($value) {
                            'active' => $query->where('is_active', true)
                                ->where(fn (Builder $sub) => $sub->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today)),
                            'expired' => $query->whereNotNull('expires_at')->whereDate('expires_at', '<', $today),
                            'inactive' => $query->where('is_active', false),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Action::make('history')
                    ->label('Riwayat')
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->modalHeading(fn (CustomerBranchLoyalty $record): string => 'Riwayat Poin Loyalti: ' . ($record->customer?->name ?? '-'))
                    ->modalDescription(fn (): string => 'Cabang ' . ($this->activeBranch?->name ?? '-') . ' (maks 100 transaksi terbaru)')
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function (CustomerBranchLoyalty $record) {
                        $transactions = LoyaltyPointTransaction::with(['sale', 'salesReturn', 'creator'])
                            ->forBranch($this->getActiveBranchId())
                            ->where('customer_id', $record->customer_id)
                            ->orderByDesc('id')
                            ->limit(100)
                            ->get();

                        return view('filament.pages.settings.partials.loyalty-history-modal', [
                            'transactions' => $transactions,
                        ]);
                    }),

                Action::make('adjust')
                    ->label('Atur Poin')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->color('primary')
                    ->visible(fn (): bool => $this->canManageMembers)
                    ->modalHeading(fn (CustomerBranchLoyalty $record): string => 'Sesuaikan Poin & Masa Aktif: ' . ($record->customer?->name ?? '-'))
                    ->modalWidth('lg')
                    ->fillForm(fn (CustomerBranchLoyalty $record): array => [
                        'mode' => 'add',
                        'points' => 0,
                        'is_active' => (bool) $record->is_active,
                        'expires_at' => $record->expires_at?->format('Y-m-d'),
                        'notes' => '',
                    ])
                    ->form([
                        Grid::make(2)->schema([
                            Select::make('mode')
                                ->label('Mode Penyesuaian')
                                ->options([
                                    'add' => 'Tambah Poin (+)',
                                    'deduct' => 'Kurangi Poin (-)',
                                    'set' => 'Set Saldo Baru (=)',
                                    'meta_only' => 'Ubah Masa Aktif/Status Saja',
                                ])
                                ->required()
                                ->live()
                                ->default('add'),

                            Toggle::make('is_active')
                                ->label('Member Aktif')
                                ->inline(false)
                                ->default(true),
                        ]),

                        TextInput::make('points')
                            ->label('Jumlah Poin')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->visible(fn ($get): bool => ($get('mode') ?? 'add') !== 'meta_only'),

                        DatePicker::make('expires_at')
                            ->label('Tanggal Kadaluarsa Member (Opsional)')
                            ->helperText('Kosongkan bila member tidak memiliki batas waktu.'),

                        Textarea::make('notes')
                            ->label('Catatan / Keterangan')
                            ->rows(2)
                            ->placeholder('Alasan penyesuaian poin...'),
                    ])
                    ->action(function (CustomerBranchLoyalty $record, array $data): void {
                        abort_unless($this->canManageMembers, 403);
                        $customer = $record->customer;
                        if (! $customer) {
                            Notification::make()->title('Customer Tidak Ditemukan')->danger()->send();

                            return;
                        }

                        try {
                            app(AdjustCustomerLoyaltyPoints::class)->execute(
                                branchId: $this->getActiveBranchId(),
                                customer: $customer,
                                mode: (string) ($data['mode'] ?? 'add'),
                                points: max(0, (int) ($data['points'] ?? 0)),
                                expiresAt: $data['expires_at'] ?? null,
                                isActive: (bool) ($data['is_active'] ?? true),
                                notes: filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                                updateExpiresAt: true,
                            );

                            Notification::make()
                                ->title('Poin & Masa Aktif Diperbarui')
                                ->body("Data loyalti {$customer->name} berhasil disimpan.")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memperbarui Loyalti')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
