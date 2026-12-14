<?php

namespace Tests\Feature;

use App\Livewire\PosCatalog;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCatalogOtherBranchStockTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branchA;
    private Branch $branchB;
    private Branch $inactiveBranch;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);

        $this->branchA = Branch::create([
            'name' => 'Cabang Pontianak',
            'store_name' => 'Diego Pontianak',
            'phone' => '081111111',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'name' => 'Cabang Soft Guitar',
            'store_name' => 'Soft Guitar',
            'phone' => '082222222',
            'is_active' => true,
        ]);
        $this->inactiveBranch = Branch::create([
            'name' => 'Cabang Gudang Nonaktif',
            'store_name' => 'Nonaktif',
            'phone' => '083333333',
            'is_active' => false,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->sync([$this->branchA->id, $this->branchB->id, $this->inactiveBranch->id]);
        $this->actingAs($this->owner);

        session(['pos_active_branch_id' => $this->branchA->id]);

        $this->unit = Unit::create(['name' => 'Pcs', 'code' => 'PCS']);
    }

    public function test_catalog_shows_stock_from_other_active_branches_for_shared_variant_and_matching_sku(): void
    {
        // 1. Shared ProductVariant across Cabang A, Cabang B, & Inactive Branch
        $sharedProduct = Product::create([
            'name' => 'Gitar Yamaha F310 Shared',
            'type' => 'physical',
            'unit_id' => $this->unit->id,
            'is_active' => true,
        ]);
        $sharedVariant = ProductVariant::create([
            'product_id' => $sharedProduct->id,
            'sku' => 'SKU-SHARED-01',
            'name' => 'Natural',
            'price' => 1500000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['product_variant_id' => $sharedVariant->id, 'branch_id' => $this->branchA->id, 'stock' => 2]);
        ProductBranchPrice::create(['product_variant_id' => $sharedVariant->id, 'branch_id' => $this->branchA->id, 'price' => 1500000]);
        ProductBranchStock::create(['product_variant_id' => $sharedVariant->id, 'branch_id' => $this->branchB->id, 'stock' => 7]);
        ProductBranchPrice::create(['product_variant_id' => $sharedVariant->id, 'branch_id' => $this->branchB->id, 'price' => 1650000]);
        ProductBranchStock::create(['product_variant_id' => $sharedVariant->id, 'branch_id' => $this->inactiveBranch->id, 'stock' => 99]);

        // 2. Separate ProductVariant in Cabang B with matching SKU
        $prodA = Product::create(['name' => 'Senar Elixir 0.10 Cabang A', 'type' => 'physical', 'unit_id' => $this->unit->id, 'is_active' => true]);
        $varA = ProductVariant::create(['product_id' => $prodA->id, 'sku' => 'SKU-MATCH-02', 'name' => '0.10', 'price' => 210000, 'is_active' => true]);
        ProductBranchStock::create(['product_variant_id' => $varA->id, 'branch_id' => $this->branchA->id, 'stock' => 1]);
        ProductBranchPrice::create(['product_variant_id' => $varA->id, 'branch_id' => $this->branchA->id, 'price' => 210000]);

        $prodB = Product::create(['name' => 'Senar Elixir 0.10 Cabang B', 'type' => 'physical', 'unit_id' => $this->unit->id, 'is_active' => true]);
        $varB = ProductVariant::create(['product_id' => $prodB->id, 'sku' => 'sku-match-02', 'name' => '0.10', 'price' => 230000, 'is_active' => true]);
        ProductBranchStock::create(['product_variant_id' => $varB->id, 'branch_id' => $this->branchB->id, 'stock' => 5]);

        // 3. Branch B exclusive product (should NOT appear in Cabang A catalog list)
        $exclB = Product::create(['name' => 'Pickup Eksklusif Cabang B', 'type' => 'physical', 'unit_id' => $this->unit->id, 'is_active' => true]);
        $varExclB = ProductVariant::create(['product_id' => $exclB->id, 'sku' => 'SKU-EXCL-B', 'name' => 'Std', 'price' => 500000, 'is_active' => true]);
        ProductBranchStock::create(['product_variant_id' => $varExclB->id, 'branch_id' => $this->branchB->id, 'stock' => 4]);

        $component = Livewire::test(PosCatalog::class);
        $otherStocks = $component->viewData('otherBranchStocks');

        $this->assertArrayHasKey($sharedVariant->id, $otherStocks);
        $this->assertCount(1, $otherStocks[$sharedVariant->id]);
        $this->assertSame($this->branchB->id, $otherStocks[$sharedVariant->id][0]['branch_id']);
        $this->assertSame(7, $otherStocks[$sharedVariant->id][0]['stock']);

        $this->assertArrayHasKey($varA->id, $otherStocks);
        $this->assertSame($this->branchB->id, $otherStocks[$varA->id][0]['branch_id']);
        $this->assertSame(5, $otherStocks[$varA->id][0]['stock']);

        $component
            ->assertSee('Stok Cabang Lain')
            ->assertSee('Gitar Yamaha F310 Shared')
            ->assertSee('Cabang Soft Guitar:')
            ->assertSee('1.500.000')
            ->assertDontSee('1.650.000')
            ->assertDontSee('Cabang Gudang Nonaktif')
            ->assertDontSee('Pickup Eksklusif Cabang B');
    }
}
