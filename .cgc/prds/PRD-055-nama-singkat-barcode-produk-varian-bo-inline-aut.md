---
id: PRD-055-nama-singkat-barcode-produk-varian-bo-inline-aut
task_id: TASK-055
title: Nama Singkat Barcode Produk & Varian (BO + Inline Auto-Save Cetak Barcode)
task_type: feature
mode: existing
entities:
- ProductVariant
- Product
fields:
- barcode_name
- barcode
- name
- sku
keywords:
- Nama Singkat Barcode Produk & Varian (BO + Inline Auto-Save Cetak Barcode)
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
  - name
  - sku
  lines:
  - 50
  - 112
  - 116
  - 186
  - 301
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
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
  - barcode
  - branch_id
  - branch_product_name
  - branch_sku
  - name
  - product_variant_id
  - sku
  lines:
  - 130
  - 151
  - 163
  - 167
  - 197
- surface: 'Livewire: PosBarcodePrint'
  surface_type: livewire_component
  path: app/Livewire/PosBarcodePrint.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  lines:
  - 188
  - 237
  - 308
  - 446
- surface: 'Livewire: PosCatalog'
  surface_type: livewire_component
  path: app/Livewire/PosCatalog.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - branch_id
  - branch_sku
  - name
  - product_variant_id
  - sku
  - stock
  lines:
  - 52
  - 86
  - 165
  - 176
  - 177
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
  - barcode
  - name
  - sku
  lines:
  - 23
  - 39
  - 41
  - 225
  - 281
- surface: 'Blade View: backoffice.products.stock-card-modal'
  surface_type: blade_view
  path: resources/views/backoffice/products/stock-card-modal.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  via: app/Filament/Resources/Products/Tables/ProductsTable.php
- surface: 'Blade View: filament.pages.reports.purchase-price-movement-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-price-movement-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - sku
  via: app/Filament/Pages/Reports/PurchasePriceMovementReport.php
- surface: 'Blade View: filament.pages.reports.stock-list-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-list-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - sku
  via: app/Filament/Pages/Reports/StockListReport.php
- surface: 'Blade View: livewire.pos-catalog'
  surface_type: blade_view
  path: resources/views/livewire/pos-catalog.blade.php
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
  - barcode
  - name
  - sku
  via: app/Livewire/PosCatalog.php
- surface: 'Export/Report: GenerateEndingInventoryReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateEndingInventoryReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  lines:
  - 32
- surface: 'Export/Report: GenerateStockListReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateStockListReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  lines:
  - 27
- surface: 'Export/Report: GeneratePurchasePriceMovementReport'
  surface_type: export_report
  path: app/Actions/Procurement/GeneratePurchasePriceMovementReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  lines:
  - 56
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
  - barcode
  - name
  - sku
  lines:
  - 441
- surface: 'Action/Service: SyncBranchProductSkusFromMaster'
  surface_type: action_service
  path: app/Actions/Branch/SyncBranchProductSkusFromMaster.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - branch_id
  - name
  - product_variant_id
  - sku
  lines:
  - 263
  - 270
  - 341
  - 349
  - 350
- surface: 'Action/Service: GetProductHppHistory'
  surface_type: action_service
  path: app/Actions/Inventory/GetProductHppHistory.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - name
  - sku
  lines:
  - 22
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
  - barcode
  - name
  - sku
  lines:
  - 46
  - 296
  - 335
  - 355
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
  - allow_manual_discount
  - barcode
  - branch_id
  - branch_product_name
  - branch_sku
  - child_variant_id
  - cost_price
  - discount_type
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
  - barcode
  - branch_id
  - branch_product_name
  - branch_sku
  - cost_price
  - discount_type
  - discount_value
  - hpp
  lines:
  - 3
  - 29
  - 62
  - 267
  - 473
- surface: 'Action/Service: UpdateProduct'
  surface_type: action_service
  path: app/Actions/Product/UpdateProduct.php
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
  - allow_manual_discount
  - barcode
  - branch_id
  - child_variant_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  lines:
  - 3
  - 23
  - 26
  - 28
  - 68
- surface: ProductHelper
  surface_type: php_module
  path: app/Helpers/ProductHelper.php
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
  - name
  - sku
  lines:
  - 98
  - 132
  - 195
  - 203
  - 206
new_screens: []
updated_at: '2026-12-28T09:00:49.454790+00:00'
---

# Nama Singkat Barcode Produk & Varian (BO + Inline Auto-Save Cetak Barcode)

## 1. Problem & Goal
Saat ini belum ada kolom khusus nama singkat untuk label barcode di produk maupun varian Backoffice. Pengguna ingin bisa mengatur nama singkat barcode langsung di BO Produk maupun edit inline otomatis tersimpan di halaman Cetak Barcode (/pos/barcode-print) agar teks di stiker 33x15mm ringkas dan rapi.

## 2. User Flow & Actors
1. Admin mengisi/mengubah Nama Singkat Barcode saat tambah/edit produk (tunggal, varian, jasa, bundling) di Backoffice Produk.
2. Pengguna dengan akses halaman Cetak Barcode dapat langsung mengetik Nama Barcode pada tabel antrean cetak; perubahan otomatis tersimpan ke database (auto-save) dan langsung dipakai saat mencetak via Direct Print, Browser Print, atau PDF.
3. Import Excel/CSV produk mendukung kolom opsional NAMA BARCODE / NAMA SINGKAT.

## 3. Data / Entity & Business Rules
- Tambah kolom nullable string `barcode_name` (max 120) di tabel `product_variants` (tanpa backfill; null fallback ke nama lengkap produk).
- Semua akses cetak & queue item memakai `barcode_name` bila terisi, atau fallback ke `Product.name` (+ nama varian).
- Validasi isolasi cabang di `UpdateProductVariantBarcodeName`: pastikan varian terdaftar di `product_branch_stocks` cabang aktif.
- Import Excel/CSV tetap memakai `REQUIRED_HEADERS` lama; kolom `nama_barcode` bersifat opsional.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Kolom product_variants.barcode_name nullable(120) tersedia tanpa menghilangkan data lama.
- Produk tunggal, varian, jasa, bundling di Backoffice Produk mendukung input/edit Nama Singkat Barcode.
- Halaman Cetak Barcode menampilkan input inline auto-save Nama Barcode yang langsung tersimpan ke DB per varian dan langsung dipakai saat cetak (Direct Print, Browser Print, PDF).
- Bila barcode_name kosong, cetak otomatis fallback ke Nama Produk lengkap (+ nama varian).
- Import Excel/CSV produk mendukung kolom opsional nama_barcode dan tetap backward-compatible bila kolom tidak ada.
- Isolasi cabang: update inline hanya diizinkan untuk varian yang terdaftar di cabang aktif.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Tambah migrasi `barcode_name` di `product_variants` dan method `getBarcodeDisplayName()` di `ProductVariant`.
- [ ] Buat Action `UpdateProductVariantBarcodeName` dan perbarui `CreateProduct` & `UpdateProduct`.
- [ ] Tambah input `barcode_name` di `ProductForm`, `variant-table-header.blade.php`, dan hydration `ProductsTable`.
- [ ] Tambah dukungan kolom opsional `nama_barcode` di `SpreadsheetImportHelper` & `ImportProducts`.
- [ ] Tambah input inline auto-save di `PosBarcodePrint` & `queue-table.blade.php`, serta pakai di `barcode-print-sheet.blade.php` & `barcode-tspl-raster.js`.
- [ ] Update `docs/cgc-features.yaml`, tulis test, verifikasi JS & PHPUnit, lalu submit evidence CGC.
