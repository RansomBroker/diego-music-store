---
id: PRD-035-isolasi-cabang-front-office-tahap-9-pos-kasir-tr
task_id: TASK-035
title: 'Isolasi Cabang Front Office Tahap 9: POS Kasir, Transaksi, Kas/Shift, Metode
  Bayar, Voucher & Antrian Sales'
mode: existing
entities:
- PaymentMethod
- Voucher
- Sale
- PosHeldTransaction
- CashSession
- CashTransaction
- SalesQueueMember
- SupplierPayment
- CustomerDeposit
- ServiceOrder
- SaleCategory
- Account
- Branch
fields:
- branch_id
- code
- account_id
- deposit_number
- ticket_code
keywords:
- 'Isolasi Cabang Front Office Tahap 9: POS Kasir, Transaksi, Kas/Shift, Metode Bayar,
  Voucher & Antrian Sales'
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  - JournalItem
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - account_id
  - branch_id
  - code
  lines:
  - 64
  - 65
  - 103
  - 107
  - 298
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
  - account_id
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
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 67
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - AccountClassification
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - code
  - name
  lines:
  - 42
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  - code
  lines:
  - 37
  - 71
  - 73
  - 106
  - 108
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - AssetDisposal
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  - code
  lines:
  - 33
  - 49
  - 210
  - 219
  - 221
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
- surface: 'Filament Resource: JournalEntryForm'
  surface_type: filament_resource
  path: app/Filament/Resources/JournalEntries/Schemas/JournalEntryForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  lines:
  - 29
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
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
updated_at: '2026-12-11T09:54:31.461591+00:00'
---

# Isolasi Cabang Front Office Tahap 9: POS Kasir, Transaksi, Kas/Shift, Metode Bayar, Voucher & Antrian Sales

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada modul inti **Front Office — POS Kasir, Transaksi, Kas/Shift, Pembayaran, Metode Bayar & Voucher**:
1. **`PaymentMethod` Global (CRITICAL):** `payment_methods` belum punya `branch_id`, padahal kolom `account_id`-nya menunjuk ke COA milik 1 cabang saja — checkout di cabang lain berisiko memposting jurnal ke akun kas/bank cabang yang salah!
2. **IDOR POS Core (CRITICAL):** `WithPaymentHandling::processPayment()` bisa mengedit `Sale` cabang lain, dan `WithDraftTransactions::deleteHeldTransaction()` bisa menghapus draft/hold cabang & user lain.
3. **`PosSupplierPayments` (CRITICAL):** `orWhereHas` tanpa kurung di `render()` membobol filter cabang saat search, plus IDOR `Sale::find` & `SupplierPayment::find` di `save`/`showDetails`/`postPayment`/`deletePayment`.
4. **`Voucher` Global (HIGH):** `vouchers` belum punya `branch_id`, sehingga kuota `used_count`/`max_uses` & kode promo terpakai lintas cabang.
5. **Kas/Shift & Antrian Sales (HIGH):** `POSCashSession` & `POSDailyCash` tidak memvalidasi `branch_id` akun transfer, dan `SalesQueueWidget` tidak memfilter `branch_id` pada aksi antrian serta `$branchId` tidak `#[Locked]`.

## 2. User Flow & Actors
1. Kasir membuka POS di Cabang A → metode pembayaran & akun COA-nya, voucher promo, antrian sales, draft/hold, dan edit transaksi 100% terisolasi ke Cabang A.
2. Kasir/Admin melakukan transfer kas di Shift Kasir / Kas Harian atau pelunasan piutang/supplier → hanya akun COA & transaksi milik Cabang A yang dapat diakses dan diposting.
3. Owner membuat cabang baru → cabang baru otomatis mewarisi `PaymentMethod` yang `account_id`-nya sudah ter-remap ke COA cabang baru tersebut.

