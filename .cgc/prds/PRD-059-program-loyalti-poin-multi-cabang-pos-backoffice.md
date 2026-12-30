---
id: PRD-059-program-loyalti-poin-multi-cabang-pos-backoffice
task_id: TASK-059
title: Program Loyalti Poin Multi-Cabang (POS, Backoffice & Front Office, Histori
  Poin, Struk & Jurnal Diskon Penjualan)
task_type: feature
mode: existing
entities:
- LoyaltySetting
- CustomerBranchLoyalty
- LoyaltyPointTransaction
- Customer
- Sale
- SalesReturn
- Branch
- Account
- JournalEntry
fields:
- loyalty_points_earned
- loyalty_points_redeemed
- loyalty_discount_amount
- loyalty_points_balance_after
- earn_spend_amount
- earn_points
- point_value_rupiah
- min_spend_to_redeem
- expires_at
- points_balance
keywords:
- Program Loyalti Poin Multi-Cabang (POS, Backoffice & Front Office, Histori Poin,
  Struk & Jurnal Diskon Penjualan)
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
  - account_subtype
  - branch_id
  - classification
  - code
  - is_active
  - is_header
  - name
  - normal_balance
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
  - entry_no
  - reference_type
  - status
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
  - classification
  - code
  - date
  - description
  - entry_no
  - name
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
  - account_id
  - branch_id
  - code
  - from_date
  - id
  - is_active
  - is_header
  - name
  lines:
  - 115
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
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
  - classification
  - code
  - date
  - description
  - entry_no
  - name
  lines:
  - 169
  - 179
  - 186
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
  - code
  - is_active
  - is_header
  - name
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
  - branches.id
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
  - account_subtype
  - branch_id
  - classification
  - code
  - is_active
  - is_header
  - name
  - normal_balance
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
  - account_subtype
  - branch_id
  - classification
  - code
  - is_active
  - name
  - normal_balance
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
  - code
  - is_header
  - name
  lines:
  - 49
- surface: 'Filament Resource: BranchForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Schemas/BranchForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - classification
  - code
  - is_active
  - is_header
  - name
  lines:
  - 172
  - 180
  - 188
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
  - amount
  - branch_id
  - code
  - destination_account_id
  - is_active
  - is_header
  - name
  - notes
  lines:
  - 136
- surface: 'Filament Resource: CustomerResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Customers/CustomerResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Customer
  access_types:
  - DISPLAYS
  - READS
  lines:
  - 24
- surface: 'Filament Resource: DeliveryOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Customer
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 34
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - hpp
  - product_variant_id
  - status
  - stock
  lines:
  - 86
  - 276
  - 278
  - 300
- surface: 'Filament Resource: JournalEntryResource'
  surface_type: filament_resource
  path: app/Filament/Resources/JournalEntries/JournalEntryResource.php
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
  - 23
- surface: 'Filament Resource: JournalEntryForm'
  surface_type: filament_resource
  path: app/Filament/Resources/JournalEntries/Schemas/JournalEntryForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - account_id
  - branch_id
  - credit
  - date
  - debit
  - description
  - entry_no
  - is_header
  lines:
  - 29
- surface: 'Filament Widget: JournalEntryStats'
  surface_type: filament_widget
  path: app/Filament/Resources/JournalEntries/Widgets/JournalEntryStats.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - JournalEntry
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 15
  - 16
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
  - code
  - is_active
  - is_header
  - name
  lines:
  - 659
  - 674
  - 689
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
  - classification
  - code
  - is_active
  - is_header
  - name
  lines:
  - 109
- surface: 'Filament Resource: PurchaseReturnsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseReturns/Tables/PurchaseReturnsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - classification
  - code
  - is_active
  - is_header
  - name
  lines:
  - 181
new_screens: []
updated_at: '2026-12-30T21:16:12.220525+00:00'
---

# Program Loyalti Poin Multi-Cabang (POS, Backoffice & Front Office, Histori Poin, Struk & Jurnal Diskon Penjualan)

## 1. Problem & Goal
Membangun fitur program loyalti poin multi-cabang terisolasi lengkap dengan pengaturan konversi & minimal penukaran, masa aktif member per customer (Opsi C), penukaran sebagian poin di POS, pencatatan jurnal diskon penjualan (411301001), tampilan poin di struk, manajemen & histori poin di Backoffice dan Front Office.

