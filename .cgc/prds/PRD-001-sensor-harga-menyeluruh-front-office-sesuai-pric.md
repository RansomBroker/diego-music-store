---
id: PRD-001-sensor-harga-menyeluruh-front-office-sesuai-pric
task_id: TASK-001
title: Sensor Harga Menyeluruh Front Office Sesuai Pricing Tier Customer
mode: existing
entities:
- PricingTier
- Branch
- Sale
- SaleItem
- Customer
- ProductTierPrice
fields:
- branch_id
- censor_prices
- pricing_tier_id
- unit_price
- total_price
- subtotal
- discount_amount
- grand_total
keywords:
- Sensor Harga Menyeluruh Front Office Sesuai Pricing Tier Customer
affected_pages:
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
  - grand_total
  - subtotal
  lines:
  - 64
- surface: 'Filament Resource: CustomerForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Customers/Schemas/CustomerForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CustomerLabel
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - pricing_tier_id
  lines:
  - 45
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - censor_prices
  lines:
  - 646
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
  - grand_total
  lines:
  - 269
  - 271
  - 304
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - PricingTier
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - censor_prices
  - discount_amount
  - grand_total
  - name
  - pricing_tier_id
  lines:
  - 38
  - 49
  - 171
  - 456
  - 464
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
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
  - 478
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
  - grand_total
  - name
  lines:
  - 75
  - 85
  - 119
  - 120
  - 137
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  - name
  lines:
  - 164
  - 289
  - 328
  - 383
  - 420
- surface: 'Livewire: PosCustomers'
  surface_type: livewire_component
  path: app/Livewire/PosCustomers.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - CustomerLabel
  - PricingTier
  - SaleCategory
  access_types:
  - READS
  - WRITES
  matched_fields:
  - name
  - pricing_tier_id
  lines:
  - 68
  - 74
  - 119
  - 170
  - 200
- surface: 'Livewire: PosSupplierPayments'
  surface_type: livewire_component
  path: app/Livewire/PosSupplierPayments.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - Sale
  access_types:
  - READS
  matched_fields:
  - grand_total
  - name
  lines:
  - 147
  - 243
  - 346
  - 377
- surface: 'Livewire: WithCustomerManagement'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithCustomerManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  access_types:
  - READS
  matched_fields:
  - pricing_tier_id
  lines:
  - 24
- surface: 'Livewire: WithDraftTransactions'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithDraftTransactions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - PosHeldTransaction
  access_types:
  - READS
  matched_fields:
  - discount_amount
  - pricing_tier_id
  lines:
  - 40
  - 42
  - 55
  - 94
  - 111
- surface: 'Livewire: WithPaymentHandling'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithPaymentHandling.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Customer
  - PosHeldTransaction
  - Sale
  - SalesDutyLog
  - SalesQueueMember
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - cash_session_id
  - closing_amount
  - discount_amount
  - grand_total
  - notes
  - sale_id
  - status
  lines:
  - 173
  - 209
  - 226
  - 243
  - 265
- surface: 'Blade View: backoffice.purchase-orders.print'
  surface_type: blade_view
  path: resources/views/backoffice/purchase-orders/print.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - discount_amount
  - grand_total
  - subtotal
  lines:
  - 5
  - 155
  - 160
  - 165
  - 170
  via: app/Http/Controllers/BackOffice/PurchaseOrderPrintController.php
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
  - discount_amount
  - grand_total
  - subtotal
  via: app/Http/Controllers/BackOffice/SalesInvoicePrintController.php
- surface: 'Blade View: filament.components.purchase-return-partial-form'
  surface_type: blade_view
  path: resources/views/filament/components/purchase-return-partial-form.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PurchaseReturn
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  lines:
  - 3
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
  lines:
  - 13
  - 14
  - 18
  - 28
  via: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
- surface: 'Blade View: filament.focus-products.sales-tab'
  surface_type: blade_view
  path: resources/views/filament/focus-products/sales-tab.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  - Sale
  - SaleItem
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - discount_amount
  - total_price
  - unit_price
  lines:
  - 46
  - 49
  - 52
  - 55
  via: app/Filament/Resources/FocusProductResource.php
