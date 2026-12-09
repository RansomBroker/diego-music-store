<?php

namespace Tests\Feature;

use App\Actions\StockTransfer\GenerateStockTransferDeliveryNotePdf;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockTransferDeliveryNotePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_note_pdf_autofills_manager_and_receiver_supports_custom_signers_and_enforces_branch_access(): void
    {
        $managerA = User::factory()->create(['name' => 'Pak Hendra Manager', 'is_active' => true]);
        $managerB = User::factory()->create(['name' => 'Ibu Rina Penerima', 'is_active' => true]);

        $branchA = Branch::create(['name' => 'Diego Pusat', 'store_name' => 'Diego Music Pusat', 'manager_id' => $managerA->id, 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Soft Guitar Store', 'store_name' => 'Soft Guitar', 'manager_id' => $managerB->id, 'is_active' => true]);
        $branchC = Branch::create(['name' => 'Cabang Ketiga', 'store_name' => 'Cabang Tiga', 'is_active' => true]);

        ReceiptSetting::create([
            'branch_id' => $branchA->id,
            'store_display_name' => 'DIEGO MUSIC PUSAT OFFICIAL',
            'header_text' => 'Pusat Alat Musik Terbaik',
            'footer_text' => 'Barang yang sudah diterima harap dicek fisik.',
            'paper_width' => 'A4',
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);
        $owner->branches()->attach([$branchA->id, $branchB->id]);

        Permission::findOrCreate('bo.access', 'web');
        Permission::findOrCreate('bo.stock_transfers.view', 'web');
        $roleC = Role::firstOrCreate(['name' => 'branch_c_viewer', 'guard_name' => 'web']);
        $roleC->syncPermissions(['bo.access', 'bo.stock_transfers.view']);
        $userC = User::factory()->create(['is_active' => true]);
        $userC->assignRole($roleC);
        $userC->branches()->attach([$branchC->id]);

        $product = Product::create(['name' => 'Fender Jazz Bass', 'type' => 'physical', 'is_active' => true]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'DMS-P-5001', 'name' => 'Default', 'price' => 12000000, 'cost_price' => 9000000, 'hpp' => 9000000, 'is_active' => true]);
        ProductBranchStock::create(['branch_id' => $branchA->id, 'product_variant_id' => $variant->id, 'branch_sku' => 'DMS-P-5001', 'branch_product_name' => 'Fender Jazz Bass', 'stock' => 5, 'hpp' => 9000000]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-SJ-0001',
            'from_branch_id' => $branchA->id,
            'to_branch_id' => $branchB->id,
            'transfer_date' => now()->toDateString(),
            'status' => 'IN_TRANSIT',
            'total_qty' => 2,
            'total_cost' => 18000000,
        ]);
        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $variant->id,
            'qty' => 2,
            'unit_cost' => 9000000,
            'total_cost' => 18000000,
        ]);

        // 1. Default signers auto-fill Manager Toko dari pengirim & Penerima dari cabang penerima
        $defaults = GenerateStockTransferDeliveryNotePdf::resolveDefaultSigners($transfer);
        $this->assertSame('Pak Hendra Manager', $defaults['manager']);
        $this->assertSame('Ibu Rina Penerima', $defaults['receiver']);
        $this->assertSame('', $defaults['warehouse']);
        $this->assertSame('', $defaults['driver']);

        // 2. Render HTML & PDF dengan custom 4 penandatangan & ReceiptSetting cabang pengirim
        $this->actingAs($owner);
        session(['pos_active_branch_id' => $branchA->id]);

        $this->get(route('backoffice.stock-transfers.delivery-note', [
            'stockTransfer' => $transfer->id,
            'mode' => 'html',
            'manager' => 'Pak Hendra (Edited)',
            'warehouse' => 'Andi Gudang',
            'driver' => 'Joko Supir',
            'receiver' => 'Ibu Rina (Soft Guitar)',
        ]))
            ->assertOk()
            ->assertSee('SURAT JALAN TRANSFER ANTAR CABANG')
            ->assertSee('DIEGO MUSIC PUSAT OFFICIAL')
            ->assertSee('Manager Toko')
            ->assertSee('Bag. Gudang')
            ->assertSee('Supir')
            ->assertSee('Penerima')
            ->assertSee('Pak Hendra (Edited)')
            ->assertSee('Andi Gudang')
            ->assertSee('Joko Supir')
            ->assertSee('Ibu Rina (Soft Guitar)');

        $pdfResponse = $this->get(route('backoffice.stock-transfers.delivery-note', $transfer->id));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        // 3. User Cabang C (bukan asal maupun tujuan) ditolak 403
        $this->actingAs($userC);
        session(['pos_active_branch_id' => $branchC->id]);
        $this->get(route('backoffice.stock-transfers.delivery-note', $transfer->id))
            ->assertForbidden();
    }
}

