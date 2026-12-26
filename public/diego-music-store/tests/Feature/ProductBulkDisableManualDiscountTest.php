<?php

namespace Tests\Feature;

use App\Actions\Product\BulkSetManualDiscount;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\LazyCollection;
use Tests\TestCase;

class ProductBulkDisableManualDiscountTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    /** @var array<int, ProductVariant> */
    protected array $variants = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::create(['name' => 'Cabang A', 'address' => 'Jl. A', 'phone' => '08111', 'is_active' => true]);
        $this->branchB = Branch::create(['name' => 'Cabang B', 'address' => 'Jl. B', 'phone' => '08222', 'is_active' => true]);

        $product = Product::create([
            'name' => 'Produk Bulk Diskon Test',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'sku' => sprintf('BLK-DSC-%03d', $i),
                'name' => "Varian {$i}",
                'price' => 50000,
                'cost_price' => 30000,
                'hpp' => 30000,
                'is_active' => true,
            ]);

            foreach ([$this->branchA, $this->branchB] as $branch) {
                ProductBranchStock::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $branch->id,
                    'stock' => 10,
                    'hpp' => 30000,
                    'branch_sku' => $variant->sku,
                ]);

                ProductBranchPrice::create([
                    'product_variant_id' => $variant->id,
                    'branch_id' => $branch->id,
                    'price' => 50000,
                    'cost_price' => 30000,
                    'hpp' => 30000,
                    'discount_value' => 0,
                    'discount_type' => 'percent',
                    'tax_value' => 0,
                    'tax_type' => 'percent',
                    'allow_manual_discount' => true,
                ]);
            }

            $this->variants[] = $variant;
        }
    }

    public function test_execute_on_subset_only_disables_selected_variants_in_active_branch(): void
    {
        $subset = array_slice($this->variants, 0, 5);
        $remaining = array_slice($this->variants, 5);

        $count = app(BulkSetManualDiscount::class)->execute($subset, $this->branchA->id, false);

        $this->assertSame(5, $count);

        foreach ($subset as $variant) {
            $this->assertFalse(
                (bool) ProductBranchPrice::where('product_variant_id', $variant->id)
                    ->where('branch_id', $this->branchA->id)
                    ->value('allow_manual_discount')
            );
            $this->assertTrue(
                (bool) ProductBranchPrice::where('product_variant_id', $variant->id)
                    ->where('branch_id', $this->branchB->id)
                    ->value('allow_manual_discount')
            );
        }

        foreach ($remaining as $variant) {
            $this->assertTrue(
                (bool) ProductBranchPrice::where('product_variant_id', $variant->id)
                    ->where('branch_id', $this->branchA->id)
                    ->value('allow_manual_discount')
            );
            $this->assertTrue(
                (bool) ProductBranchPrice::where('product_variant_id', $variant->id)
                    ->where('branch_id', $this->branchB->id)
                    ->value('allow_manual_discount')
            );
        }
    }

    public function test_execute_for_query_disables_all_variants_across_pages_with_branch_isolation(): void
    {
        $query = ProductVariant::query()
            ->whereHas('branchStocks', fn ($bs) => $bs->where('branch_id', $this->branchA->id))
            ->orderBy('id', 'desc');

        $count = app(BulkSetManualDiscount::class)->executeForQuery($query, $this->branchA->id, false);

        $this->assertSame(12, $count);

        $this->assertSame(
            12,
            ProductBranchPrice::where('branch_id', $this->branchA->id)
                ->where('allow_manual_discount', false)
                ->count()
        );
        $this->assertSame(
            12,
            ProductBranchPrice::where('branch_id', $this->branchB->id)
                ->where('allow_manual_discount', true)
                ->count()
        );
    }

    public function test_execute_accepts_lazy_collection_for_chunked_bulk_action(): void
    {
        $lazy = LazyCollection::make(function () {
            foreach ($this->variants as $variant) {
                yield $variant;
            }
        });

        $count = app(BulkSetManualDiscount::class)->execute($lazy, $this->branchA->id, false);

        $this->assertSame(12, $count);

        $this->assertSame(
            12,
            ProductBranchPrice::where('branch_id', $this->branchA->id)
                ->where('allow_manual_discount', false)
                ->count()
        );
        $this->assertSame(
            12,
            ProductBranchPrice::where('branch_id', $this->branchB->id)
                ->where('allow_manual_discount', true)
                ->count()
        );
    }
}

