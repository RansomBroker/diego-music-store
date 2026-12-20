<?php

namespace Tests\Feature;

use App\Actions\OwnerDashboard\GetOwnerDashboardData;
use App\Livewire\SalesEmployeeDashboardWidgets;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OwnerDashboardChartsAndSalesFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_splits_sales_and_attendance_fixes_pareto_and_category_revenue_and_scopes_pilih_sales(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'is_active' => true]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $salesRole = Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin_gudang', 'guard_name' => 'web']);

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$branchA->id, $branchB->id]);

        $salesUserA = User::factory()->create(['name' => 'Andi Sales Alpha', 'is_active' => true]);
        $salesUserA->assignRole($salesRole);
        $salesUserA->branches()->attach([$branchA->id]);

        $gudangUserA = User::factory()->create(['name' => 'Budi Gudang Alpha', 'is_active' => true]);
        $gudangUserA->assignRole($adminRole);
        $gudangUserA->branches()->attach([$branchA->id]);

        $salesUserB = User::factory()->create(['name' => 'Citra Sales Beta', 'is_active' => true]);
        $salesUserB->assignRole($salesRole);
        $salesUserB->branches()->attach([$branchB->id]);

        $empSalesA = Employee::create(['user_id' => $salesUserA->id, 'branch_id' => $branchA->id, 'nik' => 'SLS-A1', 'name' => 'Andi Sales Alpha', 'is_active' => true]);
        $empGudangA = Employee::create(['user_id' => $gudangUserA->id, 'branch_id' => $branchA->id, 'nik' => 'GDG-A1', 'name' => 'Budi Gudang Alpha', 'is_active' => true]);
        Employee::create(['user_id' => $salesUserB->id, 'branch_id' => $branchB->id, 'nik' => 'SLS-B1', 'name' => 'Citra Sales Beta', 'is_active' => true]);

        $today = now()->toDateString();
        EmployeeAttendance::create(['employee_id' => $empSalesA->id, 'branch_id' => $branchA->id, 'date' => $today, 'status' => 'hadir']);
        EmployeeAttendance::create(['employee_id' => $empGudangA->id, 'branch_id' => $branchA->id, 'date' => $today, 'status' => 'hadir']);

        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $prodGitar = Product::create(['name' => 'Gitar Akustik F310', 'category' => 'Gitar', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $varGitar = ProductVariant::create(['product_id' => $prodGitar->id, 'sku' => 'GTR-1', 'name' => 'Default', 'price' => 2000000, 'cost_price' => 1200000, 'hpp' => 1200000, 'is_active' => true]);
        ProductBranchPrice::create(['product_variant_id' => $varGitar->id, 'branch_id' => $branchA->id, 'price' => 2000000, 'cost_price' => 1200000, 'hpp' => 1100000]);

        $saleA = Sale::create([
            'invoice_number' => 'INV-ALP-001',
            'branch_id' => $branchA->id,
            'invoice_date' => $today,
            'sales_rep_id' => $salesUserA->id,
            'subtotal' => 4000000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 4000000,
            'paid_amount' => 4000000,
            'change_amount' => 0,
            'status' => 'completed',
            'created_by' => $owner->id,
        ]);
        SaleItem::create([
            'sale_id' => $saleA->id,
            'product_variant_id' => $varGitar->id,
            'quantity' => 2,
            'unit_price' => 2000000,
            'discount_amount' => 0,
            'total_price' => 4000000,
            'sales_rep_id' => $salesUserA->id,
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        $data = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => $today,
            'dateTo' => $today,
            'branchId' => $branchA->id,
        ]);

        // 1. Pareto 80/20 nominal omzet tampil akurat (4.000.000, bukan 0!)
        $paretoItems = $data['paretoChart']['products']['items'] ?? [];
        $this->assertNotEmpty($paretoItems);
        $this->assertSame('Gitar Akustik F310', $paretoItems[0]['name']);
        $this->assertSame(4000000.0, (float) $paretoItems[0]['value']);

        // 2. Grafik Per-Kategori nominal omzet & laba kotor (HPP per cabang 1.1M -> laba 4M - 2.2M = 1.8M)
        $this->assertSame(['Gitar'], $data['categoryChart']['labels']);
        $this->assertSame([4000000.0], $data['categoryChart']['revenues']);
        $this->assertSame([1800000.0], $data['categoryChart']['profits']);

        // 3. Grafik Performa Sales HANYA memuat Andi Sales Alpha (tidak memuat Budi Gudang & tidak memuat Citra Beta)
        $this->assertSame(['Andi Sales Alpha'], $data['salesPerformanceChart']['labels']);
        $this->assertSame([4000000.0], $data['salesPerformanceChart']['achieved_sales']);

        // 4. Grafik Absensi Staf memuat SELURUH staf aktif Cabang A (Andi & Budi = 100%), tanpa Citra Beta
        $this->assertSame(['Andi Sales Alpha', 'Budi Gudang Alpha'], $data['staffAttendanceChart']['labels']);
        $this->assertSame([100.0, 100.0], $data['staffAttendanceChart']['attendance_percents']);

        // 5. Widget Performa Sales & Indikator Target: label "Pilih Sales:" & dropdown hanya berisi Andi Sales Alpha
        $salesWidget = Livewire::test(SalesEmployeeDashboardWidgets::class)
            ->assertSee('Pilih Sales:')
            ->assertDontSee('Pilih Staf:')
            ->assertSee('Andi Sales Alpha');

        $dropdownNames = collect($salesWidget->viewData('employeesList'))->pluck('name')->all();
        $this->assertSame(['Andi Sales Alpha'], $dropdownNames);
    }

    public function test_sales_vs_purchases_chart_expands_to_full_year_and_isolates_by_branch(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $supplier = Supplier::create(['name' => 'Supplier Utama', 'status' => 'active']);

        // Cabang A: Nov & Des 2026
        Sale::create([
            'invoice_number' => 'INV-A-NOV',
            'branch_id' => $branchA->id,
            'sales_rep_id' => $user->id,
            'invoice_date' => '2026-11-15',
            'subtotal' => 15000000,
            'grand_total' => 15000000,
            'status' => 'completed',
            'created_by' => $user->id,
        ]);
        Sale::create([
            'invoice_number' => 'INV-A-DEC',
            'branch_id' => $branchA->id,
            'sales_rep_id' => $user->id,
            'invoice_date' => '2026-12-10',
            'subtotal' => 25000000,
            'grand_total' => 25000000,
            'status' => 'completed',
            'created_by' => $user->id,
        ]);

        PurchaseTransaction::create([
            'transaction_no' => 'PT-A-NOV',
            'transaction_date' => '2026-11-12',
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        PurchaseTransaction::create([
            'transaction_no' => 'PT-A-DEC',
            'transaction_date' => '2026-12-05',
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'subtotal' => 18000000,
            'grand_total' => 18000000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // Cabang B: Nov & Des 2026 (harus terisolasi saat filter branchId = Cabang A)
        Sale::create([
            'invoice_number' => 'INV-B-NOV',
            'branch_id' => $branchB->id,
            'sales_rep_id' => $user->id,
            'invoice_date' => '2026-11-20',
            'subtotal' => 99000000,
            'grand_total' => 99000000,
            'status' => 'completed',
            'created_by' => $user->id,
        ]);
        PurchaseTransaction::create([
            'transaction_no' => 'PT-B-DEC',
            'transaction_date' => '2026-12-08',
            'supplier_id' => $supplier->id,
            'branch_id' => $branchB->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'subtotal' => 88000000,
            'grand_total' => 88000000,
            'status' => 'posted',
            'created_by' => $user->id,
        ]);

        // 1. Filter default 1 bulan dalam 1 tahun -> otomatis expand 12 bulan (Jan - Des 2026) & terisolasi cabang
        $data = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => '2026-12-01',
            'dateTo' => '2026-12-18',
            'branchId' => $branchA->id,
        ]);

        $chart = $data['salesVsPurchasesChart'];
        $this->assertSame('Tahun 2026', $chart['period_label']);
        $this->assertCount(12, $chart['labels']);
        $this->assertSame(Carbon::create(2026, 1, 1)->translatedFormat('M'), $chart['labels'][0]);
        $this->assertSame(Carbon::create(2026, 12, 1)->translatedFormat('M'), $chart['labels'][11]);

        // Bulan tanpa transaksi bernilai 0.0; Nov (idx 10) & Des (idx 11) hanya memuat data Cabang A
        $this->assertSame(0.0, $chart['sales'][0]);
        $this->assertSame(0.0, $chart['purchases'][0]);
        $this->assertSame(15000000.0, $chart['sales'][10]);
        $this->assertSame(10000000.0, $chart['purchases'][10]);
        $this->assertSame(25000000.0, $chart['sales'][11]);
        $this->assertSame(18000000.0, $chart['purchases'][11]);

        // 2. Rentang lintas tahun -> menampilkan bulan sesuai rentang (Nov 2025 - Feb 2026 = 4 bulan)
        $crossYear = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => '2025-11-01',
            'dateTo' => '2026-02-28',
            'branchId' => $branchA->id,
        ]);

        $crossChart = $crossYear['salesVsPurchasesChart'];
        $this->assertCount(4, $crossChart['labels']);
        $this->assertSame(Carbon::create(2025, 11, 1)->translatedFormat('M Y'), $crossChart['labels'][0]);
        $this->assertSame(Carbon::create(2026, 2, 1)->translatedFormat('M Y'), $crossChart['labels'][3]);
    }

    public function test_owner_dashboard_drawer_cash_falls_back_to_latest_closed_session_per_branch(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);

        // Cabang A: sesi lama (500.000) dan sesi terbaru (814.300)
        CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchA->id,
            'opened_at' => now()->subDays(2),
            'closed_at' => now()->subDays(2)->addHours(8),
            'opening_cash' => 400000,
            'expected_cash' => 500000,
            'actual_cash' => 500000,
            'status' => 'closed',
        ]);
        CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchA->id,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subHours(5),
            'opening_cash' => 834300,
            'expected_cash' => 814300,
            'actual_cash' => 814300,
            'status' => 'closed',
        ]);

        // Cabang B: sesi terbaru (419.000)
        CashSession::create([
            'user_id' => $user->id,
            'branch_id' => $branchB->id,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subHours(3),
            'opening_cash' => 376000,
            'expected_cash' => 419000,
            'actual_cash' => 419000,
            'status' => 'closed',
        ]);

        $today = now()->toDateString();

        // Filter Cabang A -> ambil sesi terakhir Cabang A saja (814.300)
        $dataA = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => $today,
            'dateTo' => $today,
            'branchId' => $branchA->id,
        ]);

        $this->assertSame(814300.0, $dataA['financialSummary']['saldo_kas_laci']);
        $this->assertSame(0, $dataA['financialSummary']['active_cash_sessions_count']);
        $this->assertSame(1, $dataA['financialSummary']['latest_closed_sessions_count']);
        $this->assertNotNull($dataA['financialSummary']['latest_closed_session_at']);

        // Filter Semua Cabang (null) -> menjumlahkan sesi terakhir Cabang A + Cabang B (814.300 + 419.000 = 1.233.300)
        $dataAll = app(GetOwnerDashboardData::class)->execute([
            'dateFrom' => $today,
            'dateTo' => $today,
            'branchId' => null,
        ]);

        $this->assertSame(1233300.0, $dataAll['financialSummary']['saldo_kas_laci']);
        $this->assertSame(0, $dataAll['financialSummary']['active_cash_sessions_count']);
        $this->assertSame(2, $dataAll['financialSummary']['latest_closed_sessions_count']);
    }
}
