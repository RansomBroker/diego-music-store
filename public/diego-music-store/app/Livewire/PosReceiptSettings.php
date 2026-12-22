<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Branch;
use App\Models\ReceiptSetting;
use App\Actions\Setting\UpdateReceiptSettings;
use App\Helpers\PermissionHelper;
use App\Helpers\ReceiptFormatterHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Filament\Notifications\Notification;

class PosReceiptSettings extends Component
{
    public ?int $branchId = null;

    public function boot(): void
    {
        abort_unless(PermissionHelper::canAccessFrontofficeFeature(Auth::user(), 'fo.receipt_settings.view'), 403);
    }

    public string $store_display_name = '';
    public string $header_text = '';
    public string $footer_text = '';
    public string $paper_width = '80mm';
    public string $selectedCategory = 'struk';
    public array $category_settings = [];
    public bool $show_logo = true;
    public bool $show_customer = true;
    public bool $show_cashier = true;
    public bool $show_tax_details = true;
    public string $invoice_footer_notes = '';
    public string $activeTab = 'hardware';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function selectCategory(string $category): void
    {
        if (array_key_exists($category, ReceiptSetting::CATEGORIES)) {
            $this->selectedCategory = $category;
        }
    }

    public function updatedCategorySettings($value, string $key): void
    {
        if ($key === 'barcode.layout') {
            $preset = ReceiptSetting::barcodePresetDimensions((string) $value);
            if ($preset !== null) {
                $this->category_settings['barcode'] = array_merge(
                    ReceiptSetting::normalizeBarcodeSettings($this->category_settings['barcode'] ?? null),
                    $preset,
                    ['layout' => (string) $value]
                );
            }

            return;
        }

        $dimensionKeys = [
            'barcode.label_width',
            'barcode.label_height',
            'barcode.columns',
            'barcode.gap_x',
            'barcode.gap_y',
            'barcode.font_size',
            'barcode.barcode_height',
        ];
        if (in_array($key, $dimensionKeys, true)) {
            $this->category_settings['barcode']['layout'] = 'custom';
        }
    }

    public function mount(): void
    {
        $activeBranchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $branch = Branch::find($activeBranchId);

        if ($branch) {
            $this->branchId = $branch->id;
            $this->loadSettings();
        }
    }

    public function loadSettings(): void
    {
        $setting = ReceiptSetting::where('branch_id', $this->branchId)->first();

        if ($setting) {
            $this->store_display_name   = $setting->store_display_name ?? '';
            $this->header_text          = $setting->header_text ?? '';
            $this->footer_text          = $setting->footer_text ?? '';
            $this->paper_width          = $setting->paper_width ?? '80mm';
            $this->show_logo            = (bool) $setting->show_logo;
            $this->show_customer        = (bool) $setting->show_customer;
            $this->show_cashier         = (bool) $setting->show_cashier;
            $this->show_tax_details     = (bool) $setting->show_tax_details;
            $this->invoice_footer_notes = $setting->invoice_footer_notes ?? '';
            $this->category_settings    = ReceiptSetting::normalizeCategorySettings(
                is_array($setting->category_settings) ? $setting->category_settings : null,
                $this->paper_width,
                $setting->legacyDefaultsArray()
            );
        } else {
            $branch = Branch::find($this->branchId);
            $this->store_display_name   = $branch?->store_name ?? $branch?->name ?? 'Diego Music Store';
            $this->header_text          = 'Selamat datang!';
            $this->footer_text          = 'Terima Kasih atas Kunjungan Anda. Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.';
            $this->paper_width          = '80mm';
            $this->show_logo            = true;
            $this->show_customer        = true;
            $this->show_cashier         = true;
            $this->show_tax_details     = true;
            $this->invoice_footer_notes = trim((string) ($branch?->bank_info ?? ''));
            $this->category_settings    = ReceiptSetting::defaultCategorySettings('80mm', [
                'store_display_name' => $this->store_display_name,
                'header_text' => $this->header_text,
                'footer_text' => $this->footer_text,
                'invoice_footer_notes' => $this->invoice_footer_notes,
                'show_logo' => true,
                'show_customer' => true,
                'show_cashier' => true,
                'show_tax_details' => true,
            ]);
        }
    }

