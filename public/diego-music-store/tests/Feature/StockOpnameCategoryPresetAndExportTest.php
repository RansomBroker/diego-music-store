<?php

namespace Tests\Feature;

use App\Actions\StockOpname\ActivateStockOpnamePeriod;
use App\Actions\StockOpname\BuildStockOpnameAssignmentExportData;
use App\Exports\StockOpnameAssignmentExport;
use App\Livewire\StockOpnameTasks;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\StockOpnameAssignment;
use App\Models\StockOpnamePeriod;
use App\Models\StockOpnamePreset;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockOpnameCategoryPresetAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preset_categories_filter_employee_products_block_other_categories_and_export_isolated_per_branch(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);

        $owner = User::factory()->create();
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'Cabang A', 'code' => 'CBA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang B', 'code' => 'CBB', 'is_active' => true]);

        $staffA = User::factory()->create();
        $staffA->assignRole($ownerRole);
        $staffA->branches()->attach($branchA->id);
        Employee::create(['user_id' => $staffA->id, 'branch_id' => $branchA->id, 'nik' => 'EMP-TEST-01', 'name' => 'Staff A', 'is_active' => true]);

        $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs', 'conversion_factor' => 1, 'is_active' => true]);

        // Product 1: Category "Gitar" on Branch A (stock 10) & Branch B (stock 50)
        $guitar = Product::create(['name' => 'Fender Strat', 'type' => 'physical', 'category' => 'Gitar', 'unit_id' => $unit->id, 'is_active' => true]);
        $guitarVar = ProductVariant::create(['product_id' => $guitar->id, 'sku' => 'GTR-001', 'name' => 'Sunburst', 'price' => 5000000, 'cost_price' => 3000000, 'hpp' => 3000000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $guitarVar->id, 'stock' => 10]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $guitarVar->id, 'stock' => 50]);

        // Product 2: Category "Drum" on Branch A (stock 4) — MUST NOT appear for Gitar assignment!
        $drum = Product::create(['name' => 'Pearl Export', 'type' => 'physical', 'category' => 'Drum', 'unit_id' => $unit->id, 'is_active' => true]);
        $drumVar = ProductVariant::create(['product_id' => $drum->id, 'sku' => 'DRM-001', 'name' => 'Black', 'price' => 8000000, 'cost_price' => 5000000, 'hpp' => 5000000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $drumVar->id, 'stock' => 4]);

        // Product 3: Category "Gitar" ONLY on Branch B — MUST NOT leak into Branch A!
        $guitarB = Product::create(['name' => 'Gibson Cabang B Only', 'type' => 'physical', 'category' => 'Gitar', 'unit_id' => $unit->id, 'is_active' => true]);
        $guitarBVar = ProductVariant::create(['product_id' => $guitarB->id, 'sku' => 'GTR-B99', 'name' => 'Gold', 'price' => 9000000, 'cost_price' => 6000000, 'hpp' => 6000000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $branchB->id, 'product_variant_id' => $guitarBVar->id, 'stock' => 3]);

        // Create Preset with Category ["Gitar"] on Branch A
        $presetA = StockOpnamePreset::create([
            'branch_id' => $branchA->id,
            'name' => 'Rak Lantai 1',
            'categories' => ['Gitar'],
            'is_active' => true,
        ]);

        $this->actingAs($owner);
        $periodA = StockOpnamePeriod::create([
            'branch_id' => $branchA->id,
            'period' => now()->startOfMonth()->toDateString(),
            'name' => 'SO Desember 2026',
            'status' => StockOpnamePeriod::STATUS_DRAFT,
            'created_by' => $owner->id,
        ]);

        $assignment = StockOpnameAssignment::create([
            'stock_opname_period_id' => $periodA->id,
            'stock_opname_preset_id' => $presetA->id,
            'assigned_user_id' => $staffA->id,
        ]);

        // Assignment automatically inherits preset categories
        $this->assertSame(['Gitar'], $assignment->fresh()->effectiveCategories());
        $this->assertTrue($assignment->isProductCategoryAllowed('Gitar'));
        $this->assertFalse($assignment->isProductCategoryAllowed('Drum'));

        // Activate period
        app(ActivateStockOpnamePeriod::class)->execute($periodA);

        // 1. Export data (PDF & Excel) contains ONLY Branch A's "Gitar" (stock 10), NOT Drum & NOT Branch B's guitar
        $exportData = app(BuildStockOpnameAssignmentExportData::class)->execute($periodA);
        $this->assertCount(1, $exportData['sections']);
        $this->assertCount(1, $exportData['flat_rows']);
        $this->assertSame('GTR-001', $exportData['flat_rows'][0]['sku']);
        $this->assertSame(10, $exportData['flat_rows'][0]['system_qty']);

        $excelExport = new StockOpnameAssignmentExport($exportData['flat_rows'], $periodA->name);
        $this->assertCount(1, $excelExport->array());

        // PDF view renders cleanly
        $pdfHtml = view('reports.stock-opname-assignment-pdf', $exportData)->render();
        $this->assertStringContainsString('Rak Lantai 1', $pdfHtml);
        $this->assertStringContainsString('GTR-001', $pdfHtml);
        $this->assertStringNotContainsString('DRM-001', $pdfHtml);
        $this->assertStringNotContainsString('GTR-B99', $pdfHtml);

        // 2. Employee FO StockOpnameTasks: sees ONLY Gitar products, and saveCount blocks Drum
        $this->actingAs($staffA);
        session(['pos_active_branch_id' => $branchA->id]);

        $component = Livewire::test(StockOpnameTasks::class)
            ->assertSee('Gitar')
            ->call('startTask', $assignment->id);

        $visibleProducts = $component->viewData('products');
        $this->assertCount(1, $visibleProducts);
        $this->assertSame($guitarVar->id, (int) $visibleProducts->first()->id);

        // Attempting to save count for Drum (outside assigned category) is blocked by validation
        $component
            ->set('selectedVariantId', $drumVar->id)
            ->set('selectedPhysicalQty', '4')
            ->call('saveCount')
            ->assertHasErrors(['selectedPhysicalQty']);

        // Saving count for Gitar succeeds
        $component
            ->set('selectedVariantId', $guitarVar->id)
            ->set('selectedPhysicalQty', '9')
            ->call('saveCount')
            ->assertHasNoErrors();
    }
}
