---
id: PRD-029-isolasi-cabang-backoffice-tahap-3-manajemen-kary
task_id: TASK-029
title: 'Isolasi Cabang Backoffice Tahap 3: Manajemen Karyawan (Payroll, Kasbon, KPI,
  Komisi, Absensi & Karyawan)'
mode: existing
entities:
- Employee
- EmployeeAttendance
- AttendanceViolationRule
- AttendanceViolationLog
- EmployeeCashAdvance
- Payroll
- PayrollItem
- CommissionScheme
- SalesCommissionLog
- KpiTemplate
- KpiEvaluation
- Account
- Branch
fields:
- branch_id
- nik
- advance_number
- payroll_code
- user_id
- employee_id
- target_product_id
- disbursement_account_id
- receipt_account_id
- payment_account_id
keywords:
- 'Isolasi Cabang Backoffice Tahap 3: Manajemen Karyawan (Payroll, Kasbon, KPI, Komisi,
  Absensi & Karyawan)'
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  lines:
  - 64
  - 65
  - 103
  - 107
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: AccountHelper
  surface_type: php_module
  path: app/Helpers/AccountHelper.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  lines:
  - 59
  - 85
  - 94
  - 106
  - 124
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
  - AttendanceBackdateRequest
  - Employee
  - EmployeeAttendance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - employee_id
  - nik
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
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
  - employee_id
  lines:
  - 27
- surface: 'Filament Resource: CommissionSchemeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CommissionSchemes/CommissionSchemeResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - target_product_id
  lines:
  - 22
- surface: 'Filament Resource: EmployeeCashAdvanceResource'
  surface_type: filament_resource
  path: app/Filament/Resources/EmployeeCashAdvances/EmployeeCashAdvanceResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - EmployeeCashAdvance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - advance_number
  - branch_id
  - disbursement_account_id
  - employee_id
  - receipt_account_id
  lines:
  - 29
- surface: 'Filament Page: ListEmployeeCashAdvances'
  surface_type: filament_page
  path: app/Filament/Resources/EmployeeCashAdvances/Pages/ListEmployeeCashAdvances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - employee_id
  lines:
  - 27
- surface: 'Filament Resource: KpiTemplateResource'
  surface_type: filament_resource
  path: app/Filament/Resources/KpiTemplates/KpiTemplateResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - KpiTemplate
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - employee_id
  lines:
  - 26
- surface: 'Filament Page: ListPayrolls'
  surface_type: filament_page
  path: app/Filament/Resources/Payrolls/Pages/ListPayrolls.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Payroll
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - payment_account_id
  - payroll_code
  lines:
  - 30
  - 33
  - 48
- surface: 'Livewire: EmployeeDayOffCalendar'
  surface_type: livewire_component
  path: app/Livewire/EmployeeDayOffCalendar.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - EmployeeDayOff
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 110
  - 123
  - 133
  - 163
  - 184
- surface: 'Livewire: FrontOfficeDashboard'
  surface_type: livewire_component
  path: app/Livewire/FrontOfficeDashboard.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - Employee
  - EmployeeAttendance
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  - user_id
  lines:
  - 49
  - 79
  - 87
  - 91
  - 96
- surface: 'Livewire: PosAttendanceViolations'
  surface_type: livewire_component
  path: app/Livewire/PosAttendanceViolations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceViolationLog
  - AttendanceViolationRule
  - Employee
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - deduction_amount
  - deduction_type
  - employee_id
  - is_active
  - max_minutes
  - min_minutes
  - name
  lines:
  - 75
  - 114
  - 152
  - 165
  - 179
- surface: 'Livewire: PosAttendances'
  surface_type: livewire_component
  path: app/Livewire/PosAttendances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceBackdateRequest
  - Employee
  - EmployeeAttendance
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  - nik
  lines:
  - 236
  - 322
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
  - CommissionGroupMember
  - CommissionScheme
  - Employee
  - SalesCommissionLog
  - commission_scheme_employee
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  - nik
  - target_product_id
  lines:
  - 91
  - 157
  - 207
  - 230
  - 255
- surface: 'Livewire: PosEmployeeTasks'
  surface_type: livewire_component
  path: app/Livewire/PosEmployeeTasks.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - EmployeeTask
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  - user_id
  lines:
  - 38
  - 64
  - 117
  - 119
  - 137
- surface: 'Livewire: PosEmployees'
  surface_type: livewire_component
  path: app/Livewire/PosEmployees.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  access_types:
  - READS
  matched_fields:
  - branch_id
  - nik
  - user_id
  lines:
  - 100
  - 146
  - 212
  - 245
