---
id: PRD-015-isolasi-ketat-cabang-aktif-di-grup-pembelian-pel
task_id: TASK-015
title: Isolasi Ketat Cabang Aktif di Grup Pembelian, Pelunasan Hutang & Laporan Pembelian/Hutang
  BO
mode: existing
entities:
- PurchaseOrder
- PurchaseTransaction
- PurchaseReturn
- SupplierPayment
- ProductVariant
- ProductBranchStock
- Account
- Branch
fields:
- branch_id
- product_variant_id
- account_id
- supplier_id
keywords:
- Isolasi Ketat Cabang Aktif di Grup Pembelian, Pelunasan Hutang & Laporan Pembelian/Hutang
  BO
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  - JournalItem
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 64
  - 65
  - 103
  - 107
  - 298
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: AccountHelper
  surface_type: php_module
  path: app/Helpers/AccountHelper.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  lines:
  - 59
  - 85
  - 94
  - 106
  - 124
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
  - account_id
  - branch_id
  lines:
  - 115
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - supplier_id
  lines:
  - 64
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseReturn
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - supplier_id
  lines:
  - 64
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  - supplier_id
  lines:
  - 64
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 37
  - 71
  - 73
  - 106
  - 108
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - AssetDisposal
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 33
  - 49
  - 209
  - 218
  - 220
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  - SaleItem
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - product_variant_id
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - product_variant_id
  - sku
  lines:
  - 31
  - 35
  - 40
  - 45
  - 50
- surface: 'Filament Resource: JournalEntryForm'
  surface_type: filament_resource
  path: app/Filament/Resources/JournalEntries/Schemas/JournalEntryForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 29
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - branch_id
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
  - supplier_id
  lines:
  - 184
  - 199
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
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
  - is_active
  - name
  - price
  - sku
  - supplier_id
  lines:
  - 278
  - 279
  - 292
  - 297
  - 298
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - is_active
  - name
  - price
  - sku
  - supplier_id
  lines:
  - 56
  - 66
  - 422
  - 423
  - 436
- surface: 'Filament Page: ListStockMovements'
  surface_type: filament_page
  path: app/Filament/Resources/StockMovements/Pages/ListStockMovements.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - product_variant_id
  - sku
  lines:
  - 32
  - 57
  - 117
  - 125
  - 131
- surface: 'Filament Resource: StockOpnameForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnames/Schemas/StockOpnameForm.php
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
  - name
  - product_variant_id
  - sku
  lines:
  - 86
  - 103
  - 110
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
  - is_active
  - name
  - product_variant_id
  - sku
  lines:
  - 129
  - 150
  - 162
  - 167
  - 191
- surface: 'Filament Resource: SupplierPaymentForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SupplierPayments/Schemas/SupplierPaymentForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - SupplierPaymentItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount_due
  - amount_paid
  - branch_id
  - item_type
  - purchase_transaction_id
  - supplier_id
  lines:
  - 156
  - 202
  - 268
  - 270
  - 278
new_screens: []
updated_at: '2026-12-08T01:50:48.416734+00:00'
---

# Isolasi Ketat Cabang Aktif di Grup Pembelian, Pelunasan Hutang & Laporan Pembelian/Hutang BO

## 1. Problem & Goal
Memperbaiki kebocoran isolasi cabang di seluruh grup Pembelian Backoffice (Purchase Order, Transaksi Pembelian, Retur Pembelian, Pelunasan Hutang) serta Laporan Hutang, Laporan Pembelian, Laporan Retur Pembelian, Laporan Pelunasan Hutang, dan Kartu Hutang Vendor agar pemilihan produk, akun kas/bank, referensi transaksi, detail modal, dan hasil laporan tidak pernah bercampur antar cabang.

## 2. User Flow & Actors
User memilih cabang aktif di Backoffice -> membuka menu Pembelian (PO / Pembelian / Retur / Pelunasan Hutang) atau Laporan Pembelian & Hutang -> seluruh dropdown (produk, akun kas/bank, PO/faktur, cabang) dan data tabel/detail/PDF/Excel hanya menampilkan item milik cabang aktif tersebut tanpa tercampur cabang lain.

