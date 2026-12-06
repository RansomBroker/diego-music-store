---
id: PRD-005-autoformat-input-harga-rupiah-di-seluruh-form-ba
task_id: TASK-005
title: Autoformat Input Harga Rupiah di Seluruh Form Backoffice Filament
mode: existing
entities:
- AppServiceProvider
- FormatHelper
- ProductForm
- PurchaseTransactionForm
- PurchaseOrderForm
- SalesInvoiceForm
- SalesQuotationForm
fields:
- price
- cost_price
- hpp
- unit_price
- amount
- total
- discount_value
keywords:
- Autoformat Input Harga Rupiah di Seluruh Form Backoffice Filament
affected_pages: []
new_screens: []
updated_at: '2026-12-05T12:06:40.563278+00:00'
---

# Autoformat Input Harga Rupiah di Seluruh Form Backoffice Filament

## 1. Problem & Goal
Saat ini macro `TextInput::rupiah()` (dengan `currencyMask` pemisah ribuan titik) sudah tersedia di `AppServiceProvider.php`, namun mayoritas form Backoffice Filament (21+ file seperti `ProductForm`, `PurchaseTransactionForm`, `PurchaseOrderForm`, `SalesInvoiceForm`, `CashTransactionForm`, `JournalEntryForm`, `PayrollItemForm`, dll.) masih menggunakan `->numeric()->prefix('Rp')` biasa tanpa autoformat saat mengetik. Akibatnya user rentan salah ketik jumlah nol (mis. `150000` vs `1500000`) dibandingkan pengalaman di POS yang sudah autoformat Rupiah.

**Tujuan:** Menyeragamkan seluruh input harga dan nominal uang di Backoffice Filament agar otomatis terformat Rupiah (pemisah ribuan titik `1.500.000`) saat diketik seperti di POS, sekaligus menjamin seluruh kalkulasi reaktif dan penyimpanan ke database tetap akurat.

## 2. User Flow & Actors
1. **Admin / Staff Backoffice** membuka form Backoffice mana pun yang memiliki input harga atau nominal uang (Produk, Pembelian, PO, Invoice, Quotation, Pembayaran Supplier, Kas, Jurnal, Payroll, Aset, dll.).
2. Saat mengetik angka (mis. `1500000`), input langsung otomatis terformat menjadi **`1.500.000`** secara real-time saat diketik (seperti di POS).
3. Kalkulasi otomatis di form (HPP, harga tier, subtotal item, grand total) langsung terhitung akurat dari nilai terformat tersebut.
4. Saat klik **Simpan**, nilai tersimpan ke database sebagai integer bersih (`1500000`), dan saat halaman **Edit** dibuka kembali, angka langsung tampil rapi sebagai `1.500.000`.

## 3. Data / Entity & Business Rules
1. **Standar Tunggal Autoformat Rupiah Backoffice:**
   - Gunakan macro `TextInput::rupiah()` di `AppServiceProvider.php` (berbasis `currencyMask(thousandSeparator: '.', decimalSeparator: ',', precision: 0)` + `dehydrateStateUsing(FormatHelper::parseRupiah(...))`) untuk seluruh input harga/nominal uang di Filament Backoffice.
   - Hapus `->numeric()` pada field yang memakai `->rupiah()` karena atribut HTML `type="number"` tidak kompatibel dengan pemisah ribuan titik (`.`).
   - Pastikan `formatStateUsing` / initial hydration menampilkan angka existing dari DB sudah terformat (mis. `1500000` → `1.500.000`), dan `dehydrateStateUsing` selalu mengembalikan integer bersih (`1500000`) sebelum masuk validasi/Action/DB.
