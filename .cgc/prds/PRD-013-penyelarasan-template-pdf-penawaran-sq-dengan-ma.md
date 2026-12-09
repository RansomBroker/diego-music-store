---
id: PRD-013-penyelarasan-template-pdf-penawaran-sq-dengan-ma
task_id: TASK-013
title: Penyelarasan Template PDF Penawaran (SQ) dengan Master Struk/Surat (ReceiptSetting)
  per Cabang
mode: existing
entities:
- SalesQuotation
- SalesQuotationItem
- ReceiptSetting
- Branch
fields:
- category_settings
- paper_width
- logo_size
- store_display_name
- header_text
- footer_text
- invoice_footer_notes
keywords:
- Penyelarasan Template PDF Penawaran (SQ) dengan Master Struk/Surat (ReceiptSetting)
  per Cabang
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
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - store_display_name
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category_settings
  - footer_text
  - header_text
  - paper_width
  - store_display_name
  lines:
  - 72
  - 73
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
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - store_display_name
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - footer_text
  - header_text
  - invoice_footer_notes
  - logo_size
  - paper_width
  - store_display_name
  lines:
  - 9
  - 23
  via: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
- surface: 'Blade View: pos.receipt-draft'
  surface_type: blade_view
  path: resources/views/pos/receipt-draft.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - ProductVariant
  - ReceiptSetting
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - footer_text
  - header_text
  - invoice_footer_notes
  - logo_size
  - paper_width
  - store_display_name
  lines:
  - 2
  - 4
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
  - footer_text
  - header_text
  - logo_size
  - paper_width
  lines:
  - 2
  - 3
  via: app/Http/Controllers/POS/POSReceiptController.php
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
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - store_display_name
  lines:
  - 11
  - 15
  - 17
  - 22
- surface: 'Export/Report: SendWhatsAppReceipt'
  surface_type: export_report
  path: app/Actions/Notification/SendWhatsAppReceipt.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - footer_text
  lines:
  - 61
  - 103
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
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - store_display_name
  lines:
  - 15
  - 17
  - 20
  - 33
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
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - discount_type
  - discount_value
  - notes
  - quotation_number
  - status
  - tax_rate
  lines:
  - 46
  - 55
- surface: 'Filament Resource: SalesQuotationResource'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/SalesQuotationResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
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
  - notes
  - quotation_date
  - quotation_number
  lines:
  - 30
  - 58
- surface: 'Filament Resource: SalesQuotationsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Tables/SalesQuotationsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch.name
  - customer_id
  - customer_name
  - discount_type
  - discount_value
  - display_customer_name
  - grand_total
  - name
  lines:
  - 39
  - 79
  - 85
  - 94
  - 98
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
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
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
  - branch_product_name
  - branch_sku
  - product_variant_id
  lines:
  - 167
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - customer_name
  - discount_amount
  - discount_type
  - discount_value
  - grand_total
  - notes
  lines:
  - 286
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
new_screens: []
updated_at: '2026-12-08T01:46:52.397853+00:00'
---

# Penyelarasan Template PDF Penawaran (SQ) dengan Master Struk/Surat (ReceiptSetting) per Cabang

## 1. Problem & Goal
Menyelaraskan tampilan PDF & cetak Penawaran Harga (`SalesQuotation`) agar 100% mengikuti desain template master kategori `penawaran` pada Setting Struk & Surat (`ReceiptSetting`) per cabang, menggantikan layout kustom terpisah yang sebelumnya tidak seragam dengan Live Preview master.

## 2. User Flow & Actors
1. Admin/Owner mengatur desain kategori **Penawaran** di menu Setting Struk & Tagihan tiap cabang (logo, ukuran logo, ukuran kertas, nama toko, header, footer, catatan pembayaran/tagihan, toggle tampilkan logo/pelanggan/kasir/pajak).
2. User membuka menu Penawaran Harga (SQ) di FO atau BO dan klik Cetak / Unduh PDF.
3. Dokumen PDF yang dihasilkan tampil identik dengan Live Preview master kategori **Penawaran** milik cabang tersebut.

## 3. Data / Entity & Business Rules
- Sumber kebenaran tunggal (Single Source of Truth) untuk konfigurasi cetak Penawaran adalah `ReceiptSetting::where('branch_id', $salesQuotation->branch_id)->first()?->getCategoryConfig('penawaran')`.
- Jika `ReceiptSetting` cabang sudah ada dan `header_text` / `footer_text` / `invoice_footer_notes` dikosongkan, wajib tetap kosong (dilarang fallback ke `branch->receipt_header` atau teks hardcode).
- Logo di-embed sebagai base64 data URI agar aman di DomPDF tanpa ketergantungan HTTP internal.
- Penawaran tetap menjaga isolasi akses cabang (`salesQuotation->branch_id === activeBranchId`).

## 4. Affected Pages / Impact Map
`app/Actions/Sales/GenerateSalesQuotationPdf.php`, `app/Http/Controllers/POS/SalesQuotationPdfController.php`, `resources/views/pos/sales-quotation-pdf.blade.php` (diselaraskan 100% dengan master `resources/views/pos/receipt-draft.blade.php` & `resources/views/backoffice/receipt-settings/live-preview.blade.php`).

## 5. Edge Cases
- Cabang belum memiliki `ReceiptSetting` -> fallback aman ke `ReceiptSetting::defaultCategorySettings('A4')['penawaran']`.
- `show_logo = false` atau file logo tidak ada di disk -> tidak menampilkan gambar rusak.
- `show_cashier = false` dan `show_customer = false` -> blok grid info disembunyikan rapi tanpa ruang kosong berlebih.
- `show_tax_details = false` -> baris PPN disembunyikan.
- Catatan penawaran (`$quotation->notes`) tetap tampil rapi bersama/di atas `Catatan Pembayaran / Tagihan` (`invoice_footer_notes`).

## 6. Acceptance Criteria & Test Plan
- [ ] Tampilan PDF & HTML Penawaran Harga (`SalesQuotationPdfController` / `GenerateSalesQuotationPdf`) 100% menyamai desain master kategori `penawaran` pada Setting Struk & Surat (`backoffice/receipt-settings/live-preview.blade.php` & `pos/receipt-draft.blade.php`): banner `DOKUMEN PENAWARAN HARGA`, header logo/toko/alamat/telp + info dokumen kanan, box `Disiapkan Oleh` & `Ditujukan Kepada`, tabel item, ringkasan total, serta kotak `Catatan Pembayaran / Tagihan` + footer.
- [ ] Seluruh pengaturan kategori `penawaran` per cabang dari `ReceiptSetting` (`paper_width`, `logo_size`, `store_display_name`, `header_text`, `footer_text`, `invoice_footer_notes`, `show_logo`, `show_customer`, `show_cashier`, `show_tax_details`) dipatuhi persis — termasuk saat `header_text` atau `footer_text` sengaja dikosongkan (tidak fallback ke kolom lama `branches.receipt_header/footer`).
- [ ] Mendukung seluruh pilihan ukuran kertas (`A4`, `A5`, `Letter`, `80mm`, `58mm`) sesuai setting `penawaran` cabang masing-masing.
- [ ] Terisolasi penuh antar cabang: PDF Penawaran Cabang A memakai `ReceiptSetting` + logo Cabang A, sedangkan Cabang B memakai `ReceiptSetting` + logo Cabang B.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi kesesuaian elemen master template, toggle `show_*`, dan isolasi `ReceiptSetting` lulus 100%.
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
