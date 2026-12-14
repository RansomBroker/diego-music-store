<?php

namespace Tests\Feature;

use App\Actions\Sales\CreatePOSSale;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ServiceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosServiceItemTechnicianTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branchA;
    private Branch $branchB;
    private ProductVariant $serviceVariant;
    private ProductVariant $physicalVariant;

    protected function setUp(): void
    {
        parent::setUp();

        Account::firstOrCreate(['code' => '1-1000'], ['name' => 'Kas Utama', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1200'], ['name' => 'Piutang Dagang', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1110'], ['name' => 'Bank BCA', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1-1300'], ['name' => 'Persediaan Barang', 'classification' => 'Asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4-1000'], ['name' => 'Pendapatan Penjualan', 'classification' => 'Revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5-1000'], ['name' => 'Harga Pokok Penjualan', 'classification' => 'Expense', 'is_active' => true]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);

        $this->branchA = Branch::create([
            'name' => 'Cabang A',
            'code' => 'CAB-A',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'name' => 'Cabang B',
            'code' => 'CAB-B',
            'is_active' => true,
        ]);

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->sync([$this->branchA->id, $this->branchB->id]);
        $this->actingAs($this->owner);

        session(['pos_active_branch_id' => $this->branchA->id]);

        PricingTier::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Umum / Retail',
            'price_follows_hpp' => false,
        ]);

        CashSession::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->owner->id,
            'starting_cash' => 100000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $serviceProduct = Product::create([
            'name' => 'Jasa Setup Gitar',
            'type' => 'service',
            'is_active' => true,
        ]);
        $this->serviceVariant = ProductVariant::create([
            'product_id' => $serviceProduct->id,
            'sku' => 'SVC-SETUP-01',
            'name' => 'Standard',
            'price' => 150000,
            'is_active' => true,
        ]);

        $physicalProduct = Product::create([
            'name' => 'Senar Gitar DAddario',
            'type' => 'physical',
            'is_active' => true,
        ]);
        $this->physicalVariant = ProductVariant::create([
            'product_id' => $physicalProduct->id,
            'sku' => 'DMS-STR-01',
            'name' => 'Default',
            'price' => 120000,
            'cost_price' => 70000,
            'hpp' => 70000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $this->physicalVariant->id,
            'branch_id' => $this->branchA->id,
            'stock' => 10,
            'hpp' => 70000,
        ]);
    }

    public function test_technician_dropdown_only_renders_for_service_items_and_is_branch_isolated(): void
    {
        $techRole = Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'staff_gudang', 'guard_name' => 'web']);

        $techA = User::factory()->create(['name' => 'Karyawan Cabang A', 'is_active' => true]);
        $techA->assignRole($staffRole);
        $techA->branches()->attach($this->branchA->id);
        $techA->employee()->update(['branch_id' => $this->branchA->id]);

        $techB = User::factory()->create(['name' => 'Teknisi Cabang B', 'is_active' => true]);
        $techB->assignRole($techRole);
        $techB->branches()->attach($this->branchB->id);
        $techB->employee()->update(['branch_id' => $this->branchB->id]);

        // Hanya item fisik: dropdown teknisi tidak muncul
        $componentPhysical = Livewire::test('App\Livewire\POS')
            ->call('addToCart', $this->physicalVariant->id);

        $componentPhysical->assertDontSee('- Teknisi (Opt) -');

        // Tambah item jasa: dropdown teknisi muncul dan memuat seluruh karyawan Cabang A (bukan Cabang B)
        $componentService = Livewire::test('App\Livewire\POS')
            ->call('addToCart', $this->serviceVariant->id);

        $componentService
            ->assertSee('- Teknisi (Opt) -')
            ->assertSee('Karyawan Cabang A')
            ->assertDontSee('Teknisi Cabang B');

        $technicianIds = $componentService->instance()->technicians->pluck('id')->all();
        $this->assertContains($techA->id, $technicianIds);
        $this->assertNotContains($techB->id, $technicianIds);
    }

    public function test_selecting_technician_on_one_off_service_item_persists_to_sale_item_without_auto_service_order(): void
    {
        $techRole = Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);
        $techA = User::factory()->create(['name' => 'Teknisi Andi', 'is_active' => true]);
        $techA->assignRole($techRole);
        $techA->branches()->attach($this->branchA->id);
        $techA->employee()->update(['branch_id' => $this->branchA->id]);

        $component = Livewire::test('App\Livewire\POS')
            ->call('addToCart', $this->serviceVariant->id)
            ->call('updateItemTechnician', $this->serviceVariant->id, $techA->id)
            ->assertSet('cart.' . $this->serviceVariant->id . '.technician_id', $techA->id);

        $component->call('executeCheckout', [
            'selectedPaymentMethods' => ['cash'],
            'paymentAmounts' => ['cash' => 150000],
            'paymentSubMethods' => [],
            'paymentRefs' => [],
            'amountCash' => 150000,
            'amountDebit' => 0,
            'amountCredit' => 0,
            'debitRef' => '',
            'notes' => '',
        ]);

        $sale = Sale::latest('id')->firstOrFail();
        $saleItem = SaleItem::where('sale_id', $sale->id)
            ->where('product_variant_id', $this->serviceVariant->id)
            ->firstOrFail();

        $this->assertSame($techA->id, (int) $saleItem->technician_id);
        $this->assertNull(ServiceOrder::where('sale_id', $sale->id)->first());
    }

    public function test_leaving_technician_empty_stores_null_on_sale_item(): void
    {
        $salesRole = Role::firstOrCreate(['name' => 'sales', 'guard_name' => 'web']);
        $salesUser = User::factory()->create(['name' => 'Sales Budi', 'is_active' => true]);
        $salesUser->assignRole($salesRole);
        $salesUser->branches()->attach($this->branchA->id);
        $salesUser->employee()->update(['branch_id' => $this->branchA->id]);

        $sale = app(CreatePOSSale::class)->execute([
            'branch_id' => $this->branchA->id,
            'sales_rep_id' => $salesUser->id,
            'payment_method' => 'cash',
            'items' => [
                [
                    'variant_id' => $this->serviceVariant->id,
                    'qty' => 1,
                    'price' => 150000,
                    'technician_id' => null,
                ],
            ],
        ]);

        $saleItem = SaleItem::where('sale_id', $sale->id)->firstOrFail();
        $this->assertNull($saleItem->technician_id);
        $this->assertNull(ServiceOrder::where('sale_id', $sale->id)->first());
    }
}
