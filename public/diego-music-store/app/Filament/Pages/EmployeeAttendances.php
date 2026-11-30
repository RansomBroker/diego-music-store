<?php

namespace App\Filament\Pages;

use App\Actions\Attendance\ProcessBackdateAttendanceApproval;
use App\Actions\Attendance\RecordAttendance;
use App\Helpers\BranchHelper;
use App\Helpers\PermissionHelper;
use App\Models\AttendanceBackdateRequest;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EmployeeAttendances extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static \UnitEnum|string|null $navigationGroup = 'Manajemen Karyawan';

    protected static ?string $navigationLabel = 'Presensi & Off Day';

    protected static ?string $title = 'Presensi & Off Day Karyawan';

    protected static ?string $slug = 'employee-attendances';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.employee-attendances';

    public string $activeTab = 'attendances'; // 'attendances' | 'backdate_requests'

    public static function canAccess(): bool
    {
        return PermissionHelper::canAccessBackofficeFeature(auth()->user(), 'bo.attendances.view');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function switchTab(string $tab): void
    {
        if (! in_array($tab, ['attendances', 'backdate_requests'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->resetTable();
    }

    protected function canManageAttendances(): bool
    {
        return PermissionHelper::can(auth()->user(), 'bo.attendances.manage');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordAttendance')
                ->label('Catat Off Day / Izin')
                ->icon('heroicon-o-calendar-days')
                ->color('primary')
                ->visible(fn (): bool => $this->canManageAttendances())
                ->modalHeading('Catat Status Presensi / Off Day Karyawan')
                ->modalDescription('Pilih karyawan, tanggal, dan status presensi yang ingin dicatat.')
                ->modalWidth('lg')
                ->form([
                    Select::make('employee_id')
                        ->label('Pilih Karyawan')
                        ->options(function (): array {
                            $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()->pluck('branches.id');

                            return Employee::query()
                                ->where('is_active', true)
                                ->when($allowedBranchIds->isNotEmpty(), fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Employee $e): array => [$e->id => "{$e->name} ({$e->nik})"])
                                ->all();
                        })
                        ->searchable()
                        ->preload()
                        ->required(),
                    DatePicker::make('date')
                        ->label('Tanggal Presensi')
                        ->default(now()->format('Y-m-d'))
                        ->required(),
                    Select::make('status')
                        ->label('Status Presensi')
                        ->options([
                            'off_day' => 'Off Day (Hari Libur Jatah)',
                            'hadir' => 'Hadir',
                            'izin' => 'Izin',
                            'sakit' => 'Sakit',
                            'alpha' => 'Alpha (Tanpa Keterangan)',
                        ])
                        ->default('off_day')
                        ->required(),
                    Textarea::make('notes')
                        ->label('Catatan / Alasan (Opsional)')
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->action(function (array $data, RecordAttendance $recordAttendance): void {
                    abort_unless($this->canManageAttendances(), 403);

                    try {
                        $employee = Employee::findOrFail((int) $data['employee_id']);
                        $recordAttendance->execute($employee, [
                            'branch_id' => $employee->branch_id,
                            'date' => $data['date'],
                            'status' => $data['status'],
                            'notes' => $data['notes'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Presensi Berhasil Disimpan')
                            ->body("Data presensi {$employee->name} tanggal {$data['date']} berhasil diperbarui.")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Gagal Simpan Presensi')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()->pluck('branches.id');
        $branchOptions = BranchHelper::getAllowedBranchesQuery()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'branches.id')
            ->all();
        $employeeOptions = Employee::query()
            ->where('is_active', true)
            ->when($allowedBranchIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('branch_id', $allowedBranchIds))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Employee $e): array => [$e->id => "{$e->name} ({$e->nik})"])
            ->all();

        if ($this->activeTab === 'backdate_requests') {
            return $this->configureBackdateRequestsTable($table, $allowedBranchIds, $branchOptions, $employeeOptions);
        }

        return $this->configureAttendancesTable($table, $allowedBranchIds, $branchOptions, $employeeOptions);
    }

    protected function configureAttendancesTable(Table $table, $allowedBranchIds, array $branchOptions, array $employeeOptions): Table
    {
        return $table
            ->query(
                EmployeeAttendance::query()
                    ->with(['employee', 'branch'])
                    ->when($allowedBranchIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('branch_id', $allowedBranchIds))
            )
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->description(fn (EmployeeAttendance $record): ?string => $record->is_backdate ? 'Presensi Backdate' : null),

                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (EmployeeAttendance $record): ?string => $record->employee?->nik),

                TextColumn::make('branch.name')
                    ->label('Cabang')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'hadir' => 'Hadir',
                        'off_day' => 'Off Day',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpha' => 'Alpha',
                        default => ucfirst((string) $state),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'hadir' => 'success',
                        'off_day' => 'info',
                        'izin' => 'warning',
                        'sakit' => 'primary',
                        'alpha' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('clock_in')
                    ->label('Jam Masuk')
                    ->formatStateUsing(fn ($state): string => $state ? Carbon::parse($state)->format('H:i') : '-')
                    ->color('success')
                    ->weight('semibold'),

                TextColumn::make('clock_out')
                    ->label('Jam Pulang')
                    ->formatStateUsing(fn ($state): string => $state ? Carbon::parse($state)->format('H:i') : '-')
                    ->color('warning')
                    ->weight('semibold'),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(45)
                    ->tooltip(fn (EmployeeAttendance $record): ?string => $record->notes)
                    ->placeholder('-'),
            ])
            ->filters([
                Filter::make('period')
                    ->label('Bulan')
                    ->form([
                        TextInput::make('month')
                            ->label('Bulan')
                            ->type('month')
                            ->default(now()->format('Y-m')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $monthValue = $data['month'] ?? null;
                        if (! $monthValue || ! str_contains($monthValue, '-')) {
                            return $query;
                        }

                        [$year, $month] = explode('-', $monthValue);

                        return $query
                            ->whereYear('date', (int) $year)
                            ->whereMonth('date', (int) $month);
                    })
                    ->indicateUsing(fn (array $data): ?string => ! empty($data['month']) ? 'Bulan: ' . $data['month'] : null),

                SelectFilter::make('employee_id')
                    ->label('Karyawan')
                    ->options($employeeOptions)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->options($branchOptions),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'hadir' => 'Hadir',
                        'off_day' => 'Off Day',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'alpha' => 'Alpha',
                    ]),
            ])
            ->actions([
                Action::make('viewInPhoto')
                    ->label('Foto In')
                    ->icon('heroicon-o-camera')
                    ->color('info')
                    ->url(fn (EmployeeAttendance $record): string => Storage::url($record->clock_in_photo_path ?: $record->clock_in_photo))
                    ->openUrlInNewTab()
                    ->visible(fn (EmployeeAttendance $record): bool => ! empty($record->clock_in_photo_path ?: $record->clock_in_photo)),

                Action::make('viewOutPhoto')
                    ->label('Foto Out')
                    ->icon('heroicon-o-camera')
                    ->color('warning')
                    ->url(fn (EmployeeAttendance $record): string => Storage::url($record->clock_out_photo_path ?: $record->clock_out_photo))
                    ->openUrlInNewTab()
                    ->visible(fn (EmployeeAttendance $record): bool => ! empty($record->clock_out_photo_path ?: $record->clock_out_photo)),
            ])
            ->emptyStateHeading('Belum ada data presensi')
            ->emptyStateDescription('Data presensi atau off day karyawan pada periode yang dipilih akan tampil di sini.');
    }

    protected function configureBackdateRequestsTable(Table $table, $allowedBranchIds, array $branchOptions, array $employeeOptions): Table
    {
        return $table
            ->query(
                AttendanceBackdateRequest::query()
                    ->with(['employee', 'branch'])
                    ->when($allowedBranchIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('branch_id', $allowedBranchIds))
            )
            ->defaultSort('requested_date', 'desc')
            ->columns([
                TextColumn::make('requested_date')
                    ->label('Tanggal Diajukan')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (AttendanceBackdateRequest $record): ?string => $record->branch?->name),

                TextColumn::make('clock_in')
                    ->label('Jam Masuk')
                    ->placeholder('-'),

                TextColumn::make('clock_out')
                    ->label('Jam Pulang')
                    ->placeholder('-'),

                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(50)
                    ->tooltip(fn (AttendanceBackdateRequest $record): ?string => $record->reason)
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => ucfirst((string) $state),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pengajuan')
                    ->default('pending')
                    ->options([
                        'pending' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),

                SelectFilter::make('employee_id')
                    ->label('Karyawan')
                    ->options($employeeOptions)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->options($branchOptions),
            ])
            ->actions([
                Action::make('viewProof')
                    ->label('Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('gray')
                    ->url(fn (AttendanceBackdateRequest $record): string => Storage::url($record->proof_photo_path))
                    ->openUrlInNewTab()
                    ->visible(fn (AttendanceBackdateRequest $record): bool => ! empty($record->proof_photo_path)),

                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (AttendanceBackdateRequest $record): bool => $this->canManageAttendances() && $record->status === 'pending')
                    ->modalHeading(fn (AttendanceBackdateRequest $record): string => "Setujui Backdate {$record->employee?->name}?")
                    ->form([
                        Textarea::make('admin_notes')
                            ->label('Catatan Approval (Opsional)')
                            ->rows(2),
                    ])
                    ->action(function (AttendanceBackdateRequest $record, array $data, ProcessBackdateAttendanceApproval $actionClass): void {
                        abort_unless($this->canManageAttendances(), 403);
                        try {
                            $actionClass->execute($record, 'approve', auth()->user(), (string) ($data['admin_notes'] ?? ''));
                            Notification::make()
                                ->title('Pengajuan Presensi Disetujui')
                                ->body("Pengajuan backdate {$record->employee?->name} telah disetujui.")
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses Pengajuan')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (AttendanceBackdateRequest $record): bool => $this->canManageAttendances() && $record->status === 'pending')
                    ->modalHeading(fn (AttendanceBackdateRequest $record): string => "Tolak Backdate {$record->employee?->name}?")
                    ->form([
                        Textarea::make('admin_notes')
                            ->label('Alasan Penolakan')
                            ->rows(2),
                    ])
                    ->action(function (AttendanceBackdateRequest $record, array $data, ProcessBackdateAttendanceApproval $actionClass): void {
                        abort_unless($this->canManageAttendances(), 403);
                        try {
                            $actionClass->execute($record, 'reject', auth()->user(), (string) ($data['admin_notes'] ?? ''));
                            Notification::make()
                                ->title('Pengajuan Presensi Ditolak')
                                ->body("Pengajuan backdate {$record->employee?->name} telah ditolak.")
                                ->warning()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses Pengajuan')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->emptyStateHeading('Tidak ada pengajuan backdate')
            ->emptyStateDescription('Pengajuan presensi susulan dari karyawan akan tampil di sini.');
    }

    protected function getViewData(): array
    {
        $allowedBranchIds = BranchHelper::getAllowedBranchesQuery()->pluck('branches.id');

        $pendingBackdateCount = AttendanceBackdateRequest::query()
            ->where('status', 'pending')
            ->when($allowedBranchIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('branch_id', $allowedBranchIds))
            ->count();

        return [
            'pendingBackdateCount' => $pendingBackdateCount,
        ];
    }
}

