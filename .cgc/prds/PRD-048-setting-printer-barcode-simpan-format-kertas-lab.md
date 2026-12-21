---
id: PRD-048-setting-printer-barcode-simpan-format-kertas-lab
task_id: TASK-048
title: Setting Printer Barcode & Simpan Format Kertas & Label per Cabang
task_type: feature
mode: existing
entities:
- ReceiptSetting
- PosBarcodePrint
- PosReceiptSettings
fields:
- category_settings.barcode
keywords:
- Setting Printer Barcode & Simpan Format Kertas & Label per Cabang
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
- surface: 'Filament Resource: ReceiptSettingForm'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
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
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - name
  - paper_width
  - show_cashier
  lines:
  - 23
  - 25
  - 30
  - 158
  - 190
- surface: 'Filament Resource: ReceiptSettingsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Tables/ReceiptSettingsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch.name
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - paper_width
  - show_logo
  - show_tax_details
  lines:
  - 73
  - 74
- surface: 'Livewire: PosReceiptSettings'
  surface_type: livewire_component
  path: app/Livewire/PosReceiptSettings.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - show_cashier
  - show_customer
  lines:
  - 43
  - 61
  - 73
  - 89
  - 105
- surface: 'Blade View: backoffice.receipt-settings.live-preview'
  surface_type: blade_view
  path: resources/views/backoffice/receipt-settings/live-preview.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - address
  - footer_text
  - header_text
  - invoice_footer_notes
  - logo_path
  - logo_size
  - paper_width
  - resolved_footer
  lines:
  - 9
  - 23
  via: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
- surface: 'Blade View: livewire.pos-receipt-settings.components.settings-form'
  surface_type: blade_view
  path: resources/views/livewire/pos-receipt-settings/components/settings-form.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  lines:
  - 12
  - 33
  - 72
- surface: 'Blade View: pos.receipt-draft'
  surface_type: blade_view
  path: resources/views/pos/receipt-draft.blade.php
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
  - 2
  - 4
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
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
  - 2
  - 3
- surface: 'Blade View: pos.service-ticket'
  surface_type: blade_view
  path: resources/views/pos/service-ticket.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch
  - branch_id
  - created_at
  - customer_name
  - customer_phone
  - device_name
  - footer_text
  - getCategoryConfig
  lines:
  - 2
  - 3
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: public-service-tracking'
  surface_type: blade_view
  path: resources/views/public-service-tracking.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - additional_charges
  - amount
  - branch
  - complaint
  - created_at
  - customer_name
  - device_name
  - estimated_cost
  via: app/Http/Controllers/PublicServiceTrackingController.php
- surface: 'Blade View: reports.stock-opname-assignment-pdf'
  surface_type: blade_view
  path: resources/views/reports/stock-opname-assignment-pdf.blade.php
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
  - 27
- surface: 'Export/Report: ProvisionBranchReceiptSetting'
  surface_type: export_report
  path: app/Actions/Branch/ProvisionBranchReceiptSetting.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - show_cashier
  - show_customer
  lines:
  - 11
  - 15
  - 17
  - 18
- surface: 'Export/Report: SendWhatsAppReceipt'
  surface_type: export_report
  path: app/Actions/Notification/SendWhatsAppReceipt.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  - footer_text
  lines:
  - 61
  - 103
- surface: 'Export/Report: GenerateSalesQuotationPdf'
  surface_type: export_report
  path: app/Actions/Sales/GenerateSalesQuotationPdf.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 13
  - 27
  - 30
- surface: 'Export/Report: UpdateReceiptSettings'
  surface_type: export_report
  path: app/Actions/Setting/UpdateReceiptSettings.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - show_cashier
  - show_customer
  lines:
  - 15
  - 17
  - 20
  - 33
- surface: 'Export/Report: GenerateStockTransferDeliveryNotePdf'
  surface_type: export_report
  path: app/Actions/StockTransfer/GenerateStockTransferDeliveryNotePdf.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 40
  - 55
  - 58
- surface: 'Export/Report: ReceiptFormatterHelper'
  surface_type: export_report
  path: app/Helpers/ReceiptFormatterHelper.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 14
  - 16
- surface: 'Export/Report: POSReceiptController'
  surface_type: export_report
  path: app/Http/Controllers/POS/POSReceiptController.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 60
  - 74
  - 162
- surface: 'Controller: PublicServiceTrackingController'
  surface_type: controller
  path: app/Http/Controllers/PublicServiceTrackingController.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  - store_display_name
  lines:
  - 35
new_screens: []
updated_at: '2026-12-20T22:19:02.142958+00:00'
---

# Setting Printer Barcode & Simpan Format Kertas & Label per Cabang

## 1. Problem & Goal
Menambahkan pengaturan printer barcode (Format Kertas & Label) di `ReceiptSetting` per cabang yang tersinkronisasi 2 arah dengan halaman Cetak Barcode Produk (`PosBarcodePrint`) dan bisa disimpan langsung.

## 2. User Flow & Actors
Pengguna dapat mengatur & menyimpan Format Kertas & Label barcode baik dari menu Setting Struk, Tagihan & Printer (kategori Barcode Produk) maupun langsung dari halaman Cetak Barcode Produk. Saat halaman Cetak Barcode Produk dibuka kembali, format tersimpan cabang aktif otomatis dimuat.

## 3. Data / Entity & Business Rules
Format barcode disimpan di `receipt_settings.category_settings['barcode']` per `branch_id` tanpa merusak kategori dokumen (`struk`, `bill`, `invoice`, `penawaran`). Cabang baru mewarisi kloning barcode terisolasi.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Kategori `Barcode Produk` tersedia di Setting Struk, Tagihan & Printer (FO) serta ReceiptSettingResource (Backoffice) dengan live preview stiker.
- Halaman Cetak Barcode Produk memuat format kertas & label tersimpan cabang aktif dan memiliki tombol Simpan Format Kertas & Label.
- Perubahan di Cabang A tidak bocor ke Cabang B, dan cabang baru mewarisi kloning format barcode terisolasi.
- Semua test terkait lulus.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps

