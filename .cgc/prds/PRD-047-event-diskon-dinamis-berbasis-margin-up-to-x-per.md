---
id: PRD-047-event-diskon-dinamis-berbasis-margin-up-to-x-per
task_id: TASK-047
title: Event Diskon Dinamis Berbasis Margin (Up To X%) per Cabang
task_type: feature
mode: existing
entities:
- DiscountEvent
- ProductVariant
- ProductBranchPrice
- Branch
fields:
- branch_id
- name
- min_margin_percent
- max_discount_percent
- is_active
- price
- hpp
- cost_price
- discount_value
- discount_type
keywords:
- Event Diskon Dinamis Berbasis Margin (Up To X%) per Cabang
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
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  - price
  lines:
  - 48
  - 178
  - 288
  - 386
  - 468
- surface: 'Action/Service: SyncBranchDisplayHpp'
  surface_type: action_service
  path: app/Actions/Inventory/SyncBranchDisplayHpp.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - price
  lines:
  - 15
  - 25
  - 36
  - 40
  - 53
- surface: 'Action/Service: CreatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  lines:
  - 86
  - 182
  - 187
  - 203
- surface: 'Action/Service: GetProductPurchasePriceHistory'
  surface_type: action_service
  path: app/Actions/Procurement/GetProductPurchasePriceHistory.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  lines:
  - 46
  - 296
  - 335
  - 355
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - price
  lines:
  - 60
  - 95
  - 96
  - 99
  - 103
- surface: 'Action/Service: UpdatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  lines:
  - 104
  - 213
  - 218
  - 234
- surface: 'Action/Service: CreateProduct'
  surface_type: action_service
  path: app/Actions/Product/CreateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  - price
  lines:
  - 52
  - 85
  - 98
  - 131
  - 161
- surface: 'Action/Service: ImportProducts'
  surface_type: action_service
  path: app/Actions/Product/ImportProducts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  - price
  lines:
  - 473
  - 498
  - 501
  - 532
  - 535
- surface: 'Action/Service: RestoreBranchPricesFromExcel'
  surface_type: action_service
  path: app/Actions/Product/RestoreBranchPricesFromExcel.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - price
  lines:
  - 78
  - 212
  - 229
  - 360
  - 361
- surface: 'Action/Service: UpdateProduct'
  surface_type: action_service
  path: app/Actions/Product/UpdateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  - price
  lines:
  - 68
  - 96
  - 134
  - 167
  - 231
- surface: 'Action/Service: CompleteStockTransfer'
  surface_type: action_service
  path: app/Actions/StockTransfer/CompleteStockTransfer.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  lines:
  - 208
  - 253
  - 296
  - 304
- surface: 'Action/Service: ResolveStockTransferSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/ResolveStockTransferSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  - price
  lines:
  - 50
  - 59
  - 99
  - 103
  - 165
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 157
  - 191
  - 196
  - 207
  - 236
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 328
  - 362
  - 367
  - 378
  - 408
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 170
  - 187
  - 194
  - 207
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 150
  - 167
  - 174
  - 187
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 597
  - 686
  - 1331
  - 1404
- surface: 'Livewire: PosSalesQuotations'
  surface_type: livewire_component
  path: app/Livewire/PosSalesQuotations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 232
  - 538
  - 550
- surface: 'Livewire: WithCartManagement'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithCartManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - is_active
  - name
  - price
  lines:
  - 21
  - 37
  - 39
  - 128
  - 184
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - cost_price
  - hpp
  - name
  - price
  lines:
  - 434
new_screens:
- 'Backoffice: DiscountEventResource (/admin/discount-events)'
updated_at: '2026-12-20T22:02:40.070792+00:00'
---

# Event Diskon Dinamis Berbasis Margin (Up To X%) per Cabang

