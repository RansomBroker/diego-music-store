---
trigger: always_on
description: Wajib isolasi data, setting, cache, dan validasi antar cabang (branch_id) di seluruh modul Diego Music Store ERP
---

# Isolasi Data & Setting Antar Cabang (WAJIB)

Setiap kali menyusun PRD, membuat/mengubah Model, Migrasi, Action, Livewire/Filament page, Query, atau Cache di **Diego Music Store ERP**, **WAJIB** memverifikasi isolasi antar cabang agar data dan pengaturan antar cabang tidak pernah bocor atau saling terhubung:

1. **Skema Database & Constraint:**
   - Master data operasional, pengaturan cabang, tier/kategori, dan data transaksi wajib ter-scope ke cabang (`branch_id` FK ke `branches`), kecuali entitas yang secara eksplisit disepakati global (mis. katalog master global).
   - Gunakan unique constraint per cabang (`unique(branch_id, name/code)`) bukan unique global, agar setiap cabang bebas memiliki nama/kode dan setting masing-masing.
   - Bila menambahkan `branch_id` ke tabel lama, wajib sertakan migrasi backfill yang aman (*zero data loss*) agar relasi transaksi/customer eksisting tetap konsisten.
2. **Query, Form, & Dropdown:**
   - Seluruh query daftar, modal detail, dropdown pilihan, dan relasi (`Sale`, `Customer`, `PricingTier`, `SaleCategory`, dll.) wajib memfilter berdasarkan `branch_id` cabang aktif/terpilih.
   - Validasi input (mis. `exists:...` atau `unique:...`) wajib menyertakan kondisi `branch_id` yang sesuai.
3. **Provisioning Cabang Baru (Duplikat Master Data Terisolasi):**
   - Ketika membuat cabang baru, **seluruh master data operasional & setting cabang (kecuali Produk)** — seperti `PricingTier`, `SaleCategory`, dan master/setting cabang terkait lainnya — wajib **diduplikasi (clone)** sebagai data awal cabang baru tersebut dengan `branch_id` baru yang **terisolasi penuh** (perubahan/hapus di cabang baru tidak memengaruhi cabang asal/lainnya, begitu pula sebaliknya).
   - **Produk dikecualikan** dari duplikasi master ini (tetap mengikuti mekanisme katalog produk / SKU & stok per cabang yang sudah ada).
4. **Cache & State:**
   - Dilarang memakai cache key global untuk data milik cabang (contoh salah: `pos_pricing_tiers`); wajib sertakan suffix cabang (`pos_pricing_tiers_branch_{branch_id}`) dan invalidasi cache hanya untuk cabang terkait.
5. **Verifikasi Otomatis:**
   - Setiap Feature/Unit test untuk fitur baru wajib menyertakan skenario **2 cabang (Cabang A vs Cabang B)** untuk membuktikan perubahan/data di Cabang A tidak memengaruhi atau bocor ke Cabang B, termasuk verifikasi kloning terisolasi saat cabang baru dibuat.

