---
id: PRD-040-migrasi-perhitungan-hpp-cogs-dari-weighted-avera
task_id: TASK-040
title: Migrasi Perhitungan HPP & COGS dari Weighted Average ke FIFO (Per Cabang)
mode: existing
entities:
- InventoryFifoLayer
- StockMovementFifoAllocation
- StockMovement
- ProductBranchStock
- ProductBranchPrice
- PurchaseTransaction
- Sale
- SaleItem
- SalesInvoice
- SalesReturn
- PurchaseReturn
- StockTransfer
- StockTransferItem
- InventoryMutation
- StockOpname
- PricingTier
fields:
- hpp
- unit_cost
- total_cost
- qty_initial
- qty_remaining
- received_at
- cogs_total
- unit_hpp
keywords:
- Migrasi Perhitungan HPP & COGS dari Weighted Average ke FIFO (Per Cabang)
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
- surface: 'Blade View: backoffice.products.stock-movements-table'
  surface_type: blade_view
  path: resources/views/backoffice/products/stock-movements-table.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  - unit_cost
  via: app/Filament/Resources/Products/Schemas/ProductForm.php
- surface: 'Blade View: filament.focus-products.stock-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/stock-tab.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Sale
  - SaleItem
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  - unit_cost
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Export/Report: GenerateStockMovementReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateStockMovementReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockMovement
  access_types:
  - READS
  matched_fields:
  - hpp
  - unit_cost
  lines:
  - 37
- surface: 'Action/Service: SettleCustomerDeposit'
  surface_type: action_service
  path: app/Actions/CustomerDeposit/SettleCustomerDeposit.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockMovement
  access_types:
  - WRITES
  matched_fields:
  - hpp
  - unit_cost
  lines:
  - 157
  - 172
- surface: 'Action/Service: ProcessDeliveryOrderShipped'
  surface_type: action_service
  path: app/Actions/DeliveryOrder/ProcessDeliveryOrderShipped.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockMovement
  access_types:
  - WRITES
  matched_fields:
  - hpp
  - unit_cost
  lines:
  - 23
  - 40
- surface: 'Action/Service: GetProductHppHistory'
  surface_type: action_service
  path: app/Actions/Inventory/GetProductHppHistory.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockMovement
  access_types:
  - READS
  matched_fields:
  - hpp
  - unit_cost
  lines:
  - 33
- surface: 'Action/Service: ProcessInventoryMutationReceived'
  surface_type: action_service
  path: app/Actions/InventoryMutation/ProcessInventoryMutationReceived.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - InventoryMutation
  - ProductBranchStock
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - hpp
  - receiver_branch_id
  - sender_branch_id
  - status
  - unit_cost
  lines:
  - 3
  - 17
  - 20
  - 31
  - 39
- surface: 'Action/Service: ProcessInventoryMutationTransit'
  surface_type: action_service
  path: app/Actions/InventoryMutation/ProcessInventoryMutationTransit.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - InventoryMutation
  - ProductBranchStock
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - hpp
  - sender_branch_id
  - status
  - unit_cost
  lines:
  - 3
  - 17
  - 20
  - 30
  - 48
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductBranchPrice
  - ProductBranchStock
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - created_by
  - description
  - discount
  - discount_type
  - discount_value
  - down_payment_amount
  - grand_total
  lines:
  - 16
  - 17
  - 19
  - 58
  - 102
- surface: 'Action/Service: ImportProducts'
  surface_type: action_service
  path: app/Actions/Product/ImportProducts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - hpp
  - unit_cost
  lines:
  - 496
  - 499
  - 530
  - 533
  - 550
- surface: 'Action/Service: PostPurchaseReturn'
  surface_type: action_service
  path: app/Actions/Purchases/PostPurchaseReturn.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - PurchaseReturn
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - created_by
  - hpp
  - refund_account_id
  - replacement_status
  - return_no
  - return_type
  - status
  lines:
  - 19
  - 20
  - 22
  - 35
  - 45
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductBranchStock
  - Sale
  - SaleItem
  - SalePayment
  - SalesQuotation
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - cash_session_id
  - censor_prices
  - change_amount
  - created_by
  - customer_id
  - description
  lines:
  - 26
  - 28
  - 57
  - 68
  - 90
- surface: 'Action/Service: PostSalesInvoice'
  surface_type: action_service
  path: app/Actions/Sales/PostSalesInvoice.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - SalesInvoice
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - created_by
  - discount_amount
  - grand_total
  - hpp
  - invoice_date
  - invoice_number
  - journal_entry_id
  lines:
  - 20
  - 21
  - 23
  - 33
  - 48
- surface: 'Action/Service: PostSalesReturn'
  surface_type: action_service
  path: app/Actions/Sales/PostSalesReturn.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - SalesReturn
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - created_by
  - hpp
  - return_number
  - status
  - total_refund
  - unit_cost
  lines:
  - 19
  - 20
  - 22
  - 36
  - 49
