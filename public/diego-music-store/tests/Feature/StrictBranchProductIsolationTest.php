<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Product\CreateProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Livewire\Pos\ProductSearchModal;
use App\Livewire\PosCatalog;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StrictBranchProductIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function createBranchStaff(Branch $branch, array $permissions): User
    {
        $role = Role::firstOrCreate(['name' => 'staff_' . $branch->id, 'guard_name' => 'web']);
        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role->syncPermissions($permissions);

        $user = User::create([
            'name' => 'Staff ' . $branch->name,
            'username' => 'staff_' . $branch->id . '_' . uniqid(),
            'email' => 'staff_' . $branch->id . '_' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole($role);
        $user->branches()->attach($branch->id);

        return $user;
    }

    public function test_new_branch_starts_empty_and_products_are_strictly_isolated_per_branch(): void
    {
        $branchA = CreateBranch::execute([
            'name' => 'DIEGO MUSIC STORE',
            'store_name' => 'Diego Music Store',
            'sku_prefix' => 'DMS-P',
        ]);

        // Create physical product in Branch A via CreateProduct
        $productA = app(CreateProduct::class)->execute([
            'name' => 'Gitar Eksklusif Diego',
            'type' => 'physical',
            'sku' => 'DMS-P-0001',
            'price' => 2500000,
            'cost_price' => 1800000,
            'branch_id' => $branchA->id,
        ]);
        $variantA = $productA->variants()->first();

        // Create a service product (available across branches without stock row)
        $service = app(CreateProduct::class)->execute([
            'name' => 'ONGKOS PASANG SENAR',
            'type' => 'service',
            'category' => 'Jasa/Service',
            'sku' => 'DMS-P-SVC1',
            'price' => 25000,
            'branch_id' => $branchA->id,
        ]);
        $serviceVariant = $service->variants()->first();

        // Create Branch B AFTER Branch A already has products
        $branchB = CreateBranch::execute([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'Soft Guitar Store',
            'sku_prefix' => 'SG',
        ]);

        // 1. Branch B must NOT inherit Branch A's physical product
        $this->assertDatabaseMissing('product_branch_stocks', [
            'branch_id' => $branchB->id,
            'product_variant_id' => $variantA->id,
        ]);
        $this->assertEquals(0, ProductBranchStock::where('branch_id', $branchB->id)->count());

        // 2. Service product is strictly registered ONLY in Branch A (with stock=0, hpp=0) and NOT Branch B
        $this->assertDatabaseHas('product_branch_stocks', [
            'branch_id' => $branchA->id,
            'product_variant_id' => $serviceVariant->id,
            'stock' => 0,
            'hpp' => 0,
        ]);
        $this->assertDatabaseMissing('product_branch_stocks', [
            'branch_id' => $branchB->id,
            'product_variant_id' => $serviceVariant->id,
        ]);

        // 3. Create physical product strictly in Branch B
        $productB = app(CreateProduct::class)->execute([
            'name' => 'Gitar Eksklusif Soft Guitar',
            'type' => 'physical',
            'sku' => 'SG-0001',
            'price' => 1900000,
            'cost_price' => 1400000,
            'branch_id' => $branchB->id,
        ]);
        $variantB = $productB->variants()->first();

        $this->assertDatabaseHas('product_branch_stocks', [
            'branch_id' => $branchB->id,
            'product_variant_id' => $variantB->id,
        ]);
        $this->assertDatabaseMissing('product_branch_stocks', [
            'branch_id' => $branchA->id,
            'product_variant_id' => $variantB->id,
        ]);

        // 4. PosCatalog in Branch B only shows Branch B products — neither Branch A physical nor Branch A service leaks in
        $staffB = $this->createBranchStaff($branchB, ['fo.access', 'fo.catalog.view', 'fo.pos.view', 'bo.products.view']);
        $this->actingAs($staffB);
        session(['pos_active_branch_id' => $branchB->id]);

        Livewire::test(PosCatalog::class)
            ->assertSee('Gitar Eksklusif Soft Guitar')
            ->assertDontSee('ONGKOS PASANG SENAR')
            ->assertDontSee('Gitar Eksklusif Diego');

        // 5. ProductSearchModal in Branch B strictly returns ONLY Branch B products
        $modalComponent = Livewire::test(ProductSearchModal::class, ['branchId' => $branchB->id])
            ->set('show', true);
        $modalSkus = $modalComponent->instance()->products->pluck('sku')->all();
        $this->assertContains('SG-0001', $modalSkus);
        $this->assertNotContains('DMS-P-SVC1', $modalSkus);
        $this->assertNotContains('DMS-P-0001', $modalSkus);

        // 6. Backoffice ProductResource::getEloquentQuery() for Branch B staff excludes all Branch A items (physical & service)
        $boSkus = ProductResource::getEloquentQuery()->pluck('sku')->all();
        $this->assertContains('SG-0001', $boSkus);
        $this->assertNotContains('DMS-P-SVC1', $boSkus);
        $this->assertNotContains('DMS-P-0001', $boSkus);

        // 7. Owner switching navbar branch to Branch B ALSO sees only Branch B products & receipt settings
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::create([
            'name' => 'Owner Test',
            'username' => 'owner_iso_' . uniqid(),
            'email' => 'owner_iso_' . uniqid() . '@test.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $owner->assignRole($ownerRole);
        $this->actingAs($owner);

        session(['pos_active_branch_id' => $branchB->id]);
        $ownerBranchBSkus = ProductResource::getEloquentQuery()->pluck('sku')->all();
        $this->assertContains('SG-0001', $ownerBranchBSkus);
        $this->assertNotContains('DMS-P-0001', $ownerBranchBSkus);

        $receiptBranchIds = \App\Filament\Resources\ReceiptSettings\ReceiptSettingResource::getEloquentQuery()
            ->pluck('branch_id')
            ->all();
        $this->assertEquals([$branchB->id], $receiptBranchIds);

        // 8. Switching branch from a Backoffice edit URL redirects safely to resource index (no 404)
        $this->from('/backoffice/purchase-orders/99/edit')
            ->get(route('pos.switch-branch', $branchA->id))
            ->assertRedirect('/backoffice/purchase-orders');

        $this->assertEquals($branchA->id, session('pos_active_branch_id'));

        // Switching branch from a paginated Backoffice table resets query string to page 1
        $this->from('/backoffice/products?page=5')
            ->get(route('pos.switch-branch', $branchB->id))
            ->assertRedirect('/backoffice/products');
    }
}

