---
id: PRD-030-isolasi-cabang-backoffice-tahap-4-pembelian-po-p
task_id: TASK-030
title: 'Isolasi Cabang Backoffice Tahap 4: Pembelian (PO, Pembelian, Retur, Pelunasan
  Hutang, DO & 4 Laporan Pembelian)'
mode: existing
entities:
- PurchaseOrder
- PurchaseTransaction
- PurchaseReturn
- SupplierPayment
- DeliveryOrder
- Account
- Supplier
- Branch
fields:
- branch_id
- po_number
- transaction_no
- return_no
- payment_no
- do_number
- refund_account_id
keywords:
- 'Isolasi Cabang Backoffice Tahap 4: Pembelian (PO, Pembelian, Retur, Pelunasan Hutang,
  DO & 4 Laporan Pembelian)'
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
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - transaction_no
  lines:
  - 67
  - 160
  - 161
  - 162
  - 198
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseReturn
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - return_no
  - status
  lines:
  - 31
  - 67
  - 99
  - 177
  - 178
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - payment_no
  lines:
  - 32
  - 67
  - 156
  - 157
  - 158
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
  - transaction_no
  lines:
  - 136
- surface: 'Filament Resource: DeliveryOrdersTable'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Tables/DeliveryOrdersTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - DeliveryOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - do_number
  lines:
  - 81
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 47
  - 75
  - 80
  - 109
  - 150
- surface: 'Filament Resource: PurchaseReturnsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseReturn
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - classification
  - code
  - is_active
  - is_header
  - name
  - refund_account_id
  - return_no
  lines:
  - 109
  - 110
  - 122
  - 136
  - 138
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - PurchaseOrder
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - po_number
  - status
  lines:
  - 56
  - 66
  - 292
  - 293
  - 312
- surface: 'Filament Resource: SupplierPaymentForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SupplierPayments/Schemas/SupplierPaymentForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  - SupplierPaymentItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount_due
  - amount_paid
  - branch_id
  - is_final_settlement
  - item_type
  - name
  - purchase_transaction_id
  - status
  lines:
  - 65
  - 165
  - 199
  - 213
  - 344
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - transaction_no
  lines:
  - 223
  - 240
  - 351
  - 531
  - 572
- surface: 'Blade View: backoffice.purchase-orders.print'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/print.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - po_number
  lines:
  - 5
  - 155
  - 160
  - 165
  - 170
  via: app/Http/Controllers/BackOffice/PurchaseOrderPrintController.php
- surface: 'Blade View: filament.components.purchase-return-detail'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-detail.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseReturn
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - return_no
  via: app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php
- surface: 'Blade View: filament.components.purchase-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-partial-form.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseReturn
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - transaction_no
  lines:
  - 3
  via: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
- surface: 'Blade View: filament.pages.reports.purchase-return-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-return-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseReturn
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - by_type
  - entries
  - phone
  - return_no
  - supplier_name
  - total_amount
  - total_qty_returned
  - total_transactions
  lines:
  - 24
  - 31
  - 33
  - 37
  via: app/Filament/Pages/Reports/PurchaseReturnReport.php
- surface: 'Blade View: filament.pages.reports.supplier-payment-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/supplier-payment-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - payment_no
  via: app/Filament/Pages/Reports/SupplierPaymentReport.php
- surface: 'Export/Report: GenerateVendorLedgerReport'
  surface_type: export_report
  path: app/Actions/Accounting/GenerateVendorLedgerReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  - SupplierPayment
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  - payment_no
  - phone
  - status
  - transaction_no
  lines:
  - 15
  - 36
  - 51
  - 61
  - 73
- surface: 'Export/Report: GenerateAccountsPayableReport'
  surface_type: export_report
  path: app/Actions/Procurement/GenerateAccountsPayableReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - Supplier
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  - transaction_no
  lines:
  - 33
  - 35
  - 37
  - 183
  - 210
new_screens: []
updated_at: '2026-12-11T09:52:15.480927+00:00'
---

# Isolasi Cabang Backoffice Tahap 4: Pembelian (PO, Pembelian, Retur, Pelunasan Hutang, DO & 4 Laporan Pembelian)

## 1. Problem & Goal
Menutup sisa celah isolasi cabang di grup menu **Backoffice > Pembelian** yang terlewat setelah TASK-015:
1. **Bypass Konsolidasi di 4 Laporan Pembelian/Hutang (CRITICAL):** `AccountsPayableReport`, `PurchaseReport`, `PurchaseReturnReport`, & `SupplierPaymentReport` mengizinkan user 1 cabang mengosongkan filter cabang (`x`) sehingga `$branchId` menjadi `null` dan membocorkan data semua cabang.
2. **`PurchaseReturnsTable` Modal Edit (HIGH):** Memanggil `AccountHelper::cashAndBankQuery()` tanpa `$branchId` + fallback `Account::where(...)` tanpa `branch_id`, melist akun kas/bank semua cabang.
3. **`DeliveryOrderForm` (HIGH):** Dropdown `branch_id` unscoped dan validasi `do_number` unique global.
4. **`PayPurchaseOrderDownPayment` (HIGH):** `Account::find($bankAccountId)` tanpa validasi kecocokan `branch_id` dengan PO.
5. **Server-side check & Composite Unique:** `ListPurchaseReturns` belum cek `branch_id` saat `PurchaseTransaction::findOrFail()`, dan 5 tabel pembelian masih pakai unique global nomor dokumen.

