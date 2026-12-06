---
id: PRD-010-bukti-foto-kamera-langsung-blokir-galeri-timesta
task_id: TASK-010
title: Bukti Foto Kamera Langsung (Blokir Galeri) & Timestamp pada Penyelesaian Tugas
  Karyawan
mode: existing
entities:
- EmployeeTask
- Employee
- Branch
fields:
- status
- completion_photo_path
- completed_at
- branch_id
keywords:
- Bukti Foto Kamera Langsung (Blokir Galeri) & Timestamp pada Penyelesaian Tugas Karyawan
affected_pages:
- surface: 'Filament Page: MonthlyClosingPage'
  surface_type: filament_page
  path: app/Filament/Pages/Accounting/MonthlyClosingPage.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - JournalEntry
  - MonthlyClosing
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 173
  - 188
  - 189
  - 205
  - 250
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
  - status
  lines:
  - 92
  - 97
  - 127
  - 159
  - 164
- surface: 'Filament Page: BalanceSheet'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/BalanceSheet.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 165
  - 174
  - 181
- surface: 'Filament Page: GeneralLedger'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/GeneralLedger.php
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
  lines:
  - 115
- surface: 'Filament Page: IncomeStatement'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/IncomeStatement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - JournalEntry
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 169
  - 179
  - 186
- surface: 'Filament Page: JournalReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/JournalReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 105
  - 125
- surface: 'Filament Page: PurchaseReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 147
- surface: 'Filament Page: PurchaseReturnReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/PurchaseReturnReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - PurchaseReturn
  - Supplier
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 31
  - 64
  - 93
  - 164
  - 170
- surface: 'Filament Page: StockOpnameReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockOpnameReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - StockOpname
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 62
  - 158
- surface: 'Filament Page: SupplierPaymentReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/SupplierPaymentReport.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  - SupplierPayment
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  lines:
  - 64
  - 144
- surface: 'Filament Page: StockOpnameReview'
  surface_type: filament_page
  path: app/Filament/Pages/StockOpnameReview.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - StockOpnameAssignment
  - StockOpnamePeriod
  access_types:
  - READS
  matched_fields:
  - branch_id
  - status
  lines:
  - 49
  - 51
  - 52
  - 53
  - 172
- surface: 'Filament Resource: AccountResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/AccountResource.php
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
  lines:
  - 22
- surface: 'Filament Resource: AccountForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Schemas/AccountForm.php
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
  lines:
  - 67
- surface: 'Filament Resource: AccountsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Accounts/Tables/AccountsTable.php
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
  lines:
  - 37
  - 71
  - 106
- surface: 'Filament Resource: AssetDisposalResource'
  surface_type: filament_resource
  path: app/Filament/Resources/AssetDisposals/AssetDisposalResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Account
  - Asset
  - AssetDisposal
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 33
  - 49
  - 84
  - 95
  - 105
- surface: 'Filament Resource: AssetResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Assets/AssetResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Asset
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - name
  - status
  lines:
  - 28
  - 78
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
  - status
  lines:
  - 27
- surface: 'Filament Resource: CashTransactionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CashTransactions/CashTransactionResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CashTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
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
  - status
  lines:
  - 137
- surface: 'Filament Resource: CommissionSchemeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CommissionSchemes/CommissionSchemeResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
new_screens: []
updated_at: '2026-12-05T12:29:05.491031+00:00'
---

# Bukti Foto Kamera Langsung (Blokir Galeri) & Timestamp pada Penyelesaian Tugas Karyawan

## 1. Problem & Goal
Saat ini pada modul **Tugas Karyawan** (`PosEmployeeTasks`), karyawan dapat langsung mengubah status tugas menjadi **Selesai** tanpa melampirkan bukti visual yang terverifikasi. Jika hanya menggunakan upload file biasa, karyawan masih bisa mengunggah foto lama dari galeri tanpa bukti waktu nyata.

**Tujuan:** Mewajibkan pengambilan **foto bukti langsung melalui kamera** (memblokir akses galeri dengan WebRTC live capture) lengkap dengan **watermark timestamp** permanen setiap kali karyawan menandai tugas sebagai selesai.

## 2. User Flow & Actors
1. **Karyawan** membuka menu **Tugas Karyawan** (`PosEmployeeTasks`) dan menekan tombol **Selesai** pada salah satu tugas aktifnya.
2. Sistem membuka **Modal Kamera Langsung** (tanpa opsi pilih file/galeri) dengan kamera belakang aktif secara default (tersedia tombol ganti ke kamera depan).
3. Karyawan mengarahkan kamera ke hasil pekerjaan dan menekan tombol **Ambil Foto**:
   - Sistem menangkap frame dari kamera dan langsung membubuhkan **watermark timestamp** (`tanggal & jam`, nama karyawan, nama cabang) di bagian bawah foto.
   - Karyawan melihat preview foto; bisa klik **Ambil Ulang** atau **Kirim & Selesaikan Tugas**.
4. Sistem memvalidasi foto di server (`CompleteEmployeeTask`), menyimpan file bukti + `completed_at` waktu server, dan mengubah status tugas menjadi **`completed`**.
5. **Owner / Manager** dapat mengklik foto bukti pada daftar tugas untuk memverifikasi hasil pekerjaan beserta timestamp-nya.

## 3. Data / Entity & Business Rules
1. **Skema `employee_tasks`:**
   - Tambahkan `completion_photo_path` (`string(255) nullable`), `completed_at` (`timestamp nullable`), dan `branch_id` (`foreignId` nullable FK ke `branches`, backfill dari `employees.branch_id` agar terisolasi per cabang sesuai `branch-isolation.md`).
