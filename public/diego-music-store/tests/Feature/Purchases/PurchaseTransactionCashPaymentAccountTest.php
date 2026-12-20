<?php

namespace Tests\Feature\Purchases;

use App\Actions\Procurement\CreatePurchaseTransaction as CreatePurchaseTransactionAction;
use App\Actions\Procurement\PostPurchaseTransaction;
use App\Actions\Procurement\UpdatePurchaseTransaction;
use App\Actions\Product\CreateProduct;
use App\Filament\Resources\PurchaseTransactions\Pages\CreatePurchaseTransaction;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalItem;
use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseTransactionCashPaymentAccountTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $owner;
    protected Unit $unit;
    protected Supplier $supplier;
    protected ProductVariant $variant;
    protected Account $bankA;
    protected Account $cashA;
    protected Account $bankB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(AccountSeeder::class);

        $this->branchA = Branch::create([
            'name' => 'DIEGO MUSIC STORE CABANG A',
            'store_name' => 'Diego A',
            'code' => 'DMS-A',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'DIEGO MUSIC STORE CABANG B',
            'store_name' => 'Diego B',
            'code' => 'DMS-B',
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole('owner');
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($this->owner);
        session(['active_branch_id' => $this->branchA->id]);

        $this->unit = Unit::create([
            'name' => 'Pcs',
            'code' => 'PCS',
            'conversion_factor' => 1,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Supplier Test',
            'code' => 'SUP-T',
            'is_active' => true,
        ]);

        $product = app(CreateProduct::class)->execute([
            'branch_id' => $this->branchA->id,
            'name' => 'Gitar Akustik Test',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'GTR-TEST-01',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
        ]);
        $this->variant = $product->variants()->firstOrFail();

        $this->cashA = Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '111101001',
            'name' => 'KAS CABANG A',
            'classification' => 'kas-bank',
            'normal_balance' => 'debit',
            'is_active' => true,
            'is_header' => false,
        ]);

        $this->bankA = Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '111201010',
            'name' => 'BANK BCA CABANG A',
            'classification' => 'kas-bank',
            'normal_balance' => 'debit',
            'is_active' => true,
            'is_header' => false,
        ]);

        $this->bankB = Account::create([
            'branch_id' => $this->branchB->id,
            'code' => '111201020',
            'name' => 'BANK MANDIRI CABANG B',
            'classification' => 'kas-bank',
            'normal_balance' => 'debit',
            'is_active' => true,
            'is_header' => false,
        ]);
    }

    public function test_tunai_purchase_transaction_requires_payment_account_in_form(): void
    {
        $lw = Livewire::test(CreatePurchaseTransaction::class);
        $itemKey = array_key_first($lw->get('data.items') ?? []);

        $lw->set('data.transaction_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branchA->id)
            ->set('data.warehouse_id', $this->branchA->id)
            ->set('data.purchase_type', PurchaseTransaction::TYPE_TUNAI)
            ->set('data.payment_account_id', null)
            ->set('data.invoice_number', 'PINV-CASH-REQ')
            ->set("data.items.{$itemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$itemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$itemKey}.qty_received", 1)
            ->set("data.items.{$itemKey}.qty_bonus", 0)
            ->set("data.items.{$itemKey}.price", '1.000.000')
            ->call('create')
            ->assertHasFormErrors(['payment_account_id']);
    }

    public function test_posting_tunai_purchase_credits_selected_bank_account_instead_of_default_kas(): void
    {
        $pt = app(CreatePurchaseTransactionAction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'payment_account_id' => $this->bankA->id,
            'invoice_number' => 'PINV-BCA-001',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 2,
                    'qty_bonus' => 0,
                    'price' => 1000000,
                ],
            ],
        ]);

        app(PostPurchaseTransaction::class)->execute($pt);
        $pt->refresh();

        $creditItem = JournalItem::where('journal_entry_id', $pt->journal_entry_id)
            ->where('credit', '>', 0)
            ->firstOrFail();

        $this->assertSame($this->bankA->id, $creditItem->account_id);
        $this->assertNotSame($this->cashA->id, $creditItem->account_id);
        $this->assertSame(2000000, (int) $creditItem->credit);
    }

    public function test_changing_purchase_type_to_kredit_clears_payment_account_and_credits_ap(): void
    {
        $pt = app(CreatePurchaseTransactionAction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'payment_account_id' => $this->bankA->id,
            'invoice_number' => 'PINV-SWITCH-001',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'qty_bonus' => 0,
                    'price' => 1000000,
                ],
            ],
        ]);

        $updated = app(UpdatePurchaseTransaction::class)->execute($pt, [
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'due_date' => now()->addDays(14)->toDateString(),
            'payment_account_id' => $this->bankA->id,
            'invoice_number' => 'PINV-SWITCH-001',
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'qty_bonus' => 0,
                    'price' => 1000000,
                ],
            ],
        ]);

        $this->assertNull($updated->payment_account_id);

        $creditItem = JournalItem::where('journal_entry_id', $updated->journal_entry_id)
            ->where('credit', '>', 0)
            ->firstOrFail();

        $this->assertNotSame($this->bankA->id, $creditItem->account_id);
        $this->assertSame(1000000, (int) $creditItem->credit);
    }

    public function test_branch_isolation_blocks_other_branch_payment_account_and_posts_per_branch(): void
    {
        // Form validation rejects Branch B bank when Branch A is selected
        $lw = Livewire::test(CreatePurchaseTransaction::class);
        $itemKey = array_key_first($lw->get('data.items') ?? []);

        $lw->set('data.transaction_date', now()->toDateString())
            ->set('data.supplier_id', $this->supplier->id)
            ->set('data.branch_id', $this->branchA->id)
            ->set('data.warehouse_id', $this->branchA->id)
            ->set('data.purchase_type', PurchaseTransaction::TYPE_TUNAI)
            ->set('data.payment_account_id', $this->bankB->id)
            ->set('data.invoice_number', 'PINV-CROSS-FORM')
            ->set("data.items.{$itemKey}.product_variant_id", $this->variant->id)
            ->set("data.items.{$itemKey}.unit_id", $this->unit->id)
            ->set("data.items.{$itemKey}.qty_received", 1)
            ->set("data.items.{$itemKey}.qty_bonus", 0)
            ->set("data.items.{$itemKey}.price", '1.000.000')
            ->call('create')
            ->assertHasFormErrors(['payment_account_id']);

        // Action throws when creating Branch A transaction with Branch B bank
        $this->expectException(InvalidArgumentException::class);
        app(CreatePurchaseTransactionAction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'payment_account_id' => $this->bankB->id,
            'invoice_number' => 'PINV-CROSS-ACT',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'qty_bonus' => 0,
                    'price' => 1000000,
                ],
            ],
        ]);
    }

    public function test_branch_a_and_branch_b_tunai_purchases_credit_their_own_accounts(): void
    {
        $ptA = app(CreatePurchaseTransactionAction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'payment_account_id' => $this->bankA->id,
            'invoice_number' => 'PINV-ISO-A',
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'qty_bonus' => 0,
                    'price' => 500000,
                ],
            ],
        ]);

        $ptB = app(CreatePurchaseTransactionAction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branchB->id,
            'warehouse_id' => $this->branchB->id,
            'purchase_type' => PurchaseTransaction::TYPE_TUNAI,
            'payment_account_id' => $this->bankB->id,
            'invoice_number' => 'PINV-ISO-B',
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'qty_bonus' => 0,
                    'price' => 750000,
                ],
            ],
        ]);

        $creditA = JournalItem::where('journal_entry_id', $ptA->journal_entry_id)->where('credit', '>', 0)->firstOrFail();
        $creditB = JournalItem::where('journal_entry_id', $ptB->journal_entry_id)->where('credit', '>', 0)->firstOrFail();

        $this->assertSame($this->bankA->id, $creditA->account_id);
        $this->assertSame($this->bankB->id, $creditB->account_id);
        $this->assertNotSame($creditA->account_id, $creditB->account_id);
    }
}

