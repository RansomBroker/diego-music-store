<?php

namespace Tests\Feature\Actions;

use App\Actions\Commission\RecalculateCommissionRecap;
use App\Models\Branch;
use App\Models\CommissionScheme;
use App\Models\Employee;
use App\Models\Sale;
use App\Models\SalesCommissionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecalculateCommissionRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculate_commission_recap_updates_pending_logs_with_updated_scheme_and_isolates_branches(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'code' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'code' => 'BET', 'is_active' => true]);

        $userA = User::factory()->create(['is_active' => true]);
        $empA = Employee::create([
            'user_id' => $userA->id,
            'branch_id' => $branchA->id,
            'nik' => 'EMP-ALP-01',
            'name' => 'Sales Alpha',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $userB = User::factory()->create(['is_active' => true]);
        $empB = Employee::create([
            'user_id' => $userB->id,
            'branch_id' => $branchB->id,
            'nik' => 'EMP-BET-01',
            'name' => 'Sales Beta',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $schemeA = CommissionScheme::create([
            'branch_id' => $branchA->id,
            'employee_id' => $empA->id,
            'name' => 'Skema Alpha',
            'calculation_type' => 'percentage',
            'rate' => 5.0,
            'applies_to' => 'all_sales',
            'is_active' => true,
        ]);

        $schemeB = CommissionScheme::create([
            'branch_id' => $branchB->id,
            'employee_id' => $empB->id,
            'name' => 'Skema Beta',
            'calculation_type' => 'percentage',
            'rate' => 5.0,
            'applies_to' => 'all_sales',
            'is_active' => true,
        ]);

        $saleAPending = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-ALP-P1',
            'invoice_date' => '2026-12-10',
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $logAPending = SalesCommissionLog::create([
            'employee_id' => $empA->id,
            'sale_id' => $saleAPending->id,
            'commission_scheme_id' => $schemeA->id,
            'date' => '2026-12-10',
            'sale_amount' => 10000000,
            'commission_amount' => 500000,
            'status' => 'pending',
        ]);

        $saleAApproved = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-ALP-A1',
            'invoice_date' => '2026-12-11',
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $logAApproved = SalesCommissionLog::create([
            'employee_id' => $empA->id,
            'sale_id' => $saleAApproved->id,
            'commission_scheme_id' => $schemeA->id,
            'date' => '2026-12-11',
            'sale_amount' => 10000000,
            'commission_amount' => 500000,
            'status' => 'approved',
            'approved_by' => $userA->id,
        ]);

        $saleBPending = Sale::create([
            'branch_id' => $branchB->id,
            'sales_rep_id' => $userB->id,
            'created_by' => $userB->id,
            'invoice_number' => 'INV-BET-P1',
            'invoice_date' => '2026-12-12',
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $logBPending = SalesCommissionLog::create([
            'employee_id' => $empB->id,
            'sale_id' => $saleBPending->id,
            'commission_scheme_id' => $schemeB->id,
            'date' => '2026-12-12',
            'sale_amount' => 10000000,
            'commission_amount' => 500000,
            'status' => 'pending',
        ]);

        // Update skema Cabang A dari 5% menjadi 0.25%
        $schemeA->update(['rate' => 0.25]);

        $result = app(RecalculateCommissionRecap::class)->execute('2026-12', $branchA->id);

        $this->assertSame(1, $result['recalculated_count']);
        $this->assertSame(500000.0, $result['previous_total']);
        $this->assertSame(25000.0, $result['new_total']);

        // Pending Cabang A ikut skema baru (0.25% * 10jt = 25.000)
        $this->assertEquals(25000.0, (float) $logAPending->fresh()->commission_amount);
        $this->assertSame('pending', $logAPending->fresh()->status);

        // Approved Cabang A tidak berubah
        $this->assertEquals(500000.0, (float) $logAApproved->fresh()->commission_amount);
        $this->assertSame('approved', $logAApproved->fresh()->status);

        // Pending Cabang B terisolasi dan tidak tersentuh
        $this->assertEquals(500000.0, (float) $logBPending->fresh()->commission_amount);
    }

    public function test_recalculate_commission_recap_filters_by_employee_id(): void
    {
        $branch = Branch::create(['name' => 'Cabang Filter', 'code' => 'FLT', 'is_active' => true]);

        $user1 = User::factory()->create(['is_active' => true]);
        $emp1 = Employee::create([
            'user_id' => $user1->id,
            'branch_id' => $branch->id,
            'nik' => 'EMP-FLT-01',
            'name' => 'Sales Satu',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $user2 = User::factory()->create(['is_active' => true]);
        $emp2 = Employee::create([
            'user_id' => $user2->id,
            'branch_id' => $branch->id,
            'nik' => 'EMP-FLT-02',
            'name' => 'Sales Dua',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $scheme = CommissionScheme::create([
            'branch_id' => $branch->id,
            'name' => 'Skema Umum Cabang',
            'calculation_type' => 'percentage',
            'rate' => 5.0,
            'applies_to' => 'all_sales',
            'is_active' => true,
        ]);

        $sale1 = Sale::create([
            'branch_id' => $branch->id,
            'sales_rep_id' => $user1->id,
            'created_by' => $user1->id,
            'invoice_number' => 'INV-FLT-001',
            'invoice_date' => '2026-12-10',
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $log1 = SalesCommissionLog::create([
            'employee_id' => $emp1->id,
            'sale_id' => $sale1->id,
            'commission_scheme_id' => $scheme->id,
            'date' => '2026-12-10',
            'sale_amount' => 10000000,
            'commission_amount' => 500000,
            'status' => 'pending',
        ]);

        $sale2 = Sale::create([
            'branch_id' => $branch->id,
            'sales_rep_id' => $user2->id,
            'created_by' => $user2->id,
            'invoice_number' => 'INV-FLT-002',
            'invoice_date' => '2026-12-11',
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $log2 = SalesCommissionLog::create([
            'employee_id' => $emp2->id,
            'sale_id' => $sale2->id,
            'commission_scheme_id' => $scheme->id,
            'date' => '2026-12-11',
            'sale_amount' => 10000000,
            'commission_amount' => 500000,
            'status' => 'pending',
        ]);

        // Update skema menjadi 1.0%, lalu hitung ulang hanya untuk Sales Satu
        $scheme->update(['rate' => 1.0]);

        $result = app(RecalculateCommissionRecap::class)->execute('2026-12', $branch->id, $emp1->id);

        $this->assertSame(1, $result['recalculated_count']);
        $this->assertSame(500000.0, $result['previous_total']);
        $this->assertSame(100000.0, $result['new_total']);

        // Sales Satu ikut skema baru (1% * 10jt = 100.000)
        $this->assertEquals(100000.0, (float) $log1->fresh()->commission_amount);

        // Sales Dua tetap tidak tersentuh (500.000)
        $this->assertEquals(500000.0, (float) $log2->fresh()->commission_amount);
    }
}

