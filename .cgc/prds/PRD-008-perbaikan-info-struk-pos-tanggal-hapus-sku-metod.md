---
id: PRD-008-perbaikan-info-struk-pos-tanggal-hapus-sku-metod
task_id: TASK-008
title: Perbaikan Info Struk POS (Tanggal, Hapus SKU, Metode Bayar) & Fix Bug Header
  Struk Kosong
mode: existing
entities:
- ReceiptSetting
- Sale
- SalePayment
- Branch
fields:
- header_text
- footer_text
- receipt_header
- payment_method
keywords:
- Perbaikan Info Struk POS (Tanggal, Hapus SKU, Metode Bayar) & Fix Bug Header Struk
  Kosong
affected_pages: []
new_screens: []
updated_at: '2026-12-05T12:25:59.726231+00:00'
---

# Perbaikan Info Struk POS (Tanggal, Hapus SKU, Metode Bayar) & Fix Bug Header Struk Kosong

## 1. Problem & Goal
Terdapat 3 perbaikan tampilan info pada struk POS dan 1 bug pada pengaturan Header/Sambutan Struk:
1. Label tanggal masih tertulis singkat `Tgl:` (seharusnya `Tanggal:`).
2. Kode/SKU produk (`[DMS-P-...]`) masih ikut tercetak di struk padahal tidak perlu ditampilkan ke pelanggan.
3. Di atas baris `Dibayar:`, struk saat ini mengambil nama akun COA dari `JournalEntry` (`$ji->account->name`), bukannya nama Metode Pembayaran (`SalePayment` / `PaymentMethod`).
4. **Bug Header Struk:** Di pengaturan struk tab Struk, ketika user menghapus/mengosongkan **Pesan Header/Sambutan Struk**, teks lama (`"Pusat Penjualan Alat Musik Terlengkap Di Pontianak"`) tetap muncul saat dicetak karena template `receipt.blade.php:7,171` dan `receipt-draft.blade.php:34` mengubah string kosong menjadi `null` lalu fallback ke `$sale->branch->receipt_header`.

**Tujuan:** Merapikan tampilan struk (`Tanggal:`, hapus SKU, tampilkan metode pembayaran bukan COA) dan memperbaiki bug fallback header kosong di pengaturan struk per cabang.

## 2. User Flow & Actors
1. **Admin Cabang** membuka Pengaturan Struk → tab **Struk**, lalu menghapus/mengosongkan kolom **Pesan Header/Sambutan** dan klik Simpan.
2. **Kasir** mencetak struk transaksi (thermal/browser, PDF, maupun draft):
   - Teks header lama dari profil cabang tidak muncul lagi.
   - Label tanggal tertulis **`Tanggal:`**.
   - Rincian item tampil bersih tanpa kode/SKU produk.
   - Di atas baris **`Dibayar:`** tampil nama **Metode Pembayaran** (mis. `Cash`, `QRIS`, `Transfer BCA`), bukan nama akun COA.

## 3. Data / Entity & Business Rules
1. **Sumber Metode Pembayaran di Struk (Bukan Akun COA):**
   - Prioritaskan data dari relasi `$sale->payments` (`SalePayment` + nama `PaymentMethod` / label metode bayar). Jika split payment, tampilkan tiap metode pembayaran + nominalnya (mis. `Cash: Rp 100.000`, `QRIS: Rp 50.000`).
   - Jika `$sale->payments` kosong (transaksi lama), fallback ke `$sale->payment_method_display` (normalisasi `KAS` → `Cash`).
   - **Dilarang** membaca `$journalEntry->items->account->name` (nama akun COA) untuk label pembayaran di struk pelanggan.
2. **Aturan Header/Footer Kosong pada `ReceiptSetting`:**
   - Jika record `ReceiptSetting` untuk `$branchId` sudah ada dan key `header_text` pada kategori terkait (`struk`, `tagihan`, `invoice`, `penawaran`) disimpan kosong (`''`), maka header **wajib tidak dirender** (jangan fallback ke `$sale->branch->receipt_header`!).
   - Fallback ke `$sale->branch->receipt_header` hanya berlaku bila cabang tersebut belum memiliki record `ReceiptSetting` sama sekali.
   - Pastikan aturan yang sama juga aman untuk `footer_text` (bila user sengaja mengosongkan footer) dan terisolasi penuh per `branch_id`.

