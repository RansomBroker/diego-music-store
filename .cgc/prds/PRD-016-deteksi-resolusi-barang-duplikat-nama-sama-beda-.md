---
id: PRD-016-deteksi-resolusi-barang-duplikat-nama-sama-beda-
task_id: TASK-016
title: Deteksi & Resolusi Barang Duplikat (Nama Sama, Beda SKU) pada Transfer Antar
  Cabang
mode: existing
entities:
- StockTransfer
- StockTransferItem
- ProductBranchStock
- ProductBranchPrice
- ProductVariant
- Product
fields:
- branch_sku
- branch_product_name
- sku_rule_detected
- sku_resolution_action
- resolved_branch_sku
keywords:
- Deteksi & Resolusi Barang Duplikat (Nama Sama, Beda SKU) pada Transfer Antar Cabang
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
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  - StockTransfer
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - approved_at
  - barcode
  - branch_product_name
  - branch_sku
  - cancelled_at
  - completed_at
  - description
  - from_branch_id
  lines:
  - 56
  - 75
  - 129
  - 150
  - 162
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
  - barcode
  - branch_id
  - branch_product_name
  - branch_sku
  - brand
  - category
  - child_variant_id
  - cost_price
  lines:
  - 3
  - 26
  - 28
  - 31
  - 32
- surface: 'Action/Service: DuplicateProduct'
  surface_type: action_service
  path: app/Actions/Product/DuplicateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductBundle
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_product_name
  - branch_sku
  - name
  - parent_variant_id
  lines:
  - 3
  - 20
  - 22
  - 24
  - 46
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
  - category
  - cogs_account_id
  - cost_price
  - description
  lines:
  - 3
  - 27
  - 60
  - 265
  - 471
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
  - branch_product_name
  - branch_sku
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - price
  lines:
  - 76
  - 210
  - 227
  - 343
  - 344
- surface: 'Action/Service: AnalyzeStockTransferItemSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/AnalyzeStockTransferItemSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockTransfer
  - StockTransferItem
  access_types:
  - READS
  matched_fields:
  - branch_product_name
  - branch_sku
  - description
  - product_variant_id
  - to_branch_id
  lines:
  - 3
  - 36
  - 47
  - 58
- surface: 'Action/Service: ResolveStockTransferSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/ResolveStockTransferSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  - StockTransfer
  - StockTransferItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - branch_product_name
  - branch_sku
  - brand
  - category
  - cogs_account_id
  - cost_price
  - discount_type
  lines:
  - 3
  - 29
  - 43
  - 54
  - 108
- surface: 'Filament Page: EndingInventoryReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/EndingInventoryReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 88
- surface: 'Filament Page: StockListReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockListReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 78
- surface: 'Filament Page: StockMovementReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockMovementReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 82
- surface: 'Filament Resource: DeliveryOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  - sku
  lines:
  - 88
  - 89
  - 105
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_from
  - active_until
  - branch_id
  - dismissal_note
  - focus_number
  - focused_at
  - hpp
  - note
  lines:
  - 44
  - 68
  - 85
  - 86
  - 96
- surface: 'Filament Page: ListFocusProducts'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ListFocusProducts.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - branch_id
  - focus_number
  - name
  - note
  - product_variant_id
  - reason
  - sku
  lines:
  - 31
  - 35
  - 40
  - 45
  - 50
- surface: 'Filament Page: ManageRecommendations'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ManageRecommendations.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - aging_days
  - current_stock
  - note
  - reason
  - recent_sales_qty
  - score
  - status
  lines:
  - 53
  - 55
  - 85
  - 101
  - 118
- surface: 'Filament Page: ViewFocusProduct'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ViewFocusProduct.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - dismissal_note
  - resolution_note
  - status
  lines:
  - 22
- surface: 'Filament Resource: InventoryMutationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/InventoryMutations/Schemas/InventoryMutationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  - sku
  lines:
  - 94
  - 95
  - 111
  - 118
  - 119
- surface: 'Filament Resource: ProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/ProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
new_screens: []
updated_at: '2026-12-08T01:57:50.030111+00:00'
---

# Deteksi & Resolusi Barang Duplikat (Nama Sama, Beda SKU) pada Transfer Antar Cabang

## 1. Problem & Goal
Menambahkan deteksi & resolusi **Barang Duplikat (Nama Sama, SKU Berbeda)** pada Transfer Antar Cabang dengan opsi **Timpa dengan SKU Barang Masuk**, **Timpa dengan SKU Barang Asal Cabang**, atau **Pisahkan (Buat Barang Baru)** — di mana kedua cabang tetap mempertahankan record `products` & `product_variants` terpisah dan hanya menyamakan `branch_sku` lintas cabang.

