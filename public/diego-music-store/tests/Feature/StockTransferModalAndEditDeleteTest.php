<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\StockTransfer\ApproveStockTransfer;
use App\Actions\StockTransfer\CompleteStockTransfer;
use App\Actions\StockTransfer\DeleteStockTransfer;
use App\Actions\StockTransfer\SubmitStockTransfer;
use App\Filament\Resources\StockTransferResource\Pages\ListStockTransfers;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockTransferModalAndEditDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_transfer_modal_crud_and_completed_delete_reverts_stock_and_journals(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($ownerRole);

        $fromBranch = CreateBranch::execute(['name' => 'DIEGO MUSIC STORE PONTIANAK', 'store_name' => 'Diego']);
        $toBranch = CreateBranch::execute(['name' => 'SOFT GUITAR STORE', 'store_name' => 'Soft Guitar']);

        $unit = Unit::create(['name' => 'Unit', 'code' => 'unit']);
        $product = Product::create(['name' => 'Yamaha F310', 'type' => 'physical', 'unit_id' => $unit->id, 'is_active' => true]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'DMS-P-0001',
            'name' => 'Standard',
            'price' => 2000000,
            'cost_price' => 1000000,
            'hpp' => 1000000,
            'is_active' => true,
        ]);

        $originStock = ProductBranchStock::create([
            'branch_id' => $fromBranch->id,
            'product_variant_id' => $variant->id,
            'branch_sku' => 'DMS-P-0001',
            'branch_product_name' => 'Yamaha F310',
            'stock' => 10,
            'hpp' => 1000000,
        ]);

        $this->actingAs($user);
        session(['pos_active_branch_id' => $fromBranch->id]);

        // 1. Render index page & verify Create/View/Edit/Delete modal actions work
        Livewire::test(ListStockTransfers::class)
            ->assertOk()
            ->assertActionExists('create');

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-MODAL-001',
            'transfer_date' => now()->format('Y-m-d'),
            'from_branch_id' => $fromBranch->id,
            'to_branch_id' => $toBranch->id,
            'status' => 'DRAFT',
            'total_qty' => 4,
            'total_cost' => 4000000,
        ]);

        StockTransferItem::create([
            'stock_transfer_id' => $transfer->id,
            'product_variant_id' => $variant->id,
            'qty' => 4,
            'unit_cost' => 1000000,
            'total_cost' => 4000000,
        ]);

        // Submit (PENDING): sender sees Approve & Kirim / Edit / Delete; receiver sees ONLY View (cannot Approve/Edit/Delete)
        app(SubmitStockTransfer::class)->execute($transfer);
        $transfer->refresh();

        session(['pos_active_branch_id' => $fromBranch->id]);
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('approve', $transfer)
            ->assertTableActionVisible('edit', $transfer)
            ->assertTableActionVisible('delete', $transfer)
            ->assertTableActionHidden('terima_barang', $transfer);

        session(['pos_active_branch_id' => $toBranch->id]);
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('view', $transfer)
            ->assertTableActionHidden('approve', $transfer)
            ->assertTableActionHidden('edit', $transfer)
            ->assertTableActionHidden('delete', $transfer)
            ->assertTableActionHidden('cancel', $transfer);

        // Approve (IN_TRANSIT): sender does NOT see Terima Barang; receiver DOES see Terima Barang (and not Approve/Edit/Delete)
        app(ApproveStockTransfer::class)->execute($transfer);
        $transfer->refresh();

        session(['pos_active_branch_id' => $fromBranch->id]);
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionHidden('terima_barang', $transfer)
            ->assertTableActionVisible('edit', $transfer);

        session(['pos_active_branch_id' => $toBranch->id]);
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('terima_barang', $transfer)
            ->assertTableActionHidden('edit', $transfer)
            ->assertTableActionHidden('delete', $transfer);

        // Complete (COMPLETED)
        app(CompleteStockTransfer::class)->execute($transfer);
        $transfer->refresh();

        session(['pos_active_branch_id' => $fromBranch->id]);

        $this->assertSame('COMPLETED', $transfer->status);
        $this->assertEquals(6, $originStock->fresh()->stock);
        $destStock = ProductBranchStock::where('branch_id', $toBranch->id)
            ->where('product_variant_id', $variant->id)
            ->first();
        $this->assertNotNull($destStock);
        $this->assertEquals(4, $destStock->stock);
        $this->assertEquals(2, JournalEntry::where('reference_type', StockTransfer::class)->where('reference_id', $transfer->id)->count());

        // 2. Edit, Delete & Batalkan Penerimaan actions remain visible & enabled when status is COMPLETED and stock untouched
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('edit', $transfer)
            ->assertTableActionVisible('delete', $transfer)
            ->assertTableActionVisible('view', $transfer)
            ->assertTableActionVisible('batalkan_penerimaan', $transfer)
            ->assertTableActionEnabled('batalkan_penerimaan', $transfer);

        // Destination branch also sees Batalkan Penerimaan enabled on untouched COMPLETED transfer
        session(['pos_active_branch_id' => $toBranch->id]);
        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('batalkan_penerimaan', $transfer)
            ->assertTableActionEnabled('batalkan_penerimaan', $transfer);

        // Hard gate: once transferred stock is consumed/sold, Batalkan Penerimaan button is DISABLED
        $inboundLayer = \App\Models\InventoryFifoLayer::where('source_type', StockTransfer::class)
            ->where('source_id', $transfer->id)
            ->firstOrFail();
        $inboundLayer->decrement('qty_remaining', 1);
        $destStock->decrement('stock', 1);

        Livewire::test(ListStockTransfers::class)
            ->assertTableActionVisible('batalkan_penerimaan', $transfer)
            ->assertTableActionDisabled('batalkan_penerimaan', $transfer);

        // Restore layer & stock so subsequent delete assertion succeeds cleanly
        $inboundLayer->increment('qty_remaining', 1);
        $destStock->increment('stock', 1);

        // Variant label helper includes variant name, branch SKU, and barcode
        $variant->update(['name' => 'NA', 'barcode' => '8999715792848']);
        $originStock->update(['branch_sku' => 'SG-1876', 'branch_product_name' => 'COWBOY GW 240']);
        $label = \App\Helpers\ProductHelper::formatVariantTransferLabel($variant->fresh(['product', 'branchStocks']), $fromBranch->id);
        $this->assertSame('COWBOY GW 240 (NA) (SG-1876) [8999715792848]', $label);

        session(['pos_active_branch_id' => $fromBranch->id]);

        // 3. Deleting a COMPLETED transfer cleanly reverts stocks, movements, and both journals
        app(DeleteStockTransfer::class)->execute($transfer);

        $this->assertDatabaseMissing('stock_transfers', ['id' => $transfer->id]);
        $this->assertDatabaseMissing('stock_transfer_items', ['stock_transfer_id' => $transfer->id]);
        $this->assertEquals(10, $originStock->fresh()->stock);
        $this->assertEquals(0, $destStock->fresh()->stock);
        $this->assertEquals(0, StockMovement::where('reference_type', StockTransfer::class)->where('reference_id', $transfer->id)->count());
        $this->assertEquals(0, JournalEntry::where('reference_type', StockTransfer::class)->where('reference_id', $transfer->id)->count());
    }
}

