---
id: PRD-037-isolasi-cabang-front-office-tahap-11-sdm-payroll
task_id: TASK-037
title: 'Isolasi Cabang Front Office Tahap 11: SDM, Payroll, Komisi, KPI, Absensi,
  Radius, Tugas & Opname FO'
mode: existing
entities:
- Payroll
- PayrollItem
- CommissionScheme
- CommissionGroup
- Employee
- AttendanceViolationLog
- KpiEvaluation
- EmployeeTask
- EmployeeAttendance
- EmployeeDayOff
- EmployeeOvertime
- AttendanceBackdateRequest
- StockOpnameAssignment
- Branch
fields:
- branch_id
- filterBranchId
- selectedBranchId
keywords:
- 'Isolasi Cabang Front Office Tahap 11: SDM, Payroll, Komisi, KPI, Absensi, Radius,
  Tugas & Opname FO'
affected_pages:
- surface: 'Filament Page: EmployeeAttendances'
  surface_type: filament_page
  path: app/Filament/Pages/EmployeeAttendances.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - AttendanceBackdateRequest
  - Employee
  - EmployeeAttendance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
- surface: 'Filament Page: StockOpnameReview'
  surface_type: filament_page
  path: app/Filament/Pages/StockOpnameReview.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnameAssignment
  access_types:
  - READS
  matched_fields:
  - review_notes
  - status
  - stock_opname_period_id
  lines:
  - 203
  - 225
  - 227
- surface: 'Filament Resource: AttendanceViolationLogResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AttendanceViolationLogs/AttendanceViolationLogResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - AttendanceViolationLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 27
- surface: 'Filament Resource: CommissionSchemeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CommissionSchemes/CommissionSchemeResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CommissionScheme
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: EmployeeCashAdvanceResource'
  surface_type: filament_resource
  path: app/Filament/Resources/EmployeeCashAdvances/EmployeeCashAdvanceResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - EmployeeCashAdvance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 29
- surface: 'Filament Page: ListEmployeeCashAdvances'
  surface_type: filament_page
  path: app/Filament/Resources/EmployeeCashAdvances/Pages/ListEmployeeCashAdvances.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Employee
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - employee_id
  - is_active
  - name
  - reason
  - tenor_months
  lines:
  - 27
- surface: 'Filament Resource: EmployeeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Employees/EmployeeResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Employee
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 86
  - 300
- surface: 'Filament Resource: KpiEvaluationResource'
  surface_type: filament_resource
  path: app/Filament/Resources/KpiEvaluations/KpiEvaluationResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - KpiEvaluation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 27
  - 99
- surface: 'Filament Page: ListKpiEvaluations'
  surface_type: filament_page
  path: app/Filament/Resources/KpiEvaluations/Pages/ListKpiEvaluations.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Employee
  access_types:
  - READS
  matched_fields:
  - is_active
  lines:
  - 24
- surface: 'Filament Page: ListPayrolls'
  surface_type: filament_page
  path: app/Filament/Resources/Payrolls/Pages/ListPayrolls.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Payroll
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 30
  - 33
  - 48
- surface: 'Filament Resource: PayrollResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Payrolls/PayrollResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PayrollItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 29
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 326
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 428
- surface: 'Filament Resource: StockOpnamePeriodsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnamePeriods/Tables/StockOpnamePeriodsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnameAssignment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - status
  lines:
  - 145
- surface: 'Filament Resource: StockOpnameForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnames/Schemas/StockOpnameForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 110
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 167
- surface: 'Livewire: EmployeeDayOffCalendar'
  surface_type: livewire_component
  path: app/Livewire/EmployeeDayOffCalendar.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - EmployeeDayOff
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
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
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CommissionScheme
  - Employee
  - EmployeeAttendance
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 49
  - 79
  - 87
  - 102
- surface: 'Livewire: PosAttendanceViolations'
  surface_type: livewire_component
  path: app/Livewire/PosAttendanceViolations.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - AttendanceViolationLog
  - Employee
  access_types:
  - READS
  matched_fields:
  - approved_by
  - branch_id
  - date
  - deduction_amount
  - employee_id
  - late_early_minutes
  - status
  - violation_type
  lines:
  - 179
  - 195
  - 215
  - 238
  - 263
new_screens: []
updated_at: '2026-12-11T09:55:37.962979+00:00'
---

# Isolasi Cabang Front Office Tahap 11: SDM, Payroll, Komisi, KPI, Absensi, Radius, Tugas & Opname FO

## 1. Problem & Goal
Menutup seluruh celah kebocoran data & IDOR lintas cabang pada seluruh halaman **Front Office — SDM, Absensi, Payroll, Komisi, KPI, Tugas Karyawan & Stok Opname**:
1. **`PosPayrollManagement` (CRITICAL):** `openPreviewModal`, `openEditItemModal`, `saveItemDetails`, `approvePayroll`, `cancelPayroll`, `processPayment`, & `exportExcel` tidak memeriksa `branch_id`, plus `$filterBranchId` tidak divalidasi untuk Manager 1 cabang.
2. **`PosCommissions` (HIGH):** IDOR pada `CommissionScheme`, `CommissionGroup`, & `approveEmployeeRecap`, plus `$filterBranchId` tidak divalidasi.
3. **`PosEmployees` (HIGH):** `openEdit`, `save`, & `delete` memakai `Employee::findOrFail()` tanpa cek `branch_id`.
4. **`PosAttendanceViolations` (HIGH):** `approveLog`, `waiveLog`, & `bulkApproveLogs` tanpa cek `branch_id` karyawan, plus `exportCsv` & `render` membocorkan semua cabang bila `$filterBranchId` kosong.
5. **`PosAttendanceRadiuses` & `PosKpiPerformance` (HIGH):** `openEditModal`/`saveRadius` memakai `Branch::findOrFail()` tanpa cek cabang aktif; `PosKpiPerformance` meload semua cabang/karyawan dan `$filterBranchId` tidak divalidasi.

## 2. User Flow & Actors
1. Manager Cabang A membuka Payroll, Komisi, Karyawan, Pelanggaran Absensi, Radius Absensi, atau KPI di Front Office → hanya melihat & mengelola data Cabang A.
2. Jika payload Livewire dimodifikasi untuk mengirim ID payroll/karyawan/skema komisi/log pelanggaran milik Cabang B atau mengosongkan `$filterBranchId`, sistem menolak/memblokir akses tersebut dan data Cabang B tetap aman.

## 3. Data / Entity & Business Rules
1. **Validasi Cabang pada `$filterBranchId` di Semua Komponen HR FO:**
   - Ganti `Branch::where('is_active', true)->get()` menjadi `BranchHelper::getAllowedBranchesQuery()->get()`.
   - Jika `!BranchHelper::canAccessAllBranches()`, `$filterBranchId` wajib divalidasi masuk `$allowedBranchIds` dan tidak boleh kosong (`null`/`''` → clamp ke `BranchHelper::getActiveBranchId()`).
2. **Penutupan IDOR Berbasis `branch_id`:**
   - `PosPayrollManagement.php`: seluruh `PayrollItem::findOrFail` / `Payroll::findOrFail` (L83, L98, L120, L165, L195, L225, L259) wajib cek `whereIn('branch_id', $allowedBranchIds)` / `where('branch_id', $activeBranchId)`.
   - `PosCommissions.php`: seluruh lookup `CommissionScheme`, `CommissionGroup`, `Employee` (L91, L157, L207, L230, L253, L284, L352, L399, L418, L431) wajib verifikasi `branch_id`.
   - `PosEmployees.php`: `openEdit()` (L100), `save()` (L146), `delete()` (L212) wajib `Employee::where('branch_id', $activeBranchId)->findOrFail(...)`.
   - `PosAttendanceViolations.php`: `approveLog()` (L179), `waiveLog()` (L195), `bulkApproveLogs()` (L215) wajib verifikasi `whereHas('employee', fn ($q) => $q->whereIn('branch_id', $allowedBranchIds))`.
   - `PosAttendanceRadiuses.php`: `openEditModal()` (L52) & `saveRadius()` (L79) wajib verifikasi `$branchId === BranchHelper::getActiveBranchId()` (atau `canUserSwitchToBranch`).

## 4. Affected Pages / Impact Map
Seluruh halaman SDM, Absensi, Payroll, Komisi, KPI, Tugas & Opname di **Front Office**:
1. `app/Livewire/PosPayrollManagement.php` (CRITICAL IDOR + unvalidated `$filterBranchId`)
2. `app/Livewire/PosCommissions.php` (HIGH IDOR scheme/group/recap + unvalidated `$filterBranchId`)
3. `app/Livewire/PosEmployees.php` (HIGH IDOR edit/delete)
4. `app/Livewire/PosAttendanceViolations.php` (HIGH IDOR approve/waive + exportCsv/render leak)
5. `app/Livewire/PosAttendanceRadiuses.php` (HIGH IDOR `openEditModal`/`saveRadius`)
6. `app/Livewire/PosKpiPerformance.php` (HIGH unvalidated `$filterBranchId` & unscoped employees)
7. `app/Livewire/PosAttendances.php`, `EmployeeDayOffCalendar.php`, `PosEmployeeTasks.php`, `StockOpnameTasks.php`, `StockOpnameReview.php` (verifikasi regresi & `BelongsToBranch`).

