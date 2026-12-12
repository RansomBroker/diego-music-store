---
id: PRD-028-isolasi-cabang-backoffice-tahap-2-master-data-br
task_id: TASK-028
title: 'Isolasi Cabang Backoffice Tahap 2: Master Data (Branches/COA, Products Filter
  & Kartu Stok, Customer, CustomerLabel, Supplier)'
mode: existing
entities:
- Branch
- Account
- Product
- ProductVariant
- ProductBranchStock
- StockMovement
- Customer
- CustomerLabel
- Supplier
- PricingTier
- ReceiptSetting
fields:
- branch_id
- inventory_account_id
- interbranch_receivable_account_id
- interbranch_payable_account_id
- phone
- key
- category
- brand
- supplier_id
- outstanding_debt
- deposit_balance
keywords:
- 'Isolasi Cabang Backoffice Tahap 2: Master Data (Branches/COA, Products Filter &
  Kartu Stok, Customer, CustomerLabel, Supplier)'
affected_pages:
- surface: 'Action/Service: EnsureBranchCoaAccounts'
  surface_type: action_service
  path: app/Actions/Branch/EnsureBranchCoaAccounts.php
  stack: laravel
  confidence: high
  match_level: domain_contract
  matched_entities:
  - Account
  - Branch
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - interbranch_payable_account_id
  - interbranch_receivable_account_id
  - inventory_account_id
  lines:
  - 3
  - 48
  - 59
  - 64
  - 65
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
  - Branch
  access_types:
  - CONTRACT_REQUIRED
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - inventory_account_id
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
- surface: 'Filament Page: AccountsPayableReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/AccountsPayableReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - supplier_id
  lines:
  - 106
  - 107
  - 108
  - 126
  - 134
- surface: 'Filament Page: EndingInventoryReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/EndingInventoryReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 88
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
  - supplier_id
  lines:
  - 67
  - 160
  - 161
  - 162
  - 198
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseReturn
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  - supplier_id
  lines:
  - 31
  - 67
  - 99
  - 177
  - 178
- surface: 'Filament Page: StockListReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockListReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 78
- surface: 'Filament Page: StockMovementReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockMovementReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - category
  lines:
  - 82
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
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
  - branch_id
  - name
  - supplier_id
  lines:
  - 32
  - 67
  - 156
  - 157
  - 158
- surface: 'Filament Page: VendorLedger'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/VendorLedger.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - supplier_id
  lines:
  - 31
  - 111
  - 113
  - 116
  - 173
- surface: 'Filament Resource: AssetResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Assets/AssetResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Asset
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - category
  lines:
  - 28
- surface: 'Filament Resource: BranchForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Schemas/BranchForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - classification
  - code
  - interbranch_payable_account_id
  - interbranch_receivable_account_id
  - inventory_account_id
  - is_active
  - is_header
  - name
  lines:
  - 22
  - 125
  - 172
  - 180
  - 188
- surface: 'Filament Resource: BranchesTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Tables/BranchesTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - phone
  lines:
  - 135
  - 136
  - 139
  - 165
  - 188
- surface: 'Filament Resource: EmployeeForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Employees/Schemas/EmployeeForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - phone
  lines:
  - 58
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - PricingTier
  - Product
  - ProductVariant
  - StockMovement
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - barcode
  - branch_id
  - brand
  - category
  - cost_price
  - discount_type
  - discount_value
  - hpp
  lines:
  - 47
  - 51
  - 73
  - 104
  - 108
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - brand
  - category
  - name
  - supplier_id
  lines:
  - 222
  - 237
  - 252
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductVariant
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - name
  - price
  - sku
  - status
  - supplier_id
  lines:
  - 44
  - 170
  - 172
  - 190
  - 191
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - Product
  - ProductBranchStock
  - ProductVariant
  - PurchaseOrder
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - discount_type
  - discount_value
  - name
  - price
  - sku
  - status
  - supplier_id
  lines:
  - 56
  - 66
  - 292
  - 293
  - 312
new_screens: []
updated_at: '2026-12-11T09:46:32.767190+00:00'
---

# Isolasi Cabang Backoffice Tahap 2: Master Data (Branches/COA, Products Filter & Kartu Stok, Customer, CustomerLabel, Supplier)

## 1. Problem & Goal
Menutup seluruh celah kebocoran data antar cabang pada grup menu **Backoffice > Master Data** (8 Resource: Branches, Products, Customers, CustomerLabels, Suppliers, PricingTiers, ReceiptSettings, Units) sekaligus memverifikasi & menyempurnakan auto-provisioning COA dan master data saat pembuatan cabang baru.

