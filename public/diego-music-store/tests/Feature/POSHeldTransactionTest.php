<?php

namespace Tests\Feature;

use App\Livewire\POS;
use App\Models\Account;
use App\Models\Branch;
use App\Models\CashSession;
use App\Models\PosHeldTransaction;
use App\Models\PricingTier;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class POSHeldTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected PricingTier $pricingTier;
    protected ProductVariant $variant;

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
        $this->user = User::factory()->create();
        $this->user->assignRole($ownerRole);
        $this->actingAs($this->user);

        $this->branch = Branch::create([
            'name' => 'Cabang Test',
            'address' => 'Jl. Test',
            'phone' => '123',
            'is_active' => true,
        ]);
        $this->user->branches()->attach($this->branch->id);
        session(['pos_active_branch_id' => $this->branch->id]);

        $this->pricingTier = PricingTier::create([
            'name' => 'Umum / Retail',
            'description' => 'Retail tier price',
            'price_follows_hpp' => false,
        ]);

        $product = Product::create([
            'name' => 'Gitar Akustik Yamaha',
            'type' => 'physical',
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'YMH-AK-HOLD',
            'name' => 'Natural',
            'price' => 1500000,
            'cost_price' => 900000,
            'hpp' => 950000,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'product_variant_id' => $this->variant->id,
            'branch_id' => $this->branch->id,
            'stock' => 5,
            'hpp' => 950000,
        ]);

        CashSession::create([
            'user_id' => $this->user->id,
            'branch_id' => $this->branch->id,
            'opened_at' => now(),
            'opening_cash' => 500000,
            'status' => 'open',
        ]);
    }

    public function test_hold_transaction_button_preserves_current_draft_and_starts_fresh_cart(): void
    {
        $component = Livewire::test(POS::class)
            ->call('addToCart', $this->variant->id);

        $savedDraftId = $component->get('currentDraftId');
        $this->assertNotNull($savedDraftId);
        $this->assertDatabaseHas('pos_held_transactions', [
            'id' => $savedDraftId,
            'user_id' => $this->user->id,
            'branch_id' => $this->branch->id,
        ]);

        // Simulasikan kondisi diskon persen + PPN agar computed property (subtotal/discountAmount/grandTotal) ter-hit sebelum holdTransaction
        $component
            ->set('discountType', 'percent')
            ->set('discountValue', 10)
            ->set('enableTax', true);

        // Klik tombol "Buat Transaksi Baru" (holdTransaction)
        $component->call('holdTransaction')
            ->assertSet('cart', [])
            ->assertSet('discountValue', 0)
            ->assertSet('enableTax', false);

        // Total Tagihan & Subtotal wajib ikut ter-reset ke 0 (tidak stale dari cache computed property Livewire)
        $this->assertSame(0, $component->instance()->subtotal);
        $this->assertSame(0, $component->instance()->discountAmount);
        $this->assertSame(0, $component->instance()->taxAmount);
        $this->assertSame(0, $component->instance()->grandTotal);
        $component->assertDontSee('Rp 1.500.000');
        $component->assertDontSee('Rp 1.498.500');

        // Transaksi tunda sebelumnya TIDAK boleh terhapus
        $this->assertDatabaseHas('pos_held_transactions', [
            'id' => $savedDraftId,
            'user_id' => $this->user->id,
            'branch_id' => $this->branch->id,
        ]);
        $this->assertNotEquals($savedDraftId, $component->get('currentDraftId'));
        $this->assertSame(1, PosHeldTransaction::where('user_id', $this->user->id)->count());
    }

    public function test_start_new_transaction_from_modal_preserves_existing_held_transactions(): void
    {
        $existingHeld = PosHeldTransaction::create([
            'id' => Str::uuid()->toString(),
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'customer_name' => 'Umum / Walk-in',
            'cart_data' => [
                [
                    'variant_id' => $this->variant->id,
                    'name' => 'Gitar Akustik Yamaha - Natural',
                    'sku' => $this->variant->sku,
                    'price' => 1500000,
                    'qty' => 1,
                ],
            ],
            'discount_amount' => 0,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'use_points' => false,
            'is_loyalty' => false,
            'pricing_tier_id' => $this->pricingTier->id,
        ]);

        $component = Livewire::test(POS::class)
            ->assertSet('showHeldModal', true)
            ->assertSet('isHeldModalMandatory', true)
            ->call('restoreHeldTransaction', $existingHeld->id)
            ->assertSet('currentDraftId', $existingHeld->id)
            ->call('startNewTransaction')
            ->assertSet('cart', [])
            ->assertSet('showHeldModal', false)
            ->assertSet('isHeldModalMandatory', false);

        // Held transaction yang sudah ada tidak boleh terhapus
        $this->assertDatabaseHas('pos_held_transactions', [
            'id' => $existingHeld->id,
        ]);
        $this->assertNotEquals($existingHeld->id, $component->get('currentDraftId'));
    }

    public function test_explicit_clear_cart_still_deletes_active_draft_only(): void
    {
        $otherHeld = PosHeldTransaction::create([
            'id' => Str::uuid()->toString(),
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'customer_name' => 'Umum / Walk-in',
            'cart_data' => [
                [
                    'variant_id' => $this->variant->id,
                    'name' => 'Gitar Akustik Yamaha - Natural',
                    'sku' => $this->variant->sku,
                    'price' => 1500000,
                    'qty' => 1,
                ],
            ],
            'discount_amount' => 0,
            'discount_type' => 'fixed',
            'discount_value' => 0,
            'use_points' => false,
            'is_loyalty' => false,
            'pricing_tier_id' => $this->pricingTier->id,
        ]);

        $component = Livewire::test(POS::class)
            ->call('startNewTransaction')
            ->call('addToCart', $this->variant->id);

        $activeDraftId = $component->get('currentDraftId');
        $this->assertDatabaseHas('pos_held_transactions', ['id' => $activeDraftId]);

        $component->call('clearCart')
            ->assertSet('cart', []);

        $this->assertDatabaseMissing('pos_held_transactions', ['id' => $activeDraftId]);
        $this->assertDatabaseHas('pos_held_transactions', ['id' => $otherHeld->id]);
    }
}

