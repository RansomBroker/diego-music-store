<?php

namespace App\Helpers;

class BarcodeHelper
{
    /**
     * Standard ISO/IEC 15417 Code 128 bar/space width patterns (indices 0..106).
     * 0..102: data/control symbols, 103: Start A, 104: Start B, 105: Start C, 106: Stop.
     *
     * @var array<int, string>
     */
    private const CODE128_PATTERNS = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213', // 0-9
        '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132', // 10-19
        '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211', // 20-29
        '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313', // 30-39
        '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331', // 40-49
        '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111', // 50-59
        '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214', // 60-69
        '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111', // 70-79
        '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141', // 80-89
        '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141', // 90-99
        '114131','311141','411131','211412','211214','211232','2331112',                            // 100-106
    ];

    /**
     * Expose the ISO/IEC 15417 Code 128 pattern table.
     *
     * @return array<int, string>
     */
    public static function getCode128Patterns(): array
    {
        return self::CODE128_PATTERNS;
    }

    /**
     * Encode text into ISO/IEC 15417 Code 128 (supports automatic Code C/B optimization).
     *
     * @return array{pattern: string, modules: int, values: array<int, int>}
     */
    public static function encodeCode128(string $text, bool $allowCodeC = true): array
    {
        if ($text === '') {
            $text = '000000';
        }

        $len = strlen($text);
        $clean = '';
        for ($i = 0; $i < $len; $i++) {
            $ord = ord($text[$i]);
            $clean .= ($ord >= 32 && $ord <= 126) ? $text[$i] : '?';
        }

        $countDigits = static function (string $str, int $pos): int {
            $total = strlen($str);
            $count = 0;
            while ($pos + $count < $total) {
                $ord = ord($str[$pos + $count]);
                if ($ord < 48 || $ord > 57) {
                    break;
                }
                $count++;
            }

            return $count;
        };

        $values = [];
        $inCodeC = false;
        $i = 0;

        if ($allowCodeC && $countDigits($clean, 0) >= 4) {
            $values[] = 105; // Start Code C
            $inCodeC = true;
        } else {
            $values[] = 104; // Start Code B
        }

        while ($i < $len) {
            if ($inCodeC) {
                if ($countDigits($clean, $i) >= 2) {
                    $values[] = (int) substr($clean, $i, 2);
                    $i += 2;
                } else {
                    $values[] = 100; // Switch to Code B
                    $inCodeC = false;
                }
            } else {
                $digitRun = $allowCodeC ? $countDigits($clean, $i) : 0;
                if ($digitRun >= 4 && ($i + $digitRun === $len || $digitRun >= 6)) {
                    $values[] = 99; // Switch to Code C
                    $inCodeC = true;
                } else {
                    $values[] = ord($clean[$i]) - 32;
                    $i++;
                }
            }
        }

        $checkSum = $values[0];
        $valCount = count($values);
        for ($j = 1; $j < $valCount; $j++) {
            $checkSum += $values[$j] * $j;
        }
        $checkValue = $checkSum % 103;
        $values[] = $checkValue;
        $values[] = 106; // Stop Code

        $pattern = '';
        foreach ($values as $val) {
            $pattern .= self::CODE128_PATTERNS[$val] ?? self::CODE128_PATTERNS[31];
        }

        $modules = 0;
        $pLen = strlen($pattern);
        for ($k = 0; $k < $pLen; $k++) {
            $modules += (int) $pattern[$k];
        }

        return [
            'pattern' => $pattern,
            'modules' => $modules,
            'values' => $values,
        ];
    }

    /**
     * Generate Code128 SVG string with balanced left/right quiet zones.
     */
    public static function generateCode128Svg(string $text, int $width = 200, int $height = 50, int $quietZoneModules = 10): string
    {
        $encoded = self::encodeCode128($text, true);
        $fullPattern = $encoded['pattern'];
        $quietZoneModules = max(0, $quietZoneModules);
        $totalModules = max(1, $encoded['modules'] + (2 * $quietZoneModules));

        $moduleWidth = $width / $totalModules;
        $x = $quietZoneModules * $moduleWidth;
        $rects = sprintf('<rect x="0" y="0" width="%d" height="%d" fill="#ffffff" />', $width, $height);

        $pLen = strlen($fullPattern);
        for ($i = 0; $i < $pLen; $i++) {
            $modLen = (int) $fullPattern[$i] * $moduleWidth;
            if ($i % 2 === 0) {
                $rects .= sprintf('<rect x="%.2f" y="0" width="%.2f" height="%d" fill="#000000" />', $x, $modLen, $height);
            }
            $x += $modLen;
        }

        return sprintf(
            '<svg viewBox="0 0 %d %d" width="100%%" height="100%%" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" shape-rendering="crispEdges">%s</svg>',
            $width,
            $height,
            $rects
        );
    }

    /**
     * Generate crisp 2-color Code128 PNG (base64 encoded) via GD with quiet zones for reliable DomPDF rendering.
     */
    public static function generateCode128PngBase64(string $text, int $scale = 3, int $height = 90, int $quietZoneModules = 10): string
    {
        $encoded = self::encodeCode128($text, true);
        $fullPattern = $encoded['pattern'];
        $scale = max(1, $scale);
        $height = max(10, $height);
        $quietZoneModules = max(0, $quietZoneModules);

        $totalModules = max(1, $encoded['modules'] + (2 * $quietZoneModules));
        $imgWidth = max(1, $totalModules * $scale);
        $img = imagecreate($imgWidth, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        $x = $quietZoneModules * $scale;
        $pLen = strlen($fullPattern);
        for ($i = 0; $i < $pLen; $i++) {
            $barWidth = (int) $fullPattern[$i] * $scale;
            if ($i % 2 === 0 && $barWidth > 0) {
                imagefilledrectangle($img, $x, 0, $x + $barWidth - 1, $height - 1, $black);
            }
            $x += $barWidth;
        }

        ob_start();
        imagepng($img);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return base64_encode($png);
    }
}
