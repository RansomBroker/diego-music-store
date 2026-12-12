---
id: PRD-032-isolasi-cabang-backoffice-tahap-6-inventori-pers
task_id: TASK-032
title: 'Isolasi Cabang Backoffice Tahap 6: Inventori & Persediaan (Stock Opname, Kartu
  Stok, 4 Laporan Inventori, Focus Product & Transfer)'
mode: existing
entities:
- StockOpname
- StockOpnamePeriod
- StockOpnameAssignment
- StockOpnamePreset
- StockMovement
- InventoryMutation
- StockTransfer
- FocusProduct
- FocusProductRule
- FocusProductRecommendation
- Branch
fields:
- branch_id
- opname_number
- focus_number
- code
keywords:
- 'Isolasi Cabang Backoffice Tahap 6: Inventori & Persediaan (Stock Opname, Kartu
  Stok, 4 Laporan Inventori, Focus Product & Transfer)'
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - code
  lines:
  - 64
  - 65
  - 103
  - 107
  pinned: true
  via: GR-ACCOUNTING-COA-DYNAMIC
- surface: AccountHelper
  surface_type: php_module
  path: app/Helpers/AccountHelper.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - code
  lines:
  - 59
  - 85
  - 94
  - 106
  - 124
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
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 165
  - 174
- surface: 'Filament Page: GeneralLedger'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/GeneralLedger.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 115
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 169
  - 179
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 125
- surface: 'Filament Page: StockOpnameReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockOpnameReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - opname_number
  lines:
  - 62
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 37
  - 71
  - 106
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 49
- surface: 'Filament Resource: BranchForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Schemas/BranchForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - code
  lines:
  - 172
  - 180
  - 188
- surface: 'Filament Resource: CashTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/Schemas/CashTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 136
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - focus_number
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - focus_number
  lines:
  - 31
  - 35
  - 40
  - 45
  - 50
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - StockMovement
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 97
  - 594
  - 609
  - 624
  - 648
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 326
  - 375
  - 393
  - 410
  - 429
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 109
- surface: 'Filament Resource: PurchaseReturnsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - code
  lines:
  - 181
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  lines:
  - 428
  - 478
  - 496
  - 521
  - 541
new_screens: []
updated_at: '2026-12-11T09:52:41.126715+00:00'
---

# Isolasi Cabang Backoffice Tahap 6: Inventori & Persediaan (Stock Opname, Kartu Stok, 4 Laporan Inventori, Focus Product & Transfer)

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada grup menu **Backoffice > Inventori** dan **Backoffice > Persediaan**:
1. **`StockOpnameReview` (CRITICAL IDOR):** Bisa membuka, menyetujui, merevisi, bahkan mem-finalize periode opname milik cabang lain via `?period_id=` atau action Livewire (mengubah stok & memposting jurnal cabang lain).
2. **4 Laporan Inventori (CRITICAL):** `EndingInventoryReport`, `StockListReport`, `StockMovementReport`, & `StockOpnameReport` memakai daftar semua cabang bebas & bypass konsolidasi `null`, plus IDOR `openOpnameDetailModal()`.
3. **Kartu Stok (`ListStockMovements` & `StockMovementsTable`) (CRITICAL):** Dropdown & query `getStockCardData()` bisa membaca pergerakan stok cabang mana saja.
4. **Focus Product & `FocusProductRule` (CRITICAL):** `FocusProductRule` masih global (tanpa `branch_id`), tab badge & modal `create_manual` di `ListFocusProducts` unscoped semua cabang, dan `StockOpnamePreset` + `FocusProductRule` belum di-clone di `CreateBranch`.

## 2. User Flow & Actors
1. User membuka **Review Stok Opname** → hanya periode & penugasan milik cabang aktif yang dapat dibuka, disetujui, atau di-finalize.
2. User membuka **Laporan Persediaan Akhir / Daftar Stok / Pergerakan Stok / Stok Opname** atau **Kartu Stok** → user 1 cabang terkunci ketat pada cabang aktif (tidak bisa konsolidasi atau membuka detail opname cabang lain).
3. User mengelola **Focus Product** & **Aturan Focus Product** → seluruh badge, rekomendasi, aturan, dan pembuatan manual terisolasi per cabang aktif; cabang baru otomatis mendapatkan salinan `StockOpnamePreset` dan `FocusProductRule`.

## 3. Data / Entity & Business Rules
1. **`StockOpnameReview.php`:** `mount()` (L47–57), `findReviewablePeriod()` (L212–223), dan `findReviewableAssignment()` (L225–239) wajib memfilter `where('branch_id', BranchHelper::getActiveBranchId())` (untuk assignment via `whereHas('period', fn ($q) => $q->where('branch_id', $activeBranchId))`).
2. **4 Laporan Inventori:** Ganti `Branch::orderBy('name')->pluck(...)` menjadi `BranchHelper::getAllowedBranchesQuery()->pluck('name', 'id')`, `required(fn () => !BranchHelper::canAccessAllBranches())`, dan clamp `$branchId` di `getReportDataProperty()`. Pada `StockOpnameReport::openOpnameDetailModal()` (L60–65), validasi `$opname->branch_id` terhadap cabang yang diizinkan / aktif.
3. **`ListStockMovements.php`:** Ganti dropdown `branchId` (L69–74) ke `BranchHelper::getAllowedBranchesQuery()`, dan validasi `$branchId` di `getStockCardData()` (L108–145). Di `StockMovementsTable.php` (L118–135), scope `product_variant_id` ke varian yang punya `branchStocks` cabang aktif dan hapus/scope filter `branch_id`.
4. **`FocusProductRule` & `ListFocusProducts`:** Migrasi tambah `branch_id` FK ke `focus_product_rules` + backfill clone ke semua cabang aktif + composite `unique(branch_id, code)`. Update `EvaluateFocusRules` agar mengevaluasi aturan per cabang. Scope semua tab badge & `create_manual` di `ListFocusProducts.php` (L31–84) ke cabang aktif.
5. **Provisioning `CreateBranch.php`:** Tambahkan kloning `StockOpnamePreset` dan `FocusProductRule` terisolasi untuk cabang baru.
6. **Kompatibilitas Inter-Branch Transfer:** Karena `StockMovement` dipasangi `BelongsToBranch`, pastikan `CompleteStockTransfer`, `RevertStockTransferEffects`, `ProcessInventoryMutationTransit`, `ProcessInventoryMutationReceived`, dan laporan konsolidasi Owner memakai `StockMovement::withoutBranchScope()` saat menyentuh cabang lawan.

