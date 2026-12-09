---
id: PRD-011-fix-modal-dropdown-tambah-edit-delete-di-kas-har
task_id: TASK-011
title: Fix Modal Dropdown & Tambah Edit/Delete di Kas Harian FO
mode: existing
entities:
- CashTransaction
- CashSession
- JournalEntry
- Account
fields:
- source_account_id
- destination_account_id
- amount
- notes
keywords:
- Fix Modal Dropdown & Tambah Edit/Delete di Kas Harian FO
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  - JournalEntry
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - account_subtype
  - branch_id
  - classification
  - code
  - is_active
  - is_header
  - name
  - normal_balance
  lines:
  - 64
  - 65
  - 103
  - 107
  - 412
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
  - classification
  - code
  - is_active
  - is_header
  - name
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
- surface: 'Filament Resource: CashTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/Schemas/CashTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - destination_account_id
  - notes
  - source_account_id
  lines:
  - 136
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
  - amount
  - notes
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
  - amount
  lines:
  - 27
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - CashSession
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - amount
  - branch_id
  - code
  - destination_account_id
  - is_active
  - is_header
  - notes
  - source_account_id
  lines:
  - 179
  - 201
  - 218
  - 329
  - 509
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - amount
  lines:
  - 91
  - 149
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - notes
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: pos.z-report'
  surface_type: blade_view
  path: resources/views/pos/z-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - notes
  via: app/Http/Controllers/POS/ZReportController.php
- surface: 'Blade View: public-service-tracking'
  surface_type: blade_view
  path: resources/views/public-service-tracking.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - notes
  via: app/Http/Controllers/PublicServiceTrackingController.php
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  - JournalEntry
  access_types:
  - READS
  matched_fields:
  - amount
  - branch_id
  - created_by
  - date
  - description
  - entry_no
  - notes
  - reference_id
  lines:
  - 305
  - 372
- surface: 'Action/Service: ApproveCashAdvance'
  surface_type: action_service
  path: app/Actions/CashAdvance/ApproveCashAdvance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - EmployeeCashAdvance
  - JournalEntry
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - created_by
  - date
  - description
  - entry_no
  - name
  - notes
  lines:
  - 23
  - 31
  - 33
  - 43
  - 46
- surface: 'Action/Service: CreateCashAdvanceRequest'
  surface_type: action_service
  path: app/Actions/CashAdvance/CreateCashAdvanceRequest.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - EmployeeCashAdvance
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  lines:
  - 20
  - 22
  - 46
  - 47
- surface: 'Action/Service: SettleCashAdvanceEarly'
  surface_type: action_service
  path: app/Actions/CashAdvance/SettleCashAdvanceEarly.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - EmployeeCashAdvance
  - JournalEntry
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - created_by
  - date
  - description
  - entry_no
  - name
  - notes
  lines:
  - 24
  - 33
  - 35
  - 58
  - 61
- surface: 'Action/Service: CreateCashTransaction'
  surface_type: action_service
  path: app/Actions/CashManagement/CreateCashTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - destination_account_id
  - notes
  - source_account_id
  lines:
  - 12
  - 23
  - 32
  - 35
- surface: 'Action/Service: PostCashTransaction'
  surface_type: action_service
  path: app/Actions/CashManagement/PostCashTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  - JournalEntry
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - created_by
  - date
  - description
  - destination_account_id
  - entry_no
  - notes
  lines:
  - 15
  - 22
  - 33
  - 34
  - 54
- surface: 'Action/Service: UpdateCashTransaction'
  surface_type: action_service
  path: app/Actions/CashManagement/UpdateCashTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  - JournalEntry
  access_types:
  - READS
  matched_fields:
  - amount
  - branch_id
  - date
  - description
  - destination_account_id
  - notes
  - posted_at
  - posted_by
  lines:
  - 16
  - 25
  - 61
  - 64
  - 65
