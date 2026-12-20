---
id: PRD-045-validasi-inline-perubahan-harga-master-pricing-t
task_id: TASK-045
title: Validasi Inline Perubahan Harga Master & Pricing Tier pada Transaksi Pembelian
task_type: improvement
mode: existing
entities:
- PurchaseTransaction
- PurchaseTransactionDetail
- ProductVariant
- ProductBranchPrice
- PricingTier
- ProductTierPrice
fields:
- price
- selling_price
- update_cost_price
- tier_prices
- branch_id
keywords:
- Validasi Inline Perubahan Harga Master & Pricing Tier pada Transaksi Pembelian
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
- surface: 'Action/Service: CreatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductVariant
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - price
  - selling_price
  - update_cost_price
  lines:
  - 16
  - 18
  - 29
  - 33
  - 44
- surface: 'Action/Service: UpdatePurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductVariant
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - price
  - selling_price
  - update_cost_price
  lines:
  - 17
  - 19
  - 21
  - 58
  - 89
- surface: 'Action/Service: PostPurchaseTransaction'
  surface_type: action_service
  path: app/Actions/Procurement/PostPurchaseTransaction.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - price
  - update_cost_price
  lines:
  - 17
  - 18
  - 20
  - 96
  - 99
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 47
  - 51
  - 174
  - 284
  - 381
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  lines:
  - 154
  - 188
  - 204
  - 233
- surface: 'Filament Resource: PurchaseTransactionForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseTransactions/Schemas/PurchaseTransactionForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 290
  - 324
  - 340
  - 369
  - 531
- surface: 'Filament Resource: SalesInvoiceForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesInvoices/Schemas/SalesInvoiceForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  lines:
  - 170
  - 187
  - 194
  - 207
- surface: 'Filament Resource: SalesQuotationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesQuotations/Schemas/SalesQuotationForm.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  lines:
  - 150
  - 167
  - 174
  - 187
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 238
  - 254
  - 597
  - 686
  - 1274
- surface: 'Livewire: PosBarcodePrint'
  surface_type: livewire_component
  path: app/Livewire/PosBarcodePrint.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - price
  lines:
  - 74
  - 155
  - 262
- surface: 'Livewire: PosSalesQuotations'
  surface_type: livewire_component
  path: app/Livewire/PosSalesQuotations.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - price
  lines:
  - 232
  - 538
  - 550
- surface: 'Livewire: WithCartManagement'
  surface_type: livewire_component
  path: app/Livewire/Traits/POS/WithCartManagement.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 21
  - 37
  - 39
  - 128
  - 184
- surface: 'Blade View: filament.pages.reports.purchase-report'
  surface_type: blade_view
  path: resources/views/filament/pages/reports/purchase-report.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PurchaseTransaction
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Filament/Pages/Reports/PurchaseReport.php
- surface: 'Blade View: livewire.pos-sales-quotations'
  surface_type: blade_view
  path: resources/views/livewire/pos-sales-quotations.blade.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - price
  via: app/Livewire/PosSalesQuotations.php
- surface: 'Export/Report: ReportHelper'
  surface_type: export_report
  path: app/Helpers/ReportHelper.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - price
  lines:
  - 434
- surface: 'Action/Service: SyncBranchDisplayHpp'
  surface_type: action_service
  path: app/Actions/Inventory/SyncBranchDisplayHpp.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - PricingTier
  - ProductBranchPrice
  - ProductTierPrice
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - price
  lines:
  - 15
  - 25
  - 40
  - 53
  - 72
- surface: 'Action/Service: CreatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/CreatePurchaseOrder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - price
  lines:
  - 73
- surface: 'Action/Service: GetProductPurchasePriceHistory'
  surface_type: action_service
  path: app/Actions/Procurement/GetProductPurchasePriceHistory.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  - PurchaseTransaction
  - PurchaseTransactionDetail
  access_types:
  - READS
  matched_fields:
  - branch_id
  - price
  lines:
  - 46
  - 57
  - 59
  - 191
  - 192
- surface: 'Action/Service: UpdatePurchaseOrder'
  surface_type: action_service
  path: app/Actions/Procurement/UpdatePurchaseOrder.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - price
  lines:
  - 66
- surface: 'Action/Service: CreateProduct'
  surface_type: action_service
  path: app/Actions/Product/CreateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductVariant
  access_types:
  - WRITES
  matched_fields:
  - branch_id
  - price
  lines:
  - 52
  - 85
  - 98
  - 131
  - 174
