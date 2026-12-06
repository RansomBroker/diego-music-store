---
id: PRD-002-dropdown-multi-select-default-kategori-penjualan
task_id: TASK-002
title: Dropdown Multi-Select & Default Kategori Penjualan per Cabang di Laporan Penjualan
mode: existing
entities:
- SaleCategory
- Sale
- Branch
- Customer
- CommissionScheme
fields:
- branch_id
- show_in_sales_report_default
- is_default
- sale_category_id
- sale_category
keywords:
- Dropdown Multi-Select & Default Kategori Penjualan per Cabang di Laporan Penjualan
affected_pages:
- surface: 'Filament Page: MonthlyClosingPage'
  surface_type: filament_page
  path: app/Filament/Pages/Accounting/MonthlyClosingPage.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - JournalEntry
  - MonthlyClosing
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 173
  - 188
  - 189
  - 205
  - 250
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
  - Account
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 165
  - 174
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
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 169
  - 179
  - 186
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 105
  - 125
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 147
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseReturn
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 164
- surface: 'Filament Page: StockOpnameReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockOpnameReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 62
  - 158
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 144
- surface: 'Filament Page: StockOpnameReview'
  surface_type: filament_page
  path: app/Filament/Pages/StockOpnameReview.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockOpnamePeriod
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 49
  - 51
  - 52
  - 53
  - 172
- surface: 'Filament Resource: AccountResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/AccountResource.php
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
  lines:
  - 22
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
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
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 37
  - 71
  - 106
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
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 33
  - 49
  - 84
  - 95
  - 105
- surface: 'Filament Resource: AssetResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Assets/AssetResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Asset
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 28
  - 78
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
  lines:
  - 27
- surface: 'Filament Resource: CashTransactionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/CashTransactionResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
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
  lines:
  - 137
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
  lines:
  - 22
new_screens: []
updated_at: '2026-12-05T10:59:40.032644+00:00'
---

# Dropdown Multi-Select & Default Kategori Penjualan per Cabang di Laporan Penjualan

## 1. Problem & Goal
Saat ini ada dua keterbatasan pada Kategori Penjualan (`SaleCategory`) dan **Laporan ERP > Laporan Penjualan** (`PosReportsSales`):
1. `SaleCategory` masih bersifat global (belum dipisah per cabang/`branch_id`), padahal tiap cabang membutuhkan daftar kategori penjualan, prefix, dan pengaturan default yang berbeda.
2. Filter kategori di **Laporan ERP > Laporan Penjualan** belum berupa multiple-select dropdown dan belum memiliki mekanisme auto-select kategori default yang sering dipantau (mis. Store, Online, dll.), sehingga user harus memilih ulang filter secara manual setiap kali membuka laporan.

**Tujuan:** Menjadikan Kategori Penjualan independen per cabang, menambahkan switch **Tampilkan sebagai Default di Laporan Penjualan** pada setiap kategori, serta mengubah filter kategori di Laporan ERP > Laporan Penjualan menjadi **multiple-select dropdown** yang otomatis memilih kategori default cabang aktif.

## 2. User Flow & Actors
1. **Admin / Manager Cabang** membuka menu **Kategori Penjualan** di Front Office (`PosSaleCategories`):
   - Hanya melihat & mengelola kategori penjualan milik cabang aktif.
   - Menyalakan switch **Tampilkan sebagai Default di Laporan Penjualan** (`show_in_sales_report_default`) pada satu atau beberapa kategori (mis. "Store" dan "Marketplace").
2. **User / Kasir / Owner** membuka **Laporan ERP > Laporan Penjualan** (`PosReportsSales`):
   - Filter Kategori Penjualan tampil dalam bentuk **multiple-select dropdown** (bisa centang banyak kategori sekaligus).
   - Saat halaman pertama kali dibuka (atau saat berpindah cabang), kategori yang switch default-nya aktif pada cabang tersebut **otomatis sudah terpilih** di dropdown dan langsung memfilter data laporan.
   - User tetap bebas menambah/menghapus pilihan kategori di dropdown kapan saja, dan hasil export/print mengikuti pilihan aktif.