## 3. Data / Entity & Business Rules
- Seluruh query produk di form Pembelian wajib `whereHas('branchStocks', fn ($q) => $q->where('branch_id', $branchId))` dengan kondisi pencarian dibungkus closure `where(function ($q) use ($search) { ... })`.
- Seluruh dropdown akun kas/bank wajib memanggil `AccountHelper::cashAndBankQuery($branchId)` dengan `$branchId` aktif/terpilih.
- Seluruh `open*DetailModal(int $id)` wajib memfilter `where('branch_id', $branchId)` (atau `whereIn('branch_id', $allowedBranchIds)`).
- Dropdown `branch_id` di form transaksi wajib memakai `BranchHelper::getAllowedBranchesQuery()` dengan default `BranchHelper::getActiveBranchId()` dan men-reset item/akun saat cabang diganti.
- Query laporan default mengunci/memfilter ke `BranchHelper::getActiveBranchId()` agar data antar cabang tidak pernah bercampur.

## 4. Affected Pages / Impact Map
Grup Pembelian Backoffice (`PurchaseOrderForm`, `PurchaseTransactionForm`, `ListPurchaseReturns`, `SupplierPaymentForm`) dan Grup Laporan Pembelian/Hutang (`AccountsPayableReport`, `PurchaseReport`, `PurchaseReturnReport`, `SupplierPaymentReport`, `VendorLedger`).

## 5. Edge Cases
- Orphan `product_variants` (0 baris `product_branch_stocks` seperti `DMS-P-2231`) tidak boleh muncul di dropdown PO / Pembelian.
- Shared SKU (1 `product_variant_id` yang punya `product_branch_stocks` di Cabang A & Cabang B) harus menampilkan `branch_sku`, `branch_product_name`, dan `costPriceForBranch($branchId)` milik cabang aktif.
- Pencarian teks pada `getSearchResultsUsing` dengan `orWhere` tanpa closure bisa menembus filter `branch_id` -> wajib dibungkus closure.
- User mencoba membuka detail modal transaksi milik cabang lain via ID -> ditolak / tidak tampil.

## 6. Acceptance Criteria & Test Plan
- [ ] Dropdown produk (`product_variant_id`) pada `PurchaseOrderForm` dan `PurchaseTransactionForm` (`options`, `getSearchResultsUsing`, & `getOptionLabelUsing`) hanya menampilkan produk/varian yang terdaftar di `product_branch_stocks` untuk cabang aktif/terpilih (orphan & produk cabang lain tidak muncul), dengan pencarian `where(fn ($q) => ...)` yang benar.
- [ ] Dropdown `branch_id`, `po_id`, `dp_account_id`, `shipping_payment_account_id`, dan `warehouse_id` di `PurchaseOrderForm`, `PurchaseTransactionForm`, `ListPurchaseReturns`, dan `SupplierPaymentForm` seluruhnya ter-scope ketat ke cabang aktif / cabang yang diizinkan user.
- [ ] `ListPurchaseReturns` dan `SupplierPaymentReport` memanggil `AccountHelper::cashAndBankQuery($branchId)` dengan `$branchId` aktif/terpilih (bukan tanpa argumen).
- [ ] Seluruh laporan (`AccountsPayableReport`, `PurchaseReport`, `PurchaseReturnReport`, `SupplierPaymentReport`, `VendorLedger`) — termasuk query utama, filter dropdown, `open*DetailModal()`, cetak PDF, dan ekspor Excel — ter-scope ketat ke cabang aktif/terpilih yang diizinkan.
- [ ] Validasi server-side di Action terkait menolak `product_variant_id` / `account_id` / `purchase_transaction_id` lintas cabang.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) membuktikan produk, akun kas/bank, faktur hutang, retur, pelunasan, dan laporan Cabang A tidak pernah bercampur atau bocor ke Cabang B lulus 100%.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