## 5. Edge Cases
- **Manager 1 Cabang (`isOwnerOrManager()`):** Di beberapa komponen (`PosPayrollManagement`, `PosAttendanceViolations`, `PosCommissions`, `PosEmployees`), helper `isOwnerOrManager()` atau `fo.kpi.manage` juga bernilai `true` untuk Manager yang hanya ditugaskan ke 1 cabang — jangan samakan dengan `BranchHelper::canAccessAllBranches()`! Selalu gunakan `BranchHelper::getAllowedBranchesQuery()` untuk menentukan daftar cabang yang boleh dilihat/dimodifikasi.
- **Bulk Approve Pelanggaran Absensi:** Jika payload `$selectedLogIds` berisi campuran ID Cabang A dan ID Cabang B, hanya ID milik cabang yang diizinkan yang boleh diproses (atau tolak dengan 403).

## 6. Acceptance Criteria & Test Plan
- [ ] **IDOR & Branch Filter `PosPayrollManagement` (CRITICAL):** Verifikasi `branch_id` cabang aktif/diizinkan pada `openPreviewModal()`, `openEditItemModal()`, `saveItemDetails()`, `approvePayroll()`, `cancelPayroll()`, `processPayment()`, dan `exportExcel()`; tambah permission guard pada `openPreviewModal()`; serta scope `$branches` & validasi `$this->filterBranchId` terhadap `BranchHelper::getAllowedBranchesQuery()`.
- [ ] **IDOR & Branch Filter `PosCommissions` (HIGH):** Verifikasi `branch_id` pada seluruh aksi `CommissionScheme` (`openSchemeModal`, `saveScheme` + `Rule::exists('employees', 'id')->where('branch_id', ...)`, `toggleSchemeStatus`, `deleteScheme`), `CommissionGroup` (`openGroupModal`, `saveGroup`, `deleteGroup`, `openGroupDetailModal`, `claimGroupCommission`), dan `approveEmployeeRecap($employeeId)`; serta validasi `$filterBranchId` & `$branches` terhadap `BranchHelper::getAllowedBranchesQuery()`.
- [ ] **IDOR `PosEmployees` (HIGH):** Tambahkan filter `where('branch_id', BranchHelper::getActiveBranchId())` pada `openEdit()`, `save()`, dan `delete()` (tidak boleh `Employee::findOrFail()` bebas).
- [ ] **IDOR & Filter `PosAttendanceViolations` (HIGH):** Verifikasi `employee.branch_id` terhadap cabang aktif/diizinkan pada `approveLog()`, `waiveLog()`, dan `bulkApproveLogs()`; serta validasi `$filterBranchId` pada `exportCsv()` & `render()` agar tidak membocorkan semua cabang saat kosong.
- [ ] **IDOR `PosAttendanceRadiuses` (HIGH):** Verifikasi `$branchId === BranchHelper::getActiveBranchId()` (atau allowed branch) pada `openEditModal(int $branchId)` dan `saveRadius()`.
- [ ] **Filter `PosKpiPerformance` (HIGH):** Scope daftar cabang & karyawan serta validasi `$filterBranchId` terhadap `BranchHelper::getAllowedBranchesQuery()` (user dengan `fo.kpi.manage` tapi hanya 1 cabang tidak boleh melihat evaluasi KPI cabang lain).
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada sisa model HR FO (`CommissionGroup`, `EmployeeTask`, `EmployeeDayOff`, `EmployeeOvertime`, `AttendanceBackdateRequest`).
- [ ] **Verifikasi Regresi Halaman HR & Opname FO Lainnya:** Pastikan `PosAttendances`, `EmployeeDayOffCalendar`, `PosEmployeeTasks`, `StockOpnameTasks`, dan `StockOpnameReview` (Livewire) terisolasi ketat per cabang aktif.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk seluruh aksi IDOR & filter cabang di `PosPayrollManagement`, `PosCommissions`, `PosEmployees`, `PosAttendanceViolations`, `PosAttendanceRadiuses`, dan `PosKpiPerformance`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
