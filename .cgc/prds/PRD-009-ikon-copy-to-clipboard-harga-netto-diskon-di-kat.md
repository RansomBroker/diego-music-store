---
id: PRD-009-ikon-copy-to-clipboard-harga-netto-diskon-di-kat
task_id: TASK-009
title: Ikon Copy to Clipboard, Harga Netto & Diskon di Katalog Produk FO
mode: existing
entities:
- Product
- ProductVariant
- ProductBranchPrice
fields:
- price
- discount_value
- discount_type
- branch_id
keywords:
- Ikon Copy to Clipboard, Harga Netto & Diskon di Katalog Produk FO
affected_pages: []
new_screens: []
updated_at: '2026-12-05T12:28:03.138867+00:00'
---

# Ikon Copy to Clipboard, Harga Netto & Diskon di Katalog Produk FO

## 1. Problem & Goal
Saat tim Front Office / Sales melayani pertanyaan harga pelanggan (misalnya lewat WhatsApp), saat ini mereka harus mengetik ulang nama produk, harga, dan menghitung sendiri harga bersih setelah diskon secara manual dari halaman **Katalog Produk** (`PosCatalog`). Selain lambat, juga rawan salah ketik atau salah hitung diskon.

**Tujuan:** Menambahkan tampilan **diskon & Harga Netto** (bila produk memiliki diskon) serta **ikon Copy to Clipboard** pada setiap item di Katalog Produk FO agar staff bisa langsung menyalin informasi produk, harga, diskon, dan harga netto dalam 1 klik.

## 2. User Flow & Actors
1. **Staff FO / Sales** membuka menu **Katalog Produk** (`PosCatalog`) pada cabang aktif.
2. Untuk produk/varian yang memiliki diskon, tampilan langsung memperlihatkan harga normal (coret), badge diskon, dan **Harga Netto**.
3. Staff mengklik **ikon Copy to Clipboard** pada card/baris produk yang diinginkan:
   - Ikon berubah sementara menjadi tanda centang dengan notifikasi singkat `"Tersalin!"`.
   - Staff langsung `Ctrl+V` / Paste ke WhatsApp pelanggan berisi nama produk, harga, diskon (jika ada), dan harga netto.

## 3. Data / Entity & Business Rules
1. **Rumus Harga Netto Katalog (Per Cabang Aktif):**
   - Ambil `price`, `discount_value`, `discount_type` efektif untuk `$activeBranchId` (dari `product_branch_prices` sesuai PRD #4, fallback `product_variants`).
   - Jika `discount_type === 'percent'`: `$discountAmount = (int) round($price * ($discountValue / 100))`.
   - Jika `discount_type === 'fixed'`: `$discountAmount = (int) $discountValue`.
   - `$netPrice = max(0, $price - $discountAmount)`.
2. **Format Teks Copy to Clipboard:**
   - **Tanpa diskon (`$discountAmount <= 0`):**
     ```text
     <Nama Produk> (<Nama Varian jika ada>)
     Harga: Rp <price>
     ```
   - **Dengan diskon (`$discountAmount > 0`):**
     ```text
     <Nama Produk> (<Nama Varian jika ada>)
     Harga Normal: Rp <price>
     Diskon: <X% (Rp ...)> atau <Rp ...>
     Harga Netto: Rp <netPrice>
     ```
3. **Isolasi Cabang & Keamanan Data:**
   - Harga & diskon yang tampil dan disalin wajib mengikuti `branch_id` cabang aktif.
   - Tidak menyertakan HPP, harga beli, atau harga tier tersensor (`censor_prices = true`).

## 4. Affected Pages / Impact Map
- **Katalog Produk FO:**
  - `app/Livewire/PosCatalog.php` (hitung & kirim `base_price`, `discount_value`, `discount_type`, `discount_amount`, `net_price`, serta helper string `copy_text` siap salin sesuai cabang aktif)
  - `resources/views/livewire/pos-catalog.blade.php` (tampilkan harga coret + badge diskon + Harga Netto jika ada diskon, serta tombol ikon Copy to Clipboard dengan Alpine.js feedback)
- **Helper (opsional):**
  - `app/Helpers/ProductHelper.php` (method statis kalkulasi harga netto & formatter teks clipboard agar reusable dan mudah di-unit-test)

## 5. Edge Cases
- **Produk tanpa varian vs produk bervarian:** Jika produk tidak punya varian (nama varian kosong / default), jangan tampilkan tanda kurung kosong `()` pada nama produk yang disalin.
- **Diskon lebih besar dari harga (`discount_amount > price`):** Harga netto di-clamp minimal `Rp 0` (tidak negatif).
- **Browser tanpa HTTPS (mis. akses IP lokal / non-secure context):** Sediakan fallback `textarea` + `document.execCommand('copy')` di Alpine.js jika `navigator.clipboard` tidak tersedia.
- **Produk dengan karakter kutip (`'` / `"`) di nama (mis. `Senar 10"`):** Pastikan passing teks ke Alpine.js memakai `@js(...)` atau `data-*` attribute agar tidak memecah sintaks JS/HTML.

## 6. Acceptance Criteria & Test Plan
- [ ] Di **Katalog Produk FO** (`PosCatalog` + `pos-catalog.blade.php`), setiap produk/varian menampilkan informasi diskon & **Harga Netto** (harga setelah diskon) bila `discount_value > 0`, menggunakan harga & diskon efektif **cabang aktif** (`product_branch_prices`, fallback `product_variants`).
- [ ] Setiap card/baris produk/varian (dan modal detail bila ada) dilengkapi **ikon Copy to Clipboard** dengan feedback visual instan (ikon centang / toast singkat `"Tersalin!"`).
- [ ] Format teks yang disalin ke clipboard siap kirim ke pelanggan (mis. via WhatsApp):
  - Tanpa diskon: Nama Produk (+ Varian jika ada) & Harga.
  - Dengan diskon: Nama Produk (+ Varian), Harga Normal, Diskon (`%` atau `Rp`), dan **Harga Netto**.
- [ ] Teks clipboard **tidak pernah** menyertakan HPP, harga beli, atau harga tier tersensor (`censor_prices = true`).
- [ ] Copy to clipboard berfungsi baik di HTTPS (`navigator.clipboard.writeText`) maupun fallback `document.execCommand('copy')` untuk environment HTTP/lokal.
- [ ] Unit/Feature test lulus untuk kalkulasi harga netto (diskon `fixed` & `percent`, termasuk diskon > harga yang di-clamp ke `0`), tampilan di `PosCatalog`, dan isolasi harga per cabang aktif.
