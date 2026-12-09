---
id: PRD-022-laporan-erp-laporan-penjualan-default-harian-fil
task_id: TASK-022
title: 'Laporan ERP > Laporan Penjualan: Default Harian, Filter Sort Terbaru/Lama,
  Info Jam, Semua Data, Grand Total & Border Bold per Invoice'
mode: existing
entities:
- Sale
- SaleItem
- SaleCategory
- Customer
- Branch
- ProductVariant
fields:
- invoice_date
- created_at
- invoice_number
- grand_total
- branch_id
- sale_category
keywords:
- 'Laporan ERP > Laporan Penjualan: Default Harian, Filter Sort Terbaru/Lama, Info
  Jam, Semua Data, Grand Total & Border Bold per Invoice'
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
  - grand_total
  - invoice_number
  lines:
  - 67
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - SalesInvoice
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - invoice_date
  - invoice_number
  - name
  - price
  - sku
  lines:
  - 29
  - 46
  - 55
  - 170
  - 187
- surface: 'Filament Resource: SalesQuotationsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Tables/SalesQuotationsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  lines:
  - 39
  - 79
  - 85
  - 94
  - 98
- surface: 'Filament Page: ListSalesReturns'
  surface_type: filament_page
  path: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 34
  - 66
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
  - grand_total
  - invoice_number
  lines:
  - 276
  - 278
  - 311
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductVariant
  - Sale
  - SaleCategory
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - grand_total
  - invoice_date
  - invoice_number
  - name
  - phone
  lines:
  - 38
  - 49
  - 174
  - 208
  - 286
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - grand_total
  lines:
  - 504
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  - name
  lines:
  - 33
  - 37
  - 43
  - 181
  - 209
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductBranchStock
  - ProductVariant
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - grand_total
  - hpp
  - name
  lines:
  - 75
  - 85
  - 86
  - 101
  - 119
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - grand_total
  - invoice_date
  - invoice_number
  - name
  lines:
  - 164
  - 291
  - 330
  - 385
  - 422
- surface: 'Livewire: PosReports'
  surface_type: livewire_component
  path: app/Livewire/PosReports.php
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
  - sale_category
  lines:
  - 76
  - 91
  - 231
  - 240
- surface: 'Livewire: PosReportsArAging'
  surface_type: livewire_component
  path: app/Livewire/PosReportsArAging.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_date
  lines:
  - 53
  - 73
  - 93
  - 192
- surface: 'Livewire: PosReportsSales'
  surface_type: livewire_component
  path: app/Livewire/PosReportsSales.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  - sale_category
  lines:
  - 112
  - 127
  - 271
  - 276
  - 280
- surface: 'Livewire: PosSaleCategories'
  surface_type: livewire_component
  path: app/Livewire/PosSaleCategories.php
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
  - sale_category
  lines:
  - 91
  - 148
  - 167
  - 185
  - 203
- surface: 'Livewire: PosSalesQuotations'
  surface_type: livewire_component
  path: app/Livewire/PosSalesQuotations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductVariant
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - grand_total
  - name
  - phone
  - price
  - sku
  lines:
  - 113
  - 124
  - 197
  - 232
  - 329
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - grand_total
  - invoice_date
  - invoice_number
  - name
  lines:
  - 147
  - 243
  - 346
  - 377
new_screens: []
updated_at: '2026-12-09T00:11:22.095219+00:00'
---

# Laporan ERP > Laporan Penjualan: Default Harian, Filter Sort Terbaru/Lama, Info Jam, Semua Data, Grand Total & Border Bold per Invoice

## 1. Problem & Goal
Menyelaraskan **Laporan ERP > Laporan Penjualan** (`PosReportsSales`) dengan feedback Sheet1 No 41 & No 63: mengubah default periode menjadi per hari, menambahkan filter urutan transaksi (Terbaru di Bawah / Terbaru di Atas), menampilkan info jam di dekat tanggal, langsung menampilkan semua data tanpa terpotong pagination, menambahkan kolom Grand Total per invoice, serta mempertegas garis pembatas (bold border) antar invoice.

## 2. User Flow & Actors
1. User membuka menu **Laporan ERP > Laporan Penjualan** (`/pos/reports/sales`).
2. Halaman otomatis memuat data penjualan **hari ini** (`Dari Tanggal = Sampai Tanggal = hari ini`), langsung menampilkan **semua data** transaksi hari ini, dengan urutan default **Terlama → Terbaru** (transaksi terbaru di baris paling bawah).
3. Di setiap invoice pada tabel Detail Transaksi, user melihat **tanggal + jam** transaksi, **Grand Total** invoice, dan **pembatas tabel bold** yang memisahkan tiap invoice dengan jelas.
4. User dapat mengganti dropdown **Urutan Transaksi** antara `Terlama → Terbaru (Terbaru di Bawah)` dan `Terbaru → Terlama (Terbaru di Atas)`, mengubah rentang tanggal, maupun mencetak laporan dengan tampilan yang konsisten.

