<?php

namespace Tests\Feature;

use App\Actions\Procurement\CreatePurchaseOrder;
use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\UpdatePurchaseOrder;
use App\Helpers\AccountHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderDownPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected Supplier $supplier;
    protected ProductVariant $variant;
    protected Unit $unit;
    protected Account $bankAccount;
    protected Account $advanceAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->branch = Branch::create([
            'name' => 'Cabang Pusat (Back Office)',
            'address' => 'Jl. Pusat',
            'phone' => '0812345',
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'PT Distributor Musik Nusantara',
            'phone' => '021-555555',
            'outstanding_debt' => 0,
        ]);

        $this->unit = Unit::create([
            'name' => 'Pcs',
            'code' => 'PCS',
            'conversion_factor' => 1,
        ]);

        $product = Product::create([
            'name' => 'Keyboard Yamaha PSR',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'YMH-PSR-01',
            'name' => 'Standard',
            'price' => 3000000,
            'cost_price' => 2000000,
            'hpp' => 2000000,
            'is_active' => true,
        ]);

        $this->bankAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111201001',
            'name' => 'BANK BCA',
            'classification' => 'asset',
            'account_subtype' => 'bank',
            'normal_balance' => 'debit',
            'is_header' => false,
            'is_active' => true,
        ]);

        $advanceHeader = Account::create([
            'branch_id' => $this->branch->id,
            'code' => '112300000',
            'name' => 'UANG MUKA PEMBELIAN',
            'classification' => 'asset',
            'account_subtype' => 'purchase_advance',
            'normal_balance' => 'debit',
            'is_header' => true,
            'is_active' => true,
        ]);

        $this->advanceAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => AccountHelper::PURCHASE_ADVANCE_CODE,
            'name' => 'UANG MUKA PEMBELIAN',
            'classification' => 'asset',
            'account_subtype' => 'purchase_advance',
            'normal_balance' => 'debit',
            'is_header' => false,
            'parent_id' => $advanceHeader->id,
            'is_active' => true,
        ]);

        Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111401001',
            'name' => 'PERSEDIAAN BARANG DAGANG',
            'classification' => 'asset',
            'is_header' => false,
            'is_active' => true,
        ]);

        Account::create([
            'branch_id' => $this->branch->id,
            'code' => '211101001',
            'name' => 'HUTANG DAGANG',
            'classification' => 'liability',
            'is_header' => false,
            'is_active' => true,
        ]);
    }

    public function test_draft_po_saves_planned_dp_without_journal_and_posts_journal_on_approval(): void
    {
        $po = app(CreatePurchaseOrder::class)->execute([
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'order_date' => '2026-11-30',
            'status' => 'draft',
            'dp_amount' => 3000000,
            'dp_account_id' => $this->bankAccount->id,
            'dp_paid_at' => '2026-11-30',
            'dp_reference_no' => 'TRF-BCA-001',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 5,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertSame(10000000, $po->grand_total);
        $this->assertSame(3000000, $po->dp_amount);
        $this->assertFalse($po->hasPostedDp());
        $this->assertSame(0, JournalEntry::where('reference_type', 'PurchaseOrderDP')->count());

        // Approve PO -> automatically posts DP journal to 112301001 UANG MUKA PEMBELIAN
        $po = app(UpdatePurchaseOrder::class)->execute($po, [
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'order_date' => '2026-11-30',
            'status' => 'approved',
            'dp_amount' => 3000000,
            'dp_account_id' => $this->bankAccount->id,
            'dp_paid_at' => '2026-11-30',
            'dp_reference_no' => 'TRF-BCA-001',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 5,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertTrue($po->hasPostedDp());
        $journal = $po->dpJournalEntry()->with('items')->first();
        $this->assertNotNull($journal);
        $this->assertSame('posted', $journal->status);
        $this->assertSame($this->branch->id, $journal->branch_id);

        $debitItem = $journal->items->firstWhere('debit', '>', 0);
        $creditItem = $journal->items->firstWhere('credit', '>', 0);

        $this->assertSame($this->advanceAccount->id, $debitItem->account_id);
        $this->assertSame(3000000, (int) $debitItem->debit);
        $this->assertSame($this->bankAccount->id, $creditItem->account_id);
        $this->assertSame(3000000, (int) $creditItem->credit);
    }

    public function test_full_100_percent_dp_on_approved_po_settles_purchase_transaction_with_zero_debt(): void
    {
        $po = app(CreatePurchaseOrder::class)->execute([
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'order_date' => '2026-11-30',
            'status' => 'approved',
            'dp_amount' => 6000000,
            'dp_account_id' => $this->bankAccount->id,
            'dp_paid_at' => '2026-11-30',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 3,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertTrue($po->hasPostedDp());
        $this->assertSame(6000000, $po->getRemainingDpAmount());

        // Receive goods & post PurchaseTransaction
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'po_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-11-30',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'down_payment_amount' => $po->getRemainingDpAmount(),
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_po' => 3,
                    'qty_received' => 3,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertSame(6000000, $pt->grand_total);
        $this->assertSame(6000000, $pt->down_payment_amount);
        $this->assertSame(0, $pt->getRemainingUnpaidAmount());
        $this->assertSame(0, (int) $this->supplier->fresh()->outstanding_debt);
        $this->assertSame(0, $po->fresh()->getRemainingDpAmount());

        // Journal credits 112301001 UANG MUKA PEMBELIAN for 6,000,000 and does NOT credit Hutang Dagang
        $ptJournal = $pt->journalEntry()->with('items.account')->first();
        $this->assertNotNull($ptJournal);
        $advanceCredit = $ptJournal->items->firstWhere('account_id', $this->advanceAccount->id);
        $this->assertNotNull($advanceCredit);
        $this->assertSame(6000000, (int) $advanceCredit->credit);
        $this->assertNull($ptJournal->items->first(fn ($item) => $item->account?->code === '211101001'));
    }

    public function test_partial_deliveries_do_not_double_deduct_po_down_payment(): void
    {
        $po = app(CreatePurchaseOrder::class)->execute([
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'order_date' => '2026-11-30',
            'status' => 'approved',
            'dp_amount' => 3000000,
            'dp_account_id' => $this->bankAccount->id,
            'dp_paid_at' => '2026-11-30',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 5,
                    'price' => 2000000,
                ],
            ],
        ]);

        // First partial delivery: 1 unit = 2,000,000 -> DP capped to grand_total (2,000,000)
        $pt1 = app(CreatePurchaseTransaction::class)->execute([
            'po_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-11-30',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'down_payment_amount' => 3000000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_po' => 5,
                    'qty_received' => 1,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertSame(2000000, $pt1->down_payment_amount);
        $this->assertSame(1000000, $po->fresh()->getRemainingDpAmount());

        // Second partial delivery: 4 units = 8,000,000 -> DP capped to remaining DP (1,000,000)
        $pt2 = app(CreatePurchaseTransaction::class)->execute([
            'po_id' => $po->id,
            'supplier_id' => $this->supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-11-30',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'down_payment_amount' => 3000000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_po' => 5,
                    'qty_received' => 4,
                    'price' => 2000000,
                ],
            ],
        ]);

        $this->assertSame(1000000, $pt2->down_payment_amount);
        $this->assertSame(7000000, $pt2->getRemainingUnpaidAmount());
        $this->assertSame(0, $po->fresh()->getRemainingDpAmount());
        $this->assertSame(7000000, (int) $this->supplier->fresh()->outstanding_debt);
    }
}