new_screens: []
updated_at: '2026-12-19T04:32:04.706423+00:00'
---

# Validasi Inline Perubahan Harga Master & Pricing Tier pada Transaksi Pembelian

## 1. Problem & Goal
Sebelumnya input Harga Beli, Harga Jual Dasar, dan modal Pricing Tiers pada item Transaksi Pembelian dikunci (readOnly/disabled) selama toggle 'Update Master?' (update_cost_price) belum aktif, sehingga user tidak bisa langsung mengubah/menyesuaikan harga sebelum mengaktifkan toggle. Perubahan logika baru memungkinkan user tetap bebas mengedit harga (termasuk di modal Pricing Tiers), namun apabila terdeteksi perubahan terhadap harga master cabang aktif (Harga Jual Dasar dan/atau Harga Pricing Tier) sementara toggle 'Update Master?' belum diaktifkan, sistem wajib menampilkan pesan error inline langsung pada baris item tersebut dan memblokir penyimpanan sampai user mengaktifkan toggle 'Update Master?' atau mengembalikan harga ke nilai master.

## 2. User Flow & Actors
1. User membuka form Tambah/Edit Transaksi Pembelian di Backoffice dan memilih produk/varian pada Daftar Barang.
2. Input Harga Beli, Harga Jual Dasar, dan tombol/modal Lihat & Update Pricing Tiers selalu dapat diedit meskipun toggle 'Update Master?' masih nonaktif.
3. User mengubah Harga Jual Dasar atau membuka modal Pricing Tiers lalu mengubah harga satu/beberapa tier dan klik 'Simpan Harga Tier' (perubahan tier disimpan sementara sebagai draft di baris item, belum menimpa master DB).
4. Jika toggle 'Update Master?' masih OFF padahal Harga Jual Dasar dan/atau Harga Pricing Tier berbeda dari master cabang aktif:
   - Muncul pesan error inline langsung di baris item terkait (contoh: 'Harga jual dasar berubah, aktifkan Update Master?' / 'Harga Pricing Tier berubah, aktifkan Update Master?').
   - Tombol simpan Transaksi Pembelian gagal validasi selama masih ada item dengan perubahan harga yang belum mengaktifkan 'Update Master?'.
5. User mengaktifkan toggle 'Update Master?' pada baris item tersebut -> error inline langsung hilang.
6. Saat Transaksi Pembelian disimpan (Create/Update), seluruh perubahan master (harga beli/cost, harga jual dasar, dan draft harga Pricing Tiers) diterapkan secara atomik ke cabang transaksi terkait.

## 3. Data / Entity & Business Rules
- Seluruh perbandingan harga master wajib ter-scope ke branch_id Transaksi Pembelian: costPriceForBranch(branch_id), priceForBranch(branch_id), dan priceForTier(tier_id, branch_id).
- Perubahan pada SALAH SATU dari Harga Beli (price), Harga Jual Dasar (selling_price), atau Harga Pricing Tier (pending_tier_prices) terhadap harga master cabang aktif wajib memicu error inline per baris item & memblokir penyimpanan selama toggle Update Master? (update_cost_price) masih OFF.
- Perubahan harga tier di modal 'view_pricing_tiers' disimpan di state baris item (pending_tier_prices) terlebih dahulu agar tidak menulis parsial ke database sebelum transaksi disimpan dan sebelum toggle 'Update Master?' aktif.
- Saat CreatePurchaseTransaction / UpdatePurchaseTransaction dijalankan dengan update_cost_price = true, perubahan harga tier pada pending_tier_prices ikut dieksekusi via Action UpdateProductVariantTierPrices di dalam DB::transaction().
- Pricing Tier dengan censor_prices = true tetap disembunyikan dari modal dan dikecualikan dari deteksi perubahan serta penyimpanan.
- Validasi berlaku di sisi UI (inline real-time pada baris item) maupun validasi form/server sebelum penyimpanan agar tidak bisa dibypass.
- Isolasi multi-cabang ketat: perubahan harga master & tier pada Cabang A tidak boleh memengaruhi Cabang B.

## 4. Affected Pages / Impact Map