## 3. Data / Entity & Business Rules
1. **Skema `sale_categories` per Cabang + Switch Default Laporan:**
   - Tambahkan kolom `branch_id` (foreign key ke `branches.id`, indexed) pada `sale_categories` agar setiap cabang memiliki daftar kategori penjualan independen (termasuk prefix penomoran & default masing-masing).
   - Ubah unique constraint dari `unique(name)` menjadi `unique(branch_id, name)` sehingga cabang berbeda bisa sama-sama punya kategori bernama mis. "Store" atau "Online" dengan konfigurasi berbeda.
   - Tambahkan kolom boolean `show_in_sales_report_default` (default `false`) yang terpisah dari `is_default` (default kategori transaksi POS — maksimal 1 per cabang).
   - `show_in_sales_report_default` boleh aktif pada **lebih dari 1 kategori** dalam cabang yang sama.
2. **Migrasi Backfill Data Eksisting (Zero Data Loss):**
   - Saat migrasi berjalan, untuk kategori lama yang belum punya `branch_id`: assign ke cabang utama/pertama dan kloning kategori yang dibutuhkan ke cabang lain yang sudah memiliki transaksi/customer, lalu sinkronkan `sales.sale_category_id`, `customers.sale_category_id`, dan `commission_schemes` agar merujuk ke `sale_category_id` milik cabang masing-masing.
3. **Cache & Scope:**
   - Ubah cache key global `pos_sale_categories` menjadi per cabang: `pos_sale_categories_branch_{branch_id}`.
   - `Sale::booted()` saat mencocokkan nama `sale_category` ke `sale_category_id` wajib menambahkan filter `where('branch_id', $sale->branch_id)`.
4. **Filter Multiple-Select di Laporan Penjualan (`PosReportsSales`):**
   - Ubah properti filter kategori dari single string menjadi `array $selectedCategories = []` (berisi ID atau nama kategori cabang aktif).
   - Pada `mount()` dan saat `updatedBranchFilter()` dipanggil: muat kategori milik cabang aktif yang memiliki `show_in_sales_report_default = true`, lalu set otomatis ke `$selectedCategories`.
   - Jika tidak ada kategori yang menandai `show_in_sales_report_default = true`, biarkan `$selectedCategories = []` (artinya tampilkan semua kategori).
   - Query laporan memfilter `sales` menggunakan `whereIn('sale_category_id', ...)` (atau fallback `whereIn('sale_category', ...)` untuk transaksi historis tanpa `sale_category_id`).

## 4. Affected Pages / Impact Map
- **Master Kategori Penjualan & Actions:**
  - `app/Models/SaleCategory.php` (`branch_id`, `show_in_sales_report_default`, relasi `branch()`, scope `forBranch()`, cache per cabang)
  - `app/Actions/SaleCategory/CreateSaleCategory.php` & `UpdateSaleCategory.php`
  - `app/Livewire/PosSaleCategories.php` + view Blade (filter cabang aktif + inline switch/toggle `show_in_sales_report_default` di tabel & form untuk memilih kategori mana saja yang otomatis terpilih di dropdown laporan)
- **Laporan Penjualan FO & Export (Data ↔ Page Utama):**
  - `app/Livewire/PosReportsSales.php` + `resources/views/livewire/pos-reports/components/tab-sales.blade.php` (ubah filter kategori jadi multiple-select dropdown + auto-select kategori `show_in_sales_report_default = true` cabang aktif)
  - `app/Helpers/ReportHelper.php` (perbarui query/export/print laporan penjualan agar mendukung filter array multi-kategori `sale_category_id` / `sale_category`)
- **Konsumen Dropdown `SaleCategory` per Cabang (Data ↔ Page Terkait):**
  - `app/Livewire/POS.php`, `WithCustomerManagement.php`, `WithCartManagement.php`, `WithPaymentHandling.php`
  - `app/Livewire/PosCustomers.php` + `resources/views/livewire/pos-customers.blade.php`
  - `app/Filament/Resources/Customers/Schemas/CustomerForm.php` (dropdown `sale_category_id` scoped per cabang)
  - `app/Livewire/PosCommissions.php` + `resources/views/livewire/pos-commissions.blade.php`
  - `app/Livewire/OwnerDashboardWidgets.php` + `resources/views/livewire/owner-dashboard-widgets.blade.php`
  - `app/Models/Sale.php` (`booted()` fallback lookup `sale_category` → `sale_category_id` scoped ke `$sale->branch_id`)