## 1. Problem & Goal
Client membutuhkan fitur Event Diskon global (mis. Natal & Tahun Baru "Up To 50%") yang dapat diaktifkan/dinonaktifkan per cabang tanpa harus mengatur diskon tiap produk secara manual. Tiap produk otomatis mendapatkan persentase diskon dinamis (mis. 5%, 10%, 37%, maks 50%) berdasarkan syarat minimal margin keuntungan (margin dari harga jual netto) dan batas maksimal diskon (Up To X%), lalu langsung tampil di Katalog Produk dan otomatis memotong harga di POS Kasir.

## 2. User Flow & Actors
1. Admin/Owner membuka Backoffice > Master Data > Event Diskon.
2. Membuat event baru: Nama Event (mis. "Natal & Tahun Baru"), Minimal Margin Keuntungan (mis. 20%), Batas Maksimal Diskon / Up To (mis. 50%), Catatan opsional, dan toggle Aktif.
3. Saat diaktifkan di Cabang A, event aktif lainnya di Cabang A otomatis nonaktif.
4. Staff/Sales membuka Katalog Produk → melihat banner promo aktif serta harga coret, badge persen diskon dinamis, dan harga netto pada produk yang memenuhi syarat margin.
5. Kasir menambahkan produk ke keranjang POS → diskon event otomatis diterapkan pada item keranjang (dan dihitung ulang bila pricing tier item/keranjang diubah).

## 3. Data / Entity & Business Rules
- Tabel `discount_events`: `id`, `branch_id` (FK `branches` cascadeOnDelete), `name` (string), `min_margin_percent` (decimal 5,2, 0..99.99), `max_discount_percent` (decimal 5,2, 0..100), `is_active` (boolean default false), `description` (nullable text), `timestamps`. Unique constraint `unique(['branch_id', 'name'])`.
- Rumus Margin Netto (terkonfirmasi client): `minSellingPrice = hpp / (1 - min_margin_percent / 100)`, `hpp = branchPricing['hpp'] > 0 ? branchPricing['hpp'] : branchPricing['cost_price']`. `rawPercent = ((sellingPrice - minSellingPrice) / sellingPrice) * 100`, `discountPercent = floor(min(rawPercent, max_discount_percent))`, lalu guard pembulatan rupiah agar `netPrice >= minSellingPrice`.
- Override rule: saat ada event aktif di cabang, hasil diskon event (termasuk 0% jika margin tidak cukup) menggantikan `product_branch_prices.discount_value`. Saat tidak ada event aktif, fallback ke diskon bawaan produk.
- Isolasi cabang: query, form validation (`unique` per `branch_id`), cache key `active_discount_event_branch_{branch_id}`, dan provisioning di `CreateBranch` wajib ter-scope per cabang.

## 4. Affected Pages / Impact Map
- Backoffice: DiscountEventResource (halaman baru di grup Master Data, modal create/edit + ToggleColumn is_active).
- Front Office Katalog Produk: `PosCatalog` & `livewire/pos-catalog.blade.php` (banner event aktif + badge diskon + harga netto + tombol Salin).
- Front Office POS Kasir: `WithCartManagement`, `POS`, `components/pos/product-card.blade.php`, `components/pos/product-list-item.blade.php` (auto-apply diskon event saat add to cart / ganti tier & tampilan harga diskon).
- Branch Provisioning: `CreateBranch` (duplikasi template `DiscountEvent` dengan `is_active = false`).

## 5. Edge Cases
- Produk Jasa (`isService()`) atau produk tanpa HPP/modal (`hpp <= 0` dan `cost_price <= 0`) tidak boleh mendapat diskon otomatis (0%).
- Produk dengan harga jual <= `minSellingPrice` (margin saat ini sudah di bawah minimum) mendapat diskon 0%.
- Pembulatan rupiah (`round(price * percent / 100)`) tidak boleh membuat `netPrice` turun di bawah `minSellingPrice`.
- Jika `censorPrices` aktif di POS card/list item, nominal harga & diskon tetap tersensor (`****`).
- Mengaktifkan event di Cabang A tidak boleh mematikan atau membocorkan event ke Cabang B.
- Membuat cabang baru (`CreateBranch`) menyalin template event secara terisolasi dengan `is_active = false`.