    public function save(UpdateReceiptSettings $updateReceiptSettings): void
    {
        abort_unless(PermissionHelper::can(Auth::user(), 'fo.receipt_settings.edit'), 403);
        $validPaperWidths = implode(',', array_keys(ReceiptSetting::PAPER_WIDTH_OPTIONS));
        $validBarcodeLayouts = implode(',', array_keys(ReceiptSetting::BARCODE_LAYOUT_OPTIONS));
        $rules = [];
        foreach (array_keys(ReceiptSetting::DOCUMENT_CATEGORIES) as $catKey) {
            $rules["category_settings.{$catKey}.paper_width"] = "required|in:{$validPaperWidths}";
            $rules["category_settings.{$catKey}.logo_size"] = 'required|integer|min:20|max:140';
            $rules["category_settings.{$catKey}.store_display_name"] = 'nullable|string|max:255';
            $rules["category_settings.{$catKey}.header_text"] = 'nullable|string|max:500';
            $rules["category_settings.{$catKey}.footer_text"] = 'nullable|string|max:500';
            $rules["category_settings.{$catKey}.invoice_footer_notes"] = 'nullable|string|max:1000';
        }
        $rules['category_settings.barcode.layout'] = "required|in:{$validBarcodeLayouts}";
        $rules['category_settings.barcode.label_width'] = 'required|integer|min:10|max:200';
        $rules['category_settings.barcode.label_height'] = 'required|integer|min:10|max:200';
        $rules['category_settings.barcode.columns'] = 'required|integer|min:1|max:5';
        $rules['category_settings.barcode.gap_x'] = 'required|integer|min:0|max:50';
        $rules['category_settings.barcode.gap_y'] = 'required|integer|min:0|max:50';
        $rules['category_settings.barcode.font_size'] = 'required|integer|min:7|max:16';
        $rules['category_settings.barcode.barcode_height'] = 'required|integer|min:20|max:70';
        $rules['category_settings.barcode.offset_x'] = 'nullable|numeric|min:-15|max:15';
        $rules['category_settings.barcode.offset_y'] = 'nullable|numeric|min:-15|max:15';
        $rules['category_settings.barcode.show_store'] = 'boolean';
        $rules['category_settings.barcode.show_name'] = 'boolean';
        $rules['category_settings.barcode.show_price'] = 'boolean';
        $rules['category_settings.barcode.show_code'] = 'boolean';
        $rules['category_settings.barcode.show_sku'] = 'boolean';
        $this->validate($rules);

        $normalized = ReceiptSetting::normalizeCategorySettings($this->category_settings, $this->paper_width);
        $this->category_settings = $normalized;
        $this->paper_width = $normalized['struk']['paper_width'];
        $this->store_display_name = $normalized['struk']['store_display_name'];
        $this->header_text = $normalized['struk']['header_text'];
        $this->footer_text = $normalized['struk']['footer_text'];
        $this->show_logo = (bool) $normalized['struk']['show_logo'];
        $this->show_customer = (bool) $normalized['struk']['show_customer'];
        $this->show_cashier = (bool) $normalized['struk']['show_cashier'];
        $this->show_tax_details = (bool) $normalized['struk']['show_tax_details'];
        $this->invoice_footer_notes = $normalized['invoice']['invoice_footer_notes'];

        $updateReceiptSettings->execute($this->branchId, [
            'store_display_name'   => $this->store_display_name,
            'header_text'          => $this->header_text,
            'footer_text'          => $this->footer_text,
            'paper_width'          => $this->paper_width,
            'category_settings'    => $normalized,
            'show_logo'            => $this->show_logo,
            'show_customer'        => $this->show_customer,
            'show_cashier'         => $this->show_cashier,
            'show_tax_details'     => $this->show_tax_details,
            'invoice_footer_notes' => $this->invoice_footer_notes,
        ]);

        Notification::make()->title('Setting Struk & Invoice Berhasil Disimpan')->success()->send();
        $this->dispatch('toast', type: 'success', title: 'Berhasil', body: 'Setting Struk & Invoice Berhasil Disimpan');
    }

    public function render()
    {
        $branch = Branch::find($this->branchId);
        $selectedLogoUrl = ($branch && !empty($branch->logo_path))
            ? Storage::url($branch->logo_path)
            : null;

        $normalized = ReceiptSetting::normalizeCategorySettings(
            $this->category_settings ?: null,
            $this->paper_width ?: '80mm',
            [
                'store_display_name' => $this->store_display_name,
                'header_text' => $this->header_text,
                'footer_text' => $this->footer_text,
                'invoice_footer_notes' => $this->invoice_footer_notes,
                'show_logo' => $this->show_logo,
                'show_customer' => $this->show_customer,
                'show_cashier' => $this->show_cashier,
                'show_tax_details' => $this->show_tax_details,
            ]
        );

        return view('livewire.pos-receipt-settings', [
            'branch' => $branch,
            'selectedLogoUrl' => $selectedLogoUrl,
            'normalizedCategorySettings' => $normalized,
            'testReceiptText' => ReceiptFormatterHelper::formatTestReceiptText($branch, $normalized['struk']),
            'testInvoiceText' => ReceiptFormatterHelper::formatTestInvoiceText($branch, $normalized['invoice']),
            'testBarcodeTspl' => ReceiptFormatterHelper::formatTestBarcodeTspl($branch, $normalized['barcode']),
        ])->layout('layouts.pos', ['title' => 'Setting Struk & Invoice — POS']);
    }
}
