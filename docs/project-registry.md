# Project Registry (Brain)

Peta komponen arsitektur Diego Music Store (ERP, POS & Accounting). Jaga file ini tetap ringkas (<2.5 KB) tanpa mendaftar method CRUD.

## Architecture Pattern
- Pola bisnis menggunakan **Action Pattern** (`app/Actions/<Domain>/`), bukan Service/Repository. Setiap Action fokus pada 1 tanggung jawab spesifik (`execute()` atau `handle()`).

## Core Domains & Action Modules (`app/Actions/`)
- `Pos/`: Transaksi kasir, held transactions, pembayaran multi-metode, voucher, & integrasi stok.
- `DiscountEvent/`: Event diskon global dinamis per cabang berbasis minimal margin keuntungan netto & batas Up To %.
- `Loyalty/`: Program loyalti poin multi-cabang terisolasi (konversi poin, masa aktif per customer, tukar sebagian, histori transaksi, & jurnal `411301001`).
- `PosOtp/`: Generator & verifikasi OTP 6 digit (1 menit) di Backoffice untuk otorisasi edit & hapus transaksi POS non-owner.
- `SalesQueue/`: Antrian giliran melayani sales (round-robin), on-duty tracking, & laporan performa.
- `Accounting/`: General ledger, pembuatan journal entry otomatis/terjadwal, COA, & monthly closing.
- `Product/`: Manajemen master produk, varian, pricing tier, branch stock, barcode, penomoran SKU sekuensial per prefix (`sku_sequences`), & bundle.
- `PurchaseTransaction/` & `PurchaseOrder/`: Siklus pengadaan, PO, penerimaan barang (DO), & hutang supplier.
- `SalesInvoice/`, `SalesQuotation/`, `SalesReturn/`: Faktur penjualan B2B, penawaran, retur, & piutang.
- `CashSession/`: Buka/tutup shift kasir, modal awal, & rekonsiliasi kas.
- `StockOpname/`, `StockTransfer/`, `InventoryMutation/`, `Inventory/`: Mutasi stok antar-cabang, opname, kartu stok, serta mesin valuasi & COGS FIFO per cabang.
- `Employee/`, `Payroll/`, `Attendance/`, `Commission/`: HRIS, absensi/radius, hitung komisi sales, & penggajian.
- `Customer/` & `Supplier/`: Master data kontak, deposit pelanggan, & histori transaksi.
- `Branch/`: Konfigurasi multi-cabang, prefix nota, regenerasi SKU produk per cabang, pengaturan toko, & provisioning replikasi COA per cabang.
- `Privilege/` & `Helpers/PermissionHelper`: Manajemen role, sinkronisasi hak akses panel Front Office (`fo.*`) & Backoffice (`bo.*`), serta helper otorisasi allow-list.

## Key Models (`app/Models/`)
- Sales & POS: `Sale`, `SaleItem`, `PosHeldTransaction`, `PaymentMethod`, `Voucher`, `LoyaltySetting`, `CustomerBranchLoyalty`, `LoyaltyPointTransaction`, `SalesQueueMember`, `SalesDutyLog`
- Accounting: `Account`, `AccountClassification`, `JournalEntry`, `JournalItem`, `MonthlyClosing`
- Inventory: `Product`, `ProductVariant`, `ProductBranchStock`, `InventoryFifoLayer`, `StockMovementFifoAllocation`, `SkuSequence`, `StockMovement`, `StockTransfer`
- Purchasing: `PurchaseOrder`, `PurchaseTransaction`, `DeliveryOrder`, `SupplierPayment`
- HR & Org: `Branch`, `Employee`, `Payroll`, `SalesCommissionLog`, `User`

## Schema Inspection (JIT)
- Jangan catat daftar kolom/relasi di sini. Gunakan inspection realtime:
  `docker exec -w /var/www/public/diego-music-store lemp-app-diego-music-store php artisan model:show <ModelName>`
  *(Fallback: baca langsung file `app/Models/<ModelName>.php`)*
