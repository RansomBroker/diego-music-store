---
id: PRD-027-isolasi-cabang-backoffice-tahap-1-dashboard-back
task_id: TASK-027
title: 'Isolasi Cabang Backoffice Tahap 1: Dashboard Backoffice, Fondasi BranchScope
  & OTP POS per Cabang'
mode: existing
entities:
- PosActionOtp
- PosActionOtpLog
- FocusProductRecommendation
- Account
- JournalEntry
- JournalItem
- Branch
fields:
- branch_id
- code
- revoked_at
- expires_at
- status
keywords:
- 'Isolasi Cabang Backoffice Tahap 1: Dashboard Backoffice, Fondasi BranchScope &
  OTP POS per Cabang'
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
  - code
  - journal_entry_id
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
  - code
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
  - code
  - credit
  - debit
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
  - branch_id
  - code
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
  - code
  - credit
  - debit
  lines:
  - 169
  - 179
  - 185
  - 186
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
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
  - code
  lines:
  - 125
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - AccountClassification
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  - name
  lines:
  - 42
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
  - code
  - credit
  - debit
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
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 49
- surface: 'Filament Resource: BranchForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Schemas/BranchForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - code
  lines:
  - 172
  - 180
  - 188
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
  - code
  - status
  lines:
  - 136
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 97
  - 594
  - 609
  - 624
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 326
  - 375
  - 393
  - 410
  - 429
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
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
  - code
  lines:
  - 109
- surface: 'Filament Resource: PurchaseReturnsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - code
  lines:
  - 181
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 428
  - 478
  - 496
  - 521
  - 541
- surface: 'Filament Resource: UnitForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Units/Schemas/UnitForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - code
  lines:
  - 24
  - 29
  - 33
  - 35
- surface: 'Filament Widget: PosActionOtpWidget'
  surface_type: filament_widget
  path: app/Filament/Widgets/PosActionOtpWidget.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PosActionOtp
  - PosActionOtpLog
  access_types:
  - READS
  matched_fields:
  - branch_id
  - code
  - expires_at
  lines:
  - 62
  - 70
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 223
  - 240
  - 351
  - 802
new_screens: []
updated_at: '2026-12-11T09:42:09.908518+00:00'
---

# Isolasi Cabang Backoffice Tahap 1: Dashboard Backoffice, Fondasi BranchScope & OTP POS per Cabang

## 1. Problem & Goal
Memulai perbaikan kebocoran data antar cabang secara bertahap dari halaman pertama Backoffice, yaitu **Dashboard Backoffice**, sekaligus membangun fondasi Global Scope (`BranchScope` + trait `BelongsToBranch`) yang aman untuk dipasang bertahap ke modul-modul berikutnya.

**Temuan Kebocoran di Dashboard Backoffice:**
1. **`PosActionOtpWidget` & `PosActionOtp` (CRITICAL):** Tabel `pos_action_otps` belum memiliki `branch_id`. Saat admin Cabang A me-refresh OTP di Dashboard, `GeneratePosActionOtp` mencabut OTP aktif milik semua cabang, dan `VerifyPosActionOtp` menerima kode OTP Cabang A untuk edit/hapus transaksi POS di Cabang B.
2. **`FocusProductRecommendationWidget` → `ManageRecommendations` (CRITICAL):** Widget di Dashboard sudah memfilter cabang aktif, namun link langsung "Lihat Semua Rekomendasi" mengarah ke `ManageRecommendations` yang belum ter-scope `branch_id` (bisa melihat & accept/dismiss rekomendasi cabang lain).
3. **Belum Ada Fondasi `BranchScope`:** Seluruh isolasi masih mengandalkan filter manual di setiap query. PRD ini memasang fondasi `BranchScope` + `BelongsToBranch` dan menerapkannya pertama kali pada model-model Dashboard (`PosActionOtp`, `PosActionOtpLog`, `FocusProductRecommendation`).
4. **Verifikasi Ketat `FinancialComparisonChartWidget`:** Memastikan komparasi saldo COA di Dashboard Backoffice terverifikasi ketat antara Cabang A vs Cabang B via automated test.

