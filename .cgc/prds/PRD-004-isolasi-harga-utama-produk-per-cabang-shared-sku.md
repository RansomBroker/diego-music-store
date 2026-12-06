---
id: PRD-004-isolasi-harga-utama-produk-per-cabang-shared-sku
task_id: TASK-004
title: Isolasi Harga Utama Produk per Cabang (Shared SKU) & Pemulihan Harga Soft Guitar
mode: existing
entities:
- ProductBranchPrice
- ProductBranchStock
- ProductVariant
- ProductTierPrice
- Product
- Branch
fields:
- price
- cost_price
- hpp
- discount_value
- discount_type
- tax_value
- tax_type
- branch_id
- product_variant_id
keywords:
- Isolasi Harga Utama Produk per Cabang (Shared SKU) & Pemulihan Harga Soft Guitar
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
updated_at: '2026-12-06T00:29:26.421350+00:00'
---

# Isolasi Harga Utama Produk per Cabang (Shared SKU) & Pemulihan Harga Soft Guitar

## 1. Problem & Goal
Di production (cPanel), ditemukan **290 varian produk** dipakai bersama (`product_variant_id` yang sama) antara **DIEGO MUSIC STORE PONTIANAK** (`Branch #1`) dan **SOFT GUITAR STORE** (`Branch #2`), dan **96 varian** di antaranya sudah memiliki transaksi (`271` item di DMS-P, `93` item di SG), sementara tabel `product_branch_prices` masih kosong (`0` baris).

Karena `ImportProducts` dan `UpdateProduct` langsung menulis ke `product_variants.price` global dan menghapus-ulang seluruh `ProductTierPrice` & `ProductBranchPrice`, setiap update harga di satu cabang langsung menimpa harga cabang lain (dan sebaliknya).

**Tujuan:** Mengisolasi penuh data harga utama produk (`price`, `cost_price`, `hpp`, `discount`, `tax`, & `ProductTierPrice`) per cabang pada `product_branch_prices` meski `SKU` / `product_variant_id` sama, tanpa merusak transaksi historis, serta menyediakan mekanisme pemulihan harga cabang Soft Guitar dari file `DATA_BARANG_SOFT_GUITAR_CLEAN.xlsx`.

## 2. User Flow & Actors
1. **Import Produk ke Cabang Baru/Lain (mis. Soft Guitar):**
   - Jika SKU atau nama cocok dengan master katalog, cabang tetap memakai `SKU` / `product_variant_id` yang sama, tetapi harga jual, harga beli, HPP, dan diskon disimpan terisolasi di `product_branch_prices` & `product_branch_stocks` milik cabang target. Harga cabang lain tidak tersentuh.
2. **Edit Produk di Cabang Aktif:**
   - User di Soft Guitar mengubah Harga Jual Dasar / HPP / Diskon / Pajak / Tier Price suatu barang → hanya `product_branch_prices` & `ProductTierPrice` milik Soft Guitar yang berubah; harga di Diego Music Store Pontianak tetap utuh, begitu pula sebaliknya.
3. **Transaksi POS, Katalog, & Pembelian:**
   - Masing-masing cabang otomatis menampilkan & menggunakan harga efektif cabang aktifnya.
4. **Pemulihan Harga Soft Guitar di Production:**
   - Admin/developer menjalankan command `--dry-run` dengan `DATA_BARANG_SOFT_GUITAR_CLEAN.xlsx` untuk memverifikasi daftar harga yang dipulihkan, lalu eksekusi untuk memulihkan harga Soft Guitar (`Branch #2`) secara terisolasi.

## 3. Data / Entity & Business Rules
1. **Arsitektur Shared SKU + Isolated Branch Pricing:**
   - `products` & `product_variants` tetap menjadi katalog master bersama (menjaga keutuhan FK 364+ `sale_items`, `stock_movements`, pembelian, retur, dan fitur mutasi stok antar cabang).
   - **Seluruh data harga utama per cabang** (`price`, `cost_price`, `hpp`, `discount_value`, `discount_type`, `tax_value`, `tax_type`) wajib disimpan dan dibaca per cabang dari tabel `product_branch_prices` dengan unique constraint `(product_variant_id, branch_id)`.
