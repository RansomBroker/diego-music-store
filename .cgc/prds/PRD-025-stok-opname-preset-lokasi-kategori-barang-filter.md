---
id: PRD-025-stok-opname-preset-lokasi-kategori-barang-filter
task_id: TASK-025
title: 'Stok Opname: Preset Lokasi & Kategori Barang, Filter Produk Karyawan per Kategori,
  & Export PDF/Excel Penugasan'
mode: existing
entities:
- StockOpnamePreset
- StockOpnamePeriod
- StockOpnameAssignment
- StockOpname
- Product
- ProductVariant
- ProductBranchStock
- Branch
fields:
- categories
- branch_id
- category
- stock_opname_preset_id
- assigned_user_id
keywords:
- 'Stok Opname: Preset Lokasi & Kategori Barang, Filter Produk Karyawan per Kategori,
  & Export PDF/Excel Penugasan'
affected_pages:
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
- surface: 'Filament Page: EndingInventoryReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/EndingInventoryReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 88
- surface: 'Filament Page: StockListReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockListReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 78
- surface: 'Filament Page: StockMovementReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockMovementReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 82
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
  - branch_id
  - category
  lines:
  - 28
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - category
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  lines:
  - 51
  - 73
  - 104
  - 108
  - 174
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 222
  - 237
- surface: 'Livewire: OwnerDashboardWidgets'
  surface_type: livewire_component
  path: app/Livewire/OwnerDashboardWidgets.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - READS
  matched_fields:
  - category
  lines:
  - 64
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - category
  - discount_type
  - discount_value
  - name
  - price
  - tax_type
  - tax_value
  lines:
  - 435
  - 480
  - 524
  - 526
  - 850
- surface: 'Livewire: ProductSearchModal'
  surface_type: livewire_component
  path: app/Livewire/Pos/ProductSearchModal.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 117
  - 137
  - 139
- surface: 'Livewire: PosCatalog'
  surface_type: livewire_component
  path: app/Livewire/PosCatalog.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - READS
  matched_fields:
  - category
  lines:
  - 49
  - 83
- surface: 'Livewire: PosReportsSales'
  surface_type: livewire_component
  path: app/Livewire/PosReportsSales.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - READS
  matched_fields:
  - category
  lines:
  - 351
  - 357
- surface: 'Livewire: PosReportsStockPrices'
  surface_type: livewire_component
  path: app/Livewire/PosReportsStockPrices.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - READS
  matched_fields:
  - category
  lines:
  - 71
- surface: 'Livewire: StockOpnameTasks'
  surface_type: livewire_component
  path: app/Livewire/StockOpnameTasks.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductVariant
  - StockOpname
  - StockOpnameAssignment
  - StockOpnameItem
  - StockOpnamePeriod
  access_types:
  - READS
  - WRITES
  matched_fields:
  - assigned_user_id
  - branch_id
  - cost_price
  - difference
  - hpp
  - physical_qty
  - product_variant_id
  - stock_opname_id
  lines:
  - 44
  - 50
  - 51
  - 52
  - 58
- surface: 'Blade View: components.pos.product-card'
  surface_type: blade_view
  path: resources/views/components/pos/product-card.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  matched_fields:
  - category
  lines:
  - 13
  - 15
  - 17
  - 45
  - 46
- surface: 'Blade View: components.pos.product-list-item'
  surface_type: blade_view
  path: resources/views/components/pos/product-list-item.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  matched_fields:
  - category
  lines:
  - 13
  - 15
  - 17
  - 46
  - 47
- surface: 'Blade View: filament.pages.reports.ending-inventory-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/ending-inventory-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - categories
  - category
  via: app/Filament/Pages/Reports/EndingInventoryReport.php
- surface: 'Blade View: filament.pages.reports.stock-list-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-list-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  via: app/Filament/Pages/Reports/StockListReport.php
- surface: 'Blade View: filament.pages.reports.stock-movement-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-movement-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  via: app/Filament/Pages/Reports/StockMovementReport.php
- surface: 'Blade View: livewire.pos-catalog'
  surface_type: blade_view
  path: resources/views/livewire/pos-catalog.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 57
  - 61
  - 62
  - 91
  via: app/Livewire/PosCatalog.php
new_screens: []
updated_at: '2026-12-09T01:23:49.093021+00:00'
---

# Stok Opname: Preset Lokasi & Kategori Barang, Filter Produk Karyawan per Kategori, & Export PDF/Excel Penugasan

## 1. Problem & Goal
Menyelesaikan Sheet1 **No 23, 24, dan 25** pada modul **Stok Opname**: menambahkan pengelompokan **Kategori Barang** ke **Preset Lokasi & Kategori Opname**, meneruskan kategori tersebut ke **Penugasan Periode Stok Opname** sehingga dropdown/daftar produk yang dikerjakan karyawan di Front Office otomatis tersaring hanya sesuai kategori tugasnya, serta menyediakan aksi **Export PDF & Excel** daftar stok opname sesuai penugasan preset lokasi & kategori.

## 2. User Flow & Actors
1. Admin/Manager membuka **Preset Lokasi & Kategori Opname**, membuat preset (mis. `Rak Lantai 1 — Gitar & Bass`) dan memilih satu atau lebih **Kategori Barang** milik cabang aktif.
2. Admin membuat **Periode Stok Opname** dan menugaskan preset lokasi & kategori tersebut ke karyawan cabang terkait, lalu mengaktifkan periode.
3. Admin dapat langsung klik **Export PDF** atau **Export Excel** pada periode/penugasan untuk mengunduh lembar kerja / daftar barang stok opname sesuai preset lokasi & kategori masing-masing.
4. Karyawan membuka **Tugas Stok Opname** di Front Office -> melihat badge lokasi & kategori tugasnya -> saat membuka dropdown/pencarian produk untuk input hitungan fisik, **hanya produk dari kategori tugas tersebut yang tampil** dan dapat dihitung.

