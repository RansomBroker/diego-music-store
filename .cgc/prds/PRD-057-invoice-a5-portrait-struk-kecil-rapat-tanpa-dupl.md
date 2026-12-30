---
id: PRD-057-invoice-a5-portrait-struk-kecil-rapat-tanpa-dupl
task_id: TASK-057
title: Invoice A5 Portrait, Struk Kecil Rapat Tanpa Duplikat & Nama Toko Tunggal
task_type: improvement
mode: existing
entities:
- ReceiptSetting
- Sale
- SalesInvoice
fields:
- paper_width
- category_settings
- store_display_name
keywords:
- Invoice A5 Portrait, Struk Kecil Rapat Tanpa Duplikat & Nama Toko Tunggal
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
- surface: 'Filament Resource: ReceiptSettingForm'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 23
  - 25
  - 30
  - 128
  - 132
- surface: 'Filament Resource: ReceiptSettingsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Tables/ReceiptSettingsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 73
  - 74
- surface: 'Livewire: PosReceiptSettings'
  surface_type: livewire_component
  path: app/Livewire/PosReceiptSettings.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 44
  - 52
  - 55
  - 91
  - 103
- surface: 'Export/Report: ProvisionBranchReceiptSetting'
  surface_type: export_report
  path: app/Actions/Branch/ProvisionBranchReceiptSetting.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  - WRITES
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 11
  - 15
  - 17
  - 18
- surface: 'Export/Report: UpdateReceiptSettings'
  surface_type: export_report
  path: app/Actions/Setting/UpdateReceiptSettings.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 15
  - 17
  - 20
  - 33
- surface: 'Action/Service: UpdateBarcodePrintSettings'
  surface_type: action_service
  path: app/Actions/Setting/UpdateBarcodePrintSettings.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - category_settings
  - paper_width
  - store_display_name
  lines:
  - 13
  - 16
  - 19
  - 50
  - 56
- surface: 'Blade View: pos.receipt-draft'
  surface_type: blade_view
  path: resources/views/pos/receipt-draft.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - paper_width
  - store_display_name
  lines:
  - 2
  - 4
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: pos.service-ticket'
  surface_type: blade_view
  path: resources/views/pos/service-ticket.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - paper_width
  - store_display_name
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: backoffice.receipt-settings.live-preview'
  surface_type: blade_view
  path: resources/views/backoffice/receipt-settings/live-preview.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - paper_width
  via: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
- surface: 'Blade View: pos.operational-invoice'
  surface_type: blade_view
  path: resources/views/pos/operational-invoice.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - store_display_name
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - paper_width
  lines:
  - 2
  - 3
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Controller: PublicServiceTrackingController'
  surface_type: controller
  path: app/Http/Controllers/PublicServiceTrackingController.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - store_display_name
  lines:
  - 35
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
- surface: 'Filament Resource: ReceiptSettingResource'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/ReceiptSettingResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: SalesInvoiceResource'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/SalesInvoiceResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SalesInvoice
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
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
  - due_date
  - invoice_date
  - invoice_number
  - notes
  lines:
  - 29
  - 46
  - 55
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
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQueueMember
  - SalesQuotation
  access_types:
  - LISTENS_EVENT
  - READS
  matched_fields:
  - activeCategory
  - activeSessionInfo
  - addToCart
  - autoSaveDraft
  - availableCategories
  - branchStocks
  - branch_id
  - branches
  lines:
  - 212
  - 246
  - 485
  - 1243
  - 1309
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
  - is_operational_only
  - payment_method
  - status
  lines:
  - 33
  - 37
  - 43
  - 188
  - 216
new_screens: []
updated_at: '2026-12-29T23:58:58.366970+00:00'
---

# Invoice A5 Portrait, Struk Kecil Rapat Tanpa Duplikat & Nama Toko Tunggal

## 1. Problem & Goal
Perbaiki invoice besar agar menggunakan A5 Portrait per halaman, rapatkan struk kecil dan hapus elemen duplikat (Subtotal dobel, Umum/Walk-in, kotak Sales terpisah, footer digital POS), serta hilangkan nama toko ganda pada header semua dokumen cetak & preview.

## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Invoice besar default & cetak ke A5 Portrait (148 x 210 mm) per halaman dengan pagination rapi (thead berulang, summary/ttd tidak terpotong).
- Header struk/bill/invoice/penawaran/preview maksimal 1 nama toko; jika logo aktif & store_display_name kosong di ReceiptSetting, cukup tampilkan logo + alamat + telp.
- Struk kecil lebih rapat, tanpa Pelanggan Umum/Walk-in, tanpa Subtotal jika sama dengan Total, Sales digabung ke blok pembayaran tanpa kotak terpisah, dan tampilkan Anda Hemat bila ada diskon.
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps

