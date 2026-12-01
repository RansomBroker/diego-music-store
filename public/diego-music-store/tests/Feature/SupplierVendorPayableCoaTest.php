<?php

namespace Tests\Feature;

use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Supplier\CreateSupplier;
use App\Actions\Supplier\UpdateSupplier;
use App\Actions\SupplierPayment\ProcessSupplierPaymentComplete;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseTransaction;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierVendorPayableCoaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected Unit $unit;
    protected ProductVariant $variant;
    protected Account $bankAccount;
    protected Account $otherPayableAccount;
    protected Account $shippingPayableAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->branch = Branch::create([
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Pusat',
            'phone' => '081234',
            'is_active' => true,
        ]);

        $this->unit = Unit::create([
            'name' => 'Pcs',
            'code' => 'PCS',
            'conversion_factor' => 1,
        ]);

        $product = Product::create([
            'name' => 'Kabel Audio',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'KBL-01',
            'name' => '1m',
            'price' => 100000,
            'cost_price' => 50000,
            'hpp' => 50000,
            'is_active' => true,
        ]);

        $this->bankAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111201001',
            'name' => 'BANK BCA',
            'classification' => 'asset',
            'is_active' => true,
        ]);

        Account::create([
            'branch_id' => $this->branch->id,
            'code' => '111401001',
            'name' => 'PERSEDIAAN BARANG DAGANG',
            'classification' => 'asset',
            'is_active' => true,
        ]);

        Account::create([
            'branch_id' => $this->branch->id,
            'code' => '211101001',
            'name' => 'HUTANG DAGANG',
            'classification' => 'liability',
            'is_active' => true,
        ]);

        $this->otherPayableAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => Supplier::PAYABLE_CODE_OTHER,
            'name' => 'HUTANG LAIN LAIN',
            'classification' => 'liability',
            'is_active' => true,
        ]);

        $this->shippingPayableAccount = Account::create([
            'branch_id' => $this->branch->id,
            'code' => Supplier::PAYABLE_CODE_SHIPPING,
            'name' => 'HUTANG ONGKIR',
            'classification' => 'liability',
            'is_active' => true,
        ]);
    }

    public function test_vendor_defaults_to_hutang_lain_lain_and_can_switch_to_hutang_ongkir(): void
    {
        $vendor = app(CreateSupplier::class)->execute([
            'name' => 'Vendor Ekspedisi Jaya',
            'status' => Supplier::STATUS_VENDOR,
        ]);

        $this->assertSame(Supplier::PAYABLE_CODE_OTHER, $vendor->payable_account_code);
        $this->assertSame(Supplier::PAYABLE_CODE_OTHER, $vendor->resolvePayableAccountCode());

        $vendor = app(UpdateSupplier::class)->execute($vendor, [
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        $this->assertSame(Supplier::PAYABLE_CODE_SHIPPING, $vendor->payable_account_code);
        $this->assertSame('HUTANG ONGKIR', $vendor->resolvePayableAccountName());

        // Switching to SUPPLIER clears payable_account_code and resolves to 211101001 HUTANG DAGANG
        $vendor = app(UpdateSupplier::class)->execute($vendor, [
            'status' => Supplier::STATUS_SUPPLIER,
        ]);

        $this->assertNull($vendor->payable_account_code);
        $this->assertSame(Supplier::PAYABLE_CODE_TRADE, $vendor->resolvePayableAccountCode());
    }

    public function test_vendor_with_hutang_ongkir_posts_purchase_and_payment_to_211601002(): void
    {
        $vendor = app(CreateSupplier::class)->execute([
            'name' => 'JNE Cargo Vendor',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        $pt = app(CreatePurchaseTransaction::class)->execute([
            'supplier_id' => $vendor->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-12-01',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 4,
                    'price' => 50000,
                ],
            ],
        ]);

        $ptJournal = $pt->journalEntry()->with('items')->first();
        $this->assertNotNull($ptJournal);
        $creditItem = $ptJournal->items->firstWhere('credit', '>', 0);
        $this->assertSame($this->shippingPayableAccount->id, $creditItem->account_id);
        $this->assertSame(200000, (int) $creditItem->credit);

        // Now pay the vendor via SupplierPayment -> should debit 211601002 HUTANG ONGKIR
        $payment = SupplierPayment::create([
            'payment_no' => 'SP-TEST-001',
            'supplier_id' => $vendor->id,
            'branch_id' => $this->branch->id,
            'account_id' => $this->bankAccount->id,
            'payment_date' => '2026-12-01',
            'payment_method' => 'Transfer',
            'total_amount' => 200000,
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        SupplierPaymentItem::create([
            'supplier_payment_id' => $payment->id,
            'purchase_transaction_id' => $pt->id,
            'amount_paid' => 200000,
        ]);

        app(ProcessSupplierPaymentComplete::class)->execute($payment);

        $payJournal = $payment->fresh()->journalEntry()->with('items')->first();
        $this->assertNotNull($payJournal);
        $debitItem = $payJournal->items->firstWhere('debit', '>', 0);
        $this->assertSame($this->shippingPayableAccount->id, $debitItem->account_id);
        $this->assertSame(200000, (int) $debitItem->debit);
    }

    public function test_third_party_shipping_in_po_and_purchase_uses_selected_vendor_coa_automatically(): void
    {
        $supplier = app(CreateSupplier::class)->execute([
            'name' => 'PT Supplier Barang Utama',
            'status' => Supplier::STATUS_SUPPLIER,
        ]);

        $shippingVendor = app(CreateSupplier::class)->execute([
            'name' => 'Vendor Ekspedisi Ongkir',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        $otherVendor = app(CreateSupplier::class)->execute([
            'name' => 'Vendor Umum Lainnya',
            'status' => Supplier::STATUS_VENDOR,
            // defaults to 211601001 HUTANG LAIN LAIN
        ]);

        // 1. Create PO with third_party shipping linked to shippingVendor (211601002)
        $po = app(\App\Actions\Procurement\CreatePurchaseOrder::class)->execute([
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'order_date' => '2026-12-01',
            'status' => 'approved',
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $shippingVendor->id,
            'other_cost' => 150000,
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'quantity' => 2,
                    'price' => 50000,
                ],
            ],
        ]);

        $this->assertSame($shippingVendor->id, $po->shipping_vendor_id);
        $this->assertSame('Vendor Ekspedisi Ongkir', $po->shipping_carrier_name);
        $this->assertSame($this->shippingPayableAccount->id, $po->shipping_payment_account_id);

        // 2. Post PurchaseTransaction using shippingVendor -> credits 211601002 HUTANG ONGKIR
        $pt1 = app(CreatePurchaseTransaction::class)->execute([
            'po_id' => $po->id,
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-12-01',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $shippingVendor->id,
            'shipping_cost' => 150000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_po' => 2,
                    'qty_received' => 2,
                    'price' => 50000,
                ],
            ],
        ]);

        $journal1 = $pt1->journalEntry()->with('items')->first();
        $shippingCredit1 = $journal1->items->firstWhere('account_id', $this->shippingPayableAccount->id);
        $this->assertNotNull($shippingCredit1);
        $this->assertSame(150000, (int) $shippingCredit1->credit);

        // 3. Post PurchaseTransaction using otherVendor (default 211601001) -> credits 211601001 HUTANG LAIN LAIN
        $pt2 = app(CreatePurchaseTransaction::class)->execute([
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-12-01',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $otherVendor->id,
            'shipping_cost' => 75000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 1,
                    'price' => 50000,
                ],
            ],
        ]);

        $journal2 = $pt2->journalEntry()->with('items')->first();
        $shippingCredit2 = $journal2->items->firstWhere('account_id', $this->otherPayableAccount->id);
        $this->assertNotNull($shippingCredit2);
        $this->assertSame(75000, (int) $shippingCredit2->credit);

        // 4. Verify shipping vendor payable appears in SupplierPaymentForm & AccountsPayableReport, and settles cleanly
        $this->assertSame(150000, (int) $shippingVendor->fresh()->outstanding_debt);
        $this->assertSame(150000, $pt1->fresh()->getRemainingShippingUnpaidAmount());

        $unpaidForShippingVendor = \App\Filament\Resources\SupplierPayments\Schemas\SupplierPaymentForm::buildUnpaidItems(
            $shippingVendor->id,
            $this->branch->id
        );
        $this->assertCount(1, $unpaidForShippingVendor);
        $this->assertSame(\App\Models\SupplierPaymentItem::TYPE_SHIPPING, $unpaidForShippingVendor[0]['item_type']);
        $this->assertSame(150000, $unpaidForShippingVendor[0]['amount_due']);

        $apBefore = app(\App\Actions\Procurement\GenerateAccountsPayableReport::class)->execute(
            asOfDate: '2026-12-01',
            branchId: $this->branch->id,
            supplierId: $shippingVendor->id
        );
        $this->assertSame(1, $apBefore['total_invoices']);
        $this->assertSame(150000.0, (float) $apBefore['total_unpaid']);

        // Settle via CreateSupplierPayment (same feature as normal SupplierPayment)
        $shippingPayment = app(\App\Actions\SupplierPayment\CreateSupplierPayment::class)->execute([
            'payment_date' => '2026-12-01',
            'supplier_id' => $shippingVendor->id,
            'branch_id' => $this->branch->id,
            'account_id' => $this->bankAccount->id,
            'payment_method' => 'Bank Transfer',
            'status' => 'posted',
            'items' => [
                [
                    'is_selected' => true,
                    'purchase_transaction_id' => $pt1->id,
                    'item_type' => \App\Models\SupplierPaymentItem::TYPE_SHIPPING,
                    'amount_due' => 150000,
                    'amount_paid' => 150000,
                ],
            ],
        ]);

        // Journal debits 211601002 HUTANG ONGKIR and credits BANK BCA
        $shipPayJournal = $shippingPayment->fresh()->journalEntry()->with('items')->first();
        $this->assertNotNull($shipPayJournal);
        $shipDebit = $shipPayJournal->items->firstWhere('debit', '>', 0);
        $this->assertSame($this->shippingPayableAccount->id, $shipDebit->account_id);
        $this->assertSame(150000, (int) $shipDebit->debit);

        // Shipping vendor debt is now 0, AP report for shippingVendor is empty, while goods supplier invoice (100,000) is untouched
        $this->assertSame(0, (int) $shippingVendor->fresh()->outstanding_debt);
        $this->assertSame(0, $pt1->fresh()->getRemainingShippingUnpaidAmount());
        $this->assertSame(100000, $pt1->fresh()->getRemainingUnpaidAmount());

        $apAfter = app(\App\Actions\Procurement\GenerateAccountsPayableReport::class)->execute(
            asOfDate: '2026-12-01',
            branchId: $this->branch->id,
            supplierId: $shippingVendor->id
        );
        $this->assertSame(0, $apAfter['total_invoices']);
        $this->assertSame(0.0, (float) $apAfter['total_unpaid']);
    }

    public function test_editing_legacy_posted_purchase_moves_shipping_credit_from_bank_bca_to_vendor_coa(): void
    {
        $supplier = app(CreateSupplier::class)->execute([
            'name' => 'PT Sumber Jaya Musik',
            'status' => Supplier::STATUS_SUPPLIER,
        ]);

        $vendor = app(CreateSupplier::class)->execute([
            'name' => 'KARYA AGUNG PERKASA',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        // Simulate legacy posted transaction where third-party shipping credited BANK BCA directly (no shipping_vendor_id)
        $legacyPt = app(CreatePurchaseTransaction::class)->execute([
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-11-16',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'shipping_borne_by' => 'third_party',
            'shipping_carrier_name' => 'KARYA AGUNG PERKASA',
            'shipping_payment_account_id' => $this->bankAccount->id,
            'shipping_cost' => 1995000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 10,
                    'price' => 50000,
                ],
            ],
        ]);

        // Legacy state: journal credited BANK BCA, vendor debt is 0
        $oldJournal = $legacyPt->journalEntry()->with('items')->first();
        $this->assertNotNull($oldJournal->items->firstWhere('account_id', $this->bankAccount->id));
        $this->assertSame(0, (int) $vendor->fresh()->outstanding_debt);

        // User edits & saves with backfilled/selected shipping_vendor_id -> COA moves from BANK BCA to 211601002 HUTANG ONGKIR
        $updatedPt = app(\App\Actions\Procurement\UpdatePurchaseTransaction::class)->execute($legacyPt, [
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-11-16',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $vendor->id,
            'shipping_cost' => 1995000,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $this->variant->id,
                    'unit_id' => $this->unit->id,
                    'qty_received' => 10,
                    'price' => 50000,
                ],
            ],
        ]);

        $newJournal = $updatedPt->journalEntry()->with('items')->first();
        $this->assertNull($newJournal->items->firstWhere('account_id', $this->bankAccount->id));
        $shippingCredit = $newJournal->items->firstWhere('account_id', $this->shippingPayableAccount->id);
        $this->assertNotNull($shippingCredit);
        $this->assertSame(1995000, (int) $shippingCredit->credit);
        $this->assertSame(1995000, (int) $vendor->fresh()->outstanding_debt);
    }

    public function test_multi_item_shipping_attribution_absorbs_rounding_remainder_for_exact_journal_balance(): void
    {
        $supplier = app(CreateSupplier::class)->execute([
            'name' => 'PT Multi Item Supplier',
            'status' => Supplier::STATUS_SUPPLIER,
        ]);

        $vendor = app(CreateSupplier::class)->execute([
            'name' => 'Ekspedisi Rounding Test',
            'status' => Supplier::STATUS_VENDOR,
            'payable_account_code' => Supplier::PAYABLE_CODE_SHIPPING,
        ]);

        // Exact 4-item proportions that previously lost Rp 1 via per-line round()
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'supplier_id' => $supplier->id,
            'branch_id' => $this->branch->id,
            'transaction_date' => '2026-12-01',
            'purchase_type' => PurchaseTransaction::TYPE_KREDIT,
            'shipping_borne_by' => 'third_party',
            'shipping_vendor_id' => $vendor->id,
            'shipping_cost' => 1995000,
            'status' => 'posted',
            'items' => [
                ['product_variant_id' => $this->variant->id, 'unit_id' => $this->unit->id, 'qty_received' => 1, 'price' => 37758000],
                ['product_variant_id' => $this->variant->id, 'unit_id' => $this->unit->id, 'qty_received' => 1, 'price' => 38430000],
                ['product_variant_id' => $this->variant->id, 'unit_id' => $this->unit->id, 'qty_received' => 1, 'price' => 20052000],
                ['product_variant_id' => $this->variant->id, 'unit_id' => $this->unit->id, 'qty_received' => 1, 'price' => 9100000],
            ],
        ]);

        $journal = $pt->journalEntry()->with('items')->first();
        $this->assertNotNull($journal);
        $this->assertSame(107335000, (int) $journal->items->sum('debit'));
        $this->assertSame(107335000, (int) $journal->items->sum('credit'));
    }
}

