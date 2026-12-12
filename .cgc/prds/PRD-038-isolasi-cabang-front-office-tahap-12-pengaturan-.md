---
id: PRD-038-isolasi-cabang-front-office-tahap-12-pengaturan-
task_id: TASK-038
title: 'Isolasi Cabang Front Office Tahap 12: Pengaturan WA/Toko/Struk, User & Hak
  Akses, Katalog & Pelanggan FO'
mode: existing
entities:
- Branch
- User
- ReceiptSetting
- Customer
- CustomerLabel
- Product
- ProductVariant
- ProductBranchStock
fields:
- branch_id
- fonnte_token
- selectedBranchId
- selectedBranches
keywords:
- 'Isolasi Cabang Front Office Tahap 12: Pengaturan WA/Toko/Struk, User & Hak Akses,
  Katalog & Pelanggan FO'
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
  lines:
  - 104
  - 172
  - 198
  - 219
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
  lines:
  - 41
  - 48
  - 60
  - 77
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
- surface: 'Filament Page: EndingInventoryReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/EndingInventoryReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 88
- surface: 'Filament Page: StockListReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockListReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 78
- surface: 'Filament Page: StockMovementReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockMovementReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  - name
  lines:
  - 82
- surface: 'Filament Resource: CustomerLabelResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CustomerLabels/CustomerLabelResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CustomerLabel
  access_types:
  - DISPLAYS
  - READS
  lines:
  - 22
- surface: 'Filament Resource: CustomerResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Customers/CustomerResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Customer
  access_types:
  - DISPLAYS
  - READS
  lines:
  - 24
- surface: 'Filament Resource: CustomerForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Customers/Schemas/CustomerForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CustomerLabel
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 48
- surface: 'Filament Resource: DeliveryOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Customer
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  - sku
  lines:
  - 34
  - 88
  - 89
  - 105
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 44
  - 68
  - 85
  - 86
  - 96
- surface: 'Filament Page: ListFocusProducts'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ListFocusProducts.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - sku
  lines:
  - 31
  - 35
  - 40
  - 45
  - 50
- surface: 'Filament Page: ManageRecommendations'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ManageRecommendations.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - aging_days
  - current_stock
  - note
  - reason
  - recent_sales_qty
  - score
  - status
  lines:
  - 53
  - 55
  - 85
  - 101
  - 118
- surface: 'Filament Page: ViewFocusProduct'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ViewFocusProduct.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - dismissal_note
  - resolution_note
  - status
  lines:
  - 22
- surface: 'Filament Resource: InventoryMutationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/InventoryMutations/Schemas/InventoryMutationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  - sku
  lines:
  - 94
  - 95
  - 111
  - 118
  - 119
- surface: 'Filament Resource: ProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/ProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - brand
  - bundle
  - category
  - cogs_account_id
  - cost_price
  - description
  - discount_type
  lines:
  - 51
  - 73
  - 104
  - 108
  - 174
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - brand
  - bundle
  - category
  - description
  - image_path
  - is_active
  - minimum_stock
  - name
  lines:
  - 222
  - 237
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - name
  - price
  - sku
  - supplier_id
  - unit_id
  lines:
  - 287
  - 288
  - 321
  - 326
  - 337
new_screens: []
updated_at: '2026-12-11T09:55:51.959633+00:00'
---

# Isolasi Cabang Front Office Tahap 12: Pengaturan WA/Toko/Struk, User & Hak Akses, Katalog & Pelanggan FO

