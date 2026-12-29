---
id: PRD-056-fix-transfer-stok-varian-rule-5-multi-item-colli
task_id: TASK-056
title: 'Fix Transfer Stok: Varian, Rule 5, Multi-Item Collision, Branch SKU POS &
  Batalkan Penerimaan UI'
task_type: bug
mode: existing
entities:
- StockTransfer
- StockTransferItem
- ProductBranchStock
- ProductVariant
fields:
- branch_sku
- branch_product_name
- resolved_destination_variant_id
- sku_resolution_action
- resolved_branch_sku
keywords:
- 'Fix Transfer Stok: Varian, Rule 5, Multi-Item Collision, Branch SKU POS & Batalkan
  Penerimaan UI'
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
  - StockTransfer
  - StockTransferItem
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
  - from_branch_id
  - hpp
  lines:
  - 3
  - 31
  - 32
  - 50
  - 59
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
  - branch_product_name
  - branch_sku
  - discount_type
  - discount_value
  - name
  - price
  - sku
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
  - branch_product_name
  - branch_sku
  - discount_type
  - discount_value
  - name
  - price
  - sku
  lines:
  - 328
  - 362
  - 367
  - 378
  - 408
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
  - 57
  - 76
  - 130
  - 151
  - 163
- surface: 'Export/Report: GenerateStockTransferDeliveryNotePdf'
  surface_type: export_report
  path: app/Actions/StockTransfer/GenerateStockTransferDeliveryNotePdf.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - branch_product_name
  - branch_sku
  - from_branch_id
  - sj_driver_name
  - sj_manager_name
  - sj_receiver_name
  - sj_warehouse_name
  - transfer_number
  lines:
  - 3
  - 14
  - 18
  - 45
  - 83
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
  - allow_manual_discount
  - barcode
  - barcode_name
  - branch_id
  - branch_product_name
  - branch_sku
  - cost_price
  - discount_type
  lines:
  - 53
  - 92
  - 105
  - 144
  - 174
- surface: 'Action/Service: DuplicateProduct'
  surface_type: action_service
  path: app/Actions/Product/DuplicateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 52
  - 65
  - 69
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
  - barcode
  - barcode_name
  - branch_id
  - branch_product_name
  - branch_sku
  - cost_price
  - discount_type
  - discount_value
  lines:
  - 476
  - 501
  - 504
  - 540
  - 543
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
  - 78
  - 212
  - 229
  - 360
  - 361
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
  - from_branch_id
  - product_variant_id
  - to_branch_id
  lines:
  - 3
  - 17
  - 26
  - 36
  - 47
- surface: 'Livewire: PosCatalog'
  surface_type: livewire_component
  path: app/Livewire/PosCatalog.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - barcode
  - branch_sku
  - is_active
  - name
  - sku
  lines:
  - 165
  - 176
- surface: 'Filament Resource: DeliveryOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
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
  - 105
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - hpp
  - product_variant_id
  - stock
  lines:
  - 86
  - 300
- surface: 'Filament Page: ListFocusProducts'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ListFocusProducts.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  - sku
  lines:
  - 117
- surface: 'Filament Resource: InventoryMutationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/InventoryMutations/Schemas/InventoryMutationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  - sku
  lines:
  - 94
  - 111
  - 118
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
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - barcode_name
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  lines:
  - 50
  - 186
  - 306
  - 415
  - 508
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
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
  - sku
  lines:
  - 170
  - 187
  - 194
  - 207
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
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
  - sku
  lines:
  - 150
  - 167
  - 174
  - 190
- surface: 'Filament Page: ListStockMovements'
  surface_type: filament_page
  path: app/Filament/Resources/StockMovements/Pages/ListStockMovements.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  - sku
  lines:
  - 57
  - 117
new_screens: []
updated_at: '2026-12-29T08:24:21.747165+00:00'
---

# Fix Transfer Stok: Varian, Rule 5, Multi-Item Collision, Branch SKU POS & Batalkan Penerimaan UI

## 1. Problem & Goal
Perbaiki bug berantai pada Transfer Antar Cabang (kasus TRF-202612-00004): nama varian tidak muncul di dropdown/detail, Rule 5 salah mencocokkan produk beda model/varian, tidak ada proteksi tabrakan target ProductBranchStock multi-item, layar POS menampilkan sku global alih-alih branch_sku, dan sediakan aksi UI Batalkan Penerimaan untuk mengembalikan transfer COMPLETED ke IN_TRANSIT agar bisa diterima ulang via UI.

## 2. User Flow & Actors
1. User membuka menu Transfer Antar Cabang di Backoffice.
2. Pada transfer COMPLETED yang salah terima, user klik Batalkan Penerimaan -> status kembali ke IN_TRANSIT, stok/FIFO/jurnal/branch_sku pulih ke semula.
3. User pindah ke cabang tujuan (Pontianak), klik Terima Barang ulang dengan deteksi Rule 3 (Auto Copy) & Rule 5 (Timpa SKU) yang akurat.

## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Dropdown & detail tab Transfer Stok menampilkan nama varian & mendukung pencarian multi-kata termasuk nama varian.
- Rule 5 tidak salah mencocokkan model/varian berbeda (mis. GW 240 NA/NS vs GWC 240 NA).
- Multi-item overwrite ke ProductBranchStock tujuan yang sama diblokir dengan pesan error jelas & rollback penuh.
- Tombol UI Batalkan Penerimaan mengembalikan transfer COMPLETED ke IN_TRANSIT, memulihkan stok, FIFO, jurnal, dan branch_sku/branch_product_name yang ditimpa.
- PosCatalog, pencarian produk POS, cetak barcode, penawaran harga, dan laporan daftar stok menampilkan & mencari branch_sku cabang aktif.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps

