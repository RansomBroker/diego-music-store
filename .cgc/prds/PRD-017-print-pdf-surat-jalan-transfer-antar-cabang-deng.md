---
id: PRD-017-print-pdf-surat-jalan-transfer-antar-cabang-deng
task_id: TASK-017
title: Print PDF Surat Jalan Transfer Antar Cabang dengan Konfirmasi 4 TTD (Manager,
  Gudang, Supir, Penerima)
mode: existing
entities:
- StockTransfer
- StockTransferItem
- Branch
- ReceiptSetting
fields:
- sj_manager_name
- sj_warehouse_name
- sj_driver_name
- sj_receiver_name
- manager_id
keywords:
- Print PDF Surat Jalan Transfer Antar Cabang dengan Konfirmasi 4 TTD (Manager, Gudang,
  Supir, Penerima)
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
- surface: 'Contract (Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting): ReceiptSetting'
  surface_type: domain_contract
  path: app/Models/ReceiptSetting.php
  stack: guardrail
  confidence: high
  match_level: domain_contract
  matched_entities: []
  access_types:
  - CONTRACT_REQUIRED
  pinned: true
  via: GR-AUTO-PRINT-TEMPLATE
- surface: 'Filament Resource: BranchForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Branches/Schemas/BranchForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - manager_id
  lines:
  - 22
  - 125
  - 210
  - 214
  - 250
- surface: 'Livewire: PosBranches'
  surface_type: livewire_component
  path: app/Livewire/PosBranches.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - manager_id
  lines:
  - 104
  - 172
  - 198
  - 219
- surface: 'Action/Service: CreateBranch'
  surface_type: action_service
  path: app/Actions/Branch/CreateBranch.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  - WRITES
  matched_fields:
  - manager_id
  lines:
  - 3
  - 16
  - 17
  - 23
  - 25
- surface: 'Action/Service: UpdateBranch'
  surface_type: action_service
  path: app/Actions/Branch/UpdateBranch.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Branch
  access_types:
  - READS
  matched_fields:
  - manager_id
  lines:
  - 3
  - 11
  - 13
  - 15
  - 17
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
- surface: 'Filament Resource: ReceiptSettingResource'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/ReceiptSettingResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  lines:
  - 22
- surface: 'Filament Resource: ReceiptSettingForm'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Schemas/ReceiptSettingForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - name
  - paper_width
  - show_cashier
  lines:
  - 23
  - 25
  - 30
  - 158
  - 190
- surface: 'Filament Resource: ReceiptSettingsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/ReceiptSettings/Tables/ReceiptSettingsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch.name
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - paper_width
  - show_logo
  - show_tax_details
  lines:
  - 72
  - 73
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
  - StockTransfer
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - approved_at
  - branch_id
  - branch_product_name
  - branch_sku
  - cancelled_at
  - completed_at
  - description
  - from_branch_id
  lines:
  - 56
  - 75
  - 167
  - 364
  - 368
- surface: 'Filament Page: CreateStockTransfer'
  surface_type: filament_page
  path: app/Filament/Resources/StockTransferResource/Pages/CreateStockTransfer.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - qty
  - total_cost
  - total_qty
  lines:
  - 16
- surface: 'Filament Page: ListStockTransfers'
  surface_type: filament_page
  path: app/Filament/Resources/StockTransferResource/Pages/ListStockTransfers.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - qty
  - total_cost
  - total_qty
  lines:
  - 23
  - 30
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  - stock
  lines:
  - 101
  - 158
- surface: 'Livewire: PosNotificationDrawer'
  surface_type: livewire_component
  path: app/Livewire/PosNotificationDrawer.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - StockTransfer
  access_types:
  - READS
  matched_fields:
  - status
  - to_branch_id
  - transfer_number
  lines:
  - 56
  - 83
- surface: 'Livewire: PosReceiptSettings'
  surface_type: livewire_component
  path: app/Livewire/PosReceiptSettings.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ReceiptSetting
  access_types:
  - READS
  matched_fields:
  - branch_id
  - category_settings
  - footer_text
  - header_text
  - invoice_footer_notes
  - paper_width
  - show_cashier
  - show_customer
  lines:
  - 43
  - 61
  - 73
  - 89
  - 105
- surface: 'Livewire: StockOpnameTasks'
  surface_type: livewire_component
  path: app/Livewire/StockOpnameTasks.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_id
  - hpp
  - product_variant_id
  - stock
  lines:
  - 151
new_screens: []
updated_at: '2026-12-08T02:00:30.826714+00:00'
---

# Print PDF Surat Jalan Transfer Antar Cabang dengan Konfirmasi 4 TTD (Manager, Gudang, Supir, Penerima)

## 1. Problem & Goal
Menambahkan aksi **Print PDF Surat Jalan** pada fitur Transfer Antar Cabang dengan modal konfirmasi 4 pihak penandatangan (**Manager Toko**, **Bag. Gudang**, **Supir**, **Penerima**) yang mendukung auto-fill (Manager sesuai toko pengirim & Penerima sesuai cabang penerima) namun tetap dapat diedit sebelum dicetak.

## 2. User Flow & Actors
1. User membuka Backoffice -> Transfer Antar Cabang -> klik aksi **Surat Jalan (PDF)** pada baris transfer.
2. Modal konfirmasi muncul dengan 4 field teks: Manager Toko (auto-fill dari manager/toko pengirim), Bag. Gudang (input teks), Supir (input teks), dan Penerima (auto-fill dari cabang penerima).
3. User mengedit nama bila perlu lalu klik **Cetak PDF** -> sistem menyimpan nama penandatangan ke transfer dan membuka/mengunduh PDF Surat Jalan dengan format 4 kolom TTD.

## 3. Data / Entity & Business Rules
- Migrasi `stock_transfers`: tambah 4 kolom nullable (`sj_manager_name`, `sj_warehouse_name`, `sj_driver_name`, `sj_receiver_name`) — zero data loss untuk transfer lama.
- Header/logo/nama toko/alamat PDF mengikuti `ReceiptSetting` milik `from_branch_id` (sesuai guardrail `GR-AUTO-PRINT-TEMPLATE`).
- Logika penyusunan data & DomPDF diisolasi di Action `App\Actions\StockTransfer\GenerateStockTransferDeliveryNotePdf::execute()`.
- Akses route PDF wajib mengecek `PermissionHelper::canAccessBackofficeFeature($user, 'bo.stock_transfers.view')` dan memastikan cabang aktif/allowed mencakup `from_branch_id` atau `to_branch_id`.

## 4. Affected Pages / Impact Map
`app/Filament/Resources/StockTransferResource.php`, Action baru `app/Actions/StockTransfer/GenerateStockTransferDeliveryNotePdf.php`, Controller baru `app/Http/Controllers/BackOffice/StockTransferPdfController.php`, Blade PDF `resources/views/pdfs/stock-transfer-delivery-note.blade.php`, dan migrasi 4 kolom nullable di `stock_transfers`.

## 5. Edge Cases
- `fromBranch->manager` null (belum diset di master Cabang) -> fallback aman ke nama cabang/toko pengirim atau kosong yang bisa diketik user.
- `toBranch->manager` null dan belum ada `received_by` -> fallback ke `$transfer->toBranch->name`.
- User mengosongkan salah satu nama (misal Supir belum diketahui) -> area TTD tetap tercetak rapi dengan garis kosong `( ........................ )`.
- Transfer berstatus `CANCELLED` -> tombol cetak surat jalan disembunyikan.

## 6. Acceptance Criteria & Test Plan
- [ ] Pada tabel & detail Transfer Antar Cabang (`StockTransferResource`), tersedia aksi **Print Surat Jalan (PDF)** yang membuka modal konfirmasi penandatangan sebelum mencetak.
- [ ] Modal konfirmasi memiliki 4 input teks (semua editable):
  1. **Manager Toko**: auto-fill dari `fromBranch->manager->name` (fallback nama cabang/toko pengirim), tetap bisa diedit.
  2. **Bag. Gudang**: input teks editable.
  3. **Supir**: input teks editable.
  4. **Penerima**: auto-fill dari cabang penerima (`receivedBy->name` / `toBranch->manager->name` / `toBranch->name`), tetap bisa diedit.
- [ ] Nama penandatangan yang dikonfirmasi disimpan di `stock_transfers` (`sj_manager_name`, `sj_warehouse_name`, `sj_driver_name`, `sj_receiver_name`) agar saat cetak ulang tetap terisi.
- [ ] PDF Surat Jalan (`GenerateStockTransferDeliveryNotePdf` + `StockTransferPdfController`) menampilkan header/logo/nama toko/alamat sesuai `ReceiptSetting` cabang pengirim, detail nomor transfer, tanggal, cabang asal & tujuan, tabel item (No, SKU cabang pengirim, Nama Barang, Qty, Satuan), catatan, dan blok 4 kolom tanda tangan (**Manager Toko**, **Bag. Gudang**, **Supir**, **Penerima**) dengan nama tercetak di bawah area TTD.
- [ ] Otorisasi & isolasi cabang: hanya user yang punya akses ke `from_branch_id` atau `to_branch_id` (dan permission `bo.stock_transfers.view`) yang dapat mencetak PDF surat jalan.
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi auto-fill, edit custom nama TTD, render PDF 4 kolom TTD, serta blokir 403 akses lintas cabang yang tidak berhak lulus 100%.
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-AUTO-PRINT-TEMPLATE] Template Dokumen Cetak & PDF Wajib Ikut ReceiptSetting: Semua dokumen cetak/PDF (Struk POS, Invoice, Tagihan, Surat Penawaran / Sales Quotation, Kwitansi) wajib membaca konfigurasi header, footer, logo, info bank, dan kategori dari ReceiptSetting per branch_id — dilarang membuat template header/footer hardcode terpisah.
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.
