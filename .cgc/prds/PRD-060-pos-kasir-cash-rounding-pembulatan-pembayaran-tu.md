---
id: PRD-060-pos-kasir-cash-rounding-pembulatan-pembayaran-tu
task_id: TASK-060
title: 'POS Kasir: Cash Rounding (Pembulatan Pembayaran Tunai Up/Down, Struk & Jurnal
  Selisih Pembayaran)'
task_type: feature
mode: existing
entities:
- Sale
- Branch
- JournalEntry
- JournalItem
- Account
fields:
- rounding_amount
- grand_total
- cash_rounding_direction
- cash_rounding_unit
keywords:
- 'POS Kasir: Cash Rounding (Pembulatan Pembayaran Tunai Up/Down, Struk & Jurnal Selisih
  Pembayaran)'
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  - JournalEntry
  - JournalItem
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - account_id
  - account_subtype
  - branch_id
  - classification
  - code
  - is_active
  - is_header
  - journal_entry_id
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
  - classification
  - code
  - is_active
  - is_header
  - name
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
  - 215
  - 261
  - 507
  - 1278
  - 1344
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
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
  - grand_total
  lines:
  - 204
  - 504
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cogs_total
  - grand_total
  - quantity
  - sale_id
  - stock
  lines:
  - 75
  - 87
  - 113
  - 131
  - 148
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - JournalItem
  - Sale
  access_types:
  - READS
  matched_fields:
  - account_id
  - branch_id
  - classification
  - code
  - credit
  - date
  - debit
  - description
  lines:
  - 64
  - 164
  - 255
  - 296
  - 335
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
  - classification
  - code
  - grand_total
  - is_active
  - is_header
  - name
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
  - cash_session_id
  - closing_amount
  - grand_total
  - is_active
  - notes
  - sale_id
  - status
  lines:
  - 282
  - 341
  - 358
- surface: 'Blade View: filament.components.purchase-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-partial-form.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  via: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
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
  - grand_total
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
  - grand_total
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
  - grand_total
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
  - grand_total
  lines:
  - 24
  - 26
  - 27
  - 31
  - 32
- surface: 'Blade View: pos.receipt-draft'
  surface_type: blade_view
  path: resources/views/pos/receipt-draft.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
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
  - grand_total
  lines:
  - 6
  - 7
  - 10
  - 11
  - 12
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
  - grand_total
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Export/Report: SendWhatsAppReceipt'
  surface_type: export_report
  path: app/Actions/Notification/SendWhatsAppReceipt.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  lines:
  - 17
  - 21
  - 101
- surface: 'Export/Report: GenerateSaleDocumentPdf'
  surface_type: export_report
  path: app/Actions/Sales/GenerateSaleDocumentPdf.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  lines:
  - 14
  - 111
  - 166
- surface: 'Export/Report: ReceiptFormatterHelper'
  surface_type: export_report
  path: app/Helpers/ReceiptFormatterHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  lines:
  - 271
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - Sale
  - SaleCategory
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cogs_total
  - created_by
  - date
  - description
  - discount_amount
  - entry_no
  - grand_total
  lines:
  - 81
  - 141
  - 150
  - 207
  - 317
- surface: 'Export/Report: POSReceiptController'
  surface_type: export_report
  path: app/Http/Controllers/POS/POSReceiptController.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  lines:
  - 18
  - 46
  - 63
  - 103
  - 122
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
  - grand_total
  - notes
  - sale_amount
  - sale_id
  lines:
  - 16
  - 20
  - 23
  - 27
  - 81
new_screens: []
updated_at: '2026-12-30T22:43:50.400583+00:00'
---

# POS Kasir: Cash Rounding (Pembulatan Pembayaran Tunai Up/Down, Struk & Jurnal Selisih Pembayaran)

## 1. Problem & Goal
Menambahkan fitur Cash Rounding (pembulatan pembayaran tunai 100% Cash) di POS Kasir dengan default Round Up (pilihan Up / Down / Off dan kelipatan Rp 100 / 500 / 1.000), tercatat di struk, Z-Report/kas sesuai uang fisik, dan jurnal akuntansi seimbang.

## 2. User Flow & Actors
1. Kasir memilih metode pembayaran 100% Cash di modal pembayaran POS.
2. Sistem otomatis membulatkan sesuai default cabang (normal Round Up Rp 100); kasir bisa mengganti ke Round Down, Off, atau kelipatan Rp 100 / Rp 500 / Rp 1.000.
3. Jika metode diganti ke non-tunai atau split payment, rounding otomatis kembali Rp 0.
4. Struk HTML/PDF/thermal menampilkan baris Pembulatan tepat sebelum Total bila != 0.

## 3. Data / Entity & Business Rules
- Kolom baru sales.rounding_amount (signed integer default 0).
- Kolom baru branches.cash_rounding_direction (default 'up') dan branches.cash_rounding_unit (default 100).
- grand_total = max(0, preRoundingGrandTotal + rounding_amount).
- Kredit 411101001 PENJUALAN memakai nominal sebelum pembulatan (dan sebelum potongan poin loyalti).
- Poin loyalti dihitung dari grand_total akhir.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Rounding hanya aktif pada transaksi 100% Cash (bukan split/non-tunai/piutang/operasional).
- Kasir dapat memilih Round Up (default), Round Down, atau Off serta kelipatan Rp 100 / Rp 500 / Rp 1.000 di PaymentModal.
- Default rounding per cabang tersimpan di branches dan otomatis di-clone saat CreateBranch.
- Jurnal seimbang: Round Up kredit 631101002 PENDAPATAN LAIN LAIN, Round Down debit 631101005 Selisih Pembayaran.
- Struk HTML, PDF, dan Thermal menampilkan baris Pembulatan hanya bila rounding_amount != 0.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat PRD & set in_progress
- [ ] Migrasi sales.rounding_amount & branches cash rounding defaults
- [ ] Buat CashRoundingHelper & update Sale, Branch, CreateBranch
- [ ] Integrasi CreatePOSSale & UpdatePOSSale + jurnal 631101002 / 631101005
- [ ] Integrasi PaymentModal, payment-modal.blade.php, pos.blade.php, WithPaymentHandling
- [ ] Update struk HTML, PDF & thermal ESC/POS
- [ ] Tulis & jalankan PosCashRoundingTest + regresi + view:cache
- [ ] Update cgc-features.yaml, graph & submit evidence