## 5. Edge Cases
- User mengubah Harga Beli, Harga Jual Dasar, atau Harga Tier lalu mengembalikannya persis ke harga master cabang -> status berubah kembali false dan error inline hilang otomatis.
- User mengubah Harga Beli saja tanpa mengubah Harga Jual Dasar / Tier -> tetap memicu error inline dan mewajibkan toggle Update Master? diaktifkan (terkonfirmasi oleh user).
- Item baru dari rujukan PO (po_id): jika harga PO berbeda dari master, tetap mengikuti aturan auto-flag update_cost_price atau menampilkan inline error bila user mematikan toggle.
- Transaksi berstatus Posted yang diedit ulang (jika punya izin edit_posted): perbandingan tetap mengacu pada master cabang aktif.
- Varian belum dipilih (product_variant_id kosong): tidak memicu error inline.
- Modal Pricing Tiers tetap memakai overlayParentActions() agar modal induk Transaksi Pembelian tidak berkedip/tertutup.

## 6. Acceptance Criteria & Test Plan
- [ ] Input Harga Beli, Harga Jual Dasar, dan form harga di modal Pricing Tiers selalu editable walau toggle 'Update Master?' belum aktif
- [ ] Perubahan harga di modal Pricing Tiers disimpan ke state baris item (draft) dan hanya menulis ke master DB saat transaksi disimpan dengan 'Update Master?' aktif
- [ ] Error inline tampil jelas di baris item saat Harga Jual Dasar berubah tetapi 'Update Master?' belum aktif
- [ ] Error inline tampil jelas di baris item saat minimal 1 Harga Pricing Tier berubah tetapi 'Update Master?' belum aktif
- [ ] Form Transaksi Pembelian memblokir submit (validasi gagal) selama masih ada item dengan perubahan harga yang belum mengaktifkan 'Update Master?'
- [ ] Ketika toggle 'Update Master?' diaktifkan (atau harga dikembalikan ke nilai master), error inline hilang dan transaksi dapat disimpan serta memperbarui harga master & tier cabang terkait
- [ ] Feature test mencakup skenario 2 cabang (isolasi cabang), validasi error inline/submit ditolak saat toggle OFF, serta sukses update master & tier saat toggle ON
- [ ] [Guardrail GR-AUTO-BRANCH-PRICING] Harga Jual, Harga Beli & HPP Produk Wajib Per Cabang: Dilarang membaca/menulis harga utama langsung dari kolom global product_variants (price/cost_price/hpp) untuk shared SKU. Wajib gunakan ProductVariant::getBranchPricing($branchId), priceForBranch($branchId), costPriceForBranch($branchId), dan hppForBranch($branchId).
- [ ] [Guardrail GR-AUTO-MULTI-BRANCH] Isolasi Ketat Multi-Cabang (Query, Dropdown, Setting & Cache): Setiap query daftar, dropdown pilihan produk/kategori/tier (termasuk PO, Pembelian, Transfer, & POS), validasi unique/exists, cache key, dan provisioning cabang baru wajib ter-scope ke branch_id cabang aktif/terpilih. Wajib sertakan test 2 cabang (Cabang A vs Cabang B).
- [ ] [Guardrail GR-ACCOUNTING-COA-DYNAMIC] Resolusi Akun COA Dinamis (Tanpa Hardcode Nama/ID Akun) & Jurnal Terisolasi Cabang: Dilarang keras lookup akun COA berdasarkan nama string mentah (Account::where('name', ...)) atau hardcode account_id angka. Wajib resolve akun per branch_id berurutan via: (1) FK/setting entitas (Branch/PaymentMethod/Product/Supplier/EnsureBranchCoaAccounts), (2) AccountHelper::findByCode($code, $branchId), atau (3) classification/account_subtype dengan is_header=false. Setiap jurnal wajib balanced (debit == credit), ter-scope branch_id, dan menghormati MonthlyClosing.

## 7. How to Reproduce / Verify


## 8. Execution / Implementation Steps
- [ ] Update PurchaseTransactionForm.php: buka readOnly/disabled pada price, selling_price, dan modal view_pricing_tiers; simpan perubahan tier ke state item (pending_tier_prices)
- [ ] Tambahkan deteksi perubahan harga (selling_price & pending_tier_prices vs master cabang) beserta tampilan error inline di baris item + validasi submit Filament
- [ ] Update CreatePurchaseTransaction & UpdatePurchaseTransaction Action untuk ikut mengeksekusi UpdateProductVariantTierPrices saat update_cost_price = true dan pending_tier_prices tersedia (dalam DB::transaction)
- [ ] Update/tambahkan Feature Test (termasuk isolasi 2 cabang) dan verifikasi seluruh test terkait lulus
