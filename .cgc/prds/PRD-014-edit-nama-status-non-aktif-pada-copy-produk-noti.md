---
id: PRD-014-edit-nama-status-non-aktif-pada-copy-produk-noti
task_id: TASK-014
title: Copy Produk (Edit Nama & Non-Aktif), Notifikasi 'Produk Tersedia' & Kolom Diskon
  Tabel Produk BO
mode: existing
entities:
- Product
- ProductVariant
- ProductBranchStock
- User
- Branch
fields:
- name
- is_active
- branch_product_name
- discount_value
- discount_type
keywords:
- Edit Nama & Status Non-Aktif pada Copy Produk + Notifikasi 'Produk Tersedia' Saat
  Diaktifkan
affected_pages:
- surface: 'Filament Resource: StockTransferResource'
  surface_type: filament_resource
  path: app/Filament/Resources/StockTransferResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_product_name
  - is_active
  - name
  lines:
  - 129
  - 150
  - 162
  - 167
  - 191
- surface: 'Action/Service: CreateProduct'
  surface_type: action_service
  path: app/Actions/Product/CreateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductBundle
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - branch_product_name
  - child_variant_id
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  lines:
  - 3
  - 26
  - 28
  - 31
  - 32
- surface: 'Action/Service: DuplicateProduct'
  surface_type: action_service
  path: app/Actions/Product/DuplicateProduct.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchStock
  - ProductBundle
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_product_name
  - name
  - parent_variant_id
  lines:
  - 3
  - 20
  - 22
  - 24
  - 46
- surface: 'Action/Service: ImportProducts'
  surface_type: action_service
  path: app/Actions/Product/ImportProducts.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - branch_product_name
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  lines:
  - 3
  - 27
  - 60
  - 265
  - 471
- surface: 'Action/Service: RestoreBranchPricesFromExcel'
  surface_type: action_service
  path: app/Actions/Product/RestoreBranchPricesFromExcel.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchPrice
  - ProductBranchStock
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - branch_product_name
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - price
  - product_variant_id
  lines:
  - 76
  - 210
  - 227
  - 343
  - 344
- surface: 'Action/Service: AnalyzeStockTransferItemSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/AnalyzeStockTransferItemSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - ProductBranchStock
  access_types:
  - READS
  matched_fields:
  - branch_product_name
  lines:
  - 47
  - 58
- surface: 'Action/Service: ResolveStockTransferSkuConflict'
  surface_type: action_service
  path: app/Actions/StockTransfer/ResolveStockTransferSkuConflict.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Product
  - ProductBranchPrice
  - ProductBranchStock
  - ProductVariant
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - branch_product_name
  - cost_price
  - discount_type
  - discount_value
  - hpp
  - is_active
  - name
  lines:
  - 43
  - 54
  - 108
  - 122
  - 134
- surface: 'Filament Page: EndingInventoryReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/EndingInventoryReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 88
- surface: 'Filament Page: StockListReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockListReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 78
- surface: 'Filament Page: StockMovementReport'
  surface_type: filament_page
  path: app/Filament/Pages/Reports/StockMovementReport.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 82
- surface: 'Filament Resource: DeliveryOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/DeliveryOrders/Schemas/DeliveryOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  lines:
  - 88
  - 89
  - 105
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - ProductBranchStock
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_from
  - active_until
  - branch_id
  - dismissal_note
  - focus_number
  - focused_at
  - hpp
  - note
  lines:
  - 44
  - 68
  - 85
  - 86
  - 96
- surface: 'Filament Page: ListFocusProducts'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ListFocusProducts.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - branch_id
  - focus_number
  - name
  - note
  - product_variant_id
  - reason
  - status
  lines:
  - 31
  - 35
  - 40
  - 45
  - 50
- surface: 'Filament Page: ManageRecommendations'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ManageRecommendations.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  - FocusProductRecommendation
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - aging_days
  - current_stock
  - note
  - reason
  - recent_sales_qty
  - score
  - status
  lines:
  - 53
  - 55
  - 85
  - 101
  - 118
- surface: 'Filament Page: ViewFocusProduct'
  surface_type: filament_page
  path: app/Filament/Resources/FocusProductResource/Pages/ViewFocusProduct.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - FocusProduct
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - active_until
  - dismissal_note
  - resolution_note
  - status
  lines:
  - 22
- surface: 'Filament Resource: InventoryMutationForm'
  surface_type: filament_resource
  path: app/Filament/Resources/InventoryMutations/Schemas/InventoryMutationForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - name
  lines:
  - 94
  - 95
  - 111
  - 118
  - 119
- surface: 'Filament Resource: ProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/ProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - ProductVariant
  access_types:
  - READS
  matched_fields:
  - branch_id
  lines:
  - 24
- surface: 'Filament Resource: ProductForm'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Schemas/ProductForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  lines:
  - 51
  - 73
  - 104
  - 108
  - 174
- surface: 'Filament Resource: ProductsTable'
  surface_type: filament_resource
  path: app/Filament/Resources/Products/Tables/ProductsTable.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  lines:
  - 184
  - 199
- surface: 'Filament Resource: PurchaseOrderForm'
  surface_type: filament_resource
  path: app/Filament/Resources/PurchaseOrders/Schemas/PurchaseOrderForm.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Product
  - ProductVariant
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - is_active
  - name
  lines:
  - 278
  - 279
  - 292
  - 297
  - 298
new_screens: []
updated_at: '2026-12-08T01:51:24.486179+00:00'
---

