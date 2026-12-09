---
id: PRD-019-pisahkan-grafik-dashboard-owner-fo-performa-capa
task_id: TASK-019
title: 'Dashboard Owner FO: Grafik Sales & Absensi, Filter ''Pilih Sales'', Fix Pareto
  80/20 & Per-Kategori'
mode: existing
entities:
- Employee
- EmployeeAttendance
- Sale
- SalesCommissionLog
- SalesQueueMember
- Branch
fields:
- branch_id
- sales_rep_id
- status
- date
keywords:
- 'Pisahkan Grafik Dashboard Owner FO: Performa Capaian Sales vs Persentase Absensi
  Staf'
affected_pages:
- surface: 'Contract (Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal
    Terisolasi Cabang): EnsureBranchCoaAccounts'
  surface_type: domain_contract
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: guardrail
  confidence: high
  match_level: domain_contract
  matched_entities: []
  access_types:
  - CONTRACT_REQUIRED
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: 'Contract (Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal
    Terisolasi Cabang): AccountHelper'
  surface_type: domain_contract
  path: app/Helpers/AccountHelper.php
  stack: guardrail
  confidence: high
  match_level: domain_contract
  matched_entities: []
  access_types:
  - CONTRACT_REQUIRED
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: 'Contract (Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal
    Terisolasi Cabang): Account'
  surface_type: domain_contract
  path: app/Models/Account.php
  stack: guardrail
  confidence: high
  match_level: domain_contract
  matched_entities: []
  access_types:
  - CONTRACT_REQUIRED
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: 'Contract (Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting): ReceiptSetting'
  surface_type: domain_contract
  path: app/Models/ReceiptSetting.php
  stack: guardrail
  confidence: high
  match_level: domain_contract
  matched_entities: []
  access_types:
  - CONTRACT_REQUIRED
  pinned: true
  via: GR-AUTO-PRINT-TEMPLATE
- surface: 'Filament Page: EmployeeAttendances'
  surface_type: filament_page
  path: app/Filament/Pages/EmployeeAttendances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - EmployeeAttendance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  lines:
  - 181
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  lines:
  - 186
- surface: 'Filament Resource: AttendanceViolationLogResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AttendanceViolationLogs/AttendanceViolationLogResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceViolationLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 27
- surface: 'Filament Resource: JournalEntryForm'
  surface_type: filament_resource
  path: app/Filament/Resources/JournalEntries/Schemas/JournalEntryForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  lines:
  - 29
- surface: 'Filament Resource: SalesCommissionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesCommissions/SalesCommissionResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesCommissionLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 25
  - 83
  - 90
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - sales_rep_id
  - status
  lines:
  - 174
  - 208
  - 286
  - 700
  - 764
- surface: 'Livewire: SalesQueueWidget'
  surface_type: livewire_component
  path: app/Livewire/Pos/SalesQueueWidget.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQueueMember
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 61
  - 89
  - 113
  - 138
  - 157
- surface: 'Livewire: PosAttendanceViolations'
  surface_type: livewire_component
  path: app/Livewire/PosAttendanceViolations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceViolationLog
  - Employee
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 179
  - 195
  - 215
  - 238
  - 263
- surface: 'Livewire: PosAttendances'
  surface_type: livewire_component
  path: app/Livewire/PosAttendances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - EmployeeAttendance
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 236
  - 359
  - 385
  - 389
- surface: 'Livewire: PosCommissions'
  surface_type: livewire_component
  path: app/Livewire/PosCommissions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - SaleCategory
  - SalesCommissionLog
  - commission_scheme_employee
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 100
  - 255
  - 464
  - 484
  - 537
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  - status
  lines:
  - 164
  - 291
  - 330
  - 340
  - 385
- surface: 'Livewire: PosReportsArAging'
  surface_type: livewire_component
  path: app/Livewire/PosReportsArAging.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - date
  lines:
  - 53
  - 73
  - 93
  - 94
- surface: 'Livewire: PosReportsSales'
  surface_type: livewire_component
  path: app/Livewire/PosReportsSales.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - sales_rep_id
  lines:
  - 112
  - 127
  - 276
  - 280
  - 285
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SalesDutyLog
  - SalesQueueMember
  access_types:
  - READS
  matched_fields:
  - branch_id
  - sales_rep_id
  - status
  lines:
  - 176
  - 233
  - 250
- surface: 'Blade View: filament.pages.reports.accounts-payable-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/accounts-payable-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - date
  via: app/Filament/Pages/Reports/AccountsPayableReport.php
new_screens: []
updated_at: '2026-12-08T02:06:35.089876+00:00'
---

# Dashboard Owner FO: Grafik Sales & Absensi, Filter 'Pilih Sales', Fix Pareto 80/20 & Per-Kategori

## 1. Problem & Goal
Memperbaiki widget "Performa Sales & Absensi Staf" pada Dashboard Owner Front Office yang sebelumnya hanya merender capaian omzet (tanpa menampilkan persentase absensi) serta mencampurkan staf non-sales ke grafik omzet, dengan memisahkannya menjadi **2 grafik berdampingan**: (1) **Performa Capaian Sales** khusus staf sales dan (2) **Persentase Absensi Staf** untuk seluruh staf aktif cabang.

