---
id: PRD-051-filter-kategori-harga-minimal-produk-di-event-di
task_id: TASK-051
title: Filter Kategori & Harga Minimal Produk di Event Diskon
task_type: feature
mode: existing
entities:
- DiscountEvent
- discount_events
fields:
- included_categories
- min_product_price
keywords:
- Filter Kategori & Harga Minimal Produk di Event Diskon
affected_pages:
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
- surface: 'Filament Resource: DiscountEventForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DiscountEvents/Schemas/DiscountEventForm.php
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
  - description
  - is_active
  - max_discount_amount
  - max_discount_percent
  - min_margin_percent
  - name
  lines:
  - 38
- surface: 'Filament Resource: DiscountEventsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/DiscountEvents/Tables/DiscountEventsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch.name
  - description
  - is_active
  - max_discount_amount
  - max_discount_percent
  - min_margin_percent
  - name
  - updated_at
  lines:
  - 43
  - 54
  - 79
  - 81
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
- surface: 'Livewire: PosBarcodePrint'
  surface_type: livewire_component
  path: app/Livewire/PosBarcodePrint.php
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
  - 188
  - 232
  - 286
  - 461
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
  - 94
  - 280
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
- surface: 'Blade View: livewire.pos-barcode-print'
  surface_type: blade_view
  path: resources/views/livewire/pos-barcode-print.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosBarcodePrint.php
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
- surface: 'Action/Service: CreateBranch'
  surface_type: action_service
  path: app/Actions/Branch/CreateBranch.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - description
  - is_active
  - max_discount_amount
  - max_discount_percent
  - min_margin_percent
  - name
  lines:
  - 141
  - 149
  - 153
  - 167
- surface: 'Action/Service: CalculateVariantEventDiscount'
  surface_type: action_service
  path: app/Actions/DiscountEvent/CalculateVariantEventDiscount.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  matched_fields:
  - max_discount_amount
  - max_discount_percent
  - min_margin_percent
  - name
  lines:
  - 3
  - 35
  - 37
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
- surface: 'Action/Service: SaveDiscountEvent'
  surface_type: action_service
  path: app/Actions/DiscountEvent/SaveDiscountEvent.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DiscountEvent
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - description
  - is_active
  - max_discount_amount
  - max_discount_percent
  - min_margin_percent
  - name
  lines:
  - 3
  - 12
  - 14
  - 43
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
  - 560
  - 564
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
updated_at: '2026-12-22T13:14:46.685758+00:00'
---

# Filter Kategori & Harga Minimal Produk di Event Diskon

## 1. Problem & Goal
Event diskon perlu 2 filter tambahan: (1) pilihan kategori yang didiskon (semua kategori atau kategori tertentu saja), dan (2) harga minimal produk yang terdampak event diskon.

## 2. User Flow & Actors
Admin memilih cakupan kategori dan mengisi opsional harga minimal produk pada Event Diskon di Backoffice. Saat event aktif, hanya produk yang lolos kedua filter tersebut yang mendapat diskon event di Katalog Produk, POS Kasir, dan Cetak Barcode (mode SALE).

## 3. Data / Entity & Business Rules
- `discount_events.included_categories` JSON nullable (`null` = semua kategori).
- `discount_events.min_product_price` unsignedBigInteger nullable (`null` / `<= 0` = semua harga).
- Tetap ter-scope ke `branch_id`.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Pilihan Cakupan Kategori (Semua Kategori / Kategori Tertentu Saja) & Harga Minimal Produk (Rp) tersedia di form & tabel Event Diskon.
- Produk di luar kategori terpilih atau harga jual di bawah min_product_price mengembalikan 0% diskon di Katalog, POS Kasir, dan Cetak Barcode (mode SALE).
- Opsi kategori di form ter-scope ke cabang aktif.
- Kloning cabang baru di CreateBranch menyertakan kedua field secara terisolasi.
- Unit dan Feature tests (2 cabang) lulus semua.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat dan jalankan migrasi included_categories dan min_product_price
- [ ] Update model DiscountEvent dan helper filter
- [ ] Update SaveDiscountEvent, CalculateVariantEventDiscount, dan CreateBranch
- [ ] Update DiscountEventForm dan DiscountEventsTable
- [ ] Tambah dan jalankan Unit & Feature tests
- [ ] Kirim evidence ke CGC
