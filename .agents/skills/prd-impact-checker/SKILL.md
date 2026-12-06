---
name: prd-impact-checker
description: Verify all data-to-page dependencies for a PRD before editing and attach verification evidence to the Kanban board.
---

# PRD & Cross-Page Impact Checker

1. Panggil `get_prd_spec` untuk task aktif.
2. Panggil `analyze_data_page_impact` untuk semua entity/model/endpoint yang disebut di PRD.
3. Bandingkan daftar halaman dari graph dengan checklist `affected_pages` di PRD. Jika menemukan halaman baru yang terdampak, sebutkan secara eksplisit ke user.
4. Implementasikan perubahan di seluruh halaman/komponen terdampak secara konsisten.
5. Jalankan verifikasi/test dan panggil `submit_task_evidence` dengan daftar halaman yang sudah diverifikasi.
