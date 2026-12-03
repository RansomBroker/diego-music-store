<?php

namespace Tests\Feature;

use App\Actions\Product\DuplicateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DuplicateProductBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_copy_product_creates_branch_stock_with_active_branch_sku_and_is_visible_in_products_table(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'sku_prefix' => 'DMS-P', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'SOFT GUITAR STORE', 'sku_prefix' => 'SG', 'is_active' => true]);

        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $product = Product::create(['name' => 'Fender Stratocaster', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-0001',
            'name' => 'Standard',
            'price' => 15000000,
            'cost_price' => 10000000,
            'hpp' => 10000000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'branch_id' => $branchA->id,
            'product_variant_id' => $variant->id,
            'branch_sku' => 'DMS-P-0001',
            'branch_product_name' => 'Fender Stratocaster',
            'stock' => 5,
            'hpp' => 10000000,
        ]);

        $this->actingAs($user);
        session(['pos_active_branch_id' => $branchA->id]);

        Livewire::test(ListProducts::class)
            ->callTableAction('copy_product', $variant);

        $copied = Product::where('name', 'Fender Stratocaster - Copy')->with('variants')->first();
        $this->assertNotNull($copied);
        $this->assertCount(1, $copied->variants);

        $copiedVariant = $copied->variants->first();
        $this->assertStringStartsWith('DMS-P-', $copiedVariant->sku);
        $this->assertNotSame($variant->sku, $copiedVariant->sku);

        // Must have ProductBranchStock in Branch A (visible) and NOT in Branch B (isolated)
        $this->assertDatabaseHas('product_branch_stocks', [
            'product_variant_id' => $copiedVariant->id,
            'branch_id' => $branchA->id,
            'stock' => 0,
            'hpp' => 10000000,
        ]);
        $this->assertDatabaseMissing('product_branch_stocks', [
            'product_variant_id' => $copiedVariant->id,
            'branch_id' => $branchB->id,
        ]);

        Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords([$variant, $copiedVariant]);
    }
}

