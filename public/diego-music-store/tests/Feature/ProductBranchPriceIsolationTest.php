<?php

namespace Tests\Feature;

use App\Actions\Inventory\GenerateStockListReport;
use App\Actions\Product\CreateProduct;
use App\Actions\Product\ImportProducts;
use App\Actions\Product\RestoreBranchPricesFromExcel;
use App\Actions\Product\UpdateProduct;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBranchPriceIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createTwoBranches(): array
    {
        $branchA = Branch::create([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'code' => 'DMSP',
            'sku_prefix' => 'DMS-P',
            'is_active' => true,
        ]);

        $branchB = Branch::create([
            'name' => 'SOFT GUITAR STORE',
            'code' => 'SG',
            'sku_prefix' => 'SG',
            'is_active' => true,
        ]);

        return [$branchA, $branchB];
    }

    public function test_updating_shared_sku_product_in_branch_b_does_not_overwrite_branch_a_prices(): void
    {
        [$branchA, $branchB] = $this->createTwoBranches();

        // Create product in Branch A
        $product = app(CreateProduct::class)->execute([
            'name' => 'DADDARIO EXL110 10-46',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-D0013',
            'price' => 134000,
            'cost_price' => 95000,
            'hpp' => 98000,
            'discount_value' => 5000,
            'discount_type' => 'fixed',
            'tax_value' => 11,
            'tax_type' => 'percent',
            'branch_id' => $branchA->id,
        ]);

        $variant = $product->variants()->firstOrFail();

        // Share same variant in Branch B
        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchB->id,
            'stock' => 5,
            'hpp' => 90000,
            'branch_sku' => 'SG-D0013',
            'branch_product_name' => 'DADDARIO EXL110 10-46',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchB->id,
            'price' => 120000,
            'cost_price' => 88000,
            'hpp' => 90000,
            'discount_value' => 0,
            'discount_type' => 'fixed',
            'tax_value' => 0,
            'tax_type' => 'percent',
        ]);

        // Update price in Branch B
        app(UpdateProduct::class)->execute($product, [
            'name' => 'DADDARIO EXL110 10-46',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-D0013',
            'price' => 115000,
            'cost_price' => 85000,
            'hpp' => 87000,
            'discount_value' => 10,
            'discount_type' => 'percent',
            'tax_value' => 0,
            'tax_type' => 'percent',
        ], $branchB->id);

        $variant->refresh();

        // Branch B sees updated prices
        $bpB = $variant->getBranchPricing($branchB->id);
        $this->assertSame(115000, $bpB['price']);
        $this->assertSame(85000, $bpB['cost_price']);
        $this->assertSame(87000, $bpB['hpp']);
        $this->assertSame(10.0, $bpB['discount_value']);

        // Branch A remains 100% untouched!
        $bpA = $variant->getBranchPricing($branchA->id);
        $this->assertSame(134000, $bpA['price']);
        $this->assertSame(95000, $bpA['cost_price']);
        $this->assertSame(98000, $bpA['hpp']);
        $this->assertSame(5000.0, $bpA['discount_value']);

        // Global variant columns were NOT overwritten by Branch B
        $this->assertSame(134000, (int) $variant->price);
        $this->assertSame(95000, (int) $variant->cost_price);

        // GenerateStockListReport reflects isolated branch prices
        $reportA = app(GenerateStockListReport::class)->execute($branchA->id);
        $reportB = app(GenerateStockListReport::class)->execute($branchB->id);
        $this->assertSame(134000.0, (float) $reportA['rows'][0]['retail_price']);
        $this->assertSame(115000.0, (float) $reportB['rows'][0]['retail_price']);
    }

    public function test_importing_same_product_into_branch_b_isolates_prices_without_mutating_branch_a(): void
    {
        [$branchA, $branchB] = $this->createTwoBranches();

        $product = app(CreateProduct::class)->execute([
            'name' => 'CORT CM20B BASS AMP',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-D0308',
            'price' => 1495000,
            'cost_price' => 1100000,
            'hpp' => 1120000,
            'branch_id' => $branchA->id,
        ]);
        $variant = $product->variants()->firstOrFail();

        // Import same product name into Branch B with different Soft Guitar price & cost
        $result = app(ImportProducts::class)->executeRows([
            [
                'kode_barang' => 'DG0308',
                'nama_stok' => 'CORT CM20B BASS AMP',
                'kategori_barang' => 'AMPLIFIER',
                'harga_beli' => 1050000,
                'netto' => 1060000,
                'disc' => 0,
                'het' => 1490000,
                'harga_jual' => 1490000,
                'jlh_stok' => '2 PCS',
            ],
        ], $branchB->id);

        $this->assertSame(1, $result['imported']);
        $variant->refresh();

        // Branch B gets Soft Guitar prices
        $this->assertSame(1490000, $variant->priceForBranch($branchB->id));
        $this->assertSame(1050000, $variant->costPriceForBranch($branchB->id));
        $this->assertSame(1060000, $variant->hppForBranch($branchB->id));

        // Branch A keeps DMS-P prices untouched
        $this->assertSame(1495000, $variant->priceForBranch($branchA->id));
        $this->assertSame(1100000, $variant->costPriceForBranch($branchA->id));
        $this->assertSame(1120000, $variant->hppForBranch($branchA->id));
    }

    public function test_restore_branch_prices_from_excel_supports_dry_run_and_client_exclusions(): void
    {
        [$branchA, $branchB] = $this->createTwoBranches();

        // 1. Shared item that SHOULD be restored in Branch B
        $p1 = app(CreateProduct::class)->execute([
            'name' => 'DADDARIO EXL110 10-46',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-D0013',
            'price' => 134000,
            'cost_price' => 95000,
            'hpp' => 95000,
            'branch_id' => $branchA->id,
        ]);
        $v1 = $p1->variants()->firstOrFail();
        ProductBranchStock::create([
            'product_variant_id' => $v1->id,
            'branch_id' => $branchB->id,
            'stock' => 3,
            'hpp' => 90000,
            'branch_sku' => 'SG-D0013',
            'branch_product_name' => 'DADDARIO EXL110 10-46',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $v1->id,
            'branch_id' => $branchB->id,
            'price' => 134000,
            'cost_price' => 95000,
            'hpp' => 90000,
        ]);

        // 2. Excluded item DMS-P-D0708 (transfer stock — keep current price!)
        $p2 = app(CreateProduct::class)->execute([
            'name' => 'TRANSFER STOCK ITEM',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-D0708',
            'price' => 250000,
            'cost_price' => 180000,
            'hpp' => 180000,
            'branch_id' => $branchA->id,
        ]);
        $v2 = $p2->variants()->firstOrFail();
        ProductBranchStock::create([
            'product_variant_id' => $v2->id,
            'branch_id' => $branchB->id,
            'stock' => 2,
            'hpp' => 180000,
            'branch_sku' => 'SG-D0708',
            'branch_product_name' => 'TRANSFER STOCK ITEM',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $v2->id,
            'branch_id' => $branchB->id,
            'price' => 250000,
            'cost_price' => 180000,
            'hpp' => 180000,
        ]);

        // 3. Excluded item SG-1862 (unused SKU — skip!)
        $p3 = app(CreateProduct::class)->execute([
            'name' => 'NUX NAI24 SOUNDCARD',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'SG-1862',
            'price' => 30000,
            'cost_price' => 0,
            'hpp' => 0,
            'branch_id' => $branchB->id,
        ]);
        $v3 = $p3->variants()->firstOrFail();

        // Create temporary CSV file mimicking Soft Guitar Excel format
        $csvPath = tempnam(sys_get_temp_dir(), 'sg_restore_') . '.csv';
        file_put_contents($csvPath, implode("\n", [
            'No,Kode Barang,Nama Stok,Kategori Barang,Harga Beli,Netto,Disc,HET,Harga Jual Cash,Jlh.Stok',
            '1,DG0013,DADDARIO EXL110 10-46,SENAR,88000,90000,0,120000,120000,3 PCS',
            '2,DG0708,TRANSFER STOCK ITEM,AKSESORIS,150000,150000,0,200000,200000,2 PCS',
            '3,BRG1862,NUX NAI24 SOUNDCARD,SOUNDCARD,2789898,2789898,0,3700000,3700000,0 PCS',
        ]));

        try {
            // Dry-run: must NOT write to DB
            $dry = app(RestoreBranchPricesFromExcel::class)->execute(
                $branchB->id,
                $csvPath,
                true,
                ['SG-1862', 'DMS-P-D0708']
            );
            $this->assertSame(1, $dry['updated']);
            $this->assertSame(2, $dry['excluded']);
            $this->assertSame(134000, $v1->fresh()->priceForBranch($branchB->id));

            // Apply: restores v1 in Branch B only, skips v2 & v3, leaves Branch A untouched
            $applied = app(RestoreBranchPricesFromExcel::class)->execute(
                $branchB->id,
                $csvPath,
                false,
                ['SG-1862', 'DMS-P-D0708']
            );
            $this->assertSame(1, $applied['updated']);
            $this->assertSame(2, $applied['excluded']);

            // v1 restored in Branch B, untouched in Branch A
            $this->assertSame(120000, $v1->fresh()->priceForBranch($branchB->id));
            $this->assertSame(88000, $v1->fresh()->costPriceForBranch($branchB->id));
            $this->assertSame(134000, $v1->fresh()->priceForBranch($branchA->id));
            $this->assertSame(95000, $v1->fresh()->costPriceForBranch($branchA->id));

            // v2 (DMS-P-D0708) & v3 (SG-1862) skipped!
            $this->assertSame(250000, $v2->fresh()->priceForBranch($branchB->id));
            $this->assertSame(30000, $v3->fresh()->priceForBranch($branchB->id));
        } finally {
            @unlink($csvPath);
        }
    }

    public function test_posting_purchase_in_branch_b_isolates_cost_price_hpp_and_tiers_from_branch_a(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
        $this->seed(\Database\Seeders\AccountSeeder::class);

        [$branchA, $branchB] = $this->createTwoBranches();

        $owner = \App\Models\User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');
        $owner->branches()->sync([$branchA->id, $branchB->id]);
        $this->actingAs($owner);

        $tierHppA = \App\Models\PricingTier::create([
            'branch_id' => $branchA->id,
            'name' => 'Transfer HPP',
            'price_follows_hpp' => true,
            'censor_prices' => true,
        ]);
        $tierHppB = \App\Models\PricingTier::create([
            'branch_id' => $branchB->id,
            'name' => 'Transfer HPP',
            'price_follows_hpp' => true,
            'censor_prices' => true,
        ]);

        session(['pos_active_branch_id' => $branchA->id]);
        $product = app(CreateProduct::class)->execute([
            'name' => 'Senar Shared Purchase',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'SHARED-PUR-01',
            'price' => 150000,
            'cost_price' => 90000,
            'hpp' => 90000,
            'branch_id' => $branchA->id,
        ]);
        $variant = $product->variants()->firstOrFail();

        \App\Models\ProductTierPrice::create([
            'product_variant_id' => $variant->id,
            'pricing_tier_id' => $tierHppA->id,
            'price' => 90000,
        ]);

        // Import same product into Branch B with Branch B's own pricing & zero stock
        app(ImportProducts::class)->executeRows([
            [
                'kode_barang' => 'SHARED-PUR-01',
                'nama_stok' => 'Senar Shared Purchase',
                'kategori_barang' => 'Akustik',
                'harga_beli' => 75000,
                'netto' => 75000,
                'disc' => 0,
                'het' => 130000,
                'harga_jual' => 130000,
                'jlh_stok' => '0 PCS',
            ],
        ], $branchB->id);

        $supplier = \App\Models\Supplier::create(['name' => 'Supplier Test', 'is_active' => true]);
        $unit = \App\Models\Unit::create(['name' => 'Pcs', 'code' => 'PCS', 'conversion_factor' => 1, 'is_active' => true]);

        // Post purchase in Branch B updating cost_price & HPP to 80.000
        app(\App\Actions\Procurement\CreatePurchaseTransaction::class)->execute([
            'transaction_date' => now()->format('Y-m-d'),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchB->id,
            'warehouse_id' => $branchB->id,
            'purchase_type' => \App\Models\PurchaseTransaction::TYPE_TUNAI,
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'qty_received' => 5,
                    'qty_bonus' => 0,
                    'unit_id' => $unit->id,
                    'price' => 80000,
                    'update_cost_price' => true,
                    'discount_value' => 0,
                    'tax_rate' => 0,
                ],
            ],
        ]);

        $variant = $variant->fresh(['branchPrices', 'branchStocks', 'tierPrices']);

        // Branch B updated cleanly
        $this->assertSame(80000, $variant->costPriceForBranch($branchB->id));
        $this->assertSame(80000, $variant->hppForBranch($branchB->id));
        $this->assertSame(80000, $variant->priceForTier($tierHppB->id, $branchB->id));

        // Branch A & global master variant MUST remain completely untouched (90.000)
        $this->assertSame(90000, $variant->costPriceForBranch($branchA->id));
        $this->assertSame(90000, $variant->hppForBranch($branchA->id));
        $this->assertSame(90000, $variant->priceForTier($tierHppA->id, $branchA->id));
        $this->assertSame(90000, (int) $variant->cost_price);
        $this->assertSame(90000, (int) $variant->hpp);
    }

    public function test_restore_branch_prices_never_collides_prefix_rewritten_skus_with_unrelated_products(): void
    {
        [$branchA, $branchB] = $this->createTwoBranches();

        // 1. Shared product DMS-P-1867 (SOFTCASE BASS BUSA) — has Diego cost_price=40.000 leaked into Branch B
        $pShared1867 = app(CreateProduct::class)->execute([
            'name' => 'SOFTCASE BASS BUSA',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-1867',
            'price' => 100000,
            'cost_price' => 40000,
            'hpp' => 43731,
            'branch_id' => $branchA->id,
        ]);
        $vShared1867 = $pShared1867->variants()->firstOrFail();
        ProductBranchStock::create([
            'product_variant_id' => $vShared1867->id,
            'branch_id' => $branchB->id,
            'stock' => 6,
            'hpp' => 43731,
            'branch_sku' => 'DMS-P-1867',
            'branch_product_name' => 'SOFTCASE BASS BUSA',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $vShared1867->id,
            'branch_id' => $branchB->id,
            'price' => 100000,
            'cost_price' => 40000,
            'hpp' => 43731,
        ]);

        // 2. Unrelated new Branch B product using auto-SKU SG-1867 (SGS GUITARS SGC100 N)
        $pSg1867 = app(CreateProduct::class)->execute([
            'name' => 'SGS GUITARS SGC100 N',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'SG-1867',
            'price' => 650000,
            'cost_price' => 325000,
            'hpp' => 347250,
            'branch_id' => $branchB->id,
        ]);
        $vSg1867 = $pSg1867->variants()->firstOrFail();
        ProductBranchStock::updateOrCreate(
            ['product_variant_id' => $vSg1867->id, 'branch_id' => $branchB->id],
            ['stock' => 23, 'hpp' => 347250, 'branch_sku' => 'SG-1867', 'branch_product_name' => 'SGS GUITARS SGC100 N']
        );

        // 3. Shared product DMS-P-1862 (NUX NAI24 SOUNDCARD) vs excluded SG-1862 (ONGKOS PASANG PREAMP)
        $pShared1862 = app(CreateProduct::class)->execute([
            'name' => 'NUX NAI24 SOUNDCARD',
            'type' => 'physical',
            'has_variants' => false,
            'sku' => 'DMS-P-1862',
            'price' => 3700000,
            'cost_price' => 2775000,
            'hpp' => 2789898,
            'branch_id' => $branchA->id,
        ]);
        $vShared1862 = $pShared1862->variants()->firstOrFail();
        ProductBranchStock::create([
            'product_variant_id' => $vShared1862->id,
            'branch_id' => $branchB->id,
            'stock' => 1,
            'hpp' => 2789898,
            'branch_sku' => 'DMS-P-1862',
            'branch_product_name' => 'NUX NAI24 SOUNDCARD',
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $vShared1862->id,
            'branch_id' => $branchB->id,
            'price' => 3700000,
            'cost_price' => 2775000,
            'hpp' => 2789898,
        ]);

        $pSg1862 = app(CreateProduct::class)->execute([
            'name' => 'ONGKOS PASANG PREAMP',
            'type' => 'service',
            'has_variants' => false,
            'sku' => 'SG-1862',
            'price' => 30000,
            'cost_price' => 0,
            'hpp' => 0,
            'branch_id' => $branchB->id,
        ]);
        $vSg1862 = $pSg1862->variants()->firstOrFail();
        ProductBranchStock::updateOrCreate(
            ['product_variant_id' => $vSg1862->id, 'branch_id' => $branchB->id],
            ['stock' => 0, 'hpp' => 0, 'branch_sku' => 'SG-1862', 'branch_product_name' => 'ONGKOS PASANG PREAMP']
        );

        $csvPath = tempnam(sys_get_temp_dir(), 'sg_collision_') . '.csv';
        file_put_contents($csvPath, implode("\n", [
            'No,Kode Barang,Nama Stok,Kategori Barang,Harga Beli,Netto,Disc,HET,Harga Jual Cash,Jlh.Stok',
            '1,BRG1867,SOFTCASE BASS BUSA,TAS,43731,43731,0,100000,100000,6',
            '2,BRG1862,NUX NAI24 SOUNDCARD,SOUNDCARD,2789898,2789898,0,3700000,3700000,1',
            '3,BRG0776,ONGKOS PASANG PREAMP,ONGKOS,0,0,0,50000,50000,0',
        ]));

        try {
            $applied = app(RestoreBranchPricesFromExcel::class)->execute(
                $branchB->id,
                $csvPath,
                false,
                ['SG-1862', 'DMS-P-D0708']
            );

            $this->assertSame(2, $applied['updated']);
            $this->assertSame(1, $applied['excluded']);

            // DMS-P-1867 & DMS-P-1862 restored in Branch B, Diego (Branch A) untouched
            $this->assertSame(43731, $vShared1867->fresh()->costPriceForBranch($branchB->id));
            $this->assertSame(40000, $vShared1867->fresh()->costPriceForBranch($branchA->id));
            $this->assertSame(2789898, $vShared1862->fresh()->costPriceForBranch($branchB->id));
            $this->assertSame(2775000, $vShared1862->fresh()->costPriceForBranch($branchA->id));

            // Unrelated SG-1867 (SGS GUITARS SGC100 N) MUST stay untouched!
            $this->assertSame(650000, $vSg1867->fresh()->priceForBranch($branchB->id));
            $this->assertSame(325000, $vSg1867->fresh()->costPriceForBranch($branchB->id));
            $this->assertSame(347250, $vSg1867->fresh()->hppForBranch($branchB->id));

            // Excluded SG-1862 (ONGKOS PASANG PREAMP) MUST stay untouched!
            $this->assertSame(30000, $vSg1862->fresh()->priceForBranch($branchB->id));
        } finally {
            @unlink($csvPath);
        }
    }
}