- surface: 'Livewire: PosKpiPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosKpiPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - KpiEvaluation
  - KpiTemplate
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 84
  - 113
  - 179
  - 230
  - 231
- surface: 'Livewire: PosPayrollManagement'
  surface_type: livewire_component
  path: app/Livewire/PosPayrollManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Payroll
  - PayrollItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 26
  - 42
  - 58
  - 83
  - 98
new_screens: []
updated_at: '2026-12-11T09:50:47.277710+00:00'
---

# Isolasi Cabang Backoffice Tahap 3: Manajemen Karyawan (Payroll, Kasbon, KPI, Komisi, Absensi & Karyawan)

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada grup menu **Backoffice > Manajemen Karyawan** (11 Resource & Page) agar data karyawan, absensi, aturan pelanggaran, kasbon, payroll, komisi, dan KPI 100% terisolasi per cabang aktif.

**Ringkasan Temuan Audit Manajemen Karyawan:**
1. **`AttendanceViolationRule` & `KpiTemplate` Global (CRITICAL):** Keduanya belum punya `branch_id` sama sekali. Mengubah aturan potongan absensi atau template KPI di Cabang A langsung mengubah perhitungan potongan gaji & bonus KPI di Cabang B; keduanya juga belum di-clone saat `CreateBranch`.
2. **Payroll BO Bocor Lintas Cabang (CRITICAL):** `ListPayrolls` (`exportRekapExcel`, `payPayroll`, `generate`) melist payroll & akun kas/bank semua cabang, mengizinkan generate `"Semua Cabang"` (`branch_id = null` yang mencampur karyawan & memposting jurnal `branch_id = null`), serta lupa pass `$branchId` ke `Payroll::generatePayrollCode()`.
3. **KPI Recalculate & Perhitungan Sales Bocor (CRITICAL):** `ListKpiEvaluations` `recalculate` menghitung ulang karyawan seluruh cabang, dan `CalculateEmployeeKpi` menjumlahkan `Sale` lintas cabang tanpa filter `branch_id`.
4. **Kasbon Karyawan Bocor (HIGH):** Modal create `ListEmployeeCashAdvances` melist karyawan semua cabang, modal `approve` & `earlyRepayment` memanggil `AccountHelper::cashAndBankQuery()` tanpa `$branchId`, dan `CreateCashAdvanceRequest` lupa pass `$branchId` ke `generateAdvanceNumber()`.
5. **CommissionScheme & Employee (HIGH):** `CommissionSchemeResource` mengizinkan skema global (`branch_id = null`) dan `target_product_id` semua cabang; `EmployeeForm` punya `branch_id` & `user_id` unscoped serta `nik` unique global; `CreateEmployee` bisa menimpa karyawan cabang lain jika `user_id` sama; `EmployeeAttendances::recordAttendance` kurang validasi server-side `branch_id`.

## 2. User Flow & Actors
1. User membuka menu **Manajemen Karyawan** di Backoffice pada Cabang A.
2. **Aturan Pelanggaran & Template KPI:** User mengubah aturan potongan keterlambatan atau bobot KPI di Cabang A → hanya berlaku untuk Cabang A; aturan & template Cabang B tidak berubah.
3. **Kasbon & Payroll:** Saat membuat kasbon, menyetujui/melunasi kasbon, men-generate payroll, membayar payroll, atau export rekap Excel, pilihan karyawan, batch payroll, dan akun kas/bank hanya berasal dari Cabang A.
4. **Evaluasi KPI & Komisi:** Klik "Hitung Ulang KPI" hanya menghitung ulang karyawan Cabang A menggunakan template KPI & transaksi penjualan Cabang A. Skema komisi hanya berlaku & memilih produk milik Cabang A.
5. **Buat Cabang Baru:** Cabang baru otomatis mendapatkan salinan terisolasi `AttendanceViolationRule`, `KpiTemplate` umum, dan `CommissionScheme` umum.

## 3. Data / Entity & Business Rules
1. **Skema Database & Backfill Aman:**
   - `attendance_violation_rules`: tambah `branch_id` FK ke `branches`; backfill dengan meng-clone seluruh aturan eksisting untuk setiap cabang aktif agar aturan potongan cabang eksisting tidak hilang, lalu hapus/assign record `branch_id = null`.
   - `kpi_templates`: tambah `branch_id` FK ke `branches`; backfill: jika `employee_id` terisi, ambil `branch_id` dari `employees.branch_id`; jika `employee_id IS NULL` (template umum/jabatan), clone ke setiap cabang aktif.
   - `commission_schemes`: backfill record `branch_id IS NULL` dengan meng-clone ke setiap cabang aktif (remap `target_sale_category_id` per cabang) agar tidak ada lagi skema global lintas cabang.
   - `employees`: ubah unique index `employees.nik` menjadi composite `unique(branch_id, nik)`.
