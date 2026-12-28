<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptSetting extends Model
{
    use HasFactory;

    public const DOCUMENT_CATEGORIES = [
        'struk' => 'Struk',
        'bill' => 'Tagihan (Bill)',
        'invoice' => 'Invoice',
        'penawaran' => 'Penawaran',
    ];

    public const CATEGORIES = [
        'struk' => 'Struk',
        'bill' => 'Tagihan (Bill)',
        'invoice' => 'Invoice',
        'penawaran' => 'Penawaran',
        'barcode' => 'Barcode Produk',
    ];

    public const BARCODE_LAYOUT_OPTIONS = [
        '3col' => '3 Kolom per Baris (Stiker 33 x 15 mm)',
        '2col_40x20' => '2 Kolom per Baris (Stiker 40 x 20 mm)',
        '2col_40x30' => '2 Kolom per Baris (Stiker 40 x 30 mm)',
        '2col' => '2 Kolom per Baris (Stiker 40 x 22 mm)',
        '1col' => '1 Kolom / Label Thermal (50 x 30 mm)',
        'a4' => 'Kertas A4 (3 Kolom, Label 55 x 40 mm)',
        'custom' => 'Manual / Custom Setting',
    ];

    public const PAPER_WIDTH_OPTIONS = [
        '80mm' => '80mm Standard Thermal',
        '58mm' => '58mm Mini Thermal',
        'A4' => 'A4 Full Page',
        'A5' => 'A5 Half Page',
        'Letter' => 'Letter / Continuous Form',
    ];

    protected $fillable = [
        'branch_id',
        'store_display_name',
        'header_text',
        'footer_text',
        'paper_width',
        'category_settings',
        'show_logo',
        'show_customer',
        'show_cashier',
        'show_tax_details',
        'invoice_footer_notes',
    ];

    protected $casts = [
        'category_settings' => 'array',
        'show_logo' => 'boolean',
        'show_customer' => 'boolean',
        'show_cashier' => 'boolean',
        'show_tax_details' => 'boolean',
    ];

    public static function defaultBarcodeSettings(): array
    {
        return [
            'layout' => '3col',
            'label_width' => 33,
            'label_height' => 15,
            'columns' => 3,
            'gap_x' => 3,
            'gap_y' => 3,
            'font_size' => 10,
            'barcode_height' => 35,
            'offset_x' => 0.0,
            'offset_y' => 0.0,
            'show_store' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_sku' => true,
        ];
    }

    public static function barcodePresetDimensions(string $layout): ?array
    {
        return match ($layout) {
            '3col' => [
                'label_width' => 33,
                'label_height' => 15,
                'columns' => 3,
                'gap_x' => 3,
                'gap_y' => 3,
                'font_size' => 10,
                'barcode_height' => 35,
            ],
            '2col_40x20' => [
                'label_width' => 40,
                'label_height' => 20,
                'columns' => 2,
                'gap_x' => 2,
                'gap_y' => 2,
                'font_size' => 11,
                'barcode_height' => 42,
            ],
            '2col_40x30' => [
                'label_width' => 40,
                'label_height' => 30,
                'columns' => 2,
                'gap_x' => 2,
                'gap_y' => 2,
                'font_size' => 12,
                'barcode_height' => 55,
            ],
            '2col' => [
                'label_width' => 40,
                'label_height' => 22,
                'columns' => 2,
                'gap_x' => 4,
                'gap_y' => 4,
                'font_size' => 11,
                'barcode_height' => 40,
            ],
            '1col' => [
                'label_width' => 50,
                'label_height' => 30,
                'columns' => 1,
                'gap_x' => 0,
                'gap_y' => 5,
                'font_size' => 12,
                'barcode_height' => 45,
            ],
            'a4' => [
                'label_width' => 55,
                'label_height' => 40,
                'columns' => 3,
                'gap_x' => 3,
                'gap_y' => 4,
                'font_size' => 12,
                'barcode_height' => 45,
            ],
            default => null,
        };
    }

    public static function normalizeBarcodeSettings(?array $input): array
    {
        $defaults = self::defaultBarcodeSettings();
        $raw = is_array($input) ? $input : [];

        $layout = (string) ($raw['layout'] ?? $defaults['layout']);
        if (! array_key_exists($layout, self::BARCODE_LAYOUT_OPTIONS)) {
            $layout = $defaults['layout'];
        }

        $clampInt = static function (string $key, int $min, int $max) use ($raw, $defaults): int {
            $val = isset($raw[$key]) && is_numeric($raw[$key]) ? (int) $raw[$key] : $defaults[$key];

            return max($min, min($max, $val));
        };

        $clampFloat = static function (string $key, float $min, float $max) use ($raw, $defaults): float {
            $val = isset($raw[$key]) && is_numeric($raw[$key]) ? (float) $raw[$key] : (float) $defaults[$key];

            return round(max($min, min($max, $val)), 1);
        };

        return [
            'layout' => $layout,
            'label_width' => $clampInt('label_width', 10, 200),
            'label_height' => $clampInt('label_height', 10, 200),
            'columns' => $clampInt('columns', 1, 5),
            'gap_x' => $clampInt('gap_x', 0, 50),
            'gap_y' => $clampInt('gap_y', 0, 50),
            'font_size' => $clampInt('font_size', 7, 16),
            'barcode_height' => $clampInt('barcode_height', 20, 70),
            'offset_x' => $clampFloat('offset_x', -15.0, 15.0),
            'offset_y' => $clampFloat('offset_y', -15.0, 15.0),
            'show_store' => array_key_exists('show_store', $raw) ? (bool) $raw['show_store'] : $defaults['show_store'],
            'show_name' => array_key_exists('show_name', $raw) ? (bool) $raw['show_name'] : $defaults['show_name'],
            'show_price' => array_key_exists('show_price', $raw) ? (bool) $raw['show_price'] : $defaults['show_price'],
            'show_code' => array_key_exists('show_code', $raw) ? (bool) $raw['show_code'] : $defaults['show_code'],
            'show_sku' => array_key_exists('show_sku', $raw) ? (bool) $raw['show_sku'] : $defaults['show_sku'],
        ];
    }

    public static function defaultCategorySettings(?string $legacyPaperWidth = '80mm', array $legacyDefaults = []): array
    {
        $thermalDefault = in_array($legacyPaperWidth, array_keys(self::PAPER_WIDTH_OPTIONS), true)
            ? $legacyPaperWidth
            : '80mm';

        $common = [
            'store_display_name' => (string) ($legacyDefaults['store_display_name'] ?? ''),
            'header_text' => (string) ($legacyDefaults['header_text'] ?? ''),
            'footer_text' => (string) ($legacyDefaults['footer_text'] ?? ''),
            'invoice_footer_notes' => (string) ($legacyDefaults['invoice_footer_notes'] ?? ''),
            'show_logo' => (bool) ($legacyDefaults['show_logo'] ?? true),
            'show_customer' => (bool) ($legacyDefaults['show_customer'] ?? true),
            'show_cashier' => (bool) ($legacyDefaults['show_cashier'] ?? true),
            'show_tax_details' => (bool) ($legacyDefaults['show_tax_details'] ?? true),
        ];

        return [
            'struk' => array_merge($common, [
                'paper_width' => $thermalDefault,
                'logo_size' => 44,
            ]),
            'bill' => array_merge($common, [
                'paper_width' => $thermalDefault,
                'logo_size' => 44,
            ]),
            'invoice' => array_merge($common, [
                'paper_width' => 'A4',
                'logo_size' => 56,
            ]),
            'penawaran' => array_merge($common, [
                'paper_width' => 'A4',
                'logo_size' => 56,
            ]),
            'barcode' => self::defaultBarcodeSettings(),
        ];
    }

    public static function hasAllBlankCategoryTexts(?array $input): bool
    {
        if (! is_array($input) || empty($input)) {
            return true;
        }

        $textFields = [
            'store_display_name',
            'header_text',
            'footer_text',
            'invoice_footer_notes',
        ];

        foreach (array_keys(self::DOCUMENT_CATEGORIES) as $key) {
            $raw = is_array($input[$key] ?? null) ? $input[$key] : [];
            foreach ($textFields as $field) {
                if (trim((string) ($raw[$field] ?? '')) !== '') {
                    return false;
                }
            }
        }

        return true;
    }

    public static function normalizeCategorySettings(?array $input, ?string $legacyPaperWidth = '80mm', array $legacyDefaults = []): array
    {
        $defaults = self::defaultCategorySettings($legacyPaperWidth, $legacyDefaults);
        $useLegacyTextFallback = self::hasAllBlankCategoryTexts($input);
        $result = [];

        foreach (array_keys(self::DOCUMENT_CATEGORIES) as $key) {
            $raw = is_array($input[$key] ?? null) ? $input[$key] : [];
            $paper = $raw['paper_width'] ?? $defaults[$key]['paper_width'];
            if (! array_key_exists($paper, self::PAPER_WIDTH_OPTIONS)) {
                $paper = $defaults[$key]['paper_width'];
            }

            $logoSize = isset($raw['logo_size']) && is_numeric($raw['logo_size'])
                ? max(20, min(140, (int) $raw['logo_size']))
                : $defaults[$key]['logo_size'];

            $resolveText = static function (string $field) use ($useLegacyTextFallback, $raw, $defaults, $key): string {
                if (! $useLegacyTextFallback && array_key_exists($field, $raw)) {
                    return (string) ($raw[$field] ?? '');
                }

                return (string) $defaults[$key][$field];
            };

            $result[$key] = [
                'paper_width' => $paper,
                'logo_size' => $logoSize,
                'store_display_name' => $resolveText('store_display_name'),
                'header_text' => $resolveText('header_text'),
                'footer_text' => $resolveText('footer_text'),
                'invoice_footer_notes' => $resolveText('invoice_footer_notes'),
                'show_logo' => array_key_exists('show_logo', $raw)
                    ? (bool) $raw['show_logo']
                    : $defaults[$key]['show_logo'],
                'show_customer' => array_key_exists('show_customer', $raw)
                    ? (bool) $raw['show_customer']
                    : $defaults[$key]['show_customer'],
                'show_cashier' => array_key_exists('show_cashier', $raw)
                    ? (bool) $raw['show_cashier']
                    : $defaults[$key]['show_cashier'],
                'show_tax_details' => array_key_exists('show_tax_details', $raw)
                    ? (bool) $raw['show_tax_details']
                    : $defaults[$key]['show_tax_details'],
            ];
        }

        $result['barcode'] = self::normalizeBarcodeSettings(
            is_array($input['barcode'] ?? null) ? $input['barcode'] : null
        );

        return $result;
    }

    public function legacyDefaultsArray(): array
    {
        return [
            'store_display_name' => $this->store_display_name ?? '',
            'header_text' => $this->header_text ?? '',
            'footer_text' => $this->footer_text ?? '',
            'invoice_footer_notes' => $this->invoice_footer_notes ?? '',
            'show_logo' => $this->show_logo ?? true,
            'show_customer' => $this->show_customer ?? true,
            'show_cashier' => $this->show_cashier ?? true,
            'show_tax_details' => $this->show_tax_details ?? true,
        ];
    }

    public function getCategoryConfig(string $category): array
    {
        $normalized = self::normalizeCategorySettings(
            is_array($this->category_settings) ? $this->category_settings : null,
            $this->paper_width ?: '80mm',
            $this->legacyDefaultsArray()
        );

        return $normalized[$category] ?? $normalized['struk'];
    }

    public function getBarcodeConfig(): array
    {
        return self::normalizeBarcodeSettings(
            is_array($this->category_settings['barcode'] ?? null) ? $this->category_settings['barcode'] : null
        );
    }

    public function getPaperWidthFor(string $category): string
    {
        return (string) ($this->getCategoryConfig($category)['paper_width'] ?? ($this->paper_width ?: '80mm'));
    }

    public function getLogoSizeFor(string $category): int
    {
        return (int) ($this->getCategoryConfig($category)['logo_size'] ?? 44);
    }

    /**
     * Relasi ke Branch
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
