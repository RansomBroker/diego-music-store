---
id: PRD-036-isolasi-cabang-front-office-tahap-10-dashboard-f
task_id: TASK-036
title: 'Isolasi Cabang Front Office Tahap 10: Dashboard FO & Seluruh Laporan Front
  Office (Sales, Performa, AR, Kas, Stok & Antrian)'
mode: existing
entities:
- Sale
- SaleItem
- CashTransaction
- ProductBranchStock
- ProductBranchPrice
- CommissionScheme
- User
- Branch
fields:
- branch_id
- selectedBranchId
- cost_price
- hpp
keywords:
- 'Isolasi Cabang Front Office Tahap 10: Dashboard FO & Seluruh Laporan Front Office
  (Sales, Performa, AR, Kas, Stok & Antrian)'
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Sale
  - SaleItem
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - hpp
  - product_variant_id
  lines:
  - 86
  - 276
  - 278
  - 300
  - 307
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - cost_price
  - hpp
  lines:
  - 51
  - 174
  - 284
  - 381
  - 461
- surface: 'Filament Resource: StockMovementsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/StockMovements/Tables/StockMovementsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  lines:
  - 121
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  - ProductBranchStock
  - ProductVariant
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  lines:
  - 75
  - 85
  - 86
  - 91
  - 101
- surface: 'Livewire: StockOpnameTasks'
  surface_type: livewire_component
  path: app/Livewire/StockOpnameTasks.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  - StockOpnameItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cost_price
  - hpp
  lines:
  - 151
  - 157
  - 166
  - 315
  - 396
- surface: 'Blade View: backoffice.products.stock-card-modal'
  surface_type: blade_view
  path: resources/views/backoffice/products/stock-card-modal.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  via: app/Filament/Resources/Products/Tables/ProductsTable.php
- surface: 'Blade View: backoffice.products.stock-movements-table'
  surface_type: blade_view
  path: resources/views/backoffice/products/stock-movements-table.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PricingTier
  - Product
  - ProductVariant
  - StockMovement
  - Supplier
  - Unit
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  via: app/Filament/Resources/Products/Schemas/ProductForm.php
- surface: 'Blade View: filament.focus-products.stock-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/stock-tab.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  - Sale
  - SaleItem
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.pages.reports.ending-inventory-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/ending-inventory-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - cost_price
  via: app/Filament/Pages/Reports/EndingInventoryReport.php
- surface: 'Blade View: filament.pages.reports.stock-list-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-list-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - cost_price
  - hpp
  via: app/Filament/Pages/Reports/StockListReport.php
- surface: 'Blade View: filament.pages.reports.stock-movement-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-movement-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - hpp
  via: app/Filament/Pages/Reports/StockMovementReport.php
- surface: 'Blade View: filament.pages.reports.stock-opname-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/stock-opname-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - cost_price
  via: app/Filament/Pages/Reports/StockOpnameReport.php
- surface: 'Export/Report: GenerateEndingInventoryReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateEndingInventoryReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - cost_price
  - hpp
  lines:
  - 31
- surface: 'Export/Report: GenerateStockListReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateStockListReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - cost_price
  - hpp
  lines:
  - 27
- surface: 'Export/Report: GenerateStockMovementReport'
  surface_type: export_report
  path: app/Actions/Inventory/GenerateStockMovementReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockMovement
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  lines:
  - 37
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  - ProductVariant
  - Sale
  - SaleCategory
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cost_price
  - discount_amount
  - hpp
  - notes
  - quantity
  - sale_id
  - sales_rep_id
  lines:
  - 78
  - 138
  - 147
  - 196
  - 332
new_screens: []
updated_at: '2026-12-11T09:54:44.437929+00:00'
---

