---
id: PRD-046-pilih-akun-kas-bank-pada-transaksi-pembelian-tun
task_id: TASK-046
title: Pilih Akun Kas/Bank pada Transaksi Pembelian Tunai
task_type: feature
mode: existing
entities:
- PurchaseTransaction
- Account
- JournalEntry
fields:
- payment_account_id
- purchase_type
- branch_id
keywords:
- Pilih Akun Kas/Bank pada Transaksi Pembelian Tunai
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
  - 412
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
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 67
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
  - purchase_type
  lines:
  - 47
  - 75
  - 80
  - 109
  - 150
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
  - purchase_type
  lines:
  - 344
  - 346
  - 379
- surface: 'Blade View: filament.components.purchase-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-partial-form.blade.php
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
  - purchase_type
  lines:
  - 3
  via: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
- surface: 'Blade View: filament.pages.reports.purchase-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - purchase_type
  via: app/Filament/Pages/Reports/PurchaseReport.php
- surface: 'Export/Report: GenerateVendorLedgerReport'
  surface_type: export_report
  path: app/Actions/Accounting/GenerateVendorLedgerReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 51
  - 73
- surface: 'Export/Report: GenerateAccountsPayableReport'
  surface_type: export_report
  path: app/Actions/Procurement/GenerateAccountsPayableReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 35
  - 37
  - 210
- surface: 'Export/Report: GeneratePurchaseReport'
  surface_type: export_report
  path: app/Actions/Procurement/GeneratePurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 40
- surface: 'Action/Service: GetOwnerDashboardData'
  surface_type: action_service
  path: app/Actions/OwnerDashboard/GetOwnerDashboardData.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 224
  - 225
  - 317
- surface: 'Action/Service: CreatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount
  - discount_type
  - discount_value
  - price
  - product_variant_id
  - purchase_transaction_id
  - purchase_type
  lines:
  - 16
  - 18
  - 29
  - 33
  - 44
- surface: 'Action/Service: EvaluatePoFinancialHealth'
  surface_type: action_service
  path: app/Actions/Procurement/EvaluatePoFinancialHealth.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 66
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount
  - discount_type
  - discount_value
  - price
  - product_variant_id
  - purchase_type
  - qty_bonus
  lines:
  - 17
  - 18
  - 20
  - 28
  - 173
- surface: 'Action/Service: ResetPurchaseTransactions'
  surface_type: action_service
  path: app/Actions/Procurement/ResetPurchaseTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - product_variant_id
  - purchase_transaction_id
  - purchase_type
  lines:
  - 38
  - 157
  - 187
  - 229
  - 230
- surface: 'Action/Service: UpdatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount
  - discount_type
  - discount_value
  - price
  - product_variant_id
  - purchase_transaction_id
  - purchase_type
  lines:
  - 17
  - 19
  - 21
  - 58
  - 93
- surface: 'Action/Service: ResetProductsForImport'
  surface_type: action_service
  path: app/Actions/Product/ResetProductsForImport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - JournalEntry
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - purchase_transaction_id
  - purchase_type
  - reference_id
  - reference_type
  - status
  lines:
  - 151
  - 169
  - 219
  - 236
  - 272
- surface: 'Action/Service: CreatePurchaseReturn'
  surface_type: action_service
  path: app/Actions/Purchases/CreatePurchaseReturn.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  matched_fields:
  - branch_id
  - price
  - product_variant_id
  - purchase_transaction_id
  - purchase_type
  lines:
  - 29
  - 53
  - 92
- surface: 'Action/Service: ImportSupplierDebts'
  surface_type: action_service
  path: app/Actions/Supplier/ImportSupplierDebts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - PurchaseTransaction
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - purchase_type
  lines:
  - 135
  - 136
  - 160
  - 161
  - 162
- surface: 'Filament Page: MonthlyClosingPage'
  surface_type: filament_page
  path: app/Filament/Pages/Accounting/MonthlyClosingPage.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 189
  - 288
  - 290
  - 302
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 165
  - 174
  - 181
- surface: 'Filament Page: GeneralLedger'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/GeneralLedger.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 115
new_screens: []
updated_at: '2026-12-20T10:57:45.626935+00:00'
---

# Pilih Akun Kas/Bank pada Transaksi Pembelian Tunai

## 1. Problem & Goal
Pada Transaksi Pembelian dengan Jenis Pembelian Tunai (Cash), pengguna sebelumnya tidak diminta memilih akun Kas/Bank sehingga jurnal posting selalu mengkredit akun default 111101001 (KAS).

## 2. User Flow & Actors
Saat memilih Jenis Pembelian Tunai (Cash), form menampilkan dropdown wajib Akun Pembayaran (Kas/Bank) ter-filter cabang aktif. Saat diposting, jurnal mengkredit akun yang dipilih tersebut.

## 3. Data / Entity & Business Rules
Kolom payment_account_id nullable FK ke accounts(id) nullOnDelete pada tabel purchase_transactions. Terisolasi per branch_id via AccountHelper::cashAndBankQuery($branchId).

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Pilihan Akun Pembayaran (Kas/Bank) wajib saat Jenis Pembelian = Tunai
- Jurnal posting mengkredit akun Kas/Bank yang dipilih
- Isolasi cabang: tidak bisa memakai akun Kas/Bank cabang lain
- Transaksi Kredit/Konsinyasi mengosongkan payment_account_id
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps

