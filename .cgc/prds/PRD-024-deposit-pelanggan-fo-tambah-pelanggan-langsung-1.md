---
id: PRD-024-deposit-pelanggan-fo-tambah-pelanggan-langsung-1
task_id: TASK-024
title: 'Deposit Pelanggan FO: Tambah Pelanggan Langsung & 1x Pakai (Ref. SQ) + Info
  Stok Katalog per Cabang'
mode: existing
entities:
- CustomerDeposit
- Customer
- Product
- ProductVariant
- ProductBranchStock
- Branch
fields:
- customer_id
- customer_name
- branch_id
- stock
- product_id
keywords:
- 'Deposit Pelanggan FO: Tambah Pelanggan Langsung & 1x Pakai (Ref. SQ) + Info Stok
  Katalog per Cabang'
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
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - stock
  lines:
  - 44
  - 68
  - 85
  - 86
  - 96
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  - SalesInvoice
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - discount_type
  - discount_value
  - name
  - price
  - sku
  - unit_id
  lines:
  - 29
  - 46
  - 55
  - 170
  - 171
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductVariant
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - customer_name
  - discount_type
  - discount_value
  - name
  - price
  - sku
  lines:
  - 30
  - 58
  - 150
  - 151
  - 167
- surface: 'Filament Resource: SalesQuotationsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Tables/SalesQuotationsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - customer_id
  - customer_name
  lines:
  - 40
  - 80
  - 86
  - 95
  - 99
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
  - name
  - product_id
  - type
  - unit_id
  lines:
  - 108
  - 121
- surface: 'Filament Resource: StockOpnameForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnames/Schemas/StockOpnameForm.php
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
  - name
  - sku
  - stock
  lines:
  - 86
  - 87
  - 103
  - 110
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Product
  - ProductVariant
  - Sale
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - category
  - customer_id
  - customer_name
  - discount_type
  - discount_value
  - is_active
  - name
  lines:
  - 38
  - 49
  - 174
  - 286
  - 435
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - name
  lines:
  - 33
  - 37
  - 43
  - 181
  - 209
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  - name
  - stock
  lines:
  - 86
  - 101
  - 119
  - 145
  - 158
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - CustomerDeposit
  - Product
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - is_active
  - name
  - phone
  - product_id
  lines:
  - 64
  - 218
  - 256
  - 315
  - 389
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - name
  lines:
  - 164
  - 291
  - 330
  - 385
  - 422
- surface: 'Livewire: PosSalesQuotations'
  surface_type: livewire_component
  path: app/Livewire/PosSalesQuotations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - ProductVariant
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - customer_name
  - discount_type
  - discount_value
  - name
  - phone
  - price
  lines:
  - 113
  - 124
  - 197
  - 232
  - 329
- surface: 'Livewire: PosServiceManagement'
  surface_type: livewire_component
  path: app/Livewire/PosServiceManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_name
  lines:
  - 96
  - 137
  - 183
  - 214
  - 215
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - name
  lines:
  - 147
  - 243
  - 346
  - 377
- surface: 'Livewire: StockOpnameTasks'
  surface_type: livewire_component
  path: app/Livewire/StockOpnameTasks.php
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
  - branch_id
  - cost_price
  - hpp
  - stock
  - type
  lines:
  - 151
  - 275
  - 277
  - 350
- surface: 'Livewire: WithDraftTransactions'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithDraftTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - PosHeldTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - customer_name
  - pricing_tier_id
  lines:
  - 41
  - 43
  - 56
  - 95
  - 112
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - PosHeldTransaction
  - Sale
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - customer_id
  - pricing_tier_id
  lines:
  - 176
  - 216
  - 272
  - 273
- surface: 'Blade View: filament.pages.reports.stock-list-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-list-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - stock
  via: app/Filament/Pages/Reports/StockListReport.php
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
  - customer_id
  via: app/Livewire/PosSalesQuotations.php
new_screens: []
updated_at: '2026-12-09T01:03:35.056006+00:00'
---

# Deposit Pelanggan FO: Tambah Pelanggan Langsung & 1x Pakai (Ref. SQ) + Info Stok Katalog per Cabang

## 1. Problem & Goal
Menyelesaikan kendala Sheet1 No 32 & No 33 pada menu **Deposit Pelanggan** Front Office (`PosCustomerDeposits`): (1) memudahkan kasir/sales menambahkan pelanggan baru langsung dari modal Buat Deposit Baru atau memakai **nama pelanggan 1 kali pakai** seperti pola pada Penawaran Harga (SQ), dan (2) menampilkan **jumlah stok tersedia di katalog (per cabang aktif)** saat memilih produk katalog pada modal deposit.

## 2. User Flow & Actors
1. Kasir/Sales membuka menu **Deposit Pelanggan** (`/pos/customer-deposits`) dan klik **Buat Deposit Baru**.
2. Pada kolom **Pelanggan**, user mengetik nama pelanggan:
   - Jika sudah ada di daftar -> klik pelanggan tersebut.
   - Jika belum ada -> user bisa klik **"Gunakan nama ini (1x Pakai)"** (seperti di Penawaran SQ) ATAU klik **"+ Simpan ke Master Pelanggan"** untuk mendaftarkan pelanggan baru langsung dari modal deposit.
