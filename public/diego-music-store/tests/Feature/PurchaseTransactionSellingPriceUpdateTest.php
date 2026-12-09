<?php

namespace Tests\Feature;

use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\UpdatePurchaseTransaction;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseTransactionSellingPriceUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_and_updating_purchase_transaction_updates_selling_price_strictly_for_active_branch(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Alpha', 'sku_prefix' => 'ALP', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Beta', 'sku_prefix' => 'BET', 'is_active' => true]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$branchA->id, $branchB->id]);
        $this->actingAs($owner);

        $supplier = Supplier::create(['name' => 'PT Distributor Gitar', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $product = Product::create(['name' => 'Cort AD810', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'CRT-810',
            'name' => 'OP',
            'price' => 1500000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);

        // Shared SKU di Cabang A dan Cabang B dengan harga jual masing-masing
        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'CRT-810', 'stock' => 2, 'hpp' => 1000000]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'CRT-810', 'stock' => 4, 'hpp' => 1000000]);
        ProductBranchPrice::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'price' => 1500000, 'cost_price' => 1000000, 'hpp' => 1000000]);
        ProductBranchPrice::create(['branch_id' => $branchB->id, 'product_variant_id' => $variant->id, 'price' => 1650000, 'cost_price' => 1050000, 'hpp' => 1050000]);

        // 0. Jika update_cost_price (Update Master?) = false -> master harga jual TIDAK berubah
        $ptLocked = app(CreatePurchaseTransaction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'warehouse_id' => $branchA->id,
            'purchase_type' => 'Tunai',
            'status' => 'draft',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'unit_id' => $unit->id,
                    'qty_received' => 1,
                    'price' => 1100000,
                    'selling_price' => 1999000,
                    'update_cost_price' => false,
                    'discount_value' => 0,
                ],
            ],
        ]);
        $variant->refresh();
        $this->assertSame(1500000, $variant->priceForBranch($branchA->id));
        $this->assertSame(1650000, $variant->priceForBranch($branchB->id));
        $ptLocked->details()->delete();
        $ptLocked->delete();

        // 1. Create PurchaseTransaction di Cabang A dengan Update Master ON & Harga Jual Dasar baru = 1.750.000
        $pt = app(CreatePurchaseTransaction::class)->execute([
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'warehouse_id' => $branchA->id,
            'purchase_type' => 'Tunai',
            'status' => 'draft',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'unit_id' => $unit->id,
                    'qty_received' => 3,
                    'price' => 1100000,
                    'selling_price' => 1750000,
                    'update_cost_price' => true,
                    'discount_value' => 0,
                ],
            ],
        ]);

        // Subtotal & grand_total tetap pakai harga beli (3 * 1.100.000 = 3.300.000), bukan selling_price
        $this->assertSame(3300000, (int) $pt->grand_total);
        $this->assertDatabaseHas('purchase_transaction_details', [
            'purchase_transaction_id' => $pt->id,
            'product_variant_id' => $variant->id,
            'price' => 1100000,
            'selling_price' => 1750000,
        ]);

        // Harga jual Cabang A langsung ter-update ke 1.750.000, Cabang B tetap 1.650.000 (isolasi ketat!)
        $variant->refresh();
        $this->assertSame(1750000, $variant->priceForBranch($branchA->id));
        $this->assertSame(1650000, $variant->priceForBranch($branchB->id));

        // 2. Update PurchaseTransaction di Cabang A dengan Harga Jual Dasar baru = 1.800.000
        app(UpdatePurchaseTransaction::class)->execute($pt, [
            'transaction_date' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'branch_id' => $branchA->id,
            'warehouse_id' => $branchA->id,
            'purchase_type' => 'Tunai',
            'status' => 'draft',
            'items' => [
                [
                    'product_variant_id' => $variant->id,
                    'unit_id' => $unit->id,
                    'qty_received' => 3,
                    'price' => 1100000,
                    'selling_price' => 1800000,
                    'update_cost_price' => true,
                    'discount_value' => 0,
                ],
            ],
        ]);

        $variant->refresh();
        $this->assertSame(1800000, $variant->priceForBranch($branchA->id));
        $this->assertSame(1650000, $variant->priceForBranch($branchB->id));
    }
}

