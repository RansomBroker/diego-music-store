---
id: PRD-053-mode-operasional-pos-penomoran-dokumen-opr-terpi
task_id: TASK-053
title: Mode Operasional POS & Penomoran Dokumen OPR Terpisah
task_type: feature
mode: existing
entities:
- Sale
- SaleItem
- PosReportsOperational
- POS
fields:
- invoice_number
- is_operational_only
- operational_type
keywords:
- Mode Operasional POS & Penomoran Dokumen OPR Terpisah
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
  - cash_session_id
  - closing_amount
  - invoice_number
  - is_operational_only
  - notes
  - sale_id
  - status
  lines:
  - 255
  - 316
  - 333
- surface: 'Blade View: pos.operational-invoice-pdf'
  surface_type: blade_view
  path: resources/views/pos/operational-invoice-pdf.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  matched_fields:
  - invoice_number
  - is_operational_only
  lines:
  - 5
  - 8
  - 11
  - 12
- surface: 'Blade View: pos.operational-invoice'
  surface_type: blade_view
  path: resources/views/pos/operational-invoice.blade.php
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
  - is_operational_only
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_number
  - is_operational_only
  - name
  - operational_type
  lines:
  - 81
  - 141
  - 150
  - 207
  - 343
- surface: 'Action/Service: CalculateSaleCommission'
  surface_type: action_service
  path: app/Actions/Commission/CalculateSaleCommission.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SalesCommissionLog
  access_types:
  - READS
  - WRITES
  matched_fields:
  - commission_amount
  - commission_scheme_id
  - date
  - employee_id
  - invoice_number
  - is_operational_only
  - notes
  - sale_amount
  lines:
  - 16
  - 20
  - 23
  - 27
  - 81
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleItem
  - SalePayment
  - SalesQuotation
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - branch_id
  - created_by
  - customer_id
  - discount_amount
  - grand_total
  - invoice_number
  - is_operational_only
  lines:
  - 27
  - 29
  - 58
  - 76
  - 183
- surface: 'Action/Service: UpdatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/UpdatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleItem
  - SalePayment
  access_types:
  - READS
  - WRITES
  matched_fields:
  - amount
  - invoice_number
  - is_operational_only
  - operational_type
  - payment_method_id
  - reference
  - sale_id
  lines:
  - 25
  - 27
  - 29
  - 92
  - 108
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
  - invoice_number
  lines:
  - 34
  - 66
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQueueMember
  - SalesQuotation
  access_types:
  - LISTENS_EVENT
  - READS
  matched_fields:
  - activeCategory
  - activeSessionInfo
  - addToCart
  - autoSaveDraft
  - availableCategories
  - branchStocks
  - branch_id
  - branches
  lines:
  - 202
  - 236
  - 460
  - 1213
  - 1277
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - invoice_number
  lines:
  - 33
  - 37
  - 43
  - 188
  - 216
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - invoice_number
  lines:
  - 164
  - 296
  - 335
  - 432
  - 472
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - invoice_number
  lines:
  - 147
  - 243
  - 346
- surface: 'Livewire: WithCartManagement'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithCartManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - operational_type
  lines:
  - 462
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
  via: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
- surface: 'Blade View: livewire.pos-cash-session.components.transactions-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  matched_fields:
  - invoice_number
  lines:
  - 45
  - 48
  - 51
  - 54
  - 58
- surface: 'Blade View: livewire.pos-reports.components.tab-sales'
  surface_type: blade_view
  path: resources/views/livewire/pos-reports/components/tab-sales.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  matched_fields:
  - invoice_number
  lines:
  - 86
  - 87
  - 90
  - 93
- surface: 'Blade View: livewire.pos-transactions.components.transactions-table'
  surface_type: blade_view
  path: resources/views/livewire/pos-transactions/components/transactions-table.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  matched_fields:
  - invoice_number
  lines:
  - 24
  - 26
  - 27
  - 30
  - 33
- surface: 'Blade View: pos.receipt-draft'
  surface_type: blade_view
  path: resources/views/pos/receipt-draft.blade.php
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
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Blade View: pos.receipt-pdf'
  surface_type: blade_view
  path: resources/views/pos/receipt-pdf.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  matched_fields:
  - invoice_number
  lines:
  - 2
  - 3
  - 4
  - 5
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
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
  via: app/Http/Controllers/POS/POSReceiptController.php
new_screens: []
updated_at: '2026-12-25T13:55:35.596272+00:00'
---

# Mode Operasional POS & Penomoran Dokumen OPR Terpisah

## 1. Problem & Goal
Transaksi 100% operasional saat ini masih memakan nomor urut invoice penjualan (INV-...) dan belum ada tombol Buat Operasional Baru di halaman Manajemen Operasional.

## 2. User Flow & Actors
User membuka Manajemen Operasional -> klik Buat Operasional Baru -> masuk /pos?mode=operational -> pilih barang & jenis operasional (Operasional Toko/Complimentary/CSR) -> klik Konfirmasi Operasional -> input PIN/OTP 6 digit (Owner bypass) -> tersimpan dengan nomor OPR-... tanpa mengganggu urutan INV-...

## 3. Data / Entity & Business Rules
- Sale::generateOperationalNumber(?int $branchId) menghasilkan format OPR-{BRANCH_TAG}-{YYYYMMDD}-0001 (atau OPR-{YYYYMMDD}-0001 jika branch tag kosong), ter-scope branch_id
- CreatePOSSale memanggil generateOperationalNumber untuk is_operational_only=true dan generateInvoiceNumber untuk transaksi normal/campuran
- Mode operasional POS tidak menyimpan draft ke PosHeldTransaction dan tidak mengizinkan melepas operational_type item

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Transaksi 100% operasional mendapat nomor OPR-{BRANCH_TAG}-{YYYYMMDD}-0001 dan tidak mengganggu urutan INV-...
- Transaksi operasional di Cabang A dan Cabang B memiliki sequence terpisah per cabang
- Tombol 'Buat Operasional Baru' di halaman Manajemen Operasional membuka /pos?mode=operational
- Pada /pos?mode=operational, semua item otomatis bertanda operasional, kontrol pembayaran/invoice disembunyikan, dan konfirmasi memakai modal PIN/OTP 6 digit (Owner bypass)
- Transaksi campuran tetap memakai nomor INV-... dan item operasionalnya muncul di Laporan Manajemen Operasional
- Daftar Transaksi POS tetap menampilkan transaksi 100% operasional dengan badge Operasional
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat PRD & set in_progress
- [ ] Tambah Sale::generateOperationalNumber() di app/Models/Sale.php
- [ ] Pisahkan penomoran operasional di CreatePOSSale.php
- [ ] Tambah mode operasional di POS.php, WithCartManagement.php, WithDraftTransactions.php, WithPaymentHandling.php
- [ ] Update Blade views (pos-reports-operational, pos, cart-sidebar, pos-transactions)
- [ ] Tambah unit/feature tests skenario 2 cabang & verifikasi lulus
