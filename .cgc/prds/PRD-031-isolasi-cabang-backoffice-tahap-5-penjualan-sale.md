---
id: PRD-031-isolasi-cabang-backoffice-tahap-5-penjualan-sale
task_id: TASK-031
title: 'Isolasi Cabang Backoffice Tahap 5: Penjualan (Sales Quotation, Sales Invoice,
  Sales Return & Pelunasan Piutang)'
mode: existing
entities:
- SalesQuotation
- SalesInvoice
- SalesReturn
- Sale
- Account
- Branch
fields:
- branch_id
- quotation_number
- invoice_number
- return_number
keywords:
- 'Isolasi Cabang Backoffice Tahap 5: Penjualan (Sales Quotation, Sales Invoice, Sales
  Return & Pelunasan Piutang)'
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
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 67
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesInvoice
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  - quotation_number
  lines:
  - 29
  - 46
  - 55
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - quotation_number
  lines:
  - 30
  - 58
- surface: 'Filament Resource: SalesQuotationsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Tables/SalesQuotationsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - quotation_number
  lines:
  - 40
  - 80
  - 86
  - 95
  - 99
- surface: 'Filament Page: ListSalesReturns'
  surface_type: filament_page
  path: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 34
  - 66
- surface: 'Filament Resource: SupplierPaymentForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SupplierPayments/Schemas/SupplierPaymentForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 344
  - 346
  - 379
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  - quotation_number
  lines:
  - 174
  - 208
  - 286
  - 700
  - 764
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 33
  - 37
  - 43
  - 181
  - 209
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 64
  - 164
  - 250
  - 291
  - 330
- surface: 'Livewire: PosSalesQuotations'
  surface_type: livewire_component
  path: app/Livewire/PosSalesQuotations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - quotation_number
  lines:
  - 113
  - 124
  - 329
  - 352
  - 366
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 70
  - 125
  - 147
  - 243
  - 346
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SalesDutyLog
  - SalesQueueMember
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  lines:
  - 176
  - 233
  - 250
- surface: 'Blade View: backoffice.sales-invoices.print'
  surface_type: blade_view
  path: resources/views/backoffice/sales-invoices/print.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesInvoice
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - invoice_number
  via: app/Http/Controllers/BackOffice/SalesInvoicePrintController.php
- surface: 'Blade View: filament.components.sales-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/sales-return-partial-form.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - invoice_number
  lines:
  - 13
  - 14
  - 18
  - 28
  via: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
- surface: 'Blade View: filament.pages.reports.accounts-payable-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/accounts-payable-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - invoice_number
  via: app/Filament/Pages/Reports/AccountsPayableReport.php
- surface: 'Blade View: filament.pages.reports.purchase-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-report.blade.php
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
  - invoice_number
  via: app/Filament/Pages/Reports/PurchaseReport.php
new_screens: []
updated_at: '2026-12-11T09:52:28.903067+00:00'
---

# Isolasi Cabang Backoffice Tahap 5: Penjualan (Sales Quotation, Sales Invoice, Sales Return & Pelunasan Piutang)

## 1. Problem & Goal
Menutup seluruh celah isolasi cabang di grup menu **Backoffice > Penjualan** (`SalesQuotation`, `SalesInvoice`, `SalesReturn`) beserta action pelunasan piutang (`SettleCustomerReceivable`) dan constraint unique nomor dokumen penjualan:
1. `SalesQuotationForm` (L49–55) & `SalesInvoiceForm` (L84–90) masih memiliki dropdown `branch_id` bebas (`relationship('branch', 'name')`).
2. `SalesInvoiceForm` (L31) masih memakai validasi `unique` global pada `invoice_number`.
3. `ListSalesReturns` (L66) melakukan `Sale::findOrFail($data['sale_id'])` tanpa verifikasi `branch_id` di server.
4. `SettleCustomerReceivable` (L49) melakukan `Account::find($accountId)` tanpa memverifikasi `$cashAccount->branch_id === $sale->branch_id`, berisiko mendebit kas/bank cabang lain.
5. 4 tabel penjualan masih memakai constraint `unique` global pada nomor dokumen.