## 6. Acceptance Criteria & Test Plan
- Admin dapat membuat, mengedit, menghapus, dan mengaktifkan/menonaktifkan Event Diskon (nama, minimal margin %, batas maks diskon up to %, catatan) di Backoffice per cabang.
- Hanya maksimal 1 event yang bisa aktif per cabang; mengaktifkan event baru otomatis menonaktifkan event lain di cabang yang sama tanpa memengaruhi cabang lain.
- Perhitungan diskon otomatis per produk memakai rumus Margin dari Harga Jual Netto (`minSellingPrice = HPP / (1 - min_margin_percent / 100)`), dibulatkan ke bawah ke bilangan bulat (%) dan dibatasi `<= max_discount_percent`.
- Produk dengan margin di bawah `min_margin_percent`, HPP/modal <= 0, atau tipe Jasa otomatis mendapat diskon 0%.
- Saat event aktif, Katalog Produk menampilkan banner event aktif, harga coret, badge diskon event, harga netto, dan teks Salin ikut terupdate.
- Saat event aktif, POS Kasir otomatis menerapkan diskon event (override diskon bawaan produk) saat item masuk keranjang maupun saat pricing tier berubah, serta menampilkan badge/harga diskon di kartu/daftar produk POS.
- Saat event dimatikan, Katalog & POS kembali ke diskon bawaan produk / harga normal.
- Feature & Unit test mencakup rumus margin, edge cases (Jasa/HPP 0/margin tipis/cap up to %), integrasi Katalog & POS, serta isolasi penuh 2 cabang + kloning cabang baru.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.

## 7. How to Reproduce / Verify
1. Buka Backoffice > Master Data > Event Diskon, buat event "Natal & Tahun Baru" dengan Minimal Margin 20% dan Maks Diskon 50%, lalu aktifkan.
2. Buka Front Office > Katalog Produk: pastikan banner event aktif tampil, produk dengan margin besar dapat diskon hingga 50%, produk margin sedang dapat diskon sesuai batas margin 20%, produk margin tipis/HPP 0/Jasa tetap normal (0%), dan tombol Salin memuat info diskon.
3. Buka POS Kasir: pastikan kartu/daftar produk menampilkan harga diskon & saat masuk keranjang otomatis terpotong sesuai diskon event.
4. Nonaktifkan event: pastikan Katalog & POS kembali ke harga normal/diskon bawaan.
5. Jalankan `php artisan test --filter=DiscountEvent` untuk verifikasi otomatis rumus, POS, Katalog, dan isolasi 2 cabang.

## 8. Execution / Implementation Steps
- [ ] Buat migrasi `discount_events`, model `DiscountEvent` (relasi Branch, cache per cabang, scope branch), dan relasi di `Branch`.
- [ ] Buat Action classes di `app/Actions/DiscountEvent/` (`SaveDiscountEvent`, `ToggleDiscountEventActive`, `DeleteDiscountEvent`, `CalculateVariantEventDiscount`) & helper jika perlu.
- [ ] Daftarkan permission `bo.discount_events.*` di `config/permissions.php` dan buat Filament Resource `DiscountEventResource` (Form, Table dengan ToggleColumn, List page).
- [ ] Integrasikan perhitungan diskon event di `ProductHelper::calculateCatalogPricingSummary`, `PosCatalog`, dan `pos-catalog.blade.php` (termasuk banner event aktif).
- [ ] Integrasikan diskon event di POS (`WithCartManagement`, `POS`, `product-card.blade.php`, `product-list-item.blade.php`).
- [ ] Integrasikan kloning terisolasi `DiscountEvent` di `CreateBranch::execute()`.
- [ ] Update `docs/cgc-features.yaml` & `docs/project-registry.md`, tulis Unit & Feature test (termasuk isolasi 2 cabang & kloning cabang baru), dan jalankan test suite.
