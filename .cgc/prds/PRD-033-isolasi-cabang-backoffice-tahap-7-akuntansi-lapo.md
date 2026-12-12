---
id: PRD-033-isolasi-cabang-backoffice-tahap-7-akuntansi-lapo
task_id: TASK-033
title: 'Isolasi Cabang Backoffice Tahap 7: Akuntansi & Laporan Keuangan (COA, Jurnal,
  Jurnal Terjadwal, Aset, Kas & 8 Laporan Keuangan)'
mode: existing
entities:
- Account
- JournalEntry
- JournalItem
- ScheduledJournalEntry
- CashTransaction
- Asset
- AssetDisposal
- MonthlyClosing
- Branch
fields:
- branch_id
- entry_no
- transaction_no
- asset_code
- disposal_number
- account_id
- asset_id
keywords:
- 'Isolasi Cabang Backoffice Tahap 7: Akuntansi & Laporan Keuangan (COA, Jurnal, Jurnal
  Terjadwal, Aset, Kas & 8 Laporan Keuangan)'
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
  - JournalItem
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 64
  - 65
  - 103
  - 107
  - 298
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
- surface: 'Filament Page: MonthlyClosingPage'
  surface_type: filament_page
  path: app/Filament/Pages/Accounting/MonthlyClosingPage.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - JournalItem
  - MonthlyClosing
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - entry_no
  lines:
  - 173
  - 189
  - 205
  - 250
  - 288
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - JournalItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - credit
  - debit
  - entry_no
  lines:
  - 165
  - 174
  - 180
  - 181
- surface: 'Filament Page: GeneralLedger'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/GeneralLedger.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 115
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - JournalItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - credit
  - debit
  - entry_no
  lines:
  - 169
  - 179
  - 185
  - 186
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 67
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 37
  - 71
  - 73
  - 106
  - 108
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Asset
  - AssetDisposal
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - asset_code
  - asset_id
  - branch_id
  - disposal_number
  lines:
  - 33
  - 49
  - 84
  - 95
  - 210
- surface: 'Filament Resource: AssetResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Assets/AssetResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Asset
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - asset_code
  - branch_id
  lines:
  - 28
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
  - branch_id
  - transaction_no
  lines:
  - 136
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
  - account_id
  - branch_id
  - entry_no
  lines:
  - 29
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 47
  - 75
  - 80
  - 109
  - 150
- surface: 'Filament Resource: SupplierPaymentForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SupplierPayments/Schemas/SupplierPaymentForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 344
  - 346
  - 379
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 223
  - 240
  - 351
  - 531
  - 572
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 507
  - 591
  - 675
  - 685
  - 689
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - CustomerDeposit
  - PaymentMethod
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 65
  - 105
  - 315
  - 325
  - 355
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - branch_id
  - entry_no
  lines:
  - 64
  - 116
  - 137
  - 237
  - 250
new_screens: []
updated_at: '2026-12-11T09:53:28.327830+00:00'
---

# Isolasi Cabang Backoffice Tahap 7: Akuntansi & Laporan Keuangan (COA, Jurnal, Jurnal Terjadwal, Aset, Kas & 8 Laporan Keuangan)

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada grup menu **Backoffice > Akuntansi** dan **Backoffice > Laporan Keuangan**:
1. **Widget `JournalEntryStats` (CRITICAL):** Menjumlahkan jumlah jurnal draft/posted & total nominal debit seluruh cabang pada halaman Daftar Jurnal Umum.
2. **`JournalReport` & `VendorLedger` (CRITICAL):** `JournalReport` memakai dropdown semua cabang bebas + `account_id` semua cabang; `VendorLedger` mengizinkan user 1 cabang mengosongkan filter (`null`) untuk bypass konsolidasi semua cabang.
3. **`ScheduledJournalEntryForm` (HIGH):** Dropdown `branch_id` bebas & dropdown `account_id` melist akun COA **semua cabang**.
4. **`JournalEntryForm` & `JournalEntriesTable` (HIGH):** Dropdown `branch_id` bebas, `entry_no` unique global, dan filter tabel `account_id` melist COA semua cabang.
5. **`AssetResource` & `AssetDisposals` (HIGH):** Dropdown `branch_id` bebas di `AssetResource` dan kurang validasi server-side `branch_id` saat pelepasan aset.
6. **Composite Unique & `BelongsToBranch`:** 4 tabel akuntansi masih memakai unique global nomor dokumen, dan model akuntansi belum dilindungi `BelongsToBranch`.