# Isolasi Cabang Front Office Tahap 10: Dashboard FO & Seluruh Laporan Front Office (Sales, Performa, AR, Kas, Stok & Antrian)

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada **Dashboard Front Office & seluruh halaman Laporan Front Office**:
1. **`PosReports` (HIGH):** Property publik `$selectedBranchId` tidak divalidasi terhadap cabang yang diizinkan (tampering ke ID cabang lain atau `null` membocorkan laporan penjualan, AR Aging, AR Settlement, Kas Harian, & Valuasi Stok cabang lain) + tidak ada `boot()` permission guard.
2. **`PosBranchPerformance` (HIGH + Guardrail):** `$selectedBranchId` tidak divalidasi, mode `'all'` tidak memfilter `whereIn('branch_id', $allowedBranchIds)`, dan COGS membaca `product_variants.cost_price/hpp` global alih-alih `product_branch_prices`.
3. **`PosReportsSalesQueue` (HIGH):** `exportExcel()` & `getSalesUsersProperty()` memakai `$selectedBranchId` tanpa validasi cabang.
4. **`PosReportsSales` (MEDIUM):** Dropdown filter sales & kasir membocorkan nama user dari semua cabang.
5. **`FrontOfficeDashboard` & `GetSalesEmployeeDashboardData` (MEDIUM):** Fallback `CommissionScheme` dan agregasi `$monthlySales`/`$todaySales` belum memfilter `branch_id`.

## 2. User Flow & Actors
1. User 1 cabang membuka Dashboard FO atau salah satu Laporan FO (Penjualan, Performa Cabang, Antrian Sales, AR Aging, AR Settlement, Kas Harian, Stok & Harga) → hanya data & daftar sales/kasir cabangnya sendiri yang muncul, meskipun payload Livewire dimodifikasi.
2. Owner yang memiliki akses semua cabang tetap dapat beralih antar cabang atau melihat konsolidasi sesuai hak aksesnya.

## 3. Data / Entity & Business Rules
1. **Helper Validasi Branch Filter Livewire:** Setiap komponen laporan FO yang memiliki `public $selectedBranchId` wajib memvalidasi nilai input terhadap `BranchHelper::getAllowedBranchesQuery()->pluck('id')`:
   - Jika `!BranchHelper::canAccessAllBranches()`, nilai `null` atau `'all'` wajib di-clamp ke `BranchHelper::getActiveBranchId()` (atau `whereIn('branch_id', $allowedBranchIds)` bila user di-assign ke >1 cabang).
   - Jika nilai integer di luar `$allowedBranchIds`, tolak/reset ke `BranchHelper::getActiveBranchId()`.
2. **`PosBranchPerformance.php` COGS:** Join `product_branch_prices` berdasarkan `product_variant_id` & `sales.branch_id` sehingga COGS menggunakan `COALESCE(pbp.cost_price, pbp.hpp, pv.cost_price, pv.hpp, 0)`.
3. **`PosReportsSales.php` (L324–330):** Bungkus query `$salesUsers` & `$cashierUsers` agar `whereHas('branches', fn ($b) => $b->whereIn('branches.id', $branchScopeIds))` berlaku pada cabang `whereHas('roles', ...)`.
4. **`FrontOfficeDashboard.php` (L102–109) & `GetSalesEmployeeDashboardData.php` (L82–101):** Pastikan seluruh query `CommissionScheme` & `Sale` memakai `where('branch_id', $branchId)`.

## 4. Affected Pages / Impact Map
Seluruh halaman Dashboard & Laporan di **Front Office**:
1. `app/Livewire/PosReports.php` (HIGH — unvalidated `$selectedBranchId` & no `boot()` guard)
2. `app/Livewire/PosBranchPerformance.php` (HIGH — `'all'` leak + global COGS violation)
3. `app/Livewire/PosReportsSalesQueue.php` (HIGH — unvalidated `$selectedBranchId`)
4. `app/Livewire/PosReportsSales.php` (MEDIUM — unscoped sales/cashier dropdown)
5. `app/Livewire/FrontOfficeDashboard.php` (MEDIUM — unscoped `CommissionScheme` fallback)
6. `app/Actions/SalesDashboard/GetSalesEmployeeDashboardData.php` (MEDIUM — unscoped `$monthlySales`/`$todaySales`)
7. `app/Livewire/OwnerDashboardWidgets.php`, `SalesEmployeeDashboardWidgets.php`, `PosReportsArAging.php`, `PosReportsArSettlement.php`, `PosReportsDailyCash.php`, `PosReportsStockPrices.php` (verifikasi ketat & regresi).