2. **Keamanan Parsing di Callback Reaktif (`afterStateUpdated` / `live`):**
   - Setiap perhitungan reaktif (seperti `hpp = cost_price + estimated_shipping`, subtotal item PO/Pembelian/Invoice, grand total, kalkulasi tier harga PRD #3) **WAJIB** menggunakan `FormatHelper::parseRupiah($get('...'))`, bukan `(int)` / `(float)` langsung, agar input `"1.500.000"` tidak terbaca sebagai `1`.
3. **Konsistensi Nilai Kosong / Nol:**
   - Field opsional (nullable) saat dikosongkan tetap menghasilkan `null` (atau `0` jika wajib diisi) sesuai skema kolom DB masing-masing.

## 4. Affected Pages / Impact Map
- **Core Macro & Helper:**
  - `app/Providers/AppServiceProvider.php` (`TextInput::macro('rupiah', ...)` — verifikasi `formatStateUsing`, `dehydrateStateUsing`, & dukungan `precision` / `nullable`)
  - `app/Helpers/FormatHelper.php` (`parseRupiah()` — pastikan aman untuk string `"1.500.000"`, `"1.500.000,50"`, `null`, `""`, maupun integer)
- **Backoffice Filament Forms & Resources (21 file terdeteksi):**
  - **Produk & Inventori:** `ProductForm.php`, `StockTransferResource.php`, `DeliveryOrderForm.php`
  - **Pembelian & Supplier:** `PurchaseTransactionForm.php`, `PurchaseOrderForm.php`, `PurchaseOrdersTable.php`, `SupplierPaymentForm.php`, `PoSmartAssistSettingsPage.php`
  - **Penjualan Backoffice:** `SalesInvoiceForm.php`, `SalesQuotationForm.php`
  - **Keuangan & Akuntansi:** `CashTransactionForm.php`, `JournalEntryForm.php`, `ScheduledJournalEntryForm.php`, `AssetResource.php`, `AssetDisposalResource.php`
  - **HR & Payroll:** `EmployeeForm.php`, `PayrollItemForm.php`, `EmployeeCashAdvanceResource.php`, `ListEmployeeCashAdvances.php`, `AttendanceViolationRuleResource.php`, `AttendanceViolationLogResource.php`
  - **Audit tambahan:** Cek juga field harga/nominal lain di `app/Filament/` yang belum memakai `prefix('Rp')` (mis. input harga tier di `ProductForm`, modal aksi di Table, dll.).

## 5. Edge Cases
- **Bug PHP `(int) "1.500.000" === 1`:** Wajib audit seluruh `afterStateUpdated`, `mutateFormDataBeforeSave`, dan `Action` terkait di 21+ form Backoffice agar semua memakai `FormatHelper::parseRupiah()`.
- **Field Hybrid `Rp` / `%` (Diskon & Pajak di `ProductForm` / `PurchaseOrderForm` / `SalesInvoiceForm`):** Saat mode `%`, tidak boleh memaksa format ribuan Rupiah yang menghalangi input desimal (mis. `11` atau `2.5%`).
- **Field Read-Only / Disabled (mis. `hpp`, `subtotal`, `grand_total`):** Saat nilainya di-`$set(...)` secara programatis oleh Livewire/Filament, tampilannya juga harus ikut terformat ribuan titik (`1.500.000`) dan tetap tersimpan sebagai integer bersih.
- **Repeater Dinamis (Varian Produk, Item PO, Item Pembelian, Item Invoice, Baris Jurnal):** `currencyMask` Alpine/Filament harus tetap aktif pada baris repeater baru yang ditambahkan secara dinamis tanpa perlu refresh halaman.
- **Paste dari Excel / Clipboard:** Menempel angka seperti `"Rp 1.500.000"` atau `"1500000"` ke input tetap terformat rapi dan tersimpan sebagai `1500000`.

## 6. Acceptance Criteria & Test Plan
- [ ] Seluruh input nominal/harga/uang di Backoffice Filament (21+ Form/Resource termasuk Produk, Pembelian, PO, Sales Invoice, Sales Quotation, Pembayaran Supplier, Kas/Jurnal, Gaji/Kasbon, Aset, Delivery Order, Stock Transfer, & Settings) menerapkan autoformat Rupiah pemisah ribuan titik (`1.500.000`) saat diketik menggunakan macro `TextInput::rupiah()` (konsisten dengan POS).
- [ ] Seluruh `->numeric()` yang berkonflik dengan `currencyMask` pada field Rupiah diganti dengan `->rupiah()` (tanpa merusak validasi min/max & input negatif bila diperlukan).
- [ ] Semua callback reaktif (`afterStateUpdated`, `live`, kalkulasi subtotal/HPP/tier/grand total) di seluruh form Backoffice menggunakan `FormatHelper::parseRupiah(...)` — **tidak ada** `(int) $get(...)` atau `(float) $get(...)` mentah pada field bertitik yang dapat menyebabkan salah hitung (`(int) "1.500.000" === 1`).
- [ ] Saat form **Edit** dibuka, nilai dari database (integer/decimal) langsung tampil terformat dengan pemisah ribuan titik (`1.500.000`) dan saat disimpan kembali ke database ter-dehydrate sebagai angka integer murni.
- [ ] Input dinamis `Rp` vs `%` (seperti Diskon / Pajak di `ProductForm`) hanya menerapkan autoformat Rupiah saat mode `fixed` (`Rp`) dan tetap mendukung angka biasa/desimal saat mode `percent` (`%`).
- [ ] Unit & Feature test lulus untuk `FormatHelper::parseRupiah`, dehydrate state `TextInput::rupiah()`, serta kalkulasi reaktif pada `ProductForm`, `PurchaseTransactionForm`, `PurchaseOrderForm`, dan `SalesInvoiceForm` dengan input terformat titik (`"1.500.000"`).
