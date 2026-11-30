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
}

