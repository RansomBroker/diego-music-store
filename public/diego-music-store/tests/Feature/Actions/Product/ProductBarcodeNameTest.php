<?php

namespace Tests\Feature\Actions\Product;

use App\Actions\Product\CreateProduct;
use App\Actions\Product\ImportProducts;
use App\Actions\Product\UpdateProduct;
use App\Helpers\SpreadsheetImportHelper;
use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBarcodeNameTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Cabang Barcode Name',
            'store_name' => 'Diego Barcode Name',
            'sku_prefix' => 'DBN',
            'is_active' => true,
        ]);

        $this->unit = Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces', 'is_active' => true]);
    }

    public function test_create_and_update_product_persist_barcode_name_for_single_and_variants(): void
    {
        $create = app(CreateProduct::class);
        $update = app(UpdateProduct::class);

        // Single physical product
        $single = $create->execute([
            'branch_id' => $this->branch->id,
            'name' => 'Gitar Akustik Yamaha F310 Original Natural',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'DBN-0001',
            'barcode' => '8991234567891',
            'barcode_name' => 'YAMAHA F310 NAT',
            'price' => 1750000,
            'cost_price' => 1200000,
            'hpp' => 1200000,
        ]);

        $singleVariant = $single->variants()->firstOrFail();
        $this->assertSame('YAMAHA F310 NAT', $singleVariant->barcode_name);
        $this->assertSame('YAMAHA F310 NAT', $singleVariant->getBarcodeDisplayName());

        $update->execute($single, [
            'name' => 'Gitar Akustik Yamaha F310 Original Natural',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => false,
            'sku' => 'DBN-0001',
            'barcode' => '8991234567891',
            'barcode_name' => 'F310 NATURAL',
            'price' => 1800000,
            'cost_price' => 1200000,
            'hpp' => 1200000,
        ], $this->branch->id);

        $this->assertSame('F310 NATURAL', $singleVariant->fresh()->barcode_name);

        // Multi-variant product
        $multi = $create->execute([
            'branch_id' => $this->branch->id,
            'name' => 'Kabel Gitar Fender Deluxe Series',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => true,
            'variants' => [
                [
                    'name' => '3 Meter',
                    'sku' => 'DBN-0002',
                    'barcode' => '8990000000011',
                    'barcode_name' => 'KBL FND 3M',
                    'price' => 150000,
                    'cost_price' => 90000,
                    'hpp' => 90000,
                ],
                [
                    'name' => '6 Meter',
                    'sku' => 'DBN-0003',
                    'barcode' => '8990000000028',
                    'barcode_name' => '',
                    'price' => 250000,
                    'cost_price' => 150000,
                    'hpp' => 150000,
                ],
            ],
        ]);

        $v1 = ProductVariant::where('sku', 'DBN-0002')->firstOrFail();
        $v2 = ProductVariant::where('sku', 'DBN-0003')->firstOrFail();

        $this->assertSame('KBL FND 3M', $v1->barcode_name);
        $this->assertSame('KBL FND 3M', $v1->getBarcodeDisplayName());
        $this->assertNull($v2->barcode_name);
        $this->assertSame('Kabel Gitar Fender Deluxe Series (6 Meter)', $v2->getBarcodeDisplayName());

        $update->execute($multi, [
            'name' => 'Kabel Gitar Fender Deluxe Series',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'has_variants' => true,
            'variants' => [
                [
                    'id' => $v1->id,
                    'name' => '3 Meter',
                    'sku' => 'DBN-0002',
                    'barcode' => '8990000000011',
                    'barcode_name' => 'KBL FND 3M NEW',
                    'price' => 155000,
                    'cost_price' => 90000,
                    'hpp' => 90000,
                ],
                [
                    'id' => $v2->id,
                    'name' => '6 Meter',
                    'sku' => 'DBN-0003',
                    'barcode' => '8990000000028',
                    'barcode_name' => 'KBL FND 6M',
                    'price' => 260000,
                    'cost_price' => 150000,
                    'hpp' => 150000,
                ],
            ],
        ], $this->branch->id);

        $this->assertSame('KBL FND 3M NEW', $v1->fresh()->barcode_name);
        $this->assertSame('KBL FND 6M', $v2->fresh()->barcode_name);
    }

    public function test_import_products_supports_optional_nama_barcode_column(): void
    {
        $this->assertSame(
            'nama_barcode',
            SpreadsheetImportHelper::resolveHeaderForRequired('Nama Singkat Barcode', ImportProducts::REQUIRED_HEADERS)
        );
        $this->assertSame(
            'nama_barcode',
            SpreadsheetImportHelper::resolveHeaderForRequired('Nama Label', ImportProducts::REQUIRED_HEADERS)
        );

        $result = app(ImportProducts::class)->executeRows([
            [
                'kode_barang' => 'DBN-9001',
                'nama_stok' => 'Acoustic Guitar Pickup Fabulous Original',
                'nama_barcode' => 'PICKUP FAB',
                'kategori_barang' => 'Aksesoris',
                'harga_beli' => 70000,
                'netto' => 70000,
                'disc' => 0,
                'het' => 125000,
                'harga_jual' => 125000,
                'jlh_stok' => 5,
            ],
            [
                'kode_barang' => 'DBN-9002',
                'nama_stok' => 'Senar Gitar Akustik Normal Tanpa Nama Singkat',
                'kategori_barang' => 'Senar',
                'harga_beli' => 45000,
                'netto' => 45000,
                'disc' => 0,
                'het' => 85000,
                'harga_jual' => 85000,
                'jlh_stok' => 10,
            ],
        ], $this->branch->id);

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['skipped']);

        $vWithShort = ProductVariant::where('sku', 'DBN-9001')->firstOrFail();
        $vWithoutShort = ProductVariant::where('sku', 'DBN-9002')->firstOrFail();

        $this->assertSame('PICKUP FAB', $vWithShort->barcode_name);
        $this->assertNull($vWithoutShort->barcode_name);
        $this->assertSame('Senar Gitar Akustik Normal Tanpa Nama Singkat', $vWithoutShort->getBarcodeDisplayName());
    }
}

