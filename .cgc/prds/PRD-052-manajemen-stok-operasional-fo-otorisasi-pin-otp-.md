---
id: PRD-052-manajemen-stok-operasional-fo-otorisasi-pin-otp-
task_id: TASK-052
title: Manajemen Stok Operasional FO, Otorisasi PIN/OTP POS & Kontrol Diskon Manual
  Produk
task_type: feature
mode: existing
entities:
- Sale
- SaleItem
- ProductBranchPrice
- PosActionOtp
- PosActionOtpLog
fields:
- operational_type
- is_operational_only
- allow_manual_discount
keywords:
- Manajemen Stok Operasional FO, Otorisasi PIN/OTP POS & Kontrol Diskon Manual Produk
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
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - product_variant_id
  - status
  lines:
  - 276
  - 278
- surface: 'Filament Page: ListSalesReturns'
  surface_type: filament_page
  path: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - id
  - invoice_number
  - reason
  - return_items
  - sale_id
  - status
  lines:
  - 34
  - 66
- surface: 'Filament Widget: PosActionOtpWidget'
  surface_type: filament_widget
  path: app/Filament/Widgets/PosActionOtpWidget.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PosActionOtp
  - PosActionOtpLog
  access_types:
  - READS
  matched_fields:
  - branch_id
  - code
  - expires_at
  lines:
  - 62
  - 70
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - customer_id
  - customer_name
  - discount_amount
  - discount_type
  - discount_value
  - grand_total
  lines:
  - 194
  - 228
  - 449
  - 1202
  - 1266
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - grand_total
  - notes
  - status
  lines:
  - 504
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - customer_id
  - invoice_date
  - invoice_number
  - payment_method
  - status
  lines:
  - 33
  - 37
  - 43
  - 188
  - 216
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cogs_total
  - grand_total
  - payment_method
  - quantity
  - sale_id
  - status
  lines:
  - 75
  - 87
  - 131
  - 148
  - 157
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - grand_total
  - invoice_date
  - invoice_number
  - notes
  - payment_method
  - status
  lines:
  - 164
  - 296
  - 335
  - 432
  - 472
- surface: 'Livewire: PosPaymentMethods'
  surface_type: livewire_component
  path: app/Livewire/PosPaymentMethods.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - payment_method
  lines:
  - 222
- surface: 'Livewire: PosReports'
  surface_type: livewire_component
  path: app/Livewire/PosReports.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  - sale_category
  - show_in_sales_report_default
  lines:
  - 76
  - 91
  - 231
  - 240
- surface: 'Livewire: PosReportsArAging'
  surface_type: livewire_component
  path: app/Livewire/PosReportsArAging.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_date
  lines:
  - 53
  - 73
  - 93
- surface: 'Livewire: PosReportsSales'
  surface_type: livewire_component
  path: app/Livewire/PosReportsSales.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - created_by
  - name
  - sale_category
  - sales_rep_id
  - show_in_sales_report_default
  lines:
  - 124
  - 139
  - 335
  - 339
  - 344
- surface: 'Livewire: PosSaleCategories'
  surface_type: livewire_component
  path: app/Livewire/PosSaleCategories.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - digit_length
  - end_alphabet
  - is_default
  - name
  - prefix
  - sale_category
  - sale_category_id
  lines:
  - 91
  - 148
  - 167
  - 185
  - 203
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - grand_total
  - invoice_date
  - invoice_number
  - notes
  - payment_method
  - status
  lines:
  - 147
  - 243
  - 346
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SalesDutyLog
  - SalesQueueMember
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - change_amount
  - closing_amount
  - customer_id
  - discount_amount
  - grand_total
  - invoice_date
  lines:
  - 177
  - 236
  - 253
- surface: 'Blade View: filament.components.sales-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/sales-return-partial-form.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - available_qty_for_return
  - customer
  - grand_total
  - id
  - invoice_date
  - invoice_number
  - items
  - quantity
  lines:
  - 13
  - 14
  - 18
  - 28
  via: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