2. **Aturan Write pada `UpdateProduct` & `CreateProduct`:**
   - Saat user menyimpan produk pada konteks `$branchId` aktif:
     - Upsert `product_branch_prices` untuk `($variant->id, $branchId)`.
     - Sinkronkan `ProductTierPrice` **hanya** untuk `pricing_tier_id` milik `$branchId` (dilarang `ProductTierPrice::where('product_variant_id', $variant->id)->delete()` secara global!).
     - Dilarang `ProductBranchPrice::where('product_variant_id', $variant->id)->delete()` secara global (yang menghapus harga cabang lain!).
     - `product_variants.price` hanya diperbarui sebagai fallback awal saat produk baru dibuat (atau jika cabang utama & belum ada cabang lain), bukan sumber tunggal lintas cabang.
3. **Aturan Import pada `ImportProducts`:**
   - Saat baris Excel cocok ke `ProductVariant` eksisting (by SKU maupun by name):
     - Tulis `price`, `cost_price`, `hpp`, `discount_value` ke `product_branch_prices` milik `$branchId` target dan `hpp` ke `product_branch_stocks` milik `$branchId` target.
     - **Dilarang** menimpa `product_variants.price`, `cost_price`, `hpp` milik cabang lain.
4. **Aturan Read Harga Efektif:**
   - Seluruh tampilan produk, POS, barcode, katalog, dan pembelian wajib membaca harga melalui resolver cabang: `product_branch_prices` untuk `$branchId` aktif, dengan fallback ke `product_variants` hanya bila record cabang belum ada.
5. **Pemulihan Data Production Soft Guitar:**
   - Sediakan Artisan command khusus (mis. `php artisan products:restore-branch-prices-from-excel {branch_id} {file} --dry-run`) untuk membaca `DATA_BARANG_SOFT_GUITAR_CLEAN.xlsx` dan mengisi/memulihkan `product_branch_prices` & `product_branch_stocks.hpp` milik `SOFT GUITAR STORE` (`branch_id = 2`) secara aman tanpa mengubah harga `DIEGO MUSIC STORE PONTIANAK` (`branch_id = 1`) dan tanpa mengubah transaksi historis.

## 4. Affected Pages / Impact Map
- **Schema & Models:**
  - `app/Models/ProductBranchPrice.php` (relasi & kolom harga utama per cabang)
  - `app/Models/ProductVariant.php` (`getPriceForBranch($branchId)`, `getBranchPriceRecord($branchId)`)
  - `app/Models/ProductBranchStock.php` (sinkronisasi HPP per cabang)
- **Actions (Write Path):**
  - `app/Actions/Product/UpdateProduct.php` (jangan timpa `product_variants.price` global & jangan `delete()` semua `ProductTierPrice`/`ProductBranchPrice` lintas cabang — scope ke cabang aktif!)
  - `app/Actions/Product/CreateProduct.php` (buat record `product_branch_prices` untuk cabang aktif)
  - `app/Actions/Product/ImportProducts.php` (tulis harga cabang ke `product_branch_prices` & HPP ke `product_branch_stocks` tanpa menimpa global `product_variants`)
  - `app/Actions/Product/UpdateProductVariantTierPrices.php` (scope hanya tier milik cabang aktif)
- **UI & Konsumen Harga Cabang (Read/Edit Path):**
  - `app/Filament/Resources/Products/Schemas/ProductForm.php`, `Pages/EditProduct.php`, `Tables/ProductsTable.php`
  - `app/Livewire/POS.php`, `Traits/POS/WithCartManagement.php`, `PosCatalog.php`, `PosBarcodePrint.php`
  - `app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php`
  - `app/Livewire/PosReportsStockPrices.php`
- **Data Recovery Production:**
  - Command pemulihan harga Soft Guitar (`Branch #2`) dari `/home/skylantern/Projects/diego-music-store-project/DATA_BARANG_SOFT_GUITAR_CLEAN.xlsx` (dengan `--dry-run`).

