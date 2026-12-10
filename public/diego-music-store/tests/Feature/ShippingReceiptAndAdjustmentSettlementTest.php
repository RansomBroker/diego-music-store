<?php

namespace Tests\Feature;

use App\Actions\Procurement\CreatePurchaseOrder;
use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\GenerateAccountsPayableReport;
use App\Actions\SupplierPayment\CancelSupplierPayment;
use App\Actions\SupplierPayment\CreateSupplierPayment;
use App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm;
use App\Helpers\AccountHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\SupplierPaymentItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingReceiptAndAdjustmentSettlementTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $user;
    private Supplier $goodsSupplier;
    private Supplier $shippingVendor;
    private Unit $unit;
    private ProductVariant $variant;
    private Account $bankA;
    private Account $bankB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::create(['name' => 'Cabang Pontianak', 'code' => 'PTK', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang Soft Guitar', 'code' => 'SG', 'is_active' => true]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->actingAs($this->user);

        $this->goodsSupplier = Supplier::create([
            'name' => 'PT Supplier Gitar',
            'status' => Supplier::STATUS_SUPPLIER,
            'outstanding_debt' => 0,
        ]);

        $this->shippingVendor = Supplier::create([
            'name' => 'Karya Agung Cargo',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
            'outstanding_debt' => 0,
        ]);

        $this->unit = Unit::create(['name' => 'Pcs', 'code' => 'pcs', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Gitar Akustik F310',
            'type' => 'physical',
            'category' => 'GITAR',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Default',
            'sku' => 'YMH-F310-TEST',
            'price' => 2000000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);

        $this->bankA = Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '111201001',
            'name' => 'BANK BCA CABANG A',
            'classification' => 'kas-bank',
            'is_header' => false,
            'is_active' => true,
        ]);
        $this->bankB = Account::create([
            'branch_id' => $this->branchB->id,
            'code' => '111201001',
            'name' => 'BANK BCA CABANG B',
            'classification' => 'kas-bank',
            'is_header' => false,
            'is_active' => true,
        ]);

        // Seed 511201001 BIAYA ANGKUT PEMBELIAN per branch (mirrors production COA per branch)
        Account::create([
            'branch_id' => $this->branchA->id,
            'code' => '511201001',
            'name' => 'BIAYA ANGKUT PEMBELIAN',
            'classification' => 'cost',
            'is_header' => false,
            'is_active' => true,
        ]);
        Account::create([
            'branch_id' => $this->branchB->id,
            'code' => '511201001',
            'name' => 'BIAYA ANGKUT PEMBELIAN',
            'classification' => 'cost',
            'is_header' => false,
            'is_active' => true,
        ]);
    }

    private function createPostedPurchaseWithShipping(Branch $branch, int $shippingCost, string $receiptNo)
    {
        return app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $branch->id,
            'warehouse_id' => $branch->id,
            'supplier_id' => $this->goodsSupplier->id,
            'transaction_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'purchase_type' => 'Kredit',
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $this->shippingVendor->id,
            'shipping_receipt_no' => $receiptNo,
            'shipping_cost' => $shippingCost,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 10,
                    'qty_bonus' => 0,
                    'price' => 1000000,
                    'discount' => 0,
                ],
            ],
        ]);
    }

    public function test_shipping_receipt_and_overage_underage_partial_cancel_and_branch_isolation(): void
    {
        // 1. PO menyimpan shipping_receipt_no
        $po = app(CreatePurchaseOrder::class)->execute([
            'branch_id' => $this->branchA->id,
            'supplier_id' => $this->goodsSupplier->id,
            'order_date' => now()->toDateString(),
            'status' => 'approved',
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $this->shippingVendor->id,
            'shipping_receipt_no' => 'RESI-PO-001',
            'other_cost' => 1000000,
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 10,
                    'unit_price' => 1000000,
                ],
            ],
        ]);
        $this->assertSame('RESI-PO-001', $po->shipping_receipt_no);

        // 2. Pembelian Cabang A (estimasi 1.000.000) & Cabang B (estimasi 800.000)
        $ptA1 = $this->createPostedPurchaseWithShipping($this->branchA, 1000000, 'RESI-KAC-A01');
        $ptA2 = $this->createPostedPurchaseWithShipping($this->branchA, 1000000, 'RESI-KAC-A02');
        $ptA3 = $this->createPostedPurchaseWithShipping($this->branchA, 1000000, 'RESI-KAC-A03');
        $ptB1 = $this->createPostedPurchaseWithShipping($this->branchB, 800000, 'RESI-KAC-B01');

        // Isolasi 2 cabang: SupplierPaymentForm::buildUnpaidItems hanya menampilkan resi cabang terkait
        $unpaidA = SupplierPaymentForm::buildUnpaidItems($this->shippingVendor->id, $this->branchA->id);
        $unpaidB = SupplierPaymentForm::buildUnpaidItems($this->shippingVendor->id, $this->branchB->id);
        $this->assertCount(3, $unpaidA);
        $this->assertCount(1, $unpaidB);
        $this->assertContains('RESI-KAC-A01', array_column($unpaidA, 'shipping_receipt_no'));
        $this->assertNotContains('RESI-KAC-B01', array_column($unpaidA, 'shipping_receipt_no'));
        $this->assertSame('RESI-KAC-B01', $unpaidB[0]['shipping_receipt_no']);

        // Laporan Hutang Usaha mendukung pencarian berdasarkan No. Resi
        $apSearch = app(GenerateAccountsPayableReport::class)->execute(
            now()->toDateString(),
            $this->branchA->id,
            $this->shippingVendor->id,
            'all',
            'detail_invoice',
            'RESI-KAC-A01'
        );
        $this->assertCount(1, $apSearch['invoices']);
        $this->assertSame('RESI-KAC-A01', $apSearch['invoices'][0]['shipping_receipt_no']);

        // 3. KASUS A — Aktual > Estimasi (1.050.000 vs 1.000.000 -> selisih +50.000 Debit 511201001)
        $debtBeforeA = (int) $this->shippingVendor->fresh()->outstanding_debt;
        $payOver = app(CreateSupplierPayment::class)->execute([
            'payment_date' => now()->toDateString(),
            'supplier_id' => $this->shippingVendor->id,
            'branch_id' => $this->branchA->id,
            'account_id' => $this->bankA->id,
            'payment_method' => 'Bank Transfer',
            'status' => 'posted',
            'items' => [
                [
                    'is_selected' => true,
                    'purchase_transaction_id' => $ptA1->id,
                    'item_type' => SupplierPaymentItem::TYPE_SHIPPING,
                    'amount_due' => 1000000,
                    'amount_paid' => 1050000,
                ],
            ],
        ]);

        $itemOver = $payOver->items()->firstOrFail();
        $this->assertSame(50000, (int) $itemOver->adjustment_amount);
        $this->assertTrue((bool) $itemOver->is_final_settlement);
        $this->assertSame(0, $ptA1->fresh()->getRemainingShippingUnpaidAmount());
        $this->assertSame($debtBeforeA - 1000000, (int) $this->shippingVendor->fresh()->outstanding_debt);

        $jeOver = JournalEntry::with('items.account')->findOrFail($payOver->journal_entry_id);
        $this->assertSame(1050000, (int) $jeOver->items->sum('debit'));
        $this->assertSame(1050000, (int) $jeOver->items->sum('credit'));
        $freightLineOver = $jeOver->items->first(fn ($i) => $i->account?->code === '511201001');
        $this->assertNotNull($freightLineOver);
        $this->assertSame($this->branchA->id, (int) $freightLineOver->account->branch_id);
        $this->assertSame(50000, (int) $freightLineOver->debit);
        $this->assertSame(0, (int) $freightLineOver->credit);

        // 4. KASUS B — Aktual < Estimasi + Lunas Final (950.000 vs 1.000.000 -> selisih -50.000 Kredit 511201001)
        $debtBeforeB = (int) $this->shippingVendor->fresh()->outstanding_debt;
        $payUnder = app(CreateSupplierPayment::class)->execute([
            'payment_date' => now()->toDateString(),
            'supplier_id' => $this->shippingVendor->id,
            'branch_id' => $this->branchA->id,
            'account_id' => $this->bankA->id,
            'payment_method' => 'Bank Transfer',
            'status' => 'posted',
            'items' => [
                [
                    'is_selected' => true,
                    'purchase_transaction_id' => $ptA2->id,
                    'item_type' => SupplierPaymentItem::TYPE_SHIPPING,
                    'amount_due' => 1000000,
                    'amount_paid' => 950000,
                    'is_final_settlement' => true,
                ],
            ],
        ]);

        $itemUnder = $payUnder->items()->firstOrFail();
        $this->assertSame(-50000, (int) $itemUnder->adjustment_amount);
        $this->assertTrue((bool) $itemUnder->is_final_settlement);
        $this->assertSame(0, $ptA2->fresh()->getRemainingShippingUnpaidAmount());
        $this->assertSame($debtBeforeB - 1000000, (int) $this->shippingVendor->fresh()->outstanding_debt);

        $jeUnder = JournalEntry::with('items.account')->findOrFail($payUnder->journal_entry_id);
        $this->assertSame(1000000, (int) $jeUnder->items->sum('debit'));
        $this->assertSame(1000000, (int) $jeUnder->items->sum('credit'));
        $freightLineUnder = $jeUnder->items->first(fn ($i) => $i->account?->code === '511201001');
        $this->assertNotNull($freightLineUnder);
        $this->assertSame(0, (int) $freightLineUnder->debit);
        $this->assertSame(50000, (int) $freightLineUnder->credit);

        // 5. KASUS C — Bayar Parsial (is_final_settlement = false -> adjustment = 0, sisa masih 600.000)
        $payPartial = app(CreateSupplierPayment::class)->execute([
            'payment_date' => now()->toDateString(),
            'supplier_id' => $this->shippingVendor->id,
            'branch_id' => $this->branchA->id,
            'account_id' => $this->bankA->id,
            'payment_method' => 'Bank Transfer',
            'status' => 'posted',
            'items' => [
                [
                    'is_selected' => true,
                    'purchase_transaction_id' => $ptA3->id,
                    'item_type' => SupplierPaymentItem::TYPE_SHIPPING,
                    'amount_due' => 1000000,
                    'amount_paid' => 400000,
                    'is_final_settlement' => false,
                ],
            ],
        ]);
        $this->assertSame(0, (int) $payPartial->items()->firstOrFail()->adjustment_amount);
        $this->assertSame(600000, $ptA3->fresh()->getRemainingShippingUnpaidAmount());

        // 6. KASUS D — Cancel/Rollback mengembalikan saldo hutang & sisa tagihan secara tepat
        $debtBeforeCancel = (int) $this->shippingVendor->fresh()->outstanding_debt;
        app(CancelSupplierPayment::class)->execute($payUnder->fresh());
        $this->assertSame($debtBeforeCancel + 1000000, (int) $this->shippingVendor->fresh()->outstanding_debt);
        $this->assertSame(1000000, $ptA2->fresh()->getRemainingShippingUnpaidAmount());

        // 7. Isolasi COA 511201001 Cabang B: pelunasan selisih di Cabang B memakai akun Cabang B
        $payBranchB = app(CreateSupplierPayment::class)->execute([
            'payment_date' => now()->toDateString(),
            'supplier_id' => $this->shippingVendor->id,
            'branch_id' => $this->branchB->id,
            'account_id' => $this->bankB->id,
            'payment_method' => 'Bank Transfer',
            'status' => 'posted',
            'items' => [
                [
                    'is_selected' => true,
                    'purchase_transaction_id' => $ptB1->id,
                    'item_type' => SupplierPaymentItem::TYPE_SHIPPING,
                    'amount_due' => 800000,
                    'amount_paid' => 825000,
                ],
            ],
        ]);
        $jeB = JournalEntry::with('items.account')->findOrFail($payBranchB->journal_entry_id);
        $freightLineB = $jeB->items->first(fn ($i) => $i->account?->code === '511201001');
        $this->assertNotNull($freightLineB);
        $this->assertSame($this->branchB->id, (int) $freightLineB->account->branch_id);
        $this->assertSame(25000, (int) $freightLineB->debit);
    }
}