- surface: 'Blade View: filament.focus-products.activity-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/activity-tab.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - created_at
  - dismissal_note
  - dismissedBy
  - dismissed_at
  - focusedBy
  - focused_at
  - note
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.focus-products.sales-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/sales-tab.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - discount_amount
  - last_sale_date
  - quantity
  - sale
  - total_amount
  - total_price
  - total_qty
  - unit_price
  lines:
  - 46
  - 49
  - 52
  - 55
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.focus-products.stock-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/stock-tab.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - aging_days
  - created_at
  - hpp
  - oldest_batch_date
  - quantity
  - reference_id
  - reference_type
  - type
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.widgets.pos-action-otp-widget'
  surface_type: blade_view
  path: resources/views/filament/widgets/pos-action-otp-widget.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PosActionOtp
  - PosActionOtpLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - action
  - branch
  - invoice_number
  - recentLogs
  - sale_id
  - used_at
  - user
  via: app/Filament/Widgets/PosActionOtpWidget.php
new_screens: []
updated_at: '2026-12-24T13:40:10.313723+00:00'
---

# Manajemen Stok Operasional FO, Otorisasi PIN/OTP POS & Kontrol Diskon Manual Produk

## 1. Problem & Goal
Menyediakan manajemen pengeluaran stok operasional di Front Office (Operasional Toko, Complimentary, CSR) dengan otorisasi PIN/OTP Backoffice, kontrol toggle ON/OFF diskon manual per cabang, pemisahan Laporan Manajemen Operasional, serta cetak rincian/invoice operasional bernilai nominal harga jual.

## 2. User Flow & Actors
1. Back Office mengaktifkan/menonaktifkan toggle Diskon Manual POS per cabang.
2. Kasir POS menandai item sebagai Operasional Toko / Complimentary / CSR atau memberi diskon 100%.
3. Jika semua item Operasional, klik Konfirmasi Operasional -> input PIN/OTP (Owner bypass). Jika mix/diskon 100%, selesaikan input bayar -> input PIN/OTP (Owner bypass).
4. Lihat laporan terpisah di Laporan Manajemen Operasional dan cetak HTML/PDF Rincian Invoice Operasional.

## 3. Data / Entity & Business Rules
- sales.is_operational_only (boolean, default false, indexed).
- sale_items.operational_type (string 32 nullable: operasional_toko, complimentary, csr).
- product_branch_prices.allow_manual_discount (boolean, default true, scoped per branch_id).
- Jurnal COGS operasional masuk ke 611901001 BEBAN OPERASIONAL STOK, bukan 511501001 HPP.
- Komisi sales mengecualikan transaksi is_operational_only.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Toggle Diskon Manual POS bekerja terisolasi per cabang (default ON).
- Item Operasional (Operasional Toko, Complimentary, CSR) dapat dipilih di POS dan men-nol-kan tagihan item.
- Keranjang 100% Operasional langsung konfirmasi + PIN/OTP tanpa modal pembayaran.
- Non-owner wajib OTP 6 digit Backoffice untuk Operasional & Diskon 100%; Owner bypass.
- Transaksi 100% Operasional hanya tampil di Laporan Manajemen Operasional.
- Transaksi Mix tampil di Laporan Penjualan dengan badge operasional & Rp 0, dan item operasionalnya masuk Laporan Manajemen Operasional.
- Cetak HTML/PDF Rincian Invoice Operasional menampilkan nilai nominal harga jual barang operasional.
- Stok terpotong FIFO, COGS operasional didebit ke Beban Operasional Stok (611901001), dan tidak masuk komisi sales.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat migrasi dan perbarui model Sale, SaleItem, ProductBranchPrice, ProductVariant
- [ ] Tambah toggle ON/OFF Diskon Manual POS per cabang di Back Office Products
- [ ] Buat Action VerifyPosCheckoutOtp untuk validasi & audit log OTP checkout
- [ ] Tambah kontrol Pilih Operasional, kunci diskon manual, dan modal OTP/konfirmasi operasional di POS
- [ ] Perbarui CreatePOSSale, UpdatePOSSale, dan CalculateSaleCommission
- [ ] Perbarui Laporan Penjualan, buat Laporan Manajemen Operasional, dan cetak HTML/PDF Invoice Operasional
- [ ] Tulis Feature test multi-cabang dan jalankan regresi terkait