- surface: 'Blade View: filament.pages.reports.accounts-payable-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/accounts-payable-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  via: app/Filament/Pages/Reports/AccountsPayableReport.php
- surface: 'Blade View: filament.pages.reports.purchase-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseTransaction
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - grand_total
  - subtotal
  via: app/Filament/Pages/Reports/PurchaseReport.php
new_screens: []
updated_at: '2026-12-05T10:57:52.286263+00:00'
---

# Sensor Harga Menyeluruh Front Office Sesuai Pricing Tier Customer

## 1. Problem & Goal
Saat ini fitur sensor harga (`PricingTier.censor_prices`) hanya berlaku di layar POS Kasir (`POS.php` & `PaymentModal.php`). Akibatnya, staf/kasir tanpa hak akses `fo.pos.view_censored_prices` tetap dapat melihat seluruh nominal harga invoice milik customer bertier tersensor melalui halaman **Daftar Transaksi FO**, **Laporan Penjualan FO**, dan halaman detail transaksi Front Office lainnya.

**Tujuan:** Memperluas sensor harga berbasis `PricingTier` customer/transaksi secara menyeluruh dan konsisten ke Daftar Transaksi FO, Laporan Penjualan (Laporan ERP > Laporan Penjualan), serta seluruh daftar/detail transaksi di halaman Front Office lainnya.

## 2. User Flow & Actors
1. **Admin / Owner** mengaktifkan toggle `Sensor Harga` (`censor_prices = true`) pada salah satu Pricing Tier (mis. Grosir / Reseller / Khusus) dan menetapkan customer ke tier tersebut.
2. **Kasir / Staff FO (tanpa izin `fo.pos.view_censored_prices`):**
   - Melakukan transaksi di POS Kasir → harga & total tetap disensor `****` seperti sekarang, dan `pricing_tier_id` tersimpan di transaksi.
   - Membuka **Daftar Transaksi FO** → baris transaksi bertier tersensor menampilkan `****` pada kolom total/subtotal/bayar; saat membuka **modal detail transaksi**, seluruh harga satuan, diskon, subtotal, pajak, grand total, pembayaran, dan kembalian tampil `****`.
   - Membuka **Laporan ERP > Laporan Penjualan** → baris/detail transaksi bertier tersensor menampilkan `****`, sedangkan card rangkuman/KPI total tidak disensor menjadi `****` dan hanya menjumlahkan transaksi non-tersensor (dengan badge/catatan bahwa transaksi tersensor dikecualikan).
   - Membuka halaman FO lain (mis. Dashboard FO, Kas Harian, Piutang/Pelunasan, Riwayat Transaksi Customer) → card rangkuman tetap tampil normal, sementara baris/detail transaksi invoice milik customer bertier tersensor tampil `****`.
3. **Owner / Role dengan izin `fo.pos.view_censored_prices`:**
   - Melihat seluruh harga, detail transaksi, dan angka total laporan secara normal tanpa sensor.

## 3. Data / Entity & Business Rules
1. **Isolasi `PricingTier` per Cabang (`branch_id`):**
   - Tambahkan kolom `branch_id` (FK ke `branches.id`, indexed) pada tabel `pricing_tiers` agar daftar Pricing Tier dan seluruh setting-nya (`censor_prices`, `price_follows_hpp`, `description`) **terisolasi dan berbeda tiap cabang**.
   - Ubah unique constraint nama tier menjadi per cabang `unique(branch_id, name)`.
   - Ubah cache global `pos_pricing_tiers` menjadi per cabang: `pos_pricing_tiers_branch_{branch_id}`.
   - Migrasi backfill aman: kloning tier eksisting per cabang aktif dan sinkronkan referensi `product_tier_prices.pricing_tier_id` serta `customers.pricing_tier_id` sesuai cabang masing-masing (zero data loss).
2. **Sumber Kebenaran Sensor (`PricingTier.censor_prices`):**
   - Flag `pricing_tiers.censor_prices` (boolean) pada cabang terkait menentukan apakah tier harga tersebut disensor.
   - Permission bypass tetap menggunakan `fo.pos.view_censored_prices` (`PermissionHelper::can($user, 'fo.pos.view_censored_prices')`).
