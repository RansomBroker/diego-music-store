---
id: PRD-003-mode-harga-pricing-tier-hpp-harga-jual-dasar-per
task_id: TASK-003
title: Mode Harga Pricing Tier (HPP, Harga Jual Dasar, Persentase +%), Fix Tampilan
  Nominal & Reset Harga Produk
mode: existing
entities:
- PricingTier
- ProductTierPrice
- Product
- ProductVariant
- Branch
fields:
- pricing_mode
- percentage_markup
- price_follows_hpp
- is_manual_override
- price
- hpp
- branch_id
keywords:
- Mode Harga Pricing Tier (HPP, Harga Jual Dasar, Persentase +%), Fix Tampilan Nominal
  & Reset Harga Produk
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
updated_at: '2026-12-05T11:08:49.660910+00:00'
---

# Mode Harga Pricing Tier (HPP, Harga Jual Dasar, Persentase +%), Fix Tampilan Nominal & Reset Harga Produk

## 1. Problem & Goal
Saat ini terdapat dua kendala pada fitur Pricing Tier & Halaman Produk:
1. Nominal/angka harga tier yang sudah di-set belum tampil dengan benar di halaman Produk.
2. Pengaturan mode harga di Pricing Tier masih terbatas pada satu switch boolean `Mengikuti HPP` (dan switch tersebut tampil langsung di table view), sehingga admin belum bisa mengatur tier berdasarkan **Harga Jual Dasar** maupun **Persentase (+%) di atas Harga Jual Dasar** dengan kemampuan override per produk dan reset cepat.

**Tujuan:** Memperbaiki tampilan nominal harga tier di halaman Produk, mengganti switch `Mengikuti HPP` di tabel Pricing Tier menjadi label keterangan, menambahkan pilihan mode harga di modal CRUD Pricing Tier (`Manual`, `Mengikuti HPP`, `Mengikuti Harga Jual Dasar`, `Berdasarkan Persentase Harga Jual Dasar +%`), serta menyediakan override per produk + tombol **Reset Harga** untuk tier berbasis persentase.

## 2. User Flow & Actors
1. **Admin Cabang** membuka menu **Pricing Tiers**:
   - Pada **table view**, tidak ada lagi switch `Mengikuti HPP`; diganti kolom badge/label keterangan mode harga (mis. `Ikuti HPP`, `Ikuti Harga Jual Dasar`, `Harga Jual Dasar + 1%`, `Manual`).
   - Saat klik **Tambah / Edit** (modal CRUD), admin memilih mode harga:
     - *Manual*
     - *Mengikuti Harga HPP*
     - *Mengikuti Harga Jual Dasar*
     - *Berdasarkan Persentase Harga Jual Dasar* → muncul input persentase markup (mis. `1%`, `5%`, `10%`).
2. **Admin / Staff Produk** membuka halaman **Produk** (Create / Edit):
   - Semua nominal harga tier langsung tampil angkanya (tidak kosong).
   - Untuk tier bermode *Berdasarkan Persentase Harga Jual Dasar*, nominal otomatis terisi `Harga Jual Dasar + X%`.
   - User tetap bisa mengetik angka override secara manual; perubahan ini hanya berlaku untuk produk/varian tersebut.
   - Di bawah setiap input tier bermode persentase, tersedia tombol **Reset Harga** untuk mengembalikan nominal ke perhitungan `Harga Jual Dasar + X%`.

## 3. Data / Entity & Business Rules
1. **Skema `pricing_tiers` (Per Cabang):**
   - Tambahkan kolom `pricing_mode` (string/enum: `manual`, `follow_hpp`, `follow_base_price`, `base_price_percentage`; default `manual`) dan `percentage_markup` (decimal(8,2) nullable, default `0`, min `0`).
   - Migrasi backfill: record lama dengan `price_follows_hpp = true` otomatis di-set `pricing_mode = 'follow_hpp'`, lainnya `manual`. Pertahankan sinkronisasi `price_follows_hpp` (`pricing_mode === 'follow_hpp'`) agar kompatibel dengan kode lama selama transisi.
   - Tetap terisolasi per cabang (`branch_id`, unique `(branch_id, name)`, cache per cabang, dan diduplikasi terisolasi saat buat cabang baru).
2. **Skema `product_tier_prices`:**
   - Tambahkan kolom `is_manual_override` (boolean, default `false`) agar sistem tahu apakah nominal tier pada produk/varian tertentu hasil rumus otomatis atau sudah di-override manual oleh user.
3. **Rumus Kalkulasi Terpusat (`PricingTierHelper::calculatePrice(PricingTier $tier, int $basePrice, int $hpp)`):**
   - `follow_hpp` → `$hpp`
   - `follow_base_price` → `$basePrice`
   - `base_price_percentage` → `(int) round($basePrice * (1 + ((float) $tier->percentage_markup / 100)))` (markup `+%` di atas Harga Jual Dasar; diskon tetap terpisah).
   - `manual` → menggunakan nilai tersimpan di `product_tier_prices.price`.
4. **Perilaku Override & Reset di Halaman Produk:**
   - Saat form Produk dibuka (`EditProduct` / `ProductForm`), setiap field tier wajib ter-hydrate dengan nominal aktual (dari `product_tier_prices.price` jika ada, atau hasil kalkulasi otomatis jika belum tersimpan).
   - Saat user mengubah `Harga Jual Dasar` (`price`) di form Produk:
     - Tier bermode `follow_base_price` otomatis mengikuti `price`.
     - Tier bermode `base_price_percentage` yang **tidak** sedang di-override (`is_manual_override = false`) otomatis menghitung ulang `round(price * (1 + pct / 100))`; yang sudah di-override manual tetap dipertahankan.
   - Saat user mengetik nominal berbeda pada tier `base_price_percentage`, set `is_manual_override = true` (hanya untuk produk/varian tersebut).
   - Klik tombol **Reset Harga** di bawah field tier `base_price_percentage` langsung menghitung ulang `round(price * (1 + pct / 100))` dan set `is_manual_override = false`.