## 2. User Flow & Actors
1. User (Owner/Admin/Manager) masuk ke `/backoffice` (Dashboard Backoffice) pada Cabang A.
2. Widget **OTP Otorisasi POS** menampilkan kode 6 digit khusus Cabang A beserta 10 log penggunaan OTP khusus Cabang A.
3. Saat tombol Refresh OTP ditekan di Cabang A, hanya OTP Cabang A yang diperbarui; OTP aktif Cabang B tetap valid.
4. Saat kasir Cabang B memasukkan kode OTP Cabang A di POS, sistem menolaknya.
5. Widget **Rekomendasi Focus Product** menampilkan maksimal 5 rekomendasi pending milik Cabang A, dan saat klik "Lihat Semua", halaman `ManageRecommendations` tetap hanya menampilkan & mengizinkan aksi pada rekomendasi Cabang A.
6. Widget **Komparasi Keuangan (COA)** menampilkan grafik & rasio saldo COA khusus Cabang A; saat pindah cabang ke Cabang B di topbar, seluruh widget otomatis menampilkan data Cabang B secara terisolasi.

## 3. Data / Entity & Business Rules
1. **Fondasi Global Scope (`BranchScope` & `BelongsToBranch`):**
   - Buat `app/Models/Scopes/BranchScope.php` (implement `Illuminate\Database\Eloquent\Scope`) yang menerapkan `where($model->qualifyColumn('branch_id'), BranchHelper::getActiveBranchId())`.
   - Wajib bypass otomatis jika `app()->runningInConsole() || !Auth::check()`.
   - Buat trait `app/Models/Concerns/BelongsToBranch.php` dengan `bootBelongsToBranch()` (register `BranchScope` + auto-fill `branch_id` saat `creating` jika kosong), scope `forBranch(int $branchId)`, dan helper `withoutBranchScope()`.
   - Pasang `use BelongsToBranch;` secara bertahap dimulai dari model Dashboard: `PosActionOtp`, `PosActionOtpLog`, dan `FocusProductRecommendation`.
2. **Isolasi `PosActionOtp` per Cabang:**
   - Tambah kolom `branch_id` (`foreignId()->nullable()->constrained('branches')->cascadeOnDelete()`, index komposit `(branch_id, revoked_at, expires_at)`) pada tabel `pos_action_otps`.
   - Backfill aman: record lama diisi `branch_id` dari `pos_action_otp_logs` terkait (jika ada), atau fallback ke cabang aktif pertama agar zero data loss.
   - `GeneratePosActionOtp::execute(?User $actor = null, bool $forceRefresh = false, ?int $branchId = null)`: resolve `$branchId ?? BranchHelper::getActiveBranchId()`, hanya cek & revoke OTP pada `branch_id` tersebut, dan simpan `branch_id` saat create.
   - `VerifyPosActionOtp::execute(string $code, string $action, Sale $sale, ?User $actor = null)`: wajib memfilter `PosActionOtp` dengan `where('branch_id', $sale->branch_id)` (pakai `forBranch((int) $sale->branch_id)` agar konsisten dengan cabang transaksi `Sale`).
3. **Widget Dashboard Lainnya:**
   - `FocusProductRecommendationWidget`: pastikan `count()` memakai `(clone $query)->count()` sebelum `take(5)->get()`, ter-scope ke `$activeBranchId`.
   - `ManageRecommendations`: scope query tabel & aksi `accept`/`dismiss`/`accept_bulk` ke `BranchHelper::getActiveBranchId()` (karena menjadi target klik langsung dari widget Dashboard).
   - `FinancialComparisonChartWidget`: pertahankan isolasi `$activeBranchId` pada `CalculateCoaComparisonBalances` dan `resolveConsolidatedAccounts`, dan verifikasi via test 2 cabang.

