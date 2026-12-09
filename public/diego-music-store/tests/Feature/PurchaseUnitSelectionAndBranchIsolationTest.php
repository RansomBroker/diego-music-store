<?php

namespace Tests\Feature;

use App\Actions\Branch\EnsureBranchCoaAccounts;
use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Helpers\UnitHelper;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseUnitSelectionAndBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_helper_returns_all_active_units_beyond_pieces_and_isolates_purchase_stock_per_branch(): void
    {
        $pcs = Unit::create(['name' => 'Pieces', 'code' => 'pcs', 'conversion_factor' => 1, 'is_active' => true]);
        $set = Unit::create(['name' => 'Set', 'code' => 'set', 'conversion_factor' => 1, 'is_active' => true]);
        $pack = Unit::create(['name' => 'Pack', 'code' => 'pack', 'conversion_factor' => 1, 'is_active' => true]);
        $box = Unit::create(['name' => 'Box', 'code' => 'box', 'base_unit_id' => $pcs->id, 'conversion_factor' => 12, 'is_active' => true]);
        $inactive = Unit::create(['name' => 'Lusin Lama', 'code' => 'lsn', 'base_unit_id' => $pcs->id, 'conversion_factor' => 12, 'is_active' => false]);

        $branchA = Branch::create(['name' => 'Cabang A', 'code' => 'CBA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang B', 'code' => 'CBB', 'is_active' => true]);
        app(EnsureBranchCoaAccounts::class)->execute($branchA);
        app(EnsureBranchCoaAccounts::class)->execute($branchB);

        $user = User::factory()->create();
        $this->actingAs($user);

        $product = Product::create([
            'name' => 'Senar Gitar Akustik',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'unit_id' => $pcs->id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-SENAR-01',
            'name' => 'Default',
            'price' => 100000,
            'cost_price' => 50000,
            'hpp' => 50000,
            'is_active' => true,
        ]);

        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'stock' => 5]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'stock' => 5]);

        // 1. Dropdown options include Pieces, Box (isi 12), Pack, Set — NOT only Pieces, and excludes inactive unless selected
        $options = UnitHelper::getOptionsForVariant($variant->id);
        $this->assertArrayHasKey($pcs->id, $options);
        $this->assertArrayHasKey($set->id, $options);
        $this->assertArrayHasKey($pack->id, $options);
        $this->assertArrayHasKey($box->id, $options);
        $this->assertArrayNotHasKey($inactive->id, $options);
        $this->assertSame('Box (isi 12)', $options[$box->id]);
        // Default product unit comes first
        $this->assertSame($pcs->id, array_key_first($options));

        // Historical inactive unit still shown when passed as currentUnitId
        $optionsWithHistorical = UnitHelper::getOptionsForVariant($variant->id, $inactive->id);
        $this->assertArrayHasKey($inactive->id, $optionsWithHistorical);

        // 2. Qty base conversion calculation
        $this->assertSame(24.0, UnitHelper::calculateQtyBase(2, $box->id));
        $this->assertSame(3.0, UnitHelper::calculateQtyBase(3, $set->id));

        // 3. Create & post purchase transaction on Branch A using non-Pieces unit (Box isi 12)
        $supplier = Supplier::create(['name' => 'Supplier Musik A', 'status' => Supplier::STATUS_SUPPLIER]);
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $branchA->id,
            'supplier_id' => $supplier->id,
            'transaction_date' => now()->toDateString(),
            'purchase_type' => 'kredit',
            'status' => 'posted',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'unit_id' => $box->id,
                    'qty_received' => 2,
                    'qty_bonus' => 0,
                    'price' => 500000,
                    'update_cost_price' => false,
                ],
            ],
        ]);

        $detail = $pt->details()->first();
        $this->assertNotNull($detail);
        $this->assertSame($box->id, (int) $detail->unit_id);

        // Branch A stock increases by 2 * 12 = 24 (5 -> 29); Branch B remains untouched at 5
        $stockA = ProductBranchStock::where('branch_id', $branchA->id)->where('product_variant_id', $variant->id)->first();
        $stockB = ProductBranchStock::where('branch_id', $branchB->id)->where('product_variant_id', $variant->id)->first();
        $this->assertEquals(29, (float) $stockA->stock);
        $this->assertEquals(5, (float) $stockB->stock);
    }
}