## 3. Data / Entity & Business Rules
1. **`PaymentMethod` per Cabang + Auto-Remap COA:**
   - Tambah `branch_id` FK ke `branches` pada `payment_methods` dan ubah `unique('code')` → `unique(['branch_id', 'code'])`.
   - Backfill: untuk setiap cabang aktif, clone seluruh `PaymentMethod` eksisting dan remap `account_id` ke akun `accounts` milik cabang tersebut yang memiliki `code` COA sama (`Account::withoutBranchScope()->where('branch_id', $targetBranchId)->where('code', $sourceAccount->code)->value('id')`).
   - Update `PaymentMethod::resolveForCheckout(?int $branchId)` dan `getFilterOptions(?int $branchId)` agar wajib menyaring `branch_id`.
   - Update `CreateBranch.php`: clone `PaymentMethod` setelah `ProvisionBranchCoaAccounts` dengan remap `account_id` berdasarkan COA `code`.
2. **`Voucher` per Cabang:**
   - Tambah `branch_id` FK ke `branches` pada `vouchers`, ubah `unique('code')` → `unique(['branch_id', 'code'])`, backfill ke cabang aktif, dan filter `PosVouchers` + redeem POS per cabang aktif.
3. **Tutup IDOR & `orWhereHas`:**
   - `WithPaymentHandling.php:176`: `Sale::where('branch_id', $this->selectedBranchId)->findOrFail($this->editingSaleId)`.
   - `WithDraftTransactions.php:144`: `PosHeldTransaction::where('branch_id', $this->resolveHeldTransactionBranchId())->where('user_id', Auth::id())->find($holdId)`.
   - `PosSupplierPayments.php:353-356`: bungkus `where(fn ($sq) => $sq->where('invoice_number', ...)->orWhereHas('customer', ...))`, serta filter `branch_id` pada L243, L276, L293, L322.
   - `POSCashSession.php:187-204` & `POSDailyCash.php:335-351`: validasi `Rule::exists('accounts', 'id')->where('branch_id', $branchId)` + `Account::where('branch_id', $branchId)->findOrFail(...)`.
   - `SalesQueueWidget.php:20,61,89,113,138`: `#[Locked] public int $branchId = 0;` + `where('branch_id', $this->branchId)`.

## 4. Affected Pages / Impact Map
Seluruh halaman operasional transaksi & kasir di **Front Office (POS)**:
1. `app/Livewire/POS.php` + `Traits/POS/WithPaymentHandling.php`, `WithDraftTransactions.php`, `WithCustomerManagement.php`
2. `app/Livewire/PosPaymentMethods.php` + `app/Models/PaymentMethod.php` + `app/Actions/Branch/CreateBranch.php`
3. `app/Livewire/PosVouchers.php` + `app/Models/Voucher.php`
4. `app/Livewire/PosSupplierPayments.php` (CRITICAL `orWhereHas` & IDOR)
5. `app/Livewire/POSCashSession.php` & `app/Livewire/POSDailyCash.php`
6. `app/Livewire/Pos/SalesQueueWidget.php`
7. `app/Livewire/POSTransactions.php`, `PosSaleCategories.php`, `PosSalesQuotations.php`, `PosCustomerDeposits.php`, `PosCustomerPayments.php`, `PosServiceManagement.php` (verifikasi & `BelongsToBranch`).

## 5. Edge Cases
- **Backfill `PaymentMethod` ke `SalePayment` Eksisting:** Transaksi `sale_payments` lama yang menyimpan `payment_method_id` atau `payment_method` string harus tetap tampil normal di riwayat transaksi & cetak ulang struk setelah migrasi.
- **`PublicServiceTrackingController`:** Karena `ServiceOrder` akan memakai `BelongsToBranch`, pastikan halaman publik tracking service tetap bekerja (aman karena `BranchScope` bypass saat `!Auth::check()`, dan tambahkan `withoutBranchScope()` jika perlu diakses saat login).
- **Antrian Sales Multi-Tab:** Dengan `#[Locked]` pada `$branchId`, client tidak bisa memanipulasi payload Livewire untuk mengubah status antrian sales cabang lain.

