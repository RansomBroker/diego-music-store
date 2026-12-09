<?php

namespace Tests\Feature;

use App\Actions\OwnerDashboard\GetOwnerDashboardData;
use App\Livewire\SalesEmployeeDashboardWidgets;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
