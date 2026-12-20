---
id: PRD-044-komisi-sales-bertingkat-non-stacking-multi-tier-
task_id: TASK-044
title: Komisi Sales Bertingkat (Non-Stacking Multi-Tier) & Status Terkunci Dashboard
  Sales
mode: existing
entities:
- CommissionScheme
- SalesCommissionLog
- Sale
fields:
- tiers
- min_monthly_sales_target
- rate
- commission_amount
keywords:
- Komisi Sales Bertingkat (Non-Stacking Multi-Tier) & Status Terkunci Dashboard Sales
affected_pages:
- surface: 'Filament Resource: CommissionSchemeResource'
  surface_type: filament_resource
  path: app/Filament/Resources/CommissionSchemes/CommissionSchemeResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - SaleCategory
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - min_monthly_sales_target
  - name
  - rate
  lines:
  - 22
  - 113
  - 128
- surface: 'Livewire: PosCommissions'
  surface_type: livewire_component
  path: app/Livewire/PosCommissions.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - SaleCategory
  - SalesCommissionLog
  - commission_scheme_employee
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - commission_amount
  - min_monthly_sales_target
  - name
  - rate
  lines:
  - 92
  - 101
  - 158
  - 208
  - 231
- surface: 'Action/Service: GetSalesEmployeeDashboardData'
  surface_type: action_service
  path: app/Actions/SalesDashboard/GetSalesEmployeeDashboardData.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - Sale
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - branch_id
  - commission_amount
  - grand_total
  - invoice_date
  - min_monthly_sales_target
  - rate
  - sales_rep_id
  - status
  lines:
  - 45
  - 49
  - 79
  - 82
  - 88
- surface: 'Filament Resource: SalesCommissionResource'
  surface_type: filament_resource
  path: app/Filament/Resources/SalesCommissions/SalesCommissionResource.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesCommissionLog
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - commission_amount
  lines:
  - 25
  - 84
  - 95
- surface: 'Livewire: FrontOfficeDashboard'
  surface_type: livewire_component
  path: app/Livewire/FrontOfficeDashboard.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - commission_amount
  - min_monthly_sales_target
  lines:
  - 91
  - 96
  - 102
- surface: 'Action/Service: ApproveGroupCommission'
  surface_type: action_service
  path: app/Actions/Commission/ApproveGroupCommission.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesCommissionLog
  access_types:
  - WRITES
  matched_fields:
  - commission_amount
  lines:
  - 48
- surface: 'Action/Service: CalculateSaleCommission'
  surface_type: action_service
  path: app/Actions/Commission/CalculateSaleCommission.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - CommissionScheme
  - Sale
  - SalesCommissionLog
  access_types:
  - READS
  - WRITES
  matched_fields:
  - branch_id
  - commission_amount
  - grand_total
  - invoice_date
  - invoice_number
  - notes
  - rate
  - status
  lines:
  - 16
  - 18
  - 19
  - 21
  - 28
- surface: 'Action/Service: EvaluateGroupCommission'
  surface_type: action_service
  path: app/Actions/Commission/EvaluateGroupCommission.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - Sale
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - commission_amount
  - grand_total
  - sales_rep_id
  - status
  lines:
  - 56
  - 63
- surface: 'Action/Service: RecalculateCommissionRecap'
  surface_type: action_service
  path: app/Actions/Commission/RecalculateCommissionRecap.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - commission_amount
  lines:
  - 32
- surface: 'Action/Service: GenerateMonthlyPayroll'
  surface_type: action_service
  path: app/Actions/Payroll/GenerateMonthlyPayroll.php
  stack: laravel
  confidence: high
  match_level: direct_field_usage
  matched_entities:
  - SalesCommissionLog
  access_types:
  - READS
  matched_fields:
  - commission_amount
  lines:
  - 70
- surface: 'Filament Resource: FocusProductResource'
  surface_type: filament_resource
  path: app/Filament/Resources/FocusProductResource.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - product_variant_id
  - status
  lines:
  - 276
  - 278
- surface: 'Filament Page: ListSalesReturns'
  surface_type: filament_page
  path: app/Filament/Resources/SalesReturns/Pages/ListSalesReturns.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - DISPLAYS
  - READS
  matched_fields:
  - branch_id
  - id
  - invoice_number
  - reason
  - return_items
  - sale_id
  - status
  lines:
  - 34
  - 66
- surface: 'Livewire: POS'
  surface_type: livewire_component
  path: app/Livewire/POS.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  - SalesQuotation
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - customer_id
  - customer_name
  - discount_amount
  - discount_type
  - discount_value
  - grand_total
  lines:
  - 192
  - 226
  - 447
  - 1181
  - 1245
- surface: 'Livewire: POSCashSession'
  surface_type: livewire_component
  path: app/Livewire/POSCashSession.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - grand_total
  - notes
  - status
  lines:
  - 504
- surface: 'Livewire: POSTransactions'
  surface_type: livewire_component
  path: app/Livewire/POSTransactions.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cash_session_id
  - customer_id
  - invoice_date
  - invoice_number
  - payment_method
  - status
  lines:
  - 33
  - 37
  - 43
  - 188
  - 216
- surface: 'Livewire: PosBranchPerformance'
  surface_type: livewire_component
  path: app/Livewire/PosBranchPerformance.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleItem
  access_types:
  - READS
  matched_fields:
  - branch_id
  - cogs_total
  - grand_total
  - payment_method
  - quantity
  - sale_id
  - status
  lines:
  - 75
  - 87
  - 131
  - 148
  - 157
