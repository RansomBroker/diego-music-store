---
id: PRD-026-rekonsiliasi-ongkir-ekspedisi-kolom-no-resi-di-p
task_id: TASK-026
title: 'Rekonsiliasi Ongkir Ekspedisi: Kolom No. Resi di Pembelian & Penyesuaian Selisih
  Estimasi Ongkir saat Pelunasan Hutang'
mode: existing
entities:
- PurchaseTransaction
- PurchaseOrder
- SupplierPayment
- SupplierPaymentItem
- Supplier
- JournalEntry
- JournalItem
- Account
- Branch
fields:
- shipping_receipt_no
- shipping_cost
- shipping_borne_by
- shipping_vendor_id
- adjustment_amount
- is_final_settlement
- amount_paid
- amount_due
- item_type
- outstanding_debt
- branch_id
keywords:
- 'Rekonsiliasi Ongkir Ekspedisi: Kolom No. Resi di Pembelian & Penyesuaian Selisih
  Estimasi Ongkir saat Pelunasan Hutang'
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
  - branch_id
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
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - shipping_cost
  lines:
  - 67
  - 160
  - 161
  - 162
  - 198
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
  - shipping_cost
  lines:
  - 81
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
  - shipping_borne_by
  - shipping_vendor_id
  - status
  lines:
  - 56
  - 66
  - 336
  - 337
  - 356
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesInvoice
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - shipping_cost
  lines:
  - 29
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
  - item_type
  - name
  - shipping_borne_by
  - shipping_cost
  - shipping_vendor_id
  lines:
  - 65
  - 164
  - 210
  - 276
  - 278
- surface: 'Filament Resource: SuppliersTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Suppliers/Tables/SuppliersTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - outstanding_debt
  lines:
  - 26
  - 34
  - 35
  - 42
  - 43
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
  - shipping_cost
  via: app/Http/Controllers/BackOffice/SalesInvoicePrintController.php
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
  - amount_due
  - amount_paid
  via: app/Filament/Pages/Reports/SupplierPaymentReport.php
- surface: 'Blade View: livewire.pos-customer-payments.components.create-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-customer-payments/components/create-modal.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  access_types:
  - DISPLAYS
  matched_fields:
  - amount_due
  - amount_paid
  lines:
  - 38
- surface: 'Blade View: livewire.pos-supplier-payments.components.create-modal'
  surface_type: blade_view
  path: resources/views/livewire/pos-supplier-payments/components/create-modal.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  access_types:
  - DISPLAYS
  matched_fields:
  - amount_due
  - amount_paid
  - outstanding_debt
  lines:
  - 32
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
  - shipping_borne_by
  - shipping_cost
  - shipping_vendor_id
  - status
  lines:
  - 33
  - 35
  - 37
  - 183
  - 210
- surface: 'Export/Report: GeneratePurchaseReport'
  surface_type: export_report
  path: app/Actions/Procurement/GeneratePurchaseReport.php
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
  - shipping_cost
  - status
  lines:
  - 38
  - 40
  - 168
- surface: 'Action/Service: ImportCustomers'
  surface_type: action_service
  path: app/Actions/Customer/ImportCustomers.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  access_types:
  - READS
  - WRITES
  matched_fields:
  - outstanding_debt
  lines:
  - 3
  - 18
  - 86
  - 157
  - 165
- surface: 'Action/Service: CreatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseOrder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseOrder
  - PurchaseOrderItem
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount_amount
  - discount_type
  - discount_value
  - name
  - notes
  - price
  - product_variant_id
  lines:
  - 16
  - 18
  - 30
  - 34
  - 76
- surface: 'Action/Service: CreatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  - PurchaseOrder
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - discount
  - discount_type
  - discount_value
  - name
  - price
  - product_variant_id
  - purchase_transaction_id
  lines:
  - 16
  - 18
  - 29
  - 33
  - 44
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  - JournalItem
  - ProductBranchPrice
  - ProductBranchStock
  - PurchaseTransaction
  - PurchaseTransactionDetail
  - Supplier
  access_types:
  - READS
  - WRITES
  matched_fields:
  - account_id
  - branch_id
  - credit
  - debit
  - discount
  - discount_type
  - discount_value
  - journal_entry_id
  lines:
  - 16
  - 17
  - 19
  - 27
  - 58
new_screens: []
updated_at: '2026-12-10T01:37:59.905313+00:00'
---

# Rekonsiliasi Ongkir Ekspedisi: Kolom No. Resi di Pembelian & Penyesuaian Selisih Estimasi Ongkir saat Pelunasan Hutang

## 1. Problem & Goal


## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