## 3. Data / Entity & Business Rules
- `PosReportsSales::$dateFrom` dan `$dateTo` default ke `Carbon::today()->format('Y-m-d')` pada `mount()` dan `resetFilters()`.
- Tambah properti `public string $sortOrder = 'oldest';` (`'oldest'` = `ASC` / transaksi terbaru paling bawah; `'newest'` = `DESC` / transaksi terbaru paling atas) yang diteruskan ke `$filters['sortOrder']` pada `ReportHelper::getDailySalesDetailReport()`, `getDailySalesPerNotaReport()`, dan `getSalesReport()`.
- Sorting pada query `Sale` wajib memakai kombinasi `invoice_date`, `created_at`, dan `id` agar urutan transaksi di hari yang sama akurat hingga ke jam/menit/detik.
- Payload setiap item detail & per_nota menyertakan `invoice_time` (format `H:i` dari `created_at` sesuai timezone aplikasi) dan `grand_total` invoice (sudah menghormati `PriceCensorHelper::isSaleCensored()`).
- Default `public int $perPage = 0;` (tampilkan semua data langsung) dan opsi dropdown footer mencakup `Semua (0)`, `15`, `25`, `50`, `100`.
- Isolasi cabang: seluruh query `Sale`, `SaleCategory`, `Customer`, `User`, dan summary KPI wajib tetap ter-scope ke `selectedBranchId` / `allowedBranchIds`.

## 4. Affected Pages / Impact Map
`app/Livewire/PosReportsSales.php`, `app/Helpers/ReportHelper.php`, `resources/views/livewire/pos-reports-sales/components/filter-card.blade.php`, `resources/views/livewire/pos-reports-sales/components/sales-table.blade.php`, `resources/views/livewire/pos-reports-sales/components/print-template.blade.php`, dan test terkait (`tests/Feature/SaleCategoryBranchIsolationAndReportFilterTest.php` / `tests/Feature/PosReportsTest.php`).

## 5. Edge Cases
- Invoice dengan banyak item (multi-item) -> kolom `Grand Total` & header invoice di-merge dengan `rowspan` yang tepat, serta garis batas tebal (`border-t-2` / `border-b-2`) hanya muncul di batas antar invoice (bukan di antara item dalam invoice yang sama).
- Transaksi bertier tersensor (`PriceCensorHelper`) -> kolom `Grand Total` menampilkan `****` dan tetap dikecualikan dari KPI agregat.
- Rentang tanggal dengan 0 transaksi -> tampil empty state rapi dengan `colspan` yang sudah disesuaikan dengan penambahan kolom `Grand Total`.
- Mode cetak (`window.print()` / `print-template.blade.php`) -> mengikuti urutan `sortOrder` aktif, menampilkan jam di dekat tanggal, Grand Total per invoice, dan border tegas antar invoice.

## 6. Acceptance Criteria & Test Plan
- [ ] Pada **Laporan ERP > Laporan Penjualan** (`PosReportsSales`), default filter tanggal (`dateFrom` & `dateTo`) saat halaman dibuka (`mount()`) maupun setelah `resetFilters()` adalah **hari ini** (per hari), bukan awal bulan berjalan.
- [ ] Tersedia filter dropdown **Urutan Transaksi** (`sortOrder`) di `filter-card.blade.php` dengan 2 pilihan: **Terlama → Terbaru (Terbaru di Bawah)** (`oldest`, default sesuai permintaan No 63) dan **Terbaru → Terlama (Terbaru di Atas)** (`newest`), yang mengurutkan transaksi berdasarkan tanggal & jam (`invoice_date`, `created_at`, `id`) pada mode `detail`, `per_nota`, dan tampilan cetak (`print-template.blade.php`).
- [ ] Informasi **jam transaksi** (`H:i`, mis. `14:35`) tampil jelas di dekat tanggal pada tabel mode `detail`, `per_nota`, dan `print-template.blade.php`.
- [ ] Default `perPage` pada `PosReportsSales` diatur agar **langsung menampilkan semua data** (`0` = Semua) tanpa terpotong 15 baris, tetap menyediakan opsi ubah batas baris jika diperlukan, dan tidak memutus grup `rowspan` item dalam 1 invoice.
- [ ] Pada tabel mode `detail` (`sales-table.blade.php` & `print-template.blade.php`), tampil kolom **Grand Total** per invoice (rowspan per invoice, menghormati sensor harga `PriceCensorHelper`) serta **pembatas tabel/kolom antar invoice yang tegas (bold border)** sehingga batas setiap transaksi mudah dibaca.
- [ ] Isolasi cabang & filter default `SaleCategory` per cabang tetap terjaga ketat; Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi default tanggal hari ini, sort `oldest` vs `newest`, tampilan jam, tampil semua data, grand total per invoice, sensor harga, dan isolasi cabang lulus 100%.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