2. **Dropdown, Filter & Header Action Ketat Cabang Aktif:**
   - `ListPayrolls.php`: `exportRekapExcel`, `payPayroll` (`Payroll` query & `AccountHelper::cashAndBankQuery($activeBranchId)`), dan `generate` wajib terkunci ke `$activeBranchId` (hilangkan opsi "Semua Cabang"). `GenerateMonthlyPayroll` wajib menolak/fallback jika `$branchId` kosong dan memanggil `Payroll::generatePayrollCode($period, $branchId)`.
   - `ListEmployeeCashAdvances.php` & `EmployeeCashAdvanceResource.php`: modal create filter `Employee::where('branch_id', $activeBranchId)->where('is_active', true)`, modal `approve` & `earlyRepayment` panggil `AccountHelper::cashAndBankQuery($activeBranchId)`, dan `CreateCashAdvanceRequest` pass `$employee->branch_id` ke `generateAdvanceNumber()`.
   - `ListKpiEvaluations.php`: `recalculate` wajib `Employee::where('branch_id', $activeBranchId)->where('is_active', true)->get()`. `CalculateEmployeeKpi` wajib filter `KpiTemplate` & `Sale` dengan `branch_id = $employee->branch_id`.
   - `EmployeeForm.php` & `CreateEmployee.php`: kunci `branch_id` ke cabang aktif, validasi `nik` unique per `branch_id`, scope dropdown `user_id` ke user yang terhubung ke cabang aktif, dan `CreateEmployee` cek `Employee::where('branch_id', $branchId)->where('user_id', ...)` agar tidak menimpa karyawan cabang lain.
   - `CommissionSchemeResource.php`: hapus `orWhereNull('branch_id')`, kunci `branch_id` ke cabang aktif, scope `target_product_id` ke produk yang memiliki `variants.branchStocks` di cabang aktif.
   - Hapus atau kunci `SelectFilter::make('branch_id')` & `period` pada `PayrollResource`, `EmployeeCashAdvanceResource`, dan `KpiEvaluationResource` agar tidak membocorkan daftar cabang/periode lain.
3. **Provisioning Cabang Baru (`CreateBranch.php`):**
   - Clone `AttendanceViolationRule`, `KpiTemplate` (yang `employee_id IS NULL`), dan `CommissionScheme` (yang umum/tanpa `employee_id`, dengan remap `target_sale_category_id` ke `SaleCategory` cabang baru).

## 4. Affected Pages / Impact Map
Seluruh 11 Resource & Page di grup menu **Backoffice > Manajemen Karyawan**:
1. `app/Filament/Pages/EmployeeAttendances.php` (server-side check `recordAttendance`)
2. `app/Filament/Resources/Employees/` (`EmployeeForm`, `CreateEmployee`)
3. `app/Filament/Resources/AttendanceRadiuses/` (sudah bersih — verifikasi regresi)
4. `app/Filament/Resources/AttendanceViolationRules/` + `AttendanceViolationRule` + `ProcessAttendanceViolations`
5. `app/Filament/Resources/AttendanceViolationLogs/` (sudah bersih — verifikasi regresi)
6. `app/Filament/Resources/EmployeeCashAdvances/` (`EmployeeCashAdvanceResource`, `ListEmployeeCashAdvances`, `CreateCashAdvanceRequest`)
7. `app/Filament/Resources/Payrolls/` (`PayrollResource`, `ListPayrolls`, `GenerateMonthlyPayroll`)
8. `app/Filament/Resources/CommissionSchemes/` (`CommissionSchemeResource`, `CalculateSaleCommission`)
9. `app/Filament/Resources/SalesCommissions/` (sudah bersih — verifikasi regresi)
10. `app/Filament/Resources/KpiTemplates/` (`KpiTemplateResource`, `KpiTemplate`)
11. `app/Filament/Resources/KpiEvaluations/` (`KpiEvaluationResource`, `ListKpiEvaluations`, `CalculateEmployeeKpi`)
12. `app/Actions/Branch/CreateBranch.php` (kloning `AttendanceViolationRule`, `KpiTemplate`, `CommissionScheme`)

