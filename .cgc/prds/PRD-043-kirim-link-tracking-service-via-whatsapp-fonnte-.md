---
id: PRD-043-kirim-link-tracking-service-via-whatsapp-fonnte-
task_id: TASK-043
title: Kirim Link Tracking Service via WhatsApp Fonnte (Per Cabang)
mode: existing
entities:
- ServiceOrder
- Branch
fields:
- ticket_code
- device_name
- customer_phone
- fonnte_token
- is_whatsapp_enabled
keywords:
- Kirim Link Tracking Service via WhatsApp Fonnte (Per Cabang)
affected_pages:
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - customer_phone
  - device_name
  - ticket_code
  lines:
  - 318
- surface: 'Blade View: pos.service-ticket'
  surface_type: blade_view
  path: resources/views/pos/service-ticket.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - customer_phone
  - device_name
  - ticket_code
  lines:
  - 2
  - 6
  - 44
  - 134
  - 136
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Action/Service: CreateServiceOrderFromCart'
  surface_type: action_service
  path: app/Actions/Service/CreateServiceOrderFromCart.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  - ServiceOrderItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - customer_phone
  - device_name
  - discount_amount
  - item_name
  - notes
  - product_variant_id
  - quantity
  - service_order_id
  lines:
  - 19
  - 24
  - 63
  - 151
  - 155
- surface: 'Action/Service: CreateServiceOrderFromSale'
  surface_type: action_service
  path: app/Actions/Service/CreateServiceOrderFromSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  - WRITES
  matched_fields:
  - customer_phone
  - device_name
  - ticket_code
  lines:
  - 16
  - 31
  - 39
- surface: 'Livewire: PosBranches'
  surface_type: livewire_component
  path: app/Livewire/PosBranches.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - fonnte_token
  - is_whatsapp_enabled
  lines:
  - 104
  - 172
  - 198
  - 219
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
  - device_name
  - ticket_code
  lines:
  - 103
  - 321
  - 378
  - 409
  - 410
- surface: 'Livewire: PosWhatsAppSettings'
  surface_type: livewire_component
  path: app/Livewire/PosWhatsAppSettings.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - fonnte_token
  - is_whatsapp_enabled
  lines:
  - 41
  - 48
  - 60
  - 77
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - device_name
  - ticket_code
  lines:
  - 313
  - 318
- surface: 'Blade View: public-service-tracking'
  surface_type: blade_view
  path: resources/views/public-service-tracking.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - device_name
  - ticket_code
  via: app/Http/Controllers/PublicServiceTrackingController.php
- surface: 'Controller: PublicServiceTrackingController'
  surface_type: controller
  path: app/Http/Controllers/PublicServiceTrackingController.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - customer_phone
  - ticket_code
  lines:
  - 17
- surface: 'Livewire: PosCustomers'
  surface_type: livewire_component
  path: app/Livewire/PosCustomers.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - is_whatsapp_enabled
  lines:
  - 285
  - 323
  - 343
- surface: 'Export/Report: SendWhatsAppReceipt'
  surface_type: export_report
  path: app/Actions/Notification/SendWhatsAppReceipt.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - is_whatsapp_enabled
  lines:
  - 33
- surface: 'Action/Service: BroadcastWhatsAppMessage'
  surface_type: action_service
  path: app/Actions/Notification/BroadcastWhatsAppMessage.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - is_whatsapp_enabled
  lines:
  - 22
  - 36
  - 41
  - 185
- surface: 'Action/Service: SendWhatsAppBillingReminder'
  surface_type: action_service
  path: app/Actions/Notification/SendWhatsAppBillingReminder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - is_whatsapp_enabled
  lines:
  - 19
  - 22
  - 36
  - 94
- surface: 'Action/Service: SendWhatsAppSalesQuotation'
  surface_type: action_service
  path: app/Actions/Notification/SendWhatsAppSalesQuotation.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - is_whatsapp_enabled
  lines:
  - 30
- surface: FonnteHelper
  surface_type: php_module
  path: app/Helpers/FonnteHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - fonnte_token
  lines:
  - 17
  - 24
  - 99
  - 100
- surface: 'Blade View: livewire.pos-service-management'
  surface_type: blade_view
  path: resources/views/livewire/pos-service-management.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  via: app/Livewire/PosServiceManagement.php
- surface: 'Blade View: livewire.pos-service-management.components.update-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-service-management/components/update-modal.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - subtotal
  lines:
  - 11
- surface: 'Export/Report: POSReceiptController'
  surface_type: export_report
  path: app/Http/Controllers/POS/POSReceiptController.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_name
  - notes
  lines:
  - 149
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  - ServiceOrder
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - completion_date
  - created_by
  - customer_id
  - hpp
  - notes
  - product_variant_id
  - sale_id
  lines:
  - 205
  - 374
new_screens: []
updated_at: '2026-12-14T01:29:39.694457+00:00'
---

# Kirim Link Tracking Service via WhatsApp Fonnte (Per Cabang)

## 1. Problem & Goal


## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
1. Tombol 'Kirim WA' tersedia di tabel Manajemen Service.
2. Klik 'Kirim WA' membuka modal dengan nomor WhatsApp dan pesan prefill (berisi kode tiket, nama unit, status, teknisi, & link tracking).
3. User dapat mengedit nomor tujuan dan isi pesan WhatsApp sebelum mengirim.
4. Pengiriman mengecek is_whatsapp_enabled, fonnte_token khusus cabang ServiceOrder (isolasi ketat antar cabang tanpa fallback cabang lain/global), serta status device FonnteHelper::checkDeviceStatus().
5. Jika Fonnte tidak aktif/token kosong/tidak terhubung, tampilkan pesan gagal dan saran periksa konfigurasi Fonnte tanpa menutup modal.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
