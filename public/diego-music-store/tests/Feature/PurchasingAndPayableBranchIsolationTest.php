<?php

namespace Tests\Feature;

use App\Filament\Pages\Reports\PurchaseReport;
use App\Filament\Pages\Reports\PurchaseReturnReport;
use App\Filament\Pages\Reports\SupplierPaymentReport;
use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseTransactions\Pages\CreatePurchaseTransaction;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\PurchaseReturn;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchasingAndPayableBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create(['name' => 'Cabang Alpha', 'sku_prefix' => 'ALP', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang Beta', 'sku_prefix' => 'BET', 'is_active' => true]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);
    }

    public function test_po_and_purchase_transaction_product_dropdowns_exclude_other_branch_and_orphan_variants(): void
    {
        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);

        $prodA = Product::create(['name' => 'Gitar Cabang Alpha', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $varA = ProductVariant::create(['product_id' => $prodA->id, 'sku' => 'ALP-0001', 'name' => 'Default', 'price' => 1000000, 'cost_price' => 700000, 'hpp' => 700000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $varA->id, 'branch_sku' => 'ALP-0001', 'branch_product_name' => 'Gitar Cabang Alpha', 'stock' => 5, 'hpp' => 700000]);

        $prodB = Product::create(['name' => 'Drum Cabang Beta', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $varB = ProductVariant::create(['product_id' => $prodB->id, 'sku' => 'BET-0001', 'name' => 'Default', 'price' => 2000000, 'cost_price' => 1500000, 'hpp' => 1500000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $this->branchB->id, 'product_variant_id' => $varB->id, 'branch_sku' => 'BET-0001', 'branch_product_name' => 'Drum Cabang Beta', 'stock' => 3, 'hpp' => 1500000]);

        $orphanProd = Product::create(['name' => 'Yamaha Orphan Pad', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $orphanVar = ProductVariant::create(['product_id' => $orphanProd->id, 'sku' => 'ORPHAN-9999', 'name' => 'Default', 'price' => 500000, 'cost_price' => 300000, 'hpp' => 300000, 'is_active' => true]);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        // Verify PurchaseOrderForm renders with Branch A product and excludes Branch B & Orphan
        Livewire::test(CreatePurchaseOrder::class)
            ->assertSee('Gitar Cabang Alpha')
            ->assertDontSee('Drum Cabang Beta')
            ->assertDontSee('Yamaha Orphan Pad');

        // Verify PurchaseTransactionForm renders with Branch A product and excludes Branch B & Orphan
        Livewire::test(CreatePurchaseTransaction::class)
            ->assertSee('Gitar Cabang Alpha')
            ->assertDontSee('Drum Cabang Beta')
            ->assertDontSee('Yamaha Orphan Pad');

        $this->assertNotNull($orphanVar->id);
    }

    public function test_purchase_return_and_supplier_payment_report_detail_modals_block_cross_branch_records(): void
    {
        $supplier = Supplier::create(['name' => 'PT Musik Nusantara', 'is_active' => true]);
        $cashB = Account::create(['branch_id' => $this->branchB->id, 'code' => '111101999', 'name' => 'Kas Beta', 'classification' => 'Asset', 'is_header' => false, 'is_active' => true]);

        $ptB = PurchaseTransaction::create([
            'transaction_no' => 'PB-BETA-001',
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branchB->id,
            'purchase_type' => 'Kredit',
            'subtotal' => 1000000,
            'discount' => 0,
            'shipping_cost' => 0,
            'other_cost' => 0,
            'tax_amount' => 0,
            'pph_amount' => 0,
            'grand_total' => 1000000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);

        $retB = PurchaseReturn::create([
            'return_no' => 'RPB-BETA-001',
            'return_date' => now()->toDateString(),
            'purchase_transaction_id' => $ptB->id,
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branchB->id,
            'return_type' => 'invoice_deduction',
            'total_amount' => 250000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);

        $payB = SupplierPayment::create([
            'payment_no' => 'PAY-BETA-001',
            'payment_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branchB->id,
            'account_id' => $cashB->id,
            'payment_method' => 'Cash',
            'total_amount' => 500000,
            'status' => 'posted',
            'created_by' => $this->owner->id,
        ]);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PurchaseReport::class)
            ->call('openPurchaseDetailModal', $ptB->id)
            ->assertSet('selectedPurchaseDetail', null);

        Livewire::test(PurchaseReturnReport::class)
            ->call('openReturnDetailModal', $retB->id)
            ->assertSet('selectedReturnDetail', null);

        Livewire::test(SupplierPaymentReport::class)
            ->call('openPaymentDetailModal', $payB->id)
            ->assertSet('selectedPaymentDetail', null);
    }
}

