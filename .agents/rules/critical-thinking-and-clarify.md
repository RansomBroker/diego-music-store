---
trigger: always_on
description: Critical Clarification Gate — prevent tunnel vision by checking 5 ripple-effect dimensions and asking before coding when requirements or cross-feature impacts are ambiguous
---

# Critical Thinking, Ripple-Effect & Clarify First

## Kapan Langsung Eksekusi vs Wajib Bertanya
- **Quick Fix / Typo / Styling / Bug eksplisit** (1–2 file, aturan bisnis sudah 100% jelas, tidak mengubah kontrak data/perhitungan):
  - Langsung perbaiki tanpa bertanya berlebihan.
- **Fitur Baru / Perubahan Logika Bisnis / Perhitungan / Migrasi / Otorisasi / Lintas Modul:**
  - **WAJIB** jalankan *Critical Clarification Gate* **sebelum** mulai menulis/mengubah kode.

## 5 Dimensi Ripple Effect (Anti Tunnel Vision)
Saat memahami task, jangan berhenti di satu file/halaman utama. Periksa:
1. **Alur Saudara (*Sibling Flows*):** Jika mengubah *Create/Tambah*, apakah *Edit/Update*, *Delete/Void*, *Hold/Draft*, *Retur*, atau *Import/Bulk* harus ikut konsisten?
2. **Laporan, Export & Dokumen Cetak:** Apakah tabel rekap, filter laporan, Excel, struk, kwitansi, atau PDF ikut terdampak?
3. **Efek Samping Finansial / Stok / Akuntansi:** Bagaimana dampaknya ke stok, HPP, komisi, kas harian, saldo, piutang, atau jurnal akuntansi?
4. **Data Eksisting (*Backward Compatibility*):** Bagaimana perlakuan data/transaksi lama sebelum perubahan ini dirilis (dibiarkan, fallback default, atau migrasi backfill)?
5. **Otorisasi, Audit & Isolasi:** Role/permission/OTP siapa yang berhak, apakah perlu audit log, dan apakah isolasi cabang/tenant tetap aman?

## Aturan Wajib Bertanya Saat Ragu
- **Dilarang menebak diam-diam** aturan bisnis yang ambigu atau memutuskan sendiri mengabaikan fitur saudara yang terdampak.
- Wajib baca dan tindak lanjuti **`critical_review_prompts`** dari hasil `analyze_data_page_impact` Sky CGC (jika ada).
- Sebelum implementasi, ajukan **2–5 pertanyaan singkat dan tajam** yang mencakup celah/blind spot di atas, masing-masing disertai **opsi + rekomendasi AI**, lalu tunggu konfirmasi user.
