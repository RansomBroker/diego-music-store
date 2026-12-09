---
id: PRD-020-double-konfirmasi-setor-kas-sebelum-tutup-sesi-k
task_id: TASK-020
title: Double Konfirmasi Setor Kas Sebelum Tutup Sesi Kasir & Label Manager Toko di
  Z-Report
mode: existing
entities:
- CashSession
- CashTransaction
- Branch
fields:
- expected_cash
- actual_cash
- status
keywords:
- Double Konfirmasi Setor Kas Sebelum Tutup Sesi Kasir (POSCashSession)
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
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - status
  lines:
  - 93
  - 120
  - 360
  - 369
  - 378
- surface: 'Blade View: pos.z-report'
  surface_type: blade_view
  path: resources/views/pos/z-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  via: app/Http/Controllers/POS/ZReportController.php
- surface: 'Export/Report: ZReportController'
  surface_type: export_report
  path: app/Http/Controllers/POS/ZReportController.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  - status
  lines:
  - 16
  - 77
  - 98
- surface: 'Action/Service: DeleteCashTransaction'
  surface_type: action_service
  path: app/Actions/CashManagement/DeleteCashTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  - status
  lines:
  - 21
  - 40
  - 63
- surface: 'Action/Service: UpdateCashTransaction'
  surface_type: action_service
  path: app/Actions/CashManagement/UpdateCashTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  - status
  lines:
  - 16
  - 25
  - 61
  - 65
  - 115
- surface: 'Action/Service: CloseCashSession'
  surface_type: action_service
  path: app/Actions/CashSession/CloseCashSession.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  - status
  lines:
  - 3
  - 16
  - 18
  - 20
- surface: 'Action/Service: OpenCashSession'
  surface_type: action_service
  path: app/Actions/CashSession/OpenCashSession.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  - WRITES
  matched_fields:
  - expected_cash
  - status
  lines:
  - 3
  - 15
  - 17
  - 45
  - 55
- surface: 'Action/Service: ReopenCashSession'
  surface_type: action_service
  path: app/Actions/CashSession/ReopenCashSession.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - actual_cash
  - expected_cash
  - status
  lines:
  - 3
  - 16
  - 17
  - 19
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
  - hpp
  - product_variant_id
  - stock
  lines:
  - 86
  - 300
- surface: 'Filament Resource: StockOpnameForm'
  surface_type: filament_resource
  path: app/Filament/Resources/StockOpnames/Schemas/StockOpnameForm.php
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
  - product_variant_id
  - stock
  lines:
  - 110
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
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
  - branch_product_name
  - branch_sku
  - product_variant_id
  lines:
  - 167
- surface: 'Livewire: FrontOfficeDashboard'
  surface_type: livewire_component
  path: app/Livewire/FrontOfficeDashboard.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 26
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 119
  - 419
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashSession
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 201
  - 531
  - 572
  - 670
  - 688
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 408
- surface: 'Livewire: SalesQueueWidget'
  surface_type: livewire_component
  path: app/Livewire/Pos/SalesQueueWidget.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - CashSession
  access_types:
  - READS
  matched_fields:
  - status
  lines:
  - 67
new_screens: []
updated_at: '2026-12-08T02:08:19.730183+00:00'
---

# Double Konfirmasi Setor Kas Sebelum Tutup Sesi Kasir & Label Manager Toko di Z-Report

## 1. Problem & Goal
Menambahkan **konfirmasi ulang (double confirmation)** pada tombol **Tutup Sesi Kasir** di `POSCashSession` untuk mengingatkan kasir agar melakukan **Setor Kas** terlebih dahulu sebelum shift kasir benar-benar ditutup, lengkap dengan pintasan langsung ke modal Setor Kas.

## 2. User Flow & Actors
1. Kasir mengisi uang fisik laci & catatan pada halaman Sesi Kasir lalu klik tombol **Tutup Sesi Kasir**.
2. Modal konfirmasi ulang muncul dengan peringatan: *"Apakah Anda sudah melakukan Setor Kas sebelum menutup sesi kasir?"* beserta ringkasan saldo laci, total setor kas sesi ini, uang fisik, dan selisih.
3. Jika belum setor, kasir klik **Setor Kas Dulu** (langsung membuka modal Setor Kas). Jika sudah, kasir klik **Sudah Setor, Lanjut Tutup Sesi** untuk menutup sesi kasir.

## 3. Data / Entity & Business Rules
- Tidak mengubah kontrak `CloseCashSession::execute()`; double confirmation di-handle di layer interaksi `POSCashSession` sebelum mengeksekusi `CloseCashSession`.
- Wajib memakai komponen UI POS existing (`<x-pos.modal>`, `<x-pos.utility.button>`).
- Validasi form uang fisik (`actualCash`) tetap dijalankan sebelum membuka modal konfirmasi ulang agar kasir melihat angka selisih final yang akurat.

## 4. Affected Pages / Impact Map
`app/Livewire/POSCashSession.php`, `resources/views/livewire/pos-cash-session/components/active-session-view.blade.php`, modal konfirmasi baru di `resources/views/livewire/pos-cash-session/components/`, `app/Http/Controllers/POS/ZReportController.php`, dan `resources/views/pos/z-report.blade.php`.

## 5. Edge Cases
- Kasir belum mengisi nominal uang fisik (`actualCash`) -> validasi error langsung muncul tanpa membuka modal konfirmasi ulang.
- Kasir klik **Setor Kas Dulu**, mencatat setor kas, lalu kembali klik **Tutup Sesi Kasir** -> ringkasan total setor kas & saldo teoritis laci pada modal konfirmasi ulang otomatis ter-update.
- Kasir yang tidak punya izin `fo.cash_session.close` tetap ditolak (403).

## 6. Acceptance Criteria & Test Plan
- [ ] Saat kasir menekan tombol **Tutup Sesi Kasir** di `POSCashSession`, sistem tidak langsung menutup sesi melainkan menampilkan **modal konfirmasi ulang (double confirmation)** menggunakan komponen existing `<x-pos.modal>` & `<x-pos.utility.button>`.
- [ ] Modal konfirmasi ulang menampilkan peringatan pengingat apakah kasir sudah melakukan **Setor Kas**, beserta ringkasan saldo teoritis laci, total setor kas pada sesi aktif, uang fisik yang diinput, dan estimasi selisih.
- [ ] Di dalam modal konfirmasi ulang tersedia tombol **Setor Kas Dulu** (menutup modal konfirmasi dan langsung membuka modal Setor Kas) serta tombol **Sudah Setor, Lanjut Tutup Sesi** (mengeksekusi `CloseCashSession`).
- [ ] Pada **Z-Report** (`resources/views/pos/z-report.blade.php` & `ZReportController.php`), seluruh teks hardcode **"Supervisor"** dihapus dan diganti menjadi **"Manager Toko"** (atau menyesuaikan nama role user penutup / `branch->manager` bila ada, dengan fallback `Manager Toko`) serta menampilkan nama penandatangan yang sesuai.
- [ ] Feature test memverifikasi double confirmation tutup kasir, pintasan Setor Kas Dulu, dan output Z-Report tidak lagi mengandung teks `Supervisor` melainkan `Manager Toko` / nama role sesuai lulus 100%.