3. **Pelacakan Tier pada Transaksi (`sales` & `sale_items`):**
   - Tambahkan kolom nullable `pricing_tier_id` (foreign key ke `pricing_tiers`) pada tabel `sales` (dan opsional `sale_items` untuk transaksi dengan tier berbeda per item) agar histori sensor tetap akurat meski tier customer diubah di kemudian hari.
   - **Rule penentuan transaksi tersensor (`PriceCensorHelper::isSaleCensored(Sale $sale, ?User $user)`):**
     - Jika `$user` memiliki izin `fo.pos.view_censored_prices` → `false` (tampil normal).
     - Jika `$sale->pricing_tier_id` merujuk ke `PricingTier` dengan `censor_prices = true` → `true`.
     - Jika salah satu `sale_items` memiliki `pricing_tier_id` dengan `censor_prices = true` → `true`.
     - **Fallback data lama** (saat `sale.pricing_tier_id` null): cek `$sale->customer?->pricingTier?->censor_prices` → `true` jika aktif.
4. **Aturan Tampilan Nominal vs Card Rangkuman:**
   - Pada **baris tabel & modal detail transaksi** yang tersensor: seluruh field nominal terkait invoice (`unit_price`, `discount_amount`, `subtotal`, `tax_amount`, `grand_total`, `paid_amount`, `change_amount`, nominal pembayaran/piutang invoice) ditampilkan sebagai `****`.
   - Pada **card rangkuman / total omzet** di Laporan Penjualan & halaman FO: angka card **tidak** disensor menjadi `****`; khusus Laporan Penjualan, agregasi KPI/total hanya menjumlahkan transaksi non-tersensor dengan badge/catatan bahwa transaksi bertier tersensor dikecualikan.
   - **Action & Helper Pattern:** Isolasi logika sensor di `App\Helpers\PriceCensorHelper` (static methods) agar tidak ada duplikasi query/kondisi di banyak Livewire component.

## 4. Affected Pages / Impact Map
- **Isolasi Pricing Tier per Cabang:**
  - `app/Models/PricingTier.php` (`branch_id`, relasi `branch()`, scope `forBranch()`, cache `pos_pricing_tiers_branch_{branch_id}`)
  - `app/Filament/Resources/PricingTiers/Schemas/PricingTierForm.php` & `Tables/PricingTiersTable.php` (isolasi & filter cabang + update label/helper text)
  - `app/Actions/Product/UpdateProductVariantTierPrices.php` & `PurchaseTransactionForm.php` (scoped ke `PricingTier` cabang aktif)
  - `app/Livewire/POS.php`, `PosCustomers.php`, `PosCatalog.php` (filter `PricingTier` sesuai cabang aktif)
- **Utama (Sensor Harga FO):**
  - `app/Livewire/POSTransactions.php` + view Blade (tabel daftar transaksi & modal detail transaksi)
  - `app/Livewire/PosReportsSales.php` & `app/Livewire/PosReports.php` + view Blade & export/print laporan penjualan FO
- **Persistency & Helper:**
  - `app/Actions/Sales/CreatePOSSale.php` & `UpdatePOSSale.php` (simpan `pricing_tier_id` pada `Sale` / `SaleItem`)
  - `app/Helpers/PriceCensorHelper.php` (baru — sumber kebenaran tunggal pengecekan sensor harga)
- **Audit Halaman FO Lain (hanya detail transaksi/invoice, bukan card rangkuman):**
  - `app/Livewire/FrontOfficeDashboard.php` (transaksi terakhir)
  - `app/Livewire/POSCashSession.php`, `POSDailyCash.php`, `PosReportsDailyCash.php`
  - `app/Livewire/PosReportsArAging.php`, `PosReportsArSettlement.php`, `PosCustomerPayments.php`
  - `app/Livewire/PosCustomers.php`, `PosReportsSalesQueue.php`