**Hasil Audit Master Data Backoffice:**
1. **Branches & COA Provisioning:** `CreateBranch` sudah otomatis menjalankan `ProvisionBranchCoaAccounts` (97 COA) & `EnsureBranchCoaAccounts`, namun `BranchForm` masih melist COA **seluruh cabang** di dropdown `inventory_account_id`/`interbranch_*_account_id` (dan menyembunyikan header `112400000`/`211800000` yang di-assign otomatis), serta `EnsureBranchCoaAccounts` belum mengecek `$account->branch_id === $branch->id`.
2. **Products (Filter, Form & Kartu Stok Bocor):** `ProductsTable` punya 4 filter global (`product_id`, `category`, `brand`, `supplier_id`), `recordClasses()` membaca `totalStock()` global, modal Kartu Stok (`ProductHelper::getStockCardData`) & tab Kartu Stok di `ProductForm` menampilkan pergerakan stok semua cabang, serta dropdown `category`, `brand`, `supplier_id`, & `bundle_items.child_variant_id` di `ProductForm` belum difilter cabang aktif.
3. **Customer & CustomerLabel Belum Terisolasi (+ Syntax Error `ImportCustomers`):** `customers` dan `customer_labels` belum memiliki `branch_id`, `phone` & `key` unique global, `deposit_balance`/`outstanding_debt`/`total_piutang` tercampur lintas cabang, cache `pos_default_customers_*` global, dan `ImportCustomers.php` memiliki **critical syntax error** (duplikasi deklarasi fungsi & transaksi).
4. **Supplier Belum Terisolasi:** `suppliers` belum memiliki `branch_id`, sehingga `outstanding_debt` dan tab badge `ListSuppliers` bercampur antar cabang.

## 2. User Flow & Actors
1. **Buat Cabang Baru:** Owner membuat cabang baru di Backoffice > Master Data > Cabang → sistem otomatis menginisialisasi 97 COA + 3 akun khusus cabang (`inventory`, `interbranch_receivable`, `interbranch_payable`), `ReceiptSetting`, `PricingTier`, `SaleCategory`, dan `CustomerLabel` terisolasi (0 produk awal). Saat Edit Cabang, dropdown COA hanya menampilkan akun milik cabang tersebut.
2. **Master Produk:** User membuka Backoffice > Master Data > Produk pada Cabang A → semua filter tabel (`Produk`, `Kategori`, `Merk`, `Supplier`), dropdown form (termasuk item bundle), indikator warna stok, modal Kartu Stok, dan tab Kartu Stok hanya menampilkan data milik Cabang A.
3. **Master Pelanggan, Label & Supplier:** User di Cabang A hanya melihat & mengelola `Customer`, `CustomerLabel`, dan `Supplier` milik Cabang A (termasuk saldo deposit, piutang, hutang, dan import Excel). Cabang B dapat memiliki pelanggan dengan nomor HP atau label dengan key yang sama secara terpisah tanpa bentrok.

## 3. Data / Entity & Business Rules
1. **Branches & COA Provisioning:**
   - `CreateBranch::execute()` sudah memanggil `ProvisionBranchCoaAccounts` (97 COA detail + header) dan `EnsureBranchCoaAccounts::ensureGeneratedAccounts()` (auto-set `inventory_account_id`, `interbranch_receivable_account_id`, `interbranch_payable_account_id` + akun counterparty antar cabang).
   - Perbaiki `BranchForm.php` (L169-192): filter dropdown akun COA berdasarkan `$record?->id` (saat edit; saat create tampilkan info bahwa COA di-generate otomatis oleh `ProvisionBranchCoaAccounts`), dan untuk `interbranch_receivable_account_id` / `interbranch_payable_account_id` izinkan akun header `112400000` / `211800000` agar nilai auto-provisioned tampil benar di form Edit.
   - Perbaiki `EnsureBranchCoaAccounts.php` (L331-346): verifikasi `(int) $account->branch_id === (int) $branch->id`, jangan hanya `$account->branch_id !== null`.
   - Tambahkan kloning `CustomerLabel` per cabang pada `CreateBranch.php`.
2. **Products (Filter, Form & Kartu Stok per Cabang):**
   - `ProductsTable.php`:
     - Filter `product_id`, `category`, `brand`: wajib memfilter produk yang punya `variants.branchStocks` pada `branch_id = BranchHelper::getActiveBranchId()`.
     - Filter `supplier_id`: scope ke `Supplier` cabang aktif (`branch_id = $activeBranchId`).
     - `recordClasses()`: ganti `$record->totalStock()` menjadi `$record->stockForBranch($activeBranchId)`.
   - `ProductForm.php`:
     - Opsi `category`, `brand`, `supplier_id`: scope ke produk/supplier milik cabang aktif.
     - Repeater `bundle_items.child_variant_id`: wajib `whereHas('branchStocks', fn ($q) => $q->where('branch_id', $activeBranchId))`.
     - Tab `Kartu Stok`: `StockMovement::where('branch_id', $activeBranchId)->whereIn('product_variant_id', $variantIds)`.
   - `ProductHelper::getStockCardData($product, ?int $branchId = null)`: wajib menerima & memfilter ketat `$branchId ?? BranchHelper::getActiveBranchId()` (tidak meload semua cabang).