## 1. Problem & Goal
Menutup celah kebocoran paling sensitif & melengkapi 100% cakupan halaman **Front Office** (Katalog, Pelanggan, User, Hak Akses & Pengaturan FO):
1. **`PosWhatsAppSettings` (CRITICAL):** Melist seluruh cabang tanpa `getAllowedBranchesQuery()` dan melakukan `Branch::findOrFail($id)` tanpa otorisasi — memungkinkan user non-owner membaca, menimpa, atau mengirim pesan memakai **Fonnte API token cabang lain**.
2. **`PosUsers` (CRITICAL):** `orWhere` tanpa kurung di `render()` membobol filter cabang & proteksi Owner saat search by username/email; `openEdit`/`save`/`delete` tanpa cek cabang; dan `$this->selectedBranches` tidak divalidasi sehingga non-owner bisa meng-assign diri sendiri ke cabang lain (**privilege/branch escalation**).
3. **`PosReceiptSettings` & `PosStoreProfile` (HIGH):** Public `$branchId` tidak dikunci/divalidasi dan `PosStoreProfile` melist semua cabang untuk user yang hanya punya `fo.store_profile.view`.
4. **Verifikasi Katalog, Pelanggan, Notifikasi & Utilitas FO:** Melengkapi pengecekan seluruh sisa halaman FO (`PosCatalog`, `PosProductSearch`, `PosBarcodePrint`, `PosCustomers`, `PosCustomerLabels`, `PosUnits`, `PosBranches`, `PosPrivileges`, `PosNotificationDrawer`).

## 2. User Flow & Actors
1. User Cabang A membuka **Pengaturan WhatsApp**, **Profil Toko**, atau **Setting Struk** di Front Office → hanya cabang yang diizinkan (Cabang A) yang tampil dan bisa dibaca/disimpan; token Fonnte Cabang B tidak pernah terekspos.
2. Admin Cabang A membuka **Manajemen User FO** → pencarian by nama/username/email hanya menampilkan user Cabang A (non-Owner), dan saat tambah/edit user hanya bisa meng-assign ke Cabang A.
3. Katalog Produk, Cetak Barcode, Pelanggan, Label, & Notifikasi FO berjalan 100% terisolasi per cabang aktif.

## 3. Data / Entity & Business Rules
1. **`PosWhatsAppSettings.php` (L40–170):**
   - `mount()` & `render()`: daftar cabang wajib dari `BranchHelper::getAllowedBranchesQuery()->get()`, default ke `BranchHelper::getActiveBranchId()`.
   - `selectBranch(int $id)`, `save()`, `checkStatus()`, `openTestModal()`, `sendTestMessage()`: wajib `abort_unless(BranchHelper::canUserSwitchToBranch(auth()->user(), $targetBranchId), 403)` sebelum membaca/mengubah `fonnte_token` atau mengirim pesan.
2. **`PosUsers.php` (L96–247):**
   - `render()` L243–247: bungkus `->where(fn ($sq) => $sq->where('name', 'like', ...)->orWhere('username', 'like', ...)->orWhere('email', 'like', ...))`.
   - `openEdit()`, `removeAvatar()`, `save()`, `confirmDelete()`, `destroy()`: untuk non-owner, verifikasi user target berada dalam cabang yang diizinkan (`whereHas('branches', fn ($q) => $q->whereIn('branches.id', $allowedBranchIds))`) dan bukan Owner.
   - `save()` L166: filter/validasi `$this->selectedBranches` agar hanya boleh memuat ID dari `BranchHelper::getAllowedBranchesQuery()->pluck('id')` (jika ada ID di luar hak akses, tolak dengan 403/validation error).
3. **`PosReceiptSettings.php` & `PosStoreProfile.php`:**
   - Validasi `$this->branchId` / `$id` terhadap `BranchHelper::canUserSwitchToBranch(auth()->user(), $targetId)` sebelum load/save.
   - `PosStoreProfile.php:158`: ganti `Branch::orderBy('name')->get()` menjadi `BranchHelper::getAllowedBranchesQuery()->get()`.

