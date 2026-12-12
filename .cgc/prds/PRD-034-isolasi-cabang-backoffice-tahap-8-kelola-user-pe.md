---
id: PRD-034-isolasi-cabang-backoffice-tahap-8-kelola-user-pe
task_id: TASK-034
title: 'Isolasi Cabang Backoffice Tahap 8: Kelola User & Pengaturan (PO Smart Assist
  per Cabang, User & Backup)'
mode: existing
entities:
- User
- PoSmartAssistSetting
- Branch
fields:
- branch_id
keywords:
- 'Isolasi Cabang Backoffice Tahap 8: Kelola User & Pengaturan (PO Smart Assist per
  Cabang, User & Backup)'
affected_pages:
- surface: 'Filament Page: PoSmartAssistSettingsPage'
  surface_type: filament_page
  path: app/Filament/Pages/Settings/PoSmartAssistSettingsPage.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PoSmartAssistSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - include_pending_pos
  - include_sales_projection
  - is_enabled
  - min_buffer_nominal
  - min_buffer_percentage
  - warning_threshold_days
  lines:
  - 45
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
  lines:
  - 86
  - 300
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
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
  lines:
  - 326
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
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
  lines:
  - 428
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
  lines:
  - 167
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
  lines:
  - 101
  - 158
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 373
- surface: 'Livewire: StockOpnameTasks'
  surface_type: livewire_component
  path: app/Livewire/StockOpnameTasks.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 157
- surface: 'Blade View: backoffice.purchase-orders.items-table-header'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/items-table-header.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  via: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
- surface: 'Blade View: backoffice.purchase-orders.smart-assist-card'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/smart-assist-card.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - badge_bg
  - badge_label
  - bg_class
  - border_color
  - buffer_percentage
  - is_enabled
  - pending_commitments
  - po_grand_total
  via: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
- surface: 'Blade View: backoffice.purchase-orders.summary-placeholder'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/summary-placeholder.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  via: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
- surface: 'Blade View: backoffice.purchase-transactions.items-table-header'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-transactions/items-table-header.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  via: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
- surface: 'Blade View: backoffice.purchase-transactions.pricing-tiers-comparison'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-transactions/pricing-tiers-comparison.blade.php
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
  via: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
- surface: 'Blade View: backoffice.purchase-transactions.summary-placeholder'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-transactions/summary-placeholder.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  via: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
- surface: 'Blade View: filament.focus-products.activity-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/activity-tab.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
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
  - ProductBranchStock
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
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.focus-products.stock-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/stock-tab.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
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
- surface: 'Blade View: filament.pages.settings.po-smart-assist-settings'
  surface_type: blade_view
  path: resources/views/filament/pages/settings/po-smart-assist-settings.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PoSmartAssistSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - form
  via: app/Filament/Pages/Settings/PoSmartAssistSettingsPage.php
- surface: 'Blade View: livewire.pos-branch-performance'
  surface_type: blade_view
  path: resources/views/livewire/pos-branch-performance.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosBranchPerformance.php
new_screens: []
updated_at: '2026-12-11T09:53:41.049589+00:00'
---

# Isolasi Cabang Backoffice Tahap 8: Kelola User & Pengaturan (PO Smart Assist per Cabang, User & Backup)

## 1. Problem & Goal
Menutup celah isolasi cabang pada 2 grup menu terakhir Backoffice — **Kelola User** (`UserResource`, `UserPrivileges`) dan **Pengaturan** (`PoSmartAssistSettingsPage`, `DatabaseBackup`) — sehingga **100% halaman Backoffice** ter-cover:
1. **`PoSmartAssistSetting` Singleton Global (MEDIUM/HIGH):** Tabel `po_smart_assist_settings` belum memiliki `branch_id` dan memakai `static::first()`. Mengubah konfigurasi buffer/lead-time PO di Cabang A langsung mengubah perhitungan PO di Cabang B, serta belum ikut ter-clone saat `CreateBranch`.
2. **Hardening `UserResource`:** Memastikan assignment cabang pada `UserForm` dan query `UserResource` tidak dapat disalahgunakan non-owner untuk escalasi cabang.
3. **Verifikasi `UserPrivileges` & `DatabaseBackup`:** Memastikan kedua halaman administratif global ini tetap terproteksi ketat oleh role/permission.