## 5. Edge Cases
- **290 varian shared di production (96 sudah punya transaksi di DMS-P & SG):** Tidak ada 1 pun `product_variant_id` yang dihapus atau dipecah sehingga semua `sale_items`, `purchase_transaction_items`, `stock_movements`, dan `inventory_mutations` tetap 100% utuh.
- **Edit produk saat user memiliki akses multi-cabang / Super Admin:** Form edit produk harus jelas menunjukkan cabang aktif yang sedang diedit harganya (dari active branch session/switcher) agar tidak keliru mengedit cabang lain.
- **Pembelian / Purchase Transaction di Cabang A:** Update HPP & harga tier dari transaksi pembelian di Cabang A hanya boleh memperbarui `product_branch_prices` / `product_branch_stocks` / `ProductTierPrice` milik Cabang A.
- **Interaksi dengan PRD #1 (Sensor Harga) & PRD #3 (Mode Harga Pricing Tier):** Kalkulasi `follow_hpp`, `follow_base_price`, dan `base_price_percentage` pada PRD #3 wajib menggunakan `price` & `hpp` milik **cabang aktif** (`product_branch_prices`), bukan `product_variants.price` global!
- **Mutasi Stok Antar Cabang:** Tetap berjalan mulus karena `product_variant_id` tetap sama; cabang penerima tetap memakai harga cabang penerima (atau menginisialisasi `product_branch_prices` cabang penerima jika belum ada).

## 6. Acceptance Criteria & Test Plan
- [ ] Tabel `product_branch_prices` diperluas (bila belum ada kolomnya) agar dapat menyimpan harga utama per cabang secara lengkap: `price`, `cost_price`, `hpp`, `discount_value`, `discount_type`, `tax_value`, `tax_type` dengan unique `(product_variant_id, branch_id)`.
- [ ] Migrasi backfill aman mengisi `product_branch_prices` untuk seluruh pasangan `(product_variant_id, branch_id)` eksisting dari `product_branch_stocks` & `product_variants` (zero data loss; 0 baris berubah pada `sale_items` / transaksi historis).
- [ ] `UpdateProduct` & `ProductForm` (Create/Edit Produk untuk produk tunggal, bervarian, & jasa) membaca dan menyimpan harga jual dasar, harga beli/HPP, diskon, pajak, dan `ProductTierPrice` **hanya untuk cabang aktif** — mengubah harga di Cabang A **tidak pernah** mengubah harga di Cabang B meskipun `SKU` / `product_variant_id` sama.
- [ ] `ImportProducts` saat mencocokkan SKU/nama ke `ProductVariant` eksisting **tidak lagi menimpa** `product_variants.price / cost_price / hpp` secara global, melainkan menulis harga jual & modal cabang ke `product_branch_prices` dan `product_branch_stocks` milik `$branchId` target saja.
- [ ] Helper/method terpusat (mis. `ProductVariant::getBranchPriceData($branchId)` / `getPriceForBranch($branchId)`) dipakai konsisten di `ProductForm`, `ProductsTable`, `PosCatalog`, `POS`, `WithCartManagement`, `PosBarcodePrint`, `PurchaseTransactionForm`, dan laporan stok/harga.
- [ ] Tersedia Artisan command/tool pemulihan harga cabang Soft Guitar (`Branch #2`) dari file `DATA_BARANG_SOFT_GUITAR_CLEAN.xlsx` (mendukung mode `--dry-run` untuk audit selisih sebelum eksekusi) yang hanya mengupdate `product_branch_prices` & `product_branch_stocks` milik Soft Guitar tanpa menyentuh harga DMS-P (`Branch #1`).
- [ ] Unit & Feature test 2 cabang (DMS-P vs Soft Guitar dengan SKU sama) lulus: edit harga & import di Cabang B tidak memengaruhi harga/tier Cabang A dan sebaliknya, serta transaksi lama tetap utuh.
