<?php

namespace Tests\Feature;

use App\Actions\Product\ImportProducts;
use App\Models\Branch;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\SkuSequence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportProductsBranchSkuPrefixTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_products_applies_branch_prefix_rules_for_brg_dg_and_preserves_existing_branch_prefixes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $mainBranch = Branch::create([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'sku_prefix' => 'DMS-P',
            'is_active' => true,
        ]);

        $softGuitar = Branch::create([
            'name' => 'SOFT GUITAR STORE',
            'sku_prefix' => 'SG',
            'is_active' => true,
        ]);

        // Seed an existing product in main branch (DMS-P-0439)
        app(ImportProducts::class)->executeRows([
            [
                'kode_barang' => 'BRG0439',
                'nama_stok' => 'YAMAHA F310 NT (ANK)',
                'kategori_barang' => 'GITAR AKUSTIK',
                'harga_beli' => 1200000,
                'netto' => 1200000,
                'harga_jual' => 1700000,
                'jlh_stok' => '5 PCS',
            ],
        ], $mainBranch->id, $user->id);

        $this->assertDatabaseHas('product_variants', ['sku' => 'DMS-P-0439']);

        $result = app(ImportProducts::class)->executeRows([
            [
                'kode_barang' => 'BRG1200',
                'nama_stok' => 'Gitar Akustik F310',
                'kategori_barang' => 'Gitar',
                'harga_beli' => 1000000,
                'netto' => 1000000,
                'harga_jual' => 1500000,
                'jlh_stok' => '3 PCS',
            ],
            [
                'kode_barang' => 'DG1200',
                'nama_stok' => 'Senar Elixir 010',
                'kategori_barang' => 'Aksesoris',
                'harga_beli' => 150000,
                'netto' => 150000,
                'harga_jual' => 250000,
                'jlh_stok' => '10 PCS',
            ],
            [
                'kode_barang' => 'SG0095',
                'nama_stok' => 'FABULOUS NUT GITAR AKUSTIK (TULANG)',
                'kategori_barang' => 'PART GITAR',
                'harga_beli' => 20774,
                'netto' => 20774,
                'harga_jual' => 40000,
                'jlh_stok' => '12 PCS',
            ],
            [
                'kode_barang' => 'BRG0095',
                'nama_stok' => 'BRIDGE AKUSTIK KAYU',
                'kategori_barang' => 'PART GITAR',
                'harga_beli' => 10000,
                'netto' => 10000,
                'harga_jual' => 25000,
                'jlh_stok' => '25 PCS',
            ],
            [
                'kode_barang' => 'SG0072',
                'nama_stok' => 'ONGKOS SET UP GITAR AKUSTIK FULL',
                'kategori_barang' => '',
                'harga_beli' => 0,
                'netto' => 0,
                'harga_jual' => 50000,
                'jlh_stok' => '-1',
            ],
            [
                'kode_barang' => 'BRG0439',
                'nama_stok' => 'YAMAHA F310 NT (ANK)',
                'kategori_barang' => 'GITAR AKUSTIK',
                'harga_beli' => 1235800,
                'netto' => 1235800,
                'harga_jual' => 1670000,
                'jlh_stok' => '2 PCS',
            ],
            [
                'kode_barang' => 'SG-0099',
                'nama_stok' => 'Capo Original SG',
                'kategori_barang' => 'Aksesoris',
                'harga_beli' => 50000,
                'netto' => 50000,
                'harga_jual' => 90000,
                'jlh_stok' => '5 PCS',
            ],
            [
                'kode_barang' => 'DMS-P-0500',
                'nama_stok' => 'Stand Gitar Diego',
                'kategori_barang' => 'Aksesoris',
                'harga_beli' => 80000,
                'netto' => 80000,
                'harga_jual' => 120000,
                'jlh_stok' => '2 PCS',
            ],
        ], $softGuitar->id, $user->id);

        $this->assertSame(8, $result['imported']);
        $this->assertSame(0, $result['skipped']);

        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-1200']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-D1200']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-S0095']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-0095']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-S0072']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'SG-0099']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'DMS-P-0500']);

        // Matched by name to main branch -> adopts DMS-P-0439, does NOT create SG-0439, preserves main branch master price
        $this->assertDatabaseMissing('product_variants', ['sku' => 'SG-0439']);
        $mainVariant = ProductVariant::where('sku', 'DMS-P-0439')->firstOrFail();
        $this->assertSame(1700000, (int) $mainVariant->price);

        $sgMatchedStock = ProductBranchStock::where('product_variant_id', $mainVariant->id)
            ->where('branch_id', $softGuitar->id)
            ->firstOrFail();
        $this->assertSame(2, (int) $sgMatchedStock->stock);
        $this->assertSame('DMS-P-0439', $sgMatchedStock->branch_sku);

        // Main branch stock remains untouched (5)
        $mainStock = ProductBranchStock::where('product_variant_id', $mainVariant->id)
            ->where('branch_id', $mainBranch->id)
            ->firstOrFail();
        $this->assertSame(5, (int) $mainStock->stock);

        // Row with name starting with ONGKOS and empty category is imported as service (stock=0, hpp=0, isolated to target branch)
        $ongkosVariant = ProductVariant::where('sku', 'SG-S0072')->with('product')->firstOrFail();
        $this->assertSame('service', $ongkosVariant->product->type);
        $this->assertDatabaseHas('product_branch_stocks', [
            'product_variant_id' => $ongkosVariant->id,
            'branch_id' => $softGuitar->id,
            'stock' => 0,
            'hpp' => 0,
        ]);
        $this->assertDatabaseMissing('stock_movements', [
            'product_variant_id' => $ongkosVariant->id,
            'branch_id' => $softGuitar->id,
        ]);

        $sg1200 = ProductVariant::where('sku', 'SG-1200')->firstOrFail();
        $branchStock = ProductBranchStock::where('product_variant_id', $sg1200->id)
            ->where('branch_id', $softGuitar->id)
            ->firstOrFail();

        $this->assertSame('SG-1200', $branchStock->branch_sku);
        $this->assertSame('Gitar Akustik F310', $branchStock->branch_product_name);
        $this->assertSame(3, (int) $branchStock->stock);

        // SkuSequence for SG is automatically synced to max numeric suffix (1200)
        $seq = SkuSequence::where('prefix', 'SG')->first();
        $this->assertNotNull($seq);
        $this->assertSame(1200, (int) $seq->last_number);
    }
}

