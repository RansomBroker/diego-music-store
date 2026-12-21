---
id: PRD-050-pembatas-maksimal-potongan-nominal-di-event-disk
task_id: TASK-050
title: Pembatas Maksimal Potongan Nominal di Event Diskon
task_type: feature
mode: existing
entities:
- DiscountEvent
- discount_events
fields:
- max_discount_amount
- max_discount_percent
- min_margin_percent
keywords:
- Pembatas Maksimal Potongan Nominal di Event Diskon
affected_pages:
- surface: 'Filament Resource: DiscountEventForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DiscountEvents/Schemas/DiscountEventForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - max_discount_percent
  - min_margin_percent
  lines:
  - 38
- surface: 'Filament Resource: DiscountEventsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/DiscountEvents/Tables/DiscountEventsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - max_discount_percent
  - min_margin_percent
  lines:
  - 42
  - 46
  - 71
  - 73
- surface: 'Action/Service: CreateBranch'
  surface_type: action_service
  path: app/Actions/Branch/CreateBranch.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  - WRITES
  matched_fields:
  - max_discount_percent
  - min_margin_percent
  lines:
  - 141
  - 149
  - 153
  - 166
- surface: 'Action/Service: CalculateVariantEventDiscount'
  surface_type: action_service
  path: app/Actions/DiscountEvent/CalculateVariantEventDiscount.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - max_discount_percent
  - min_margin_percent
  lines:
  - 3
  - 33
  - 35
- surface: 'Action/Service: SaveDiscountEvent'
  surface_type: action_service
  path: app/Actions/DiscountEvent/SaveDiscountEvent.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  - WRITES
  matched_fields:
  - max_discount_percent
  - min_margin_percent
  lines:
  - 3
  - 11
  - 13
  - 33
- surface: 'Filament Resource: DiscountEventResource'
  surface_type: filament_resource
  path: app/Filament/Resources/DiscountEvents/DiscountEventResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 599
- surface: 'Livewire: ProductSearchModal'
  surface_type: livewire_component
  path: app/Livewire/Pos/ProductSearchModal.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 235
- surface: 'Livewire: PosCatalog'
  surface_type: livewire_component
  path: app/Livewire/PosCatalog.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  - is_active
  - name
  lines:
  - 95
- surface: 'Livewire: WithCartManagement'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithCartManagement.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  - is_active
  - name
  lines:
  - 79
  - 248
- surface: 'Blade View: components.pos.product-card'
  surface_type: blade_view
  path: resources/views/components/pos/product-card.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  matched_fields:
  - name
  lines:
  - 28
- surface: 'Blade View: components.pos.product-list-item'
  surface_type: blade_view
  path: resources/views/components/pos/product-list-item.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  matched_fields:
  - name
  lines:
  - 28
- surface: 'Blade View: livewire.pos-catalog'
  surface_type: blade_view
  path: resources/views/livewire/pos-catalog.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - base_price
  - branch_name
  - brand
  - category
  - copy_text
  - description
  - discount_label
  via: app/Livewire/PosCatalog.php
- surface: 'Action/Service: DeleteDiscountEvent'
  surface_type: action_service
  path: app/Actions/DiscountEvent/DeleteDiscountEvent.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 3
  - 10
  - 15
- surface: 'Action/Service: ToggleDiscountEventActive'
  surface_type: action_service
  path: app/Actions/DiscountEvent/ToggleDiscountEventActive.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - branch_id
  - is_active
  lines:
  - 3
  - 10
  - 12
  - 16
- surface: ProductHelper
  surface_type: php_module
  path: app/Helpers/ProductHelper.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 524
  - 528
- surface: 'Filament Page: ListDiscountEvents'
  surface_type: filament_page
  path: app/Filament/Resources/DiscountEvents/Pages/ListDiscountEvents.php
  stack: laravel
  confidence: low
  match_level: model_reference_only
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  lines:
  - 20
new_screens: []
updated_at: '2026-12-21T12:35:06.407621+00:00'
---

# Pembatas Maksimal Potongan Nominal di Event Diskon

## 1. Problem & Goal
Event diskon saat ini hanya membatasi diskon berdasarkan minimal margin keuntungan netto dan persentase maksimal (Up To X%). Untuk produk bernilai tinggi, nominal potongan bisa terlalu besar. Perlu pembatas maksimal potongan nominal per item (misal Rp 1.500.000).

## 2. User Flow & Actors
Admin mengatur opsional Maksimal Potongan Nominal (Rp) pada Event Diskon di Backoffice. Saat event aktif, Katalog Produk, kartu/list produk POS, dan keranjang POS otomatis membatasi nominal potongan tidak melebihi batas tersebut.

## 3. Data / Entity & Business Rules
- Kolom baru `discount_events.max_discount_amount` (unsignedBigInteger, nullable, Rupiah).
- Nilai <= 0 atau kosong dinormalisasi menjadi null (tanpa batas nominal).
- Tetap mematuhi batas min_margin_percent dan isolasi branch_id.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Field opsional max_discount_amount tersedia di form & tabel Event Diskon dengan format Rupiah.
- Jika max_discount_amount > 0 dan potongan dari % melebihi batas, potongan dibatasi tepat sebesar min(basePrice, max_discount_amount) dengan discount_type = 'fixed' dan is_amount_capped = true.
- Jika kosong/0, perilaku diskon tetap berbasis % seperti sebelumnya.
- Kloning cabang baru di CreateBranch menyertakan max_discount_amount secara terisolasi.
- Unit test dan Feature test (termasuk skenario 2 cabang) lulus semua.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat dan jalankan migrasi max_discount_amount di tabel discount_events
- [ ] Update model DiscountEvent ($fillable, $casts, formatMaxDiscountLabel)
- [ ] Update SaveDiscountEvent, CalculateVariantEventDiscount, dan CreateBranch
- [ ] Update DiscountEventForm dan DiscountEventsTable
- [ ] Update ProductHelper, WithCartManagement, POS, dan 3 Blade view POS
- [ ] Tambah dan jalankan Unit & Feature tests
- [ ] Update docs/cgc-features.yaml dan kirim evidence ke CGC