## 6. Acceptance Criteria & Test Plan
- [ ] **Isolasi `PaymentMethod` per Cabang (CRITICAL):** Migrasi tambah `branch_id` FK ke `branches` pada `payment_methods`, ubah `unique('code')` menjadi composite `unique(branch_id, code)`, backfill kloning untuk setiap cabang aktif dengan **auto-remap `account_id` ke COA cabang masing-masing berdasarkan COA `code`**, pasang trait `BelongsToBranch`, scope `PaymentMethod::resolveForCheckout($branchId)` & `getFilterOptions($branchId)` & `PosPaymentMethods`, dan tambahkan kloning `PaymentMethod` (dengan remap `account_id`) di `CreateBranch.php`.
- [ ] **Isolasi `Voucher` per Cabang (HIGH):** Migrasi tambah `branch_id` FK ke `branches` pada `vouchers`, ubah `unique('code')` menjadi composite `unique(branch_id, code)`, backfill aman, pasang trait `BelongsToBranch`, dan scope `PosVouchers` + validasi redeem voucher di POS checkout ke cabang aktif.
- [ ] **IDOR POS Core (`WithPaymentHandling` & `WithDraftTransactions`) (CRITICAL):** `WithPaymentHandling::processPayment()` (L176) wajib `Sale::where('branch_id', $this->selectedBranchId)->findOrFail($this->editingSaleId)`; `WithDraftTransactions::deleteHeldTransaction()` (L144) wajib filter `where('branch_id', $this->resolveHeldTransactionBranchId())->where('user_id', Auth::id())`.
- [ ] **SQL `orWhereHas` Leak & IDOR `PosSupplierPayments` (CRITICAL):** Bungkus `orWhereHas('customer', ...)` di `render()` (L353–356) ke dalam closure `where(fn ($q) => ...)`, dan tambah filter `where('branch_id', $activeBranchId)` pada `save()` (L243 `Sale::find`), `showDetails()` (L276), `postPayment()` (L293), dan `deletePayment()` (L322).
- [ ] **Transfer Akun Kas/Shift (`POSCashSession` & `POSDailyCash`) (HIGH):** Validasi `transferSourceAccountId` & `transferDestinationAccountId` wajib `Rule::exists('accounts', 'id')->where('branch_id', $branchId)` dan `Account::where('branch_id', $branchId)->findOrFail(...)`.
- [ ] **Antrian Sales (`SalesQueueWidget`) (HIGH):** Beri attribute `#[Locked]` pada `public int $branchId`, dan filter `where('branch_id', $this->branchId)` pada `startDuty()`, `completeDuty()`, `toggleOffDuty()`, dan `selectForTransaction()`.
- [ ] **Composite Unique & `BelongsToBranch`:** Ubah unique global `customer_deposits.deposit_number` & `service_orders.ticket_code` menjadi composite `(branch_id, ...)`; pasang `BelongsToBranch` pada `PaymentMethod`, `Voucher`, `CashSession`, `PosHeldTransaction`, `SalesQueueMember`, `SalesDutyLog`, `CustomerDeposit`, `ServiceOrder`, dan `SaleCategory`.
- [ ] **Verifikasi Regresi Halaman Operasional FO Lainnya:** Pastikan `POSTransactions`, `PosSaleCategories`, `PosSalesQuotations`, `PosCustomerDeposits`, `PosCustomerPayments`, dan `PosServiceManagement` terisolasi ketat per cabang aktif.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk `PaymentMethod` (termasuk remap COA & clone `CreateBranch`), `Voucher`, `WithPaymentHandling`/`WithDraftTransactions`, `PosSupplierPayments` search & IDOR, `POSCashSession`/`POSDailyCash` transfer akun, dan `SalesQueueWidget`.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
