<?php

namespace Tests\Feature\Filament;

use App\Actions\Branch\CreateBranch;
use App\Filament\Resources\ReceiptSettings\Pages\ListReceiptSettings;
use App\Livewire\PosStoreProfile;
use App\Models\Branch;
use App\Models\ReceiptSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReceiptSettingResourceTest extends TestCase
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
            'receipt_header' => 'Header Lama Cabang A',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'name' => 'Cabang Beta',
            'store_name' => 'Diego Beta',
            'receipt_header' => 'Header Lama Cabang B',
            'is_active' => true,
        ]);

        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole($ownerRole);
        $this->owner->branches()->attach([$this->branchA->id, $this->branchB->id]);
    }

    public function test_backoffice_receipt_settings_list_edit_category_sync_and_save_work_without_error(): void
    {
        $this->actingAs($this->owner);
        Filament::setCurrentPanel('backoffice');
        session(['pos_active_branch_id' => $this->branchA->id]);

        // Simulate legacy record with null category_settings & null paper_width
        $settingA = ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'Diego Alpha',
            'header_text' => 'Selamat datang!',
            'footer_text' => 'Terima kasih.',
            'paper_width' => '80mm',
            'category_settings' => null,
        ]);

        $this->get('/backoffice/receipt-settings')->assertOk();

        $lw = Livewire::test(ListReceiptSettings::class)
            ->assertSuccessful()
            ->mountTableAction('edit', $settingA);

        // Hydrated category_settings must be normalized automatically
        $this->assertSame('80mm', $lw->get('mountedActions.0.data.category_settings.struk.paper_width'));
        $this->assertSame('A4', $lw->get('mountedActions.0.data.category_settings.penawaran.paper_width'));

        // Live preview state sync path must NOT reference missing $data.active_category on ListReceiptSettings
        $schemaMethod = new \ReflectionMethod($lw->instance(), 'getMountedActionSchema');
        $schemaMethod->setAccessible(true);
        $schema = $schemaMethod->invoke($lw->instance(), 0);
        $previewComp = collect($schema->getFlatComponents(withHidden: true))
            ->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'receipt_preview');
        $this->assertNotNull($previewComp);
        $previewHtml = html_entity_decode($previewComp->getContent()->render());
        $this->assertStringNotContainsString("'data.active_category'", $previewHtml);
        $this->assertStringContainsString("'mountedActions.0.data.active_category'", $previewHtml);

        // Switching preview category state path via Livewire must succeed and save empty header explicitly
        $lw->set('mountedActions.0.data.active_category', 'penawaran')
            ->assertSet('mountedActions.0.data.active_category', 'penawaran')
            ->set('mountedActions.0.data.category_settings.struk.header_text', '')
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $settingA->refresh();
        $this->assertSame('', $settingA->header_text);
        $this->assertSame('', $settingA->category_settings['struk']['header_text']);
    }

    public function test_backoffice_receipt_settings_create_modal_and_null_paper_width_render_safely(): void
    {
        $this->actingAs($this->owner);
        Filament::setCurrentPanel('backoffice');
        session(['pos_active_branch_id' => $this->branchB->id]);

        ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'Diego Alpha',
            'paper_width' => 'Letter',
        ]);

        $lw = Livewire::test(ListReceiptSettings::class)
            ->assertSuccessful()
            ->mountAction('create');

        $schemaMethod = new \ReflectionMethod($lw->instance(), 'getMountedActionSchema');
        $schemaMethod->setAccessible(true);
        $schema = $schemaMethod->invoke($lw->instance(), 0);
        $previewComp = collect($schema->getFlatComponents(withHidden: true))
            ->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'receipt_preview');
        $this->assertNotNull($previewComp);
        $previewHtml = html_entity_decode($previewComp->getContent()->render());
        $this->assertStringNotContainsString("'data.active_category'", $previewHtml);
        $this->assertStringContainsString("'mountedActions.0.data.active_category'", $previewHtml);

        $lw->set('mountedActions.0.data.branch_id', $this->branchB->id)
            ->set('mountedActions.0.data.category_settings.struk.header_text', 'Promo Cabang Beta')
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $settingB = ReceiptSetting::where('branch_id', $this->branchB->id)->firstOrFail();
        $this->assertSame('Promo Cabang Beta', $settingB->header_text);
    }

    public function test_creating_new_branch_clones_existing_receipt_setting_template_with_full_isolation(): void
    {
        $this->actingAs($this->owner);

        // Configure primary branch template with custom category settings including intentionally empty header
        ReceiptSetting::create([
            'branch_id' => $this->branchA->id,
            'store_display_name' => 'Diego Alpha',
            'header_text' => '',
            'footer_text' => 'Terima kasih berbelanja di Diego Alpha.',
            'paper_width' => '58mm',
            'show_logo' => false,
            'show_customer' => true,
            'show_cashier' => false,
            'show_tax_details' => true,
            'invoice_footer_notes' => 'Transfer BCA 123456',
            'category_settings' => [
                'struk' => [
                    'paper_width' => '58mm',
                    'logo_size' => 36,
                    'store_display_name' => 'Diego Alpha',
                    'header_text' => '',
                    'footer_text' => 'Footer Struk Custom',
                    'invoice_footer_notes' => '',
                    'show_logo' => false,
                    'show_customer' => true,
                    'show_cashier' => false,
                    'show_tax_details' => true,
                ],
                'penawaran' => [
                    'paper_width' => 'A4',
                    'logo_size' => 64,
                    'store_display_name' => 'Diego Alpha',
                    'header_text' => 'Penawaran Resmi Diego Alpha',
                    'footer_text' => 'Berlaku 14 hari',
                    'invoice_footer_notes' => 'Transfer BCA 123456',
                    'show_logo' => true,
                    'show_customer' => true,
                    'show_cashier' => true,
                    'show_tax_details' => true,
                ],
            ],
        ]);

        // 1. Create Branch C via CreateBranch action (used by Backoffice ListBranches & FO PosBranches)
        $branchC = CreateBranch::execute([
            'name' => 'Cabang Gamma',
            'store_name' => 'Diego Gamma',
            'sku_prefix' => 'GM',
        ]);

        $settingC = ReceiptSetting::where('branch_id', $branchC->id)->first();
        $this->assertNotNull($settingC);
        $this->assertSame('58mm', $settingC->paper_width);
        $this->assertSame('Diego Gamma', $settingC->store_display_name);
        $this->assertSame('', $settingC->header_text);
        $this->assertSame('Footer Struk Custom', $settingC->footer_text);
        $this->assertFalse((bool) $settingC->show_logo);
        $this->assertFalse((bool) $settingC->show_cashier);
        $this->assertSame('Penawaran Resmi Diego Gamma', $settingC->category_settings['penawaran']['header_text']);
        // Branch A's bank info must NOT leak into Branch C when Branch C has no bank_info
        $this->assertSame('', $settingC->category_settings['penawaran']['invoice_footer_notes']);
        $this->assertSame(64, $settingC->category_settings['penawaran']['logo_size']);

        // Isolation check: editing Branch C receipt setting never mutates Branch A
        $settingC->update(['footer_text' => 'Footer Khusus Gamma']);
        $this->assertSame('Footer Struk Custom', ReceiptSetting::where('branch_id', $this->branchA->id)->first()->category_settings['struk']['footer_text']);

        // 2. Create Branch D via FO PosStoreProfile ("Register Nama Toko")
        Permission::findOrCreate('fo.access', 'web');
        Permission::findOrCreate('fo.store_profile.view', 'web');
        Permission::findOrCreate('fo.store_profile.edit', 'web');
        $this->owner->givePermissionTo(['fo.access', 'fo.store_profile.view', 'fo.store_profile.edit']);
        session(['pos_active_branch_id' => $this->branchA->id]);

        Livewire::test(PosStoreProfile::class)
            ->set('store_name', 'Diego Delta')
            ->set('name', 'Cabang Delta')
            ->call('createStore')
            ->assertHasNoErrors();

        $branchD = Branch::where('name', 'Cabang Delta')->firstOrFail();
        $settingD = ReceiptSetting::where('branch_id', $branchD->id)->first();
        $this->assertNotNull($settingD);
        $this->assertSame('58mm', $settingD->paper_width);
        $this->assertSame('Diego Delta', $settingD->store_display_name);
        $this->assertSame('Footer Struk Custom', $settingD->footer_text);
    }
}