## 2. User Flow & Actors
1. User membuka **Jurnal Umum** di Cabang A → kartu statistik (`JournalEntryStats`), tabel jurnal, filter akun COA, dan form jurnal hanya menampilkan & memproses data Cabang A.
2. User membuka **Jurnal Terjadwal** atau **Aset / Pelepasan Aset** → cabang terkunci ke Cabang A dan seluruh akun COA / aset hanya berasal dari Cabang A.
3. User 1 cabang membuka **Laporan Jurnal** atau **Buku Besar Hutang (Vendor Ledger)** → terkunci pada Cabang A tanpa bisa bypass ke konsolidasi semua cabang; Owner tetap dapat melihat konsolidasi seluruh cabang.

## 3. Data / Entity & Business Rules
1. **`JournalEntryStats.php` (L15–21):** Tambahkan `->where('branch_id', BranchHelper::getActiveBranchId())` pada ketiga stat (draft count, posted count, total debit via `whereHas('journalEntry', fn ($q) => $q->where('status', 'posted')->where('branch_id', $activeBranchId))`).
2. **`JournalReport.php` (L103–152) & `VendorLedger.php` (L102–135):** Gunakan `BranchHelper::getAllowedBranchesQuery()`, `required(fn () => !BranchHelper::canAccessAllBranches())`, clamp `$branchId` untuk user non-global, dan pada `JournalReport` filter `account_id` sesuai `$branchId` (jika konsolidasi oleh Owner, tampilkan nama cabang pada label atau gunakan akun kanonik per kode).
3. **`ScheduledJournalEntryForm.php` (L82–116) & `JournalEntryForm.php` (L31–45) & `AssetResource.php` (L76–80):** Kunci `branch_id` ke cabang aktif; pada `ScheduledJournalEntryForm` filter `account_id` dengan `where('branch_id', BranchHelper::getActiveBranchId())->where('is_header', false)`; pada `JournalEntryForm` ubah `entry_no` unique ke per `branch_id`.
4. **`JournalEntriesTable.php` (L78–83):** Filter `SelectFilter::make('account_id')` dengan `modifyQueryUsing: fn ($q) => $q->where('branch_id', BranchHelper::getActiveBranchId())`.
5. **`AssetDisposals`:** Validasi server-side `Asset::where('branch_id', BranchHelper::getActiveBranchId())->findOrFail(...)` di `ListAssetDisposals.php:20` & `CreateAssetDisposal.php:16`.
6. **Kompatibilitas `BelongsToBranch` pada `Account` & `JournalEntry`:** Karena `Account` dan `JournalEntry` dipakai oleh konsolidasi Owner, `ProvisionBranchCoaAccounts`, `EnsureBranchCoaAccounts`, dan jurnal mutasi/transfer antar cabang, wajib audit & tambahkan `withoutBranchScope()` pada seluruh titik konsolidasi/inter-branch yang sah (dan pastikan `ScheduledJournalEntry` cron/console berjalan lancar berkat console bypass di `BranchScope`).

## 4. Affected Pages / Impact Map
Seluruh Resource, Widget & Page di grup menu **Backoffice > Akuntansi** dan **Backoffice > Laporan Keuangan**:
1. `app/Filament/Resources/JournalEntries/` (`JournalEntryForm`, `JournalEntriesTable`, `Widgets/JournalEntryStats.php`)
2. `app/Filament/Resources/ScheduledJournalEntries/` (`ScheduledJournalEntryForm`, `ScheduledJournalEntriesTable`)
3. `app/Filament/Resources/Assets/AssetResource.php` & `AssetDisposals/` (`ListAssetDisposals`, `CreateAssetDisposal`)
4. `app/Filament/Resources/Accounts/` & `CashTransactions/` & `Pages/Accounting/MonthlyClosingPage.php` (verifikasi + pasang `BelongsToBranch`)
5. `app/Filament/Pages/Reports/JournalReport.php` & `VendorLedger.php` (CRITICAL fix)
6. `app/Filament/Pages/Reports/BalanceSheet.php`, `IncomeStatement.php`, `TrialBalance.php`, `GeneralLedger.php`, `CashBookReport.php`, `BankLedger.php` (sudah bersih — verifikasi kompatibilitas `withoutBranchScope()` saat Owner pilih konsolidasi "Semua Cabang").