- surface: 'Action/Service: UpdatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/UpdatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductBranchStock
  - Sale
  - SaleItem
  - SalePayment
  - StockMovement
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - censor_prices
  - change_amount
  - created_by
  - customer_id
  - description
  - discount_amount
  lines:
  - 23
  - 25
  - 27
  - 61
  - 73
- surface: 'Action/Service: ProcessStockOpnameComplete'
  surface_type: action_service
  path: app/Actions/StockOpname/ProcessStockOpnameComplete.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - StockMovement
  - StockOpname
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - hpp
  - notes
  - opname_number
  - status
  - unit_cost
  lines:
  - 3
  - 17
  - 20
  - 31
  - 48
new_screens: []
updated_at: '2026-12-13T00:40:59.845993+00:00'
---

# Migrasi Perhitungan HPP & COGS dari Weighted Average ke FIFO (Per Cabang)

## 1. Problem & Goal
Saat ini ERP menghitung HPP memakai Weighted Average pada kolom tunggal `product_branch_stocks.hpp` & `product_branch_prices.hpp`. Dampaknya, ketika produk yang masih memiliki stok lama ber-HPP lebih rendah menerima pembelian baru dengan harga lebih tinggi (termasuk ongkir), nilai HPP tercampur menjadi lebih rendah dari harga beli terbaru (contoh pada MEDELI AKX10-S, AKX10, DHS-30, NUX DP-2000, ORPHEE QA140/TX630), dan laporan COGS/persediaan tidak mencerminkan urutan biaya barang masuk sebenarnya.

Tujuan: Mengubah seluruh mesin valuasi stok, COGS penjualan, transfer antar cabang, dan laporan persediaan ke metode **FIFO (First-In, First-Out)** terisolasi per cabang, dengan replay migrasi penuh dari histori awal, sementara nilai display `HPP` & `PricingTier` (mode Ikut HPP) memakai harga batch masuk terakhir agar tidak tertarik turun oleh stok lama.

## 2. User Flow & Actors
1. Admin/Gudang memposting Pembelian (`PurchaseTransaction`): sistem membuat layer FIFO baru (`qty_initial`, `qty_remaining`, `unit_cost` netto + proporsi ongkir/biaya header), memperbarui display `hpp` cabang ke harga batch terbaru, dan memperbarui `PricingTier` yang mengikuti HPP.
2. Kasir melakukan Penjualan POS / Admin memposting `SalesInvoice` / DO / Deposit: sistem mengonsumsi layer FIFO tertua (`ORDER BY received_at ASC, id ASC`), menyimpan total COGS FIFO ke `sale_items` & `StockMovement`, lalu memposting jurnal COGS = total biaya layer terpakai.
3. Admin membuat & menerima Transfer Antar Cabang (`StockTransfer`): form transfer mempreview total/rata-rata biaya dari layer FIFO aktif cabang asal; saat Terima Barang (`CompleteStockTransfer`), cabang asal memotong layer tertua dan cabang penerima mencatat **layer-layer FIFO terpisah sesuai batch asalnya**.
4. Owner/Accounting membuka Laporan Persediaan Akhir & Audit HPP Produk: melihat total valuasi riil dari sisa layer aktif (`SUM(qty_remaining * unit_cost)`), daftar batch FIFO aktif, dan riwayat konsumsi batch tiap transaksi.

## 3. Data / Entity & Business Rules
1. Tabel `inventory_fifo_layers` (`branch_id`, `product_variant_id`, `qty_initial`, `qty_remaining`, `unit_cost`, `received_at`, `source_type`, `source_id`, `stock_movement_id`, `notes`) dengan index `(branch_id, product_variant_id, qty_remaining, received_at, id)`.
2. Tabel `stock_movement_fifo_allocations` (`stock_movement_id`, `fifo_layer_id`, `branch_id`, `product_variant_id`, `quantity`, `unit_cost`, `total_cost`) untuk mengaitkan setiap mutasi keluar ke batch FIFO yang dikonsumsi.
3. Tambahan kolom `unit_hpp` & `cogs_total` pada `sale_items` dan `sales_invoice_items` untuk snapshot COGS historis per baris penjualan.
4. Aturan Display vs FIFO:
   - Barang keluar selalu memotong layer paling lama (`ORDER BY received_at ASC, id ASC`) dan membukukan COGS sesuai biaya layer yang terpakai.
   - Kolom `hpp` di `product_branch_stocks`, `product_branch_prices`, dan patokan `PricingTier` mode Ikut HPP diperbarui ke **harga batch masuk terakhir (`latest_unit_cost`)** agar tidak tertarik turun oleh stok lama, dan tetap terisolasi penuh per `branch_id`.
5. Transfer Antar Cabang (`StockTransfer` & `InventoryMutation`):
   - Cabang pengirim memotong batch FIFO tertua; cabang penerima mencatat **layer-layer FIFO terpisah sesuai rincian batch asal** dengan timestamp penerimaan agar FIFO lokal cabang penerima tetap urut.
