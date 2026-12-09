---
id: PRD-012-informasi-pengumuman-global-di-tugas-karyawan-ta
task_id: TASK-012
title: Informasi Global di Tugas Karyawan, Tab Tugas & Informasi, & Fix Bug Kamera
  Notifikasi
mode: existing
entities:
- EmployeeTask
- Employee
- User
- Branch
fields:
- type
- employee_id
- branch_id
- title
- description
keywords:
- Informasi & Pengumuman Global di Tugas Karyawan + Tab Notifikasi Tugas & Informasi
affected_pages:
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
  - employee_id
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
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
  - employee_id
  lines:
  - 27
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
  - type
  lines:
  - 136
- surface: 'Filament Resource: EmployeeCashAdvanceResource'
  surface_type: filament_resource
  path: app/Filament/Resources/EmployeeCashAdvances/EmployeeCashAdvanceResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - EmployeeCashAdvance
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 29
- surface: 'Filament Page: ListEmployeeCashAdvances'
  surface_type: filament_page
  path: app/Filament/Resources/EmployeeCashAdvances/Pages/ListEmployeeCashAdvances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - employee_id
  lines:
  - 27
- surface: 'Filament Resource: KpiTemplateResource'
  surface_type: filament_resource
  path: app/Filament/Resources/KpiTemplates/KpiTemplateResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - KpiTemplate
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - employee_id
  lines:
  - 26
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - description
  - type
  lines:
  - 73
  - 104
  - 108
  - 648
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - description
  - type
  lines:
  - 184
  - 199
- surface: 'Filament Page: ListStockMovements'
  surface_type: filament_page
  path: app/Filament/Resources/StockMovements/Pages/ListStockMovements.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockMovement
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - type
  lines:
  - 32
  - 125
  - 131
  - 140
- surface: 'Filament Resource: StockMovementsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/StockMovements/Tables/StockMovementsTable.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - type
  lines:
  - 107
- surface: 'Livewire: EmployeeDayOffCalendar'
  surface_type: livewire_component
  path: app/Livewire/EmployeeDayOffCalendar.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - EmployeeDayOff
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 110
  - 123
  - 133
  - 163
  - 184
- surface: 'Livewire: FrontOfficeDashboard'
  surface_type: livewire_component
  path: app/Livewire/FrontOfficeDashboard.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - Employee
  - EmployeeAttendance
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 49
  - 79
  - 87
  - 91
  - 96
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  access_types:
  - READS
  matched_fields:
  - type
  lines:
  - 480
  - 526
- surface: 'Livewire: POSDailyCash'
  surface_type: livewire_component
  path: app/Livewire/POSDailyCash.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  access_types:
  - READS
  matched_fields:
  - branch_id
  - type
  lines:
  - 531
  - 572
  - 670
  - 688
  - 728
- surface: 'Livewire: PosAttendanceViolations'
  surface_type: livewire_component
  path: app/Livewire/PosAttendanceViolations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceViolationLog
  - Employee
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 179
  - 195
  - 215
  - 238
  - 263
- surface: 'Livewire: PosAttendances'
  surface_type: livewire_component
  path: app/Livewire/PosAttendances.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - AttendanceBackdateRequest
  - Employee
  - EmployeeAttendance
  access_types:
  - READS
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 236
  - 322
  - 359
  - 385
  - 389
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  - type
  lines:
  - 91
  - 101
  - 149
  - 158
- surface: 'Livewire: PosCommissions'
  surface_type: livewire_component
  path: app/Livewire/PosCommissions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionGroupMember
  - CommissionScheme
  - Employee
  - Product
  - SalesCommissionLog
  - commission_scheme_employee
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  - type
  lines:
  - 91
  - 157
  - 207
  - 230
  - 255
- surface: 'Livewire: PosEmployeeTasks'
  surface_type: livewire_component
  path: app/Livewire/PosEmployeeTasks.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - EmployeeTask
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - description
  - employee_id
  - title
  lines:
  - 104
  - 106
  - 164
  - 182
  - 184
- surface: 'Livewire: PosKpiPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosKpiPerformance.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Employee
  - KpiEvaluation
  - KpiTemplate
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - employee_id
  lines:
  - 84
  - 113
  - 179
  - 230
  - 231
new_screens: []
updated_at: '2026-12-08T01:45:32.819460+00:00'
---

# Informasi Global di Tugas Karyawan, Tab Tugas & Informasi, & Fix Bug Kamera Notifikasi

## 1. Problem & Goal
1) Memungkinkan Owner atau pengguna berhak (`fo.employee_tasks.create`) membuat Informasi / Pengumuman global di Tugas Karyawan FO tanpa memilih karyawan, mengirimkannya ke notifikasi karyawan, dan mengubah tab notifikasi **Tugas** menjadi **Tugas & Informasi**.
2) Memperbaiki bug pada fitur kamera penyelesaian tugas: modal kamera tertutup oleh Notification Drawer (`z-[100]` + auto-open saat ada unread), notifikasi langsung dianggap terbaca sebelum foto diambil, serta memperketat validasi kamera agar tugas tidak pernah bisa selesai tanpa foto bukti valid.