## 4. Affected Pages / Impact Map
- **Master Pricing Tier:**
  - `app/Models/PricingTier.php` (`pricing_mode`, `percentage_markup`, sinkronisasi kompatibilitas `price_follows_hpp`, scope `branch_id`)
  - `app/Models/ProductTierPrice.php` (tambah `is_manual_override` boolean)
  - `app/Filament/Resources/PricingTiers/Schemas/PricingTierForm.php` (pilihan mode harga + input persentase di modal CRUD)
  - `app/Filament/Resources/PricingTiers/Tables/PricingTiersTable.php` (hapus `ToggleColumn::make('price_follows_hpp')`, ganti badge label keterangan)
- **Halaman Produk & Actions:**
  - `app/Filament/Resources/Products/Schemas/ProductForm.php` (perbaikan tampilan nominal tier, auto-calc reaktif saat Harga Jual Dasar / HPP berubah, izin override manual, tombol **Reset Harga** di bawah tiap tier bermode persentase)
  - `app/Filament/Resources/Products/Pages/EditProduct.php` & `CreateProduct.php` (hydrate & persist `tier_prices` + `is_manual_override`)
  - `app/Filament/Resources/Products/Tables/ProductsTable.php` & `app/Livewire/PosCatalog.php` (pastikan nominal tier tampil konsisten)
  - `app/Actions/Product/CreateProduct.php`, `UpdateProduct.php`, `UpdateProductVariantTierPrices.php`
  - `app/Helpers/PricingTierHelper.php` (baru — kalkulasi harga tier terpusat untuk semua mode)
- **Pembelian & POS:**
  - `app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php` (sesuaikan pengecekan `pricing_mode` / `price_follows_hpp`)
  - `app/Livewire/POS.php` & `WithCartManagement.php` (fallback kalkulasi harga efektif tier bila `product_tier_prices` belum tersimpan eksplisit)

## 5. Edge Cases
- **Produk bervarian vs produk tunggal vs produk jasa:** Perbaikan tampilan nominal tier, kalkulasi otomatis, override, dan tombol **Reset Harga** wajib bekerja di ketiga tab/mode `ProductForm` (`has_variants = true`, `has_variants = false`, dan `type = service`).
- **Harga Jual Dasar = 0 atau kosong saat input awal:** Kalkulasi persentase menghasilkan `0` tanpa error pembagian/NaN.
- **Perubahan persentase pada master `PricingTier`:** Produk yang `is_manual_override = false` akan mengikuti persentase baru (saat dibuka/di-refresh atau via fallback kalkulasi di POS), sementara produk yang `is_manual_override = true` tetap mempertahankan harga override-nya hingga user menekan tombol **Reset Harga**.
- **User tanpa izin `inventory.view_cost`:** Tetap bisa melihat dan mengelola harga jual dasar & tier non-HPP tanpa error saat `$hpp` disembunyikan.
- **Isolasi 2 Cabang:** Tier "Grosir" di Cabang A bisa bermode `base_price_percentage (+5%)` sedangkan di Cabang B bermode `follow_base_price` tanpa saling menimpa.

## 6. Acceptance Criteria & Test Plan
- [ ] Nominal/angka harga tiap Pricing Tier yang sudah di-set maupun yang mengikuti rumus otomatis muncul dengan benar di halaman Produk (`ProductForm` untuk produk tunggal, produk bervarian, & jasa, serta `ProductsTable` / `PosCatalog`).
- [ ] Modal CRUD `PricingTierForm` menyediakan pilihan **Mode Harga** (`manual`, `follow_hpp` / Mengikuti Harga HPP, `follow_base_price` / Mengikuti Harga Jual Dasar, `base_price_percentage` / Berdasarkan Persentase Harga Jual Dasar) beserta input persentase markup (+%) saat mode `base_price_percentage` dipilih.
- [ ] Di `PricingTiersTable`, switch/toggle `Mengikuti HPP` (`ToggleColumn`) **dihapus** dan diganti kolom **Label/Badge Keterangan Mode Harga** (mis. `Manual`, `Ikuti HPP`, `Ikuti Harga Jual Dasar`, `Harga Jual Dasar + 1%`).
- [ ] Pada mode `base_price_percentage`, rumus otomatis menghitung `round(harga_jual_dasar * (1 + percentage_markup / 100))` (markup +% di atas Harga Jual Dasar; diskon tetap terpisah).
- [ ] Di halaman Produk, user tetap dapat mengetik/override nominal harga pada tier `base_price_percentage`, dan perubahan tersebut **hanya berlaku untuk produk/varian itu saja** (ditandai `is_manual_override = true` di `product_tier_prices`).
- [ ] Di bawah setiap field Pricing Tier yang bermode `base_price_percentage` di halaman Produk, tersedia tombol **Reset Harga** yang langsung mengembalikan nominal ke hasil rumus `Harga Jual Dasar + X%` dan menghapus status override.
- [ ] Setting mode & persentase `PricingTier` terisolasi penuh per cabang (`branch_id`) dan ikut terkloning secara terisolasi saat pembuatan cabang baru (sesuai aturan `branch-isolation.md`).
- [ ] Unit & Feature test lulus untuk semua 4 mode harga, kalkulasi markup +%, override per produk, tombol reset harga, tampilan nominal di halaman produk, dan isolasi 2 cabang.