## 4. Affected Pages / Impact Map
Seluruh halaman Katalog, Pelanggan, User, Hak Akses & Pengaturan di **Front Office**:
1. `app/Livewire/PosWhatsAppSettings.php` (CRITICAL — kebocoran & pengubahan token Fonnte lintas cabang)
2. `app/Livewire/PosUsers.php` (CRITICAL — `orWhere` tanpa kurung, IDOR edit/delete, escalasi `selectedBranches`)
3. `app/Livewire/PosReceiptSettings.php` (HIGH — unlocked public `$branchId`)
4. `app/Livewire/PosStoreProfile.php` (HIGH — `fo.store_profile.view` meload semua cabang & `selectBranch` tanpa cek)
5. `app/Livewire/PosCatalog.php`, `PosProductSearch.php`, `PosBarcodePrint.php`, `PosCustomers.php`, `PosCustomerLabels.php`, `PosUnits.php`, `PosBranches.php`, `PosPrivileges.php`, `PosNotificationDrawer.php` (verifikasi & integrasi isolasi Customer/CustomerLabel dari TASK-028).

## 5. Edge Cases
- **Pencarian User dengan Email/Username Owner di `PosUsers`:** Non-owner mengetik email/username milik Owner atau user Cabang B → hasil wajib 0 (kosong), tidak pernah tembus `whereDoesntHave('roles', 'owner')` maupun `whereHas('branches', ...)`.
- **Token Fonnte Sensitif:** User Cabang A dengan `fo.whatsapp_settings.view` tidak boleh pernah melihat nilai `fonnte_token` milik Cabang B dalam respons Livewire snapshot.
- **Halaman Katalog & Pelanggan FO:** Setelah `Customer` & `CustomerLabel` diisolasi di `TASK-028`, `PosCustomers` dan `PosCustomerLabels` otomatis terlindungi `BelongsToBranch` sekaligus diverifikasi tidak ada cache/query global tersisa.

## 6. Acceptance Criteria & Test Plan
- [ ] **Kebocoran Token WhatsApp Fonnte (`PosWhatsAppSettings`) (CRITICAL):** Ganti `Branch::orderBy('name')->get()` / `Branch::first()` menjadi `BranchHelper::getAllowedBranchesQuery()` & default `BranchHelper::getActiveBranchId()`, serta wajib verifikasi `BranchHelper::canUserSwitchToBranch(auth()->user(), $id)` (atau `whereIn('id', $allowedBranchIds)`) pada `selectBranch()`, `save()`, `checkStatus()`, `openTestModal()`, dan `sendTestMessage()`.
- [ ] **Escalasi Cabang, IDOR & `orWhere` Leak (`PosUsers`) (CRITICAL):** Bungkus pencarian `name`/`username`/`email` di `render()` (L243–247) ke dalam closure `where(fn ($q) => ...)`; tambah verifikasi kepemilikan cabang pada `openEdit()`, `removeAvatar()`, `save()`, `confirmDelete()`, dan `destroy()` untuk non-owner; serta validasi `$this->selectedBranches` terhadap `BranchHelper::getAllowedBranchesQuery()->pluck('id')` agar non-owner tidak bisa meng-assign user ke cabang lain.
- [ ] **Lock & Validasi `PosReceiptSettings` & `PosStoreProfile` (HIGH):** Beri `#[Locked]` atau re-verifikasi `BranchHelper::canUserSwitchToBranch()` / `BranchHelper::getActiveBranchId()` pada `PosReceiptSettings` (`loadSettings()` L61, `save()` L129), dan scope daftar cabang + `selectBranch()` pada `PosStoreProfile` (L67, L158) menggunakan `BranchHelper::getAllowedBranchesQuery()`.
- [ ] **Integrasi & Verifikasi Halaman Katalog, Pelanggan & Utilitas FO:** Verifikasi isolasi ketat per cabang aktif pada `PosCatalog`, `PosProductSearch`, `PosBarcodePrint`, `PosCustomers`, `PosCustomerLabels`, `PosBranches`, `PosPrivileges`, `PosNotificationDrawer`, dan `PosUnits` (unit tetap global by design).
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk: (1) `PosWhatsAppSettings` mencegah baca/ubah/kirim WA pakai token Cabang B oleh user Cabang A, (2) `PosUsers` search by email/username tidak membocorkan user/Owner cabang lain + blokir IDOR edit/delete & escalasi `selectedBranches`, (3) `PosReceiptSettings` & `PosStoreProfile` menolak tampering `$branchId` ke cabang lain.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