## 3. Data / Entity & Business Rules
- `StockOpnamePreset::$casts['categories'] = 'array'` dan `StockOpnameAssignment::$casts['categories'] = 'array'`.
- Helper `$assignment->effectiveCategories(): array` mengembalikan `$this->categories` bila tidak kosong, jika kosong fallback ke `$this->preset?->categories ?? []`. Jika hasilnya kosong (`[]`), berarti berlaku untuk semua kategori (backward compatible).
- Opsi kategori pada `StockOpnamePresetForm` & `StockOpnamePeriodForm` wajib difilter dari produk yang memiliki `ProductBranchStock` di `branch_id` aktif/terpilih.
- Di `StockOpnameTasks::searchableVariants()` & `saveCount()`: apabila `effectiveCategories()` tidak kosong, wajib tambahkan filter `whereIn('products.category', $categories)` (case-insensitive / trim-safe) serta pastikan produk berasal dari `branch_id` periode opname.
- Export PDF & Excel membaca seluruh varian fisik cabang (`ProductBranchStock` milik `period.branch_id`) yang cocok dengan `effectiveCategories()` masing-masing assignment, digabung dengan `StockOpnameItem` yang sudah dihitung (jika ada), sehingga bisa digunakan baik sebagai **lembar kerja opname sebelum hitung** maupun **rekap hasil opname**.

## 4. Affected Pages / Impact Map
`database/migrations/*_add_categories_to_stock_opname_presets_and_assignments.php`, `app/Models/StockOpnamePreset.php`, `app/Models/StockOpnameAssignment.php`, `app/Filament/Resources/StockOpnamePresets/Schemas/StockOpnamePresetForm.php`, `app/Filament/Resources/StockOpnamePresets/Tables/StockOpnamePresetsTable.php`, `app/Filament/Resources/StockOpnamePeriods/Schemas/StockOpnamePeriodForm.php`, `app/Filament/Resources/StockOpnamePeriods/Tables/StockOpnamePeriodsTable.php`, `app/Livewire/StockOpnameTasks.php`, `resources/views/livewire/stock-opname-tasks.blade.php`, `app/Actions/StockOpname/ExportStockOpnameAssignmentSheet.php`, `app/Exports/StockOpnameAssignmentExport.php`, dan `resources/views/reports/stock-opname-assignment-pdf.blade.php`.

## 5. Edge Cases
- Preset lama yang belum punya `categories` (`null` / `[]`) -> tetap berjalan normal menampilkan semua kategori fisik cabang aktif.
- Karyawan mengetik SKU/barcode barang dari kategori lain -> tidak muncul di dropdown produk dan ditolak oleh validasi backend `saveCount()` dengan pesan jelas (`Produk bukan termasuk kategori tugas opname ini`).
- Periode memiliki beberapa assignment (mis. Lokasi A kategori Gitar & Bass untuk Karyawan 1, Lokasi B kategori Aksesoris & Kabel untuk Karyawan 2) -> export PDF & Excel mengelompokkan atau memfilter sesuai penugasan masing-masing tanpa mencampur kategori/cabang lain.
- Cabang A vs Cabang B memiliki kategori atau stok berbeda -> preset, dropdown kategori, daftar produk opname, dan angka stok sistem pada export 100% terisolasi per `branch_id`.

## 6. Acceptance Criteria & Test Plan
- [ ] Migrasi *zero data loss* menambahkan kolom JSON nullable `categories` pada `stock_opname_presets` dan `stock_opname_assignments` (kosong/null = semua kategori untuk kompatibilitas data lama).
- [ ] Pada **Preset Lokasi & Kategori Opname** (`StockOpnamePresetForm` & `StockOpnamePresetsTable`), user dapat memilih satu atau beberapa **Kategori Barang** (multi-select, opsi ter-scope `branch_id` aktif) untuk dikelompokkan dalam preset, dan daftar kategori tampil rapi sebagai badge di tabel preset.
- [ ] Pada **Periode Stok Opname** (`StockOpnamePeriodForm`), penugasan menampilkan preset lokasi beserta kategori barangnya (otomatis terisi dari `preset.categories`, dapat disesuaikan per penugasan bila perlu) dan dropdown karyawan ter-scope ketat ke `branch_id` periode.
- [ ] Pada **Tugas Stok Opname Karyawan FO** (`StockOpnameTasks` & `stock-opname-tasks.blade.php`), badge kategori tugas tampil jelas, dropdown/pencarian produk (`searchableVariants`) **hanya menampilkan produk fisik cabang aktif yang termasuk dalam kategori tugas**, dan validasi backend (`saveCount`) menolak produk di luar kategori tugas.
- [ ] Pada **Periode Stok Opname** (`StockOpnamePeriodsTable` / `StockOpnameReview`), tersedia aksi **Export PDF** dan **Export Excel (.xlsx)** daftar lembar kerja/hasil stok opname **sesuai penugasan preset lokasi & kategori** (menampilkan info periode, cabang, lokasi, kategori, karyawan, SKU, nama barang, kategori, stok sistem cabang, kolom fisik & selisih; header PDF mengikuti `ReceiptSetting` cabang).
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi isolasi preset/kategori per cabang, filter produk di `StockOpnameTasks` hanya memunculkan produk kategori tugas + blokir kategori lain di backend, serta export PDF & Excel lulus 100%.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
