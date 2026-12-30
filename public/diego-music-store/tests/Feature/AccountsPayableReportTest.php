<?php

namespace Tests\Feature;

use App\Actions\Procurement\GenerateAccountsPayableReport;
use App\Models\Account;
use App\Models\Branch;
use App\Models\PurchaseReturn;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentItem;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsPayableReportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Supplier $supplier;
    private User $user;
    private Account $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccountSeeder::class);

        $this->branch = Branch::create([
            'name' => 'Cabang AP Test',
            'code' => 'CBG-AP-01',
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Supplier AP Test',
            'code' => 'SUP-AP-01',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->cashAccount = Account::first();
    }

    public function test_fully_paid_credit_invoice_disappears_from_accounts_payable_report(): void
    {
        $today = now()->format('Y-m-d');

        $ptPaid = PurchaseTransaction::create([
            'transaction_no' => 'PT-AP-PAID-01',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->branch->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 5000000,
            'grand_total' => 5000000,
            'down_payment_amount' => 1000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        $payment = SupplierPayment::create([
            'payment_no' => 'SP-AP-001',
            'payment_date' => $today,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'account_id' => $this->cashAccount->id,
            'payment_method' => 'Tunai',
            'total_amount' => 4000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        SupplierPaymentItem::create([
            'supplier_payment_id' => $payment->id,
            'purchase_transaction_id' => $ptPaid->id,
            'amount_due' => 4000000,
            'amount_paid' => 4000000,
        ]);

        $report = app(GenerateAccountsPayableReport::class)->execute($today, $this->branch->id);

        $this->assertEquals(0, $report['total_invoices']);
        $this->assertEquals(0.0, $report['total_unpaid']);
        $this->assertEmpty($report['invoices']);
    }

    public function test_partial_payment_return_deduction_and_consignment_are_calculated_accurately(): void
    {
        $today = now()->format('Y-m-d');

        // 1. Kredit 3.000.000, dibayar 1.000.000, diretur invoice_deduction 500.000 => sisa 1.500.000
        $ptCredit = PurchaseTransaction::create([
            'transaction_no' => 'PT-AP-PARTIAL-01',
            'transaction_date' => $today,
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->branch->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 3000000,
            'grand_total' => 3000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        $payment = SupplierPayment::create([
            'payment_no' => 'SP-AP-002',
            'payment_date' => $today,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'account_id' => $this->cashAccount->id,
            'payment_method' => 'Tunai',
            'total_amount' => 1000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        SupplierPaymentItem::create([
            'supplier_payment_id' => $payment->id,
            'purchase_transaction_id' => $ptCredit->id,
            'amount_due' => 3000000,
            'amount_paid' => 1000000,
        ]);

        PurchaseReturn::create([
            'return_no' => 'PR-AP-001',
            'return_date' => $today,
            'purchase_transaction_id' => $ptCredit->id,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'return_type' => 'invoice_deduction',
            'total_amount' => 500000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        // 2. Konsinyasi 2.000.000 (tanpa jatuh tempo), belum dibayar => sisa 2.000.000 & tidak overdue
        PurchaseTransaction::create([
            'transaction_no' => 'PT-AP-KONS-01',
            'transaction_date' => now()->subDays(10)->format('Y-m-d'),
            'due_date' => null,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->branch->id,
            'purchase_type' => PurchaseTransaction::TYPE_KONSINYASI,
            'subtotal' => 2000000,
            'grand_total' => 2000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        $report = app(GenerateAccountsPayableReport::class)->execute($today, $this->branch->id);

        $this->assertEquals(2, $report['total_invoices']);
        $this->assertEquals(3500000.0, $report['total_unpaid']);

        $byNo = collect($report['invoices'])->keyBy('transaction_no');
        $this->assertEquals(1500000.0, $byNo['PT-AP-PARTIAL-01']['unpaid_amount']);
        $this->assertEquals(1500000.0, $byNo['PT-AP-PARTIAL-01']['paid_amount']);
        $this->assertEquals(2000000.0, $byNo['PT-AP-KONS-01']['unpaid_amount']);
        $this->assertFalse($byNo['PT-AP-KONS-01']['is_overdue']);
        $this->assertEquals('-', $byNo['PT-AP-KONS-01']['due_date']);
    }

    public function test_filters_accounts_payable_by_supplier_and_vendor_with_default_all(): void
    {
        $today = now()->format('Y-m-d');

        $regularSupplier = Supplier::create([
            'name' => 'Supplier Barang A',
            'status' => Supplier::STATUS_SUPPLIER,
        ]);

        $vendorEkspedisi = Supplier::create([
            'name' => 'Vendor Ekspedisi JNE',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        // 1. Hutang pembelian kredit ke Supplier reguler (3.000.000) + ongkir pihak ke-3 ke Vendor (500.000)
        PurchaseTransaction::create([
            'transaction_no' => 'PT-AP-SUP-01',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $regularSupplier->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->branch->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 3000000,
            'grand_total' => 3000000,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $vendorEkspedisi->id,
            'shipping_cost' => 500000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        // 2. Pembelian kredit langsung ke Vendor (1.000.000)
        PurchaseTransaction::create([
            'transaction_no' => 'PT-AP-VND-01',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $vendorEkspedisi->id,
            'branch_id' => $this->branch->id,
            'warehouse_id' => $this->branch->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 1000000,
            'grand_total' => 1000000,
            'status' => 'posted',
            'created_by' => $this->user->id,
        ]);

        // Default (tanpa argumen entityType) = 'all'
        $allDefault = app(GenerateAccountsPayableReport::class)->execute($today, $this->branch->id);
        $this->assertEquals('all', $allDefault['entity_type']);
        $this->assertEquals('Semua (Supplier & Vendor)', $allDefault['entity_type_label']);
        $this->assertEquals(3, $allDefault['total_invoices']);
        $this->assertEquals(4500000.0, $allDefault['total_unpaid']);

        $byNoAll = collect($allDefault['invoices'])->keyBy('transaction_no');
        $this->assertEquals(Supplier::STATUS_SUPPLIER, $byNoAll['PT-AP-SUP-01']['supplier_status']);
        $this->assertEquals(Supplier::STATUS_VENDOR, $byNoAll['PT-AP-SUP-01 (Ongkir)']['supplier_status']);
        $this->assertEquals(Supplier::STATUS_VENDOR, $byNoAll['PT-AP-VND-01']['supplier_status']);

        // Filter khusus Supplier
        $onlySupplier = app(GenerateAccountsPayableReport::class)->execute($today, $this->branch->id, null, 'all', 'detail_invoice', null, 'supplier');
        $this->assertEquals('supplier', $onlySupplier['entity_type']);
        $this->assertEquals('Supplier', $onlySupplier['entity_type_label']);
        $this->assertEquals(1, $onlySupplier['total_invoices']);
        $this->assertEquals(3000000.0, $onlySupplier['total_unpaid']);
        $this->assertEquals('PT-AP-SUP-01', $onlySupplier['invoices'][0]['transaction_no']);
        $this->assertCount(1, $onlySupplier['suppliers']);
        $this->assertEquals(Supplier::STATUS_SUPPLIER, $onlySupplier['suppliers'][0]['supplier_status']);

        // Filter khusus Vendor
        $onlyVendor = app(GenerateAccountsPayableReport::class)->execute($today, $this->branch->id, null, 'all', 'detail_invoice', null, 'vendor');
        $this->assertEquals('vendor', $onlyVendor['entity_type']);
        $this->assertEquals('Vendor', $onlyVendor['entity_type_label']);
        $this->assertEquals(2, $onlyVendor['total_invoices']);
        $this->assertEquals(1500000.0, $onlyVendor['total_unpaid']);
        $vendorTxnNos = collect($onlyVendor['invoices'])->pluck('transaction_no')->sort()->values()->all();
        $this->assertEquals(['PT-AP-SUP-01 (Ongkir)', 'PT-AP-VND-01'], $vendorTxnNos);
        $this->assertCount(1, $onlyVendor['suppliers']);
        $this->assertEquals(Supplier::STATUS_VENDOR, $onlyVendor['suppliers'][0]['supplier_status']);
    }
}

