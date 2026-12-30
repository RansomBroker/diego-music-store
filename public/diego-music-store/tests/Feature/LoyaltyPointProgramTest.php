<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Branch\ProvisionBranchCoaAccounts;
use App\Actions\Loyalty\ActivateCustomerLoyalty;
use App\Actions\Loyalty\AdjustCustomerLoyaltyPoints;
use App\Actions\Loyalty\UpdateLoyaltySetting;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\CreateSalesReturn;
use App\Actions\Sales\DeletePOSSale;
use App\Actions\Sales\SettleCustomerReceivable;
use App\Actions\Sales\UpdatePOSSale;
use App\Helpers\AccountHelper;
use App\Helpers\PermissionHelper;
use App\Helpers\ReceiptFormatterHelper;
use App\Livewire\POS;
use App\Livewire\PosLoyaltyProgram;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\CustomerBranchLoyalty;
use App\Models\JournalEntry;
use App\Models\LoyaltyPointTransaction;
use App\Models\LoyaltySetting;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LoyaltyPointProgramTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected Branch $branchA;

    protected Branch $branchB;

    protected CashSession $sessionA;

    protected CashSession $sessionB;

    protected ProductVariant $variantA;

    protected ProductVariant $variantB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        PermissionHelper::ensureAllPermissionsExist();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create([
            'name' => 'Owner Loyalti',
            'is_active' => true,
        ]);
        $this->owner->assignRole($ownerRole);

        $this->branchA = Branch::create(['name' => 'Cabang A', 'store_name' => 'Diego A', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'store_name' => 'Diego B', 'is_active' => true]);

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
        $this->sessionB = CashSession::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->owner->id,
            'opening_cash' => 500000,
            'opening_balance' => 500000,
            'opened_at' => now(),
            'status' => 'open',
        ]);

        $this->variantA = $this->createProductForBranch($this->branchA, 'Gitar Akustik A', 100000, 50000);
        $this->variantB = $this->createProductForBranch($this->branchB, 'Gitar Akustik B', 100000, 50000);

        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);
    }

    private function createProductForBranch(Branch $branch, string $name, int $price, int $hpp): ProductVariant
    {
        $product = Product::create([
            'name' => $name,
            'type' => 'physical',
            'category' => 'Gitar',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standar',
            'sku' => 'LOY-' . uniqid(),
            'price' => $price,
            'cost_price' => $hpp,
            'hpp' => $hpp,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'stock' => 50,
            'hpp' => $hpp,
        ]);

        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branch->id,
            'price' => $price,
            'cost_price' => $hpp,
            'hpp' => $hpp,
        ]);

        return $variant;
    }

    public function test_branch_isolation_for_settings_membership_points_and_history(): void
    {
        app(UpdateLoyaltySetting::class)->execute($this->branchA->id, [
            'is_enabled' => true,
            'earn_spend_amount' => 50000,
            'earn_points' => 1,
            'point_value_rupiah' => 1000,
            'min_spend_to_redeem' => 200000,
            'default_membership_days' => 365,
        ]);
        app(UpdateLoyaltySetting::class)->execute($this->branchB->id, [
            'is_enabled' => true,
            'earn_spend_amount' => 100000,
            'earn_points' => 5,
            'point_value_rupiah' => 2000,
            'min_spend_to_redeem' => 300000,
            'default_membership_days' => 90,
        ]);

        $customer = Customer::create(['name' => 'Budi Multi Cabang', 'phone' => '081200000001']);

        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 50,
            notes: 'Saldo awal cabang A',
        );

        $this->assertTrue($customer->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertSame(50, $customer->loyaltyPointsForBranch($this->branchA->id));

        // Branch B must NOT see Branch A's membership or points
        $this->assertFalse($customer->isActiveLoyaltyMemberForBranch($this->branchB->id));
        $this->assertSame(0, $customer->loyaltyPointsForBranch($this->branchB->id));
        $this->assertSame(1, LoyaltyPointTransaction::forBranch($this->branchA->id)->where('customer_id', $customer->id)->count());
        $this->assertSame(0, LoyaltyPointTransaction::forBranch($this->branchB->id)->where('customer_id', $customer->id)->count());

        // Branch B settings remain isolated
        $settingA = LoyaltySetting::forBranch($this->branchA->id);
        $settingB = LoyaltySetting::forBranch($this->branchB->id);
        $this->assertSame(50000, $settingA->earn_spend_amount);
        $this->assertSame(100000, $settingB->earn_spend_amount);
        $this->assertSame(2000, $settingB->point_value_rupiah);
    }

    public function test_create_branch_clones_loyalty_setting_isolated(): void
    {
        app(UpdateLoyaltySetting::class)->execute($this->branchA->id, [
            'is_enabled' => true,
            'earn_spend_amount' => 75000,
            'earn_points' => 2,
            'point_value_rupiah' => 1500,
            'min_spend_to_redeem' => 250000,
            'default_membership_days' => 180,
        ]);

        $newBranch = CreateBranch::execute([
            'name' => 'Cabang C Baru',
            'store_name' => 'Diego C',
            'is_active' => true,
        ]);

        $cloned = LoyaltySetting::forBranch($newBranch->id);
        $this->assertSame(75000, $cloned->earn_spend_amount);
        $this->assertSame(2, $cloned->earn_points);
        $this->assertSame(1500, $cloned->point_value_rupiah);
        $this->assertSame(250000, $cloned->min_spend_to_redeem);
        $this->assertSame(180, $cloned->default_membership_days);

        // Mutating new branch setting must NOT mutate branch A
        app(UpdateLoyaltySetting::class)->execute($newBranch->id, [
            'is_enabled' => true,
            'earn_spend_amount' => 10000,
            'earn_points' => 1,
            'point_value_rupiah' => 500,
            'min_spend_to_redeem' => 50000,
            'default_membership_days' => 30,
        ]);

        $this->assertSame(75000, LoyaltySetting::forBranch($this->branchA->id)->earn_spend_amount);
        $this->assertSame(10000, LoyaltySetting::forBranch($newBranch->id)->earn_spend_amount);
    }

    public function test_partial_redemption_earning_and_sales_discount_journal_entry(): void
    {
        app(UpdateLoyaltySetting::class)->execute($this->branchA->id, [
            'is_enabled' => true,
            'earn_spend_amount' => 50000,
            'earn_points' => 1,
            'point_value_rupiah' => 1000,
            'min_spend_to_redeem' => 200000,
            'default_membership_days' => 365,
        ]);

        $customer = Customer::create(['name' => 'Siti Member', 'phone' => '081200000002']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            expiresAt: now()->addYear()->toDateString(),
            initialPoints: 50,
        );

        // Attempting redemption below min_spend (100k < 200k) must fail
        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'customer_id' => $customer->id,
                'sales_rep_id' => $this->owner->id,
                'payment_method' => 'Tunai',
                'loyalty_points_redeemed' => 10,
                'items' => [
                    ['variant_id' => $this->variantA->id, 'qty' => 1, 'price' => 100000],
                ],
            ]);
            $this->fail('Expected exception when spending below min_spend_to_redeem.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Minimal belanja', $e->getMessage());
        }

        // Redeem 10 of 50 points (= Rp 10.000) on Rp 200.000 sale -> pays Rp 190.000 -> earns floor(190k/50k) = 3 points -> final balance 43
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 190000,
            'payments' => [['method' => 'cash', 'amount' => 190000]],
            'loyalty_points_redeemed' => 10,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);

        $sale->refresh();
        $this->assertSame(200000, $sale->subtotal);
        $this->assertSame(0, $sale->discount_amount);
        $this->assertSame(10, $sale->loyalty_points_redeemed);
        $this->assertSame(10000, $sale->loyalty_discount_amount);
        $this->assertSame(190000, $sale->grand_total);
        $this->assertSame(3, $sale->loyalty_points_earned);
        $this->assertSame(43, $sale->loyalty_points_balance_after);
        $this->assertSame(43, $customer->loyaltyPointsForBranch($this->branchA->id));

        // Verify balanced journal entry with 411301001 POTONGAN PENJUALAN
        $je = JournalEntry::with('items')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $totalDebit = (int) $je->items->sum('debit');
        $totalCredit = (int) $je->items->sum('credit');
        $this->assertSame($totalDebit, $totalCredit, 'Journal must be balanced');

        $discountAccId = AccountHelper::findByCode('411301001', $this->branchA->id)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $this->branchA->id)?->id;
        $cashAccId = AccountHelper::findByCode('111101001', $this->branchA->id)?->id;

        $this->assertSame(10000, (int) $je->items->where('account_id', $discountAccId)->sum('debit'));
        $this->assertSame(200000, (int) $je->items->where('account_id', $salesAccId)->sum('credit'));
        $this->assertSame(190000, (int) $je->items->where('account_id', $cashAccId)->sum('debit'));

        // Verify receipt HTML & thermal text show point discount and summary after Sales:
        $sale->load(['branch', 'customer', 'salesRep', 'creator', 'payments', 'items.variant.product']);
        $htmlReceipt = view('pos.receipt', ['sale' => $sale])->render();
        $this->assertStringContainsString('Potongan Poin (10)', $htmlReceipt);
        $this->assertStringContainsString('Poin Ditukar:', $htmlReceipt);
        $this->assertStringContainsString('Poin Didapat:', $htmlReceipt);
        $this->assertStringContainsString('Total Poin:', $htmlReceipt);
        $this->assertGreaterThan(strpos($htmlReceipt, 'Sales:'), strpos($htmlReceipt, 'Total Poin:'));

        $thermalText = ReceiptFormatterHelper::formatThermalText($sale);
        $this->assertStringContainsString('Potongan Poin (10)', $thermalText);
        $this->assertStringContainsString('Poin Ditukar', $thermalText);
        $this->assertStringContainsString('Poin Didapat', $thermalText);
        $this->assertStringContainsString('Total Poin', $thermalText);
        $this->assertGreaterThan(strpos($thermalText, 'Sales'), strpos($thermalText, 'Total Poin'));
    }

    public function test_journal_stays_balanced_with_ppn_and_point_redemption(): void
    {
        $customer = Customer::create(['name' => 'Andi PPN', 'phone' => '081200000003']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 30,
        );

        // Subtotal 200.000, redeem 20 points = 20.000 -> DPP 180.000 -> PPN 11% = 19.800 -> grand total 199.800
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'tax_amount' => 19800,
            'paid_amount' => 199800,
            'payments' => [['method' => 'cash', 'amount' => 199800]],
            'loyalty_points_redeemed' => 20,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);

        $je = JournalEntry::with('items')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $this->assertSame((int) $je->items->sum('debit'), (int) $je->items->sum('credit'));
        $discountAccId = AccountHelper::findByCode('411301001', $this->branchA->id)?->id;
        $salesAccId = AccountHelper::findByCode('411101001', $this->branchA->id)?->id;
        $this->assertSame(20000, (int) $je->items->where('account_id', $discountAccId)->sum('debit'));
        $this->assertSame(200000, (int) $je->items->where('account_id', $salesAccId)->sum('credit'));
    }

    public function test_expired_member_cannot_earn_or_redeem_points(): void
    {
        $customer = Customer::create(['name' => 'Joko Expired', 'phone' => '081200000004']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            expiresAt: now()->subDay()->toDateString(),
            initialPoints: 100,
        );

        // Cannot redeem when expired
        try {
            app(CreatePOSSale::class)->execute([
                'branch_id' => $this->branchA->id,
                'cash_session_id' => $this->sessionA->id,
                'customer_id' => $customer->id,
                'sales_rep_id' => $this->owner->id,
                'payment_method' => 'Tunai',
                'loyalty_points_redeemed' => 10,
                'items' => [
                    ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
                ],
            ]);
            $this->fail('Expected exception for expired member redemption.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('berakhir', $e->getMessage());
        }

        // Normal purchase earns 0 when expired
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);

        $this->assertSame(0, $sale->fresh()->loyalty_points_earned);
        $this->assertSame(100, $customer->loyaltyPointsForBranch($this->branchA->id));
    }

    public function test_piutang_awards_points_only_after_full_settlement_and_is_idempotent(): void
    {
        $customer = Customer::create(['name' => 'Rina Piutang', 'phone' => '081200000005']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 0,
        );

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Piutang',
            'payments' => [['method' => 'credit', 'amount' => 200000]],
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);

        $this->assertSame('pending', $sale->status);
        $this->assertSame(0, $sale->fresh()->loyalty_points_earned);
        $this->assertSame(0, $customer->loyaltyPointsForBranch($this->branchA->id));

        $cashAccountId = AccountHelper::resolveAccountId('111101001', 'KAS', 'Asset', $this->branchA->id);

        // Partial settlement -> still pending, 0 points earned
        app(SettleCustomerReceivable::class)->execute($sale->fresh(), [
            'amount' => 100000,
            'account_id' => $cashAccountId,
            'payment_method' => 'cash',
        ]);
        $this->assertSame(0, $customer->loyaltyPointsForBranch($this->branchA->id));

        // Full settlement -> completed, 4 points awarded (200k / 50k = 4)
        app(SettleCustomerReceivable::class)->execute($sale->fresh(), [
            'amount' => 100000,
            'account_id' => $cashAccountId,
            'payment_method' => 'cash',
        ]);
        $this->assertSame('completed', $sale->fresh()->status);
        $this->assertSame(4, $sale->fresh()->loyalty_points_earned);
        $this->assertSame(4, $customer->loyaltyPointsForBranch($this->branchA->id));
        $this->assertSame(1, LoyaltyPointTransaction::where('sale_id', $sale->id)->where('type', LoyaltyPointTransaction::TYPE_EARN)->count());

        // Calling AwardPendingSaleLoyaltyPoints again must be idempotent
        $again = app(\App\Actions\Loyalty\AwardPendingSaleLoyaltyPoints::class)->execute($sale->fresh());
        $this->assertSame(0, $again);
        $this->assertSame(4, $customer->loyaltyPointsForBranch($this->branchA->id));
    }

    public function test_update_delete_and_sales_return_loyalty_sibling_flows(): void
    {
        $customer = Customer::create(['name' => 'Dodi Sibling', 'phone' => '081200000006']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 20,
        );

        // 1. Create sale: 200k, redeem 10 -> pays 190k, earns 3 -> balance = 20 - 10 + 3 = 13
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 190000,
            'payments' => [['method' => 'cash', 'amount' => 190000]],
            'loyalty_points_redeemed' => 10,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);
        $this->assertSame(13, $customer->loyaltyPointsForBranch($this->branchA->id));

        // 2. Edit sale: 400k, redeem 0 -> earns 8 -> balance = 20 + 8 = 28
        $sale = app(UpdatePOSSale::class)->execute($sale->fresh(['items.variant.product']), [
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 400000,
            'payments' => [['method' => 'cash', 'amount' => 400000]],
            'loyalty_points_redeemed' => 0,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 4, 'price' => 100000],
            ],
        ]);
        $this->assertSame(8, $sale->fresh()->loyalty_points_earned);
        $this->assertSame(28, $customer->loyaltyPointsForBranch($this->branchA->id));

        // 3. Partial Sales Return: return 2 of 4 qty (50% refund = 200k / 400k) -> claw back 4 points -> balance = 24
        $saleItem = $sale->items()->firstOrFail();
        $return = app(CreateSalesReturn::class)->execute([
            'sale_id' => $sale->id,
            'cash_session_id' => $this->sessionA->id,
            'status' => 'posted',
            'reason' => 'Tukar barang',
            'items' => [
                ['sale_item_id' => $saleItem->id, 'quantity' => 2],
            ],
        ]);
        $this->assertSame('posted', $return->status);
        $this->assertSame(24, $customer->loyaltyPointsForBranch($this->branchA->id));
        $this->assertSame(
            -4,
            (int) LoyaltyPointTransaction::where('sales_return_id', $return->id)->value('points')
        );

        // 4. Delete a fresh sale -> refunds redeemed & pulls earned, keeping invoice no in description
        $saleToDelete = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'cash_session_id' => $this->sessionA->id,
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->owner->id,
            'payment_method' => 'Tunai',
            'paid_amount' => 195000,
            'payments' => [['method' => 'cash', 'amount' => 195000]],
            'loyalty_points_redeemed' => 5,
            'items' => [
                ['variant_id' => $this->variantA->id, 'qty' => 2, 'price' => 100000],
            ],
        ]);
        $invNo = $saleToDelete->invoice_number;
        $this->assertSame(22, $customer->loyaltyPointsForBranch($this->branchA->id)); // 24 - 5 + 3

        app(DeletePOSSale::class)->execute($saleToDelete->fresh(['items.variant.product']));
        $this->assertSame(24, $customer->loyaltyPointsForBranch($this->branchA->id));
        $this->assertTrue(
            LoyaltyPointTransaction::where('type', LoyaltyPointTransaction::TYPE_SALE_VOID_REVERSAL)
                ->where('description', 'like', "%{$invNo}%")
                ->exists()
        );
    }

    public function test_pos_livewire_member_badge_clean_and_mark_member_from_customer_page(): void
    {
        $customer = Customer::create(['name' => 'Tono Kasir', 'phone' => '081200000007']);

        // 1. Non-member in POS shows NO badge, NO Expired tag, and NO Tandai Member button
        Livewire::test(POS::class)
            ->call('selectCustomer', $customer->id, $customer->name, false)
            ->assertSet('isLoyaltyMember', false)
            ->assertDontSee('(Member)')
            ->assertDontSee('Expired')
            ->assertDontSee('Tandai Member')
            ->assertDontSee('Belum member di cabang ini');

        // 2. Expired member in POS also shows NO badge and NO Expired / Perpanjang button
        $expiredCustomer = Customer::create(['name' => 'Tono Lama', 'phone' => '081200000077']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $expiredCustomer,
            expiresAt: now()->subDay()->toDateString(),
            initialPoints: 20,
        );
        Livewire::test(POS::class)
            ->call('selectCustomer', $expiredCustomer->id, $expiredCustomer->name, false)
            ->assertSet('isLoyaltyMember', false)
            ->assertDontSee('(Member)')
            ->assertDontSee('Expired')
            ->assertDontSee('Perpanjang Member')
            ->assertDontSee('Tandai Member');

        // 3. Mark customer as member from Front Office Customer page (isolated to Branch A)
        Livewire::test(\App\Livewire\PosCustomers::class)
            ->call('toggleLoyaltyMember', $customer->id);

        $this->assertTrue($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertFalse($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchB->id));

        // 4. Add points & verify POS shows (Member) badge and calculates partial redemption
        app(AdjustCustomerLoyaltyPoints::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            mode: 'add',
            points: 30,
            notes: 'Bonus testing POS',
        );

        Livewire::test(POS::class)
            ->call('selectCustomer', $customer->id, $customer->name, true)
            ->assertSet('isLoyaltyMember', true)
            ->assertSee('(Member)')
            ->assertSet('customerPoints', 30)
            ->call('addToCart', $this->variantA->id)
            ->call('addToCart', $this->variantA->id)
            ->set('redeemPoints', 12)
            ->assertSet('pointDiscountAmount', 12000)
            ->assertSet('grandTotal', 188000);
    }

    public function test_customer_page_form_and_action_sync_branch_loyalty_membership(): void
    {
        // Create customer via FO Customer form — form no longer exposes loyalty fields, so customer starts non-member with 0 points
        Livewire::test(\App\Livewire\PosCustomers::class)
            ->call('openCreate')
            ->set('name', 'Dewi Member Form')
            ->set('phone', '081200000088')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::where('name', 'Dewi Member Form')->firstOrFail();
        $this->assertFalse($customer->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertSame(0, $customer->loyaltyPointsForBranch($this->branchA->id));

        // Toggle member from Customer table (isolated to Branch A)
        Livewire::test(\App\Livewire\PosCustomers::class)
            ->call('toggleLoyaltyMember', $customer->id);
        $this->assertTrue($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertFalse($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchB->id));

        // Award points properly via Loyalty Program action
        app(AdjustCustomerLoyaltyPoints::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            mode: 'add',
            points: 15,
            notes: 'Dari Program Loyalti',
        );

        // Editing profile in FO Customer form must preserve existing member status and points
        Livewire::test(\App\Livewire\PosCustomers::class)
            ->call('openEdit', $customer->id)
            ->set('name', 'Dewi Member Edited')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertTrue($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertSame(15, $customer->fresh()->loyaltyPointsForBranch($this->branchA->id));

        // Direct CreateCustomer action with loyalty_points must also ignore it
        $directCustomer = app(\App\Actions\Customer\CreateCustomer::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Direct Ignore Points',
            'is_loyalty_member' => true,
            'loyalty_points' => 500,
        ]);
        $this->assertSame(0, $directCustomer->loyaltyPointsForBranch($this->branchA->id));

        // Update via Action to deactivate in Branch A and attempt tampering loyalty_points
        app(\App\Actions\Customer\UpdateCustomer::class)->execute($customer, [
            'branch_id' => $this->branchA->id,
            'is_loyalty_member' => false,
            'loyalty_points' => 9999,
        ]);

        $this->assertFalse($customer->fresh()->isActiveLoyaltyMemberForBranch($this->branchA->id));
        $this->assertSame(15, $customer->fresh()->loyaltyPointsForBranch($this->branchA->id));
    }

    public function test_rbac_denies_unauthorized_user_from_loyalty_management(): void
    {
        $staffRole = Role::firstOrCreate(['name' => 'kasir_biasa', 'guard_name' => 'web']);
        $staffRole->syncPermissions(['fo.access', 'fo.pos.view']);

        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole($staffRole);
        $staff->branches()->attach($this->branchA->id);

        $this->actingAs($staff);
        session(['pos_active_branch_id' => $this->branchA->id, 'active_branch_id' => $this->branchA->id]);

        $this->get(route('pos.loyalty'))->assertForbidden();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(UpdateLoyaltySetting::class)->execute($this->branchA->id, ['earn_spend_amount' => 10000]);
    }

    public function test_front_office_loyalty_page_settings_adjust_and_branch_scoped_history(): void
    {
        $customer = Customer::create(['name' => 'Maya FO', 'phone' => '081200000008']);
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 25,
            notes: 'Catatan unik cabang A',
        );
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchB->id,
            customer: $customer,
            initialPoints: 99,
            notes: 'Catatan rahasia cabang B',
        );

        Livewire::test(PosLoyaltyProgram::class)
            ->assertSee('Maya FO')
            ->assertSee('25')
            ->call('openHistoryModal', $customer->id)
            ->assertSet('showHistoryModal', true)
            ->assertSee('Catatan unik cabang A')
            ->assertDontSee('Catatan rahasia cabang B')
            ->call('closeHistoryModal')
            ->call('openAdjustModal', $customer->id)
            ->set('adjustMode', 'add')
            ->set('adjustPoints', 15)
            ->set('adjustExpiresAt', now()->addMonths(6)->toDateString())
            ->set('adjustNotes', 'Bonus FO')
            ->call('submitAdjustment')
            ->set('activeTab', 'settings')
            ->set('earn_spend_amount', 60000)
            ->set('earn_points', 2)
            ->set('point_value_rupiah', 1500)
            ->set('min_spend_to_redeem', 150000)
            ->set('default_membership_days', 180)
            ->call('saveSettings');

        $this->assertSame(40, $customer->loyaltyPointsForBranch($this->branchA->id));
        $this->assertSame(99, $customer->loyaltyPointsForBranch($this->branchB->id));
        $settingA = LoyaltySetting::forBranch($this->branchA->id);
        $this->assertSame(60000, $settingA->earn_spend_amount);
        $this->assertSame(2, $settingA->earn_points);
        $this->assertSame(1500, $settingA->point_value_rupiah);
        $this->assertSame(150000, $settingA->min_spend_to_redeem);
        $this->assertSame(180, $settingA->default_membership_days);
    }

    public function test_backoffice_loyalty_page_settings_adjust_and_branch_scoped_history(): void
    {
        $customer = Customer::create(['name' => 'Raka BO', 'phone' => '081200000009']);
        $newCustomer = Customer::create(['name' => 'Sari Header BO', 'phone' => '081200000010']);
        $membershipA = app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchA->id,
            customer: $customer,
            initialPoints: 40,
            notes: 'Histori BO cabang A',
        );
        app(ActivateCustomerLoyalty::class)->execute(
            branchId: $this->branchB->id,
            customer: $customer,
            initialPoints: 80,
            notes: 'Histori rahasia BO cabang B',
        );

        $component = Livewire::test(\App\Filament\Pages\Settings\LoyaltyProgramPage::class)
            ->assertCanSeeTableRecords([$membershipA])
            ->assertSee('Raka BO')
            ->mountTableAction('history', $membershipA);

        $mountedHistoryAction = $component->instance()->getMountedAction();
        $this->assertNotNull($mountedHistoryAction);
        $this->assertSame('history', $mountedHistoryAction->getName());
        $historyHtml = $mountedHistoryAction->getModalContent()->render();
        $this->assertStringContainsString('Histori BO cabang A', $historyHtml);
        $this->assertStringNotContainsString('Histori rahasia BO cabang B', $historyHtml);

        $component
            ->unmountTableAction()
            ->callTableAction('adjust', $membershipA, data: [
                'mode' => 'deduct',
                'points' => 10,
                'is_active' => true,
                'expires_at' => now()->addYear()->toDateString(),
                'notes' => 'Koreksi BO',
            ])
            ->assertHasNoTableActionErrors()
            ->callAction('addMember', data: [
                'customer_id' => $newCustomer->id,
                'initial_points' => 25,
                'expires_at' => now()->addMonths(6)->toDateString(),
                'notes' => 'Aktivasi header BO',
            ])
            ->assertHasNoActionErrors()
            ->callAction('programSettings', data: [
                'is_enabled' => true,
                'earn_spend_amount' => 80000,
                'earn_points' => 3,
                'point_value_rupiah' => 2000,
                'min_spend_to_redeem' => 250000,
                'default_membership_days' => 365,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(30, $customer->loyaltyPointsForBranch($this->branchA->id));
        $this->assertSame(80, $customer->loyaltyPointsForBranch($this->branchB->id));
        $this->assertSame(25, $newCustomer->loyaltyPointsForBranch($this->branchA->id));
        $settingA = LoyaltySetting::forBranch($this->branchA->id);
        $this->assertSame(80000, $settingA->earn_spend_amount);
        $this->assertSame(3, $settingA->earn_points);
        $this->assertSame(2000, $settingA->point_value_rupiah);
        $this->assertSame(250000, $settingA->min_spend_to_redeem);
    }
}
