---
id: PRD-021-transaksi-pembelian-bo-pilihan-satuan-aktif-sela
task_id: TASK-021
title: 'Transaksi Pembelian BO: Pilihan Satuan Aktif Selain Pieces & Sinkronisasi
  Qty Konversi'
mode: existing
entities:
- PurchaseTransaction
- PurchaseTransactionDetail
- Unit
- Product
- ProductVariant
- ProductBranchStock
- Branch
fields:
- unit_id
- qty_received
- qty_bonus
- qty_base
- conversion_factor
- base_unit_id
- branch_id
keywords:
- 'Transaksi Pembelian BO: Pilihan Satuan Aktif Selain Pieces & Sinkronisasi Qty Konversi'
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
  - Product
  - ProductVariant
  - StockMovement
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - branch_id
  - code
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  lines:
  - 51
  - 73
  - 97
  - 104
  - 108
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
  - unit_id
  lines:
  - 221
  - 236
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
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - base_unit_id
  - branch_id
  - conversion_factor
  - discount_type
  - discount_value
  - is_active
  - name
  - price
  lines:
  - 281
  - 282
  - 315
  - 320
  - 331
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
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - base_unit_id
  - branch_id
  - conversion_factor
  - discount_type
  - discount_value
  - is_active
  - name
  - price
  lines:
  - 427
  - 428
  - 461
  - 466
  - 477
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
  - sku
  - unit_id
  lines:
  - 170
  - 171
  - 187
  - 194
  - 195
- surface: 'Filament Resource: StockMovementsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/StockMovements/Tables/StockMovementsTable.php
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
  - hpp
  - product_id
  - sku
  - unit_id
  lines:
  - 107
  - 120
- surface: 'Filament Resource: UnitForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Units/Schemas/UnitForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - base_unit_id
  - conversion_factor
  lines:
  - 24
  - 29
  - 33
  - 35
- surface: 'Livewire: PosUnits'
  surface_type: livewire_component
  path: app/Livewire/PosUnits.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Unit
  access_types:
  - READS
  matched_fields:
  - base_unit_id
  - conversion_factor
  lines:
  - 94
  - 136
  - 161
  - 184
  - 193
- surface: 'Blade View: filament.components.purchase-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-partial-form.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseReturn
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  - purchase_type
  - qty_received
  - transaction_date
  - transaction_no
  lines:
  - 3
  via: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
- surface: 'Blade View: pdfs.stock-transfer-delivery-note'
  surface_type: blade_view
  path: resources/views/pdfs/stock-transfer-delivery-note.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockTransfer
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - qty_received
  via: app/Http/Controllers/BackOffice/StockTransferPdfController.php
- surface: 'Action/Service: CreatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseOrder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - PurchaseOrderItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  - unit_id
  lines:
  - 73
  - 76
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
  - qty_bonus
  lines:
  - 16
  - 18
  - 29
  - 33
  - 44
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - ProductTierPrice
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - is_manual_override
  - price
  - pricing_tier_id
  - product_variant_id
  - qty_bonus
  - qty_received
  - unit_id
  lines:
  - 16
  - 17
  - 19
  - 58
  - 102
- surface: 'Action/Service: RevertPurchaseTransactionPosting'
  surface_type: action_service
  path: app/Actions/Procurement/RevertPurchaseTransactionPosting.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  matched_fields:
  - branch_id
  - qty_received
  lines:
  - 20
  - 45
  - 129
- surface: 'Action/Service: UpdatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseOrder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - PurchaseOrderItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - discount_type
  - discount_value
  - name
  - price
  - unit_id
  lines:
  - 66
  - 69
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
  - qty_bonus
  lines:
  - 17
  - 19
  - 21
  - 58
  - 89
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
  - child_variant_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  lines:
  - 3
  - 26
  - 28
  - 31
  - 32
new_screens: []
updated_at: '2026-12-09T00:11:05.949868+00:00'
---

# Transaksi Pembelian BO: Pilihan Satuan Aktif Selain Pieces & Sinkronisasi Qty Konversi

## 1. Problem & Goal
Memperbaiki kendala Sheet1 No 60 pada form **Transaksi Pembelian** Backoffice di mana dropdown `Satuan` hanya menampilkan `Pieces` karena filter `base_unit_id` terlalu ketat terhadap satuan master yang berdiri sendiri (`Set`, `Unit`, `Pack`, dll.), agar admin pembelian dapat memilih satuan aktif lain sesuai kebutuhan dengan perhitungan `qty_base` yang tetap akurat.

