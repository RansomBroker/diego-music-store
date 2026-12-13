---
id: PRD-041-laporan-pergerakan-harga-beli-per-produk-drilldo
task_id: TASK-041
title: Laporan Pergerakan Harga Beli per Produk & Drilldown Histori Pembelian di Daftar
  Stok
mode: existing
entities:
- PurchaseTransaction
- PurchaseTransactionDetail
- Product
- ProductVariant
- ProductBranchStock
- ProductBranchPrice
- Supplier
- InventoryFifoLayer
- Branch
fields:
- transaction_date
- invoice_number
- transaction_no
- supplier_id
- branch_id
- warehouse_id
- qty_received
- qty_bonus
- price
- discount
- discount_type
- discount_value
- tax_amount
- subtotal
- shipping_cost
- cost_price
- hpp
- stock
keywords:
- Laporan Pergerakan Harga Beli per Produk & Drilldown Histori Pembelian di Daftar
  Stok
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
- surface: 'Export/Report: GeneratePurchaseReport'
  surface_type: export_report
  path: app/Actions/Procurement/GeneratePurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - READS
  matched_fields:
  - branch_id
  - discount
  - discount_value
  - invoice_number
  - name
  - shipping_cost
  - status
  - subtotal
  lines:
  - 38
  - 40
  - 168
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  lines:
  - 17
  - 18
  - 20
  - 60
  - 95
- surface: 'Action/Service: ImportSupplierDebts'
  surface_type: action_service
  path: app/Actions/Supplier/ImportSupplierDebts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount
  - invoice_number
  - name
  - outstanding_debt
  - shipping_cost
  - status
  - subtotal
  lines:
  - 3
  - 18
  - 126
  - 129
  - 130
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount
  - invoice_number
  - name
  - shipping_cost
  - subtotal
  - supplier_id
  - tax_amount
  lines:
  - 67
  - 160
  - 161
  - 162
  - 198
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
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount
  - discount_type
  - discount_value
  - hpp
  - invoice_number
  - name
  lines:
  - 16
  - 18
  - 29
  - 33
  - 44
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
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cost_price
  - discount
  - discount_type
  - discount_value
  - hpp
  - invoice_number
  - name
  lines:
  - 17
  - 19
  - 21
  - 58
  - 89
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - InventoryFifoLayer
  - Product
  - ProductVariant
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - name
  - price
  - supplier_id
  lines:
  - 51
  - 73
  - 104
  - 108
  - 112
- surface: 'Filament Resource: SupplierPaymentForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SupplierPayments/Schemas/SupplierPaymentForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  - SupplierPaymentItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount_due
  - amount_paid
  - branch_id
  - invoice_number
  - is_final_settlement
  - item_type
  - name
  - purchase_transaction_id
  lines:
  - 65
  - 165
  - 199
  - 213
  - 344
- surface: 'Export/Report: GenerateAccountsPayableReport'
  surface_type: export_report
  path: app/Actions/Procurement/GenerateAccountsPayableReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  - name
  - shipping_cost
  - status
  - supplier_id
  - transaction_date
  - transaction_no
  lines:
  - 33
  - 35
  - 37
  - 183
  - 210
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
  - child_variant_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - parent_variant_id
  - price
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
  - cogs_account_id
  - cost_price
  - description
  - discount_type
  - discount_value
  - hpp
  lines:
  - 3
  - 29
  - 62
  - 267
  - 473
- surface: 'Action/Service: RestoreBranchPricesFromExcel'
  surface_type: action_service
  path: app/Actions/Product/RestoreBranchPricesFromExcel.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - InventoryFifoLayer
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
  - 232
  - 241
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
  - branch_id
  - child_variant_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - parent_variant_id
  - price
  lines:
  - 3
  - 23
  - 26
  - 28
  - 68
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
  - price
  lines:
  - 207
  - 290
  - 292
  - 298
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
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - brand
  - category
  - cogs_account_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  lines:
  - 50
  - 59
  - 99
  - 103
  - 165
new_screens: []
updated_at: '2026-12-13T04:31:34.584969+00:00'
---

# Laporan Pergerakan Harga Beli per Produk & Drilldown Histori Pembelian di Daftar Stok

## 1. Problem & Goal


## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Tersedia menu Backoffice Pembelian > Pergerakan Harga Beli yang menampilkan daftar produk (No, SKU/Barcode, Nama Barang, Kategori/Golongan, Harga Beli, Harga Beli HPP Netto, Perubahan Harga, Jumlah Stok, Jml Faktur).
- Klik baris produk di Laporan Pergerakan Harga Beli maupun Laporan Daftar Stok (ketika user memiliki izin inventory.view_cost) membuka modal histori pembelian item tersebut: Tanggal, No Faktur (+ No. Transaksi PT), Supplier, Disc, Jumlah (+ Satuan), Harga Netto, dan delta perubahan harga (urut terbaru ke terlama).
- Harga Netto dihitung konsisten dengan unit_cost landed cost FIFO / PostPurchaseTransaction (memperhitungkan diskon item, pajak, dan proporsi biaya/diskon/ongkir header).
- Isolasi cabang ketat: daftar produk, harga cabang, stok, pilihan dropdown cabang, dan riwayat faktur pembelian Cabang A tidak pernah bocor ke Cabang B; akses lintas cabang tunduk pada BranchHelper.
- Mendukung cetak PDF dan ekspor Excel CSV serta terjaga izin bo.reports.purchase_price_movement dan inventory.view_cost.
- Seluruh test otomatis (termasuk skenario 2 cabang, diskon/ongkir, draft vs posted, RBAC, dan StockListReport modal) lulus.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
