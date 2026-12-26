---
id: PRD-054-master-jenis-operasional-dinamis-auto-create-coa
task_id: TASK-054
title: Master Jenis Operasional Dinamis & Auto-Create COA per Cabang
task_type: feature
mode: existing
entities:
- OperationalType
- Account
- SaleItem
- PosOperationalTypes
- CreatePOSSale
- UpdatePOSSale
- CreateBranch
fields:
- operational_type
- account_id
- branch_id
keywords:
- Master Jenis Operasional Dinamis & Auto-Create COA per Cabang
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
  lines:
  - 115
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
  - 145
  - 480
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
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
  - 768
  - 895
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - SaleItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - operational_type
  lines:
  - 73
  - 255
  - 345
- surface: 'Action/Service: UpdatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/UpdatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - SaleItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - operational_type
  lines:
  - 108
  - 226
  - 316
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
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
  - 165
  - 174
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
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
  - 169
  - 179
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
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
  - 125
- surface: 'Filament Resource: AccountResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/AccountResource.php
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
  - 22
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  - AccountClassification
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 42
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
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
  - 37
  - 71
  - 106
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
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
  - 49
- surface: 'Filament Resource: CashTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/Schemas/CashTransactionForm.php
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
  - 136
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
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
  - 628
  - 643
  - 658
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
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
  - 109
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 204
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 223
  - 240
  - 351
  - 802
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 514
  - 689
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 105
  - 491
  - 563
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 64
  - 255
  - 352
  - 392
  - 395
new_screens: []
updated_at: '2026-12-26T10:52:25.412244+00:00'
---

# Master Jenis Operasional Dinamis & Auto-Create COA per Cabang

## 1. Problem & Goal
Daftar jenis operasional saat ini masih hardcode di SaleItem::OPERATIONAL_TYPES dan jurnal operasional selalu masuk ke 1 akun tetap 611901001. Client butuh halaman Master Jenis Operasional dinamis di FO Input Data yang terhubung ke COA Beban per cabang (auto-create jika belum ada).

## 2. User Flow & Actors
User membuka FO -> Input Data -> Jenis Operasional (/pos/operational-types) -> Tambah/Edit -> isi nama & pilih akun Beban cabang atau ketik nama akun baru (+ Buat akun COA baru) -> simpan -> langsung muncul di POS, Mode Operasional, dan Laporan Manajemen Operasional dengan jurnal sesuai COA masing-masing.

## 3. Data / Entity & Business Rules
- Tabel operational_types ter-scope branch_id dengan unique(branch_id, code) dan unique(branch_id, name)
- Akun COA yang di-auto-create selalu detail (is_header=false), classification='expense', normal_balance='debit', branch_id cabang aktif
- Dilarang fallback diam-diam ke 611901001 saat checkout apabila account_id kosong atau milik cabang lain
- Cache key wajib per cabang: pos_operational_types_branch_{branchId}

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- User berizin fo.operational_types.manage/create bisa menambah jenis operasional baru di /pos/operational-types (FO Input Data) dengan memilih COA Beban cabang atau mengetik nama baru agar COA otomatis dibuat (611901xxx, expense, debit, is_header=false)
- CreatePOSSale & UpdatePOSSale mem-posting debit jurnal operasional ke COA masing-masing jenis (split multi-COA bila berbeda dalam 1 transaksi) dan melempar InvalidArgumentException TANPA fallback jika COA kosong/tidak valid untuk cabang
- CreateBranch otomatis meng-clone jenis operasional beserta COA terisolasi di cabang baru
- Laporan Manajemen Operasional menampilkan filter & KPI cards dinamis sesuai jenis operasional cabang aktif
- Migrasi backfill 3 jenis awal (operasional_toko, complimentary, csr) terhubung ke COA 611901001 cabang masing-masing
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat PRD & set in_progress
- [ ] Migrasi operational_types + backfill 3 jenis default per cabang
- [ ] Model OperationalType + update SaleItem
- [ ] Action classes: ResolveOrCreateOperationalExpenseAccount, CreateOperationalType, UpdateOperationalType, DeleteOperationalType
- [ ] Kloning OperationalType di CreateBranch
- [ ] Validasi ketat tanpa fallback & split jurnal multi-COA di CreatePOSSale & UpdatePOSSale
- [ ] Update POS Livewire, cart-sidebar, checkout-otp-modal, ReportHelper, pos-reports-operational
- [ ] Permissions, route, sidebar FO, Livewire PosOperationalTypes + Blade view
- [ ] Jalankan migrasi, tambah tests 2 cabang, verifikasi & submit evidence