## 2. User Flow & Actors
1. Owner/Admin membuka halaman Tugas Karyawan FO -> klik tombol **Buat Tugas / Informasi**.
2. Di modal, pilih tipe **Informasi / Pengumuman** (dropdown pilih karyawan otomatis disembunyikan), isi Judul & Isi Informasi, lalu klik Simpan.
3. Sistem menyimpan record pengumuman (`type = 'announcement'`, `employee_id = null`) dan mengirim notifikasi database ke seluruh user aktif di cabang tersebut.
4. Karyawan melihat badge notifikasi bertambah -> membuka Notification Drawer -> melihat tab **Tugas & Informasi** -> membaca pengumuman dengan badge **Informasi** dan klik **Tandai Dibaca**.
5. Di tabel Tugas Karyawan FO, baris pengumuman tampil dengan label **Semua Karyawan** dan badge **Informasi** (bisa diedit/dihapus oleh yang berhak).

## 3. Data / Entity & Business Rules
- Migrasi tabel `employee_tasks`: tambah kolom `type` (string/enum: `task` | `announcement`, default `task`) dengan index `(branch_id, type)` dan ubah `employee_id` menjadi `nullable` (zero data loss untuk data tugas lama).
- Semua logika pembuatan & dispatch notifikasi diisolasi ke Action Class `app/Actions/Employee/CreateEmployeeTask.php` (dan `UpdateEmployeeTask.php`) dalam `DB::transaction()`.
- Isolasi Multi-Cabang: setiap pengumuman tetap ter-scope ke `branch_id` cabang aktif agar tidak bocor ke cabang lain (kecuali disepakati opsi lintas semua cabang untuk Owner).
- Payload database notification untuk pengumuman memakai `type: 'informasi'`, `title`, `message`, `task_id`, `branch_id`, `is_announcement: true`.

## 4. Affected Pages / Impact Map
Halaman FO Tugas Karyawan (`PosEmployeeTasks` & `pos-employee-tasks.blade.php`), Drawer Notifikasi (`PosNotificationDrawer` & `pos-notification-drawer.blade.php`), Model `EmployeeTask`, Notifikasi `NewEmployeeTaskNotification`, dan Action baru di `app/Actions/Employee/`.

## 5. Edge Cases
- Karyawan tanpa akun `User` (`user_id` null) di-skip aman saat dispatch notifikasi.
- User tanpa `fo.employee_tasks.create` tetap ditolak (403).
- Klik notifikasi Informasi di drawer tidak boleh memicu `completeTask()` atau membuka modal kamera.
- Edit record bertipe `announcement` tidak memaksa validasi `employee_ids`.
- Pengumuman di Cabang A tidak bocor ke tabel maupun drawer notifikasi user Cabang B.
- Saat user klik "Selesai" di Notification Drawer lalu batal/menutup modal kamera sebelum ambil foto, status tugas tetap `pending`/`rejected` dan notifikasi tugas tetap unread.
- Saat masih ada notifikasi unread lain dan user membuka `/pos/employee-tasks?complete_task=X`, Notification Drawer tidak boleh terbuka menutupi modal kamera.

## 6. Acceptance Criteria & Test Plan
- [ ] Owner / user dengan izin `fo.employee_tasks.create` dapat memilih tipe **Tugas Karyawan** atau **Informasi / Pengumuman** di modal pembuatan pada halaman Tugas Karyawan FO.
- [ ] Jika memilih **Informasi / Pengumuman**, field pilih karyawan disembunyikan/tidak wajib diisi dan record tersimpan dengan `type = 'announcement'` & `employee_id = null`.
- [ ] Notifikasi pengumuman otomatis terkirim ke seluruh user/karyawan aktif di cabang aktif (terisolasi per `branch_id`).
- [ ] Tab notifikasi pada `PosNotificationDrawer` berubah dari **Tugas** menjadi **Tugas & Informasi**, dengan pembedaan visual (badge/ikon) antara Tugas dan Informasi.
- [ ] Item notifikasi bertipe Informasi menampilkan aksi **Tandai Dibaca** (bukan tombol Selesai / kamera bukti tugas).
- [ ] Modal kamera penyelesaian tugas tidak lagi tertutup oleh Notification Drawer (drawer tidak auto-open saat `?complete_task=` aktif, event `close-notifications` otomatis menutup drawer saat modal kamera dibuka, dan z-index aman).
- [ ] Notifikasi tugas TIDAK langsung di-markAsRead saat tombol Selesai di drawer diklik — baru di-markAsRead setelah foto bukti kamera benar-benar diambil & berhasil disimpan oleh `CompleteEmployeeTask`.
- [ ] Validasi foto kamera diperketat di klien (`video.readyState >= 2 && video.videoWidth > 0`, cegah submit tanpa `snapshotDataUrl`) dan di server (`CompleteEmployeeTask` menolak payload kosong/non-gambar dan menolak tipe `announcement`).
- [ ] Feature test 2 cabang (Cabang A vs Cabang B), RBAC, dan validasi kamera + notifikasi lulus 100%.
