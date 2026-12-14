<?php

namespace Tests\Feature;

use App\Actions\Branch\CreateBranch;
use App\Actions\Branch\ProvisionBranchReceiptSetting;
use App\Livewire\PosReceiptSettings;
use App\Models\ReceiptSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReceiptSettingsCategoryAndBranchTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_category_logo_and_paper_settings_switch_independently_and_clone_on_new_branch(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);

        // 1. Create primary branch and customize its per-category receipt settings via PosReceiptSettings
        $primary = CreateBranch::execute([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'store_name' => 'Diego Music Store',
            'bank_info' => 'BCA 111-222-333 a.n Diego Music Store',
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $primary->id]);

        Livewire::test(PosReceiptSettings::class)
            ->call('setTab', 'design')
            ->call('selectCategory', 'struk')
            ->set('category_settings.struk.paper_width', '58mm')
            ->set('category_settings.struk.logo_size', 36)
            ->set('category_settings.struk.store_display_name', 'Diego Music Store')
            ->set('category_settings.struk.header_text', 'Selamat datang di Diego Music Store!')
            ->set('category_settings.struk.show_tax_details', false)
            ->set('category_settings.struk.footer_text', 'Footer khusus Struk')
            ->call('selectCategory', 'bill')
            ->set('category_settings.bill.paper_width', '80mm')
            ->set('category_settings.bill.logo_size', 48)
            ->set('category_settings.bill.header_text', 'Header khusus Tagihan')
            ->call('selectCategory', 'invoice')
            ->set('category_settings.invoice.paper_width', 'A5')
            ->set('category_settings.invoice.logo_size', 72)
            ->set('category_settings.invoice.store_display_name', 'PT Diego Music Invoice')
            ->set('category_settings.invoice.show_tax_details', true)
            ->set('category_settings.invoice.invoice_footer_notes', 'Transfer ke BCA Diego Music Store')
            ->call('selectCategory', 'penawaran')
            ->set('category_settings.penawaran.paper_width', 'A4')
            ->set('category_settings.penawaran.logo_size', 84)
            ->set('category_settings.penawaran.footer_text', 'Penawaran berlaku 7 hari')
            ->call('save')
            ->assertHasNoErrors();

        $primarySetting = ReceiptSetting::where('branch_id', $primary->id)->firstOrFail();
        $this->assertSame('58mm', $primarySetting->getPaperWidthFor('struk'));
        $this->assertSame(36, $primarySetting->getLogoSizeFor('struk'));
        $this->assertSame('Footer khusus Struk', $primarySetting->getCategoryConfig('struk')['footer_text']);
        $this->assertFalse($primarySetting->getCategoryConfig('struk')['show_tax_details']);

        $this->assertSame('80mm', $primarySetting->getPaperWidthFor('bill'));
        $this->assertSame(48, $primarySetting->getLogoSizeFor('bill'));
        $this->assertSame('Header khusus Tagihan', $primarySetting->getCategoryConfig('bill')['header_text']);

        $this->assertSame('A5', $primarySetting->getPaperWidthFor('invoice'));
        $this->assertSame(72, $primarySetting->getLogoSizeFor('invoice'));
        $this->assertSame('PT Diego Music Invoice', $primarySetting->getCategoryConfig('invoice')['store_display_name']);
        $this->assertTrue($primarySetting->getCategoryConfig('invoice')['show_tax_details']);
        $this->assertSame('Transfer ke BCA Diego Music Store', $primarySetting->getCategoryConfig('invoice')['invoice_footer_notes']);

        $this->assertSame('A4', $primarySetting->getPaperWidthFor('penawaran'));
        $this->assertSame(84, $primarySetting->getLogoSizeFor('penawaran'));
        $this->assertSame('Penawaran berlaku 7 hari', $primarySetting->getCategoryConfig('penawaran')['footer_text']);

        // 2. Create a new branch -> must auto-clone primary branch template with new branch's store name & bank info
        $branch2 = CreateBranch::execute([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'Soft Guitar Store',
            'bank_info' => 'Mandiri 999-888-777 a.n Soft Guitar Store',
        ]);

        $branch2Setting = ReceiptSetting::where('branch_id', $branch2->id)->first();
        $this->assertNotNull($branch2Setting);
        $this->assertSame('Soft Guitar Store', $branch2Setting->store_display_name);
        $this->assertSame('Selamat datang di Soft Guitar Store!', $branch2Setting->header_text);
        $this->assertSame('Mandiri 999-888-777 a.n Soft Guitar Store', $branch2Setting->invoice_footer_notes);

        // Cloned per-category settings must match primary template
        $this->assertSame('58mm', $branch2Setting->getPaperWidthFor('struk'));
        $this->assertSame(36, $branch2Setting->getLogoSizeFor('struk'));
        $this->assertSame('A5', $branch2Setting->getPaperWidthFor('invoice'));
        $this->assertSame(72, $branch2Setting->getLogoSizeFor('invoice'));

        // 3. Updating branch 2 settings must remain strictly isolated from primary branch
        session(['pos_active_branch_id' => $branch2->id]);
        Livewire::test(PosReceiptSettings::class)
            ->call('setTab', 'design')
            ->call('selectCategory', 'struk')
            ->set('category_settings.struk.paper_width', '80mm')
            ->set('category_settings.struk.logo_size', 60)
            ->call('save')
            ->assertHasNoErrors();

        $primarySetting->refresh();
        $branch2Setting->refresh();

        $this->assertSame('58mm', $primarySetting->getPaperWidthFor('struk'));
        $this->assertSame(36, $primarySetting->getLogoSizeFor('struk'));
        $this->assertSame('80mm', $branch2Setting->getPaperWidthFor('struk'));
        $this->assertSame(60, $branch2Setting->getLogoSizeFor('struk'));
    }

    public function test_new_branch_without_bank_info_does_not_inherit_primary_branch_bank_info(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole($ownerRole);

        $primary = CreateBranch::execute([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'store_name' => 'Diego Music Store',
            'bank_info' => 'BCA 8855124927 an MERDI HANDIKA',
        ]);

        $this->actingAs($owner);
        session(['pos_active_branch_id' => $primary->id]);

        Livewire::test(PosReceiptSettings::class)
            ->call('setTab', 'design')
            ->call('selectCategory', 'invoice')
            ->set('category_settings.invoice.invoice_footer_notes', 'BCA 8855124927 an MERDI HANDIKA')
            ->call('save')
            ->assertHasNoErrors();

        $branch2 = CreateBranch::execute([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'SOFT GUITAR STORE',
            'bank_info' => null,
        ]);

        $branch2Setting = ReceiptSetting::where('branch_id', $branch2->id)->firstOrFail();
        $this->assertSame('SOFT GUITAR STORE', $branch2Setting->store_display_name);

        foreach (array_keys(ReceiptSetting::CATEGORIES) as $catKey) {
            $cfg = $branch2Setting->getCategoryConfig($catKey);
            $this->assertSame('SOFT GUITAR STORE', $cfg['store_display_name']);
            $this->assertSame('', $cfg['invoice_footer_notes']);
        }
    }

    public function test_blank_category_settings_falls_back_to_legacy_and_repairs_only_blank_branch(): void
    {
        $branchA = CreateBranch::execute([
            'name' => 'DIEGO MUSIC STORE PONTIANAK',
            'store_name' => 'DIEGO MUSIC STORE',
            'bank_info' => 'BCA 8855124927 an MERDI HANDIKA',
        ]);

        $settingA = ReceiptSetting::where('branch_id', $branchA->id)->firstOrFail();
        $catsA = ReceiptSetting::defaultCategorySettings('80mm', [
            'store_display_name' => 'DIEGO MUSIC STORE',
            'header_text' => '',
            'footer_text' => 'Footer Cabang Utama',
            'invoice_footer_notes' => 'BCA 8855124927 an MERDI HANDIKA',
        ]);
        $settingA->update([
            'store_display_name' => 'DIEGO MUSIC STORE',
            'header_text' => '',
            'footer_text' => 'Footer Cabang Utama',
            'invoice_footer_notes' => 'BCA 8855124927 an MERDI HANDIKA',
            'category_settings' => $catsA,
        ]);

        $branchB = CreateBranch::execute([
            'name' => 'SOFT GUITAR STORE',
            'store_name' => 'SOFT GUITAR STORE',
            'bank_info' => null,
        ]);

        $blankCats = [];
        foreach (array_keys(ReceiptSetting::CATEGORIES) as $catKey) {
            $blankCats[$catKey] = [
                'paper_width' => in_array($catKey, ['invoice', 'penawaran'], true) ? 'A4' : '80mm',
                'logo_size' => in_array($catKey, ['invoice', 'penawaran'], true) ? 56 : 44,
                'store_display_name' => '',
                'header_text' => '',
                'footer_text' => '',
                'invoice_footer_notes' => '',
                'show_logo' => true,
                'show_customer' => true,
                'show_cashier' => true,
                'show_tax_details' => true,
            ];
        }

        $settingB = ReceiptSetting::where('branch_id', $branchB->id)->firstOrFail();
        $settingB->update([
            'store_display_name' => 'SOFT GUITAR STORE',
            'header_text' => 'Terima Kasih Atas Kunjungan Anda',
            'footer_text' => 'Footer Soft Guitar',
            'invoice_footer_notes' => null,
            'category_settings' => $blankCats,
        ]);

        // Live fallback while still blank
        $this->assertSame('SOFT GUITAR STORE', $settingB->getCategoryConfig('struk')['store_display_name']);
        $this->assertSame('Terima Kasih Atas Kunjungan Anda', $settingB->getCategoryConfig('invoice')['header_text']);
        $this->assertSame('Footer Soft Guitar', $settingB->getCategoryConfig('penawaran')['footer_text']);
        $this->assertSame('', $settingB->getCategoryConfig('invoice')['invoice_footer_notes']);

        // Intentional blank header_text on Branch A must NOT fall back
        $this->assertSame('', $settingA->getCategoryConfig('struk')['header_text']);

        // Repair both branches via ProvisionBranchReceiptSetting(..., repairIfBlank: true)
        $provisioner = app(ProvisionBranchReceiptSetting::class);
        $provisioner->execute($branchA, repairIfBlank: true);
        $provisioner->execute($branchB, repairIfBlank: true);

        $settingA->refresh();
        $settingB->refresh();

        $this->assertSame('Footer Cabang Utama', $settingA->getCategoryConfig('struk')['footer_text']);
        $this->assertSame('BCA 8855124927 an MERDI HANDIKA', $settingA->getCategoryConfig('invoice')['invoice_footer_notes']);
        $this->assertSame('', $settingA->getCategoryConfig('struk')['header_text']);

        foreach (array_keys(ReceiptSetting::CATEGORIES) as $catKey) {
            $cfg = $settingB->category_settings[$catKey] ?? [];
            $this->assertSame('SOFT GUITAR STORE', $cfg['store_display_name'] ?? null);
            $this->assertSame('Terima Kasih Atas Kunjungan Anda', $cfg['header_text'] ?? null);
            $this->assertSame('Footer Soft Guitar', $cfg['footer_text'] ?? null);
            $this->assertSame('', $cfg['invoice_footer_notes'] ?? null);
        }
    }
}

