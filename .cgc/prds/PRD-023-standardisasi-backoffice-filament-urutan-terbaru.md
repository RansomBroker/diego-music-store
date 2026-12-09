---
id: PRD-023-standardisasi-backoffice-filament-urutan-terbaru
task_id: TASK-023
title: 'Standardisasi Backoffice Filament: Urutan Terbaru di Atas, Konversi CRUD ke
  Modal & Toast Notifikasi di Semua Modal'
mode: existing
entities:
- CashTransaction
- DeliveryOrder
- StockOpname
- SupplierPayment
- PurchaseOrder
- PurchaseTransaction
- StockTransfer
- Branch
fields:
- created_at
- id
- branch_id
keywords:
- 'Standardisasi Backoffice Filament: Urutan Terbaru di Atas, Konversi CRUD ke Modal
  & Toast Notifikasi di Semua Modal'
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
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 67
- surface: 'Filament Page: StockOpnameReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockOpnameReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 62
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 67
- surface: 'Filament Page: StockOpnameReview'
  surface_type: filament_page
  path: app/Filament/Pages/StockOpnameReview.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnameAssignment
  - StockOpnamePeriod
  access_types:
  - READS
  matched_fields:
  - branch_id
  - review_notes
  - status
  - stock_opname_period_id
  lines:
  - 49
  - 51
  - 52
  - 53
  - 172
- surface: 'Filament Resource: CashTransactionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/CashTransactionResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: DeliveryOrderResource'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/DeliveryOrderResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - DeliveryOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 86
  - 300
- surface: 'Filament Resource: PurchaseOrderResource'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/PurchaseOrderResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 320
- surface: 'Filament Page: ListPurchaseReturns'
  surface_type: filament_page
  path: app/Filament/Resources/PurchaseReturns/Pages/ListPurchaseReturns.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 47
  - 75
  - 80
  - 150
- surface: 'Filament Resource: PurchaseTransactionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/PurchaseTransactionResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 26
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  - PurchaseOrder
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 56
  - 66
  - 466
- surface: 'Filament Page: ListStockOpnamePeriods'
  surface_type: filament_page
  path: app/Filament/Resources/StockOpnamePeriods/Pages/ListStockOpnamePeriods.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnamePeriod
  access_types:
  - READS
  lines:
  - 33
- surface: 'Filament Resource: StockOpnamePeriodForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnamePeriods/Schemas/StockOpnamePeriodForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnamePeriod
  - StockOpnamePreset
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 63
  - 68
  - 69
  - 70
  - 71
- surface: 'Filament Resource: StockOpnamePeriodResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnamePeriods/StockOpnamePeriodResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnamePeriod
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: StockOpnamePeriodsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnamePeriods/Tables/StockOpnamePeriodsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnameAssignment
  - StockOpnamePeriod
  access_types:
  - DISPLAYS
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - status
  lines:
  - 32
  - 33
  - 34
  - 35
  - 36
- surface: 'Filament Resource: StockOpnamePresetForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnamePresets/Schemas/StockOpnamePresetForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockOpnamePreset
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 46
new_screens: []
updated_at: '2026-12-09T00:17:09.514819+00:00'
---

# Standardisasi Backoffice Filament: Urutan Terbaru di Atas, Konversi CRUD ke Modal & Toast Notifikasi di Semua Modal

## 1. Problem & Goal
Menyelesaikan kendala Sheet1 No 56 & No 62 di seluruh Backoffice Filament: (1) memastikan semua daftar transaksi & inputan menampilkan data terbaru di urutan paling atas, (2) mengonversi seluruh resource Backoffice yang masih memakai halaman Create/Edit terpisah menjadi **Modal CRUD** agar tidak ada lagi form yang diam setelah `Save changes`, dan (3) memastikan setiap aksi simpan/ubah/hapus/aksi custom pada seluruh modal Backoffice selalu menampilkan **Toast Notification** yang jelas.

## 2. User Flow & Actors
1. Admin membuka halaman daftar resource mana pun di Backoffice Filament (mis. PO, Pembelian, Transfer Cabang, Pelunasan Hutang, Kas Harian, Stok Opname, Surat Jalan, dll.).
2. Data/transaksi yang paling baru dibuat otomatis muncul di baris paling atas tabel.
3. Admin klik tombol **Tambah / Buat** atau **Edit** -> terbuka **Modal CRUD** di halaman yang sama (tidak pindah halaman terpisah).
4. Admin mengisi data lalu klik **Simpan / Save changes** -> modal otomatis tertutup, tabel langsung memuat data terbaru di baris paling atas, dan muncul **Toast Notification** sukses di pojok layar.

## 3. Data / Entity & Business Rules
- Standar urutan default (`defaultSort`) untuk seluruh tabel transaksi & inputan operasional: `->defaultSort('id', 'desc')` atau `->modifyQueryUsing(fn (Builder $q) => $q->latest('created_at')->latest('id'))` + `->defaultSort('created_at', 'desc')` sehingga inputan terbaru selalu berada di baris pertama meski dibuat di tanggal yang sama.
- Master COA (`AccountResource`, `AccountClassificationResource`) dikecualikan dari `desc` agar urutan hierarki kode akun (`1-1000`, `1-1100`, dst.) tetap rapi.
- Setiap modal `CreateAction`, `EditAction`, `DeleteAction`, dan custom `Action::make(...)` wajib punya pesan toast yang jelas dalam Bahasa Indonesia (contoh: `'Transaksi berhasil disimpan'`, `'Perubahan berhasil disimpan'`, `'Data berhasil dihapus'`) dan tetap membungkus logika bisnis lewat Action Class (`app/Actions/<Domain>/`).
- Isolasi cabang: semua modal hasil konversi (`CashTransaction`, `DeliveryOrder`, `StockOpname`, `SupplierPayment`) wajib mempertahankan filter `branch_id` cabang aktif pada dropdown, validasi, dan Action penyimpanan.

