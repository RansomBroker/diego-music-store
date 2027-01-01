---
id: PRD-061-filter-stok-dan-salin-harga-massal-per-kategori-
task_id: TASK-061
title: Filter Stok dan Salin Harga Massal per Kategori di Katalog Produk FO
task_type: feature
mode: existing
entities:
- Product
- ProductVariant
- ProductBranchStock
- ProductBranchPrice
fields:
- stock
- price
- discount_value
- discount_type
- branch_id
- category
keywords:
- Filter Stok dan Salin Harga Massal per Kategori di Katalog Produk FO
affected_pages:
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
  - category
  - discount_type
  - discount_value
  - price
  lines:
  - 50
  - 112
  - 116
  - 186
  - 306
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  access_types:
  - DISPLAYS
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - category
  - discount_type
  - discount_value
  - price
  lines:
  - 161
  - 257
  - 272
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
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
  - supplier_id
  - unit_id
  lines:
  - 157
  - 158
  - 191
  - 196
  - 207
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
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
  - supplier_id
  - unit_id
  lines:
  - 328
  - 329
  - 362
  - 367
  - 378
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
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
  - discount_type
  - discount_value
  - name
  - price
  - unit_id
  lines:
  - 170
  - 171
  - 187
  - 194
  - 195
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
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
  - discount_type
  - discount_value
  - name
  - price
  lines:
  - 150
  - 151
  - 167
  - 174
  - 175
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
  - price
  lines:
  - 665
  - 733
  - 777
  - 779
  - 1364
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
  - price
  lines:
  - 232
  - 559
  - 574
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
  - discount_type
  - discount_value
  - price
  lines:
  - 23
  - 39
  - 41
  - 225
  - 281
- surface: 'Blade View: livewire.pos-sales-quotations'
  surface_type: blade_view
  path: resources/views/livewire/pos-sales-quotations.blade.php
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
  - price
  via: app/Livewire/PosSalesQuotations.php
- surface: 'Action/Service: SyncBranchDisplayHpp'
  surface_type: action_service
  path: app/Actions/Inventory/SyncBranchDisplayHpp.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductTierPrice
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - price
  lines:
  - 15
  - 25
  - 36
  - 40
  - 53
- surface: 'Action/Service: CreatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseOrder.php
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
  - price
  lines:
  - 73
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
  - discount_type
  - discount_value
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
  - discount_type
  - discount_value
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
  - discount_type
  - discount_value
  - price
  - stock
  lines:
  - 60
  - 95
  - 96
  - 99
  - 103
- surface: 'Action/Service: UpdatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseOrder.php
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
  - price
  lines:
  - 66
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
  - discount_type
  - discount_value
  - price
  lines:
  - 104
  - 213
  - 218
  - 234
- surface: 'Action/Service: BulkSetManualDiscount'
  surface_type: action_service
  path: app/Actions/Product/BulkSetManualDiscount.php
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
  - discount_type
  - discount_value
  - price
  lines:
  - 15
  - 27
  - 55
  - 68
  - 72
- surface: 'Action/Service: CreateProduct'
  surface_type: action_service
  path: app/Actions/Product/CreateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductBundle
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - category
  - child_variant_id
  - discount_type
  - discount_value
  - parent_variant_id
  - price
  - quantity
  lines:
  - 3
  - 26
  - 28
  - 31
  - 32
- surface: 'Action/Service: ImportProducts'
  surface_type: action_service
  path: app/Actions/Product/ImportProducts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - category
  - discount_type
  - discount_value
  - price
  - stock
  lines:
  - 3
  - 29
  - 62
  - 267
  - 476
new_screens: []
updated_at: '2027-01-01T15:11:19.105291+00:00'
---

# Filter Stok dan Salin Harga Massal per Kategori di Katalog Produk FO

## 1. Problem & Goal
Halaman Katalog Produk FO saat ini hanya dapat menampilkan daftar produk tanpa filter status stok dan hanya menyediakan salin clipboard per varian. Staff FO membutuhkan cara cepat untuk melihat produk yang habis/tersedia dan mengirim seluruh daftar harga produk dalam kategori tertentu tanpa menyalin satu per satu.

## 2. User Flow & Actors
Staff membuka Katalog Produk FO, memilih filter stok Semua/Habis/Tersedia dan opsional memilih kategori. Tombol Salin Daftar Harga menyalin semua produk/varian yang memenuhi kategori dan filter stok pada cabang aktif. Jika kategori Semua dipilih, seluruh katalog sesuai filter stok disalin.

## 3. Data / Entity & Business Rules
Stok harus berasal dari ProductBranchStock cabang aktif saja. Habis berarti stok <= 0; Tersedia berarti stok > 0. Produk layanan tidak ikut filter status stok dan harus tetap tampil dalam semua hasil yang relevan. Harga dan diskon yang disalin harus menggunakan ringkasan harga katalog efektif untuk cabang aktif yang sudah dipakai di PosCatalog; jangan pernah menyertakan HPP/harga beli atau harga tier tersensor. Salin massal harus mencakup semua produk yang memenuhi filter, bukan hanya halaman pagination yang sedang terlihat.

## 4. Affected Pages / Impact Map


## 5. Edge Cases
Katalog kosong atau hasil filter kosong: tombol salin tidak menimbulkan error dan memberi umpan balik informatif. Hindari memotong clipboard hanya ke halaman saat ini. Pertahankan isolasi cabang aktif. Produk bervarian menyalin setiap varian dengan nama, SKU bila aman/berguna, dan harga siap kirim; layanan tidak dikeluarkan oleh filter stok.

## 6. Acceptance Criteria & Test Plan
- Ada filter stok Semua, Habis, Tersedia di Katalog Produk FO.
- Filter stok memakai stok cabang aktif, dengan Habis <= 0 dan Tersedia > 0; layanan tetap muncul.
- Ada tombol Salin Daftar Harga yang menyalin semua item hasil filter/kategori termasuk lintas halaman pagination.
- Format salin memakai harga netto/diskon efektif cabang aktif, tanpa informasi harga internal.
- Tombol menampilkan feedback sukses dan kondisi daftar kosong ditangani.
- Pengujian mencakup filter stok, salin lintas pagination/kategori, dan isolasi cabang.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [x] Tambahkan filter stok Semua/Habis/Tersedia dengan scope cabang aktif di PosCatalog.
- [x] Tambahkan tombol salin semua hasil yang mengikuti kategori, pencarian, dan filter stok serta memakai formatter harga katalog yang ada.
- [ ] Tambahkan feature tests untuk filter stok dan salin lintas pagination/kategori, termasuk isolasi cabang.
- [ ] Jalankan test targeted dan review UX/feedback clipboard.