## 4. Affected Pages / Impact Map
Seluruh Resource & Page di grup menu **Backoffice > Inventori** dan **Backoffice > Persediaan**:
1. `app/Filament/Pages/StockOpnameReview.php` (CRITICAL IDOR)
2. `app/Filament/Pages/Reports/EndingInventoryReport.php`
3. `app/Filament/Pages/Reports/StockListReport.php`
4. `app/Filament/Pages/Reports/StockMovementReport.php`
5. `app/Filament/Pages/Reports/StockOpnameReport.php` (+ IDOR modal detail)
6. `app/Filament/Resources/StockMovements/Pages/ListStockMovements.php` & `Tables/StockMovementsTable.php`
7. `app/Filament/Resources/StockOpnames/`, `StockOpnamePeriods/`, `StockOpnamePresets/`
8. `app/Filament/Resources/FocusProductResource.php`, `Pages/ListFocusProducts.php`, `FocusProductRule` model
9. `app/Filament/Resources/StockTransferResource.php` & `InventoryMutations/` (verifikasi regresi inter-branch + `withoutBranchScope()` pada `StockMovement`)
10. `app/Actions/Branch/CreateBranch.php` (clone `StockOpnamePreset` & `FocusProductRule`).

## 5. Edge Cases
- **Transfer Antar Cabang (`StockTransfer` & `InventoryMutation`):** Kedua proses ini sah menulis `StockMovement` & `ProductBranchStock` di cabang pengirim dan cabang penerima dalam satu transaksi — wajib diuji agar pemasangan `BelongsToBranch` di `StockMovement` tidak mematahkan transfer stok antar cabang.
- **Finalize Stock Opname Lintas Cabang:** User Cabang A yang menembak URL `/backoffice/stock-opname-review?period_id=<id_cabang_B>` atau memanggil action `finalizePeriod` harus mendapat 404/ditolak dan stok Cabang B tetap utuh.

## 6. Acceptance Criteria & Test Plan
- [ ] **IDOR `StockOpnameReview` (CRITICAL):** `mount()`, `findReviewablePeriod()`, dan `findReviewableAssignment()` wajib memfilter ketat `branch_id = BranchHelper::getActiveBranchId()` agar user tidak pernah bisa melihat, menyetujui, revisi, atau mem-finalize opname cabang lain.
- [ ] **4 Laporan Inventori (CRITICAL):** `EndingInventoryReport`, `StockListReport`, `StockMovementReport`, dan `StockOpnameReport` wajib memakai `BranchHelper::getAllowedBranchesQuery()`, men-lock `branch_id` untuk non-global user (tanpa bypass konsolidasi `null`), dan menutup IDOR `StockOpnameReport::openOpnameDetailModal()` dengan cek `branch_id`.
- [ ] **Kartu Stok (`ListStockMovements` & `StockMovementsTable`):** Scope dropdown `branchId` ke `BranchHelper::getAllowedBranchesQuery()` (clamp non-global ke cabang aktif), validasi `branchId` di `getStockCardData()`, dan scope filter `branch_id` & `product_variant_id` di `StockMovementsTable`.
- [ ] **Focus Product & `FocusProductRule` (CRITICAL):** Tambahkan `branch_id` FK + backfill & composite `unique(branch_id, code)` pada `focus_product_rules`, clone `FocusProductRule` dan `StockOpnamePreset` di `CreateBranch`, scope semua tab badge & modal `create_manual` di `ListFocusProducts`, serta hapus/scope filter `branch_id` di `FocusProductResource`.
- [ ] **Composite Unique Constraint per Cabang:** Ubah unique global menjadi composite `(branch_id, ...)` untuk `stock_opnames.opname_number` dan `focus_products.focus_number`.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada `StockOpname`, `StockOpnamePeriod`, `StockOpnamePreset`, `StockMovement`, `FocusProduct`, dan `FocusProductRule` (JANGAN pasang pada `StockTransfer` & `InventoryMutation` karena lintas 2 cabang; pastikan mutasi/transfer tetap memakai `withoutBranchScope()` saat akses `StockMovement` cabang tujuan).
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk `StockOpnameReview` IDOR, 4 Laporan Inventori, `ListStockMovements`, `FocusProduct`/`FocusProductRule`, kloning `StockOpnamePreset` & `FocusProductRule` di `CreateBranch`, serta regresi `StockTransfer` & `InventoryMutation`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