2. **Mekanisme Blokir Galeri (Live WebRTC Only):**
   - Dilarang memakai `<input type="file" capture>` karena browser mobile/desktop tetap memberi celah memilih file dari galeri.
   - Wajib menggunakan `navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })` → render ke `<video>` → capture ke `<canvas>` (resolusi optimal mis. max lebar `1280px`, kompresi JPEG quality `0.8` agar hemat storage).
3. **Watermark Timestamp:**
   - Sebelum mengonversi `<canvas>` ke data URL JPEG, gambar bar gelap semi-transparan di bagian bawah foto lalu render teks putih kontras:
     - Baris 1: `DD/MM/YYYY HH:mm:ss WIB` (waktu real-time)
     - Baris 2: `<Nama Karyawan> • <Nama Cabang>`
   - Di server (`CompleteEmployeeTask`), validasi payload adalah image base64 valid (maks 5MB, MIME `image/jpeg` / `image/webp` / `image/png`) dan simpan `completed_at = now()` (waktu server yang tidak bisa dimanipulasi jam HP user) + opsional stamp ulang server-side bila GD/Imagick tersedia.
4. **Isolasi Cabang & Akses:**
   - Daftar tugas, penyelesaian tugas, dan preview foto bukti ter-scope ke `branch_id` aktif. Hanya karyawan yang ditugaskan (atau role berizin) yang bisa menyelesaikan tugasnya.

## 4. Affected Pages / Impact Map
- **Schema, Model & Action:**
  - `app/Models/EmployeeTask.php` (tambah `completion_photo_path`, `completed_at`, `branch_id` + relasi `branch()`)
  - `app/Actions/Employee/CompleteEmployeeTask.php` (baru — validasi base64/image foto kamera, simpan file ke storage, update `status = completed`, `completion_photo_path`, `completed_at` dalam `DB::transaction`)
- **UI Front Office (Live Camera + Timestamp):**
  - `app/Livewire/PosEmployeeTasks.php` + view Blade (modal kamera WebRTC tanpa file picker, tombol switch kamera depan/belakang, preview hasil jepret + tombol "Foto Ulang" / "Kirim & Selesaikan", serta viewer foto bukti untuk Owner/Manager)
  - Referensi pola kamera eksisting: `resources/views/livewire/pos-attendances/components/clock-modal.blade.php`

## 5. Edge Cases
- **Izin kamera ditolak / perangkat tanpa kamera / akses non-HTTPS:** Tampilkan pesan error yang jelas meminta izin kamera (dan catatan bahwa kamera membutuhkan HTTPS di production); **jangan** sediakan tombol fallback upload dari galeri agar aturan anti-galeri tetap ketat.
- **Stream kamera harus dimatikan saat modal ditutup:** Pastikan `mediaStream.getTracks().forEach(t => t.stop())` selalu dipanggil saat modal ditutup, batal, atau selesai agar lampu kamera tidak menyala terus.
- **Jam perangkat HP user dimajukan/dimundurkan:** Selain timestamp visual di foto, `completed_at` wajib diambil dari waktu server (`now()`) dan ditampilkan di detail tugas agar owner bisa membandingkan bila ada manipulasi jam perangkat.
- **Foto ulang sebelum submit:** Karyawan bisa klik "Ambil Ulang" jika foto buram sebelum menekan "Selesaikan Tugas".
- **Tugas lama yang sudah `completed` sebelum fitur ini:** Tetap tampil normal (menampilkan badge "Tanpa foto bukti" / `-`) tanpa error null.

## 6. Acceptance Criteria & Test Plan
- [ ] Migrasi menambahkan kolom `completion_photo_path` (nullable string) dan `completed_at` (nullable timestamp) — serta `branch_id` bila belum ter-scope — pada tabel `employee_tasks` (dengan backfill aman dari `employee.branch_id`).
- [ ] Saat karyawan menekan tombol **Selesai / Tandai Selesai** pada `PosEmployeeTasks`, tugas **tidak langsung selesai**, melainkan membuka modal **Ambil Foto Bukti Kamera Langsung** berbasis WebRTC (`navigator.mediaDevices.getUserMedia` + `<video>` + `<canvas>`, mengikuti pola `pos-attendances/components/clock-modal.blade.php`).
- [ ] **Blokir Galeri:** Modal tidak menyediakan `<input type="file">` / file picker galeri sama sekali; foto hanya dapat diambil langsung dari stream kamera (default kamera belakang `facingMode: 'environment'` dengan tombol switch kamera depan/belakang).
- [ ] **Watermark Timestamp Permanen:** Saat tombol jepret ditekan, gambar yang ditangkap otomatis diberi watermark timestamp permanen di pojok bawah foto berisi **tanggal & jam WIB (`dd/mm/yyyy HH:mm:ss`), nama karyawan, nama cabang, dan judul tugas** (dan dicatat juga `completed_at = now()` di server).
- [ ] Validasi server-side melalui Action class (`App\Actions\Employee\CompleteEmployeeTask`): menolak perubahan status tugas ke `completed` apabila payload foto kamera kosong/tidak valid, menyimpan gambar terkompresi (JPEG/WebP) ke storage ter-scope cabang (`employee-tasks/branch_{id}/...`), serta mencatat `completed_at`.
- [ ] Owner / Manager dapat melihat **thumbnail & modal preview foto bukti** beserta timestamp penyelesaian pada daftar/detail tugas karyawan (`PosEmployeeTasks` & halaman Backoffice bila ada), terisolasi per cabang (`branch_id`).
- [ ] Feature & Unit test lulus untuk penolakan selesai tanpa foto, penyimpanan foto & `completed_at` via `CompleteEmployeeTask`, serta isolasi data tugas antar 2 cabang.