3. **Customer & CustomerLabel (Full Isolasi per Cabang):**
   - Migrasi tambah `branch_id` FK ke `branches` pada `customers` dan `customer_labels`, plus backfill aman (untuk `customers`: ambil `branch_id` dari transaksi `sales` / `customer_deposits` / `pricing_tier` terkait, fallback cabang aktif pertama; jika 1 customer/supplier punya transaksi di >1 cabang, duplikasi record untuk cabang lain & remap FK transaksi agar zero data loss).
   - Ubah constraint unique global `customers.phone` → `unique(branch_id, phone)` dan `customer_labels.key` → `unique(branch_id, key)`.
   - `Customer::getTotalPiutangAttribute()`: wajib tambah `->where('branch_id', $this->branch_id)`.
   - `Customer::booted()` hook `saving`: `CustomerLabel::firstOrCreate(['branch_id' => $customer->branch_id, 'key' => $key], ['name' => $labelName])`.
   - `ImportCustomers.php`: bersihkan duplikasi baris syntax error (L41-42, L60-61, L102-118) dan scope lookup `Customer`, `CustomerLabel`, `PricingTier` ke `$branchId`.
   - Cache POS `pos_default_customers_{limit}` → ubah menjadi `pos_default_customers_branch_{branchId}_{limit}`.
4. **Supplier (Full Isolasi per Cabang):**
   - Migrasi tambah `branch_id` FK ke `branches` pada `suppliers` dengan backfill aman (remap dari `purchase_orders`, `purchase_transactions`, `supplier_payments`, `products`; duplikasi record jika dipakai di >1 cabang agar `outstanding_debt` & histori transaksi tetap utuh per cabang).
   - Scope `SupplierResource::getEloquentQuery()`, `ListSuppliers` tab badges, dan dropdown supplier di form lain ke cabang aktif.
5. **BelongsToBranch Rollout:**
   - Pasang `use BelongsToBranch;` pada `Customer`, `CustomerLabel`, `Supplier`, `PricingTier`, dan `ReceiptSetting`.

## 4. Affected Pages / Impact Map
Seluruh 8 Resource di grup menu **Backoffice > Master Data**:
1. **Cabang (`Branches/`):** `BranchResource`, `BranchForm`, `ListBranches`, `CreateBranch`, `ProvisionBranchCoaAccounts`, `EnsureBranchCoaAccounts`.
2. **Produk (`Products/`):** `ProductResource`, `ProductsTable` (filter `product_id`, `category`, `brand`, `supplier_id`, `recordClasses`, modal Kartu Stok), `ProductForm` (dropdown `category`/`brand`/`supplier_id`/`bundle_items` & tab Kartu Stok), `ProductHelper::getStockCardData`.
3. **Pelanggan (`Customers/`):** `CustomerResource`, `CustomerForm`, `CustomersTable`, `Customer` model, `ImportCustomers` action, cache `pos_default_customers_*` di `POS.php` & `WithCustomerManagement.php`.
4. **Label Pelanggan (`CustomerLabels/`):** `CustomerLabelResource`, `CustomerLabelForm`, `CustomerLabel` model.
5. **Supplier (`Suppliers/`):** `SupplierResource`, `SupplierForm`, `SuppliersTable`, `ListSuppliers`, `Supplier` model.
6. **Pricing Tier (`PricingTiers/`):** `PricingTierResource`, `PricingTier` model (pasang `BelongsToBranch`).
7. **Setting Struk (`ReceiptSettings/`):** `ReceiptSettingResource`, `ReceiptSettingForm` (default/lock ke cabang aktif saat create), `ReceiptSetting` model (pasang `BelongsToBranch`).
8. **Satuan (`Units/`):** Tetap global by design (standar satuan pengukuran Pcs/Set/Unit/Karton).