## 2. User Flow & Actors
1. User membuat/mengedit Penawaran (`SalesQuotation`), Faktur Penjualan (`SalesInvoice`), atau Retur Penjualan (`SalesReturn`) di Backoffice → seluruh dokumen, pelanggan, referensi transaksi, dan jurnal terkunci ketat ke cabang aktif.
2. Saat melunasi piutang pelanggan, sistem menjamin akun kas/bank yang didebit berasal dari COA cabang yang sama dengan transaksi penjualan.

## 3. Data / Entity & Business Rules
1. **Lock `branch_id` Form Penjualan BO:** Pada `SalesQuotationForm.php:49-55` dan `SalesInvoiceForm.php:84-90`, ganti `Select::make('branch_id')->relationship('branch', 'name')` agar terkunci ke `BranchHelper::getActiveBranchId()` (hidden/disabled) sehingga tidak bisa membuat atau memindahkan dokumen penjualan ke cabang lain.
2. **Validasi Nomor Dokumen per Cabang:** `SalesInvoiceForm.php:31` wajib `unique` dengan `modifyRuleUsing: fn ($rule) => $rule->where('branch_id', BranchHelper::getActiveBranchId())`.
3. **Verifikasi Server-Side:** `ListSalesReturns.php:66` wajib filter `where('branch_id', BranchHelper::getActiveBranchId())` saat `Sale::findOrFail()`. `SettleCustomerReceivable.php:49` wajib memastikan `$cashAccount->branch_id === $sale->branch_id`.
4. **Migrasi Composite Unique:** Ubah unique global pada `sales.invoice_number`, `sales_invoices.invoice_number`, `sales_quotations.quotation_number`, `sales_returns.return_number` menjadi composite `(branch_id, ...)`.
5. **BelongsToBranch:** Pasang trait pada `Sale`, `SalesQuotation`, `SalesInvoice`, `SalesReturn`.

## 4. Affected Pages / Impact Map
Seluruh Resource & Action terkait grup menu **Backoffice > Penjualan**:
1. `app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php`
2. `app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php`
3. `app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php`
4. `app/Actions/Sales/SettleCustomerReceivable.php`
5. Model `Sale`, `SalesQuotation`, `SalesInvoice`, `SalesReturn` & migrasi composite unique nomor dokumen penjualan.

## 5. Edge Cases
- **Laporan Konsolidasi Owner & POS:** Pastikan halaman laporan konsolidasi yang menjumlahkan `Sale` lintas cabang (untuk Owner) memakai `withoutBranchScope()` secara eksplisit saat `BelongsToBranch` dipasang pada `Sale`.
- **Nomor Nota Kembar Antar Cabang:** Cabang A dan Cabang B harus bisa memiliki nomor dokumen sama (jika prefix belum dibedakan) tanpa error SQL unique violation.

## 6. Acceptance Criteria & Test Plan
- [ ] **Sales Quotation (`SalesQuotationForm`):** Kunci `branch_id` ke `BranchHelper::getActiveBranchId()`, pastikan dropdown customer/item ter-scope ke cabang aktif.
- [ ] **Sales Invoice (`SalesInvoiceForm`):** Kunci `branch_id` ke `BranchHelper::getActiveBranchId()` dan ubah validasi `invoice_number` menjadi `unique` per `branch_id`.
- [ ] **Sales Return (`ListSalesReturns`):** Tambahkan verifikasi server-side `Sale::where('branch_id', BranchHelper::getActiveBranchId())->findOrFail($data['sale_id'])` saat submit retur.
- [ ] **Action Pelunasan Piutang (`SettleCustomerReceivable`):** Verifikasi `$cashAccount->branch_id === $sale->branch_id` (atau resolve via `AccountHelper::resolveAccountForBranch`) sebelum posting jurnal pelunasan piutang.
- [ ] **Composite Unique Constraint per Cabang:** Ubah unique global menjadi composite `(branch_id, ...)` untuk `sales.invoice_number`, `sales_invoices.invoice_number`, `sales_quotations.quotation_number`, dan `sales_returns.return_number`.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Pasang trait `BelongsToBranch` pada `Sale`, `SalesQuotation`, `SalesInvoice`, dan `SalesReturn`.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk SQ, Sales Invoice (termasuk nomor invoice sama di 2 cabang), Sales Return server-side guard, dan `SettleCustomerReceivable` menolak akun COA cabang lain.
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
