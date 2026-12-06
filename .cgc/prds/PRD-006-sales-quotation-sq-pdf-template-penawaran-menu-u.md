---
id: PRD-006-sales-quotation-sq-pdf-template-penawaran-menu-u
task_id: TASK-006
title: 'Sales Quotation (SQ): PDF Template Penawaran, Menu Utama FO, Customer Bebas
  & Konversi ke POS'
mode: existing
entities:
- SalesQuotation
- SalesQuotationItem
- Sale
- ReceiptSetting
- Customer
- Branch
fields:
- customer_id
- customer_name
- sales_quotation_id
- status
- branch_id
keywords:
- 'Sales Quotation (SQ): PDF Template Penawaran, Menu Utama FO, Customer Bebas & Konversi
  ke POS'
affected_pages:
- surface: 'Filament Page: MonthlyClosingPage'
  surface_type: filament_page
  path: app/Filament/Pages/Accounting/MonthlyClosingPage.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - JournalEntry
  - MonthlyClosing
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 173
  - 188
  - 189
  - 205
  - 250
- surface: 'Filament Page: EmployeeAttendances'
  surface_type: filament_page
  path: app/Filament/Pages/EmployeeAttendances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceBackdateRequest
  - Employee
  - EmployeeAttendance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - status
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 115
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 169
  - 179
  - 186
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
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
  - branch_id
  - name
  lines:
  - 105
  - 125
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 147
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseReturn
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 31
  - 64
  - 93
  - 164
  - 170
- surface: 'Filament Page: StockOpnameReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockOpnameReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 62
  - 158
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 144
- surface: 'Filament Page: StockOpnameReview'
  surface_type: filament_page
  path: app/Filament/Pages/StockOpnameReview.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockOpnameAssignment
  - StockOpnamePeriod
  access_types:
  - READS
  matched_fields:
  - branch_id
  - status
  lines:
  - 49
  - 51
  - 52
  - 53
  - 172
- surface: 'Filament Resource: AccountResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/AccountResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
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
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Asset
  - AssetDisposal
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 33
  - 49
  - 84
  - 95
  - 105
- surface: 'Filament Resource: AssetResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Assets/AssetResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Asset
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 28
  - 78
- surface: 'Filament Resource: AttendanceViolationLogResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AttendanceViolationLogs/AttendanceViolationLogResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceViolationLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - status
  lines:
  - 27
- surface: 'Filament Resource: CashTransactionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/CashTransactionResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: CashTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/Schemas/CashTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - status
  lines:
  - 137
- surface: 'Filament Resource: CommissionSchemeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CommissionSchemes/CommissionSchemeResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
new_screens: []
updated_at: '2026-12-05T12:16:11.278444+00:00'
---

# Sales Quotation (SQ): PDF Template Penawaran, Menu Utama FO, Customer Bebas & Konversi ke POS

## 1. Problem & Goal
Modul Penawaran Harga / Sales Quotation (`SalesQuotation`) di Backoffice sudah berjalan, namun masih memiliki beberapa kekurangan operasional:
1. Belum tersedia fitur cetak/download/kirim **PDF Penawaran** yang mengambil layout dari **Template Penawaran** (`ReceiptSetting` kategori `penawaran`).
2. Tombol cetak **Penawaran** masih ada di sidebar keranjang POS (`cart-sidebar.blade.php`) padahal sudah tidak dipakai lagi karena dipindahkan ke modul SQ.
3. Belum ada halaman **Penawaran Harga (SQ)** di **Menu Utama Front Office** bagi tim kasir/sales cabang.
4. Input pelanggan di SQ masih mengharuskan memilih record dari master `customers`, padahal banyak prospek penawaran yang belum perlu didaftarkan menjadi customer.
5. Belum ada alur konversi langsung dari SQ berstatus `approved` menjadi transaksi di **POS** dengan prefill otomatis dan referensi nomor SQ.

**Tujuan:** Melengkapi fitur PDF Penawaran (dari template penawaran), menghapus tombol Penawaran lama di POS, menghadirkan modul SQ di Menu Utama FO dengan input pelanggan fleksibel (*"Gunakan nama ini"*), serta menyediakan aksi **Terbitkan Faktur** pada SQ `approved` yang melakukan prefill otomatis ke POS dengan referensi SQ.

## 2. User Flow & Actors
1. **Staff FO / Backoffice** membuka menu **Penawaran Harga (SQ)** (tersedia di Menu Utama FO maupun Backoffice):
   - Saat memilih pelanggan di dropdown, user bisa memilih customer eksisting **atau** mengetik nama prospek baru lalu klik **"Gunakan nama ini"** (tersimpan di SQ tanpa membuat data baru di master `customers`).
   - Memasukkan item produk/jasa, harga, diskon, pajak, masa berlaku, dan catatan, lalu simpan.
2. **Cetak / Kirim PDF Penawaran:**
   - User mengklik aksi **PDF / Kirim Penawaran** (di FO maupun Backoffice) → sistem men-generate PDF sesuai **Template Penawaran** (`ReceiptSetting` kategori `penawaran`) cabang aktif untuk di-download atau dikirim ke pelanggan.