## 5. Edge Cases
- **Isolasi antar cabang:** Perubahan `censor_prices` atau pembuatan/edit `PricingTier` di Cabang A **tidak boleh** memengaruhi Cabang B, termasuk di dropdown POS, halaman Customer, Pembelian (`PurchaseTransactionForm`), dan cache.
- **Transaksi lama (sebelum migrasi `pricing_tier_id`):** `sales.pricing_tier_id` bernilai `null` → wajib fallback ke `customer.pricing_tier_id` sehingga histori transaksi lama milik customer bertier tersensor tetap aman disensor.
- **Customer berpindah tier di kemudian hari:** Transaksi baru yang sudah menyimpan `sales.pricing_tier_id` tetap mengikuti tier saat transaksi dibuat (snapshot historis).
- **Transaksi campuran (mixed tier per item):** Jika 1 invoice berisi minimal 1 item bertier tersensor, seluruh subtotal/grand total invoice dan item tersensor pada invoice tersebut harus disensor `****` agar nominal tidak bisa ditebak lewat selisih angka.
- **Export / Print Laporan Penjualan FO:** Bila user tanpa izin `fo.pos.view_censored_prices` melakukan export/cetak laporan penjualan dari FO, data yang dicetak/diexport harus mengikuti aturan sensor yang sama (tidak membocorkan angka mentah).
- **N+1 Query Prevention:** Saat memuat list transaksi di tabel/laporan, eager-load `pricingTier`, `customer.pricingTier`, atau cache daftar ID `PricingTier::where('branch_id', $branchId)->where('censor_prices', true)->pluck('id')` dalam 1 query agar tidak terjadi N+1.
- **Cetak Struk POS untuk Customer:** Tidak termasuk penyensoran (struk pelanggan tetap menampilkan nominal transaksi normal), fokus penyensoran adalah layar internal Front Office.

## 6. Acceptance Criteria & Test Plan
- [ ] `pricing_tiers` terisolasi per cabang (`branch_id` FK ke `branches`, unique `(branch_id, name)`, cache `pos_pricing_tiers_branch_{branch_id}`), dengan backfill aman untuk data cabang eksisting (`product_tier_prices`, `customers.pricing_tier_id`) sehingga tiap cabang memiliki Pricing Tier & setting (`censor_prices`, `price_follows_hpp`) independen.
- [ ] Form/Table manajemen Pricing Tier (Backoffice & FO) memfilter dan menyimpan `PricingTier` sesuai cabang aktif/terpilih.
- [ ] Helper terpusat (`PriceCensorHelper`) menentukan status sensor harga pada `Sale` / `SaleItem` berdasarkan `PricingTier.censor_prices` (scoped per cabang) dan permission `fo.pos.view_censored_prices`.
- [ ] Transaksi POS baru menyimpan `pricing_tier_id` pada `sales` (dan `sale_items` bila per-item berbeda), sementara transaksi lama tetap terlacak lewat fallback `customer.pricing_tier_id`.
- [ ] Di **Daftar Transaksi FO** (`POSTransactions`): semua nominal harga (harga satuan, diskon, subtotal, pajak, grand total, dibayar, kembalian) pada baris tabel dan modal detail transaksi tersensor tampil `****` untuk user tanpa `fo.pos.view_censored_prices`; user berizin melihat angka normal.
- [ ] Di **Laporan Penjualan FO** (Laporan ERP > Laporan Penjualan: `PosReportsSales` & `PosReports`): baris/detail transaksi bertier tersensor tampil `****`, sedangkan card rangkuman/KPI total tidak disensor menjadi `****` melainkan hanya menjumlahkan transaksi non-tersensor disertai badge/catatan pengecualian.
- [ ] Halaman Front Office lain yang menampilkan daftar/detail transaksi per invoice (`FrontOfficeDashboard`, `POSCashSession`, `POSDailyCash`, `PosReportsDailyCash`, `PosReportsArAging`, `PosReportsArSettlement`, `PosCustomerPayments`, `PosCustomers`, `PosReportsSalesQueue`) telah diaudit: card rangkuman tetap normal, tetapi baris/detail nominal invoice milik customer bertier tersensor tampil `****`.
- [ ] Label & helper text toggle `censor_prices` di `PricingTierForm` diperbarui agar mencerminkan cakupan menyeluruh di Front Office (bukan hanya POS Kasir).
- [ ] Unit & Feature test lulus untuk isolasi `PricingTier` per cabang, transaksi tersensor vs non-tersensor, user dengan vs tanpa permission `fo.pos.view_censored_prices`, serta fallback transaksi lama.