## 5. Edge Cases
- **Backfill `kpi_templates` dengan `employee_id` vs umum:** Template khusus karyawan (`employee_id != null`) hanya dipetakan ke `branch_id` karyawan tersebut (jangan di-clone ke cabang lain); template jabatan/umum (`employee_id IS NULL`) di-clone ke semua cabang aktif.
- **User Multi-Cabang di `CalculateEmployeeKpi`:** Jika seorang user/sales pernah login & jualan di Cabang A dan Cabang B, KPI-nya sebagai karyawan Cabang A hanya boleh menghitung `Sale` dari Cabang A.
- **Payroll `branch_id = null` Legacy:** Pastikan `ProcessPayrollPayment` dan `PayrollResource` tetap aman membaca histori payroll lama (jika ada), namun generate payroll baru wajib selalu punya `branch_id` valid.
- **Karyawan Pindah Cabang / User Sama di 2 Cabang:** `CreateEmployee` tidak boleh diam-diam menimpa record `Employee` di Cabang A hanya karena `user_id` sama saat input karyawan di Cabang B.

## 6. Acceptance Criteria & Test Plan
- [ ] **Migrasi & Backfill `branch_id`:** Tambahkan `branch_id` FK ke `branches` pada `attendance_violation_rules` dan `kpi_templates` dengan backfill kloning ke seluruh cabang aktif (*zero data loss*), serta ubah `employees.nik` menjadi composite `unique(branch_id, nik)`.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada model HR: `Employee`, `EmployeeAttendance`, `AttendanceViolationRule`, `EmployeeCashAdvance`, `Payroll`, `PayrollItem`, `CommissionScheme`, `KpiTemplate`, `KpiEvaluation`.
- [ ] **Kloning Master HR di `CreateBranch`:** Pembuatan cabang baru otomatis meng-clone `AttendanceViolationRule`, `KpiTemplate` (umum/berbasis jabatan dengan `employee_id IS NULL`), dan `CommissionScheme` (umum dengan remap `target_sale_category_id` ke `SaleCategory` cabang baru) secara terisolasi.
- [ ] **Payroll BO (`Payrolls/` & `GenerateMonthlyPayroll`):** Kunci `ListPayrolls` (`exportRekapExcel`, `payPayroll`, `generate`), `AccountHelper::cashAndBankQuery($activeBranchId)`, filter tabel `PayrollResource`, dan `GenerateMonthlyPayroll` (wajib `$branchId` non-null + pass `$branchId` ke `Payroll::generatePayrollCode($period, $branchId)`) ketat ke cabang aktif.
- [ ] **Kasbon Karyawan (`EmployeeCashAdvances/` & `CreateCashAdvanceRequest`):** Scope modal create `employee_id` (`ListEmployeeCashAdvances`), `AccountHelper::cashAndBankQuery($activeBranchId)` pada modal `approve` & `earlyRepayment`, hapus/scope filter `branch_id`, verifikasi `employee.branch_id` di `CreateCashAdvanceRequest`, & pass `$employee->branch_id` ke `generateAdvanceNumber()`.
- [ ] **KPI (`KpiTemplates/`, `KpiEvaluations/`, `CalculateEmployeeKpi`):** Scope `KpiTemplateResource` (`getEloquentQuery()`, `employee_id` dropdown, auto-set `branch_id`), scope `ListKpiEvaluations` `recalculate` hanya ke karyawan cabang aktif, scope filter `period`/`branch_id`, dan pastikan `CalculateEmployeeKpi` memfilter `KpiTemplate` serta `Sale` berdasarkan `$employee->branch_id`.
- [ ] **Aturan Pelanggaran Absensi (`AttendanceViolationRules/` & `ProcessAttendanceViolations`):** Scope `AttendanceViolationRuleResource` dan `ProcessAttendanceViolations` (`late_in` & `early_out`) ketat ke `branch_id` cabang terkait.
- [ ] **Komisi (`CommissionSchemes/` & `CalculateSaleCommission`):** Kunci `branch_id` ke cabang aktif (tanpa opsi global `Semua Cabang` / `orWhereNull('branch_id')`), scope `target_product_id` ke produk yang tersedia di cabang aktif, dan filter `CalculateSaleCommission` ketat ke `$sale->branch_id`.
- [ ] **Karyawan & Absensi (`Employees/`, `CreateEmployee`, `EmployeeAttendances`):** Kunci `branch_id` di `EmployeeForm` ke cabang aktif, ubah validasi `nik` ke `unique(branch_id, nik)`, scope dropdown `user_id` ke user cabang aktif, perbaiki `CreateEmployee` agar lookup `user_id` ter-scope `branch_id`, dan tambah verifikasi server-side `where('branch_id', $activeBranchId)` pada `EmployeeAttendances::recordAttendance`.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk Payroll, Kasbon, KPI Recalculate & CalculateEmployeeKpi, AttendanceViolationRule & ProcessAttendanceViolations, CommissionScheme, Employee/NIK, serta kloning master HR saat `CreateBranch`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
