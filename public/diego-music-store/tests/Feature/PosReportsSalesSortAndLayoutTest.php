<?php

namespace Tests\Feature;

use App\Helpers\ReportHelper;
use App\Livewire\PosReportsSales;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleCategory;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosReportsSalesSortAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_erp_sales_report_defaults_to_today_shows_all_sorts_oldest_or_newest_and_isolates_branches(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create();
        $owner->assignRole($ownerRole);

        $branchA = Branch::create(['name' => 'Cabang A', 'code' => 'CBA', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang B', 'code' => 'CBB', 'is_active' => true]);

        SaleCategory::create(['branch_id' => $branchA->id, 'name' => 'Retail', 'show_in_sales_report_default' => true]);
        SaleCategory::create(['branch_id' => $branchB->id, 'name' => 'Retail', 'show_in_sales_report_default' => true]);

        $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs', 'conversion_factor' => 1, 'is_active' => true]);
        $product = Product::create(['name' => 'Gitar Akustik', 'type' => 'physical', 'category' => 'Gitar', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'GTR-01', 'name' => 'Natural', 'price' => 500000, 'cost_price' => 300000, 'hpp' => 300000, 'is_active' => true]);

        $today = Carbon::today();

        $saleEarlier = Sale::create([
            'branch_id' => $branchA->id,
            'invoice_number' => 'INV-A-001',
            'invoice_date' => $today->toDateString(),
            'sale_category' => 'Retail',
            'payment_method' => 'Tunai',
            'subtotal' => 500000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 500000,
            'status' => 'completed',
            'sales_rep_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
        $saleEarlier->forceFill(['created_at' => $today->copy()->setTime(9, 15, 0)])->saveQuietly();
        SaleItem::create([
            'sale_id' => $saleEarlier->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_amount' => 0,
            'total_price' => 500000,
        ]);

        $saleLater = Sale::create([
            'branch_id' => $branchA->id,
            'invoice_number' => 'INV-A-002',
            'invoice_date' => $today->toDateString(),
            'sale_category' => 'Retail',
            'payment_method' => 'Tunai',
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 1000000,
            'status' => 'completed',
            'sales_rep_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
        $saleLater->forceFill(['created_at' => $today->copy()->setTime(15, 40, 0)])->saveQuietly();
        SaleItem::create([
            'sale_id' => $saleLater->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'unit_price' => 500000,
            'discount_amount' => 0,
            'total_price' => 1000000,
        ]);

        // Branch B sale should never leak into Branch A report
        $saleBranchB = Sale::create([
            'branch_id' => $branchB->id,
            'invoice_number' => 'INV-B-999',
            'invoice_date' => $today->toDateString(),
            'sale_category' => 'Retail',
            'payment_method' => 'Tunai',
            'subtotal' => 750000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 750000,
            'status' => 'completed',
            'sales_rep_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
        SaleItem::create([
            'sale_id' => $saleBranchB->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 750000,
            'discount_amount' => 0,
            'total_price' => 750000,
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        // 1. ReportHelper oldest (terbaru di bawah) vs newest (terbaru di atas) + invoice_time + grand_total
        $oldestReport = ReportHelper::getDailySalesDetailReport([
            'dateFrom' => $today->toDateString(),
            'dateTo' => $today->toDateString(),
            'branchId' => $branchA->id,
            'sortOrder' => 'oldest',
        ]);
        $this->assertCount(2, $oldestReport['items']);
        $this->assertSame('INV-A-001', $oldestReport['items'][0]['invoice_number']);
        $this->assertSame('09:15', $oldestReport['items'][0]['invoice_time']);
        $this->assertSame(500000.0, $oldestReport['items'][0]['grand_total']);
        $this->assertSame('INV-A-002', $oldestReport['items'][1]['invoice_number']);
        $this->assertSame('15:40', $oldestReport['items'][1]['invoice_time']);
        $this->assertSame(1000000.0, $oldestReport['items'][1]['grand_total']);

        $newestReport = ReportHelper::getDailySalesDetailReport([
            'dateFrom' => $today->toDateString(),
            'dateTo' => $today->toDateString(),
            'branchId' => $branchA->id,
            'sortOrder' => 'newest',
        ]);
        $this->assertSame('INV-A-002', $newestReport['items'][0]['invoice_number']);
        $this->assertSame('INV-A-001', $newestReport['items'][1]['invoice_number']);

        // 2. Livewire component defaults: today, perPage=10, sortOrder='oldest', header sort toggle, branch isolated, no Urutan Transaksi dropdown
        $component = Livewire::test(PosReportsSales::class)
            ->assertDontSee('Urutan Transaksi')
            ->assertSet('dateFrom', $today->format('Y-m-d'))
            ->assertSet('dateTo', $today->format('Y-m-d'))
            ->assertSet('perPage', 10)
            ->assertSet('sortOrder', 'oldest')
            ->assertSeeInOrder(['09:15', 'INV-A-001', '15:40', 'INV-A-002'])
            ->assertDontSee('INV-B-999')
            ->call('sortBy', 'invoice_date')
            ->assertSet('sortOrder', 'newest')
            ->assertSeeInOrder(['15:40', 'INV-A-002', '09:15', 'INV-A-001'])
            ->call('sortBy', 'invoice_date')
            ->assertSet('sortOrder', 'oldest')
            ->assertSeeInOrder(['09:15', 'INV-A-001', '15:40', 'INV-A-002'])
            ->call('sortBy', 'invoice_date')
            ->set('perPage', 1);

        $paginator = $component->viewData('paginatedReportData')['paginated_items'];
        $this->assertSame(2, $paginator->total());
        $this->assertCount(1, $paginator->items());
        $this->assertSame('INV-A-002', $paginator->items()[0]['invoice_number']);

        // 3. Item-level sales rep shown below product name only when different from transaction's primary sales_rep_id
        $otherSales = User::factory()->create(['name' => 'Ramadhan Item Sales']);
        $multiSalesOrder = Sale::create([
            'branch_id' => $branchA->id,
            'invoice_number' => 'INV-A-003',
            'invoice_date' => $today->toDateString(),
            'sale_category' => 'Retail',
            'payment_method' => 'Tunai',
            'subtotal' => 1000000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'grand_total' => 1000000,
            'status' => 'completed',
            'sales_rep_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
        $multiSalesOrder->forceFill(['created_at' => $today->copy()->setTime(17, 0, 0)])->saveQuietly();
        SaleItem::create([
            'sale_id' => $multiSalesOrder->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_amount' => 0,
            'total_price' => 500000,
            'sales_rep_id' => $owner->id, // same as primary sales rep
        ]);
        SaleItem::create([
            'sale_id' => $multiSalesOrder->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'unit_price' => 500000,
            'discount_amount' => 0,
            'total_price' => 500000,
            'sales_rep_id' => $otherSales->id, // different sales rep per item
        ]);

        $multiReport = ReportHelper::getDailySalesDetailReport([
            'dateFrom' => $today->toDateString(),
            'dateTo' => $today->toDateString(),
            'branchId' => $branchA->id,
            'search' => 'INV-A-003',
            'sortOrder' => 'oldest',
        ]);
        $this->assertNull($multiReport['items'][0]['item_sales_rep_name']);
        $this->assertSame('Ramadhan Item Sales', $multiReport['items'][1]['item_sales_rep_name']);

        Livewire::test(PosReportsSales::class)
            ->set('search', 'INV-A-003')
            ->assertSee('Sales : Ramadhan Item Sales');
    }
}