## 2. User Flow & Actors
1. Owner membuka Dashboard Owner di Front Office dan memilih periode & cabang.
2. Pada baris performa staf, tampil 2 kartu grafik berdampingan:
   - Kiri: **Performa Capaian Sales** (khusus staf sales, menampilkan Capaian Sales vs Target Sales dalam Rupiah).
   - Kanan: **Persentase Absensi Staf** (seluruh staf aktif cabang, menampilkan % kehadiran 0–100% beserta rincian hadir/telat/izin di tooltip).

## 3. Data / Entity & Business Rules
- `GetOwnerDashboardData` mengembalikan 2 payload terpisah: `salesPerformanceChart` (khusus staf sales) dan `staffAttendanceChart` (seluruh staf aktif cabang dengan `labels`, `attendance_percents`, `hadir_counts`, `late_counts`, `absent_counts`, `total_days`).
- Kriteria staf sales pada `salesPerformanceChart`: employee aktif non-owner pada cabang terpilih yang memenuhi minimal satu kondisi: (1) jabatan/position atau role user mengandung `sales`, (2) terdaftar di `sales_queue_members` cabang terkait, atau (3) memiliki `SalesCommissionLog` / `Sale` (`sales_rep_id`) > 0 pada periode filter.
- Isolasi cabang: semua query `Employee`, `Sale`, `SalesCommissionLog`, `EmployeeAttendance`, dan `SalesQueueMember` wajib memfilter `branch_id` bila cabang dipilih.

## 4. Affected Pages / Impact Map
`app/Actions/OwnerDashboard/GetOwnerDashboardData.php`, `resources/views/livewire/owner-dashboard-widgets/components/sales-performance.blade.php`, `resources/views/livewire/owner-dashboard-widgets/components/chart-scripts.blade.php`, `app/Livewire/OwnerDashboardWidgets.php`, `app/Livewire/SalesEmployeeDashboardWidgets.php`, dan `resources/views/livewire/sales-employee-dashboard-widgets/components/header-indicators.blade.php`.

## 5. Edge Cases
- Cabang tidak memiliki staf sales sama sekali -> grafik kiri menampilkan empty state rapi (bukan error JS Chart.js).
- Periode filter 1 hari atau lintas bulan -> `totalDaysInPeriod` minimal 1 dan persentase dibatasi `0..100%`.
- Filter cabang berubah di Livewire -> kedua canvas Chart.js (`salesPerformanceChartCanvas` & `staffAttendanceChartCanvas`) di-destroy & re-render bersih tanpa tumpang tindih.

## 6. Acceptance Criteria & Test Plan
- [ ] Baris grafik performa staf pada Dashboard Owner FO (`owner-dashboard-widgets/components/sales-performance.blade.php` & `chart-scripts.blade.php`) dipisah menjadi **2 grafik berdampingan** (`grid-cols-1 lg:grid-cols-2`): **Performa Capaian Sales** (kiri) dan **Persentase Absensi Staf** (kanan).
- [ ] **Grafik Performa Capaian Sales** hanya menampilkan karyawan yang berperan sebagai Sales (role/jabatan mengandung `sales`, terdaftar di `sales_queue_members`, atau punya omzet/komisi pada periode terpilih) — staf non-sales tidak masuk ke grafik omzet.
- [ ] **Grafik Persentase Absensi Staf** menampilkan seluruh staf aktif cabang terpilih (sales maupun non-sales) dengan skala sumbu Y `0–100%`, format label `%`, dan tooltip detail Hadir / Terlambat / Izin / Alfa.
- [ ] Pada widget **Performa Sales & Indikator Target** (`SalesEmployeeDashboardWidgets.php` & `header-indicators.blade.php`), label filter diubah dari **"Pilih Staf:"** menjadi **"Pilih Sales:"** dan isi dropdown hanya memuat staf sales aktif di cabang aktif/terpilih.
- [ ] **Analisis Pareto 80/20** (`getParetoChart`) dan **Grafik Penjualan Per-Kategori** (`getSalesByCategoryChart`) diperbaiki untuk memakai `$item->total_price` (kolom asli `sale_items`, bukan `$item->subtotal` yang null/0) dan `hppForBranch($sale->branch_id)` sehingga nominal omzet Pareto & kategori tampil akurat.
- [ ] **Grafik Penjualan Per-Kategori** (`categoryChartCanvas`) diubah dari `doughnut` menjadi **Horizontal Bar Chart** terurut dari omzet terbesar (Top 10 + agregasi `Lainnya`), menampilkan **Omzet Penjualan** & **Laba Kotor Est.**, format Rupiah & `%` kontribusi di tooltip + empty state.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi pemisahan grafik sales vs absensi, filter `Pilih Sales`, nominal Pareto 80/20 non-zero, ranking + HPP per cabang pada `categoryChart`, serta isolasi cabang lulus 100%.