## 5. Edge Cases
- **Semua kategori default dimatikan (`show_in_sales_report_default = false` semua):** Laporan Penjualan tidak boleh menampilkan tabel kosong secara default; harus fallback menampilkan semua kategori.
- **User menghapus semua pilihan di multiple-select dropdown secara manual:** Tampilkan semua kategori (atau tombol "Reset ke Default" / "Pilih Semua" yang jelas).
- **Filter "Semua Cabang" (untuk Owner / multi-branch user):** Opsi dropdown menggabungkan nama kategori unik lintas cabang yang diizinkan, dan auto-select kategori yang berstatus `show_in_sales_report_default = true` di cabang-cabang tersebut; filter query mencocokkan berdasarkan daftar ID atau nama kategori.
- **Cabang baru dibuat:** Perlu memastikan cabang baru dapat membuat kategori penjualannya sendiri (atau opsional mewarisi template default) tanpa bentrok unique constraint dengan cabang lain.
- **Komisi & Customer:** `PosCommissions` (`CommissionScheme`) dan `PosCustomers` (`Customer.sale_category_id`) harus hanya menampilkan opsi `SaleCategory` sesuai cabang yang relevan.
- **Interaksi dengan PRD #1 (Sensor Harga):** Filter multiple-select kategori di `PosReportsSales` harus bekerja mulus bersama logika sensor harga per tier (KPI hanya menjumlahkan transaksi non-tersensor dari kategori yang terpilih).

## 6. Acceptance Criteria & Test Plan
- [ ] Migrasi menambahkan `branch_id` (FK ke `branches`) dan `show_in_sales_report_default` (boolean, default `false`) pada tabel `sale_categories`, mengubah constraint unique dari `name` menjadi `(branch_id, name)`, serta melakukan backfill aman untuk cabang eksisting tanpa memutus relasi `sales`, `customers`, dan `commission_schemes`.
- [ ] Halaman **Kategori Penjualan FO** (`PosSaleCategories`) hanya menampilkan dan mengelola kategori milik cabang aktif, menyediakan switch/toggle **Tampilkan sebagai Default di Laporan Penjualan** (`show_in_sales_report_default`) di tabel & form create/edit, serta tidak membatasi hanya 1 kategori (bisa banyak kategori aktif sekaligus).
- [ ] Cache kategori penjualan (`pos_sale_categories`) dipisah per cabang (`pos_sale_categories_branch_{branch_id}`) dan otomatis di-invalidate saat create/update/delete.
- [ ] Seluruh konsumen `SaleCategory` di FO (`POS`, `WithCustomerManagement`, `WithCartManagement`, `WithPaymentHandling`, `PosCustomers`, `PosCommissions`, `OwnerDashboardWidgets`, `Sale::booted`) sudah memfilter berdasarkan `branch_id` terkait.
- [ ] Halaman **Laporan ERP > Laporan Penjualan** (`PosReportsSales`) mengubah filter kategori penjualan menjadi **multiple-select dropdown** (mendukung pilih banyak, hapus chip/centang, dan opsi "Semua" / reset).
- [ ] Saat membuka Laporan Penjualan (atau saat ganti cabang), kategori dengan `show_in_sales_report_default = true` pada cabang tersebut otomatis terpilih di multiple-select dropdown dan langsung memfilter KPI + tabel transaksi; jika tidak ada yang aktif default, laporan menampilkan semua kategori.
- [ ] Export / Print Laporan Penjualan mengikuti filter multi-kategori yang sedang terpilih.
- [ ] Unit & Feature test lulus untuk isolasi `SaleCategory` per cabang, toggle `show_in_sales_report_default`, pre-selection default di `PosReportsSales`, dan filter multi-kategori.