## 4. Affected Pages / Impact Map
Fokus PRD 1 adalah seluruh permukaan Dashboard Backoffice (`/backoffice`):
1. `app/Filament/Pages/Dashboard.php` & `resources/views/filament/components/branch-switcher-topbar.blade.php`
2. `app/Filament/Widgets/PosActionOtpWidget.php` (+ `GeneratePosActionOtp`, `VerifyPosActionOtp`, model `PosActionOtp`, `PosActionOtpLog`)
3. `app/Filament/Widgets/FocusProductRecommendationWidget.php` (+ halaman tujuan klik langsung `app/Filament/Resources/FocusProductResource/Pages/ManageRecommendations.php`)
4. `app/Filament/Widgets/FinancialComparisonChartWidget.php` (+ `CalculateCoaComparisonBalances`)
5. `app/Filament/Widgets/CustomAccountWidget.php`
6. Fondasi baru: `app/Models/Scopes/BranchScope.php` & `app/Models/Concerns/BelongsToBranch.php`

## 5. Edge Cases
- **Console / Seeder / Queue / Guest:** `BranchScope` tidak boleh memanggil `BranchHelper::getActiveBranchId()` (yang melakukan `abort(403)`) saat berjalan di CLI, queue worker, atau request tanpa login.
- **Pindah Cabang di Topbar Backoffice:** Ketika Owner/Admin berpindah dari Cabang A ke Cabang B via `branch-switcher-topbar`, `PosActionOtpWidget` harus langsung menampilkan/membuat OTP milik Cabang B tanpa mencabut OTP aktif Cabang A.
- **Cross-Branch OTP Replay:** Kasir Cabang B mencoba memasukkan kode OTP 6 digit yang sedang aktif di Cabang A -> `VerifyPosActionOtp` wajib menolak dengan pesan invalid/kedaluwarsa.
- **Data Legacy `pos_action_otps`:** Migrasi backfill harus tetap aman dijalankan di DB yang sudah berisi data OTP lama maupun DB kosong saat testing.

## 6. Acceptance Criteria & Test Plan
- [ ] Fondasi `app/Models/Scopes/BranchScope.php` dan `app/Models/Concerns/BelongsToBranch.php` tersedia, aman bypass saat console/queue/guest, dan mendukung `withoutBranchScope()` serta `forBranch($branchId)`.
- [ ] Migrasi menambahkan `branch_id` (FK ke `branches`) ke tabel `pos_action_otps` beserta backfill aman untuk record eksisting tanpa data loss.
- [ ] `PosActionOtp`, `PosActionOtpLog`, dan `FocusProductRecommendation` menggunakan trait `BelongsToBranch`.
- [ ] `GeneratePosActionOtp` hanya me-revoke dan membuat OTP untuk `branch_id` cabang aktif (refresh OTP di Cabang A tidak mencabut OTP aktif Cabang B).
- [ ] `VerifyPosActionOtp` menolak kode OTP milik Cabang A saat dipakai untuk edit/hapus transaksi POS Cabang B.
- [ ] `PosActionOtpWidget` menampilkan kode OTP & riwayat log (`PosActionOtpLog`) khusus cabang aktif, dan auto-selaras saat pindah cabang di topbar Backoffice.
- [ ] `FocusProductRecommendationWidget` memakai query terisolasi cabang aktif (tanpa reuse mutasi `$query` antara `take(5)` dan `count()`), dan halaman tujuan klik-langsungnya (`ManageRecommendations`) juga terisolasi per cabang aktif.
- [ ] `FinancialComparisonChartWidget` terverifikasi hanya menghitung saldo COA & jurnal cabang aktif (Cabang A vs Cabang B tidak saling bercampur).
- [ ] Feature Test 2 cabang (`Cabang A` vs `Cabang B`) lulus untuk `BranchScope`, `GeneratePosActionOtp`, `VerifyPosActionOtp`, `PosActionOtpWidget`, `FocusProductRecommendationWidget`, dan `FinancialComparisonChartWidget`.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
