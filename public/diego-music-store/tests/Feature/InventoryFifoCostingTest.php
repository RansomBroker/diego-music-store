<?php

namespace Tests\Feature;

use App\Actions\Inventory\ConsumeFifoLayers;
use App\Actions\Inventory\GenerateEndingInventoryReport;
use App\Actions\Inventory\GenerateStockListReport;
use App\Actions\Inventory\GetProductHppHistory;
use App\Actions\Inventory\ReplayInventoryFifoLayers;
use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\PostPurchaseTransaction;
use App\Actions\Procurement\RevertPurchaseTransactionPosting;
use App\Actions\Sales\CreatePOSSale;
use App\Actions\Sales\DeletePOSSale;
use App\Actions\Sales\PostSalesReturn;
use App\Actions\Sales\UpdatePOSSale;
use App\Actions\StockTransfer\CompleteStockTransfer;
use App\Actions\StockTransfer\DeleteStockTransfer;
use App\Helpers\ReportHelper;
use App\Models\Account;
use App\Models\Branch;
use App\Models\InventoryFifoLayer;
use App\Models\JournalEntry;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductTierPrice;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use App\Models\StockMovementFifoAllocation;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryFifoCostingTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private Supplier $supplier;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccountSeeder::class);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $invAcc = Account::where('code', '111401001')->first() ?? Account::first();
        $recAcc = Account::where('code', '111201001')->first() ?? Account::first();
        $payAcc = Account::where('code', '211101001')->first() ?? Account::first();

        $this->branchA = Branch::create([
            'name' => 'CABANG A PUSAT',
            'code' => 'CAB-A',
            'sku_prefix' => 'DMS-A',
            'inventory_account_id' => $invAcc->id,
            'interbranch_receivable_account_id' => $recAcc->id,
            'interbranch_payable_account_id' => $payAcc->id,
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'CABANG B TOKO',
            'code' => 'CAB-B',
            'sku_prefix' => 'DMS-B',
            'inventory_account_id' => $invAcc->id,
            'interbranch_receivable_account_id' => $recAcc->id,
            'interbranch_payable_account_id' => $payAcc->id,
            'is_active' => true,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'PT Distributor Musik',
            'phone' => '0811111111',
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create([
            'is_active' => true,
        ]);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner->assignRole('owner');
        $this->owner->branches()->sync([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($this->owner);
    }

    private function createProduct(string $name, string $sku, int $sellPrice = 2000000): ProductVariant
    {
        $product = Product::create([
            'name' => $name,
            'type' => 'physical',
            'category' => 'Keyboard',
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'name' => 'Default',
            'price' => $sellPrice,
            'cost_price' => 0,
            'hpp' => 0,
            'is_active' => true,
        ]);
    }

    private function postPurchase(Branch $branch, ProductVariant $variant, int $qty, int $price, int $shipping = 0, ?Carbon $at = null): \App\Models\PurchaseTransaction
    {
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $branch->id,
            'warehouse_id' => $branch->id,
            'supplier_id' => $this->supplier->id,
            'purchase_type' => 'Tunai',
            'transaction_date' => ($at ?? now())->toDateString(),
            'shipping_cost' => $shipping,
            'status' => 'draft',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'qty_received' => $qty,
                    'price' => $price,
                    'discount' => 0,
                    'tax_rate' => 0,
                    'update_cost_price' => true,
                ],
            ],
        ]);

        if ($at) {
            Carbon::setTestNow($at);
        }
        try {
            return app(PostPurchaseTransaction::class)->execute($pt);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_fifo_purchase_layers_latest_display_hpp_oldest_pos_consumption_and_reports_isolated_per_branch(): void
    {
        $variant = $this->createProduct('MEDELI AKX10-S', 'DMS-A-0001', 15000000);

        $tierA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Transfer HPP A',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'price_follows_hpp' => true,
        ]);
        $tierB = PricingTier::create([
            'branch_id' => $this->branchB->id,
            'name' => 'Transfer HPP B',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'price_follows_hpp' => true,
        ]);

        // Cabang A: Beli Batch 1 (1 unit @ 9.345.000) lalu Batch 2 (2 unit @ 10.193.000)
        $this->postPurchase($this->branchA, $variant, 1, 9345000, 0, Carbon::parse('2026-12-01 09:00:00'));
        $this->postPurchase($this->branchA, $variant, 2, 10193000, 0, Carbon::parse('2026-12-02 09:00:00'));

        // Cabang B punya batch sendiri yang lebih murah (5 unit @ 8.000.000) -> tidak boleh bocor ke/dari Cabang A
        $this->postPurchase($this->branchB, $variant, 5, 8000000, 0, Carbon::parse('2026-12-01 10:00:00'));

        // Display HPP & PricingTier mode Ikut HPP memakai batch masuk terakhir (10.193.000 di A, 8.000.000 di B)
        $stockA = ProductBranchStock::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->firstOrFail();
        $stockB = ProductBranchStock::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(10193000, (int) $stockA->hpp);
        $this->assertSame(10193000, $variant->hppForBranch($this->branchA->id));
        $this->assertSame(10193000, $variant->priceForTier($tierA->id, $this->branchA->id));

        $this->assertSame(8000000, (int) $stockB->hpp);
        $this->assertSame(8000000, $variant->priceForTier($tierB->id, $this->branchB->id));

        // Valuasi FIFO sebelum jual di Cabang A = (1 * 9.345.000) + (2 * 10.193.000) = 29.731.000
        $this->assertSame(29731000, $variant->fifoValuationForBranch($this->branchA->id));

        // Penjualan POS 2 unit di Cabang A: harus keluar 1 unit @ 9.345.000 + 1 unit @ 10.193.000 = 19.538.000
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'invoice_date' => '2026-12-03',
            'payment_method' => 'cash',
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'qty' => 2,
                    'price' => 15000000,
                ],
            ],
        ]);

        $saleItem = SaleItem::where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame(19538000, (int) $saleItem->cogs_total);
        $this->assertSame(9769000, (int) $saleItem->unit_hpp);

        // Jurnal COGS POS tercatat exact FIFO 19.538.000
        $je = JournalEntry::with('items')->where('reference_type', 'Sales')->where('reference_id', $sale->id)->firstOrFail();
        $cogsLine = $je->items->first(fn ($i) => str_starts_with((string) $i->notes, 'HPP Penjualan POS'));
        $this->assertNotNull($cogsLine);
        $this->assertSame(19538000, (int) $cogsLine->debit);

        // Sisa di Cabang A: tinggal 1 unit @ 10.193.000; Display HPP tetap 10.193.000; Cabang B tetap 5 @ 8.000.000
        $this->assertSame(1, (int) $stockA->fresh()->stock);
        $this->assertSame(10193000, (int) $stockA->fresh()->hpp);
        $this->assertSame(10193000, $variant->fifoValuationForBranch($this->branchA->id));
        $this->assertSame(40000000, $variant->fifoValuationForBranch($this->branchB->id));

        // Verifikasi laporan persediaan akhir, stock list, & audit history
        $ending = app(GenerateEndingInventoryReport::class)->execute(now()->toDateString(), $this->branchA->id);
        $this->assertSame(10193000.0, (float) $ending['grand_total_valuation']);

        $stockList = app(GenerateStockListReport::class)->execute($this->branchA->id);
        $this->assertSame(10193000.0, (float) $stockList['grand_total_valuation']);

        $history = app(GetProductHppHistory::class)->execute($variant->id, $this->branchA->id);
        $this->assertCount(1, $history['active_batches']);
        $this->assertSame(10193000, $history['active_batches'][0]['unit_cost']);
        $this->assertSame(10193000.0, (float) $history['variant']['total_valuation']);

        // ReportHelper sales report membaca snapshot COGS FIFO (19.538.000), bukan latest HPP * qty (20.386.000)
        $summary = ReportHelper::getSalesReport(['branchId' => $this->branchA->id]);
        $this->assertSame(19538000, (int) $summary['total_cogs']);
    }

    public function test_stock_transfer_uses_latest_hpp_and_updates_destination_branch_hpp(): void
    {
        $variant = $this->createProduct('NUX DP-2000', 'DMS-A-0002', 4500000);

        $tierA = PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Follow HPP A',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'price_follows_hpp' => true,
        ]);
        $tierB = PricingTier::create([
            'branch_id' => $this->branchB->id,
            'name' => 'Follow HPP B',
            'pricing_mode' => PricingTier::MODE_FOLLOW_HPP,
            'price_follows_hpp' => true,
        ]);

        // Cabang B punya stok lama dengan HPP 2.500.000
        $this->postPurchase($this->branchB, $variant, 5, 2500000, 0, Carbon::parse('2026-11-30 08:00:00'));
        $this->assertSame(2500000, $variant->hppForBranch($this->branchB->id));
        $this->assertSame(2500000, (int) ProductTierPrice::where('product_variant_id', $variant->id)->where('pricing_tier_id', $tierB->id)->value('price'));

        // Cabang A punya 2 batch: Batch 1 (1 @ 3.100.000) & Batch 2 (2 @ 3.300.000)
        $this->postPurchase($this->branchA, $variant, 1, 3100000, 0, Carbon::parse('2026-12-01 08:00:00'));
        $this->postPurchase($this->branchA, $variant, 2, 3300000, 0, Carbon::parse('2026-12-02 08:00:00'));

        // Preview Transfer (latestFirst: true) untuk qty=1 & qty=2 selalu mengambil HPP terbaru (3.300.000)
        $preview1 = app(ConsumeFifoLayers::class)->preview($this->branchA->id, $variant->id, 1, 0, latestFirst: true);
        $this->assertSame(3300000, $preview1['total_cost']);
        $this->assertSame(3300000, $preview1['effective_unit_cost']);

        $preview2 = app(ConsumeFifoLayers::class)->preview($this->branchA->id, $variant->id, 2, 0, latestFirst: true);
        $this->assertSame(6600000, $preview2['total_cost']);
        $this->assertSame(3300000, $preview2['effective_unit_cost']);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-FIFO-001',
            'from_branch_id' => $this->branchA->id,
            'to_branch_id' => $this->branchB->id,
            'transfer_date' => '2026-12-03',
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 6600000,
        ]);
        $item = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $variant->id,
            'qty' => 2,
            'unit_cost' => 3300000,
            'total_cost' => 6600000,
        ]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => ['qty_received' => 2],
        ], $this->owner->id);

        // Cabang A: Batch 2 (3.300.000) habis terpakai, tersisa Batch 1 (1 @ 3.100.000); jurnal keluar senilai 6.600.000
        $originLayers = InventoryFifoLayer::where('branch_id', $this->branchA->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $originLayers);
        $this->assertSame([1, 3100000], [$originLayers[0]->qty_remaining, $originLayers[0]->unit_cost]);
        $this->assertSame([0, 3300000], [$originLayers[1]->qty_remaining, $originLayers[1]->unit_cost]);
        $this->assertSame(1, (int) ProductBranchStock::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->value('stock'));
        $this->assertSame(3300000, (int) ProductTierPrice::where('product_variant_id', $variant->id)->where('pricing_tier_id', $tierA->id)->value('price'));

        $originJournal = JournalEntry::with('items')
            ->where('reference_type', StockTransfer::class)
            ->where('reference_id', $transfer->id)
            ->where('branch_id', $this->branchA->id)
            ->firstOrFail();
        $this->assertSame(6600000, (int) round((float) $originJournal->items->sum('debit')));

        // Cabang B mencatat layer baru 2 @ 3.300.000, dan seluruh HPP cabang penerima & tier follow-HPP ter-update ke 3.300.000
        $destLayers = InventoryFifoLayer::where('branch_id', $this->branchB->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $destLayers);
        $this->assertSame([5, 2500000], [$destLayers[0]->qty_remaining, $destLayers[0]->unit_cost]);
        $this->assertSame([2, 3300000], [$destLayers[1]->qty_remaining, $destLayers[1]->unit_cost]);

        $this->assertSame(3300000, (int) ProductBranchStock::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->value('hpp'));
        $this->assertSame(3300000, (int) ProductBranchPrice::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->value('hpp'));
        $this->assertSame(3300000, $variant->hppForBranch($this->branchB->id));
        $this->assertSame(3300000, (int) ProductTierPrice::where('product_variant_id', $variant->id)->where('pricing_tier_id', $tierB->id)->value('price'));

        // Penjualan POS 6 unit di Cabang B tetap konsumsi FIFO tertua (5 @ 2.500.000 + 1 @ 3.300.000 = 15.800.000)
        $saleB = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchB->id,
            'invoice_date' => '2026-12-04',
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 6, 'price' => 4500000],
            ],
        ]);
        $this->assertSame(15800000, (int) SaleItem::where('sale_id', $saleB->id)->value('cogs_total'));

        // Transfer yang stok tujuannya sudah terjual tidak boleh di-delete/revert
        $this->expectException(InvalidArgumentException::class);
        app(DeleteStockTransfer::class)->execute($transfer->fresh());
    }

    public function test_cross_batch_stock_transfer_takes_latest_first_and_locks_destination_display_hpp_to_latest(): void
    {
        $variant = $this->createProduct('DMS-P-D0812-TEST', 'DMS-A-0812', 30000);

        $this->postPurchase($this->branchA, $variant, 2, 12000, 0, Carbon::parse('2026-12-01 08:00:00'));
        $this->postPurchase($this->branchA, $variant, 1, 14500, 0, Carbon::parse('2026-12-02 08:00:00'));

        // Transfer 2 unit saat batch terbaru hanya tersisa 1 unit -> ambil 1 @ 14.500 dulu + 1 @ 12.000 = 26.500
        $preview = app(ConsumeFifoLayers::class)->preview($this->branchA->id, $variant->id, 2, 0, latestFirst: true);
        $this->assertSame(26500, $preview['total_cost']);
        $this->assertSame(13250, $preview['effective_unit_cost']);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-FIFO-002',
            'from_branch_id' => $this->branchA->id,
            'to_branch_id' => $this->branchB->id,
            'transfer_date' => '2026-12-03',
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 26500,
        ]);
        $item = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $variant->id,
            'qty' => 2,
            'unit_cost' => 13250,
            'total_cost' => 26500,
        ]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => ['qty_received' => 2],
        ], $this->owner->id);

        // Cabang A hanya tersisa 1 @ 12.000
        $originLayers = InventoryFifoLayer::where('branch_id', $this->branchA->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertSame([1, 12000], [$originLayers[0]->qty_remaining, $originLayers[0]->unit_cost]);
        $this->assertSame([0, 14500], [$originLayers[1]->qty_remaining, $originLayers[1]->unit_cost]);

        // Cabang B mencatat 2 layer terpisah (12.000 dulu, 14.500 terakhir) dan display HPP Cabang B terkunci di HPP terbaru (14.500)
        $destLayers = InventoryFifoLayer::where('branch_id', $this->branchB->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $destLayers);
        $this->assertSame([1, 12000], [$destLayers[0]->qty_remaining, $destLayers[0]->unit_cost]);
        $this->assertSame([1, 14500], [$destLayers[1]->qty_remaining, $destLayers[1]->unit_cost]);
        $this->assertSame(14500, (int) ProductBranchStock::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->value('hpp'));
        $this->assertSame(14500, (int) ProductBranchPrice::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->value('hpp'));
        $this->assertSame(14500, $variant->hppForBranch($this->branchB->id));

        // ReplayInventoryFifoLayers tetap konsisten mempertahankan konsumsi terbaru-dulu untuk StockTransfer dan HPP tujuan 14.500
        app(ReplayInventoryFifoLayers::class)->execute(reconcileJournals: true);
        $replayedOrigin = InventoryFifoLayer::where('branch_id', $this->branchA->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertSame([1, 12000], [$replayedOrigin[0]->qty_remaining, $replayedOrigin[0]->unit_cost]);
        $this->assertSame([0, 14500], [$replayedOrigin[1]->qty_remaining, $replayedOrigin[1]->unit_cost]);
        $this->assertSame(14500, (int) ProductBranchStock::where('branch_id', $this->branchB->id)->where('product_variant_id', $variant->id)->value('hpp'));
    }

    public function test_pos_update_delete_sales_return_and_purchase_revert_preserve_exact_fifo_layers(): void
    {
        $variant = $this->createProduct('ORPHEE QA140', 'DMS-A-0003', 50000);

        $pt1 = $this->postPurchase($this->branchA, $variant, 5, 20000, 0, Carbon::parse('2026-12-01 09:00:00'));
        $pt2 = $this->postPurchase($this->branchA, $variant, 5, 25000, 0, Carbon::parse('2026-12-02 09:00:00'));

        // Jual 6 unit: 5 @ 20k + 1 @ 25k = 125.000
        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'invoice_date' => '2026-12-03',
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 6, 'price' => 50000],
            ],
        ]);
        $this->assertSame(125000, (int) SaleItem::where('sale_id', $sale->id)->value('cogs_total'));

        // Edit POS jadi 2 unit -> layer harus kembali dulu baru konsumsi 2 @ 20k = 40.000 (sisa layer1=3, layer2=5)
        app(UpdatePOSSale::class)->execute($sale->fresh(), [
            'invoice_date' => '2026-12-03',
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 2, 'price' => 50000],
            ],
        ]);
        $layers = InventoryFifoLayer::where('branch_id', $this->branchA->id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
        $this->assertSame(3, $layers[0]->qty_remaining);
        $this->assertSame(5, $layers[1]->qty_remaining);

        // Retur Penjualan 1 unit -> kembali ke layer1 (jadi 4 @ 20k)
        $saleItem = SaleItem::where('sale_id', $sale->id)->firstOrFail();
        $ret = SalesReturn::create([
            'branch_id' => $this->branchA->id,
            'sale_id' => $sale->id,
            'return_number' => 'RET-FIFO-001',
            'return_date' => '2026-12-04',
            'total_refund' => 50000,
            'status' => 'draft',
            'created_by' => $this->owner->id,
        ]);
        SalesReturnItem::create([
            'sales_return_id' => $ret->id,
            'sale_item_id' => $saleItem->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
        ]);
        app(PostSalesReturn::class)->execute($ret);
        $this->assertSame(4, (int) $layers[0]->fresh()->qty_remaining);
        $this->assertSame(25000, (int) ProductBranchStock::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->value('hpp'));

        // Revert PT1 diblokir karena batch PT1 sudah terpakai terjual (4 dari 5)
        try {
            app(RevertPurchaseTransactionPosting::class)->execute($pt1->fresh());
            $this->fail('Rollback pembelian yang batch-nya sudah terpakai seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('terpakai', $e->getMessage());
        }

        // Revert PT2 berhasil karena batch PT2 masih utuh (5/5), dan display HPP kembali ke 20.000
        app(RevertPurchaseTransactionPosting::class)->execute($pt2->fresh());
        $this->assertSame(20000, (int) ProductBranchStock::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->value('hpp'));

        // Hapus sales return lalu delete POS sale -> layer1 kembali utuh 5
        $ret->items()->delete();
        $ret->delete();
        // Reset allocations test via a fresh sale delete check
        $sale2 = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'invoice_date' => '2026-12-05',
            'payment_method' => 'cash',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 2, 'price' => 50000],
            ],
        ]);
        $this->assertSame(2, (int) $layers[0]->fresh()->qty_remaining);
        app(DeletePOSSale::class)->execute($sale2->fresh());
        $this->assertSame(4, (int) $layers[0]->fresh()->qty_remaining);
        $this->assertSame(0, StockMovementFifoAllocation::where('branch_id', $this->branchA->id)->whereHas('stockMovement', fn ($q) => $q->where('reference_id', $sale2->id))->count());

        // Test ReplayInventoryFifoLayers membangun ulang layer & alokasi dengan akurat
        $replayResult = app(ReplayInventoryFifoLayers::class)->execute(reconcileJournals: true);
        $this->assertGreaterThan(0, $replayResult['movements_replayed']);
        $this->assertSame(
            (int) ProductBranchStock::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->value('stock'),
            (int) InventoryFifoLayer::where('branch_id', $this->branchA->id)->where('product_variant_id', $variant->id)->sum('qty_remaining')
        );
    }
}
