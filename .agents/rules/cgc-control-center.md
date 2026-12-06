---
trigger: always_on
description: Enforce reading PRD & Data-to-Page Impact Map from CodeGraphContext Control Center before editing
---

# CodeGraphContext Control Center Workflow

## Skala Task (Hemat Token & Proporsional)
- **Perubahan Kecil / Quick Fix** (typo, ganti label/teks, warna/CSS, layout minor, penyesuaian UI/props di 1–2 file yang sudah jelas):
  - **TIDAK perlu** membuat PRD (`create_board_task_prd`) maupun memanggil `analyze_data_page_impact`. Langsung perbaiki file target dan verifikasi ringan.
- **Fitur Baru / Perubahan Logika Bisnis / Migrasi / Model / API / Lintas Layer**:
  1. **Buat, Revisi, atau Baca PRD dulu (WAJIB)**:
     - Jika user berdiskusi fitur/perbaikan baru di chat dan belum ada di board, panggil MCP `create_board_task_prd(project_path, title, entities, fields, sections, auto_detect_impact=True)` agar card Kanban + PRD + daftar halaman terdampak tersimpan di `.cgc/` dan muncul di Control Center.
     - Jika merevisi sebagian section/entity PRD yang sudah ada, gunakan `update_prd_spec(project_path, task_id, sections={...})` (tidak perlu kirim ulang section lain).
     - Jika mengerjakan task yang sudah ada di board, panggil MCP `get_prd_spec(project_path, task_id)` (default `compact=True, include_impact=False` memakai `affected_pages` tersimpan agar hemat token; set `include_impact=True` hanya jika ingin refresh live impact).
  2. **Cek Korelasi Data ↔ Halaman (Hindari Double-Call)**:
     - Jika `get_prd_spec` sudah mengembalikan `affected_pages` yang relevan dan entity/field tidak berubah, **tidak perlu** memanggil `analyze_data_page_impact` lagi.
     - Jika belum ada `affected_pages` atau ada entity/field baru sebelum mengubah model/migrasi/API, panggil `analyze_data_page_impact(project_path, entities=[...], fields=[...], compact=True, limit=10)`.
  3. **Update Progres di Kanban**:
     - Panggil `update_task_status(..., status="in_progress")` saat mulai mengerjakan.
     - Setelah selesai dan lulus test, panggil `submit_task_evidence(...)` berisi file yang diubah, ringkasan test, dan verifikasi tiap halaman terdampak.