## 5. Edge Cases
- **Backfill Zero Data Loss untuk Customer & Supplier Multi-Cabang:** Di database production eksisting, 1 `customer_id` atau `supplier_id` lama mungkin sudah pernah dipakai transaksi di Cabang A dan Cabang B. Migrasi backfill wajib mendeteksi hal ini: pertahankan ID asli untuk cabang utamanya, buat record kloning untuk cabang lain, lalu update FK (`sales.customer_id`, `sales_invoices.customer_id`, `sales_quotations.customer_id`, `customer_deposits.customer_id`, `service_orders.customer_id`, `purchase_orders.supplier_id`, `purchase_transactions.supplier_id`, `purchase_returns.supplier_id`, `supplier_payments.supplier_id`, `delivery_orders.supplier_id`, `products.supplier_id`) agar tidak ada transaksi yatim atau piutang/hutang hilang.
- **Edit Branch Baru vs Branch Lama:** Pada wizard Create Branch, cabang belum punya ID sehingga COA belum ada — sembunyikan/disable pilihan manual COA saat create agar otomatis di-provision oleh `ProvisionBranchCoaAccounts`, dan tampilkan dropdown ter-scope `$record->id` hanya saat Edit Branch.
- **Import Customer / Produk:** Import harus menolak atau mengisolasi duplikasi nomor HP / label hanya dalam cabang aktif, sehingga cabang B tetap bisa mendaftarkan nomor HP pelanggan yang sama dengan cabang A.
- **Unit Tetap Global:** `Unit` tidak diberi `branch_id` karena merupakan standar satuan global (Pcs, Set, Unit, Karton) untuk katalog produk shared SKU.

## 6. Acceptance Criteria & Test Plan
- [ ] **Branches & Provisioning COA:** `BranchForm` men-scope dropdown `inventory_account_id`, `interbranch_receivable_account_id`, dan `interbranch_payable_account_id` ketat ke `$record?->id` (plus menyertakan akun header 112400000/211800000 sesuai `EnsureBranchCoaAccounts`), serta `EnsureBranchCoaAccounts` memvalidasi `$account->branch_id === $branch->id` agar tidak pernah menerima akun cabang lain.
- [ ] **CreateBranch Provisioning:** Pembuatan cabang baru terverifikasi otomatis menginisialisasi 97 COA + 3 akun khusus cabang, `ReceiptSetting`, `PricingTier`, `SaleCategory`, dan ikut meng-clone `CustomerLabel` terisolasi per cabang (Produk tetap 0 saat cabang baru dibuat).
- [ ] **Products Filter, Form & Kartu Stok:** Seluruh filter tabel `ProductsTable` (`product_id`, `category`, `brand`, `supplier_id`), opsi form `ProductForm` (`category`, `brand`, `supplier_id`, `bundle_items.child_variant_id`), warna baris `recordClasses()` (`stockForBranch`), modal Kartu Stok (`ProductHelper::getStockCardData`), dan tab Kartu Stok di `ProductForm` terisolasi ketat ke `BranchHelper::getActiveBranchId()`.
- [ ] **Isolasi `Customer` & `CustomerLabel` per Cabang:** Migrasi + backfill aman menambahkan `branch_id` FK pada tabel `customers` dan `customer_labels`, mengubah constraint `unique` menjadi composite `(branch_id, phone)` & `(branch_id, key)`, memasang trait `BelongsToBranch`, memfilter `CustomerResource`, `CustomerLabelResource`, `Customer::getTotalPiutangAttribute()`, `Customer::booted()`, serta memperbaiki cache `pos_default_customers_branch_{branchId}_{limit}`.
- [ ] **Fix Syntax Error `ImportCustomers`:** Memperbaiki duplikasi baris syntax error di `app/Actions/Customer/ImportCustomers.php` (L41-42, L60-61, L102-118) dan memastikan import customer + label + pricing tier 100% ter-scope ke `$branchId`.
- [ ] **Isolasi `Supplier` per Cabang:** Migrasi + backfill aman menambahkan `branch_id` FK pada tabel `suppliers`, memasang trait `BelongsToBranch`, memfilter `SupplierResource`, `SuppliersTable`, dan tab badge `ListSuppliers` ke cabang aktif agar `outstanding_debt` tidak bercampur antar cabang.
- [ ] **Pemasangan Bertahap `BelongsToBranch`:** Model `PricingTier`, `ReceiptSetting`, `Customer`, `CustomerLabel`, `Supplier` menggunakan trait `BelongsToBranch` (dari TASK-027); `Unit` tetap terdokumentasi sebagai master satuan global.
- [ ] **Feature Test 2 Cabang (Cabang A vs Cabang B):** Lulus test otomatis untuk: (1) CreateBranch auto-provisioning COA + CustomerLabel + PricingTier + SaleCategory, (2) Filter & Kartu Stok Produk Cabang A tidak membocorkan data Cabang B, (3) Customer, CustomerLabel & Supplier terisolasi penuh antar cabang termasuk `unique(branch_id, phone/key)` dan `ImportCustomers`.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
