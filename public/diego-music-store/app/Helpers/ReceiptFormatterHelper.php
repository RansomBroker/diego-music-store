<?php

namespace App\Helpers;

use App\Models\Branch;
use App\Models\ReceiptSetting;
use App\Models\Sale;
use Illuminate\Support\Facades\Storage;

class ReceiptFormatterHelper
{
    /**
     * Resolve absolute filesystem path to a cached whitespace-trimmed logo PNG.
     * Falls back safely to the original file path if trimming is unavailable or unnecessary.
     */
    public static function resolveTrimmedLogoPath(?string $logoPath): ?string
    {
        $relative = self::resolveTrimmedLogoRelativePath($logoPath);
        if ($relative === null) {
            return null;
        }

        return storage_path('app/public/' . $relative);
    }

    /**
     * Resolve public URL to a cached whitespace-trimmed logo PNG.
     * Falls back safely to the original logo URL if trimming is unavailable or unnecessary.
     */
    public static function resolveTrimmedLogoUrl(?string $logoPath): ?string
    {
        $relative = self::resolveTrimmedLogoRelativePath($logoPath);
        if ($relative === null) {
            return null;
        }

        return Storage::url($relative);
    }

    /**
     * Resolve branch logo as a base64 Data URI for CORS-free client-side ESC/POS rasterization.
     */
    public static function resolveLogoDataUri(?string $logoPath): ?string
    {
        $fullPath = self::resolveTrimmedLogoPath($logoPath);
        if (! $fullPath || ! is_file($fullPath)) {
            return null;
        }

        $size = @filesize($fullPath);
        if ($size === false || $size <= 0 || $size > 512 * 1024) {
            return null;
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $mime = null;
        $info = @getimagesize($fullPath);
        if (is_array($info) && ! empty($info['mime'])) {
            $mime = (string) $info['mime'];
        } else {
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                default => null,
            };
        }

        if (! $mime || ! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    private static function resolveTrimmedLogoRelativePath(?string $logoPath): ?string
    {
        $cleanPath = ltrim(trim((string) $logoPath), '/');
        if ($cleanPath === '') {
            return null;
        }

        $sourceFull = storage_path('app/public/' . $cleanPath);
        if (! is_file($sourceFull)) {
            return $cleanPath;
        }

        $cacheRel = 'branch-logos/trimmed/' . md5($cleanPath . '|' . @filemtime($sourceFull) . '|' . @filesize($sourceFull)) . '.png';
        $cacheFull = storage_path('app/public/' . $cacheRel);
        if (is_file($cacheFull)) {
            return $cacheRel;
        }

        $cacheDir = dirname($cacheFull);
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $trimmed = false;
        if (extension_loaded('imagick')) {
            $trimmed = self::trimLogoWithImagick($sourceFull, $cacheFull);
        }
        if (! $trimmed && extension_loaded('gd')) {
            $trimmed = self::trimLogoWithGd($sourceFull, $cacheFull);
        }

        return ($trimmed && is_file($cacheFull)) ? $cacheRel : $cleanPath;
    }

    private static function trimLogoWithImagick(string $sourceFull, string $targetFull, int $padding = 2): bool
    {
        try {
            $image = new \Imagick($sourceFull);
            $origW = $image->getImageWidth();
            $origH = $image->getImageHeight();
            $image->trimImage(0.05 * \Imagick::getQuantum());
            $image->setImagePage(0, 0, 0, 0);
            $newW = $image->getImageWidth();
            $newH = $image->getImageHeight();

            if ($newW <= 0 || $newH <= 0 || ($newW >= $origW - 2 && $newH >= $origH - 2)) {
                $image->clear();
                $image->destroy();

                return false;
            }

            if ($padding > 0) {
                $image->borderImage(new \ImagickPixel('transparent'), $padding, $padding);
                $image->setImagePage(0, 0, 0, 0);
            }

            $image->setImageFormat('png');
            $written = $image->writeImage($targetFull);
            $image->clear();
            $image->destroy();

            return $written && is_file($targetFull);
        } catch (\Throwable) {
            return false;
        }
    }

    private static function trimLogoWithGd(string $sourceFull, string $targetFull, int $padding = 2): bool
    {
        $raw = @file_get_contents($sourceFull);
        if ($raw === false || $raw === '') {
            return false;
        }

        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            return false;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);

            return false;
        }

        $step = ($w > 600 || $h > 600) ? 2 : 1;
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $rgba = imagecolorat($src, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                if ($alpha < 120 && ($r < 245 || $g < 245 || $b < 245)) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        if ($maxX < 0 || $maxY < 0) {
            imagedestroy($src);

            return false;
        }

        if ($step > 1) {
            $minX = max(0, $minX - $step);
            $minY = max(0, $minY - $step);
            $maxX = min($w - 1, $maxX + $step);
            $maxY = min($h - 1, $maxY + $step);
        }

        $cropX = max(0, $minX - $padding);
        $cropY = max(0, $minY - $padding);
        $cropRight = min($w - 1, $maxX + $padding);
        $cropBottom = min($h - 1, $maxY + $padding);
        $cropW = $cropRight - $cropX + 1;
        $cropH = $cropBottom - $cropY + 1;

        if ($cropW <= 0 || $cropH <= 0 || ($cropW >= $w - 2 && $cropH >= $h - 2)) {
            imagedestroy($src);

            return false;
        }

        $dst = imagecreatetruecolor($cropW, $cropH);
        if ($dst === false) {
            imagedestroy($src);

            return false;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $cropW, $cropH, $transparent);
        imagecopy($dst, $src, 0, 0, $cropX, $cropY, $cropW, $cropH);

        $saved = @imagepng($dst, $targetFull, 6);
        imagedestroy($dst);
        imagedestroy($src);

        return $saved && is_file($targetFull);
    }
    /**
     * Resolve single store display name for document headers.
     * Returns null when logo is visible and store_display_name is explicitly cleared in ReceiptSetting.
     */
    public static function resolveStoreDisplayName(
        ?ReceiptSetting $setting,
        array $categoryConfig,
        ?Branch $branch,
        bool $hasVisibleLogo = false
    ): ?string {
        $configured = trim((string) ($categoryConfig['store_display_name'] ?? ''));
        if ($configured !== '') {
            return $configured;
        }

        if ($setting !== null && $hasVisibleLogo) {
            return null;
        }

        return trim((string) ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store')));
    }

    /**
     * Format struk penjualan ke plain-text thermal (ESC/POS friendly)
     * dengan lebar kolom presisi (32 char untuk 58mm, 48 char untuk 80mm/default).
     */
    public static function formatThermalText(Sale $sale, ?ReceiptSetting $setting = null, bool $hasVisibleLogo = false): string
    {
        $setting ??= ReceiptSetting::where('branch_id', $sale->branch_id)->first();
        $strukCfg = $setting
            ? $setting->getCategoryConfig('struk')
            : ReceiptSetting::defaultCategorySettings($setting?->paper_width ?: '80mm')['struk'];
        $paperWidth = (string) ($strukCfg['paper_width'] ?? $setting?->paper_width ?? '80mm');
        $width = self::resolveLineWidth($paperWidth);
        $showCashier = (bool) ($strukCfg['show_cashier'] ?? ($setting?->show_cashier ?? true));
        $showCustomer = (bool) ($strukCfg['show_customer'] ?? ($setting?->show_customer ?? true));
        $showTax = (bool) ($strukCfg['show_tax_details'] ?? ($setting?->show_tax_details ?? true));

        $lines = [];
        $doubleDivider = str_repeat('=', $width);
        $singleDivider = str_repeat('-', $width);

        $storeName = strtoupper((string) self::resolveStoreDisplayName($setting, $strukCfg, $sale->branch, $hasVisibleLogo));
        if ($storeName !== '') {
            foreach (self::wrapCenter($storeName, $width) as $line) {
                $lines[] = $line;
            }
        }

        $headerNote = $sale->resolveReceiptHeader($setting);
        if (! empty($headerNote)) {
            foreach (self::wrapCenter($headerNote, $width) as $line) {
                $lines[] = $line;
            }
        }

        if (! empty($sale->branch?->address)) {
            foreach (self::wrapCenterAddress((string) $sale->branch->address, $width) as $line) {
                $lines[] = $line;
            }
        }

        if (! empty($sale->branch?->phone)) {
            foreach (self::wrapCenter('Telp: ' . $sale->branch->phone, $width) as $line) {
                $lines[] = $line;
            }
        }

        $lines[] = $singleDivider;
        $lines[] = self::leftRight('No. Faktur:', (string) $sale->invoice_number, $width);
        $lines[] = self::leftRight('Tanggal:', ($sale->created_at ?? now())->format('d/m/Y H:i'), $width);

        if ($showCashier) {
            $lines[] = self::leftRight('Kasir:', (string) ($sale->receipt_cashier_name ?: '-'), $width);
        }

        if ($showCustomer && $sale->customer && filled($sale->customer->name)) {
            $lines[] = self::leftRight('Pelanggan:', (string) $sale->customer->name, $width);
        }

        $lines[] = $singleDivider;

        $totalQty = 0;
        $totalItemDiscount = 0;
        foreach ($sale->items as $item) {
            $totalQty += (int) $item->quantity;
            $totalItemDiscount += (int) $item->discount_amount;
            $productName = $item->variant?->product?->name ?? 'Produk';
            $variantName = $item->variant?->name ? ' (' . $item->variant->name . ')' : '';
            $itemTitle = "{$productName}{$variantName}";

            foreach (self::wrapLeft($itemTitle, $width) as $wrappedLine) {
                $lines[] = $wrappedLine;
            }

            $qtyPrice = (int) $item->quantity . ' x ' . number_format((int) $item->unit_price, 0, ',', '.');
            $lineTotal = 'Rp ' . number_format((int) $item->total_price, 0, ',', '.');
            $lines[] = self::leftRight($qtyPrice, $lineTotal, $width);

            if ((int) $item->discount_amount > 0) {
                $lines[] = self::leftRight('(Diskon Item)', '-Rp ' . number_format((int) $item->discount_amount, 0, ',', '.'), $width);
            }

            $itemNotes = trim((string) ($item->notes ?? ''));
            if ($itemNotes !== '') {
                foreach (self::wrapLeft('Catatan: ' . $itemNotes, $width) as $noteLine) {
                    $lines[] = $noteLine;
                }
            }
        }

        $lines[] = $singleDivider;
        $hasGlobalDiscount = (int) $sale->discount_amount > 0;
        $hasPointDiscount = (int) ($sale->loyalty_discount_amount ?? 0) > 0;
        $hasDisplayedTax = $showTax && (int) $sale->tax_amount > 0;
        $lines[] = self::leftRight('Subtotal:', 'Rp ' . number_format((int) $sale->subtotal, 0, ',', '.'), $width);

        if ($hasGlobalDiscount) {
            $lines[] = self::leftRight('Diskon:', '-Rp ' . number_format((int) $sale->discount_amount, 0, ',', '.'), $width);
        }

        if ($hasPointDiscount) {
            $lines[] = self::leftRight(
                'Potongan Poin (' . number_format((int) $sale->loyalty_points_redeemed, 0, ',', '.') . '):',
                '-Rp ' . number_format((int) $sale->loyalty_discount_amount, 0, ',', '.'),
                $width
            );
        }

        if ($hasDisplayedTax) {
            $lines[] = self::leftRight('PPN (11%):', 'Rp ' . number_format((int) $sale->tax_amount, 0, ',', '.'), $width);
        }

        if ((int) ($sale->rounding_amount ?? 0) !== 0) {
            $lines[] = self::leftRight('Pembulatan:', CashRoundingHelper::formatSigned((int) $sale->rounding_amount), $width);
        }

        $lines[] = self::leftRight('TOTAL:', 'Rp ' . number_format((int) $sale->grand_total, 0, ',', '.'), $width);
        $lines[] = self::leftRight('Total Qty:', $totalQty . ' Item', $width);
        $lines[] = $singleDivider;

        $paymentMethodLabel = collect($sale->getReceiptPaymentLines())
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($paymentMethodLabel === '') {
            $paymentMethodLabel = trim((string) ($sale->payment_method_display ?: 'Cash'));
        }
        $lines[] = self::leftRight('Pembayaran:', $paymentMethodLabel, $width);

        if ($sale->usesCashPayment()) {
            $paidAmount = (int) ($sale->paid_amount ?? 0);
            if ($paidAmount > 0) {
                $lines[] = self::leftRight('Dibayar:', 'Rp ' . number_format($paidAmount, 0, ',', '.'), $width);
            }
            $changeAmount = max(0, (int) ($sale->change_amount ?? 0));
            $lines[] = self::leftRight('Kembalian:', 'Rp ' . number_format($changeAmount, 0, ',', '.'), $width);
        }

        $totalSavings = $totalItemDiscount + (int) $sale->discount_amount + (int) ($sale->loyalty_discount_amount ?? 0);
        if ($totalSavings > 0) {
            $lines[] = self::leftRight('Anda Hemat:', 'Rp ' . number_format($totalSavings, 0, ',', '.'), $width);
        }

        if (! empty($sale->receipt_sales_rep_name)) {
            $lines[] = self::leftRight('Sales:', (string) $sale->receipt_sales_rep_name, $width);
        }

        $loyaltyEarned = (int) ($sale->loyalty_points_earned ?? 0);
        $loyaltyRedeemed = (int) ($sale->loyalty_points_redeemed ?? 0);
        $hasLoyaltyInfo = $loyaltyEarned > 0 || $loyaltyRedeemed > 0 || $sale->loyalty_points_balance_after !== null;
        if ($hasLoyaltyInfo) {
            $loyaltyBalanceAfter = $sale->loyalty_points_balance_after !== null
                ? (int) $sale->loyalty_points_balance_after
                : ($sale->customer?->loyaltyPointsForBranch((int) $sale->branch_id) ?? 0);
            $lines[] = $singleDivider;
            if ($loyaltyRedeemed > 0) {
                $lines[] = self::leftRight('Poin Ditukar:', '-' . number_format($loyaltyRedeemed, 0, ',', '.') . ' Poin', $width);
            }
            if ($loyaltyEarned > 0) {
                $lines[] = self::leftRight('Poin Didapat:', '+' . number_format($loyaltyEarned, 0, ',', '.') . ' Poin', $width);
            }
            $lines[] = self::leftRight('Total Poin:', number_format($loyaltyBalanceAfter, 0, ',', '.') . ' Poin', $width);
        }

        $isPendingPiutang = $sale->status === 'pending'
            || (str_contains(strtolower((string) $sale->payment_method), 'piutang') && ! str_contains(strtolower((string) $sale->payment_method), 'lunas'));
        if ($isPendingPiutang) {
            $lines[] = self::leftRight('Status:', 'BELUM LUNAS (PIUTANG)', $width);
        }

        $lines[] = $singleDivider;

        $footerNote = $sale->resolveReceiptFooter($setting) ?: 'Terima Kasih atas Kunjungan Anda';
        foreach (self::wrapCenter($footerNote, $width) as $line) {
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * Build structured receipt payload matching resources/views/pos/receipt.blade.php
     * for 1:1 203 DPI ESC/POS raster rendering by Direct Print Agent.
     *
     * @return array<string, mixed>
     */
    public static function buildStructuredReceiptData(Sale $sale, ?ReceiptSetting $setting = null, bool $hasVisibleLogo = false): array
    {
        $setting ??= ReceiptSetting::where('branch_id', $sale->branch_id)->first();
        $strukCfg = $setting
            ? $setting->getCategoryConfig('struk')
            : ReceiptSetting::defaultCategorySettings($setting?->paper_width ?: '80mm')['struk'];
        $showCashier = (bool) ($strukCfg['show_cashier'] ?? ($setting?->show_cashier ?? true));
        $showCustomer = (bool) ($strukCfg['show_customer'] ?? ($setting?->show_customer ?? true));
        $showTax = (bool) ($strukCfg['show_tax_details'] ?? ($setting?->show_tax_details ?? true));

        $headerNote = $setting
            ? (filled($strukCfg['header_text'] ?? null) ? trim((string) $strukCfg['header_text']) : null)
            : (filled($sale->resolveReceiptHeader(null)) ? trim((string) $sale->resolveReceiptHeader(null)) : null);
        $footerNote = ($setting
            ? (filled($strukCfg['footer_text'] ?? null) ? trim((string) $strukCfg['footer_text']) : null)
            : (filled($sale->resolveReceiptFooter(null)) ? trim((string) $sale->resolveReceiptFooter(null)) : null))
            ?: 'Terima Kasih atas Kunjungan Anda.';

        $totalQty = 0;
        $totalItemDiscount = 0;
        $items = [];
        foreach ($sale->items as $item) {
            $qty = (int) $item->quantity;
            $itemDiscount = (int) $item->discount_amount;
            $totalQty += $qty;
            $totalItemDiscount += $itemDiscount;

            $productName = trim((string) ($item->variant?->product?->name ?? 'Produk'));
            $variantName = trim((string) ($item->variant?->name ?? ''));
            $title = $variantName !== '' ? "{$productName} ({$variantName})" : $productName;

            $items[] = [
                'title' => $title,
                'qty_price_text' => $qty . ' x ' . number_format((int) $item->unit_price, 0, ',', '.'),
                'total_text' => 'Rp ' . number_format((int) $item->total_price, 0, ',', '.'),
                'discount_text' => $itemDiscount > 0 ? '-Rp ' . number_format($itemDiscount, 0, ',', '.') : null,
                'notes' => filled(trim((string) ($item->notes ?? ''))) ? trim((string) $item->notes) : null,
            ];
        }

        $paymentMethodLabel = collect($sale->getReceiptPaymentLines())
            ->pluck('name')
            ->filter()
            ->unique()
            ->implode(', ');
        if ($paymentMethodLabel === '') {
            $paymentMethodLabel = trim((string) ($sale->payment_method_display ?: 'Cash'));
        }

        $usesCash = $sale->usesCashPayment();
        $paidAmount = (int) ($sale->paid_amount ?? 0);
        $changeAmount = max(0, (int) ($sale->change_amount ?? 0));
        $totalSavings = $totalItemDiscount + (int) $sale->discount_amount + (int) ($sale->loyalty_discount_amount ?? 0);

        $loyaltyEarned = (int) ($sale->loyalty_points_earned ?? 0);
        $loyaltyRedeemed = (int) ($sale->loyalty_points_redeemed ?? 0);
        $hasLoyaltyInfo = $loyaltyEarned > 0 || $loyaltyRedeemed > 0 || $sale->loyalty_points_balance_after !== null;
        $loyaltyData = null;
        if ($hasLoyaltyInfo) {
            $loyaltyBalanceAfter = $sale->loyalty_points_balance_after !== null
                ? (int) $sale->loyalty_points_balance_after
                : ($sale->customer?->loyaltyPointsForBranch((int) $sale->branch_id) ?? 0);

            $loyaltyData = [
                'redeemed_text' => $loyaltyRedeemed > 0 ? '-' . number_format($loyaltyRedeemed, 0, ',', '.') . ' Poin' : null,
                'earned_text' => $loyaltyEarned > 0 ? '+' . number_format($loyaltyEarned, 0, ',', '.') . ' Poin' : null,
                'total_text' => number_format($loyaltyBalanceAfter, 0, ',', '.') . ' Poin',
            ];
        }

        $isPendingPiutang = $sale->status === 'pending'
            || (str_contains(strtolower((string) $sale->payment_method), 'piutang') && ! str_contains(strtolower((string) $sale->payment_method), 'lunas'));

        return [
            'store_name' => (string) (self::resolveStoreDisplayName($setting, $strukCfg, $sale->branch, $hasVisibleLogo) ?? ''),
            'header_note' => $headerNote,
            'address' => filled($sale->branch?->address) ? trim((string) $sale->branch->address) : null,
            'phone' => filled($sale->branch?->phone) ? trim((string) $sale->branch->phone) : null,
            'invoice_number' => (string) $sale->invoice_number,
            'date_text' => ($sale->created_at ?? now())->format('d/m/Y H:i'),
            'cashier_name' => $showCashier ? (string) ($sale->receipt_cashier_name ?: '-') : null,
            'customer_name' => ($showCustomer && $sale->customer && filled($sale->customer->name)) ? trim((string) $sale->customer->name) : null,
            'items' => $items,
            'subtotal_text' => 'Rp ' . number_format((int) $sale->subtotal, 0, ',', '.'),
            'discount_text' => (int) $sale->discount_amount > 0 ? '-Rp ' . number_format((int) $sale->discount_amount, 0, ',', '.') : null,
            'point_discount_label' => (int) ($sale->loyalty_discount_amount ?? 0) > 0
                ? 'Potongan Poin (' . number_format((int) $sale->loyalty_points_redeemed, 0, ',', '.') . '):'
                : null,
            'point_discount_text' => (int) ($sale->loyalty_discount_amount ?? 0) > 0
                ? '-Rp ' . number_format((int) $sale->loyalty_discount_amount, 0, ',', '.')
                : null,
            'tax_text' => ($showTax && (int) $sale->tax_amount > 0) ? 'Rp ' . number_format((int) $sale->tax_amount, 0, ',', '.') : null,
            'rounding_text' => (int) ($sale->rounding_amount ?? 0) !== 0
                ? CashRoundingHelper::formatSigned((int) $sale->rounding_amount)
                : null,
            'total_text' => 'Rp ' . number_format((int) $sale->grand_total, 0, ',', '.'),
            'total_qty_text' => $totalQty . ' Item',
            'payment_method_label' => $paymentMethodLabel,
            'uses_cash' => $usesCash,
            'paid_text' => ($usesCash && $paidAmount > 0) ? 'Rp ' . number_format($paidAmount, 0, ',', '.') : null,
            'change_text' => $usesCash ? 'Rp ' . number_format($changeAmount, 0, ',', '.') : null,
            'savings_text' => $totalSavings > 0 ? 'Rp ' . number_format($totalSavings, 0, ',', '.') : null,
            'sales_rep_name' => filled($sale->receipt_sales_rep_name) ? trim((string) $sale->receipt_sales_rep_name) : null,
            'loyalty' => $loyaltyData,
            'is_pending_piutang' => $isPendingPiutang,
            'footer_note' => $footerNote,
        ];
    }

    /**
     * Format contoh Struk uji coba mengikuti pengaturan Desain & Format kategori 'struk'.
     */
    public static function formatTestReceiptText(?Branch $branch, array $strukCfg): string
    {
        $paperWidth = (string) ($strukCfg['paper_width'] ?? '80mm');
        $width = self::resolveLineWidth($paperWidth);
        $doubleDivider = str_repeat('=', $width);
        $singleDivider = str_repeat('-', $width);

        $storeName = strtoupper(trim((string) (
            filled($strukCfg['store_display_name'] ?? null)
                ? $strukCfg['store_display_name']
                : ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'))
        )));

        $lines = [];
        foreach (self::wrapCenter($storeName, $width) as $line) {
            $lines[] = $line;
        }

        $headerNote = trim((string) ($strukCfg['header_text'] ?? ''));
        if ($headerNote !== '') {
            foreach (self::wrapCenter($headerNote, $width) as $line) {
                $lines[] = $line;
            }
        }

        if (! empty($branch?->address)) {
            foreach (self::wrapCenterAddress((string) $branch->address, $width) as $line) {
                $lines[] = $line;
            }
        }
        if (! empty($branch?->phone)) {
            foreach (self::wrapCenter('Telp: ' . $branch->phone, $width) as $line) {
                $lines[] = $line;
            }
        }

        $lines[] = $doubleDivider;
        foreach (self::wrapCenter('*** UJI COBA CETAK STRUK ***', $width) as $line) {
            $lines[] = $line;
        }
        $lines[] = $singleDivider;
        $lines[] = self::leftRight('No. Faktur:', 'INV-TEST-0001', $width);
        $lines[] = self::leftRight('Tanggal:', now()->format('d/m/Y H:i'), $width);

        if ((bool) ($strukCfg['show_cashier'] ?? true)) {
            $lines[] = self::leftRight('Kasir:', 'Kasir Uji Coba', $width);
        }
        if ((bool) ($strukCfg['show_customer'] ?? true)) {
            $lines[] = self::leftRight('Pelanggan:', 'Umum / Walk-in', $width);
        }

        $subtotal = 1750000;
        $showTax = (bool) ($strukCfg['show_tax_details'] ?? true);
        $tax = $showTax ? (int) round($subtotal * 0.11) : 0;
        $grandTotal = $subtotal + $tax;

        $lines[] = $singleDivider;
        $lines[] = 'Rincian Belanja:';
        $lines[] = 'Gitar Yamaha F310';
        $lines[] = self::leftRight('1 x 1.750.000', 'Rp ' . number_format($subtotal, 0, ',', '.'), $width);

        $lines[] = $singleDivider;
        $lines[] = self::leftRight('Subtotal:', 'Rp ' . number_format($subtotal, 0, ',', '.'), $width);
        if ($showTax) {
            $lines[] = self::leftRight('PPN (11%):', 'Rp ' . number_format($tax, 0, ',', '.'), $width);
        }

        $lines[] = $doubleDivider;
        $lines[] = self::leftRight('TOTAL:', 'Rp ' . number_format($grandTotal, 0, ',', '.'), $width);
        $lines[] = $singleDivider;
        $lines[] = self::leftRight('Pembayaran:', 'Cash', $width);
        $lines[] = self::leftRight('Format Kertas:', $paperWidth, $width);
        $lines[] = $singleDivider;

        $footerNote = trim((string) ($strukCfg['footer_text'] ?? ''));
        if ($footerNote === '') {
            $footerNote = 'Terima Kasih atas Kunjungan Anda.';
        }
        foreach (self::wrapCenter($footerNote, $width) as $line) {
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * Format contoh Kwitansi / Invoice uji coba mengikuti pengaturan Desain & Format kategori 'invoice'.
     */
    public static function formatTestInvoiceText(?Branch $branch, array $invoiceCfg): string
    {
        $paperWidth = (string) ($invoiceCfg['paper_width'] ?? 'A5');
        $width = self::resolveLineWidth($paperWidth);
        $doubleDivider = str_repeat('=', $width);
        $singleDivider = str_repeat('-', $width);

        $storeName = strtoupper(trim((string) (
            filled($invoiceCfg['store_display_name'] ?? null)
                ? $invoiceCfg['store_display_name']
                : ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'))
        )));

        $lines = [];
        $lines[] = $doubleDivider;
        foreach (self::wrapCenter($storeName, $width) as $line) {
            $lines[] = $line;
        }

        $headerNote = trim((string) ($invoiceCfg['header_text'] ?? ''));
        if ($headerNote !== '') {
            foreach (self::wrapCenter($headerNote, $width) as $line) {
                $lines[] = $line;
            }
        }

        if (! empty($branch?->address)) {
            foreach (self::wrapCenter($branch->address, $width) as $line) {
                $lines[] = $line;
            }
        }
        if (! empty($branch?->phone)) {
            foreach (self::wrapCenter('Telp: ' . $branch->phone, $width) as $line) {
                $lines[] = $line;
            }
        }

        $lines[] = $doubleDivider;
        foreach (self::wrapCenter('KWITANSI / INVOICE (UJI COBA)', $width) as $line) {
            $lines[] = $line;
        }
        $lines[] = $singleDivider;
        $lines[] = self::leftRight('No. Invoice', 'INV-TEST-0001', $width);
        $lines[] = self::leftRight('Tanggal', now()->format('d/m/Y H:i'), $width);
        $lines[] = self::leftRight('Format Kertas', $paperWidth, $width);

        if ((bool) ($invoiceCfg['show_cashier'] ?? true)) {
            $lines[] = self::leftRight('Kasir / Admin', 'Admin Uji Coba', $width);
        }
        if ((bool) ($invoiceCfg['show_customer'] ?? true)) {
            $lines[] = self::leftRight('Pelanggan', 'Pelanggan Uji Coba', $width);
        }

        $subtotal = 1750000;
        $showTax = (bool) ($invoiceCfg['show_tax_details'] ?? true);
        $tax = $showTax ? (int) round($subtotal * 0.11) : 0;
        $grandTotal = $subtotal + $tax;

        $lines[] = $singleDivider;
        $lines[] = self::leftRight('Produk / Item', 'Total', $width);
        $lines[] = $singleDivider;
        $lines[] = self::leftRight('Gitar Yamaha F310 (1 x Rp 1.750.000)', 'Rp ' . number_format($subtotal, 0, ',', '.'), $width);

        $lines[] = $singleDivider;
        $lines[] = self::leftRight('Subtotal', 'Rp ' . number_format($subtotal, 0, ',', '.'), $width);
        if ($showTax) {
            $lines[] = self::leftRight('PPN (11%)', 'Rp ' . number_format($tax, 0, ',', '.'), $width);
        }

        $lines[] = $doubleDivider;
        $lines[] = self::leftRight('TOTAL INVOICE', 'Rp ' . number_format($grandTotal, 0, ',', '.'), $width);
        $lines[] = $doubleDivider;

        $invoiceFooterNotes = trim((string) ($invoiceCfg['invoice_footer_notes'] ?? ''));
        if ($invoiceFooterNotes !== '') {
            $lines[] = 'Catatan Pembayaran / Rekening:';
            foreach (self::wrapLeft($invoiceFooterNotes, $width) as $noteLine) {
                $lines[] = $noteLine;
            }
            $lines[] = $singleDivider;
        }

        $footerNote = trim((string) ($invoiceCfg['footer_text'] ?? ''));
        if ($footerNote === '') {
            $footerNote = 'Terima Kasih atas Kepercayaan Anda.';
        }
        foreach (self::wrapCenter($footerNote, $width) as $line) {
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * Format perintah TSPL label barcode uji coba (mendukung multi-kolom horizontal 1 baris)
     * mengikuti pengaturan Desain & Format kategori 'barcode'.
     * Digunakan sebagai fallback native TSPL bila rasterizer grafik 203 DPI tidak tersedia.
     */
    public static function formatTestBarcodeTspl(?Branch $branch, array $barcodeCfg): string
    {
        $cfg = ReceiptSetting::normalizeBarcodeSettings($barcodeCfg);
        $labelWidth = max(10, (int) $cfg['label_width']);
        $labelHeight = max(10, (int) $cfg['label_height']);
        $columns = max(1, (int) $cfg['columns']);
        $gapX = max(0, (int) $cfg['gap_x']);
        $gapY = max(0, (int) $cfg['gap_y']);

        $totalWidthMm = ($columns * $labelWidth) + (max(0, $columns - 1) * $gapX);
        $dotsPerMm = 8; // Standar 203 DPI
        $colWidthDots = $labelWidth * $dotsPerMm;
        $colHeightDots = $labelHeight * $dotsPerMm;
        $isCompact = ($labelHeight <= 20 || $labelWidth <= 36);
        $font = $isCompact ? '1' : '2';
        $charWidth = $isCompact ? 9 : 13;
        $glyphH = $isCompact ? 12 : 20;
        $lineH = $isCompact ? 13 : 21;
        $barGap = $isCompact ? 3 : 5;
        $dividerH = $isCompact ? 4 : 6;
        $padX = 6;
        $padBarX = 4;
        $maxChars = max(8, (int) floor(($colWidthDots - ($padX * 2)) / $charWidth));

        $fitText = static function (string $text) use ($maxChars): string {
            $clean = trim(str_replace('"', "'", $text));
            if (mb_strlen($clean) <= $maxChars) {
                return $clean;
            }

            return rtrim(mb_substr($clean, 0, max(1, $maxChars - 2))) . '..';
        };

        $showStore = (bool) ($cfg['show_store'] ?? true);
        $showName = (bool) ($cfg['show_name'] ?? true);
        $showCode = (bool) ($cfg['show_code'] ?? true);
        $showSku = (bool) ($cfg['show_sku'] ?? true);
        $showPrice = (bool) ($cfg['show_price'] ?? true);

        $storeName = trim((string) ($branch?->store_name ?: ($branch?->name ?: 'Diego Music Store')));
        $safeStore = $fitText($storeName);
        $safeProduct = $fitText('Gitar Yamaha F310');
        $code = '8991234567890';
        $skuText = $fitText('DMS-P-0001');
        $priceText = $fitText('Rp 1.750.000');

        // Gunakan worst-case Code 128B modules agar printer firmware 128B pun tidak pernah kepotong.
        $code128BModules = (11 * strlen($code)) + 35;
        $minQzForWide = 24;
        $narrowBar = (($code128BModules * 2) <= ($colWidthDots - ($minQzForWide * 2))) ? 2 : 1;
        $barW = min($colWidthDots - ($padBarX * 2), $code128BModules * $narrowBar);

        $nonBarH = ($showStore ? $lineH : 0)
            + ($showName ? $lineH : 0)
            + (($showCode || $showSku || $showPrice) ? $barGap : 0)
            + ($showCode ? $lineH : 0)
            + ($showSku ? $lineH : 0)
            + ($showPrice ? ($dividerH + $glyphH) : 0);
        $availableBarH = max(20, $colHeightDots - $nonBarH - 6);
        $barH = max(20, min((int) $cfg['barcode_height'], $availableBarH));

        $totalContentH = $nonBarH + $barH;
        $startY = max(2, (int) floor(($colHeightDots - $totalContentH) / 2));

        $offsetXDots = (int) round(((float) ($cfg['offset_x'] ?? 0)) * $dotsPerMm);
        $offsetYDots = (int) round(((float) ($cfg['offset_y'] ?? 0)) * $dotsPerMm);
        $shiftY = max(0, $startY + $offsetYDots);
        $centerTextX = static fn (int $originX, string $text): int => max(
            0,
            $originX + max($padX, (int) floor(($colWidthDots - (mb_strlen($text) * $charWidth)) / 2)) + $offsetXDots
        );
        $centerBarX = static fn (int $originX): int => max(
            0,
            $originX + max($padBarX, (int) floor(($colWidthDots - $barW) / 2)) + $offsetXDots
        );

        $lines = [
            "SIZE {$totalWidthMm} mm, {$labelHeight} mm",
            "GAP {$gapY} mm, 0 mm",
            'REFERENCE 0,0',
            'DIRECTION 1',
            'CLS',
        ];

        $dividerW = (int) round($colWidthDots * 0.84);

        for ($col = 0; $col < $columns; $col++) {
            $colOriginX = $col * ($labelWidth + $gapX) * $dotsPerMm;
            $y = $shiftY;

            if ($showStore) {
                $tx = $centerTextX($colOriginX, $safeStore);
                $lines[] = "TEXT {$tx},{$y},\"{$font}\",0,1,1,\"{$safeStore}\"";
                $y += $lineH;
            }
            if ($showName) {
                $tx = $centerTextX($colOriginX, $safeProduct);
                $lines[] = "TEXT {$tx},{$y},\"{$font}\",0,1,1,\"{$safeProduct}\"";
                $y += $lineH;
            }

            $bx = $centerBarX($colOriginX);
            $lines[] = "BARCODE {$bx},{$y},\"128\",{$barH},0,0,{$narrowBar},{$narrowBar},\"{$code}\"";
            $y += $barH + $barGap;

            if ($showCode) {
                $tx = $centerTextX($colOriginX, $code);
                $lines[] = "TEXT {$tx},{$y},\"{$font}\",0,1,1,\"{$code}\"";
                $y += $lineH;
            }
            if ($showSku) {
                $tx = $centerTextX($colOriginX, $skuText);
                $lines[] = "TEXT {$tx},{$y},\"{$font}\",0,1,1,\"{$skuText}\"";
                $y += $lineH;
            }
            if ($showPrice) {
                $divX = max(0, $colOriginX + (int) floor(($colWidthDots - $dividerW) / 2) + $offsetXDots);
                $divY = $y + (int) floor($dividerH / 2);
                $lines[] = "BAR {$divX},{$divY},{$dividerW},1";
                $y += $dividerH;

                $tx = $centerTextX($colOriginX, $priceText);
                $lines[] = "TEXT {$tx},{$y},\"{$font}\",0,1,1,\"{$priceText}\"";
            }
        }

        $lines[] = 'PRINT 1,1';

        return implode("\n", $lines) . "\n";
    }

    public static function resolveLineWidth(string $paperWidth): int
    {
        return match ($paperWidth) {
            '58mm' => 32,
            '80mm' => 48,
            'A5' => 64,
            default => 72,
        };
    }

    /**
     * Wrap address into clean lines preferring comma boundaries so phrases like
     * "Kalimantan Barat" remain intact on their own line.
     *
     * @return array<int, string>
     */
    public static function formatAddressLines(string $address, int $width = 48): array
    {
        $result = [];
        $width = max(1, $width);

        foreach (preg_split("/\r\n|\n|\r/", $address) ?: [] as $paragraph) {
            $paragraph = trim(preg_replace('/\s+/', ' ', $paragraph) ?? $paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) <= $width) {
                $result[] = $paragraph;

                continue;
            }

            if (str_contains($paragraph, ',')) {
                $segments = preg_split('/(?<=,)\s+/', $paragraph) ?: [$paragraph];
                $current = '';

                foreach ($segments as $segment) {
                    $segment = trim($segment);
                    if ($segment === '') {
                        continue;
                    }

                    if ($current === '') {
                        if (mb_strlen($segment) <= $width) {
                            $current = $segment;
                        } else {
                            foreach (explode("\n", wordwrap($segment, $width, "\n", true)) as $wrapped) {
                                $trimmed = trim($wrapped);
                                if ($trimmed !== '') {
                                    $result[] = $trimmed;
                                }
                            }
                        }

                        continue;
                    }

                    $candidate = $current . ' ' . $segment;
                    if (mb_strlen($candidate) <= $width) {
                        $current = $candidate;
                    } else {
                        $result[] = $current;
                        if (mb_strlen($segment) <= $width) {
                            $current = $segment;
                        } else {
                            foreach (explode("\n", wordwrap($segment, $width, "\n", true)) as $wrapped) {
                                $trimmed = trim($wrapped);
                                if ($trimmed !== '') {
                                    $result[] = $trimmed;
                                }
                            }
                            $current = '';
                        }
                    }
                }

                if ($current !== '') {
                    $result[] = $current;
                }

                continue;
            }

            foreach (explode("\n", wordwrap($paragraph, $width, "\n", true)) as $wrapped) {
                $trimmed = trim($wrapped);
                if ($trimmed !== '') {
                    $result[] = $trimmed;
                }
            }
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private static function wrapCenterAddress(string $address, int $width): array
    {
        $result = [];
        foreach (self::formatAddressLines($address, $width) as $line) {
            $len = mb_strlen($line);
            if ($len >= $width) {
                $result[] = $line;
            } else {
                $padLeft = (int) floor(($width - $len) / 2);
                $result[] = str_repeat(' ', $padLeft) . $line;
            }
        }

        return $result;
    }

    private static function leftRight(string $left, string $right, int $width): string
    {
        $left = trim(preg_replace('/\s+/', ' ', $left) ?? $left);
        $right = trim(preg_replace('/\s+/', ' ', $right) ?? $right);

        $leftLen = mb_strlen($left);
        $rightLen = mb_strlen($right);

        if ($leftLen + $rightLen + 1 <= $width) {
            return $left . str_repeat(' ', $width - $leftLen - $rightLen) . $right;
        }

        $maxLeft = max(1, $width - $rightLen - 1);
        $truncatedLeft = mb_substr($left, 0, $maxLeft);
        $spaces = max(1, $width - mb_strlen($truncatedLeft) - $rightLen);

        return $truncatedLeft . str_repeat(' ', $spaces) . $right;
    }

    /**
     * @return array<int, string>
     */
    private static function wrapCenter(string $text, int $width): array
    {
        $result = [];
        foreach (preg_split("/\r\n|\n|\r/", $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            $wrapped = wordwrap($paragraph, $width, "\n", true);
            foreach (explode("\n", $wrapped) as $line) {
                $line = trim($line);
                $len = mb_strlen($line);
                if ($len >= $width) {
                    $result[] = $line;
                } else {
                    $padLeft = (int) floor(($width - $len) / 2);
                    $result[] = str_repeat(' ', $padLeft) . $line;
                }
            }
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private static function wrapLeft(string $text, int $width): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if ($clean === '') {
            return [];
        }

        return explode("\n", wordwrap($clean, $width, "\n", true));
    }
}