## 5. Edge Cases
- **Owner Konsolidasi Laporan Keuangan:** `BalanceSheet`, `IncomeStatement`, `TrialBalance`, `GeneralLedger`, `CashBookReport`, `BankLedger`, `JournalReport`, `VendorLedger` saat Owner memilih "Semua Cabang" wajib tetap menampilkan angka konsolidasi akurat (pakai `withoutBranchScope()` di `FinancialReportHelper` / query konsolidasi).
- **Transfer Antar Cabang & Provisioning COA:** `EnsureBranchCoaAccounts` dan `CompleteStockTransfer` menyentuh akun/jurnal 2 cabang sekaligus — wajib gunakan `Account::withoutBranchScope()` / `JournalEntry::withoutBranchScope()` saat menyentuh cabang lawan.
- **Cron `ScheduledJournalEntry`:** Berjalan di CLI (`app()->runningInConsole() === true`), sehingga `BranchScope` otomatis bypass dan cron tetap memproses jurnal terjadwal tiap cabang sesuai `$scheduled->branch_id`.

## 6. Acceptance Criteria & Test Plan
- [ ] **Widget `JournalEntryStats` (CRITICAL):** Scope count draft/posted & sum debit pada `JournalEntryStats` ke `BranchHelper::getActiveBranchId()`.
- [ ] **Laporan Jurnal (`JournalReport`) & Buku Besar Hutang (`VendorLedger`) (CRITICAL):** Scope dropdown `branch_id` ke `BranchHelper::getAllowedBranchesQuery()`, kunci `required` & clamp non-global user ke cabang aktif (tanpa bypass konsolidasi `null`), serta scope dropdown `account_id` di `JournalReport` ke cabang terpilih/aktif.
- [ ] **Jurnal Terjadwal (`ScheduledJournalEntryForm` & `ScheduledJournalEntriesTable`) (HIGH):** Kunci `branch_id` ke cabang aktif, scope dropdown `account_id` (L105–116) ketat ke COA cabang aktif (`where('branch_id', $activeBranchId)`), dan hapus/scope filter `branch_id` di tabel.
- [ ] **Jurnal Umum (`JournalEntryForm` & `JournalEntriesTable`) (HIGH):** Kunci `branch_id` di `JournalEntryForm` ke cabang aktif, ubah validasi `entry_no` menjadi `unique` per `branch_id`, dan scope `SelectFilter::make('account_id')` di `JournalEntriesTable` ke COA cabang aktif.
- [ ] **Aset & Pelepasan Aset (`AssetResource`, `ListAssetDisposals`, `CreateAssetDisposal`) (HIGH):** Kunci `branch_id` di `AssetResource` ke cabang aktif dan tambahkan verifikasi server-side `Asset::where('branch_id', $activeBranchId)->findOrFail($data['asset_id'])` saat pelepasan aset.
- [ ] **Composite Unique Constraint per Cabang:** Ubah unique global menjadi composite `(branch_id, ...)` untuk `journal_entries.entry_no`, `cash_transactions.transaction_no`, `assets.asset_code`, dan `asset_disposals.disposal_number`.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada `Account`, `JournalEntry`, `ScheduledJournalEntry`, `CashTransaction`, `Asset`, `AssetDisposal`, dan `MonthlyClosing` — sambil memastikan laporan konsolidasi Owner (`BalanceSheet`, `IncomeStatement`, `TrialBalance`, `GeneralLedger`, `CashBookReport`, `BankLedger`), `ProvisionBranchCoaAccounts`, `EnsureBranchCoaAccounts`, dan transfer antar cabang memakai `withoutBranchScope()` saat akses lintas cabang yang sah.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk `JournalEntryStats`, `JournalReport`, `VendorLedger`, `ScheduledJournalEntryForm`, `JournalEntryForm`, `AssetDisposal`, serta regresi laporan keuangan konsolidasi Owner vs single-branch.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
