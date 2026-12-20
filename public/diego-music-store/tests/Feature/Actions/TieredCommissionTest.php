<?php

namespace Tests\Feature\Actions;

use App\Actions\Commission\ApproveCommissionRecap;
use App\Actions\Commission\CalculateSaleCommission;
use App\Actions\SalesDashboard\GetSalesEmployeeDashboardData;
use App\Models\Branch;
use App\Models\CommissionScheme;
use App\Models\Employee;
use App\Models\Sale;
use App\Models\SalesCommissionLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TieredCommissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_stacking_tiered_commission_lifecycle_locked_tier1_tier2_and_branch_isolation(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'code' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'code' => 'BET', 'is_active' => true]);

        $userA = User::factory()->create(['is_active' => true]);
        $empA = Employee::create([
            'user_id' => $userA->id,
            'branch_id' => $branchA->id,
            'nik' => 'EMP-TIER-A',
            'name' => 'Sales Alpha',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $userB = User::factory()->create(['is_active' => true]);
        $empB = Employee::create([
            'user_id' => $userB->id,
            'branch_id' => $branchB->id,
            'nik' => 'EMP-TIER-B',
            'name' => 'Sales Beta',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        $schemeA = CommissionScheme::create([
            'branch_id' => $branchA->id,
            'employee_id' => $empA->id,
            'name' => 'Skema Bertingkat Alpha',
            'calculation_type' => 'percentage',
            'rate' => 0.25,
            'applies_to' => 'all_sales',
            'min_monthly_sales_target' => 45000000,
            'tiers' => [
                ['name' => 'Tier 1', 'min_monthly_sales' => 45000000, 'rate' => 0.25],
                ['name' => 'Tier 2', 'min_monthly_sales' => 100000000, 'rate' => 0.35],
            ],
            'is_active' => true,
        ]);

        $schemeB = CommissionScheme::create([
            'branch_id' => $branchB->id,
            'employee_id' => $empB->id,
            'name' => 'Skema Beta',
            'calculation_type' => 'percentage',
            'rate' => 1.0,
            'applies_to' => 'all_sales',
            'is_active' => true,
        ]);

        $calculator = app(CalculateSaleCommission::class);
        $today = now()->format('Y-m-d');

        // Transaksi Cabang B (tetap 1.0% = 200.000, terisolasi dari Cabang A)
        $saleB = Sale::create([
            'branch_id' => $branchB->id,
            'sales_rep_id' => $userB->id,
            'created_by' => $userB->id,
            'invoice_number' => 'INV-B-001',
            'invoice_date' => $today,
            'subtotal' => 20000000,
            'grand_total' => 20000000,
            'status' => 'completed',
        ]);
        $logB = $calculator->execute($saleB, $empB);
        $this->assertNotNull($logB);
        $this->assertEquals(200000.0, (float) $logB->commission_amount);

        // SKENARIO 1: Cabang A omzet 22.642.000 (< 45.000.000 Tier 1) -> terkunci (0 cair), estimasi = 56.605
        $saleA1 = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-A-001',
            'invoice_date' => $today,
            'subtotal' => 22642000,
            'grand_total' => 22642000,
            'status' => 'completed',
        ]);
        $logA1 = $calculator->execute($saleA1, $empA);
        $this->assertNotNull($logA1);
        $this->assertEquals(0.0, (float) $logA1->commission_amount);

        $dash1 = app(GetSalesEmployeeDashboardData::class)->execute($userA, $empA->id);
        $this->assertTrue($dash1['commissionStatus']['is_locked']);
        $this->assertEquals(56605.0, $dash1['commissionStatus']['estimated_amount']);
        $this->assertEquals(45000000.0, $dash1['commissionStatus']['unlock_target']);
        $this->assertSame('Terkunci', $dash1['tierInfo']['current_tier']);
        $this->assertEquals(0.0, $dash1['tierInfo']['current_rate']);

        // SKENARIO 2: Cabang A tambah 30.000.000 (total 52.642.000 >= 45jt) -> unlock Tier 1 (0.25%)
        // Kedua transaksi pending bulan ini otomatis terhitung dengan rate 0.25%
        $saleA2 = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-A-002',
            'invoice_date' => $today,
            'subtotal' => 30000000,
            'grand_total' => 30000000,
            'status' => 'completed',
        ]);
        $logA2 = $calculator->execute($saleA2, $empA);

        $this->assertEquals(round(22642000 * 0.0025, 2), (float) $logA1->fresh()->commission_amount);
        $this->assertEquals(round(30000000 * 0.0025, 2), (float) $logA2->fresh()->commission_amount);

        $dash2 = app(GetSalesEmployeeDashboardData::class)->execute($userA, $empA->id);
        $this->assertFalse($dash2['commissionStatus']['is_locked']);
        $this->assertSame('Tier 1', $dash2['tierInfo']['current_tier']);
        $this->assertEquals(0.25, $dash2['tierInfo']['current_rate']);

        // Buat 1 transaksi lama yang sudah approved -> tidak boleh berubah saat naik ke Tier 2
        $saleAApproved = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-A-APP',
            'invoice_date' => $today,
            'subtotal' => 10000000,
            'grand_total' => 10000000,
            'status' => 'completed',
        ]);
        $logAApproved = SalesCommissionLog::create([
            'employee_id' => $empA->id,
            'sale_id' => $saleAApproved->id,
            'commission_scheme_id' => $schemeA->id,
            'date' => $today,
            'sale_amount' => 10000000,
            'commission_amount' => 25000,
            'status' => 'approved',
            'approved_by' => $userA->id,
        ]);

        // SKENARIO 3: Cabang A tambah 60.000.000 (total > 100jt) -> naik Tier 2 (0.35%), Tier 1 hangus (non-stacking!)
        $saleA3 = Sale::create([
            'branch_id' => $branchA->id,
            'sales_rep_id' => $userA->id,
            'created_by' => $userA->id,
            'invoice_number' => 'INV-A-003',
            'invoice_date' => $today,
            'subtotal' => 60000000,
            'grand_total' => 60000000,
            'status' => 'completed',
        ]);
        $logA3 = $calculator->execute($saleA3, $empA);

        // Semua log pending Cabang A naik ke 0.35% saja (tidak 0.25% + 0.35%)
        $this->assertEquals(round(22642000 * 0.0035, 2), (float) $logA1->fresh()->commission_amount);
        $this->assertEquals(round(30000000 * 0.0035, 2), (float) $logA2->fresh()->commission_amount);
        $this->assertEquals(round(60000000 * 0.0035, 2), (float) $logA3->fresh()->commission_amount);

        // Log approved tidak ikut berubah & Cabang B tetap terisolasi
        $this->assertEquals(25000.0, (float) $logAApproved->fresh()->commission_amount);
        $this->assertEquals(200000.0, (float) $logB->fresh()->commission_amount);

        $dash3 = app(GetSalesEmployeeDashboardData::class)->execute($userA, $empA->id);
        $this->assertSame('Tier 2', $dash3['tierInfo']['current_tier']);
        $this->assertEquals(0.35, $dash3['tierInfo']['current_rate']);
    }

    public function test_approve_commission_recap_skips_locked_zero_amount_logs_until_tier1_unlocked(): void
    {
        $branch = Branch::create(['name' => 'Cabang Lock', 'code' => 'LCK', 'is_active' => true]);
        $approver = User::factory()->create(['is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $emp = Employee::create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'nik' => 'EMP-LCK-01',
            'name' => 'Sales Lock',
            'monthly_off_days_quota' => 4,
            'is_active' => true,
        ]);

        CommissionScheme::create([
            'branch_id' => $branch->id,
            'employee_id' => $emp->id,
            'name' => 'Skema Bertingkat Lock',
            'calculation_type' => 'percentage',
            'rate' => 0.25,
            'applies_to' => 'all_sales',
            'min_monthly_sales_target' => 50000000,
            'tiers' => [
                ['name' => 'Tier 1', 'min_monthly_sales' => 50000000, 'rate' => 0.25],
                ['name' => 'Tier 2', 'min_monthly_sales' => 100000000, 'rate' => 0.35],
            ],
            'is_active' => true,
        ]);

        $calculator = app(CalculateSaleCommission::class);
        $approverAction = app(ApproveCommissionRecap::class);
        $today = now()->format('Y-m-d');
        $yearMonth = now()->format('Y-m');

        // Sale 1: 20jt (< 50jt Tier 1) -> locked (commission_amount = 0)
        $sale1 = Sale::create([
            'branch_id' => $branch->id,
            'sales_rep_id' => $user->id,
            'created_by' => $user->id,
            'invoice_number' => 'INV-LCK-001',
            'invoice_date' => $today,
            'subtotal' => 20000000,
            'grand_total' => 20000000,
            'status' => 'completed',
        ]);
        $log1 = $calculator->execute($sale1, $emp);
        $this->assertEquals(0.0, (float) $log1->commission_amount);

        // Attempt approve while locked -> must return 0 and keep status pending
        $approvedWhileLocked = $approverAction->execute($emp->id, $yearMonth, $approver);
        $this->assertSame(0, $approvedWhileLocked);
        $this->assertSame('pending', $log1->fresh()->status);

        // Sale 2: +35jt (total 55jt >= 50jt Tier 1) -> unlocks both logs at 0.25%
        $sale2 = Sale::create([
            'branch_id' => $branch->id,
            'sales_rep_id' => $user->id,
            'created_by' => $user->id,
            'invoice_number' => 'INV-LCK-002',
            'invoice_date' => $today,
            'subtotal' => 35000000,
            'grand_total' => 35000000,
            'status' => 'completed',
        ]);
        $log2 = $calculator->execute($sale2, $emp);

        $this->assertEquals(round(20000000 * 0.0025, 2), (float) $log1->fresh()->commission_amount);
        $this->assertEquals(round(35000000 * 0.0025, 2), (float) $log2->fresh()->commission_amount);

        // Approve now -> approves both unlocked logs
        $approvedAfterUnlock = $approverAction->execute($emp->id, $yearMonth, $approver);
        $this->assertSame(2, $approvedAfterUnlock);
        $this->assertSame('approved', $log1->fresh()->status);
        $this->assertSame('approved', $log2->fresh()->status);
    }
}

