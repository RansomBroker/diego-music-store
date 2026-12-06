---
id: PRD-007-tampilkan-catatan-per-item-pos-pada-struk-dokume
task_id: TASK-007
title: Tampilkan Catatan per Item POS pada Struk & Dokumen Cetak
mode: existing
entities:
- SaleItem
- Sale
- POSReceiptController
fields:
- notes
keywords:
- Tampilkan Catatan per Item POS pada Struk & Dokumen Cetak
affected_pages: []
new_screens: []
updated_at: '2026-12-05T12:21:00.146228+00:00'
---

# Tampilkan Catatan per Item POS pada Struk & Dokumen Cetak

## 1. Problem & Goal
Di keranjang POS kasir, setiap item sudah memiliki kolom input catatan per item (`sale_items.notes`), namun saat struk dicetak (thermal/browser, PDF, maupun draft bill/invoice), catatan item tersebut belum ditampilkan di struk sehingga informasi khusus (mis. nomor seri, permintaan setting senar, garansi, atau keterangan produk) tidak terbaca oleh pelanggan maupun kasir di hasil cetak.

**Tujuan:** Menampilkan catatan per item (`sale_items.notes`) secara rapi di bawah masing-masing item pada seluruh template struk/dokumen POS (`receipt.blade.php`, `receipt-pdf.blade.php`, dan `receipt-draft.blade.php`).

## 2. User Flow & Actors
1. **Kasir** menambahkan produk ke keranjang POS dan mengisi **catatan** pada rincian item tertentu (mis. `"SN: 123456 - Free setting senar"`).
2. Saat kasir mencetak **Draft Bill / Large Bill / Invoice** maupun **Struk / PDF** setelah checkout:
   - Catatan item tersebut otomatis tampil rapi tepat di bawah baris item terkait.
   - Item lain yang tidak diisi catatan tetap tampil normal tanpa baris kosong tambahan.

## 3. Data / Entity & Business Rules
1. **Sumber Data:** Menggunakan kolom `sale_items.notes` (sudah tersedia di tabel `sale_items` & `$fillable` model `SaleItem`) untuk transaksi tersimpan, dan `$item['notes']` dari payload cart untuk draft print (`receipt-draft.blade.php`).
2. **Format Tampilan di Struk:**
   - Hanya tampil bila `filled(trim((string) $item->notes))`.
   - Ditampilkan tepat di bawah nama/rincian item dengan font sedikit lebih kecil / italic atau prefix ringan (mis. `Catatan: ...` atau `- ...`) agar mudah dibedakan dari nama produk dan tetap rapi pada kertas thermal 58mm, 80mm, maupun A4/PDF.
3. **Isolasi Cabang:** Tidak mengubah skema cabang; tetap mengikuti `ReceiptSetting` cabang milik `$sale->branch_id`.

## 4. Affected Pages / Impact Map
- **Template Struk & Dokumen POS:**
  - `resources/views/pos/receipt.blade.php`
  - `resources/views/pos/receipt-pdf.blade.php`
  - `resources/views/pos/receipt-draft.blade.php`
- **Controller & Persistence Check:**
  - `app/Http/Controllers/POS/POSReceiptController.php` (pastikan relasi `items` memuat kolom `notes`)
  - `app/Actions/Sales/CreatePOSSale.php` & `UpdatePOSSale.php` (pastikan `notes` per item tersimpan ke `sale_items.notes`)
  - `app/Livewire/Traits/POS/WithDraftTransactions.php` (pastikan `notes` per item ikut masuk payload draft print)

## 5. Edge Cases
- **Catatan kosong / whitespace saja:** Jangan tampilkan baris catatan agar tidak menambah tinggi kertas thermal.
- **Catatan panjang pada kertas thermal 58mm:** Wajib wrap otomatis (`white-space: normal; word-wrap: break-word;`) agar tidak terpotong ke samping.
- **Karakter khusus / HTML di catatan:** Wajib menggunakan escaping Blade `{{ ... }}` (bukan `{!! ... !!}`).
- **Transaksi dengan banyak item (sebagian ada catatan, sebagian tidak):** Catatan harus tampil tepat di bawah item masing-masing, tidak tertukar dengan catatan level transaksi (`sales.notes`).

## 6. Acceptance Criteria & Test Plan
- [ ] Verifikasi `CreatePOSSale`, `UpdatePOSSale`, dan `WithDraftTransactions` meneruskan & menyimpan catatan per item (`sale_items.notes`) dari keranjang POS tanpa terpotong atau hilang.
- [ ] Catatan per item (`$item->notes`) ditampilkan rapi di bawah baris item terkait pada **seluruh template struk/dokumen POS**:
  - `resources/views/pos/receipt.blade.php` (thermal 58mm, 80mm, dan format besar/invoice)
  - `resources/views/pos/receipt-pdf.blade.php` (PDF struk & invoice)
  - `resources/views/pos/receipt-draft.blade.php` (draft Bill, Large Bill, & Invoice sebelum bayar)
- [ ] Jika suatu item **tidak memiliki catatan** (`notes` null atau kosong/spasi), tidak ada baris kosong/label kosong yang tercetak (layout struk tetap rapat & rapi).
- [ ] Teks catatan panjang ter-wrap rapi (`word-break` / multi-line) sehingga tidak merusak lebar kertas thermal 58mm/80mm maupun tabel PDF/A4, serta di-escape aman (anti-XSS).
- [ ] Feature test lulus untuk cetak struk browser (`receipt`), PDF (`receipt-pdf`), dan draft (`receipt-draft`) dengan item yang memiliki catatan vs tanpa catatan.