- surface: 'Livewire: PosCustomerPayments'
  surface_type: livewire_component
  path: app/Livewire/PosCustomerPayments.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - customer_id
  - grand_total
  - invoice_date
  - invoice_number
  - notes
  - payment_method
  - status
  lines:
  - 164
  - 296
  - 335
  - 432
  - 472
- surface: 'Livewire: PosPaymentMethods'
  surface_type: livewire_component
  path: app/Livewire/PosPaymentMethods.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - payment_method
  lines:
  - 194
- surface: 'Livewire: PosReports'
  surface_type: livewire_component
  path: app/Livewire/PosReports.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  - SaleCategory
  access_types:
  - READS
  matched_fields:
  - branch_id
  - name
  - sale_category
  - show_in_sales_report_default
  lines:
  - 76
  - 91
  - 231
  - 240
- surface: 'Livewire: PosReportsArAging'
  surface_type: livewire_component
  path: app/Livewire/PosReportsArAging.php
  stack: laravel
  confidence: medium
  match_level: entity_usage
  matched_entities:
  - Sale
  access_types:
  - READS
  matched_fields:
  - branch_id
  - invoice_date
  lines:
  - 53
  - 73
  - 93
new_screens: []
updated_at: '2026-12-18T09:33:43.505519+00:00'
---

# Komisi Sales Bertingkat (Non-Stacking Multi-Tier) & Status Terkunci Dashboard Sales

## 1. Problem & Goal
Mendukung skema komisi sales bertingkat (non-stacking tier) di dalam satu skema komisi: saat sales menembus tier lebih tinggi (mis. Tier 2 0.35%), tier bawah (Tier 1 0.25%) hangus agar tidak terjadi komisi dobel, serta menampilkan status terkunci (hitam-putih) pada Dashboard Sales bila target Tier 1 belum tercapai.

## 2. User Flow & Actors
1. Owner/Admin membuka Manajemen Komisi Sales -> Tab 2 Skema & Aturan Komisi -> Tambah/Edit Skema.
2. Owner menambahkan beberapa jenjang Tier (mis. Tier 1: Min Omzet 100 jt -> 0.25%, Tier 2: Min Omzet 180 jt -> 0.35%) di dalam 1 skema yang sama untuk sales/cabang tertentu.
3. Saat transaksi POS terjadi atau saat klik Hitung Ulang Skema, sistem menghitung total omzet bulanan sales, memilih 1 tier tertinggi yang tercapai, dan menyinkronkan log komisi pending bulan berjalan ke rate tier aktif tersebut.
4. Di Dashboard Sales, jika omzet bulanan belum mencapai Tier 1, kartu Komisi Penjualan Bulan Ini tampil grayscale/terkunci dengan ikon gembok dan estimasi potensi komisi; jika sudah unlock, tampil aktif berwarna sesuai tier tertinggi.

## 3. Data / Entity & Business Rules
- Kolom JSON `tiers` nullable pada tabel `commission_schemes` menyimpan daftar tier `[{"name": "Tier 1", "min_monthly_sales": 100000000, "rate": 0.25}, ...]`.
- Skema lama tanpa `tiers` (hanya `min_monthly_sales_target` + `rate`) tetap kompatibel otomatis diperlakukan sebagai 1 tier.
- Evaluasi tier selalu ter-scope per `branch_id` dan `employee_id` pada bulan transaksi (`invoice_date`).
- Hanya 1 tier tertinggi yang tercapai yang digunakan (non-stacking); tier di bawahnya hangus.
- Jika skema memiliki syarat minimal omzet (`min_monthly_sales > 0`) dan omzet bulanan sales belum mencapainya, komisi berstatus terkunci (`commission_amount = 0` di log resmi, estimasi potensi dihitung terpisah di Dashboard Sales).

## 4. Affected Pages / Impact Map


## 5. Edge Cases
- Skema tanpa `tiers` dan `min_monthly_sales_target = 0` tetap berlaku flat/persentase langsung (backward-compatible untuk test & skema umum tanpa target).
- Log berstatus `approved` atau `paid` tidak pernah diubah saat sinkronisasi kenaikan tier otomatis.
- Produk fokus (`applies_to = 'product'`) tetap menjadi bonus tambahan terpisah di luar tier utama.
- Isolasi antar cabang: skema Cabang A tidak memengaruhi kalkulasi/tier sales Cabang B.

## 6. Acceptance Criteria & Test Plan
- [ ] Skema komisi mendukung multi-tier (Tier 1, Tier 2, dst.) di dalam 1 skema di Front Office (`PosCommissions`) & Backoffice (`CommissionSchemeResource`)
- [ ] Kalkulasi komisi memakai 1 tier tertinggi yang tercapai (tier bawah hangus, tidak dobel); bila omzet bulanan belum mencapai Tier 1, komisi terkunci (0 cair)
- [ ] Saat omzet bulanan menembus Tier 1 atau naik ke Tier 2, seluruh log pending bulan berjalan otomatis tersinkron ke rate tier tertinggi
- [ ] Kartu Komisi Penjualan Bulan Ini di Dashboard Sales tampil abu-abu/terkunci dengan estimasi potensi saat Tier 1 belum tercapai, dan aktif berwarna saat sudah unlock
- [ ] Test otomatis mencakup skenario 2 cabang (isolasi cabang), belum capai Tier 1, unlock Tier 1, naik Tier 2 (Tier 1 hangus), dan backward compatibility skema tanpa tier