3. **Konversi ke POS (`Terbitkan Faktur`):**
   - Setelah penawaran disetujui pelanggan, user mengubah status SQ menjadi **`approved`**.
   - Tombol aksi **"Terbitkan Faktur"** muncul → saat diklik (dengan sesi kasir aktif terbuka), user langsung diarahkan ke halaman **POS** dengan seluruh data pelanggan, item, harga, diskon, dan catatan **sudah ter-prefill otomatis** serta menampilkan badge **Ref: No. SQ**.
   - Setelah transaksi dibayar di POS, transaksi tersimpan dengan referensi `sales_quotation_id` dan status SQ otomatis menjadi `closed`.
4. **POS Kasir:** Tombol cetak **Penawaran** lama di keranjang POS sudah tidak ada lagi.

## 3. Data / Entity & Business Rules
1. **Skema `sales_quotations` (Customer Fleksibel):**
   - Ubah `sales_quotations.customer_id` menjadi `nullable` (tetap FK ke `customers` dengan `nullOnDelete`).
   - Tambahkan kolom `customer_name` (`string(255) nullable`) untuk menyimpan nama pelanggan bebas (prospek) tanpa harus mendaftar ke tabel `customers`.
   - Validasi: minimal salah satu dari `customer_id` atau `customer_name` wajib terisi. Helper accessor `$sq->display_customer_name` mengembalikan `$sq->customer?->name ?? $sq->customer_name ?? 'Pelanggan Umum'`.
2. **Skema `sales` (Referensi SQ pada Transaksi POS):**
   - Tambahkan kolom nullable `sales_quotation_id` (`foreignId` ke `sales_quotations`, `nullOnDelete`, indexed) pada tabel `sales`.
   - Saat transaksi POS dari SQ berhasil disimpan (`CreatePOSSale`), simpan `sales_quotation_id` dan ubah status `SalesQuotation` menjadi `closed` dalam transaksi DB yang sama (`DB::transaction`).
3. **PDF Menggunakan Template Penawaran (`ReceiptSetting`):**
   - Render PDF wajib membaca setting `ReceiptSetting` kategori `'penawaran'` milik `branch_id` SQ terkait (logo, kop cabang, lebar kertas/A4, toggle tampilkan "Ditujukan Kepada" & "Disiapkan Oleh", catatan pembayaran/syarat penawaran, footer) agar konsisten 100% dengan preview di menu Pengaturan Struk/Dokumen.
4. **Isolasi Cabang (`branch-isolation.md`):**
   - Seluruh SQ ter-scope ke `branch_id` aktif; konversi ke POS hanya boleh memuat SQ milik cabang aktif yang sama dengan sesi kasir aktif.

## 4. Affected Pages / Impact Map
- **Schema & Models:**
  - `app/Models/SalesQuotation.php` (`customer_id` nullable, tambah `customer_name`, relasi `sales()` / `posSale()`)
  - `app/Models/Sale.php` (tambah `sales_quotation_id` nullable FK ke `sales_quotations` + relasi `salesQuotation()`)
- **PDF & Template Penawaran:**
  - `app/Http/Controllers/POS/SalesQuotationPdfController.php` (baru — render/download PDF menggunakan `ReceiptSetting` kategori `penawaran` cabang terkait; dipakai oleh Backoffice & FO)
  - `resources/views/pos/sales-quotation-pdf.blade.php` (baru — template Blade PDF mengikuti konfigurasi `ReceiptSetting::forCategory('penawaran')`)
  - `app/Filament/Resources/SalesQuotations/Tables/SalesQuotationsTable.php` & `Pages/EditSalesQuotation.php` (tambah aksi Cetak/Download PDF & Kirim PDF)
  - `app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php` (dukung input nama pelanggan bebas / `customer_name` selain `customer_id`)
- **Hapus Tombol Penawaran di POS:**
  - `resources/views/filament/pages/pos/components/cart-sidebar.blade.php` (hapus tombol `printDraft('penawaran')`, sesuaikan grid 3 kolom)
  - `app/Livewire/Traits/POS/WithDraftTransactions.php` (bersihkan handler `'penawaran'` jika tidak dipakai tempat lain)
- **Front Office SQ & Prefill POS:**
  - `app/Livewire/PosSalesQuotations.php` + view Blade (baru — modul SQ di **Menu Utama FO** dengan `<x-pos.form.dropdown-searchable>` + tombol **"Gunakan nama ini"**)
  - `resources/views/components/pos/form/dropdown-searchable.blade.php` (tambah prop opsional `allowCustomText` / `useCustomAction` untuk tombol **"Gunakan nama ini"**)
  - Navigasi Menu Utama FO + RBAC permission (`PermissionHelper`)
  - `app/Livewire/POS.php` (terima query/session parameter `from_sq={id}`, validasi `CashSession` aktif, prefill cart/customer/diskon/pajak/catatan + tampilkan badge referensi SQ)
  - `app/Actions/Sales/CreatePOSSale.php` (simpan `sales_quotation_id` pada `Sale` & update `SalesQuotation.status = 'closed'`)
  - `app/Livewire/POSTransactions.php` (tampilkan badge referensi No. SQ di detail transaksi POS jika berasal dari SQ)

## 5. Edge Cases
- **Sesi kasir belum dibuka saat klik "Terbitkan Faktur":** Tampilkan peringatan jelas (atau redirect ke halaman buka shift kasir dengan parameter kembali ke POS+SQ) agar tidak terjadi error checkout tanpa `cash_session_id`.
- **SQ dengan `customer_name` bebas (tanpa `customer_id`) saat masuk POS:** POS tetap menerima nama pelanggan tersebut sebagai catatan/nama pelanggan transaksi tanpa memaksa membuat record baru di `customers` (atau memakai walk-in customer + menyimpan nama SQ pada catatan/display).
- **SQ sudah berstatus `closed` / `rejected` / `draft`:** Tombol **Terbitkan Faktur** hanya muncul saat status `approved`; endpoint/prefill POS juga wajib memvalidasi ulang status `approved` & `branch_id` agar tidak bisa double-invoice lewat URL manual.
- **Harga produk saat prefill POS:** Menggunakan harga penawaran yang disepakati di `sales_quotation_items` (bukan menimpa dengan harga katalog terbaru jika harga di SQ sudah dinegosiasikan).
- **Stok tidak mencukupi saat prefill dari SQ ke POS:** Tetap mengikuti validasi stok POS normal dan menampilkan peringatan item mana yang stoknya kurang sebelum checkout.
- **Kirim PDF via WhatsApp / Download:** Pastikan tombol Download PDF selalu tersedia, dan jika fitur kirim WhatsApp cabang aktif tersedia, sediakan opsi kirim PDF langsung (atau link/lampiran PDF) menggunakan nomor HP customer (jika ada) atau input nomor tujuan manual.

## 6. Acceptance Criteria & Test Plan
- [ ] **PDF Penawaran (Backoffice & FO):** Controller/endpoint cetak & download PDF `SalesQuotation` (dan aksi kirim/bagikan PDF) mengambil layout, kop, lebar kertas, catatan syarat, dan toggle dari **Template Penawaran** (`ReceiptSetting` kategori `penawaran` cabang terkait).
- [ ] **Hapus Tombol Penawaran di POS:** Tombol `Penawaran` (`wire:click="printDraft('penawaran')"`) dihapus dari `resources/views/filament/pages/pos/components/cart-sidebar.blade.php` dan grid baris cetak dokumen dirapikan menjadi 3 kolom (Bill, Large Bill, Invoice).
- [ ] **Menu Utama SQ di Front Office:** Komponen Livewire baru `PosSalesQuotations` + route + entri di **Menu Utama Front Office** (lengkap dengan RBAC permission FO & isolasi `branch_id` cabang aktif) menyediakan CRUD Penawaran Harga (SQ), ubah status (`draft`, `sent`, `approved`, `rejected`, `closed`), cetak/kirim PDF, dan tombol **Terbitkan Faktur**.
- [ ] **Customer Fleksibel ("Gunakan nama ini"):** `sales_quotations.customer_id` diubah menjadi nullable dan ditambah kolom `customer_name` (nullable string); dropdown customer di SQ FO (`x-pos.form.dropdown-searchable` dengan opsi tombol **"Gunakan nama ini"**) dan Backoffice (`SalesQuotationForm`) mengizinkan pilih customer eksisting **atau** pakai nama bebas tanpa membuat record baru di tabel `customers`.
- [ ] **Konversi SQ `approved` → Terbitkan Faktur ke POS:** Pada SQ berstatus `approved`, muncul tombol aksi **Terbitkan Faktur**:
  - Memvalidasi sesi kasir aktif (`CashSession` terbuka); jika belum dibuka, tampilkan notifikasi/arahkan buka shift kasir terlebih dahulu.
  - Membawa user ke halaman **POS** dengan data keranjang ter-prefill otomatis (customer atau nama pelanggan SQ, item varian, qty, harga, diskon, pajak, catatan) beserta badge/referensi **No. SQ** (`sales_quotation_id`).
  - Saat checkout POS selesai (`CreatePOSSale`), `sales.sales_quotation_id` tersimpan dan status SQ otomatis diperbarui menjadi `closed` (mencegah penerbitan faktur ganda).
- [ ] **Isolasi Antar Cabang (`branch-isolation.md`):** Daftar SQ, penomoran SQ, pilihan customer, harga produk cabang, dan template `ReceiptSetting('penawaran')` terisolasi penuh per `branch_id`.
- [ ] Unit & Feature test lulus untuk cetak PDF template penawaran, customer free-text tanpa insert ke `customers`, prefill & konversi SQ `approved` → POS (`sales.sales_quotation_id` + SQ jadi `closed`), dan isolasi 2 cabang.
