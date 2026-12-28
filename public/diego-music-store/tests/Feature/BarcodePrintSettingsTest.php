<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Setting\UpdateBarcodePrintSettings;
use App\Filament\Resources\ReceiptSettings\Pages\ListReceiptSettings;
use App\Helpers\ReceiptFormatterHelper;
use App\Livewire\Pos\ProductSearchModal;
use App\Livewire\PosBarcodePrint;
use App\Livewire\PosReceiptSettings;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BarcodePrintSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->branchA = Branch::create([
            'name' => 'Cabang Alpha',
            'store_name' => 'Diego Alpha',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Beta',
            'store_name' => 'Diego Beta',
            'is_active' => true,
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        Permission::findOrCreate('fo.access', 'web');
        Permission::findOrCreate('fo.barcode_print.view', 'web');
        Permission::findOrCreate('fo.receipt_settings.view', 'web');
        Permission::findOrCreate('fo.receipt_settings.edit', 'web');

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->givePermissionTo([
            'fo.access',
            'fo.barcode_print.view',
            'fo.receipt_settings.view',
            'fo.receipt_settings.edit',
        ]);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);
    }

    public function test_pos_barcode_print_saves_and_reloads_format_without_overwriting_document_categories(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'Diego Alpha',
            'header_text' => 'Header Alpha',
            'footer_text' => 'Footer Struk Alpha',
            'paper_width' => '58mm',
            'invoice_footer_notes' => 'BCA 111-222',
            'category_settings' => [
                'struk' => [
                    'paper_width' => '58mm',
                    'logo_size' => 40,
                    'store_display_name' => 'Diego Alpha',
                    'header_text' => 'Header Alpha',
                    'footer_text' => 'Footer Struk Alpha',
                    'invoice_footer_notes' => '',
                    'show_logo' => true,
                    'show_customer' => true,
                    'show_cashier' => true,
                    'show_tax_details' => true,
                ],
                'penawaran' => [
                    'paper_width' => 'A4',
                    'logo_size' => 60,
                    'store_display_name' => 'Diego Alpha',
                    'header_text' => 'Header SQ Alpha',
                    'footer_text' => 'Footer SQ Alpha',
                    'invoice_footer_notes' => 'Syarat SQ',
                    'show_logo' => true,
                    'show_customer' => true,
                    'show_cashier' => true,
                    'show_tax_details' => true,
                ],
            ],
        ]);

        Livewire::test(PosBarcodePrint::class)
            ->assertSet('paperLayout', '3col')
            ->set('labelWidth', 45)
            ->set('labelHeight', 25)
            ->set('columns', 2)
            ->set('gapX', 5)
            ->set('gapY', 6)
            ->set('fontSize', 12)
            ->set('barcodeHeight', 48)
            ->call('touchCustom')
            ->set('showStoreName', false)
            ->set('showPrice', true)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $settingA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail();
        $barcodeCfg = $settingA->getBarcodeConfig();

        $this->assertSame('custom', $barcodeCfg['layout']);
        $this->assertSame(45, $barcodeCfg['label_width']);
        $this->assertSame(25, $barcodeCfg['label_height']);
        $this->assertSame(2, $barcodeCfg['columns']);
        $this->assertSame(5, $barcodeCfg['gap_x']);
        $this->assertSame(6, $barcodeCfg['gap_y']);
        $this->assertSame(12, $barcodeCfg['font_size']);
        $this->assertSame(48, $barcodeCfg['barcode_height']);
        $this->assertFalse($barcodeCfg['show_store']);
        $this->assertTrue($barcodeCfg['show_price']);

        // Existing document categories must stay intact
        $this->assertSame('58mm', $settingA->category_settings['struk']['paper_width']);
        $this->assertSame('Footer Struk Alpha', $settingA->category_settings['struk']['footer_text']);
        $this->assertSame('Header SQ Alpha', $settingA->category_settings['penawaran']['header_text']);

        // Remounting PosBarcodePrint loads the saved format automatically
        Livewire::test(PosBarcodePrint::class)
            ->assertSet('paperLayout', 'custom')
            ->assertSet('labelWidth', 45)
            ->assertSet('labelHeight', 25)
            ->assertSet('columns', 2)
            ->assertSet('gapX', 5)
            ->assertSet('gapY', 6)
            ->assertSet('fontSize', 12)
            ->assertSet('barcodeHeight', 48)
            ->assertSet('showStoreName', false)
            ->assertSet('showPrice', true);
    }

    public function test_pos_receipt_settings_barcode_category_syncs_with_pos_barcode_print(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosReceiptSettings::class)
            ->call('setTab', 'design')
            ->call('selectCategory', 'barcode')
            ->set('category_settings.barcode.layout', '1col')
            ->assertSet('category_settings.barcode.label_width', 50)
            ->assertSet('category_settings.barcode.label_height', 30)
            ->assertSet('category_settings.barcode.columns', 1)
            ->set('category_settings.barcode.label_width', 60)
            ->assertSet('category_settings.barcode.layout', 'custom')
            ->set('category_settings.barcode.show_code', false)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(PosBarcodePrint::class)
            ->assertSet('paperLayout', 'custom')
            ->assertSet('labelWidth', 60)
            ->assertSet('labelHeight', 30)
            ->assertSet('columns', 1)
            ->assertSet('showCode', false);
    }

    public function test_barcode_settings_are_strictly_isolated_between_branch_a_and_branch_b(): void
    {
        $this->actingAs($this->owner);

        app(UpdateBarcodePrintSettings::class)->execute($this->branchA->id, [
            'layout' => '2col',
            'label_width' => 40,
            'label_height' => 22,
            'columns' => 2,
            'gap_x' => 4,
            'gap_y' => 4,
            'font_size' => 11,
            'barcode_height' => 40,
            'show_store' => false,
            'show_name' => true,
            'show_price' => true,
            'show_code' => false,
        ]);

        // Branch B has its own untouched defaults
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(PosBarcodePrint::class)
            ->assertSet('paperLayout', '3col')
            ->assertSet('labelWidth', 33)
            ->assertSet('labelHeight', 15)
            ->assertSet('columns', 3)
            ->assertSet('showStoreName', true)
            ->assertSet('showCode', true)
            ->set('paperLayout', '1col')
            ->set('labelWidth', 55)
            ->set('labelHeight', 32)
            ->set('columns', 1)
            ->call('touchCustom')
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        // Branch A must remain untouched
        $cfgA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail()->getBarcodeConfig();
        $cfgB = ReceiptSetting::where('branch_id', $this->branchB->id)->firstOrFail()->getBarcodeConfig();

        $this->assertSame('2col', $cfgA['layout']);
        $this->assertSame(40, $cfgA['label_width']);
        $this->assertFalse($cfgA['show_store']);

        $this->assertSame('custom', $cfgB['layout']);
        $this->assertSame(55, $cfgB['label_width']);
        $this->assertTrue($cfgB['show_store']);
    }

    public function test_creating_new_branch_clones_barcode_settings_with_full_isolation(): void
    {
        $this->actingAs($this->owner);

        app(UpdateBarcodePrintSettings::class)->execute($this->branchA->id, [
            'layout' => 'custom',
            'label_width' => 48,
            'label_height' => 28,
            'columns' => 2,
            'gap_x' => 3,
            'gap_y' => 4,
            'font_size' => 11,
            'barcode_height' => 42,
            'show_store' => false,
            'show_name' => true,
            'show_price' => false,
            'show_code' => true,
        ]);

        $branchC = CreateBranch::execute([
            'name' => 'Cabang Gamma',
            'store_name' => 'Diego Gamma',
            'sku_prefix' => 'GM',
        ]);

        $settingC = ReceiptSetting::where('branch_id', $branchC->id)->firstOrFail();
        $cfgC = $settingC->getBarcodeConfig();

        $this->assertSame('custom', $cfgC['layout']);
        $this->assertSame(48, $cfgC['label_width']);
        $this->assertSame(28, $cfgC['label_height']);
        $this->assertSame(2, $cfgC['columns']);
        $this->assertFalse($cfgC['show_store']);
        $this->assertFalse($cfgC['show_price']);

        // Editing Branch C barcode settings must not affect Branch A
        app(UpdateBarcodePrintSettings::class)->execute($branchC->id, [
            'layout' => '1col',
            'label_width' => 50,
            'label_height' => 30,
            'columns' => 1,
            'gap_x' => 0,
            'gap_y' => 5,
            'font_size' => 12,
            'barcode_height' => 45,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
        ]);

        $cfgA = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail()->getBarcodeConfig();
        $this->assertSame(48, $cfgA['label_width']);
        $this->assertFalse($cfgA['show_store']);
    }

    public function test_backoffice_receipt_setting_modal_edits_barcode_category_safely(): void
    {
        $this->actingAs($this->owner);
        Filament::setCurrentPanel('backoffice');
        session(['pos_active_branch_id' => $this->branchA->id]);

        $settingA = app(UpdateBarcodePrintSettings::class)->execute($this->branchA->id, [
            'layout' => '3col',
            'label_width' => 33,
            'label_height' => 15,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
        ]);

        Livewire::test(ListReceiptSettings::class)
            ->assertSuccessful()
            ->mountTableAction('edit', $settingA)
            ->set('mountedActions.0.data.active_category', 'barcode')
            ->set('mountedActions.0.data.category_settings.barcode.label_width', 42)
            ->set('mountedActions.0.data.category_settings.barcode.label_height', 24)
            ->set('mountedActions.0.data.category_settings.barcode.layout', 'custom')
            ->set('mountedActions.0.data.category_settings.barcode.show_store', false)
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $cfgA = $settingA->fresh()->getBarcodeConfig();
        $this->assertSame('custom', $cfgA['layout']);
        $this->assertSame(42, $cfgA['label_width']);
        $this->assertSame(24, $cfgA['label_height']);
        $this->assertFalse($cfgA['show_store']);
    }

    public function test_product_search_modal_renders_event_discount_in_grid_and_list_with_branch_isolation(): void
    {
        $this->actingAs($this->owner);

        $product = Product::create([
            'name' => 'Senar Gitar Promo',
            'type' => 'physical',
            'category' => 'Senar',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standar',
            'sku' => 'SNR-PROMO-01',
            'price' => 0,
            'cost_price' => 0,
            'hpp' => 0,
            'is_active' => true,
        ]);

        foreach ([$this->branchA, $this->branchB] as $branch) {
            ProductBranchStock::create([
                'product_variant_id' => $variant->id,
                'branch_id' => $branch->id,
                'stock' => 10,
            ]);
            ProductBranchPrice::create([
                'product_variant_id' => $variant->id,
                'branch_id' => $branch->id,
                'price' => 5000,
                'cost_price' => 2000,
                'hpp' => 2000,
            ]);
        }

        // Active event only in Branch A: min_margin 20% -> minSellingPrice = 2000/0.8 = 2500 -> max 50% discount
        DiscountEvent::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Promo 50% Alpha',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'is_active' => true,
        ]);

        // Barcode mode - Grid view (Branch A)
        session(['pos_active_branch_id' => $this->branchA->id]);
        Livewire::test(ProductSearchModal::class, ['branchId' => $this->branchA->id, 'mode' => 'barcode'])
            ->call('openBarcodeModal')
            ->set('viewMode', 'grid')
            ->assertSee('Tambah Produk Barcode')
            ->assertSee('Tambah Semua Produk')
            ->assertSee('line-through', false)
            ->assertSee('Rp 5.000')
            ->assertSee('-50%')
            ->assertSee('Rp 2.500');

        // Barcode mode - List view (Branch A)
        Livewire::test(ProductSearchModal::class, ['branchId' => $this->branchA->id, 'mode' => 'barcode'])
            ->call('openBarcodeModal')
            ->set('viewMode', 'list')
            ->assertSee('line-through', false)
            ->assertSee('Rp 5.000')
            ->assertSee('-50%')
            ->assertSee('Rp 2.500');

        // POS mode (Branch A) also shows event discount
        Livewire::test(ProductSearchModal::class, ['branchId' => $this->branchA->id, 'mode' => 'pos'])
            ->call('openModal')
            ->set('viewMode', 'grid')
            ->assertSee('Tambah Produk')
            ->assertDontSee('Tambah Semua Produk')
            ->assertSee('-50%')
            ->assertSee('Rp 2.500');

        // Branch B has NO active event, so no discount badge leaks into Branch B
        session(['pos_active_branch_id' => $this->branchB->id]);
        Livewire::test(ProductSearchModal::class, ['branchId' => $this->branchB->id, 'mode' => 'barcode'])
            ->call('openBarcodeModal')
            ->set('viewMode', 'grid')
            ->assertSee('Rp 5.000')
            ->assertDontSee('-50%')
            ->assertDontSee('Rp 2.500');
    }

    public function test_pos_barcode_print_dispatches_shared_modal_and_handles_events(): void
    {
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);

        $product = Product::create([
            'name' => 'Kabel Jack Mono',
            'type' => 'physical',
            'category' => 'Kabel',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '3m',
            'sku' => 'KBL-03M',
            'barcode' => '899000111222',
            'price' => 0,
            'cost_price' => 0,
            'hpp' => 0,
            'is_active' => true,
        ]);

        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $this->branchA->id,
            'stock' => 0, // out-of-stock must still be selectable in barcode mode
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $this->branchA->id,
            'price' => 35000,
            'cost_price' => 20000,
            'hpp' => 20000,
        ]);

        Livewire::test(PosBarcodePrint::class)
            ->call('openProductModal')
            ->assertDispatched('open-barcode-product-search')
            ->dispatch('barcode-add-variant', variantId: $variant->id)
            ->assertDispatched('barcode-queue-synced')
            ->assertSet("printQueue.{$variant->id}.qty", 1)
            ->assertSet("printQueue.{$variant->id}.category", 'Kabel')
            ->dispatch('barcode-set-variant-qty', variantId: $variant->id, qty: 4)
            ->assertSet("printQueue.{$variant->id}.qty", 4);
    }

    public function test_test_print_formatters_follow_active_design_and_barcode_settings(): void
    {
        $strukText = ReceiptFormatterHelper::formatTestReceiptText($this->branchA, [
            'paper_width' => '58mm',
            'store_display_name' => 'Diego Custom Alpha',
            'header_text' => 'Promo Akhir Tahun',
            'footer_text' => 'Simpan struk ini.',
            'show_cashier' => false,
            'show_customer' => true,
            'show_tax_details' => false,
        ]);

        $this->assertStringContainsString('DIEGO CUSTOM ALPHA', $strukText);
        $this->assertStringContainsString('Promo Akhir Tahun', $strukText);
        $this->assertStringContainsString('Simpan struk ini.', $strukText);
        $this->assertStringContainsString('58mm', $strukText);
        $this->assertStringContainsString('Pelanggan', $strukText);
        $this->assertStringNotContainsString('Kasir', $strukText);
        $this->assertStringNotContainsString('PPN (11%)', $strukText);

        $invoiceText = ReceiptFormatterHelper::formatTestInvoiceText($this->branchA, [
            'paper_width' => 'A5',
            'store_display_name' => 'Diego Invoice Alpha',
            'header_text' => 'Invoice Resmi',
            'footer_text' => 'Terima kasih atas pesanan.',
            'invoice_footer_notes' => 'Transfer BCA 999-888',
            'show_cashier' => true,
            'show_customer' => false,
            'show_tax_details' => true,
        ]);

        $this->assertStringContainsString('DIEGO INVOICE ALPHA', $invoiceText);
        $this->assertStringContainsString('Invoice Resmi', $invoiceText);
        $this->assertStringContainsString('Transfer BCA 999-888', $invoiceText);
        $this->assertStringContainsString('A5', $invoiceText);
        $this->assertStringContainsString('PPN (11%)', $invoiceText);
        $this->assertStringContainsString('Kasir / Admin', $invoiceText);
        $this->assertStringNotContainsString('Pelanggan Uji Coba', $invoiceText);

        $tspl = ReceiptFormatterHelper::formatTestBarcodeTspl($this->branchA, [
            'layout' => 'custom',
            'label_width' => 45,
            'label_height' => 25,
            'columns' => 2,
            'gap_x' => 3,
            'gap_y' => 4,
            'font_size' => 11,
            'barcode_height' => 42,
            'show_store' => false,
            'show_name' => true,
            'show_price' => true,
            'show_code' => false,
        ]);

        $this->assertStringContainsString('SIZE 93 mm, 25 mm', $tspl);
        $this->assertStringContainsString('GAP 4 mm, 0 mm', $tspl);
        $this->assertStringContainsString('REFERENCE 0,0', $tspl);
        $this->assertSame(2, substr_count($tspl, 'BARCODE '));
        $this->assertStringContainsString('BARCODE 91,', $tspl);
        $this->assertStringContainsString('BARCODE 475,', $tspl);
        $this->assertStringContainsString('"128",42,0,0,1,1,"8991234567890"', $tspl);
        $this->assertStringNotContainsString('"Diego Alpha"', $tspl);
        $this->assertStringContainsString('"Gitar Yamaha F310"', $tspl);
        $this->assertStringContainsString('"DMS-P-0001"', $tspl);
        $this->assertStringContainsString('BAR ', $tspl);
        $this->assertStringContainsString('"Rp 1.750.000"', $tspl);
        $this->assertSame(2, substr_count($tspl, '"8991234567890"')); // 1 BARCODE per column, no separate TEXT line (show_code=false)
        $this->assertSame(1, substr_count($tspl, 'PRINT 1,1'));

        $tspl3Col = ReceiptFormatterHelper::formatTestBarcodeTspl($this->branchA, [
            'layout' => 'custom',
            'label_width' => 33,
            'label_height' => 15,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
        ]);

        $this->assertStringContainsString('SIZE 105 mm, 15 mm', $tspl3Col);
        $this->assertStringContainsString('GAP 3 mm, 0 mm', $tspl3Col);
        $this->assertStringContainsString('REFERENCE 0,0', $tspl3Col);
        $this->assertSame(3, substr_count($tspl3Col, 'BARCODE '));
        $this->assertStringContainsString('BARCODE 43,33,"128",35,0,0,1,1,"8991234567890"', $tspl3Col);
        $this->assertStringContainsString('BARCODE 331,33,"128",35,0,0,1,1,"8991234567890"', $tspl3Col);
        $this->assertStringContainsString('BARCODE 619,33,"128",35,0,0,1,1,"8991234567890"', $tspl3Col);
        $this->assertStringContainsString('"DMS-P-0001"', $tspl3Col);
        $this->assertSame(3, substr_count($tspl3Col, 'BAR '));
        $this->assertSame(1, substr_count($tspl3Col, 'PRINT 1,1'));

        // Verify Offset X (+2.0mm = +16 dots) and Offset Y (-1.0mm = -8 dots)
        $tsplOffset = ReceiptFormatterHelper::formatTestBarcodeTspl($this->branchA, [
            'layout' => '3col',
            'label_width' => 33,
            'label_height' => 15,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'offset_x' => 2.0,
            'offset_y' => -1.0,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
        ]);

        $this->assertStringContainsString('BARCODE 59,26,', $tsplOffset);
        $this->assertStringContainsString('BARCODE 347,26,', $tsplOffset);
        $this->assertStringContainsString('BARCODE 635,26,', $tsplOffset);

        // Save offset via PosBarcodePrint without switching away from 3col preset
        $this->actingAs($this->owner);
        session(['pos_active_branch_id' => $this->branchA->id]);
        Livewire::test(PosBarcodePrint::class)
            ->assertSet('paperLayout', '3col')
            ->set('offsetX', 1.5)
            ->set('offsetY', -0.5)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $savedCfg = ReceiptSetting::where('branch_id', $this->branchA->id)->firstOrFail()->getBarcodeConfig();
        $this->assertSame('3col', $savedCfg['layout']);
        $this->assertSame(1.5, $savedCfg['offset_x']);
        $this->assertSame(-0.5, $savedCfg['offset_y']);
    }
}

