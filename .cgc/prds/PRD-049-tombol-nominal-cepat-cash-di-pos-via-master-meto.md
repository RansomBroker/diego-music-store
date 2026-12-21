---
id: PRD-049-tombol-nominal-cepat-cash-di-pos-via-master-meto
task_id: TASK-049
title: Tombol Nominal Cepat Cash di POS via Master Metode Pembayaran
task_type: feature
mode: existing
entities:
- PaymentMethod
- PosPaymentMethods
- PaymentModal
fields:
- payment_methods.quick_amounts
keywords:
- Tombol Nominal Cepat Cash di POS via Master Metode Pembayaran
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
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - code
  - is_active
  - name
  - parent_id
  lines:
  - 598
  - 699
  - 703
- surface: 'Livewire: PaymentModal'
  surface_type: livewire_component
  path: app/Livewire/Pos/PaymentModal.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - code
  - is_active
  - name
  - parent_id
  lines:
  - 58
  - 65
- surface: 'Livewire: PosCustomerDeposits'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerDeposits.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - code
  - is_active
  - name
  lines:
  - 315
  - 325
  - 562
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - code
  - is_active
  - name
  lines:
  - 116
  - 137
  - 242
  - 470
- surface: 'Livewire: PosPaymentMethods'
  surface_type: livewire_component
  path: app/Livewire/PosPaymentMethods.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - code
  - is_active
  - is_default
  - name
  - parent_id
  lines:
  - 89
  - 144
  - 162
  - 191
  - 223
- surface: 'Livewire: PosReportsSales'
  surface_type: livewire_component
  path: app/Livewire/PosReportsSales.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - is_active
  - name
  lines:
  - 342
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  lines:
  - 159
- surface: 'Blade View: livewire.pos-customer-deposits'
  surface_type: blade_view
  path: resources/views/livewire/pos-customer-deposits.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosCustomerDeposits.php
- surface: 'Blade View: livewire.pos-customer-deposits.components.deposit-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-customer-deposits/components/deposit-modal.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - code
  - firstWhere
  - name
  lines:
  - 145
  - 146
- surface: 'Blade View: livewire.pos-customer-deposits.components.settle-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-customer-deposits/components/settle-modal.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - code
  - firstWhere
  - name
  lines:
  - 52
  - 53
- surface: 'Blade View: livewire.pos-customer-payments'
  surface_type: blade_view
  path: resources/views/livewire/pos-customer-payments.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosCustomerPayments.php
- surface: 'Blade View: livewire.pos-payment-methods'
  surface_type: blade_view
  path: resources/views/livewire/pos-payment-methods.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosPaymentMethods.php
- surface: 'Blade View: livewire.pos-reports-sales'
  surface_type: blade_view
  path: resources/views/livewire/pos-reports-sales.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/PosReportsSales.php
- surface: 'Blade View: livewire.pos-transactions'
  surface_type: blade_view
  path: resources/views/livewire/pos-transactions.blade.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - DISPLAYS
  - READS
  via: app/Livewire/POSTransactions.php
- surface: 'Action/Service: CreatePaymentMethod'
  surface_type: action_service
  path: app/Actions/PaymentMethod/CreatePaymentMethod.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  - WRITES
  matched_fields:
  - account_id
  - code
  - is_active
  - is_default
  - name
  - parent_id
  lines:
  - 3
  - 15
  - 17
  - 25
  - 33
- surface: 'Action/Service: UpdatePaymentMethod'
  surface_type: action_service
  path: app/Actions/PaymentMethod/UpdatePaymentMethod.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - code
  - is_active
  - is_default
  - name
  - parent_id
  lines:
  - 3
  - 14
  - 16
  - 18
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - name
  lines:
  - 290
- surface: 'Action/Service: UpdatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/UpdatePOSSale.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PaymentMethod
  access_types:
  - READS
  matched_fields:
  - account_id
  - name
  lines:
  - 299
new_screens: []
updated_at: '2026-12-21T03:55:46.314812+00:00'
---

# Tombol Nominal Cepat Cash di POS via Master Metode Pembayaran

## 1. Problem & Goal
Owner ingin tombol nominal cepat (seperti 10.000, 50.000, 100.000) pada pembayaran Cash di POS agar kasir tidak mengetik manual, dengan daftar nominal yang bisa diatur di master Metode Pembayaran (tidak hardcode).

## 2. User Flow & Actors
Owner mengatur daftar tombol nominal cepat di menu Metode Pembayaran. Di layar checkout POS, saat kasir memilih metode Cash, tombol Uang Pas dan daftar nominal tersebut tampil di bawah kolom input dan langsung mengganti nilai input cash saat diklik.

## 3. Data / Entity & Business Rules
`payment_methods.quick_amounts` disimpan sebagai JSON array integer positif terurut ascending (nullable jika kosong). Default backfill `[10000, 20000, 50000, 100000]` hanya untuk `code = 'cash'`.

## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Kolom `quick_amounts` JSON nullable ada di `payment_methods` dan di-backfill `[10000, 20000, 50000, 100000]` untuk metode `cash`.
- Form Tambah/Edit Metode Pembayaran memungkinkan tambah/hapus nominal cepat (terurut ascending, deduplikasi).
- Modal Bayar POS menampilkan tombol `Uang Pas` + nominal dari `payment_methods.quick_amounts` di bawah input `Nominal Cash`.
- Klik tombol nominal langsung mengganti nilai input cash (bukan akumulasi).
- Semua test terkait lulus.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-UI-POS] Gunakan Existing UI Components Area POS: Saat membuat atau mengubah tampilan di area POS, WAJIB pakai komponen existing: <x-pos.table.td>, <x-pos.table.th>, <x-pos.utility.button>, <x-pos.form.input>, <x-pos.utility.pill>, <x-pos.modal> — dilarang membuat tombol/card/modal HTML mentah dengan styling sembarangan. Acuan halaman saudara: resources/views/livewire/pos-payroll-management/components/payroll-table.blade.php, resources/views/livewire/pos-cash-session/components/history-table.blade.php, resources/views/livewire/pos-cash-session/components/transactions-modal.blade.php.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps

