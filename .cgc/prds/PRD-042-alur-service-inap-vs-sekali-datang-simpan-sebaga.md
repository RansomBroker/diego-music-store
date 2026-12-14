---
id: PRD-042-alur-service-inap-vs-sekali-datang-simpan-sebaga
task_id: TASK-042
title: 'Alur Service Inap vs Sekali Datang: Simpan sebagai Service di POS, Tiket QR
  Tanpa Harga, Katalog Produk Service & Terbitkan Struk ke POS'
mode: existing
entities:
- ServiceOrder
- ServiceOrderItem
- Sale
- SaleItem
- ProductVariant
- Customer
- Employee
fields:
- technician_id
- technician_name
- service_order_id
- estimated_cost
- total_cost
- sale_id
keywords:
- 'Alur Service Inap vs Sekali Datang: Simpan sebagai Service di POS, Tiket QR Tanpa
  Harga, Katalog Produk Service & Terbitkan Struk ke POS'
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
- surface: 'Action/Service: CreateServiceOrderFromSale'
  surface_type: action_service
  path: app/Actions/Service/CreateServiceOrderFromSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - ServiceOrder
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - created_by
  - customer_id
  - estimated_cost
  - invoice_number
  - notes
  - sale_id
  - sales_rep_id
  lines:
  - 15
  - 16
  - 18
  - 31
  - 39
- surface: 'Blade View: public-service-tracking'
  surface_type: blade_view
  path: resources/views/public-service-tracking.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - estimated_cost
  - total_cost
  via: app/Http/Controllers/PublicServiceTrackingController.php
- surface: 'Action/Service: CreatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/CreatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Employee
  - ProductVariant
  - Sale
  - SaleItem
  - SalePayment
  - SalesQuotation
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cash_session_id
  - change_amount
  - cost_price
  - created_by
  - customer_id
  - discount_amount
  - grand_total
  lines:
  - 27
  - 29
  - 58
  - 64
  - 104
- surface: 'Action/Service: UpdatePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/UpdatePOSSale.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Employee
  - ProductVariant
  - Sale
  - SaleItem
  - SalePayment
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - change_amount
  - cost_price
  - created_by
  - customer_id
  - discount_amount
  - grand_total
  - hpp
  lines:
  - 25
  - 27
  - 29
  - 92
  - 100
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
  - sale_id
  lines:
  - 34
  - 66
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - grand_total
  - name
  - payment_method
  - sale_id
  - status
  lines:
  - 75
  - 87
  - 130
  - 131
  - 148
- surface: 'Livewire: PosServiceManagement'
  surface_type: livewire_component
  path: app/Livewire/PosServiceManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - technician_id
  lines:
  - 96
  - 137
  - 183
  - 214
  - 215
- surface: 'Blade View: backoffice.products.stock-movements-table'
  surface_type: blade_view
  path: resources/views/backoffice/products/stock-movements-table.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - total_cost
  via: app/Filament/Resources/Products/Schemas/ProductForm.php
- surface: 'Blade View: pos.receipt'
  surface_type: blade_view
  path: resources/views/pos/receipt.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - ServiceOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - branch
  - branch_id
  - change_amount
  - created_at
  - customer
  - device_name
  - discount_amount
  lines:
  - 2
  - 6
  - 9
  - 12
  - 49
  via: app/Http/Controllers/POS/POSReceiptController.php
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - Sale
  - SaleCategory
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - barcode
  - branch_id
  - cost_price
  - created_by
  - customer_id
  - discount_amount
  - grand_total
  - hpp
  lines:
  - 78
  - 138
  - 147
  - 200
  - 336
- surface: 'Action/Service: ReplayInventoryFifoLayers'
  surface_type: action_service
  path: app/Actions/Inventory/ReplayInventoryFifoLayers.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SaleItem
  - SalesInvoiceItem
  access_types:
  - READS
  matched_fields:
  - cogs_total
  - notes
  - product_variant_id
  - quantity
  - sale_id
  - sales_invoice_id
  - unit_hpp
  lines:
  - 245
  - 247
  - 267
- surface: 'Action/Service: CreateSalesReturn'
  surface_type: action_service
  path: app/Actions/Sales/CreateSalesReturn.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SaleItem
  - SalesReturn
  - SalesReturnItem
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cash_session_id
  - created_by
  - product_variant_id
  - quantity
  - refund_amount
  - sale_id
  - sale_item_id
  lines:
  - 25
  - 27
  - 35
  - 52
  - 56
- surface: 'Action/Service: UpdateServiceOrderStatus'
  surface_type: action_service
  path: app/Actions/Service/UpdateServiceOrderStatus.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ServiceOrder
  access_types:
  - READS
  matched_fields:
  - estimated_cost
  lines:
  - 16
  - 18
  - 20
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: medium
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  - SalesDutyLog
  - SalesQueueMember
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - change_amount
  - customer_id
  - discount_amount
  - grand_total
  - invoice_date
  - invoice_number
  lines:
  - 177
  - 217
  - 234
  - 251
- surface: 'Action/Service: CalculateSaleCommission'
  surface_type: action_service
  path: app/Actions/Commission/CalculateSaleCommission.php
  stack: laravel
  confidence: medium
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - Sale
  - SalesCommissionLog
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - grand_total
  - invoice_date
  - invoice_number
  - name
  - notes
  - sale_id
  - status
  lines:
  - 16
  - 17
  - 19
  - 21
  - 106
- surface: 'Action/Service: DeletePOSSale'
  surface_type: action_service
  path: app/Actions/Sales/DeletePOSSale.php
  stack: laravel
  confidence: medium
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  - SalesCommissionLog
  - SalesReturn
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - customer_id
  - invoice_number
  - outstanding_debt
  - sale_id
  lines:
  - 23
  - 34
  - 71
  - 100
- surface: 'Filament Page: EmployeeAttendances'
  surface_type: filament_page
  path: app/Filament/Pages/EmployeeAttendances.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Employee
  - EmployeeAttendance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - clock_in
  - clock_in_photo_path
  - clock_out
  - clock_out_photo_path
  - date
  - employee_id
  - is_active
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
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
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  - sku
  lines:
  - 34
  - 88
  - 105
- surface: 'Filament Page: ListEmployeeCashAdvances'
  surface_type: filament_page
  path: app/Filament/Resources/EmployeeCashAdvances/Pages/ListEmployeeCashAdvances.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Employee
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - amount
  - employee_id
  - is_active
  - name
  - reason
  - tenor_months
  lines:
  - 27
new_screens: []
updated_at: '2026-12-13T17:03:58.266864+00:00'
---

# Alur Service Inap vs Sekali Datang: Simpan sebagai Service di POS, Tiket QR Tanpa Harga, Katalog Produk Service & Terbitkan Struk ke POS

## 1. Problem & Goal


## 2. User Flow & Actors


## 3. Data / Entity & Business Rules


## 4. Affected Pages / Impact Map


## 5. Edge Cases


## 6. Acceptance Criteria & Test Plan
- Service sekali datang (langsung Bayar di POS) tidak membuat ServiceOrder dan tidak menampilkan QR di struk pembayaran.
- Tombol 'Simpan sebagai Service' muncul di POS hanya saat ada item bertipe service di keranjang.
- Modal Simpan Service memiliki: Pelanggan (searchable + tambah baru/manual), No HP (auto-fill & editable), Nama Alat/Barang, Teknisi (dropdown seluruh karyawan aktif cabang + opsi input manual), dan tombol Simpan.
- Menyimpan keranjang dengan banyak item jasa hanya membuat 1 ServiceOrder (1 QR Code) dengan semua item tersimpan di service_order_items dan transaksi belum selesai (sale_id = null).
- Setelah simpan, langsung mencetak Struk Tiket Service (header ReceiptSetting cabang, info tiket/unit/item tanpa harga, dan 1 QR Code tracking).
- Halaman Manajemen Service menghapus additional_charges manual, diganti pencarian produk/jasa dari katalog cabang (service_order_items), mendukung edit biaya estimasi, teknisi (karyawan cabang / manual), cetak ulang tiket QR, dan tombol 'Terbitkan Struk' yang mengarahkan ke /pos?from_service={id}.
- Checkout dari /pos?from_service={id} menautkan ServiceOrder.sale_id dan menandai service selesai/picked_up tanpa membuat ServiceOrder duplikat.
- Isolasi cabang penuh (Cabang A vs Cabang B) untuk dropdown teknisi/karyawan, pencarian produk katalog, dan akses ServiceOrder.
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
