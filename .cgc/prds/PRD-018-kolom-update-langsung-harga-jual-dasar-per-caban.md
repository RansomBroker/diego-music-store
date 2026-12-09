---
id: PRD-018-kolom-update-langsung-harga-jual-dasar-per-caban
task_id: TASK-018
title: Kolom & Update Langsung Harga Jual Dasar (Per Cabang) di Transaksi Pembelian
  BO
mode: existing
entities:
- PurchaseTransaction
- PurchaseTransactionDetail
- ProductVariant
- ProductBranchPrice
- Branch
fields:
- selling_price
- price
- branch_id
keywords:
- Kolom & Update Langsung Harga Jual Dasar (Per Cabang) di Transaksi Pembelian BO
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
  - price
  lines:
  - 51
  - 174
  - 284
  - 381
  - 461
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  lines:
  - 278
  - 292
  - 297
  - 310
  - 338
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  lines:
  - 422
  - 436
  - 441
  - 454
  - 482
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
  - price
  lines:
  - 435
  - 524
  - 850
  - 923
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
  - price
  lines:
  - 74
  - 155
  - 262
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CustomerDeposit
  access_types:
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 64
  - 315
  - 389
  - 411
  - 434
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
  - price
  lines:
  - 21
  - 37
  - 39
  - 125
  - 181
- surface: 'Blade View: backoffice.purchase-orders.print'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/print.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Http/Controllers/BackOffice/PurchaseOrderPrintController.php
- surface: 'Blade View: backoffice.sales-invoices.print'
  surface_type: blade_view
  path: resources/views/backoffice/sales-invoices/print.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesInvoice
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Http/Controllers/BackOffice/SalesInvoicePrintController.php
- surface: 'Blade View: filament.pages.reports.purchase-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseTransaction
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Filament/Pages/Reports/PurchaseReport.php
- surface: 'Blade View: livewire.pos-sales-quotations'
  surface_type: blade_view
  path: resources/views/livewire/pos-sales-quotations.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductVariant
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Livewire/PosSalesQuotations.php
- surface: 'Blade View: pos.sales-quotation-pdf'
  surface_type: blade_view
  path: resources/views/pos/sales-quotation-pdf.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Http/Controllers/POS/SalesQuotationPdfController.php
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
  - price
  lines:
  - 428
- surface: 'Action/Service: CreateCustomerDeposit'
  surface_type: action_service
  path: app/Actions/CustomerDeposit/CreateCustomerDeposit.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CustomerDeposit
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - price
  lines:
  - 3
  - 22
  - 71
  - 72
  - 130
new_screens: []
updated_at: '2026-12-08T02:01:26.942477+00:00'
---

# Kolom & Update Langsung Harga Jual Dasar (Per Cabang) di Transaksi Pembelian BO

## 1. Problem & Goal
Menambahkan kolom **Harga Jual Dasar** pada baris item Transaksi Pembelian di Backoffice agar admin dapat melihat sekaligus memperbarui harga jual dasar produk cabang aktif secara langsung saat menginput transaksi pembelian, tanpa perlu membuka menu Master Produk secara terpisah.

## 2. User Flow & Actors
1. Admin membuka Backoffice -> Transaksi Pembelian -> Tambah / Edit Transaksi.
2. Saat memilih produk (atau menarik item dari PO), kolom **Harga Jual Dasar** otomatis terisi harga jual dasar produk di cabang aktif saat ini.
3. Admin dapat langsung mengubah angka Harga Jual Dasar di baris item tersebut (mis. karena harga beli naik) lalu menyimpan transaksi.
4. Sistem menyimpan `selling_price` di detail pembelian sekaligus langsung memperbarui harga jual dasar produk di `product_branch_prices` milik cabang aktif tersebut.

## 3. Data / Entity & Business Rules
- Migrasi `purchase_transaction_details`: tambah kolom `selling_price` (`unsignedBigInteger` nullable) — zero data loss.
- Wajib mematuhi `GR-AUTO-BRANCH-PRICING`: auto-fill via `$variant->priceForBranch($branchId)` dan update via `ProductBranchPrice::updateOrCreate(['product_variant_id' => ..., 'branch_id' => $branchId], ['price' => $sellingPrice])` di dalam `DB::transaction()`.
- Harga jual cabang lain (`branch_id != $tx->branch_id`) dilarang ikut berubah.
- Harga jual dasar tidak masuk kalkulasi subtotal/HPP/jurnal pembelian (jurnal pembelian tetap memakai harga beli + ongkir).

## 4. Affected Pages / Impact Map
`app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php`, `resources/views/backoffice/purchase-transactions/items-table-header.blade.php` (atau header repeater terkait), `app/Actions/Procurement/CreatePurchaseTransaction.php`, `app/Actions/Procurement/UpdatePurchaseTransaction.php`, `app/Models/PurchaseTransactionDetail.php`, dan migrasi kolom `selling_price`.

## 5. Edge Cases
- `selling_price` dikosongkan / 0 -> tidak menimpa harga jual cabang eksisting menjadi 0.
- Transaksi Pembelian dimuat dari rujukan PO (`po_id`) -> `selling_price` tiap baris otomatis terisi `$variant->priceForBranch($po->branch_id)`.
- Shared SKU di Cabang A & B -> update harga jual saat pembelian di Cabang A hanya memperbarui `product_branch_prices` Cabang A.
- Input nominal ribuan memakai pemisah titik (`1.500.000`) -> di-parse bersih menjadi integer `1500000`.

## 6. Acceptance Criteria & Test Plan
- [ ] Pada repeater item di `PurchaseTransactionForm` (Backoffice Transaksi Pembelian), ditambahkan kolom **Harga Jual Dasar** (autoformat Rupiah via `RupiahStateCast`) yang otomatis terisi nilai `$variant->priceForBranch($branchId)` saat produk dipilih atau PO dimuat.
- [ ] Nilai `selling_price` disimpan di `purchase_transaction_details.selling_price` (kolom nullable bigint) untuk jejak histori harga jual saat pembelian.
- [ ] Saat transaksi pembelian disimpan (`CreatePurchaseTransaction` / `UpdatePurchaseTransaction` / `PostPurchaseTransaction`), jika `selling_price` diisi (> 0) dan berbeda dari harga jual cabang saat ini, sistem langsung memperbarui `product_branch_prices.price` **khusus untuk `branch_id` transaksi pembelian tersebut** (tanpa menimpa harga jual cabang lain untuk shared SKU!).
- [ ] Jika varian eksklusif hanya dimiliki 1 cabang (tidak dipakai cabang lain), `product_variants.price` juga disinkronkan agar konsisten.
- [ ] Perubahan `selling_price` tidak memengaruhi perhitungan `subtotal` / `grand_total` / jurnal akuntansi pembelian (yang tetap memakai harga beli `price`).
- [ ] Feature test 2 cabang (Cabang A vs Cabang B dengan shared SKU) membuktikan update Harga Jual Dasar saat input Transaksi Pembelian di Cabang A langsung mengubah `priceForBranch(Cabang A)` tanpa mengubah `priceForBranch(Cabang B)` lulus 100%.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