## 4. Affected Pages / Impact Map
Target utama konversi Page -> Modal CRUD: `app/Filament/Resources/CashTransactions/`, `app/Filament/Resources/DeliveryOrders/`, `app/Filament/Resources/StockOpnames/`, `app/Filament/Resources/SupplierPayments/`, dan `app/Filament/Resources/FocusProductResource.php`. Target audit `defaultSort(..., 'desc')` & Toast Notification: seluruh resource di `app/Filament/Resources/**/*Table.php`, `List*.php`, dan `*Resource.php` (41 resources).

## 5. Edge Cases
- Custom `CreateAction`/`EditAction` yang memakai `->action(...)` (bukan `->using(...)`) pada Filament v4 tidak otomatis memicu toast sukses bawaan Filament -> wajib memanggil `Notification::make()->title(...)->success()->send()` secara eksplisit.
- Modal CRUD dengan form lebar/repeater kompleks (seperti `StockOpname`, `SupplierPayment`, `DeliveryOrder`) wajib menggunakan `->modalWidth('5xl')` atau `Width::Full` agar nyaman diisi dan tidak sempit/terpotong.
- Route/link lama yang mengarah ke `::getUrl('create')` atau `::getUrl('edit')` di blade/widget/resource lain wajib dicek dan diperbarui agar tidak menimbulkan `RouteNotFoundException` setelah route page dihapus.
- Validasi gagal di dalam modal -> modal tetap terbuka menampilkan pesan error validasi (dan toast `danger` bila exception bisnis) tanpa kehilangan input user.

## 6. Acceptance Criteria & Test Plan
- [ ] Seluruh tabel transaksi & inputan operasional di Backoffice Filament (PO, Transaksi Pembelian, Retur Pembelian, Pelunasan Hutang, Transfer Antar Cabang, Stok Opname, Mutasi Inventori, Faktur Penjualan, Penawaran/SQ, Retur Penjualan, Surat Jalan/DO, Kas Harian, Jurnal Umum, Penggajian, Kasbon, Pelepasan Aset, Produk, Pelanggan, Supplier, dll.) memiliki `defaultSort` agar **data/transaksi terbaru selalu tampil di urutan paling atas** (`created_at` / `id` `desc`), kecuali master COA (`Accounts`/`AccountClassifications`) yang tetap terurut berdasarkan kode akun.
- [ ] Seluruh resource Backoffice Filament yang masih memakai halaman terpisah (`CreateRecord` / `EditRecord`) — yaitu `CashTransactionResource`, `DeliveryOrderResource`, `StockOpnameResource`, dan `SupplierPaymentResource` (serta cek `FocusProductResource` untuk `ViewAction` modal bila sesuai) — diubah menjadi **Modal CRUD** langsung di halaman `ListRecords` / `ManageRecords` sehingga setelah klik Simpan/Save Changes modal otomatis tertutup dan tabel langsung refresh di halaman daftar.
- [ ] Seluruh aksi Modal CRUD (`CreateAction`, `EditAction`, `DeleteAction`) dan custom modal `Action::make(...)` di seluruh Backoffice Filament Resources (termasuk 25+ file dengan custom `->using()`/`->action()` seperti `ListPurchaseOrders`, `ListProducts`, `ListCustomers`, `ListSuppliers`, `ListJournalEntries`, `ListSalesInvoices`, `ListSalesQuotations`, `ListInventoryMutations`, `ListEmployees`, `ListUsers`, dll.) dipastikan selalu menampilkan **Toast Notification** Filament (`->successNotificationTitle(...)` / `Notification::make()->title(...)->success()->send()` dan `->danger()->send()` saat gagal validasi/exception).
- [ ] Apabila masih ada halaman non-modal (`EditRecord`/`CreateRecord`) yang dipertahankan karena alasan khusus, wajib mengimplementasikan `getRedirectUrl(): string { return $this->getResource()::getUrl('index'); }` agar tidak pernah diam di halaman edit setelah `Save changes`.
- [ ] Isolasi cabang (`branch_id` cabang aktif) tetap terjaga di seluruh modal Create/Edit/Delete & query tabel hasil konversi; Feature test (termasuk skenario 2 cabang Cabang A vs Cabang B) memverifikasi urutan terbaru di atas, modal CRUD berjalan bersih, toast notification terkirim, dan isolasi cabang lulus 100%.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
- [ ] [Guardrail GR-AUTO-FILAMENT-VIEW] Kustomisasi Tampilan Filament Wajib Pakai Blade View: Dilarang menulis raw HTML string di dalam file PHP Filament (Resource/Form/Table/Modal). Letakkan markup di Blade view terpisah (resources/views/) dan panggil via view(...).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