- surface: 'Action/Service: GetOwnerDashboardData'
  surface_type: action_service
  path: app/Actions/OwnerDashboard/GetOwnerDashboardData.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - amount
  - branch_id
  - opening_cash
  - status
  - user_id
  lines:
  - 135
  - 159
  - 180
- surface: 'Action/Service: ProcessPayrollPayment'
  surface_type: action_service
  path: app/Actions/Payroll/ProcessPayrollPayment.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - EmployeeCashAdvance
  - JournalEntry
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - created_by
  - date
  - description
  - entry_no
  - name
  - notes
  lines:
  - 42
  - 61
  - 65
  - 68
  - 71
new_screens: []
updated_at: '2026-12-08T01:25:41.458437+00:00'
---

# Fix Modal Dropdown & Tambah Edit/Delete di Kas Harian FO

## 1. Problem & Goal
1) Memperbaiki bug pada modal Kas Masuk & Kas Keluar di Kas Harian FO di mana memilih akun kategori pada searchable-select teleported menutup modal karena memicu @click.outside. 2) Menambahkan aksi Edit dan Delete transaksi kas harian di halaman Kas Harian FO lengkap dengan sinkronisasi jurnal & saldo sesi kasir.

## 2. User Flow & Actors
User membuka Kas Harian FO -> klik Kas Masuk/Keluar -> pilih akun kategori di dropdown searchable -> modal tetap terbuka sampai user klik Simpan. Pada tabel Riwayat Kas Harian, user dengan izin dapat klik Edit (buka modal edit) atau Hapus (buka modal konfirmasi hapus).

## 3. Data / Entity & Business Rules
- Semua mutasi edit & hapus wajib melalui UpdateCashTransaction dan DeleteCashTransaction dalam DB::transaction().
- Akun kontra harus ter-scope branch_id cabang aktif atau global (branch_id IS NULL) dengan is_header=false.
- Validasi saldo kas laci saat edit Kas Keluar/Setor Kas pada sesi aktif memperhitungkan nominal lama (expectedCash + oldAmount).
- Permission baru fo.daily_cash.edit dan fo.daily_cash.delete (tetap kompatibel dengan bo.cash_transactions.edit / delete).

## 4. Affected Pages / Impact Map
POSDailyCash (FO Kas Harian), komponen reusable <x-pos.modal> dan <x-pos.form.searchable-select>, serta Action UpdateCashTransaction & DeleteCashTransaction.

## 5. Edge Cases
- Dropdown teleported ke body sebelumnya memicu @click.outside pada <x-pos.modal>.
- Edit nominal transaksi keluar pada sesi aktif harus menambah kembali nominal lama sebelum mengecek kecukupan saldo laci.
- Mencegah edit/delete lintas cabang (404/403).

## 6. Acceptance Criteria & Test Plan
- [ ] Memilih akun kategori di modal Kas Masuk/Keluar/Edit tidak menutup modal.
- [ ] Pengguna berhak akses dapat mengedit transaksi Kas Masuk, Kas Keluar, dan Setor Kas di Kas Harian FO, dengan jurnal & expected_cash sesi ter-update otomatis.
- [ ] Pengguna berhak akses dapat menghapus transaksi kas harian di FO via modal konfirmasi, dengan jurnal terkait terhapus & expected_cash sesi terhitung ulang.
- [ ] Isolasi 2 cabang terjamin (transaksi & akun cabang lain tidak bisa diakses/diubah/dihapus).
- [ ] Seluruh Feature test POSDailyCashTest & CashTransactionActionsTest lulus.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-ACTION-PATTERN] Action Pattern untuk Seluruh Logika Bisnis: Isolasi seluruh logika bisnis ke Action Class di app/Actions/<Domain>/ dengan method execute() dan DB::transaction() untuk operasi multi-tabel. Jangan menumpuk logika bisnis di Livewire, Controller, atau Model.
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
