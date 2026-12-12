---
id: PRD-039-fix-stocktransfer-receive-mid-loop-false-duplica
task_id: TASK-039
title: Fix StockTransfer Receive Mid-Loop False Duplicate & Numeric Model Guard
mode: existing
entities:
- StockTransfer
- StockTransferItem
- ProductBranchStock
fields:
- sku_rule_detected
- sku_resolution_action
- resolved_branch_sku
- branch_sku
- branch_product_name
keywords:
- Fix StockTransfer Receive Mid-Loop False Duplicate & Numeric Model Guard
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
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 326
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 428
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockTransfer
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - approved_at
  - branch_product_name
  - branch_sku
  - cancelled_at
  - completed_at
  - description
  - from_branch_id
  - in_transit_at
  lines:
  - 56
  - 75
  - 167
  - 364
  - 368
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
  - ProductBranchStock
  access_types:
  - WRITES
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 161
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
  - ProductBranchStock
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 496
  - 550
  - 563
  - 649
  - 662
- surface: 'Action/Service: RestoreBranchPricesFromExcel'
  surface_type: action_service
  path: app/Actions/Product/RestoreBranchPricesFromExcel.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_product_name
  - branch_sku
  lines:
  - 76
  - 227
  - 343
  - 344
  - 345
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
- surface: 'Action/Service: ResolveStockTransferSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/ResolveStockTransferSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockTransfer
  - StockTransferItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_product_name
  - branch_sku
  - from_branch_id
  - resolved_branch_sku
  - sku_resolution_action
  - sku_rule_detected
  - to_branch_id
  lines:
  - 3
  - 29
  - 44
  - 53
  - 93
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
- surface: 'Filament Resource: StockOpnameForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnames/Schemas/StockOpnameForm.php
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
  - product_variant_id
  - stock
  lines:
  - 110
- surface: 'Filament Page: CreateStockTransfer'
  surface_type: filament_page
  path: app/Filament/Resources/StockTransferResource/Pages/CreateStockTransfer.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - qty
  - total_cost
  - total_qty
  lines:
  - 16
- surface: 'Filament Page: ListStockTransfers'
  surface_type: filament_page
  path: app/Filament/Resources/StockTransferResource/Pages/ListStockTransfers.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - qty
  - total_cost
  - total_qty
  lines:
  - 23
  - 30
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  - stock
  lines:
  - 101
  - 158
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  - stock
  lines:
  - 373
- surface: 'Livewire: PosNotificationDrawer'
  surface_type: livewire_component
  path: app/Livewire/PosNotificationDrawer.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - status
  - to_branch_id
  - transfer_number
  lines:
  - 68
  - 95
new_screens: []
updated_at: '2026-12-12T04:35:06.505902+00:00'
---

# Fix StockTransfer Receive Mid-Loop False Duplicate & Numeric Model Guard

## 1. Problem & Goal


## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Multi-item transfer with similar product names (e.g. SCORPION ACOUSTIC SA120 and SA180 CG) completes without mid-loop Rule 5 false positive.
- Products with different numeric model/gauge tokens (e.g. ORPHEE QA150 10-50 vs QA160 011-052) are not flagged as Rule 5 duplicates.
- Existing Rule 1-5 resolution and 2-branch isolation tests pass.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
