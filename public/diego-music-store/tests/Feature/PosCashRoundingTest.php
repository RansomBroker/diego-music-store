<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Branch\ProvisionBranchCoaAccounts;
use App\Actions\Loyalty\ActivateCustomerLoyalty;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\UpdatePOSSale;
use App\Helpers\AccountHelper;
use App\Helpers\CashRoundingHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ReceiptFormatterHelper;
use App\Livewire\Pos\PaymentModal;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCashRoundingTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Branch $branchA;

    protected Branch $branchB;

    protected CashSession $sessionA;

    protected ProductVariant $variantA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PermissionHelper::ensureAllPermissionsExist();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['name' => 'Owner Rounding', 'is_active' => true]);
        $this->owner->assignRole($ownerRole);

        $this->branchA = Branch::create([
            'name' => 'Cabang Rounding A',
            'store_name' => 'Diego A',
            'is_active' => true,
            'cash_rounding_direction' => 'up',
            'cash_rounding_unit' => 100,
        ]);
        $this->branchB = Branch::create([
            'name' => 'Cabang Rounding B',
            'store_name' => 'Diego B',
            'is_active' => true,
            'cash_rounding_direction' => 'down',
            'cash_rounding_unit' => 500,
        ]);

        app(ProvisionBranchCoaAccounts::class)->execute($this->branchA);
        app(ProvisionBranchCoaAccounts::class)->execute($this->branchB);

        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->sessionA = CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'opening_cash' => 500000,
            'opening_balance' => 500000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $product = Product::create(['name' => 'Senar Gitar Unik', 'type' => 'physical', 'category' => 'Aksesoris', 'is_active' => true]);
        $this->variantA = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standar',
            'sku' => 'RND-' . uniqid(),
            'price' => 123450,
            'cost_price' => 50000,
            'hpp' => 50000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['product_variant_id' => $this->variantA->id, 'branch_id' => $this->branchA->id, 'stock' => 50, 'hpp' => 50000]);
        ProductBranchPrice::create(['product_variant_id' => $this->variantA->id, 'branch_id' => $this->branchA->id, 'price' => 123450, 'cost_price' => 50000, 'hpp' => 50000]);

        PaymentMethod::firstOrCreate(['code' => 'cash'], ['name' => 'Cash', 'is_active' => true]);
        PaymentMethod::firstOrCreate(['code' => 'transfer'], ['name' => 'Transfer', 'is_active' => true]);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);
    }

    public function test_cash_rounding_helper_calculations(): void
    {
        $this->assertSame(50, CashRoundingHelper::calculate(123450, 'up', 100));
        $this->assertSame(-50, CashRoundingHelper::calculate(123450, 'down', 100));
        $this->assertSame(0, CashRoundingHelper::calculate(123450, 'none', 100));

        $this->assertSame(50, CashRoundingHelper::calculate(123450, 'up', 500));
        $this->assertSame(-450, CashRoundingHelper::calculate(123450, 'down', 500));
        $this->assertSame(550, CashRoundingHelper::calculate(123450, 'up', 1000));
        $this->assertSame(-450, CashRoundingHelper::calculate(123450, 'down', 1000));

        // Exact multiples remain 0
        $this->assertSame(0, CashRoundingHelper::calculate(123000, 'up', 1000));
        $this->assertSame(0, CashRoundingHelper::calculate(123500, 'down', 500));
        $this->assertSame(0, CashRoundingHelper::calculate(0, 'up', 100));
    }

    public function test_pure_cash_round_up_posts_balanced_other_income_journal_and_receipt(): void
    {
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 123500,
            'payments' => [['method' => 'cash', 'amount' => 123500]],
            'rounding_direction' => 'up',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 123450],
            ],
        ]);

        $sale->refresh();
        $this->assertSame(50, $sale->rounding_amount);
        $this->assertSame(123500, $sale->grand_total);

        $je = JournalEntry::with('items')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $this->assertSame((int) $je->items->sum('debit'), (int) $je->items->sum('credit'));
        $cashAccId = AccountHelper::findByCode('111101001', $this->branchA->id)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $this->branchA->id)?->id;
        $otherIncomeAccId = AccountHelper::findByCode('631101002', $this->branchA->id)?->id;

        $this->assertSame(123500, (int) $je->items->where('account_id', $cashAccId)->sum('debit'));
        $this->assertSame(123450, (int) $je->items->where('account_id', $salesAccId)->sum('credit'));
        $this->assertSame(50, (int) $je->items->where('account_id', $otherIncomeAccId)->sum('credit'));

        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'payments', 'items.variant.product']);
        $html = view('pos.receipt', ['sale' => $sale])->render();
        $this->assertStringContainsString('Pembulatan:', $html);
        $this->assertStringContainsString('+Rp 50', $html);

        $thermal = ReceiptFormatterHelper::formatThermalText($sale);
        $this->assertStringContainsString('Pembulatan', $thermal);
        $this->assertStringContainsString('+Rp 50', $thermal);
    }

    public function test_pure_cash_round_down_posts_balanced_payment_difference_journal(): void
    {
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 123400,
            'payments' => [['method' => 'cash', 'amount' => 123400]],
            'rounding_direction' => 'down',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 123450],
            ],
        ]);

        $sale->refresh();
        $this->assertSame(-50, $sale->rounding_amount);
        $this->assertSame(123400, $sale->grand_total);

        $je = JournalEntry::with('items')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $this->assertSame((int) $je->items->sum('debit'), (int) $je->items->sum('credit'));
        $diffAccId = AccountHelper::findByCode('631101005', $this->branchA->id)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $this->branchA->id)?->id;

        $this->assertSame(50, (int) $je->items->where('account_id', $diffAccId)->sum('debit'));
        $this->assertSame(123450, (int) $je->items->where('account_id', $salesAccId)->sum('credit'));
    }

    public function test_round_up_combines_cleanly_with_ppn_and_loyalty_redemption(): void
    {
        $customer = Customer::create(['name' => 'Rina Round', 'phone' => '081300000001']);
        app(ActivateCustomerLoyalty::class)->execute($this->branchA->id, $customer, initialPoints: 30);

        // Subtotal 200.000, redeem 20 points = 20.000 -> DPP 180.000 + PPN 19.800 = 199.800 -> Round Up Rp 500 -> +200 -> grand total 200.000
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'tax_amount' => 19800,
            'paid_amount' => 200000,
            'payments' => [['method' => 'cash', 'amount' => 200000]],
            'loyalty_points_redeemed' => 20,
            'rounding_direction' => 'up',
            'rounding_unit' => 500,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);

        $sale->refresh();
        $this->assertSame(200, $sale->rounding_amount);
        $this->assertSame(200000, $sale->grand_total);
        // Earned points computed from actual grand_total (200.000 / 50.000 = 4)
        $this->assertSame(4, $sale->loyalty_points_earned);

        $je = JournalEntry::with('items')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $this->assertSame((int) $je->items->sum('debit'), (int) $je->items->sum('credit'));
    }

    public function test_non_cash_split_payment_and_edit_to_non_cash_force_zero_rounding(): void
    {
        // Split payment (Cash + Transfer) -> rounding_amount MUST be 0
        $splitSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai & Transfer',
            'payments' => [
                ['method' => 'cash', 'amount' => 100000],
                ['method' => 'transfer', 'amount' => 23450],
            ],
            'rounding_direction' => 'up',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 123450],
            ],
        ]);
        $this->assertSame(0, $splitSale->fresh()->rounding_amount);
        $this->assertSame(123450, $splitSale->fresh()->grand_total);

        // Create pure cash sale with rounding then edit to non-cash Transfer -> rounding clears to 0
        $cashSale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 123500,
            'payments' => [['method' => 'cash', 'amount' => 123500]],
            'rounding_direction' => 'up',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 123450],
            ],
        ]);
        $this->assertSame(50, $cashSale->fresh()->rounding_amount);

        app(UpdatePOSSale::class)->execute($cashSale->fresh(['items.variant.product']), [
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Transfer',
            'paid_amount' => 123450,
            'payments' => [['method' => 'transfer', 'amount' => 123450]],
            'rounding_direction' => 'up',
            'rounding_unit' => 100,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 123450],
            ],
        ]);
        $this->assertSame(0, $cashSale->fresh()->rounding_amount);
        $this->assertSame(123450, $cashSale->fresh()->grand_total);

        $cashSale = $cashSale->fresh(['branch', 'customer', 'salesRep', 'creator', 'payments', 'items.variant.product']);
        $this->assertStringNotContainsString('Pembulatan:', view('pos.receipt', ['sale' => $cashSale])->render());
    }

    public function test_payment_modal_defaults_per_branch_and_toggles_up_down_off_and_unit(): void
    {
        // Branch A defaults to up / 100 -> 123.450 becomes 123.500 (+50)
        Livewire::test(PaymentModal::class, [
            'branchId' => $this->branchA->id,
            'grandTotal' => 123450,
            'subtotal' => 123450,
        ])
            ->assertSet('roundingDirection', 'up')
            ->assertSet('roundingUnit', 100)
            ->assertSet('amountCash', 123500)
            ->call('setRoundingDirection', 'down')
            ->assertSet('amountCash', 123400)
            ->call('setRoundingUnit', 500)
            ->assertSet('amountCash', 123000)
            ->call('setRoundingDirection', 'up')
            ->assertSet('amountCash', 123500)
            ->call('setRoundingDirection', 'none')
            ->assertSet('amountCash', 123450)
            ->call('setRoundingDirection', 'up')
            ->call('selectPrimaryPaymentMethod', 'transfer')
            ->assertSet('isPureCash', false)
            ->assertSet('roundingAmount', 0)
            ->assertSet('effectiveGrandTotal', 123450);

        // Branch B defaults to down / 500 -> 123.450 becomes 123.000 (-450)
        Livewire::test(PaymentModal::class, [
            'branchId' => $this->branchB->id,
            'grandTotal' => 123450,
            'subtotal' => 123450,
        ])
            ->assertSet('roundingDirection', 'down')
            ->assertSet('roundingUnit', 500)
            ->assertSet('amountCash', 123000);

        // New branch inherits rounding defaults from primary branch
        $branchC = CreateBranch::execute(['name' => 'Cabang Rounding C', 'store_name' => 'Diego C', 'is_active' => true]);
        $this->assertSame('up', $branchC->cash_rounding_direction);
        $this->assertSame(100, $branchC->cash_rounding_unit);
    }
}