# Copy Produk (Edit Nama & Non-Aktif), Notifikasi 'Produk Tersedia' & Kolom Diskon Tabel Produk BO

## 1. Problem & Goal
1) Memudahkan admin di Backoffice saat melakukan Copy Produk agar dapat langsung mengedit nama produk hasil salinan di modal konfirmasi (default tetap `Nama Produk - Copy`), dengan status awal non-aktif (`is_active = false`).
2) Menjadikan switch Aktif/Non-Aktif pada tabel Produk sebagai pemicu notifikasi **Produk Tersedia** hanya ketika produk diubah dari tidak aktif menjadi aktif (tidak mengirim notifikasi saat dinonaktifkan).
3) Menampilkan informasi **Diskon** (per cabang aktif via `ProductVariant::getBranchPricing($branchId)`) di sebelah kanan kolom SKU pada tabel list Produk Backoffice.

## 2. User Flow & Actors
1. Admin di Backoffice -> Produk klik aksi **Copy Produk** pada salah satu baris.
2. Modal konfirmasi muncul dengan field **Nama Produk Baru** terisi default `"{Nama Produk} - Copy"` -> admin bisa ubah langsung lalu klik Konfirmasi.
3. Produk baru tercipta dengan SKU/Barcode baru dan status switch **Non-Aktif** (belum muncul di POS / belum kirim notifikasi).
4. Setelah admin selesai memeriksa harga/stok dan menyalakan switch **Aktif** (`false -> true`), sistem mengirim notifikasi **Produk Tersedia** ke user cabang terkait (muncul di Notification Drawer tab Produk). Jika switch dimatikan (`true -> false`), tidak ada notifikasi yang dikirim.

## 3. Data / Entity & Business Rules
- `DuplicateProduct::execute(Product $product, ?int $branchId = null, ?string $customName = null)` wajib trim `$customName` (fallback ke `$product->name . ' - Copy'` jika kosong) dan set `is_active = false` pada parent `Product` & seluruh `ProductVariant` hasil duplikat dalam `DB::transaction()`.
- `ToggleProductVariantActive::execute(ProductVariant $variant, bool $isActive, ?int $branchId = null)` mengecek transisi status: hanya memicu notifikasi `Produk Tersedia` jika `!$wasActive && $isActive === true`.
- Isolasi Multi-Cabang: penerima notifikasi `Produk Tersedia` difilter ketat ke user aktif yang terhubung ke cabang aktif (`branch_id`), tidak bocor ke user cabang lain.
- Payload notifikasi memakai `type: 'produk'`, `title: 'Produk Tersedia'`, `message`, `product_id`, `action_url` agar otomatis tampil di tab **Produk** pada `PosNotificationDrawer`.

## 4. Affected Pages / Impact Map
`app/Filament/Resources/Products/Tables/ProductsTable.php`, `app/Actions/Product/DuplicateProduct.php`, Action baru `app/Actions/Product/ToggleProductVariantActive.php`, Notifikasi `app/Notifications/ProductAvailableNotification.php` (atau update `NewProductNotification.php`), dan `PosNotificationDrawer` tab Produk.

## 5. Edge Cases
- User mengosongkan input nama di modal Copy Produk -> ditolak validasi `required`.
- Toggle dari aktif -> aktif (no-op) atau aktif -> tidak aktif -> tidak mengirim notifikasi.
- Produk hasil copy memiliki `products.is_active = false` dan `product_variants.is_active = false`; saat varian diaktifkan via toggle di tabel, parent `products.is_active` ikut diaktifkan agar produk benar-benar muncul di katalog POS.
- Produk hasil copy hanya dibuatkan `ProductBranchStock` & `ProductBranchPrice` di cabang aktif (tetap menjaga isolasi cabang yang sudah ada).

## 6. Acceptance Criteria & Test Plan
- [ ] Pada modal konfirmasi **Copy Produk** di Backoffice (`ProductsTable`), tersedia input **Nama Produk Baru** dengan nilai default `"{nama produk} - Copy"` yang bisa langsung diedit user sebelum klik konfirmasi.
- [ ] `DuplicateProduct` menggunakan nama hasil input user untuk `products.name` dan `product_branch_stocks.branch_product_name`, serta menyimpan produk & seluruh varian hasil copy dalam status **tidak aktif (`is_active = false`)**.
- [ ] Perubahan switch `is_active` di `ProductsTable` dijalankan melalui Action `App\Actions\Product\ToggleProductVariantActive`.
- [ ] Saat switch berubah dari **Aktif -> Tidak Aktif** (`true -> false`), **tidak** ada notifikasi yang dikirim.
- [ ] Saat switch berubah dari **Tidak Aktif -> Aktif** (`false -> true`), sistem otomatis mengirim notifikasi **Produk Tersedia** (`type: 'produk'`, muncul di Notification Drawer tab Produk) ke user aktif pada cabang aktif produk tersebut (terisolasi per cabang) dan memastikan parent `products.is_active` ikut aktif.
- [ ] Di sebelah kanan kolom **SKU** pada `ProductsTable`, ditampilkan kolom **Diskon** yang membaca `discount_value` & `discount_type` milik cabang aktif via `ProductVariant::getBranchPricing($branchId)` (format `%` jika `percent`, `FormatHelper::rupiah()` jika `fixed`, dan `-` jika 0).
- [ ] Feature test 2 cabang (Cabang A vs Cabang B) memverifikasi custom name copy, status default non-aktif, notifikasi transisi `false -> true`, serta tampilan diskon terisolasi per cabang lulus 100%.