## 2. User Flow & Actors
1. Admin membuka Backoffice -> Transaksi Pembelian -> Buat / Edit Transaksi Pembelian pada cabang aktif.
2. Admin memilih produk/varian di tabel Daftar Barang Transaksi -> kolom `Satuan` otomatis terisi satuan default produk.
3. Admin membuka dropdown `Satuan` -> seluruh satuan aktif (`Pieces`, `Set`, `Unit`, `Pack`, serta satuan konversi jika ada) tampil dan dapat dipilih.
4. Admin memilih satuan selain `Pieces` dan mengisi Qty Diterima / Bonus -> `Qty Terkecil` (`qty_base`) terhitung otomatis, lalu simpan transaksi dan stok cabang aktif bertambah sesuai `qty_base`.

## 3. Data / Entity & Business Rules
- Master `units` saat ini menyimpan satuan berdiri sendiri (`Pieces`, `Set`, `Unit`, `Pack`) dengan `base_unit_id = null`, sehingga filter lama `where('id', $baseUnitId)->orWhere('base_unit_id', $baseUnitId)` membatasi dropdown hanya ke 1 satuan (`Pieces`).
- Query opsi `unit_id` pada `PurchaseTransactionForm` (dan `PurchaseOrderForm`) harus memuat semua `Unit::where('is_active', true)` dengan prioritas urutan: (1) satuan produk & satuan turunan dengan `base_unit_id` terkait, (2) seluruh satuan aktif lainnya secara alfabetis.
- Perhitungan `qty_base = round((qty_received + qty_bonus) * max(1, (float) $unit->conversion_factor), 2)` wajib sinkron antara UI Livewire (`afterStateUpdated`) dan backend Action (`CreatePurchaseTransaction` / `UpdatePurchaseTransaction`).
- Isolasi cabang: seluruh produk, stok (`ProductBranchStock`), harga cabang (`ProductBranchPrice`), dan transaksi pembelian tetap ketat ter-scope ke `branch_id` cabang aktif.

## 4. Affected Pages / Impact Map
`app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php`, `app/Filament/Resources/PurchaseTransactions/Tables/PurchaseTransactionsTable.php`, `app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php`, `app/Actions/PurchaseTransaction/CreatePurchaseTransaction.php`, dan `app/Actions/PurchaseTransaction/UpdatePurchaseTransaction.php`.

## 5. Edge Cases
- Produk lama yang belum punya `unit_id` (`null`) -> dropdown tetap menampilkan semua satuan aktif dan tidak error/kosong.
- Transaksi pembelian lama yang dibuka pada mode Edit/View dengan satuan yang kini non-aktif -> tetap menampilkan label satuan tersimpan (`getOptionLabelUsing`) agar data historis tidak rusak.
- Pengubahan satuan dari `Pieces` (factor 1) ke satuan isi banyak (mis. `Box (isi 12)`) lalu kembali ke `Set` (factor 1) -> `qty_base` selalu ter-recalculate akurat sebelum disimpan.

## 6. Acceptance Criteria & Test Plan
- [ ] Dropdown `Satuan` (`unit_id`) pada item repeater `PurchaseTransactionForm` (dan konsisten di `PurchaseOrderForm`) menampilkan seluruh satuan aktif dari master `units` (bukan hanya `Pieces`), dengan urutan satuan default produk & turunannya di atas lalu satuan aktif lainnya.
- [ ] Saat produk dipilih, satuan default produk (`product.unit_id`) tetap otomatis terisi, namun user dapat menggantinya ke satuan aktif lain (mis. `Set`, `Unit`, `Pack`, atau satuan kemasan dengan `conversion_factor > 1`).
- [ ] Saat satuan diubah atau qty diubah, `qty_base` (`Qty Terkecil`) otomatis dihitung ulang (`round((qty_received + qty_bonus) * conversion_factor, 2)`), dan label satuan konversi tetap menampilkan `(isi X)` bila `conversion_factor > 1`.
- [ ] Penyimpanan (`CreatePurchaseTransaction` & `UpdatePurchaseTransaction`) serta mode Edit/View memuat kembali `unit_id` yang dipilih dengan benar dan menambah/menyesuaikan `ProductBranchStock` pada `branch_id` cabang aktif tanpa memengaruhi cabang lain.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi transaksi pembelian dengan satuan non-Pieces (termasuk konversi `qty_base`) tersimpan akurat dan terisolasi per cabang.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
