<?php

namespace Tests\Feature;

use App\Actions\StockTransfer\AnalyzeStockTransferItemSkuConflict;
use App\Actions\StockTransfer\ApproveStockTransfer;
use App\Actions\StockTransfer\CompleteStockTransfer;
use App\Actions\StockTransfer\SubmitStockTransfer;
use App\Models\Account;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\SkuSequence;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTransferReceiveAndSkuResolutionTest extends TestCase
{
    use RefreshDatabase;

    private Branch $pusat;
    private Branch $cabang;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccountSeeder::class);

        $invAcc = Account::where('code', '111401001')->first() ?? Account::first();
        $recAcc = Account::where('code', '111201001')->first() ?? Account::first();
        $payAcc = Account::where('code', '211101001')->first() ?? Account::first();

        $this->pusat = Branch::create([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'code' => 'DMS-P',
            'sku_prefix' => 'DMS-P',
            'inventory_account_id' => $invAcc->id,
            'interbranch_receivable_account_id' => $recAcc->id,
            'interbranch_payable_account_id' => $payAcc->id,
            'is_active' => true,
        ]);

        $this->cabang = Branch::create([
            'name' => 'DIEGO MUSIC STORE SINGKAWANG',
            'code' => 'DMS-S',
            'sku_prefix' => 'DMS-P',
            'inventory_account_id' => $invAcc->id,
            'interbranch_receivable_account_id' => $recAcc->id,
            'interbranch_payable_account_id' => $payAcc->id,
            'is_active' => true,
        ]);

        SkuSequence::create([
            'branch_id' => $this->cabang->id,
            'prefix' => 'DMS-P',
            'last_number' => 100,
            'min_digits' => 4,
        ]);

        $this->user = User::factory()->create(['is_active' => true]);
        $this->actingAs($this->user);
    }

    private function makeVariant(string $name, string $sku, int $hpp = 1000000): ProductVariant
    {
        $product = Product::create([
            'name' => $name,
            'category' => 'Gitar',
            'type' => 'physical',
            'is_active' => true,
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'name' => 'Standard',
            'price' => $hpp + 500000,
            'cost_price' => $hpp,
            'hpp' => $hpp,
            'is_active' => true,
        ]);
    }

    public function test_approve_moves_to_in_transit_and_receive_handles_all_4_sku_rules_and_qty_discrepancies(): void
    {
        // Rule 1: SKU sama, barang sama, beda huruf/nama di cabang
        $varRule1 = $this->makeVariant('Gitar Akustik Yamaha F310', 'DMS-P-0001');
        ProductBranchStock::create(['product_variant_id' => $varRule1->id, 'branch_id' => $this->pusat->id, 'branch_sku' => 'DMS-P-0001', 'branch_product_name' => 'Gitar Akustik Yamaha F310', 'stock' => 10, 'hpp' => 1000000]);
        ProductBranchStock::create(['product_variant_id' => $varRule1->id, 'branch_id' => $this->cabang->id, 'branch_sku' => 'DMS-P-0001', 'branch_product_name' => 'gitar akustik yamaha f-310', 'stock' => 2, 'hpp' => 1000000]);

        // Rule 2: SKU sama, barang berbeda di cabang
        $varRule2Pusat = $this->makeVariant('Drum Elektrik NUX DM210', 'DMS-P-0002');
        $varRule2CabangLama = $this->makeVariant('Kabel Jack Audio 5 Meter', 'DMS-P-9902');
        ProductBranchStock::create(['product_variant_id' => $varRule2Pusat->id, 'branch_id' => $this->pusat->id, 'branch_sku' => 'DMS-P-0002', 'branch_product_name' => 'Drum Elektrik NUX DM210', 'stock' => 10, 'hpp' => 1000000]);
        $oldCabangStock = ProductBranchStock::create(['product_variant_id' => $varRule2CabangLama->id, 'branch_id' => $this->cabang->id, 'branch_sku' => 'DMS-P-0002', 'branch_product_name' => 'Kabel Jack Audio 5 Meter', 'stock' => 7, 'hpp' => 50000]);

        // Rule 3: SKU baru & barang baru (belum ada di cabang)
        $varRule3 = $this->makeVariant('Piano Digital Casio CDP-S110', 'DMS-P-0003');
        ProductBranchStock::create(['product_variant_id' => $varRule3->id, 'branch_id' => $this->pusat->id, 'branch_sku' => 'DMS-P-0003', 'branch_product_name' => 'Piano Digital Casio CDP-S110', 'stock' => 10, 'hpp' => 1000000]);

        // Rule 4: SKU sama + nama & barang sama persis
        $varRule4 = $this->makeVariant('Senar Gitar Elixir 010', 'DMS-P-0004');
        ProductBranchStock::create(['product_variant_id' => $varRule4->id, 'branch_id' => $this->pusat->id, 'branch_sku' => 'DMS-P-0004', 'branch_product_name' => 'Senar Gitar Elixir 010', 'stock' => 10, 'hpp' => 1000000]);
        ProductBranchStock::create(['product_variant_id' => $varRule4->id, 'branch_id' => $this->cabang->id, 'branch_sku' => 'DMS-P-0004', 'branch_product_name' => 'Senar Gitar Elixir 010', 'stock' => 3, 'hpp' => 1000000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-TEST-00001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->format('Y-m-d'),
            'status' => 'DRAFT',
            'total_qty' => 20,
            'total_cost' => 20000000,
        ]);

        $item1 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varRule1->id, 'qty' => 5, 'unit_cost' => 1000000, 'total_cost' => 5000000]);
        $item2 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varRule2Pusat->id, 'qty' => 5, 'unit_cost' => 1000000, 'total_cost' => 5000000]);
        $item3 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varRule3->id, 'qty' => 5, 'unit_cost' => 1000000, 'total_cost' => 5000000]);
        $item4 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varRule4->id, 'qty' => 5, 'unit_cost' => 1000000, 'total_cost' => 5000000]);

        // Submit -> Approve -> otomatis IN_TRANSIT
        app(SubmitStockTransfer::class)->execute($transfer);
        $this->assertEquals('PENDING', $transfer->fresh()->status);

        app(ApproveStockTransfer::class)->execute($transfer->fresh());
        $transfer->refresh();
        $this->assertEquals('IN_TRANSIT', $transfer->status);
        $this->assertNotNull($transfer->in_transit_at);

        // Verifikasi deteksi 4 aturan SKU
        $analyzer = app(AnalyzeStockTransferItemSkuConflict::class);
        $this->assertEquals(AnalyzeStockTransferItemSkuConflict::RULE_1_SYNC, $analyzer->execute($transfer, $item1)['rule']);
        $this->assertEquals(AnalyzeStockTransferItemSkuConflict::RULE_2_CONFLICT, $analyzer->execute($transfer, $item2)['rule']);
        $this->assertEquals(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $item3)['rule']);
        $this->assertEquals(AnalyzeStockTransferItemSkuConflict::RULE_4_EXACT, $analyzer->execute($transfer, $item4)['rule']);

        // Terima barang: item1 sync + kurang 1 (4/5), item2 separate + sesuai (5/5), item3 auto_copy + lebih 1 (6/5), item4 exact (5/5)
        app(CompleteStockTransfer::class)->execute($transfer, [
            $item1->id => ['qty_received' => 4, 'resolution' => 'sync'],
            $item2->id => ['qty_received' => 5, 'resolution' => 'separate'],
            $item3->id => ['qty_received' => 6],
            $item4->id => ['qty_received' => 5],
        ], $this->user->id);

        $transfer->refresh();
        $item1->refresh();
        $item2->refresh();
        $item3->refresh();
        $item4->refresh();

        $this->assertEquals('COMPLETED', $transfer->status);
        $this->assertEquals($this->user->id, $transfer->received_by);

        // Verifikasi Rule 1 (Sinkronisasi + temuan kurang 1)
        $this->assertEquals('synced', $item1->sku_resolution_action);
        $this->assertEquals('shortage', $item1->discrepancy_status);
        $this->assertEquals(-1, $item1->discrepancy_qty);
        $this->assertStringContainsString('kurang 1', $item1->discrepancy_note);
        $bsRule1 = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varRule1->id)->first();
        $this->assertEquals('Gitar Akustik Yamaha F310', $bsRule1->branch_product_name);
        $this->assertEquals(6, $bsRule1->stock); // 2 + 4

        // Verifikasi Rule 2 (Pisahkan: Pusat ambil alih DMS-P-0002, barang lama cabang dapat SKU baru)
        $this->assertEquals('separated', $item2->sku_resolution_action);
        $this->assertNotNull($item2->resolved_branch_sku);
        $this->assertNotEquals('DMS-P-0002', $item2->resolved_branch_sku);
        $this->assertEquals($item2->resolved_branch_sku, $oldCabangStock->fresh()->branch_sku);
        $this->assertEquals(7, $oldCabangStock->fresh()->stock); // stok barang lama tetap aman
        $newPusatStockAtCabang = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varRule2Pusat->id)->first();
        $this->assertEquals('DMS-P-0002', $newPusatStockAtCabang->branch_sku);
        $this->assertEquals(5, $newPusatStockAtCabang->stock);

        // Verifikasi Rule 3 (Auto Copy + temuan lebih 1)
        $this->assertEquals('auto_copied', $item3->sku_resolution_action);
        $this->assertEquals('excess', $item3->discrepancy_status);
        $this->assertEquals(1, $item3->discrepancy_qty);
        $this->assertStringContainsString('lebih 1', $item3->discrepancy_note);
        $bsRule3 = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varRule3->id)->first();
        $this->assertNotNull($bsRule3);
        $this->assertEquals(6, $bsRule3->stock);

        // Verifikasi Rule 4 (100% Aman + Sesuai)
        $this->assertEquals('direct', $item4->sku_resolution_action);
        $this->assertEquals('match', $item4->discrepancy_status);
        $this->assertEquals(8, ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varRule4->id)->value('stock'));
    }

    public function test_completing_transfer_computes_weighted_average_hpp_and_replaces_stale_hpp_when_old_stock_zero(): void
    {
        // Case A: Destination has 2 pcs @ 60.000, receives 8 pcs @ 75.000 => weighted HPP = (120.000 + 600.000)/10 = 72.000
        $varWeighted = $this->makeVariant('Stand Weighted HPP', 'DMS-P-W001', 75000);
        ProductBranchStock::create([
            'product_variant_id' => $varWeighted->id,
            'branch_id' => $this->pusat->id,
            'branch_sku' => 'DMS-P-W001',
            'branch_product_name' => 'Stand Weighted HPP',
            'stock' => 20,
            'hpp' => 75000,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $varWeighted->id,
            'branch_id' => $this->cabang->id,
            'branch_sku' => 'DMS-P-W001',
            'branch_product_name' => 'Stand Weighted HPP',
            'stock' => 2,
            'hpp' => 60000,
        ]);
        \App\Models\ProductBranchPrice::create([
            'product_variant_id' => $varWeighted->id,
            'branch_id' => $this->cabang->id,
            'price' => 115000,
            'cost_price' => 62000,
            'hpp' => 60000,
        ]);

        // Case B: Destination had old stock that ran out (stock=0, stale hpp=63.865), receives 10 pcs @ 71.743 => HPP = 71.743
        $varZeroOld = $this->makeVariant('Stand Zero Old Stock', 'DMS-P-D0708-T', 71743);
        ProductBranchStock::create([
            'product_variant_id' => $varZeroOld->id,
            'branch_id' => $this->pusat->id,
            'branch_sku' => 'DMS-P-D0708-T',
            'branch_product_name' => 'Stand Zero Old Stock',
            'stock' => 20,
            'hpp' => 71743,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $varZeroOld->id,
            'branch_id' => $this->cabang->id,
            'branch_sku' => 'DMS-P-D0708-T',
            'branch_product_name' => 'Stand Zero Old Stock',
            'stock' => 0,
            'hpp' => 63865,
        ]);
        \App\Models\ProductBranchPrice::create([
            'product_variant_id' => $varZeroOld->id,
            'branch_id' => $this->cabang->id,
            'price' => 110000,
            'cost_price' => 67600,
            'hpp' => 63865,
        ]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-HPP-00001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->format('Y-m-d'),
            'status' => 'IN_TRANSIT',
            'total_qty' => 18,
            'total_cost' => (8 * 75000) + (10 * 71743),
        ]);

        $itemA = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $varWeighted->id,
            'qty' => 8,
            'unit_cost' => 75000,
            'total_cost' => 600000,
        ]);
        $itemB = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $varZeroOld->id,
            'qty' => 10,
            'unit_cost' => 71743,
            'total_cost' => 717430,
        ]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $itemA->id => ['qty_received' => 8],
            $itemB->id => ['qty_received' => 10],
        ], $this->user->id);

        $stockA = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varWeighted->id)->firstOrFail();
        $priceA = \App\Models\ProductBranchPrice::where('branch_id', $this->cabang->id)->where('product_variant_id', $varWeighted->id)->firstOrFail();
        $this->assertSame(10, (int) $stockA->stock);
        $this->assertSame(75000, (int) $stockA->hpp);
        $this->assertSame(75000, (int) $priceA->hpp);
        $this->assertSame(720000, $varWeighted->fifoValuationForBranch($this->cabang->id));
        $this->assertSame(115000, (int) $priceA->price);
        $this->assertSame(62000, (int) $priceA->cost_price);

        $stockB = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varZeroOld->id)->firstOrFail();
        $priceB = \App\Models\ProductBranchPrice::where('branch_id', $this->cabang->id)->where('product_variant_id', $varZeroOld->id)->firstOrFail();
        $this->assertSame(10, (int) $stockB->stock);
        $this->assertSame(71743, (int) $stockB->hpp);
        $this->assertSame(71743, (int) $priceB->hpp);
        $this->assertSame(110000, (int) $priceB->price);
        $this->assertSame(67600, (int) $priceB->cost_price);
    }

    public function test_rule_5_duplicate_name_different_sku_supports_overwrite_incoming_sku_and_custom_name_keeping_records_separate(): void
    {
        $prodOrigin = Product::create(['name' => 'YAMAHA F310 NATURAL', 'type' => 'physical', 'is_active' => true]);
        $varOrigin = ProductVariant::create([
            'product_id' => $prodOrigin->id,
            'sku' => 'DMS-P-9100',
            'name' => 'Default',
            'price' => 1700000,
            'cost_price' => 1100000,
            'hpp' => 1100000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->pusat->id,
            'product_variant_id' => $varOrigin->id,
            'branch_sku' => 'DMS-P-9100',
            'branch_product_name' => 'YAMAHA F310 NATURAL',
            'stock' => 10,
            'hpp' => 1100000,
        ]);

        // Cabang penerima punya produk terpisah dengan nama mirip tapi SKU beda
        $prodDest = Product::create(['name' => 'Yamaha F310 Natural', 'type' => 'physical', 'is_active' => true]);
        $varDest = ProductVariant::create([
            'product_id' => $prodDest->id,
            'sku' => 'SG-0999',
            'name' => 'Default',
            'price' => 1850000,
            'cost_price' => 1200000,
            'hpp' => 1200000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->cabang->id,
            'product_variant_id' => $varDest->id,
            'branch_sku' => 'SG-0999',
            'branch_product_name' => 'Yamaha F310 Natural',
            'stock' => 2,
            'hpp' => 1200000,
        ]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-DUP-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 2200000,
        ]);
        $item = StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $varOrigin->id,
            'qty' => 2,
            'unit_cost' => 1100000,
            'total_cost' => 2200000,
        ]);

        // 1. Analyzer mendeteksi Rule 5 (Barang Duplikat: Nama Sama, Beda SKU)
        $analysis = app(AnalyzeStockTransferItemSkuConflict::class)->execute($transfer, $item);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_5_DUPLICATE_NAME, $analysis['rule']);
        $this->assertTrue($analysis['requires_action']);
        $this->assertTrue($analysis['allow_overwrite_incoming_sku']);
        $this->assertTrue($analysis['allow_overwrite_branch_sku']);

        // 2. Selesaikan dengan "Timpa dengan SKU Barang Masuk" + nama custom rapi
        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => [
                'qty_received' => 2,
                'resolution' => 'overwrite_incoming_sku',
                'resolved_name' => 'YAMAHA F310 NATURAL (RAPI)',
            ],
        ], $this->user->id);

        // Record produk/varian tetap terpisah, TIDAK membuat baris baru untuk varOrigin di Cabang B
        $this->assertDatabaseMissing('product_branch_stocks', [
            'branch_id' => $this->cabang->id,
            'product_variant_id' => $varOrigin->id,
        ]);

        // Stok masuk ke varDest (2 + 2 = 4), branch_sku disamakan ke DMS-P-9100, nama ikut custom input
        $destStock = ProductBranchStock::where('branch_id', $this->cabang->id)
            ->where('product_variant_id', $varDest->id)
            ->firstOrFail();
        $this->assertSame(4, (int) $destStock->stock);
        $this->assertSame('DMS-P-9100', $destStock->branch_sku);
        $this->assertSame('YAMAHA F310 NATURAL (RAPI)', $destStock->branch_product_name);
        $this->assertSame(1100000, (int) $destStock->hpp); // display HPP = batch masuk terbaru (1.1M)
        $this->assertSame(4600000, $varDest->fifoValuationForBranch($this->cabang->id)); // FIFO: 2*1.2M + 2*1.1M

        // 3. Transfer berikutnya setelah SKU sama -> otomatis RULE_4_EXACT (meski variant ID berbeda!)
        $destStock->update(['branch_product_name' => 'YAMAHA F310 NATURAL']);
        $transfer2 = StockTransfer::create([
            'transfer_number' => 'TRF-DUP-002',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 1,
            'total_cost' => 1100000,
        ]);
        $item2 = StockTransferItem::create([
            'stock_transfer_id' => $transfer2->id,
            'product_variant_id' => $varOrigin->id,
            'qty' => 1,
            'unit_cost' => 1100000,
            'total_cost' => 1100000,
        ]);

        $analysis2 = app(AnalyzeStockTransferItemSkuConflict::class)->execute($transfer2, $item2);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_4_EXACT, $analysis2['rule']);
        $this->assertFalse($analysis2['requires_action']);
    }

    public function test_multi_item_auto_copy_with_similar_names_and_different_numeric_models_completes_without_mid_loop_false_positive(): void
    {
        $cabangLain = Branch::create([
            'name' => 'CABANG KETIGA',
            'code' => 'DMS-K',
            'sku_prefix' => 'DMS-K',
            'inventory_account_id' => $this->cabang->inventory_account_id,
            'interbranch_receivable_account_id' => $this->cabang->interbranch_receivable_account_id,
            'interbranch_payable_account_id' => $this->cabang->interbranch_payable_account_id,
            'is_active' => true,
        ]);

        // Barang dengan nama sangat mirip (SA50C vs SA50C EQ, SA120 vs SA180 CG) yang sama-sama belum ada di cabang penerima
        $varSa120 = $this->makeVariant('SCORPION ACOUSTIC SA120', 'DMS-P-2270', 700000);
        $varSa180 = $this->makeVariant('SCORPION ACOUSTIC SA180 CG', 'DMS-P-2266', 850000);
        $varSa50 = $this->makeVariant('SCORPION ACOUSTIC SA50C', 'DMS-P-2268', 500000);
        $varSa50Eq = $this->makeVariant('SCORPION ACOUSTIC SA50C EQ', 'DMS-P-2269', 600000);

        // Barang beda tipe & ukuran numerik (QA150 10-50 vs QA160 011-052 yang sudah ada di cabang penerima)
        $varQa150 = $this->makeVariant('ORPHEE QA150 10-50', 'DMS-P-0945', 45000);
        $varQa160 = $this->makeVariant('ORPHEE QA160 011-052', 'DMS-P-0647', 48000);

        // Barang duplikat nyata dengan angka sama (010 vs 10) beda SKU -> harus tetap terdeteksi Rule 5 dan bisa keep_separate
        $varElixirOrigin = $this->makeVariant('Senar Gitar Elixir 010', 'DMS-P-8801', 120000);
        $varElixirDest = $this->makeVariant('Senar Gitar Elixir 10', 'SG-8801', 125000);

        foreach ([$varSa120, $varSa180, $varSa50, $varSa50Eq, $varQa150, $varElixirOrigin] as $v) {
            ProductBranchStock::create([
                'branch_id' => $this->pusat->id,
                'product_variant_id' => $v->id,
                'branch_sku' => $v->sku,
                'branch_product_name' => $v->product->name,
                'stock' => 10,
                'hpp' => $v->hpp,
            ]);
        }

        ProductBranchStock::create([
            'branch_id' => $this->cabang->id,
            'product_variant_id' => $varQa160->id,
            'branch_sku' => 'DMS-P-0647',
            'branch_product_name' => 'ORPHEE QA160 011-052',
            'stock' => 16,
            'hpp' => 48000,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->cabang->id,
            'product_variant_id' => $varElixirDest->id,
            'branch_sku' => 'SG-8801',
            'branch_product_name' => 'Senar Gitar Elixir 10',
            'stock' => 3,
            'hpp' => 125000,
        ]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-BATCH-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 6,
            'total_cost' => 2815000,
        ]);

        $i1 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varSa120->id, 'qty' => 1, 'unit_cost' => 700000, 'total_cost' => 700000]);
        $i2 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varSa180->id, 'qty' => 1, 'unit_cost' => 850000, 'total_cost' => 850000]);
        $i3 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varSa50->id, 'qty' => 1, 'unit_cost' => 500000, 'total_cost' => 500000]);
        $i4 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varSa50Eq->id, 'qty' => 1, 'unit_cost' => 600000, 'total_cost' => 600000]);
        $i5 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varQa150->id, 'qty' => 1, 'unit_cost' => 45000, 'total_cost' => 45000]);
        $i6 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varElixirOrigin->id, 'qty' => 1, 'unit_cost' => 120000, 'total_cost' => 120000]);

        $analyzer = app(AnalyzeStockTransferItemSkuConflict::class);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $i1)['rule']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $i2)['rule']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $i3)['rule']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $i4)['rule']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $analyzer->execute($transfer, $i5)['rule']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_5_DUPLICATE_NAME, $analyzer->execute($transfer, $i6)['rule']);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $i1->id => ['qty_received' => 1],
            $i2->id => ['qty_received' => 1],
            $i3->id => ['qty_received' => 1],
            $i4->id => ['qty_received' => 1],
            $i5->id => ['qty_received' => 1],
            $i6->id => ['qty_received' => 1, 'resolution' => 'keep_separate'],
        ], $this->user->id);

        $this->assertSame('COMPLETED', $transfer->fresh()->status);

        foreach ([$varSa120, $varSa180, $varSa50, $varSa50Eq, $varQa150, $varElixirOrigin] as $v) {
            $this->assertSame(1, (int) ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $v->id)->value('stock'));
            $this->assertSame(9, (int) ProductBranchStock::where('branch_id', $this->pusat->id)->where('product_variant_id', $v->id)->value('stock'));
            $this->assertDatabaseMissing('product_branch_stocks', [
                'branch_id' => $cabangLain->id,
                'product_variant_id' => $v->id,
            ]);
        }
    }

    public function test_trf_00004_scenario_distinguishes_gw_vs_gwc_and_na_vs_ns_without_false_positive_or_duplicate_variant_suffix(): void
    {
        $cabangKetiga = Branch::create([
            'name' => 'CABANG KETIGA ISOLASI',
            'code' => 'DMS-K3',
            'sku_prefix' => 'DMS-K3',
            'inventory_account_id' => $this->cabang->inventory_account_id,
            'interbranch_receivable_account_id' => $this->cabang->interbranch_receivable_account_id,
            'interbranch_payable_account_id' => $this->cabang->interbranch_payable_account_id,
            'is_active' => true,
        ]);

        // Origin (Soft Guitar): COWBOY GW 240 (NA, NS) & COWBOY GWC 240 (NA)
        $prodGw = Product::create(['name' => 'COWBOY GW 240 ', 'type' => 'physical', 'is_active' => true]);
        $varGwNa = ProductVariant::create(['product_id' => $prodGw->id, 'sku' => 'SG-1876', 'barcode' => '8999715792848', 'name' => 'NA', 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);
        $varGwNs = ProductVariant::create(['product_id' => $prodGw->id, 'sku' => 'SG-1877', 'barcode' => '8992931426900', 'name' => 'NS', 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);

        $prodGwc = Product::create(['name' => 'COWBOY GWC 240', 'type' => 'physical', 'is_active' => true]);
        $varGwcNa = ProductVariant::create(['product_id' => $prodGwc->id, 'sku' => 'SG-1878', 'barcode' => '8999002078570', 'name' => 'NA', 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);

        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $varGwNa->id, 'branch_sku' => 'SG-1876', 'branch_product_name' => 'COWBOY GW 240 ', 'stock' => 5, 'hpp' => 683350]);
        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $varGwNs->id, 'branch_sku' => 'SG-1877', 'branch_product_name' => 'COWBOY GW 240 ', 'stock' => 5, 'hpp' => 683350]);
        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $varGwcNa->id, 'branch_sku' => 'SG-1878', 'branch_product_name' => 'COWBOY GWC 240 NA', 'stock' => 10, 'hpp' => 683350]);

        // Destination (Pontianak): only GWC 240 NA/NS and GWC 240 EQ NA exist
        $prodDestGwcNa = Product::create(['name' => 'COWBOY GWC 240 NA', 'type' => 'physical', 'is_active' => true]);
        $varDestGwcNa = ProductVariant::create(['product_id' => $prodDestGwcNa->id, 'sku' => 'DMS-P-D0535', 'barcode' => '8995692048312', 'name' => null, 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);
        $prodDestGwcNs = Product::create(['name' => 'COWBOY GWC 240 NS', 'type' => 'physical', 'is_active' => true]);
        $varDestGwcNs = ProductVariant::create(['product_id' => $prodDestGwcNs->id, 'sku' => 'DMS-P-D0536', 'name' => null, 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);
        $prodDestGwcEqNa = Product::create(['name' => 'COWBOY GWC 240 EQ NA', 'type' => 'physical', 'is_active' => true]);
        $varDestGwcEqNa = ProductVariant::create(['product_id' => $prodDestGwcEqNa->id, 'sku' => 'DMS-P-D0529', 'name' => null, 'price' => 995000, 'cost_price' => 695000, 'hpp' => 695000, 'is_active' => true]);

        ProductBranchStock::create(['branch_id' => $this->cabang->id, 'product_variant_id' => $varDestGwcNa->id, 'stock' => 0, 'hpp' => 683350]);
        ProductBranchStock::create(['branch_id' => $this->cabang->id, 'product_variant_id' => $varDestGwcNs->id, 'stock' => 0, 'hpp' => 683350]);
        ProductBranchStock::create(['branch_id' => $this->cabang->id, 'product_variant_id' => $varDestGwcEqNa->id, 'stock' => 0, 'hpp' => 695000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-202612-00004',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 6,
            'total_cost' => 4100100,
        ]);
        $i1 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varGwNa->id, 'qty' => 2, 'unit_cost' => 683350, 'total_cost' => 1366700]);
        $i2 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varGwNs->id, 'qty' => 2, 'unit_cost' => 683350, 'total_cost' => 1366700]);
        $i3 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varGwcNa->id, 'qty' => 2, 'unit_cost' => 683350, 'total_cost' => 1366700]);

        $analyzer = app(AnalyzeStockTransferItemSkuConflict::class);
        $a1 = $analyzer->execute($transfer, $i1);
        $a2 = $analyzer->execute($transfer, $i2);
        $a3 = $analyzer->execute($transfer, $i3);

        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $a1['rule']);
        $this->assertSame('COWBOY GW 240 (NA)', $a1['source_name']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_3_AUTO_COPY, $a2['rule']);
        $this->assertSame('COWBOY GW 240 (NS)', $a2['source_name']);
        $this->assertSame(AnalyzeStockTransferItemSkuConflict::RULE_5_DUPLICATE_NAME, $a3['rule']);
        $this->assertSame('COWBOY GWC 240 NA', $a3['source_name']);
        $this->assertSame($varDestGwcNa->id, $a3['branch_variant_id']);

        // Complete cleanly: GW 240 NA/NS auto-copied, GWC 240 NA overwrites branch_sku on DMS-P-D0535
        app(CompleteStockTransfer::class)->execute($transfer, [
            $i1->id => ['qty_received' => 2],
            $i2->id => ['qty_received' => 2],
            $i3->id => ['qty_received' => 2, 'resolution' => 'overwrite_incoming_sku'],
        ], $this->user->id);

        $this->assertSame(2, (int) ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varGwNa->id)->value('stock'));
        $this->assertSame(2, (int) ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varGwNs->id)->value('stock'));
        $destGwcStock = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $varDestGwcNa->id)->firstOrFail();
        $this->assertSame(2, (int) $destGwcStock->stock);
        $this->assertSame('SG-1878', $destGwcStock->branch_sku);
        $this->assertSame('SG-1878', $varDestGwcNa->fresh()->skuForBranch($this->cabang->id));
        // Third branch remains isolated and falls back to global SKU
        $this->assertSame('DMS-P-D0535', $varDestGwcNa->fresh()->skuForBranch($cabangKetiga->id));
    }

    public function test_multi_item_overwrite_targeting_same_destination_branch_stock_is_blocked_and_rolled_back(): void
    {
        $p1 = Product::create(['name' => 'Gitar Acoustic Test', 'type' => 'physical', 'is_active' => true]);
        $v1 = ProductVariant::create(['product_id' => $p1->id, 'sku' => 'SG-C1', 'name' => 'Default', 'price' => 500000, 'cost_price' => 300000, 'hpp' => 300000, 'is_active' => true]);
        $p2 = Product::create(['name' => 'Gitar Acoustic Test', 'type' => 'physical', 'is_active' => true]);
        $v2 = ProductVariant::create(['product_id' => $p2->id, 'sku' => 'SG-C2', 'name' => 'Default', 'price' => 500000, 'cost_price' => 300000, 'hpp' => 300000, 'is_active' => true]);

        $pDest = Product::create(['name' => 'Gitar Acoustic Test', 'type' => 'physical', 'is_active' => true]);
        $vDest = ProductVariant::create(['product_id' => $pDest->id, 'sku' => 'DMS-C0', 'name' => 'Default', 'price' => 500000, 'cost_price' => 300000, 'hpp' => 300000, 'is_active' => true]);

        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $v1->id, 'branch_sku' => 'SG-C1', 'stock' => 5, 'hpp' => 300000]);
        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $v2->id, 'branch_sku' => 'SG-C2', 'stock' => 5, 'hpp' => 300000]);
        $destStock = ProductBranchStock::create(['branch_id' => $this->cabang->id, 'product_variant_id' => $vDest->id, 'stock' => 0, 'hpp' => 300000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-COLLIDE-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 4,
            'total_cost' => 1200000,
        ]);
        $i1 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $v1->id, 'qty' => 2, 'unit_cost' => 300000, 'total_cost' => 600000]);
        $i2 = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $v2->id, 'qty' => 2, 'unit_cost' => 300000, 'total_cost' => 600000]);

        $formItems = app(AnalyzeStockTransferItemSkuConflict::class)->buildReceiveFormItems($transfer);
        $this->assertTrue($formItems[0]['has_duplicate_target']);
        $this->assertTrue($formItems[1]['has_duplicate_target']);

        try {
            app(CompleteStockTransfer::class)->execute($transfer, [
                $i1->id => ['qty_received' => 2, 'resolution' => 'overwrite_incoming_sku'],
                $i2->id => ['qty_received' => 2, 'resolution' => 'overwrite_incoming_sku'],
            ], $this->user->id);
            $this->fail('Expected collision exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Konflik target produk penerima', $e->getMessage());
        }

        // Clean rollback
        $this->assertSame('IN_TRANSIT', $transfer->fresh()->status);
        $this->assertSame(0, (int) $destStock->fresh()->stock);
        $this->assertNull($destStock->fresh()->branch_sku);
        $this->assertSame(5, (int) ProductBranchStock::where('branch_id', $this->pusat->id)->where('product_variant_id', $v1->id)->value('stock'));
        $this->assertSame(5, (int) ProductBranchStock::where('branch_id', $this->pusat->id)->where('product_variant_id', $v2->id)->value('stock'));
    }

    public function test_reopen_stock_transfer_to_in_transit_restores_stock_fifo_journals_and_overwritten_branch_sku(): void
    {
        $prodOrigin = Product::create(['name' => 'COWBOY GWC 240', 'type' => 'physical', 'is_active' => true]);
        $varOrigin = ProductVariant::create(['product_id' => $prodOrigin->id, 'sku' => 'SG-1878', 'name' => 'NA', 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);
        $prodDest = Product::create(['name' => 'COWBOY GWC 240 NA', 'type' => 'physical', 'is_active' => true]);
        $varDest = ProductVariant::create(['product_id' => $prodDest->id, 'sku' => 'DMS-P-D0535', 'name' => null, 'price' => 925000, 'cost_price' => 683350, 'hpp' => 683350, 'is_active' => true]);

        $originStock = ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $varOrigin->id, 'branch_sku' => 'SG-1878', 'branch_product_name' => 'COWBOY GWC 240 NA', 'stock' => 10, 'hpp' => 683350]);
        $destStock = ProductBranchStock::create(['branch_id' => $this->cabang->id, 'product_variant_id' => $varDest->id, 'branch_sku' => null, 'branch_product_name' => null, 'stock' => 0, 'hpp' => 683350]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-REOPEN-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 1366700,
        ]);
        $item = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $varOrigin->id, 'qty' => 2, 'unit_cost' => 683350, 'total_cost' => 1366700]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => ['qty_received' => 2, 'resolution' => 'overwrite_incoming_sku'],
        ], $this->user->id);

        $this->assertSame('COMPLETED', $transfer->fresh()->status);
        $this->assertSame(8, (int) $originStock->fresh()->stock);
        $this->assertSame(2, (int) $destStock->fresh()->stock);
        $this->assertSame('SG-1878', $destStock->fresh()->branch_sku);

        // Reopen back to IN_TRANSIT (Owner bypasses PIN/OTP)
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->user->assignRole($ownerRole);
        app(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::class)->execute($transfer->fresh());

        $transfer->refresh();
        $item->refresh();
        $destStock->refresh();
        $originStock->refresh();

        $this->assertSame('IN_TRANSIT', $transfer->status);
        $this->assertNull($transfer->completed_at);
        $this->assertNull($transfer->received_by);
        $this->assertNull($transfer->journal_entry_id);
        $this->assertNull($item->qty_received);
        $this->assertNull($item->sku_resolution_action);
        $this->assertNull($item->resolved_branch_sku);
        $this->assertNull($item->resolved_destination_variant_id);
        $this->assertSame(10, (int) $originStock->stock);
        $this->assertSame(0, (int) $destStock->stock);
        $this->assertNull($destStock->branch_sku);
        $this->assertNull($destStock->branch_product_name);
        $this->assertSame('DMS-P-D0535', $varDest->fresh()->skuForBranch($this->cabang->id));
        $this->assertSame(0, \App\Models\JournalEntry::where('reference_type', StockTransfer::class)->where('reference_id', $transfer->id)->count());
        $this->assertSame(0, \App\Models\InventoryFifoLayer::where('source_type', StockTransfer::class)->where('source_id', $transfer->id)->count());
    }

    public function test_reopen_stock_transfer_hard_gate_blocks_even_owner_when_item_sold_or_consumed(): void
    {
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->user->assignRole($ownerRole);

        $thirdBranch = Branch::create([
            'name' => 'CABANG C HARD GATE',
            'code' => 'DMS-HG',
            'sku_prefix' => 'DMS-HG',
            'inventory_account_id' => $this->cabang->inventory_account_id,
            'interbranch_receivable_account_id' => $this->cabang->interbranch_receivable_account_id,
            'interbranch_payable_account_id' => $this->cabang->interbranch_payable_account_id,
            'is_active' => true,
        ]);

        $variant = $this->makeVariant('Gitar Hard Gate', 'DMS-HG-001', 500000);
        $originStock = ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'DMS-HG-001', 'stock' => 10, 'hpp' => 500000]);
        ProductBranchStock::create(['branch_id' => $thirdBranch->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'DMS-HG-001', 'stock' => 4, 'hpp' => 500000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-HG-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 1000000,
        ]);
        $item = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $variant->id, 'qty' => 2, 'unit_cost' => 500000, 'total_cost' => 1000000]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => ['qty_received' => 2],
        ], $this->user->id);

        $transfer->refresh();
        $this->assertFalse(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::hasConsumedInboundStock($transfer));

        // Simulate a sale consuming 1 unit in destination branch
        $layer = \App\Models\InventoryFifoLayer::where('source_type', StockTransfer::class)
            ->where('source_id', $transfer->id)
            ->firstOrFail();
        $layer->decrement('qty_remaining', 1);

        $destStock = ProductBranchStock::where('branch_id', $this->cabang->id)->where('product_variant_id', $variant->id)->firstOrFail();
        $destStock->decrement('stock', 1);

        $this->assertTrue(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::hasConsumedInboundStock($transfer));

        try {
            app(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::class)->execute($transfer, null, $this->user);
            $this->fail('Expected hard-gate exception when transferred stock is already sold/consumed.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('sudah terjual atau terpakai', $e->getMessage());
        }

        // State untouched & third branch isolated
        $this->assertSame('COMPLETED', $transfer->fresh()->status);
        $this->assertSame(8, (int) $originStock->fresh()->stock);
        $this->assertSame(1, (int) $destStock->fresh()->stock);
        $this->assertSame(4, (int) ProductBranchStock::where('branch_id', $thirdBranch->id)->where('product_variant_id', $variant->id)->value('stock'));
    }

    public function test_reopen_stock_transfer_requires_owner_otp_for_non_owner_and_logs_usage(): void
    {
        $ownerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $staffRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin_gudang', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole($staffRole);

        $variant = $this->makeVariant('Gitar OTP Gate', 'DMS-OTP-001', 400000);
        ProductBranchStock::create(['branch_id' => $this->pusat->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'DMS-OTP-001', 'stock' => 5, 'hpp' => 400000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-OTP-001',
            'from_branch_id' => $this->pusat->id,
            'to_branch_id' => $this->cabang->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 1,
            'total_cost' => 400000,
        ]);
        $item = StockTransferItem::create(['stock_transfer_id' => $transfer->id, 'product_variant_id' => $variant->id, 'qty' => 1, 'unit_cost' => 400000, 'total_cost' => 400000]);

        app(CompleteStockTransfer::class)->execute($transfer, [
            $item->id => ['qty_received' => 1],
        ], $owner->id);

        $transfer->refresh();

        // Missing OTP rejected for non-owner
        try {
            app(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::class)->execute($transfer, null, $staff);
            $this->fail('Expected missing OTP exception for non-owner.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('PIN/OTP', $e->getMessage());
        }

        // Wrong OTP rejected for non-owner
        $otp = app(\App\Actions\PosOtp\GeneratePosActionOtp::class)->execute($owner, forceRefresh: true);
        $wrongCode = $otp->code === '000000' ? '111111' : '000000';
        try {
            app(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::class)->execute($transfer, $wrongCode, $staff);
            $this->fail('Expected invalid OTP exception for non-owner.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak valid', $e->getMessage());
        }

        $this->assertSame('COMPLETED', $transfer->fresh()->status);

        // Valid 6-digit Owner OTP succeeds & writes audit log
        app(\App\Actions\StockTransfer\ReopenStockTransferToInTransit::class)->execute($transfer->fresh(), $otp->code, $staff);
        $this->assertSame('IN_TRANSIT', $transfer->fresh()->status);
        $this->assertDatabaseHas('pos_action_otp_logs', [
            'pos_action_otp_id' => $otp->id,
            'user_id' => $staff->id,
            'action' => 'reopen_stock_transfer',
            'invoice_number' => 'TRF-OTP-001',
        ]);
    }
}

