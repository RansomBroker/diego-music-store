<?php

namespace Tests\Feature;

use App\Filament\Resources\SupplierPayments\Pages\CreateSupplierPayment;
use App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm;
use App\Helpers\PermissionHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentItem;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupplierPaymentFormOptionsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;

    private Branch $branchB;

    private User $owner;

    private Account $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PermissionHelper::ensureAllPermissionsExist();
        $this->seed(AccountSeeder::class);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);

        $this->branchA = Branch::create(['name' => 'Cabang A', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'is_active' => true]);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->cashAccount = Account::first();

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);
    }

    public function test_unpaid_supplier_options_only_include_debtors_in_active_branch(): void
    {
        $today = now()->format('Y-m-d');

        $supUnpaidA = Supplier::create(['name' => 'Supplier Hutang A', 'status' => Supplier::STATUS_SUPPLIER]);
        $vendorUnpaidA = Supplier::create([
            'name' => 'Vendor Ongkir A',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);
        $supPaidA = Supplier::create(['name' => 'Supplier Lunas A', 'status' => Supplier::STATUS_SUPPLIER]);
        $supNoDebt = Supplier::create(['name' => 'Supplier Tanpa Hutang', 'status' => Supplier::STATUS_SUPPLIER]);
        $supUnpaidB = Supplier::create(['name' => 'Supplier Hutang B', 'status' => Supplier::STATUS_SUPPLIER]);

        // Unpaid credit purchase in Branch A + third-party shipping vendor payable in Branch A
        PurchaseTransaction::create([
            'transaction_no' => 'PT-OPT-A1',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $supUnpaidA->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 2000000,
            'grand_total' => 2000000,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $vendorUnpaidA->id,
            'shipping_cost' => 300000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);

        // Fully paid credit purchase in Branch A
        $ptPaid = PurchaseTransaction::create([
            'transaction_no' => 'PT-OPT-A-PAID',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $supPaidA->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 1000000,
            'grand_total' => 1000000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);
        $payment = SupplierPayment::create([
            'payment_no' => 'SP-OPT-001',
            'payment_date' => $today,
            'supplier_id' => $supPaidA->id,
            'branch_id' => $this->branchA->id,
            'account_id' => $this->cashAccount->id,
            'payment_method' => 'Cash',
            'total_amount' => 1000000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);
        SupplierPaymentItem::create([
            'supplier_payment_id' => $payment->id,
            'purchase_transaction_id' => $ptPaid->id,
            'amount_due' => 1000000,
            'amount_paid' => 1000000,
        ]);

        // Unpaid credit purchase in Branch B (must NOT leak into Branch A)
        PurchaseTransaction::create([
            'transaction_no' => 'PT-OPT-B1',
            'transaction_date' => $today,
            'due_date' => now()->addDays(14)->format('Y-m-d'),
            'supplier_id' => $supUnpaidB->id,
            'branch_id' => $this->branchB->id,
            'warehouse_id' => $this->branchB->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'subtotal' => 1500000,
            'grand_total' => 1500000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);

        $optionsA = SupplierPaymentForm::getUnpaidSupplierOptions($this->branchA->id);

        $this->assertArrayHasKey($supUnpaidA->id, $optionsA);
        $this->assertSame('Supplier Hutang A (Supplier)', $optionsA[$supUnpaidA->id]);
        $this->assertArrayHasKey($vendorUnpaidA->id, $optionsA);
        $this->assertSame('Vendor Ongkir A (Vendor)', $optionsA[$vendorUnpaidA->id]);
        $this->assertArrayNotHasKey($supPaidA->id, $optionsA);
        $this->assertArrayNotHasKey($supNoDebt->id, $optionsA);
        $this->assertArrayNotHasKey($supUnpaidB->id, $optionsA);

        // Edit/View mode keeps existing supplier even when already fully paid
        $optionsWithInclude = SupplierPaymentForm::getUnpaidSupplierOptions($this->branchA->id, $supPaidA->id);
        $this->assertArrayHasKey($supPaidA->id, $optionsWithInclude);
        $this->assertSame('Supplier Lunas A (Supplier)', $optionsWithInclude[$supPaidA->id]);

        // buildUnpaidItems includes is_full_payment => false for both purchase and shipping rows
        $supItems = SupplierPaymentForm::buildUnpaidItems($supUnpaidA->id, $this->branchA->id);
        $this->assertCount(1, $supItems);
        $this->assertFalse($supItems[0]['is_full_payment']);

        $vendorItems = SupplierPaymentForm::buildUnpaidItems($vendorUnpaidA->id, $this->branchA->id);
        $this->assertCount(1, $vendorItems);
        $this->assertFalse($vendorItems[0]['is_full_payment']);

        // Branch B options stay strictly isolated
        $optionsB = SupplierPaymentForm::getUnpaidSupplierOptions($this->branchB->id);
        $this->assertSame([$supUnpaidB->id => 'Supplier Hutang B (Supplier)'], $optionsB);
    }

    public function test_create_supplier_payment_page_renders_with_zero_default_rows(): void
    {
        Livewire::test(CreateSupplierPayment::class)
            ->assertSuccessful()
            ->assertSet('data.items', [])
            ->assertSee('Lunaskan');
    }
}

