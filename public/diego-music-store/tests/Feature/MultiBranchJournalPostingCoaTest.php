<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Procurement\PostPurchaseTransaction;
use App\Actions\Sales\CreatePOSSale;
use App\Helpers\AccountHelper;
use App\Models\Account;
use App\Models\CashSession;
use App\Models\JournalEntry;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\PurchaseTransactionDetail;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBranchJournalPostingCoaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_sale_and_purchase_in_branch_two_post_strictly_to_branch_two_coa_and_branch_inventory(): void
    {
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Owner Multi Branch',
            'username' => 'owner_mb',
            'email' => 'owner_mb@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole($ownerRole);
        $this->actingAs($user);

        $branch1 = CreateBranch::execute([
            'name' => 'DIEGO MUSIC STORE',
            'store_name' => 'Diego Music Store',
            'sku_prefix' => 'DMS-P',
        ]);
        $branch2 = CreateBranch::execute([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'Soft Guitar Store',
            'sku_prefix' => 'SG',
        ]);

        // Deliberately keep active session on Branch #1 to prove posting uses the transaction's own branch_id
        session(['pos_active_branch_id' => $branch1->id]);

        $branch1Bca = AccountHelper::findByCode('111201001', $branch1->id);
        $branch2Bca = AccountHelper::findByCode('111201001', $branch2->id);
        $branch1GenericInv = AccountHelper::findByCode('111401001', $branch1->id);

        $this->assertNotNull($branch1Bca);
        $this->assertNotNull($branch2Bca);
        $this->assertNotSame($branch1Bca->id, $branch2Bca->id);
        $this->assertNotNull($branch2->inventory_account_id);

        // Global PaymentMethod points to Branch #1's BANK BCA (exact real-world production state)
        $pmBca = PaymentMethod::create([
            'name' => 'BCA',
            'code' => 'bca',
            'account_id' => $branch1Bca->id,
            'is_active' => true,
            'is_default' => false,
        ]);

        $unit = Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces', 'is_active' => true]);

        // Shared master product whose product.inventory_account_id points to Branch #1's 111401001
        $product = Product::create([
            'name' => 'GITAR AKUSTIK SHARED',
            'type' => 'physical',
            'category' => 'GITAR',
            'unit_id' => $unit->id,
            'inventory_account_id' => $branch1GenericInv->id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-0439',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branch2->id,
            'stock' => 5,
            'hpp' => 1000000,
        ]);

        $cashSession = CashSession::create([
            'branch_id' => $branch2->id,
            'user_id' => $user->id,
            'opening_cash' => 500000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        // 1. Execute POS Sale in Branch #2 paid via global BCA payment method
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $branch2->id,
            'cash_session_id' => $cashSession->id,
            'payment_method' => 'bca',
            'payments' => [
                ['method' => 'bca', 'amount' => 1500000, 'ref' => 'TRX-SG-001'],
            ],
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'qty' => 1,
                    'price' => 1500000,
                    'discount' => 0,
                ],
            ],
            'subtotal' => 1500000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 1500000,
            'amount_paid' => 1500000,
            'change_amount' => 0,
        ]);

        $saleJournal = JournalEntry::with('items.account')
            ->where('reference_type', 'Sales')
            ->where('reference_id', $sale->id)
            ->firstOrFail();

        $this->assertEquals($branch2->id, $saleJournal->branch_id);
        $this->assertEquals($saleJournal->items->sum('debit'), $saleJournal->items->sum('credit'));

        // Every single journal line must belong to Branch #2 COA (ZERO leakage into Branch #1!)
        foreach ($saleJournal->items as $item) {
            $this->assertEquals(
                $branch2->id,
                (int) $item->account->branch_id,
                "POS Sale journal line {$item->notes} leaked to branch {$item->account->branch_id} ({$item->account->code} - {$item->account->name})"
            );
        }

        // Debit must hit Branch #2 BANK BCA, and Inventory credit must hit Branch #2's dedicated inventory_account_id
        $this->assertTrue($saleJournal->items->contains(fn ($i) => $i->account_id === $branch2Bca->id && (int) $i->debit === 1500000));
        $this->assertTrue($saleJournal->items->contains(fn ($i) => $i->account_id === $branch2->inventory_account_id && (int) $i->credit === 1000000));

        // 2. Post Purchase Transaction in Branch #2 for the shared product
        $supplier = Supplier::create([
            'name' => 'PT Supplier Gitar',
            'type' => 'SUPPLIER',
            'is_active' => true,
        ]);
        $pt = PurchaseTransaction::create([
            'transaction_no' => 'PT-SG-TEST-001',
            'branch_id' => $branch2->id,
            'supplier_id' => $supplier->id,
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'transaction_date' => now()->toDateString(),
            'subtotal' => 2000000,
            'grand_total' => 2000000,
            'status' => 'draft',
            'created_by' => $user->id,
        ]);
        PurchaseTransactionDetail::create([
            'purchase_transaction_id' => $pt->id,
            'product_variant_id' => $variant->id,
            'qty_ordered' => 2,
            'qty_received' => 2,
            'price' => 1000000,
            'discount' => 0,
            'subtotal' => 2000000,
        ]);

        app(PostPurchaseTransaction::class)->execute($pt);
        $pt->refresh();

        $ptJournal = JournalEntry::with('items.account')->findOrFail($pt->journal_entry_id);
        $this->assertEquals($branch2->id, $ptJournal->branch_id);
        $this->assertEquals($ptJournal->items->sum('debit'), $ptJournal->items->sum('credit'));

        foreach ($ptJournal->items as $item) {
            $this->assertEquals(
                $branch2->id,
                (int) $item->account->branch_id,
                "Purchase journal line {$item->notes} leaked to branch {$item->account->branch_id} ({$item->account->code} - {$item->account->name})"
            );
        }

        // Purchase inventory debit must hit Branch #2's dedicated inventory_account_id (NOT Branch #1's 111401001)
        $this->assertTrue($ptJournal->items->contains(fn ($i) => $i->account_id === $branch2->inventory_account_id && (int) $i->debit === 2000000));

        // 3. Independent per-branch invoice numbering: Branch #1 keeps INV-S-A0001, Branch #2 starts at INV-SG-S-A0001
        \App\Models\SaleCategory::firstOrCreate(
            ['name' => 'STORE'],
            ['prefix' => 'INV-S', 'start_alphabet' => 'A', 'end_alphabet' => 'Z', 'digit_length' => 4, 'is_active' => true]
        );
        $this->assertSame('INV-S-A0001', \App\Models\Sale::generateInvoiceNumber('STORE', $branch1->id));
        $this->assertSame('INV-SG-S-A0001', \App\Models\Sale::generateInvoiceNumber('STORE', $branch2->id));
        $this->assertStringStartsWith('INV-SG-', $sale->invoice_number);

        // 4. All other document numbers also start independently per branch with SG prefix
        $this->assertStringStartsWith('PO-SG-', \App\Models\PurchaseOrder::generatePoNumber($branch2->id));
        $this->assertStringStartsWith('PT-SG-', \App\Models\PurchaseTransaction::generateTransactionNo($branch2->id));
        $this->assertStringStartsWith('SP-SG-', \App\Models\SupplierPayment::generatePaymentNo($branch2->id));
        $this->assertStringStartsWith('OPN-SG-', \App\Models\StockOpname::generateOpnameNumber($branch2->id));
        $this->assertStringStartsWith('CSH-SG-', \App\Models\CashTransaction::generateTransactionNo($branch2->id));
    }
}