3. User memilih **Produk yang Sudah Ada (Katalog)** dan mencari produk -> setiap hasil di dropdown katalog menampilkan **nama produk, harga cabang aktif, dan badge jumlah stok cabang aktif** (mis. `Stok: 12 pcs` / `Stok: 0`).
4. User menyimpan deposit -> nama pelanggan (terdaftar maupun 1x pakai) tampil rapi di tabel daftar deposit, pencarian, modal pelunasan, dan bukti cetak deposit.

## 3. Data / Entity & Business Rules
- Skema DB `customer_deposits`: ubah `customer_id` menjadi nullable FK (`nullOnDelete`) dan tambah kolom `customer_name` (`string(255)->nullable()`). Validasi input deposit wajib mensyaratkan salah satu: `customer_id` terisi ATAU `customer_name` tidak kosong.
- Quick-add pelanggan ke master dari modal deposit wajib melalui `App\Actions\Customer\CreateCustomer` (mematuhi Action Pattern) dengan nama (wajib) dan no HP (opsional).
- Pelanggan 1x pakai (`useCustomCustomerName`) menyimpan `customer_id = null` dan `customer_name = trim($customer_search)` tanpa membuat record baru di tabel `customers`.
- Jumlah stok katalog dihitung ketat dari `ProductBranchStock::where('branch_id', $activeBranchId)` untuk varian produk terkait (bukan stok global dan bukan stok cabang lain).
- Pencarian tabel deposit (`PosCustomerDeposits::render()`) harus mencari ke `customer_deposits.customer_name` selain relasi `customer.name` dan `customer.phone`.

## 4. Affected Pages / Impact Map
`database/migrations/*_add_customer_name_to_customer_deposits_table.php`, `app/Models/CustomerDeposit.php`, `app/Actions/CustomerDeposit/CreateCustomerDeposit.php`, `app/Actions/CustomerDeposit/UpdateCustomerDeposit.php`, `app/Actions/CustomerDeposit/SettleCustomerDeposit.php`, `app/Livewire/PosCustomerDeposits.php`, `resources/views/livewire/pos-customer-deposits/components/deposit-modal.blade.php`, `resources/views/livewire/pos-customer-deposits/components/deposits-table.blade.php`, `resources/views/livewire/pos-customer-deposits/components/settle-modal.blade.php`, dan template cetak/PDF bukti deposit terkait. Acuan pola UX: `app/Livewire/PosSalesQuotations.php` (`useCustomCustomerName`).

## 5. Edge Cases
- Pelunasan (`SettleCustomerDeposit`) atau pembatalan (`CancelCustomerDeposit`) deposit dengan pelanggan 1x pakai (`customer_id = null`) -> jurnal akuntansi (deskripsi/referensi) dan nota cetak tetap memakai `display_customer_name` tanpa crash null pointer.
- Produk dengan banyak varian di cabang aktif -> stok yang tampil di dropdown katalog adalah akumulasi stok seluruh varian aktif produk tersebut di `branch_id` aktif (atau per varian jika dipilih spesifik).
- Produk stok 0 di cabang aktif -> tetap dapat dipilih untuk deposit (karena pelanggan bisa DP/inden barang habis) namun diberi badge merah `Stok: 0 (Habis)` agar kasir/sales langsung tahu.
- Edit deposit lama milik pelanggan 1x pakai -> modal otomatis me-hydrate `customer_id = null` dan `customer_name` dengan badge `1x Pakai`.

## 6. Acceptance Criteria & Test Plan
- [ ] Migrasi `customer_deposits` menjadikan `customer_id` nullable dan menambahkan kolom `customer_name` (nullable string, aman *zero data loss* untuk data eksisting) serta helper/accessor `$deposit->display_customer_name` (`customer?->name ?: customer_name ?: 'Pelanggan Umum'`).
- [ ] Pada modal **Buat / Edit Deposit Baru** (`PosCustomerDeposits` & `deposit-modal.blade.php`), input pencarian pelanggan meniru pola **Penawaran Harga (SQ)** (`PosSalesQuotations`): user dapat memilih pelanggan eksisting, klik **"Gunakan nama ini (1x Pakai)"** (`customer_id = null`, `customer_name = teks ketikan`), atau klik **"+ Tambah ke Master Pelanggan"** (membuat `Customer` baru langsung di tempat lewat `CreateCustomer` Action lalu otomatis terpilih).
- [ ] Seluruh tampilan **Deposit Pelanggan** — tabel daftar, pencarian (`search` mencakup `customer_name`), modal pelunasan, pembatalan, dan cetak/PDF bukti deposit — mendukung penuh pelanggan 1x pakai (`customer_id = null`) tanpa null error.
- [ ] Pada modal **Buat / Edit Deposit Baru** (mode `Produk yang Sudah Ada (Katalog)`), setiap item pada dropdown katalog produk menampilkan **jumlah stok tersedia di cabang aktif** (`product_branch_stocks` ter-scope `branch_id` cabang aktif) dengan indikator warna (tersedia vs habis), dan info stok cabang aktif tetap tampil saat produk sudah dipilih.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi pembuatan deposit pelanggan 1x pakai, quick-add pelanggan ke master dari modal deposit, akurasi & isolasi stok katalog per cabang, serta pelunasan deposit pelanggan 1x pakai lulus 100%.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