## 2. User Flow & Actors
1. Cabang A mengirim barang `YAMAHA F310 [DMS-001]` ke Cabang B yang sudah memiliki `Yamaha F-310 [SG-099]` (nama mirip, beda SKU).
2. Saat Cabang B membuka modal penerimaan transfer, di sebelah nama produk tampil badge **Barang Duplikat (Nama Sama/Mirip, Beda SKU)** lengkap dengan **input teks Nama Produk** yang bisa langsung diedit user untuk merapikan nama barang.
3. User menyesuaikan teks nama barang (opsional) lalu memilih **Timpa dengan SKU Barang Masuk** (Cabang B jadi `DMS-001`), **Timpa dengan SKU Barang Asal Cabang** (Cabang A jadi `SG-099`), atau **Pisahkan**.
4. Saat transfer diselesaikan, nama & `branch_sku` diperbarui sesuai pilihan user, dan stok + HPP weighted-average masuk ke barang eksisting Cabang B tanpa membuat produk duplikat, sementara record produk kedua cabang tetap terpisah.

## 3. Data / Entity & Business Rules
- Kedua cabang **tetap memiliki record `products` & `product_variants` terpisah** (tidak di-merge menjadi 1 `product_variant_id`), sehingga edit deskripsi/nama/kategori/foto di Cabang B tidak memengaruhi Cabang A.
- Penyamaan SKU lintas cabang dilakukan pada kolom `product_branch_stocks.branch_sku` (terisolasi per `branch_id`), dengan validasi agar `branch_sku` baru tidak bentrok dengan produk lain di cabang target.
- Simpan target `resolved_destination_variant_id` (atau resolusi di `stock_transfer_items`) agar `CompleteStockTransfer` menambah stok & menghitung HPP weighted-average pada varian eksisting cabang penerima secara atomik di dalam `DB::transaction()`.
- Harga jual & harga beli di `product_branch_prices` cabang penerima tetap terjaga (tidak tertimpa harga cabang pengirim).

## 4. Affected Pages / Impact Map
`app/Actions/StockTransfer/AnalyzeStockTransferItemSkuConflict.php`, `app/Actions/StockTransfer/ResolveStockTransferSkuConflict.php`, `app/Actions/StockTransfer/CompleteStockTransfer.php`, `app/Filament/Resources/StockTransferResource.php` (dan modal view terima transfer), serta tampilan `branch_sku` di `ProductsTable.php`.

## 5. Edge Cases
- `branch_sku` target sudah dipakai oleh produk lain di cabang tujuan/asal -> validasi menolak dengan pesan error yang jelas.
- Transfer berikutnya antara Cabang A & Cabang B untuk barang yang `branch_sku`-nya sudah disamakan (namun `product_variant_id` berbeda) -> harus masuk Aturan 4 (100% Aman) dan menambah stok ke varian milik cabang penerima, bukan membuat record baru.
- Revert / Delete transfer (`RevertStockTransferEffects`) harus mengurangi stok dari varian cabang penerima yang benar-benar menerima stok.

## 6. Acceptance Criteria & Test Plan
- [ ] `AnalyzeStockTransferItemSkuConflict` mendeteksi **Aturan 5 (Nama Barang Sama/Mirip, SKU Berbeda)** ketika SKU barang masuk tidak ada di cabang penerima namun ditemukan barang dengan nama sama/mirip di `product_branch_stocks` cabang penerima.
- [ ] Pada UI penerimaan/detail Transfer Antar Cabang (`StockTransferResource` / modal terima), untuk item konflik/duplikat (Aturan 1 & Aturan 5) disediakan **input teks Nama Produk yang bisa diedit langsung** oleh user (terisi default nama yang terdeteksi) untuk merapikan ejaan nama barang mirip bersamaan dengan pemilihan resolusi SKU.
- [ ] Untuk Aturan 5 (Nama Sama/Mirip, Beda SKU), tampil badge **Barang Duplikat** beserta 3 pilihan aksi:
  1. **Timpa dengan SKU Barang Masuk**: samakan `branch_sku` produk eksisting cabang penerima mengikuti SKU barang masuk, perbarui nama sesuai input teks user, dan arahkan stok masuk ke produk eksisting cabang penerima (tanpa menggabung record `products`/`product_variants`).
  2. **Timpa dengan SKU Barang Asal Cabang**: samakan `branch_sku` produk cabang pengirim mengikuti SKU produk cabang penerima, perbarui nama sesuai input teks user, dan arahkan stok masuk ke produk eksisting cabang penerima (record `products`/`product_variants` tetap terpisah).
  3. **Tetap Buat Barang Baru / Pisahkan**: lanjutkan sebagai barang terpisah (Auto Copy) jika ternyata barang berbeda.
- [ ] `CompleteStockTransfer` mengarahkan penambahan stok, pencatatan `StockMovement`, dan perhitungan weighted-average HPP ke `product_branch_stocks` & `product_branch_prices` milik varian eksisting cabang penerima (bukan membuat baris duplikat) saat diselesaikan lewat opsi Timpa SKU.
- [ ] Pada transfer berikutnya setelah `branch_sku` kedua cabang sudah sama (meski `product_variant_id` berbeda), sistem mengenali sebagai **100% Aman** dan otomatis menambah stok ke varian eksisting cabang penerima.
- [ ] Tampilan & pencarian SKU di tabel Produk BO, POS, PO, dan Pembelian memprioritaskan `branch_sku` milik cabang aktif.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) menguji edit nama teks + opsi Timpa SKU Masuk, Timpa SKU Cabang, Pisahkan, serta transfer ulang setelah SKU sama lulus 100%.