## 2. User Flow & Actors
1. User membuka **Backoffice > Pengaturan > PO Smart Assist** di Cabang A dan mengubah konfigurasi buffer/lead-time → perubahan hanya berlaku untuk Cabang A; pengaturan Cabang B tetap utuh.
2. Owner membuat cabang baru → cabang baru otomatis mewarisi salinan `PoSmartAssistSetting` yang terisolasi.
3. Admin cabang mengelola user di **Backoffice > Kelola User** → hanya bisa mengelola user & meng-assign cabang yang termasuk dalam hak aksesnya.

## 3. Data / Entity & Business Rules
1. **`po_smart_assist_settings` per Cabang:**
   - Tambah kolom `branch_id` (`foreignId()->nullable()->constrained('branches')->cascadeOnDelete()`, `unique('branch_id')`).
   - Backfill: duplikasi baris singleton eksisting untuk setiap cabang aktif di tabel `branches` agar zero data loss, lalu hapus baris `branch_id IS NULL`.
   - `PoSmartAssistSetting::getSettings(?int $branchId = null)`: resolve `$branchId ?? BranchHelper::getActiveBranchId()` dan lakukan `firstOrCreate(['branch_id' => $resolvedBranchId], [...defaults...])`.
   - Update `CreateBranch.php`: clone `PoSmartAssistSetting` dari cabang template saat membuat cabang baru.
2. **`UserResource` (`Users/`):**
   - Pastikan dropdown `branches` pada `UserForm` memakai `BranchHelper::getAllowedBranchesQuery()` dan validasi server-side mencegah non-owner meng-assign user ke cabang yang bukan haknya.
   - Pertahankan `getEloquentQuery()` ter-scope ke cabang aktif untuk non-owner.
3. **`DatabaseBackup` & `UserPrivileges`:**
   - Pertahankan proteksi permission ketat (Owner / admin terotorisasi).

## 4. Affected Pages / Impact Map
Seluruh Resource & Page di grup menu **Backoffice > Kelola User** dan **Backoffice > Pengaturan**:
1. `app/Filament/Pages/Settings/PoSmartAssistSettingsPage.php` + `app/Models/PoSmartAssistSetting.php` + pemanggil `PoSmartAssistSetting::getSettings()` di modul PO
2. `app/Actions/Branch/CreateBranch.php` (clone `PoSmartAssistSetting`)
3. `app/Filament/Resources/Users/` (`UserResource`, `UserForm`, `UsersTable`)
4. `app/Filament/Pages/UserPrivileges.php`
5. `app/Filament/Pages/Settings/DatabaseBackup.php`.

## 5. Edge Cases
- **Pemanggil `PoSmartAssistSetting::getSettings()` dari CLI/Queue atau PO Action:** Terima parameter opsional `?int $branchId = null`; jika dipanggil dari Action PO yang sudah tahu `$po->branch_id`, kirim `$branchId` eksplisit agar konsisten bahkan di luar session web.
- **User Non-Owner di `UserResource`:** Tidak boleh bisa melihat/mengedit Owner atau memindahkan akun ke cabang lain lewat form Backoffice.

## 6. Acceptance Criteria & Test Plan
- [ ] **Isolasi `PoSmartAssistSetting` per Cabang:** Migrasi tambah kolom `branch_id` FK ke `branches` (dengan `unique('branch_id')`) pada tabel `po_smart_assist_settings`, backfill kloning setting eksisting untuk setiap cabang aktif, pasang trait `BelongsToBranch`, ubah `PoSmartAssistSetting::getSettings(?int $branchId = null)` agar mengambil/membuat konfigurasi khusus cabang aktif, dan tambahkan kloning `PoSmartAssistSetting` di `CreateBranch.php`.
- [ ] **Halaman `PoSmartAssistSettingsPage`:** Memuat & menyimpan pengaturan PO Smart Assist khusus `BranchHelper::getActiveBranchId()` sehingga perubahan buffer/lead-time di Cabang A tidak memengaruhi Cabang B.
- [ ] **Audit & Hardening `UserResource` & `UserPrivileges`:** Verifikasi bahwa user non-owner di `UserResource` tidak dapat meng-assign cabang di luar `BranchHelper::getAllowedBranchesQuery()`, tidak dapat mengedit/menghapus user cabang lain, dan `UserPrivileges` tetap ketat berdasar role & otorisasi Owner/Admin.
- [ ] **Verifikasi `DatabaseBackup`:** Pastikan akses halaman & eksekusi backup database hanya tersedia bagi Owner/permission `bo.database_backup.view` yang berwenang.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk `PoSmartAssistSetting` per cabang (ubah di Cabang A tidak mengubah Cabang B + clone di `CreateBranch`), serta proteksi cabang pada `UserResource`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