6. Backfill Replay Penuh:
   - Replay seluruh `stock_movements` kronologis per `(branch_id, product_variant_id)` untuk membangun layer & alokasi historis, memperbarui `sale_items.cogs_total`, menyesuaikan `hpp` display ke batch masuk terbaru, serta menyelaraskan jurnal COGS historis yang terdampak.

## 4. Affected Pages / Impact Map
- Pembelian: PostPurchaseTransaction, RevertPurchaseTransactionPosting, PurchaseTransactionResource
- Penjualan & Retur: CreatePOSSale, UpdatePOSSale, DeletePOSSale, PostSalesInvoice, PostSalesReturn, SettleCustomerDeposit
- Transfer & Mutasi: StockTransferResource (preview unit_cost FIFO), CompleteStockTransfer (konsumsi FIFO asal + multi-layer penerima), RevertStockTransferEffects, ProcessInventoryMutationTransit, ProcessInventoryMutationReceived
- Opname, DO & Katalog: ProcessStockOpnameComplete, ProcessDeliveryOrderShipped, CreateProduct, UpdateProduct, ImportProducts, RestoreBranchPricesFromExcel, UpdateProductVariantTierPrices
- Laporan & Dashboard: EndingInventoryReport, GetProductHppHistory (modal daftar batch aktif + mutasi), GenerateStockListReport, GenerateStockMovementReport, ReportHelper, GetOwnerDashboardData, PosBranchPerformance

## 5. Edge Cases
- Selisih Qty Terima Transfer (`shortage`/`excess`): jika `qty_received < qty_sent`, cabang tujuan menerima `qty_received` dari alokasi layer awal; jika `qty_received > qty_sent`, kelebihan masuk memakai `unit_cost` layer terakhir.
- Edit/Hapus POS (`UpdatePOSSale`, `DeletePOSSale`) & Rollback Transfer (`RevertStockTransferEffects`): wajib memulihkan `qty_remaining` tepat ke `fifo_layer_id` asal via `stock_movement_fifo_allocations`, bukan membuat layer baru.
- Rollback Pembelian (`RevertPurchaseTransactionPosting`): jika ada layer dari pembelian tsb yang sudah terkonsumsi (`qty_remaining < qty_initial`), blokir rollback dengan `InvalidArgumentException` yang jelas; jika masih utuh, hapus layer dan pulihkan display `hpp` ke layer masuk sebelumnya.
- Retur Penjualan (`PostSalesReturn`): kembalikan qty ke layer asal nota `sale_id` (atau buat layer baru senilai `unit_hpp` item penjualan asal bila layer asal sudah terhapus).
- Penjualan/Opname keluar saat layer FIFO kosong (stok 0 / minus non-POS): fallback ke `unit_cost` layer terakhir / `branchStock.hpp` / `variant.cost_price`.
- Produk dengan stok awal ber-`hpp = 0` (mis. bonus/import): layer dibuat dengan `unit_cost = 0` dan tetap mengikuti urutan FIFO tanpa error pembagian nol; item non-fisik (`service`) dikecualikan.
- Isolasi 2 cabang: konsumsi/penambahan layer & pembaruan display `hpp` hanya menyentuh `branch_id` terkait.

## 6. Acceptance Criteria & Test Plan
1. Pembelian baru tidak mencampur/menurunkan HPP stok lama: setiap pembelian membentuk batch FIFO baru, dan barang keluar (POS, SalesInvoice, Transfer, Mutasi, Opname Defisit, Retur Beli, DO, Deposit) mengonsumsi batch tertua terlebih dahulu (ORDER BY received_at ASC, id ASC).
2. Nilai `hpp` di ProductBranchStock/ProductBranchPrice (display katalog & PricingTier mode Ikut HPP) menggunakan harga batch masuk terbaru (`latest_unit_cost`), sementara COGS penjualan & valuasi persediaan akhir tetap memakai layer FIFO murni.
3. Transfer Antar Cabang (`StockTransfer` & `InventoryMutation`) mengonsumsi layer tertua di cabang pengirim, mempreview total biaya FIFO di UI saat input qty, dan mencatat layer-layer FIFO terpisah sesuai batch asalnya di cabang penerima.
4. Edit/Hapus POS (`UpdatePOSSale`, `DeletePOSSale`) dan Rollback Transfer (`RevertStockTransferEffects`) mengembalikan qty persis ke batch asal melalui `stock_movement_fifo_allocations`; `RevertPurchaseTransactionPosting` memblokir rollback jika batch pembelian sudah terpakai keluar.
5. Laporan (`EndingInventoryReport`, `GetProductHppHistory`, `GenerateStockListReport`, `GenerateStockMovementReport`, `ReportHelper`, `OwnerDashboard`, `PosBranchPerformance`) memakai valuasi sisa layer FIFO (`SUM(qty_remaining * unit_cost)`), menampilkan rincian batch FIFO aktif, dan menghitung profit dari COGS FIFO historis transaksi.
6. Migrasi/backfill replay historis berjalan aman (0 selisih negatif) dan menyesuaikan jurnal COGS transaksi historis yang berbeda, serta seluruh data & test terisolasi ketat per `branch_id` (skenario 2 cabang).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