## 4. Affected Pages / Impact Map
- **Template Struk & Preview:**
  - `resources/views/pos/receipt.blade.php` (`Tgl:` → `Tanggal:`, hapus SKU `[...]`, ganti `JournalEntry` COA menjadi `SalePayment` / metode pembayaran, fix fallback `$headerNote`)
  - `resources/views/pos/receipt-pdf.blade.php` (konsistensi `Tanggal:`, hapus SKU, metode pembayaran, fix fallback header)
  - `resources/views/pos/receipt-draft.blade.php` (konsistensi `Tanggal:`, hapus SKU, fix fallback `$headerNote` pada line 34)
  - `resources/views/livewire/pos-receipt-settings/components/receipt-preview.blade.php` & `resources/views/backoffice/receipt-settings/live-preview.blade.php` (`Tgl:` → `Tanggal:`, preview header kosong)
- **Model & Action Setting Struk:**
  - `app/Models/Sale.php` (`resolveReceiptHeader()`, `resolveReceiptFooter()`, relasi `payments.paymentMethod`)
  - `app/Models/ReceiptSetting.php` & `app/Actions/Setting/UpdateReceiptSettings.php` & `app/Livewire/PosReceiptSettings.php` (pastikan string kosong dihormati tanpa fallback ke `branches.receipt_header`)

## 5. Edge Cases
- **Transaksi split payment (mis. Cash + QRIS atau DP + Piutang):** Semua metode pembayaran tampil terpisah dengan nominal masing-masing di atas baris `Dibayar:` / `Kembalian:`.
- **Transaksi lama tanpa baris `sale_payments`:** Fallback mulus ke `$sale->payment_method_display` tanpa error null.
- **Cabang baru yang belum pernah menyimpan `ReceiptSetting`:** Tetap bisa menampilkan default/profil cabang sampai admin menyimpan pengaturan struknya sendiri.
- **Interaksi dengan PRD #7 (Catatan per Item di Struk):** Perubahan di `receipt.blade.php`, `receipt-pdf.blade.php`, dan `receipt-draft.blade.php` harus selaras — SKU dihapus, nama produk tetap jelas, dan catatan item tampil di bawah baris item.

## 6. Acceptance Criteria & Test Plan
- [ ] Label `Tgl:` diubah menjadi `Tanggal:` pada seluruh template struk/dokumen POS (`receipt.blade.php`, `receipt-pdf.blade.php`, `receipt-draft.blade.php`) dan preview setting struk (`receipt-preview.blade.php`, `live-preview.blade.php`).
- [ ] Kode / SKU produk (`[{{ $item->variant->sku }}]`) dihapus dari tampilan rincian item pada struk (`receipt.blade.php`, `receipt-pdf.blade.php`, `receipt-draft.blade.php`).
- [ ] Bagian rincian pembayaran di atas baris **Dibayar** menampilkan **nama Metode Pembayaran** (dari `sale_payments` / `PaymentMethod` / `$sale->payment_method_display`, mis. `Cash`, `QRIS`, `Transfer BCA`, split payment) — **bukan** nama akun COA dari `JournalEntry` (`$ji->account->name`).
- [ ] **Fix Bug Header/Sambutan Struk:** Ketika user menghapus/mengosongkan **Pesan Header/Sambutan** di pengaturan struk (`ReceiptSetting` untuk kategori `struk`, `tagihan`, `invoice`, maupun `penawaran`), teks lama dari `branches.receipt_header` (seperti `"Pusat Penjualan Alat Musik Terlengkap Di Pontianak"`) **tidak lagi muncul** di hasil cetak (`receipt.blade.php`, `receipt-pdf.blade.php`, `receipt-draft.blade.php`) maupun di Live Preview.
- [ ] `UpdateReceiptSettings` & `PosReceiptSettings` memastikan saat `category_settings.struk.header_text` dikosongkan, nilai tersimpan eksplisit `''` (dan tidak memicu fallback ke `branch->receipt_header`).
- [ ] Feature test lulus untuk: (a) label `Tanggal:`, (b) SKU tidak muncul di struk, (c) metode pembayaran (termasuk split payment) tampil tanpa nama akun COA, dan (d) `header_text` kosong tidak fallback ke `branch->receipt_header` meski `branch->receipt_header` terisi di DB (terisolasi per cabang).
