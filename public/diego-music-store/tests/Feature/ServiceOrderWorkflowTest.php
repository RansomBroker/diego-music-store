<?php

namespace Tests\Feature;

use App\Livewire\POS;
use App\Livewire\PosServiceManagement;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Branch $branchA;
    private Branch $branchB;
    private ProductVariant $serviceVariant1;
    private ProductVariant $serviceVariant2;
    private ProductVariant $sparepartBranchA;
    private ProductVariant $sparepartBranchB;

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
        Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);

        $this->branchA = Branch::create([
            'name' => 'Cabang Pontianak',
            'code' => 'PTK',
            'store_name' => 'Diego Pontianak',
            'phone' => '08111111',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'name' => 'Cabang Soft Guitar',
            'code' => 'SFT',
            'store_name' => 'Soft Guitar',
            'phone' => '08222222',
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
            'starting_cash' => 200000,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        $svc1 = Product::create(['name' => 'Jasa Ganti Senar', 'type' => 'service', 'is_active' => true]);
        $this->serviceVariant1 = ProductVariant::create([
            'product_id' => $svc1->id,
            'sku' => 'SVC-SENAR',
            'name' => 'Standard',
            'price' => 50000,
            'is_active' => true,
        ]);

        $svc2 = Product::create(['name' => 'Jasa Setup Neck Gitar', 'type' => 'service', 'is_active' => true]);
        $this->serviceVariant2 = ProductVariant::create([
            'product_id' => $svc2->id,
            'sku' => 'SVC-NECK',
            'name' => 'Full',
            'price' => 150000,
            'is_active' => true,
        ]);

        $partA = Product::create(['name' => 'Senar Elixir Nanoweb', 'type' => 'physical', 'is_active' => true]);
        $this->sparepartBranchA = ProductVariant::create([
            'product_id' => $partA->id,
            'sku' => 'PART-A-01',
            'name' => '0.10',
            'price' => 220000,
            'cost_price' => 150000,
            'hpp' => 150000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $this->sparepartBranchA->id,
            'branch_id' => $this->branchA->id,
            'stock' => 5,
            'hpp' => 150000,
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $this->sparepartBranchA->id,
            'branch_id' => $this->branchA->id,
            'price' => 225000,
            'cost_price' => 150000,
            'hpp' => 150000,
        ]);

        $partB = Product::create(['name' => 'Pickup Cabang B Khusus', 'type' => 'physical', 'is_active' => true]);
        $this->sparepartBranchB = ProductVariant::create([
            'product_id' => $partB->id,
            'sku' => 'PART-B-01',
            'name' => 'Humbucker',
            'price' => 450000,
            'cost_price' => 300000,
            'hpp' => 300000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $this->sparepartBranchB->id,
            'branch_id' => $this->branchB->id,
            'stock' => 4,
            'hpp' => 300000,
        ]);
    }

    public function test_one_off_service_paid_at_pos_does_not_create_service_order_or_qr_on_receipt(): void
    {
        $component = Livewire::test(POS::class)
            ->call('addToCart', $this->serviceVariant1->id)
            ->assertSee('Simpan sebagai Service');

        $component->call('executeCheckout', [
            'selectedPaymentMethods' => ['cash'],
            'paymentAmounts' => ['cash' => 50000],
            'paymentSubMethods' => [],
            'paymentRefs' => [],
            'amountCash' => 50000,
            'amountDebit' => 0,
            'amountCredit' => 0,
            'debitRef' => '',
            'notes' => '',
        ]);

        $sale = Sale::latest('id')->firstOrFail();
        $this->assertDatabaseCount('service_orders', 0);

        $response = $this->get(route('pos.receipt', $sale));
        $response->assertOk();
        $response->assertDontSee('INFORMASI BARANG SERVICE');
        $response->assertDontSee('api.qrserver.com');
    }

    public function test_save_as_service_with_multiple_service_items_creates_single_ticket_and_price_free_qr_receipt(): void
    {
        $customer = Customer::create([
            'name' => 'Rudi Pelanggan',
            'phone' => '081299887766',
        ]);

        $component = Livewire::test(POS::class)
            // Tanpa item jasa tombol tidak tampil
            ->assertDontSee('Simpan sebagai Service')
            ->call('addToCart', $this->serviceVariant1->id)
            ->call('addToCart', $this->serviceVariant2->id)
            ->assertSee('Simpan sebagai Service')
            ->call('openSaveServiceModal')
            ->assertSet('showSaveServiceModal', true)
            ->call('selectServiceCustomer', $customer->id, $customer->name, $customer->phone)
            ->assertSet('serviceCustomerPhone', '081299887766')
            ->set('serviceDeviceName', 'Gitar Akustik Yamaha F310')
            ->set('serviceTechnicianName', 'Teknisi Freelance Jaya')
            ->call('saveAsServiceOrder');

        // Hanya 1 ServiceOrder (1 QR) meskipun ada 2 item jasa di cart, dan transaksi belum selesai (sale_id null)
        $this->assertDatabaseCount('service_orders', 1);
        $this->assertDatabaseCount('sales', 0);

        $order = ServiceOrder::with('items')->firstOrFail();
        $this->assertNull($order->sale_id);
        $this->assertSame('Rudi Pelanggan', $order->customer_name);
        $this->assertSame('081299887766', $order->customer_phone);
        $this->assertSame('Gitar Akustik Yamaha F310', $order->device_name);
        $this->assertSame('Teknisi Freelance Jaya', $order->technician_display_name);
        $this->assertCount(2, $order->items);
        $this->assertSame(200000, (int) $order->total_cost);

        $component
            ->assertSet('cart', [])
            ->assertSet('showSaveServiceModal', false)
            ->assertDispatched('open-draft-bill', url: route('pos.service-ticket', $order->id));

        // Cetak Struk Tiket Service: ada 1 QR Code, tanpa harga sama sekali
        $ticketResponse = $this->get(route('pos.service-ticket', $order));
        $ticketResponse->assertOk();
        $ticketResponse->assertSee($order->ticket_code);
        $ticketResponse->assertSee('Gitar Akustik Yamaha F310');
        $ticketResponse->assertSee('Teknisi Freelance Jaya');
        $ticketResponse->assertSee('api.qrserver.com');
        $ticketResponse->assertDontSee('50.000');
        $ticketResponse->assertDontSee('150.000');
        $ticketResponse->assertDontSee('200.000');
        $ticketResponse->assertDontSee('Rp ');

        $this->assertSame(1, substr_count($ticketResponse->getContent(), 'api.qrserver.com'));
    }

    public function test_branch_isolation_for_employees_and_service_catalog_then_terbitkan_struk_to_pos(): void
    {
        $cashierRole = Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);

        $empA = User::factory()->create(['name' => 'Karyawan Pontianak', 'is_active' => true]);
        $empA->assignRole($cashierRole);
        $empA->branches()->attach($this->branchA->id);
        $empA->employee()->update(['branch_id' => $this->branchA->id]);

        $empB = User::factory()->create(['name' => 'Karyawan Soft Guitar', 'is_active' => true]);
        $empB->assignRole($cashierRole);
        $empB->branches()->attach($this->branchB->id);
        $empB->employee()->update(['branch_id' => $this->branchB->id]);

        // 1. Buat ServiceOrder di Cabang A (dengan simpan pelanggan manual + teknisi dari dropdown karyawan Cabang A)
        Livewire::test(POS::class)
            ->call('addToCart', $this->serviceVariant2->id)
            ->call('openSaveServiceModal')
            ->assertSee('Karyawan Pontianak')
            ->assertDontSee('Karyawan Soft Guitar')
            ->set('serviceCustomerName', 'Andi Walkin')
            ->set('serviceCustomerPhone', '081900011122')
            ->set('serviceCreateNewCustomer', true)
            ->set('serviceDeviceName', 'Ibanez RG350')
            ->set('serviceTechnicianId', $empA->id)
            ->call('saveAsServiceOrder');

        $order = ServiceOrder::firstOrFail();
        $this->assertNotNull($order->customer_id);
        $this->assertDatabaseHas('customers', ['name' => 'Andi Walkin', 'phone' => '081900011122']);

        // 2. Di Manajemen Service Cabang A: tambah sparepart dari katalog Cabang A (produk Cabang B terisolasi tidak muncul)
        $svcMgmt = Livewire::test(PosServiceManagement::class)
            ->assertSee($order->ticket_code)
            ->assertSee("href=\"/pos?from_service={$order->id}\"", false)
            ->call('openEditModal', $order->id)
            ->assertSee('Karyawan Pontianak')
            ->assertDontSee('Karyawan Soft Guitar')
            ->set('productSearch', 'Pickup Cabang B')
            ->assertDontSee('Pickup Cabang B Khusus')
            ->set('productSearch', 'Senar Elixir')
            ->assertSee('Senar Elixir Nanoweb')
            ->call('addProductToServiceOrder', $this->sparepartBranchA->id)
            ->set('editEstimatedCost', 150000)
            ->set('editStatus', 'completed')
            ->call('saveServiceOrder');

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertCount(2, $order->items);
        // 150.000 (Jasa Setup) + 225.000 (Harga cabang A untuk Senar Elixir) = 375.000
        $this->assertSame(375000, (int) $order->total_cost);

        // 3. Terbitkan Struk -> masuk POS via ?from_service={id} lalu checkout
        $posFromService = Livewire::withQueryParams(['from_service' => $order->id])
            ->test(POS::class)
            ->assertSet('sourceServiceOrderId', $order->id)
            ->assertSet('sourceServiceTicketCode', $order->ticket_code)
            ->assertSet('grandTotal', 375000)
            ->assertDontSee('Simpan sebagai Service');

        $posFromService->call('executeCheckout', [
            'selectedPaymentMethods' => ['cash'],
            'paymentAmounts' => ['cash' => 375000],
            'paymentSubMethods' => [],
            'paymentRefs' => [],
            'amountCash' => 375000,
            'amountDebit' => 0,
            'amountCredit' => 0,
            'debitRef' => '',
            'notes' => '',
        ]);

        // Pastikan tidak ada ServiceOrder duplikat, sale_id tertaut, status picked_up, dan stok sparepart Cabang A terpotong
        $this->assertDatabaseCount('service_orders', 1);
        $order->refresh();
        $this->assertNotNull($order->sale_id);
        $this->assertSame('picked_up', $order->status);
        $this->assertSame(375000, (int) $order->total_cost);
        $this->assertSame(
            4,
            (int) ProductBranchStock::where('product_variant_id', $this->sparepartBranchA->id)
                ->where('branch_id', $this->branchA->id)
                ->value('stock')
        );
    }
}

