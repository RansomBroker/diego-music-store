<?php

namespace Tests\Feature;

use App\Helpers\ProductHelper;
use App\Livewire\PosBarcodePrint;
use App\Models\Branch;
use App\Models\DiscountEvent;
use App\Models\Product;
use App\Models\ProductBranchPrice;
use App\Models\ProductBranchStock;
use App\Models\ProductVariant;
use App\Models\ReceiptSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class POSBarcodePrintTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        $branch = Branch::create([
            'name' => 'Cabang Barcode A',
            'store_name' => 'Diego Barcode A',
            'is_active' => true,
        ]);

        foreach (['fo.access', 'fo.barcode_print.view'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $role = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $role->syncPermissions(['fo.access', 'fo.barcode_print.view']);

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $user->branches()->attach([$branch->id]);

        session(['pos_active_branch_id' => $branch->id]);

        return $user;
    }

    public function test_can_render_barcode_print_sheet_via_token(): void
    {
        $user = $this->createAuthorizedUser();

        $payload = [
            'layout' => '3col',
            'label_width' => 33,
            'label_height' => 18,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Akustik Yamaha F310',
                    'sku' => 'GTR-YMH-01',
                    'barcode' => '8991234567890',
                    'price' => 1500000,
                    'qty' => 3,
                ],
                [
                    'variant_id' => 2,
                    'name' => 'Senar Gitar D\'Addario EJ15',
                    'sku' => 'ACC-DAD-01',
                    'barcode' => '8990987654321',
                    'price' => 95000,
                    'qty' => 5,
                ],
            ],
        ];

        $token = ProductHelper::storeBarcodePrintPayload($payload);
        $this->assertNotEmpty($token);
        $this->assertStringStartsWith('bc_', $token);

        $response = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));

        $response->assertStatus(200);
        $response->assertSee('Gitar Akustik Yamaha F310');
        $response->assertSee('GTR-YMH-01');
        $response->assertSee('Senar Gitar D&#039;Addario EJ15', false);
    }

    public function test_returns_404_when_token_is_missing_or_expired(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => 'bc_nonexistent_or_expired']));
        $response->assertStatus(404);
    }

    public function test_backward_compatible_with_data_query_parameter(): void
    {
        $user = $this->createAuthorizedUser();

        $payload = [
            'layout' => '1col',
            'queue' => [
                [
                    'variant_id' => 99,
                    'name' => 'Amplifier Roland Cube',
                    'sku' => 'AMP-RLD-01',
                    'barcode' => '7788991122',
                    'price' => 2500000,
                    'qty' => 1,
                ],
            ],
        ];

        $encodedData = base64_encode(json_encode($payload));
        $response = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['data' => $encodedData]));

        $response->assertStatus(200);
        $response->assertSee('Amplifier Roland Cube');
    }

    public function test_can_handle_large_barcode_queue_without_url_length_issues(): void
    {
        $user = $this->createAuthorizedUser();

        $queue = [];
        for ($i = 1; $i <= 500; $i++) {
            $queue[] = [
                'variant_id' => $i,
                'name' => "Produk Barcode Uji Coba Ke-{$i}",
                'sku' => "SKU-TEST-" . str_pad($i, 5, '0', STR_PAD_LEFT),
                'barcode' => "89900000" . str_pad($i, 5, '0', STR_PAD_LEFT),
                'price' => 100000 + ($i * 1000),
                'qty' => 1,
            ];
        }

        $payload = [
            'layout' => '3col',
            'queue' => $queue,
        ];

        $token = ProductHelper::storeBarcodePrintPayload($payload);
        $this->assertNotEmpty($token);

        // URL is concise (less than 100 characters)
        $url = route('pos.barcode-print.sheet', ['token' => $token]);
        $this->assertLessThan(120, strlen($url));

        $response = $this->actingAs($user)->get($url);
        $response->assertStatus(200);
        $response->assertSee('Produk Barcode Uji Coba Ke-1');
        $response->assertSee('Produk Barcode Uji Coba Ke-500');
    }

    public function test_can_download_barcode_pdf_via_token(): void
    {
        $user = $this->createAuthorizedUser();

        $payload = [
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
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Akustik Yamaha F310',
                    'sku' => 'GTR-YMH-01',
                    'barcode' => '8991234567890',
                    'price' => 1500000,
                    'qty' => 2,
                ],
            ],
        ];

        $token = ProductHelper::storeBarcodePrintPayload($payload);

        $response = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $token]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
    }

    public function test_download_barcode_pdf_returns_404_when_token_is_invalid(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => 'bc_invalid_token']));
        $response->assertStatus(404);
    }

    public function test_can_download_barcode_pdf_from_livewire_component(): void
    {
        $user = $this->createAuthorizedUser();
        $this->actingAs($user);

        $component = Livewire::test(PosBarcodePrint::class)
            ->set('printQueue', [
                1 => [
                    'variant_id' => 1,
                    'name' => 'Kabel Gitar Fender',
                    'sku' => 'KBL-FND-01',
                    'barcode' => '8991112223334',
                    'price' => 250000,
                    'category' => 'Aksesoris',
                    'qty' => 2,
                ],
            ])
            ->call('downloadPdf');

        $download = data_get($component->effects, 'download');
        $this->assertNotNull($download, 'Expected Livewire download effect for barcode PDF.');
        $this->assertMatchesRegularExpression('/^barcode-.*\.pdf$/', (string) ($download['name'] ?? ''));
        $this->assertStringStartsWith('%PDF-', base64_decode((string) ($download['content'] ?? ''), true) ?: '');
    }

    public function test_a4_preset_resolves_and_saves_dimensions(): void
    {
        $resolved = ProductHelper::resolveLayoutParams(['layout' => 'a4']);
        $this->assertSame('a4', $resolved['layout']);
        $this->assertSame(55, $resolved['label_width']);
        $this->assertSame(40, $resolved['label_height']);
        $this->assertSame(3, $resolved['columns']);

        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        Livewire::test(PosBarcodePrint::class)
            ->set('paperLayout', 'a4')
            ->assertSet('labelWidth', 55)
            ->assertSet('labelHeight', 40)
            ->assertSet('columns', 3)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $saved = ReceiptSetting::where('branch_id', $branchId)->firstOrFail()->getBarcodeConfig();
        $this->assertSame('a4', $saved['layout']);
        $this->assertSame(55, (int) $saved['label_width']);
        $this->assertSame(40, (int) $saved['label_height']);
        $this->assertSame(3, (int) $saved['columns']);
    }

    public function test_active_discount_event_renders_sales_promo_label_and_isolates_branches(): void
    {
        $branchA = Branch::create(['name' => 'Cabang Promo A', 'store_name' => 'Diego A', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang Normal B', 'store_name' => 'Diego B', 'is_active' => true]);

        foreach (['fo.access', 'fo.barcode_print.view'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $role->syncPermissions(['fo.access', 'fo.barcode_print.view']);

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $user->branches()->attach([$branchA->id, $branchB->id]);
        $this->actingAs($user);

        $product = Product::create([
            'name' => 'Gitar Promo A4',
            'type' => 'physical',
            'category' => 'Gitar',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Natural',
            'sku' => 'DMS-P-9999',
            'barcode' => '8999999999991',
            'price' => 0,
            'cost_price' => 0,
            'hpp' => 0,
            'is_active' => true,
        ]);

        foreach ([$branchA, $branchB] as $branch) {
            ProductBranchStock::create([
                'product_variant_id' => $variant->id,
                'branch_id' => $branch->id,
                'stock' => 5,
                'hpp' => 4000000,
            ]);
            ProductBranchPrice::create([
                'product_variant_id' => $variant->id,
                'branch_id' => $branch->id,
                'price' => 10000000,
                'cost_price' => 4000000,
                'hpp' => 4000000,
            ]);
        }

        DiscountEvent::create([
            'branch_id' => $branchA->id,
            'name' => 'Promo Akhir Tahun',
            'min_margin_percent' => 20,
            'max_discount_percent' => 50,
            'max_discount_amount' => 1500000,
            'is_active' => true,
        ]);

        // Cabang A (event aktif): item masuk antrean sebagai promo Sales
        session(['pos_active_branch_id' => $branchA->id]);
        $componentA = Livewire::test(PosBarcodePrint::class)
            ->set('paperLayout', 'a4')
            ->call('addVariant', $variant->id);

        $queueA = $componentA->get('printQueue');
        $this->assertTrue($queueA[$variant->id]['has_event_discount']);
        $this->assertSame(8500000, $queueA[$variant->id]['promo_price']);

        $tokenA = ProductHelper::storeBarcodePrintPayload(array_merge(
            ProductHelper::resolveLayoutParams(['layout' => 'a4']),
            ['queue' => array_values($queueA)]
        ));

        $sheetA = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $tokenA]));
        $sheetA->assertStatus(200);
        $sheetA->assertSee('label-card promo-card', false);
        $sheetA->assertSee('<div class="sales-banner">SALE</div>', false);
        $sheetA->assertSee('DMS-P-9999');
        $sheetA->assertSee('Rp 10.000.000');
        $sheetA->assertSee('Rp 8.500.000');
        $sheetA->assertSee('size: A4 portrait;', false);

        $pdfA = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $tokenA]));
        $pdfA->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfA->streamedContent());

        // Cabang B (tidak ada event aktif): tetap label normal tanpa banner Sales
        session(['pos_active_branch_id' => $branchB->id]);
        $componentB = Livewire::test(PosBarcodePrint::class)
            ->call('addVariant', $variant->id);

        $queueB = $componentB->get('printQueue');
        $this->assertFalse($queueB[$variant->id]['has_event_discount']);
        $this->assertNull($queueB[$variant->id]['promo_price']);

        $tokenB = ProductHelper::storeBarcodePrintPayload(array_merge(
            ProductHelper::resolveLayoutParams(['layout' => '3col']),
            ['queue' => array_values($queueB)]
        ));

        $sheetB = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $tokenB]));
        $sheetB->assertStatus(200);
        $sheetB->assertDontSee('promo-card', false);
        $sheetB->assertDontSee('<div class="sales-banner">SALE</div>', false);
    }

    public function test_show_sku_toggle_controls_sku_visibility_and_persists_to_branch_settings(): void
    {
        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        Livewire::test(PosBarcodePrint::class)
            ->assertSet('showSku', true)
            ->set('showSku', false)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $saved = ReceiptSetting::where('branch_id', $branchId)->firstOrFail()->getBarcodeConfig();
        $this->assertFalse((bool) $saved['show_sku']);

        $basePayload = [
            'layout' => '3col',
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Yamaha F310',
                    'sku' => 'GTR-YMH-01',
                    'barcode' => '8991234567890',
                    'price' => 1500000,
                    'qty' => 1,
                ],
            ],
        ];

        // show_sku = false, show_code = true => barcode visible, SKU hidden
        $tokenNoSku = ProductHelper::storeBarcodePrintPayload(array_merge($basePayload, [
            'show_sku' => false,
            'show_code' => true,
        ]));
        $resNoSku = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $tokenNoSku]));
        $resNoSku->assertStatus(200);
        $resNoSku->assertSee('<div class="sku-code">8991234567890</div>', false);
        $resNoSku->assertDontSee('<div class="sku-code sku-bold">GTR-YMH-01</div>', false);

        // show_sku = true, show_code = false => SKU visible, barcode text hidden
        $tokenOnlySku = ProductHelper::storeBarcodePrintPayload(array_merge($basePayload, [
            'show_sku' => true,
            'show_code' => false,
        ]));
        $resOnlySku = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $tokenOnlySku]));
        $resOnlySku->assertStatus(200);
        $resOnlySku->assertSee('<div class="sku-code sku-bold">GTR-YMH-01</div>', false);
        $resOnlySku->assertDontSee('<div class="sku-code">8991234567890</div>', false);
    }

    public function test_3col_33x15mm_sheet_and_pdf_render_exact_dimensions_offsets_and_no_print_border(): void
    {
        $user = $this->createAuthorizedUser();

        $payload = [
            'layout' => '3col',
            'label_width' => 33,
            'label_height' => 15,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'offset_x' => 1.5,
            'offset_y' => -0.5,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Yamaha F310',
                    'sku' => 'DMS-P-0001',
                    'barcode' => '8991234567890',
                    'price' => 1750000,
                    'qty' => 3,
                ],
            ],
        ];

        $token = ProductHelper::storeBarcodePrintPayload($payload);

        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertSee('size: 105mm 15mm;', false);
        $sheetRes->assertSee('margin: 0;', false);
        $sheetRes->assertSee('width: 105mm;', false);
        $sheetRes->assertSee('left: 1.5mm;', false);
        $sheetRes->assertSee('top: -0.5mm;', false);
        $sheetRes->assertSee('barcode-tspl-raster.js', false);
        $sheetRes->assertSee('border: none;', false);
        $sheetRes->assertSee('base64_data: raster.base64', false);
        $sheetRes->assertSee('sku-vertical-cell', false);
        $sheetRes->assertSee('<div class="sku-code sku-bold">DMS-P-0001</div>', false);
        $sheetRes->assertSee('8991234567890');

        $pdfRes = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $token]));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());
    }

    public function test_apply_retail_compact_preset_configures_33x15mm_photo_layout(): void
    {
        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        Livewire::test(PosBarcodePrint::class)
            ->call('applyRetailCompactPreset')
            ->assertSet('paperLayout', '3col')
            ->assertSet('labelWidth', 33)
            ->assertSet('labelHeight', 15)
            ->assertSet('columns', 3)
            ->assertSet('showStoreName', false)
            ->assertSet('showProductName', true)
            ->assertSet('showCode', true)
            ->assertSet('showSku', false)
            ->assertSet('showPrice', true)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $saved = ReceiptSetting::where('branch_id', $branchId)->firstOrFail()->getBarcodeConfig();
        $this->assertSame('3col', $saved['layout']);
        $this->assertFalse((bool) $saved['show_store']);
        $this->assertTrue((bool) $saved['show_name']);
        $this->assertTrue((bool) $saved['show_code']);
        $this->assertFalse((bool) $saved['show_sku']);
        $this->assertTrue((bool) $saved['show_price']);

        $token = ProductHelper::storeBarcodePrintPayload(array_merge($saved, [
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Floopy Beauty Fantasy Monica 21"',
                    'sku' => 'DMS-P-0001',
                    'barcode' => '3016401111210801',
                    'price' => 275000,
                    'qty' => 3,
                ],
            ],
        ]));

        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertSee('label-card compact-rows-3', false);
        $sheetRes->assertSee('font-weight: 700;', false);
        $sheetRes->assertDontSee('font-weight: 900;', false);
        $sheetRes->assertSee('border-top: none;', false);
        $sheetRes->assertSee('text-transform: uppercase;', false);
        $sheetRes->assertSee('3016401111210801');
        $sheetRes->assertSee('Rp 275.000');

        $pdfRes = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $token]));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());
    }

    public function test_barcode_name_inline_auto_save_and_print_fallback_with_branch_isolation(): void
    {
        $branchA = Branch::create(['name' => 'Cabang ShortName A', 'store_name' => 'Diego A', 'is_active' => true]);
        $branchB = Branch::create(['name' => 'Cabang ShortName B', 'store_name' => 'Diego B', 'is_active' => true]);

        foreach (['fo.access', 'fo.barcode_print.view'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }
        $role = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $role->syncPermissions(['fo.access', 'fo.barcode_print.view']);

        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $user->branches()->attach([$branchA->id, $branchB->id]);
        $this->actingAs($user);

        $product = Product::create([
            'name' => 'Acoustic Guitar Pickup Fabulous Original',
            'type' => 'physical',
            'category' => 'Aksesoris',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Hitam',
            'sku' => 'DMS-P-7777',
            'barcode' => '8991234567891',
            'price' => 125000,
            'cost_price' => 70000,
            'hpp' => 70000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchA->id,
            'stock' => 5,
            'hpp' => 70000,
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchA->id,
            'price' => 125000,
            'cost_price' => 70000,
            'hpp' => 70000,
        ]);

        // Cabang A: default kosong -> fallback ke nama lengkap produk + varian
        session(['pos_active_branch_id' => $branchA->id]);
        $component = Livewire::test(PosBarcodePrint::class)
            ->call('addVariant', $variant->id);

        $queue = $component->get('printQueue');
        $this->assertSame('Acoustic Guitar Pickup Fabulous Original (Hitam)', $queue[$variant->id]['name']);
        $this->assertSame('', $queue[$variant->id]['barcode_name']);

        // Inline auto-save nama singkat barcode
        $component->call('updateBarcodeName', $variant->id, 'PICKUP GITAR FAB')
            ->assertDispatched('toast');

        $this->assertSame('PICKUP GITAR FAB', $variant->fresh()->barcode_name);
        $queueAfter = $component->get('printQueue');
        $this->assertSame('PICKUP GITAR FAB', $queueAfter[$variant->id]['name']);
        $this->assertSame('PICKUP GITAR FAB', $queueAfter[$variant->id]['barcode_name']);

        $token = ProductHelper::storeBarcodePrintPayload(array_merge(
            ProductHelper::resolveLayoutParams(['layout' => '3col']),
            ['queue' => array_values($queueAfter)]
        ));
        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertSee('<div class="product-name">PICKUP GITAR FAB</div>', false);

        // Kosongkan kembali -> DB jadi null dan otomatis fallback ke nama lengkap
        $component->call('updateBarcodeName', $variant->id, '   ');
        $this->assertNull($variant->fresh()->barcode_name);
        $queueReset = $component->get('printQueue');
        $this->assertSame('Acoustic Guitar Pickup Fabulous Original (Hitam)', $queueReset[$variant->id]['name']);

        // Simpan ulang nama valid lalu uji isolasi cabang B
        $component->call('updateBarcodeName', $variant->id, 'PICKUP FAB A');
        $this->assertSame('PICKUP FAB A', $variant->fresh()->barcode_name);

        session(['pos_active_branch_id' => $branchB->id]);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        try {
            app(\App\Actions\Product\UpdateProductVariantBarcodeName::class)
                ->execute($variant, 'SABOTASE CABANG B', $branchB->id);
        } finally {
            $this->assertSame('PICKUP FAB A', $variant->fresh()->barcode_name);
        }
    }

    public function test_2col_40x20_preset_resolves_saves_and_renders_sheet_and_pdf(): void
    {
        $resolved = ProductHelper::resolveLayoutParams(['layout' => '2col_40x20']);
        $this->assertSame('2col_40x20', $resolved['layout']);
        $this->assertSame(40, $resolved['label_width']);
        $this->assertSame(20, $resolved['label_height']);
        $this->assertSame(2, $resolved['columns']);
        $this->assertSame(2, $resolved['gap_x']);
        $this->assertSame(2, $resolved['gap_y']);
        $this->assertSame(11, $resolved['font_size']);
        $this->assertSame(42, $resolved['barcode_height']);

        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        Livewire::test(PosBarcodePrint::class)
            ->assertSee('2 Kolom per Baris (Stiker 40 x 20 mm)')
            ->set('paperLayout', '2col_40x20')
            ->assertSet('labelWidth', 40)
            ->assertSet('labelHeight', 20)
            ->assertSet('columns', 2)
            ->assertSet('gapX', 2)
            ->assertSet('gapY', 2)
            ->assertSet('fontSize', 11)
            ->assertSet('barcodeHeight', 42)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $saved = ReceiptSetting::where('branch_id', $branchId)->firstOrFail()->getBarcodeConfig();
        $this->assertSame('2col_40x20', $saved['layout']);
        $this->assertSame(40, (int) $saved['label_width']);
        $this->assertSame(20, (int) $saved['label_height']);
        $this->assertSame(2, (int) $saved['columns']);
        $this->assertSame(2, (int) $saved['gap_x']);
        $this->assertSame(2, (int) $saved['gap_y']);

        $token = ProductHelper::storeBarcodePrintPayload(array_merge($saved, [
            'show_store' => false,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Yamaha F310',
                    'sku' => 'DMS-P-0040',
                    'barcode' => '8991234567891',
                    'price' => 1750000,
                    'qty' => 2,
                ],
            ],
        ]));

        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertSee('size: 82mm 20mm;', false);
        $sheetRes->assertSee('width: 82mm;', false);
        $sheetRes->assertSee('font-weight: 700;', false);
        $sheetRes->assertDontSee('font-weight: 900;', false);
        $sheetRes->assertSee('sku-vertical-cell', false);
        $sheetRes->assertSee('<div class="sku-code sku-bold">DMS-P-0040</div>', false);
        $sheetRes->assertSee('8991234567891');

        $pdfRes = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $token]));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());
    }

    public function test_regular_branch_discount_renders_strikethrough_price_without_sale_banner(): void
    {
        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        $product = Product::create([
            'name' => 'Alesis Nitro Mesh Kit',
            'type' => 'physical',
            'category' => 'Drum',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Standard',
            'sku' => 'DMS-P-1190',
            'barcode' => '8995490841962',
            'price' => 9500000,
            'cost_price' => 6000000,
            'hpp' => 6000000,
            'is_active' => true,
        ]);
        ProductBranchStock::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchId,
            'stock' => 5,
            'hpp' => 6000000,
        ]);
        ProductBranchPrice::create([
            'product_variant_id' => $variant->id,
            'branch_id' => $branchId,
            'price' => 9500000,
            'discount_value' => 20,
            'discount_type' => 'percent',
            'cost_price' => 6000000,
            'hpp' => 6000000,
        ]);

        $component = Livewire::test(PosBarcodePrint::class)
            ->set('paperLayout', '2col_40x20')
            ->assertDontSee('Diskon / SALE')
            ->assertDontSee('Test Cetak Label Diskon')
            ->call('addVariant', $variant->id);

        $queue = $component->get('printQueue');
        $this->assertTrue($queue[$variant->id]['has_discount']);
        $this->assertFalse($queue[$variant->id]['has_event_discount']);
        $this->assertSame(7600000, $queue[$variant->id]['promo_price']);

        $token = ProductHelper::storeBarcodePrintPayload(array_merge(
            ProductHelper::resolveLayoutParams(['layout' => '2col_40x20']),
            ['show_store' => true, 'queue' => array_values($queue)]
        ));

        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertDontSee('<div class="sales-banner">SALE</div>', false);
        $sheetRes->assertDontSee('promo-card', false);
        $sheetRes->assertSee('Diego Barcode A');
        $sheetRes->assertSee('price-normal-strike', false);
        $sheetRes->assertSee('Rp 9.500.000');
        $sheetRes->assertSee('Rp 7.600.000');
    }

    public function test_2col_40x30_preset_resolves_saves_and_renders_sheet_and_pdf(): void
    {
        $resolved = ProductHelper::resolveLayoutParams(['layout' => '2col_40x30']);
        $this->assertSame('2col_40x30', $resolved['layout']);
        $this->assertSame(40, $resolved['label_width']);
        $this->assertSame(30, $resolved['label_height']);
        $this->assertSame(2, $resolved['columns']);
        $this->assertSame(2, $resolved['gap_x']);
        $this->assertSame(2, $resolved['gap_y']);
        $this->assertSame(12, $resolved['font_size']);
        $this->assertSame(55, $resolved['barcode_height']);

        $user = $this->createAuthorizedUser();
        $branchId = (int) session('pos_active_branch_id');
        $this->actingAs($user);

        Livewire::test(PosBarcodePrint::class)
            ->assertSee('2 Kolom per Baris (Stiker 40 x 30 mm)')
            ->set('paperLayout', '2col_40x30')
            ->assertSet('labelWidth', 40)
            ->assertSet('labelHeight', 30)
            ->assertSet('columns', 2)
            ->assertSet('gapX', 2)
            ->assertSet('gapY', 2)
            ->assertSet('fontSize', 12)
            ->assertSet('barcodeHeight', 55)
            ->call('saveFormatSettings')
            ->assertHasNoErrors();

        $saved = ReceiptSetting::where('branch_id', $branchId)->firstOrFail()->getBarcodeConfig();
        $this->assertSame('2col_40x30', $saved['layout']);
        $this->assertSame(40, (int) $saved['label_width']);
        $this->assertSame(30, (int) $saved['label_height']);
        $this->assertSame(2, (int) $saved['columns']);

        $token = ProductHelper::storeBarcodePrintPayload(array_merge($saved, [
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
            'queue' => [
                [
                    'variant_id' => 1,
                    'name' => 'Gitar Yamaha F310',
                    'sku' => 'DMS-P-0030',
                    'barcode' => '8991234567891',
                    'price' => 1750000,
                    'qty' => 2,
                ],
            ],
        ]));

        $sheetRes = $this->actingAs($user)->get(route('pos.barcode-print.sheet', ['token' => $token]));
        $sheetRes->assertStatus(200);
        $sheetRes->assertSee('size: 82mm 30mm;', false);
        $sheetRes->assertSee('width: 82mm;', false);
        $sheetRes->assertSee('sku-vertical-cell', false);
        $sheetRes->assertSee('<div class="sku-code sku-bold">DMS-P-0030</div>', false);
        $sheetRes->assertSee('8991234567891');

        $pdfRes = $this->actingAs($user)->get(route('pos.barcode-print.pdf', ['token' => $token]));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfRes->streamedContent());
    }
}
