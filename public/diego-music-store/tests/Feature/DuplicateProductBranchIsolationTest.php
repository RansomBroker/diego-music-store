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

    public function test_copy_product_supports_custom_name_starts_inactive_shows_branch_discount_and_notifies_only_on_activation(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'DIEGO ALPHA', 'sku_prefix' => 'DMS-P', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'SOFT GUITAR', 'sku_prefix' => 'SG', 'is_active' => true]);
        $owner->branches()->attach([$branchA->id, $branchB->id]);

        $staffA = User::factory()->create(['is_active' => true]);
        $staffA->branches()->attach([$branchA->id]);
        $staffB = User::factory()->create(['is_active' => true]);
        $staffB->branches()->attach([$branchB->id]);

        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $product = Product::create(['name' => 'Gibson Les Paul', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-0100',
            'name' => 'Sunburst',
            'price' => 25000000,
            'cost_price' => 18000000,
            'hpp' => 18000000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'branch_id' => $branchA->id,
            'product_variant_id' => $variant->id,
            'branch_sku' => 'DMS-P-0100',
            'branch_product_name' => 'Gibson Les Paul',
            'stock' => 3,
            'hpp' => 18000000,
        ]);

        \App\Models\ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchA->id,
            'price' => 25000000,
            'cost_price' => 18000000,
            'hpp' => 18000000,
            'discount_type' => 'percent',
            'discount_value' => 12,
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        // 1. Copy produk dengan nama kustom -> tersimpan dengan status tidak aktif (is_active = false)
        Livewire::test(ListProducts::class)
            ->assertSee('12%')
            ->callTableAction('copy_product', $variant, data: [
                'name' => 'Gibson Les Paul Custom 2026',
            ]);

        $copied = Product::where('name', 'Gibson Les Paul Custom 2026')->with('variants')->firstOrFail();
        $copiedVariant = $copied->variants->firstOrFail();

        $this->assertFalse((bool) $copied->is_active);
        $this->assertFalse((bool) $copiedVariant->is_active);
        $this->assertSame(0, $staffA->unreadNotifications()->count());

        // 2. Toggle produk aktif -> tidak aktif (true -> false): TIDAK kirim notifikasi
        app(\App\Actions\Product\ToggleProductVariantActive::class)->execute($variant, false, $branchA->id);
        $this->assertFalse((bool) $variant->fresh()->is_active);
        $this->assertSame(0, $staffA->fresh()->unreadNotifications()->count());
        $this->assertSame(0, $staffB->fresh()->unreadNotifications()->count());

        // 3. Toggle produk hasil copy dari tidak aktif -> aktif (false -> true): kirim notifikasi "Produk Tersedia" HANYA ke Cabang A
        app(\App\Actions\Product\ToggleProductVariantActive::class)->execute($copiedVariant, true, $branchA->id);
        $this->assertTrue((bool) $copiedVariant->fresh()->is_active);
        $this->assertTrue((bool) $copied->fresh()->is_active);

        $this->assertSame(1, $staffA->fresh()->unreadNotifications()->count());
        $notif = $staffA->fresh()->unreadNotifications()->first();
        $this->assertSame('produk', $notif->data['type']);
        $this->assertSame('Produk Tersedia', $notif->data['title']);
        $this->assertStringContainsString('Gibson Les Paul Custom 2026', $notif->data['message']);

        // Cabang B TIDAK menerima notifikasi produk Cabang A
        $this->assertSame(0, $staffB->fresh()->unreadNotifications()->count());
    }
}