## 2. User Flow & Actors
1. User 1 cabang membuka Laporan Pembelian / Hutang / Retur / Pelunasan di Backoffice → filter cabang terkunci ke cabang aktif dan tidak bisa dikosongkan untuk mengintip cabang lain.
2. User mengedit Retur Pembelian atau membayar DP PO → akun kas/bank yang muncul dan diposting ke jurnal dijamin hanya milik cabang aktif.
3. User membuat Delivery Order → cabang terkunci ke cabang aktif dan penomoran unik per cabang.

## 3. Data / Entity & Business Rules
1. **Clamp Laporan Pembelian/Hutang:** Jika `!BranchHelper::canAccessAllBranches()`, `$branchId` tidak boleh `null`; wajib fallback/clamp ke `BranchHelper::getActiveBranchId()` dan validasi bahwa `$branchId` berada dalam `BranchHelper::getAllowedBranchesQuery()`.
2. **COA Refund & DP PO:** `PurchaseReturnsTable.php:175-189` wajib pass `$activeBranchId` ke `AccountHelper::cashAndBankQuery($activeBranchId)` dan filter `where('branch_id', $activeBranchId)` pada fallback `Account::where(...)`. `PayPurchaseOrderDownPayment.php:44` wajib memastikan `$bankAccount->branch_id === $po->branch_id`.
3. **DeliveryOrder:** Kunci `branch_id` ke `BranchHelper::getActiveBranchId()` dan `unique('delivery_orders', 'do_number', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('branch_id', $activeBranchId))`.
4. **Migrasi Composite Unique:** Ubah unique global nomor dokumen pada 5 tabel pembelian menjadi `unique(['branch_id', '<doc_no>'])`.
5. **BelongsToBranch:** Pasang trait pada 5 model utama Pembelian.

## 4. Affected Pages / Impact Map
Seluruh Resource & Page di grup menu **Backoffice > Pembelian**:
1. `app/Filament/Pages/Reports/AccountsPayableReport.php`
2. `app/Filament/Pages/Reports/PurchaseReport.php`
3. `app/Filament/Pages/Reports/PurchaseReturnReport.php`
4. `app/Filament/Pages/Reports/SupplierPaymentReport.php`
5. `app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php` & `Pages/ListPurchaseReturns.php`
6. `app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php`
7. `app/Filament/Resources/PurchaseOrders/` & `app/Actions/Procurement/PayPurchaseOrderDownPayment.php`
8. `app/Filament/Resources/PurchaseTransactions/` & `app/Filament/Resources/SupplierPayments/` (sudah diperketat di TASK-015 — pasang `BelongsToBranch` & verifikasi regresi).

## 5. Edge Cases
- **Owner/Admin dengan `canAccessAllBranches()`:** Tetap diizinkan melihat laporan konsolidasi (`branch_id = null`) pada 4 laporan pembelian, sedangkan Manager/Staff 1 cabang tidak pernah bisa mengosongkan filter untuk melihat cabang lain.
- **Migrasi Composite Unique:** Pastikan nama index lama di-drop aman sebelum membuat composite unique index agar kompatibel MySQL & SQLite testing.

## 6. Acceptance Criteria & Test Plan
- [ ] **4 Laporan Pembelian & Hutang (Fix Bypass Konsolidasi):** `AccountsPayableReport`, `PurchaseReport`, `PurchaseReturnReport`, dan `SupplierPaymentReport` wajib men-lock `branch_id` (`required(fn () => !BranchHelper::canAccessAllBranches())`) dan memaksa clamp ke `BranchHelper::getActiveBranchId()` di `getReportDataProperty()` saat user non-global mengosongkan filter cabang (termasuk PDF/Excel export).
- [ ] **Retur Pembelian (`PurchaseReturnsTable` & `ListPurchaseReturns`):** Modal Edit `refund_account_id` wajib memanggil `AccountHelper::cashAndBankQuery($activeBranchId)` beserta fallback query ter-scope `branch_id`, dan `ListPurchaseReturns` memverifikasi `PurchaseTransaction::where('branch_id', $activeBranchId)->findOrFail(...)` di sisi server.
- [ ] **Delivery Order (`DeliveryOrderForm`):** Kunci `branch_id` ke cabang aktif (bukan `relationship('branch', 'name')` bebas) dan ubah validasi `do_number` menjadi `unique` per `branch_id`.
- [ ] **Action DP PO (`PayPurchaseOrderDownPayment`):** Verifikasi `$bankAccount->branch_id === $po->branch_id` (atau resolve via `AccountHelper::resolveAccountForBranch`) sebelum posting jurnal DP PO.
- [ ] **Composite Unique Constraint per Cabang:** Ubah unique global menjadi composite `(branch_id, ...)` untuk `purchase_orders.po_number`, `purchase_transactions.transaction_no`, `purchase_returns.return_no`, `supplier_payments.payment_no`, dan `delivery_orders.do_number`.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada `PurchaseOrder`, `PurchaseTransaction`, `PurchaseReturn`, `SupplierPayment`, dan `DeliveryOrder`.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk 4 laporan pembelian (termasuk skenario clear filter oleh user 1 cabang), Retur Pembelian, Delivery Order, dan `PayPurchaseOrderDownPayment`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