## 5. Edge Cases
- **Owner Memilih "Semua Cabang":** Owner (`canAccessAllBranches() === true`) tetap dapat melihat angka konsolidasi pada `PosReports`, `PosBranchPerformance`, `PosReportsSales`, dan `PosReportsSalesQueue` (dengan `withoutBranchScope()` jika model terkait sudah memakai `BelongsToBranch`).
- **Tampering Payload Livewire:** User 1 cabang yang mengubah property `selectedBranchId` via DevTools/Livewire request ke ID cabang lain atau `null` harus selalu tetap menerima data cabangnya sendiri.

## 6. Acceptance Criteria & Test Plan
- [ ] **Validasi `$selectedBranchId` & Permission di `PosReports` (HIGH):** Tambahkan `boot()` permission guard, validasi `$this->selectedBranchId` terhadap `BranchHelper::getAllowedBranchesQuery()->pluck('id')` di `updatedSelectedBranchId()` & `render()`, dan larang fallback `null` (konsolidasi semua cabang) bagi user non-global.
- [ ] **Isolasi & Per-Branch COGS di `PosBranchPerformance` (HIGH/MEDIUM):** Validasi `$selectedBranchId` terhadap cabang yang diizinkan; saat `'all'` oleh non-global user, wajib filter `whereIn('branch_id', $allowedBranchIds)` pada `Sale`, `CashTransaction`, `ProductBranchStock`, dan `arSales`; serta ganti pembacaan COGS global `product_variants.cost_price/hpp` (L87, L146) dengan harga per cabang (`product_branch_prices` fallback `product_variants` sesuai guardrail `GR-AUTO-BRANCH-PRICING`).
- [ ] **Validasi `$selectedBranchId` di `PosReportsSalesQueue` (HIGH):** Validasi `$this->selectedBranchId` pada `exportExcel()` (L58) dan `getSalesUsersProperty()` (L118) terhadap `BranchHelper::getAllowedBranchesQuery()`.
- [ ] **Scope Dropdown Sales/Kasir di `PosReportsSales` (MEDIUM):** Perbaiki query `$salesUsers` & `$cashierUsers` (L324–330) agar bagian `whereHas('roles', ...)` juga ter-scope ke `$branchScopeIds` (tidak membocorkan user sales/kasir cabang lain).
- [ ] **Dashboard FO & Sales (`FrontOfficeDashboard` & `GetSalesEmployeeDashboardData`) (MEDIUM):** Filter fallback `CommissionScheme` di `FrontOfficeDashboard::render()` (L102–109) dengan `where('branch_id', $branchId)`, dan tambahkan `where('branch_id', $branchId)` pada `$monthlySales` & `$todaySales` di `GetSalesEmployeeDashboardData.php` (L82–101).
- [ ] **Verifikasi Regresi Seluruh Laporan & Widget FO Lainnya:** Pastikan `OwnerDashboardWidgets`, `SalesEmployeeDashboardWidgets`, `PosReportsArAging`, `PosReportsArSettlement`, `PosReportsDailyCash`, dan `PosReportsStockPrices` tidak bisa di-tamper ke cabang lain.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk tampering `$selectedBranchId` di `PosReports`, `PosBranchPerformance`, `PosReportsSalesQueue`, filter dropdown `PosReportsSales`, `FrontOfficeDashboard`, dan `GetSalesEmployeeDashboardData`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