## 2. User Flow & Actors
1. Kasir di POS dapat menandai customer sebagai member (saat daftar baru atau tombol cepat) dan melihat tag (Member) di sebelah nama customer aktif.
2. Setiap transaksi completed member aktif otomatis mendapat poin dari grand_total sesuai kelipatan cabang; transaksi piutang mendapat poin saat dilunasi penuh.
3. Member aktif dengan belanja >= min_spend_to_redeem dapat menukar sebagian poin (input angka + tombol Maks) sebagai potongan harga di POS.
4. Struk HTML, PDF, dan thermal menampilkan rincian poin di bawah baris Sales:.
5. Owner/Admin di Backoffice & Front Office dapat mengatur konversi poin, minimal belanja tukar, masa aktif default, mengelola member/poin manual, serta melihat histori transaksi poin per customer.

## 3. Data / Entity & Business Rules
- Tabel loyalty_settings (unique branch_id), customer_branch_loyalties (unique branch_id + customer_id), loyalty_point_transactions (riwayat mutasi per cabang & customer).
- Kolom baru di sales: loyalty_points_earned, loyalty_points_redeemed, loyalty_discount_amount, loyalty_points_balance_after.
- Kolom baru di pos_held_transactions: redeem_points.
- Cache key per cabang: loyalty_setting_branch_{branch_id}.
- Akuntansi: Debit Kas/Bank/Piutang (grand_total), Debit 411301001 POTONGAN PENJUALAN (loyalty_discount_amount), Kredit 411101001 PENJUALAN (grand_total - tax_amount + loyalty_discount_amount).
- Sibling flows: UpdatePOSSale (reversal + reapply), DeletePOSSale (reversal), SettleCustomerReceivable (award saat lunas penuh, idempoten), PostSalesReturn (proportional clawback).

## 4. Affected Pages / Impact Map


## 5. Edge Cases
- Member kadaluarsa (expires_at < today) tidak dapat maupun menukar poin.
- Transaksi operasional (is_operational_only) tidak dapat maupun menukar poin.
- Poin yang ditukar dibatasi <= saldo poin dan <= floor((subtotal - regular_discount) / point_value_rupiah) agar Kredit Penjualan tidak negatif.
- Hard-delete pada DeletePOSSale tetap menyimpan nomor invoice pada description histori poin.
- Backfill migrasi zero-data-loss memindahkan saldo customer eksisting ke cabang transaksi terakhir (fallback cabang pertama).

## 6. Acceptance Criteria & Test Plan
- Pengaturan program loyalti & saldo member terisolasi penuh per branch_id dan LoyaltySetting otomatis di-clone saat membuat cabang baru.
- Member expired tidak dapat mengumpulkan maupun menukar poin.
- Input penukaran sebagian poin di POS tervalidasi terhadap minimal belanja, saldo poin, dan nilai tagihan.
- Struk HTML, PDF, dan thermal ESC/POS menampilkan Potongan Poin (jika ada) serta rincian Poin Ditukar, Poin Didapat, dan Total Poin di bawah baris Sales:.
- Jurnal penukaran poin mendebit akun 411301001 - POTONGAN PENJUALAN dan mengkredit 411101001 - PENJUALAN dengan keseimbangan penuh.
- Piutang baru memberi poin saat lunas penuh; edit/hapus POS merevert poin; retur menarik poin earned secara proporsional.
- Halaman Program Loyalti & Histori Poin tersedia di Backoffice (Filament) dan Front Office (Livewire) dengan proteksi RBAC.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Buat PRD & set in_progress
- [ ] Migrasi DB loyalty_settings, customer_branch_loyalties, loyalty_point_transactions, sales, pos_held_transactions + backfill
- [ ] Model Eloquent, relasi & cloning CreateBranch
- [ ] Permission RBAC bo.loyalty.* & fo.loyalty.*
- [ ] Domain Actions di app/Actions/Loyalty/
- [ ] Integrasi CreatePOSSale, UpdatePOSSale, DeletePOSSale, SettleCustomerReceivable, PostSalesReturn & jurnal 411301001
- [ ] Integrasi POS Kasir (badge Member, tandai member, input tukar poin, fix grandTotal)
- [ ] Update struk HTML, PDF & thermal ESC/POS
- [ ] Halaman Backoffice & Front Office Program Loyalti + Histori Poin
- [ ] Pengujian otomatis LoyaltyPointProgramTest & regresi POS
- [ ] Update docs/cgc-features.yaml, project-registry.md, graph & submit evidence
