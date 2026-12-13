<?php

namespace Tests\Feature\Reports;

use App\Actions\Procurement\CreatePurchaseTransaction;
use App\Actions\Procurement\GeneratePurchasePriceMovementReport;
use App\Actions\Procurement\GetProductPurchasePriceHistory;
use App\Actions\Procurement\PostPurchaseTransaction;
use App\Filament\Pages\Reports\PurchasePriceMovementReport;
use App\Filament\Pages\Reports\StockListReport;
use App\Models\Branch;
use App\Models\InventoryFifoLayer;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchasePriceMovementReportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;
    private Unit $unitPcs;
    private Supplier $supplierGlobal;
    private Supplier $supplierSumber;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'Diego Music Pontianak',
            'store_name' => 'Diego Music Store Pontianak',
            'sku_prefix' => 'DMS-P',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Soft Guitar Store',
            'store_name' => 'Soft Guitar Store',
            'sku_prefix' => 'SGS',
            'is_active' => true,
        ]);

        $this->seed(RoleAndPermissionSeeder::class);

        $this->owner = User::factory()->create([
            'name' => 'Owner Diego',
            'username' => 'ownerdiego',
            'email' => 'owner@diegomusic.com',
            'is_active' => true,
        ]);
        $this->owner->assignRole('owner');
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);

        $this->unitPcs = Unit::create(['code' => 'PCS', 'name' => 'Pcs']);

        $this->supplierGlobal = Supplier::create([
            'name' => 'PT ASIA GLOBAL PERKASA',
            'phone' => '021-100001',
            'outstanding_debt' => 0,
        ]);

        $this->supplierSumber = Supplier::create([
            'name' => 'PT SUMBER JAYA MUSIK',
            'phone' => '021-200002',
            'outstanding_debt' => 0,
        ]);
    }

    public function test_it_computes_chronological_purchase_price_movement_net_cost_discount_and_trend(): void
    {
        $this->actingAs($this->owner);

        $product = Product::create([
            'name' => 'YAMAHA C315',
            'type' => 'physical',
            'category' => 'Gitar Klasik',
            'brand' => 'Yamaha',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-0031',
            'barcode' => '89900031',
            'name' => 'ANK',
            'price' => 1350000,
            'cost_price' => 900000,
            'hpp' => 900000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variant->id,
            'stock' => 0,
            'hpp' => 0,
        ]);

        // 1. Faktur 2024-02-29: 6 Pcs @ 937.320 (disc 0%, netto = 937.320)
        $pt1 = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierGlobal->id,
            'purchase_type' => 'Kredit',
            'transaction_date' => '2024-02-29',
            'invoice_number' => 'SI.2024.03.00011/01',
            'items' => [[
                'product_variant_id' => $variant->id,
                'qty_received' => 6,
                'unit_id' => $this->unitPcs->id,
                'price' => 937320,
                'update_cost_price' => true,
            ]],
        ]);
        app(PostPurchaseTransaction::class)->execute($pt1);

        // 2. Faktur 2025-11-13: 12 Pcs @ 1.000.000, diskon item 10% (netto = 900.000 - turun dari 937.320)
        $pt2 = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierSumber->id,
            'purchase_type' => 'Kredit',
            'transaction_date' => '2025-11-13',
            'invoice_number' => 'SI.2025.11.00052',
            'enable_item_discount' => true,
            'item_discount_type' => 'percent',
            'items' => [[
                'product_variant_id' => $variant->id,
                'qty_received' => 12,
                'unit_id' => $this->unitPcs->id,
                'price' => 1000000,
                'discount_value' => 10,
                'update_cost_price' => true,
            ]],
        ]);
        app(PostPurchaseTransaction::class)->execute($pt2);

        // 3. Faktur 2026-02-04: 12 Pcs @ 950.000 + ongkir self_direct 230.076 => total 11.630.076 / 12 = 969.173 (naik dari 900.000)
        $pt3 = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierGlobal->id,
            'purchase_type' => 'Tunai',
            'transaction_date' => '2026-02-04',
            'invoice_number' => 'SI.2026.02.00024',
            'shipping_cost' => 230076,
            'shipping_borne_by' => 'self_direct',
            'items' => [[
                'product_variant_id' => $variant->id,
                'qty_received' => 12,
                'unit_id' => $this->unitPcs->id,
                'price' => 950000,
                'update_cost_price' => true,
            ]],
        ]);
        app(PostPurchaseTransaction::class)->execute($pt3);

        // 4. Draft purchase MUST NOT appear in report/history
        app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierGlobal->id,
            'purchase_type' => 'Tunai',
            'transaction_date' => '2026-03-01',
            'invoice_number' => 'DRAFT-IGNORED-01',
            'items' => [[
                'product_variant_id' => $variant->id,
                'qty_received' => 5,
                'unit_id' => $this->unitPcs->id,
                'price' => 1200000,
            ]],
        ]);

        // Assert history action returns newest first & exact FIFO layer unit_cost parity
        $historyResult = app(GetProductPurchasePriceHistory::class)->execute(
            productVariantId: $variant->id,
            branchId: $this->branchA->id,
        );

        $this->assertNotNull($historyResult['variant']);
        $this->assertSame('YAMAHA C315 (ANK)', $historyResult['variant']['full_name']);
        $this->assertSame(30, $historyResult['variant']['stock']);

        $history = $historyResult['history'];
        $this->assertCount(3, $history);

        // Row 0 = 2026-02-04 (newest)
        $this->assertSame('2026-02-04', $history[0]['date']);
        $this->assertSame('SI.2026.02.00024', $history[0]['invoice_number']);
        $this->assertSame('PT ASIA GLOBAL PERKASA', $history[0]['supplier_name']);
        $this->assertSame('0 %', $history[0]['discount_label']);
        $this->assertSame('12 Pcs', $history[0]['qty_label']);
        $this->assertSame(969173, $history[0]['net_unit_cost']);
        $this->assertSame(69173, $history[0]['price_change']);
        $this->assertSame('up', $history[0]['trend']);

        // Verify parity against persisted FIFO layer unit_cost
        $layer3 = InventoryFifoLayer::where('source_type', 'Purchase')
            ->where('source_id', $pt3->id)
            ->where('product_variant_id', $variant->id)
            ->first();
        $this->assertNotNull($layer3);
        $this->assertSame((int) $layer3->unit_cost, $history[0]['net_unit_cost']);

        // Row 1 = 2025-11-13
        $this->assertSame('2025-11-13', $history[1]['date']);
        $this->assertSame('SI.2025.11.00052', $history[1]['invoice_number']);
        $this->assertSame('PT SUMBER JAYA MUSIK', $history[1]['supplier_name']);
        $this->assertSame('10 %', $history[1]['discount_label']);
        $this->assertSame(900000, $history[1]['net_unit_cost']);
        $this->assertSame(-37320, $history[1]['price_change']);
        $this->assertSame('down', $history[1]['trend']);

        // Row 2 = 2024-02-29 (initial)
        $this->assertSame('2024-02-29', $history[2]['date']);
        $this->assertSame('SI.2024.03.00011/01', $history[2]['invoice_number']);
        $this->assertSame(937320, $history[2]['net_unit_cost']);
        $this->assertSame('initial', $history[2]['trend']);

        // Assert summary
        $this->assertSame(3, $historyResult['summary']['purchase_count']);
        $this->assertSame(30, $historyResult['summary']['total_qty_purchased']);
        $this->assertSame(900000, $historyResult['summary']['min_net_cost']);
        $this->assertSame(969173, $historyResult['summary']['max_net_cost']);
        $this->assertSame(969173, $historyResult['summary']['latest_net_cost']);

        // Assert GeneratePurchasePriceMovementReport summary table
        $report = app(GeneratePurchasePriceMovementReport::class)->execute(
            branchId: $this->branchA->id,
        );

        $this->assertSame(1, $report['total_variants']);
        $this->assertSame(1, $report['variants_with_purchases']);
        $this->assertSame(3, $report['total_purchase_lines']);
        $this->assertSame(1, $report['price_increased_count']);

        $row = $report['rows'][0];
        $this->assertSame(1, $row['no']);
        $this->assertSame(3, $row['purchase_count']);
        $this->assertSame(969173, $row['last_net_cost']);
        $this->assertSame('SI.2026.02.00024', $row['last_invoice_number']);
        $this->assertSame('PT ASIA GLOBAL PERKASA', $row['last_supplier_name']);
        $this->assertSame('up', $row['trend']);
    }

    public function test_strict_two_branch_isolation_for_summary_history_and_modals(): void
    {
        $this->actingAs($this->owner);

        // Shared SKU variant present in Branch A and Branch B with isolated stocks, prices & purchases
        $sharedProduct = Product::create([
            'name' => 'Fender Cable 3M',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);
        $sharedVariant = ProductVariant::create([
            'product_id' => $sharedProduct->id,
            'sku' => 'SHARED-CBL-01',
            'name' => 'Standard',
            'price' => 150000,
            'cost_price' => 80000,
            'hpp' => 80000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $sharedVariant->id, 'stock' => 4, 'hpp' => 90000]);
        ProductBranchPrice::create(['branch_id' => $this->branchA->id, 'product_variant_id' => $sharedVariant->id, 'price' => 150000, 'cost_price' => 90000, 'hpp' => 90000]);

        ProductBranchStock::create(['branch_id' => $this->branchB->id, 'product_variant_id' => $sharedVariant->id, 'stock' => 9, 'hpp' => 125000]);
        ProductBranchPrice::create(['branch_id' => $this->branchB->id, 'product_variant_id' => $sharedVariant->id, 'price' => 190000, 'cost_price' => 125000, 'hpp' => 125000]);

        // Branch B-only product
        $betaProduct = Product::create([
            'name' => 'Drum Elektrik Beta Eksklusif',
            'type' => 'physical',
            'category' => 'Drum',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);
        $betaVariant = ProductVariant::create([
            'product_id' => $betaProduct->id,
            'sku' => 'SGS-DRUM-99',
            'name' => 'Standard',
            'price' => 5000000,
            'cost_price' => 3500000,
            'hpp' => 3500000,
            'is_active' => true,
        ]);
        ProductBranchStock::create(['branch_id' => $this->branchB->id, 'product_variant_id' => $betaVariant->id, 'stock' => 2, 'hpp' => 3500000]);

        // Purchase in Branch A (Supplier Global)
        $ptA = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierGlobal->id,
            'purchase_type' => 'Tunai',
            'transaction_date' => '2026-05-10',
            'invoice_number' => 'INV-CABANG-A-01',
            'items' => [[
                'product_variant_id' => $sharedVariant->id,
                'qty_received' => 5,
                'unit_id' => $this->unitPcs->id,
                'price' => 92000,
                'update_cost_price' => true,
            ]],
        ]);
        app(PostPurchaseTransaction::class)->execute($ptA);

        // Purchase in Branch B (Supplier Sumber)
        $ptB = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchB->id,
            'warehouse_id' => $this->branchB->id,
            'supplier_id' => $this->supplierSumber->id,
            'purchase_type' => 'Tunai',
            'transaction_date' => '2026-05-12',
            'invoice_number' => 'INV-CABANG-B-02',
            'items' => [
                [
                    'product_variant_id' => $sharedVariant->id,
                    'qty_received' => 6,
                    'unit_id' => $this->unitPcs->id,
                    'price' => 130000,
                    'update_cost_price' => true,
                ],
                [
                    'product_variant_id' => $betaVariant->id,
                    'qty_received' => 1,
                    'unit_id' => $this->unitPcs->id,
                    'price' => 3600000,
                    'update_cost_price' => true,
                ],
            ],
        ]);
        app(PostPurchaseTransaction::class)->execute($ptB);

        // Restricted Branch A user (no branch.switch, assigned ONLY to Branch A)
        $branchARole = Role::create(['name' => 'Staff Pembelian Cabang A', 'guard_name' => 'web']);
        $branchARole->syncPermissions([
            'bo.access',
            'bo.reports.purchase_price_movement',
            'bo.reports.stock_list',
            'inventory.view_cost',
        ]);

        $branchAUser = User::factory()->create(['is_active' => true]);
        $branchAUser->assignRole($branchARole);
        $branchAUser->branches()->attach($this->branchA->id);

        $this->actingAs($branchAUser);
        session(['pos_active_branch_id' => $this->branchA->id]);

        // Direct action call scoped to Branch A or unauthorized Branch B
        $historyA = app(GetProductPurchasePriceHistory::class)->execute(
            productVariantId: $sharedVariant->id,
            branchId: $this->branchA->id,
            allowedBranchIds: [$this->branchA->id],
        );
        $this->assertCount(1, $historyA['history']);
        $this->assertSame('INV-CABANG-A-01', $historyA['history'][0]['invoice_number']);
        $this->assertSame(92000, $historyA['history'][0]['net_unit_cost']);

        $blockedCrossBranch = app(GetProductPurchasePriceHistory::class)->execute(
            productVariantId: $betaVariant->id,
            branchId: $this->branchB->id,
            allowedBranchIds: [$this->branchA->id],
        );
        $this->assertNull($blockedCrossBranch['variant']);
        $this->assertSame([], $blockedCrossBranch['history']);

        $reportRowsA = app(GeneratePurchasePriceMovementReport::class)->execute(
            branchId: $this->branchA->id,
            allowedBranchIds: [$this->branchA->id],
        )['rows'];
        $this->assertCount(1, $reportRowsA);
        $this->assertSame('PT ASIA GLOBAL PERKASA', $reportRowsA[0]['last_supplier_name']);
        $this->assertSame(92000, $reportRowsA[0]['last_net_cost']);

        // Livewire PurchasePriceMovementReport: sees Branch A only, blocks Branch B drilldown
        Livewire::actingAs($branchAUser)
            ->test(PurchasePriceMovementReport::class)
            ->assertStatus(200)
            ->assertSee('Fender Cable 3M')
            ->assertSee('PT ASIA GLOBAL PERKASA')
            ->assertSee('92.000')
            ->assertDontSee('Drum Elektrik Beta Eksklusif')
            ->assertDontSee('INV-CABANG-B-02')
            ->assertDontSee('130.000')
            ->assertDontSee('3.500.000')
            ->call('openPriceHistory', $betaVariant->id)
            ->assertSet('showPurchaseHistoryModal', false)
            ->assertSet('selectedPurchaseVariant', null)
            ->call('openPriceHistory', $sharedVariant->id)
            ->assertSet('showPurchaseHistoryModal', true)
            ->assertSee('INV-CABANG-A-01')
            ->assertDontSee('INV-CABANG-B-02');

        // Livewire StockListReport: clicking Branch A shared item opens ONLY Branch A invoice, and Branch B item is blocked
        Livewire::actingAs($branchAUser)
            ->test(StockListReport::class)
            ->assertStatus(200)
            ->assertSee('Fender Cable 3M')
            ->assertDontSee('Drum Elektrik Beta Eksklusif')
            ->call('openPurchaseHistory', $betaVariant->id)
            ->assertSet('showPurchaseHistoryModal', false)
            ->assertSet('selectedPurchaseVariant', null)
            ->call('openPurchaseHistory', $sharedVariant->id)
            ->assertSet('showPurchaseHistoryModal', true)
            ->assertSee('INV-CABANG-A-01')
            ->assertDontSee('INV-CABANG-B-02');
    }

    public function test_rbac_gating_and_cost_field_sensitivity(): void
    {
        $product = Product::create([
            'name' => 'Senar Elixir 10-46',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-SENAR-01',
            'name' => 'Standard',
            'price' => 250000,
            'cost_price' => 175000,
            'hpp' => 175000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variant->id,
            'stock' => 15,
            'hpp' => 175000,
        ]);

        // 1. User without bo.reports.purchase_price_movement cannot access page
        $noReportRole = Role::create(['name' => 'Kasir Terbatas', 'guard_name' => 'web']);
        $noReportRole->syncPermissions(['bo.access']);
        $noReportUser = User::factory()->create(['is_active' => true]);
        $noReportUser->assignRole($noReportRole);
        $noReportUser->branches()->attach($this->branchA->id);

        $this->actingAs($noReportUser);
        $this->assertFalse(PurchasePriceMovementReport::canAccess());

        // 2. User WITH bo.reports.purchase_price_movement but WITHOUT inventory.view_cost cannot view prices or open modal
        $maskedRole = Role::create(['name' => 'Staf Stok Tanpa Harga Modal', 'guard_name' => 'web']);
        $maskedRole->syncPermissions(['bo.access', 'bo.reports.purchase_price_movement']);
        $maskedUser = User::factory()->create(['is_active' => true]);
        $maskedUser->assignRole($maskedRole);
        $maskedUser->branches()->attach($this->branchA->id);

        $this->actingAs($maskedUser);
        session(['pos_active_branch_id' => $this->branchA->id]);
        $this->assertTrue(PurchasePriceMovementReport::canAccess());

        Livewire::actingAs($maskedUser)
            ->test(PurchasePriceMovementReport::class)
            ->assertStatus(200)
            ->assertSee('Senar Elixir 10-46')
            ->assertDontSee('175.000')
            ->assertDontSee('Netto Terakhir')
            ->call('openPriceHistory', $variant->id)
            ->assertSet('showPurchaseHistoryModal', false)
            ->assertSet('selectedPurchaseVariant', null);
    }

    public function test_purchase_price_movement_report_page_filters_modal_and_exports(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $productBought = Product::create([
            'name' => 'Keyboard Roland XPS-10',
            'type' => 'physical',
            'category' => 'Keyboard',
            'brand' => 'Roland',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);
        $variantBought = ProductVariant::create([
            'product_id' => $productBought->id,
            'sku' => 'DMS-P-XPS10',
            'name' => 'Red',
            'price' => 9500000,
            'cost_price' => 7500000,
            'hpp' => 7500000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variantBought->id,
            'stock' => 1,
            'hpp' => 7500000,
        ]);

        $productUnbought = Product::create([
            'name' => 'Softcase Standar Belum Pernah Beli',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'unit_id' => $this->unitPcs->id,
            'is_active' => true,
        ]);
        $variantUnbought = ProductVariant::create([
            'product_id' => $productUnbought->id,
            'sku' => 'DMS-P-BAG01',
            'name' => 'Standard',
            'price' => 120000,
            'cost_price' => 60000,
            'hpp' => 60000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'branch_id' => $this->branchA->id,
            'product_variant_id' => $variantUnbought->id,
            'stock' => 0,
            'hpp' => 60000,
        ]);

        $pt = app(CreatePurchaseTransaction::class)->execute([
            'branch_id' => $this->branchA->id,
            'warehouse_id' => $this->branchA->id,
            'supplier_id' => $this->supplierGlobal->id,
            'purchase_type' => 'Kredit',
            'transaction_date' => '2026-04-15',
            'invoice_number' => 'INV-ROLAND-2026',
            'items' => [[
                'product_variant_id' => $variantBought->id,
                'qty_received' => 2,
                'unit_id' => $this->unitPcs->id,
                'price' => 7500000,
                'update_cost_price' => true,
            ]],
        ]);
        app(PostPurchaseTransaction::class)->execute($pt);

        Livewire::actingAs($this->owner)
            ->test(PurchasePriceMovementReport::class)
            ->assertStatus(200)
            ->assertSee('Laporan Pergerakan Harga Beli')
            ->assertSee('Keyboard Roland XPS-10 (Red)')
            ->assertSee('Softcase Standar Belum Pernah Beli')
            ->set('data.only_with_purchases', '1')
            ->assertSee('Keyboard Roland XPS-10 (Red)')
            ->assertDontSee('Softcase Standar Belum Pernah Beli')
            ->call('openPriceHistory', $variantBought->id)
            ->assertSet('showPurchaseHistoryModal', true)
            ->assertSee('INV-ROLAND-2026')
            ->assertSee('PT ASIA GLOBAL PERKASA')
            ->assertSee('2 Pcs')
            ->call('closePurchaseHistory')
            ->assertSet('showPurchaseHistoryModal', false)
            ->call('printPdf')
            ->call('exportExcel')
            ->assertStatus(200);
    }
}
