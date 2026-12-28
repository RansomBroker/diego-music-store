<?php

namespace Tests\Unit\Helpers;

use App\Helpers\BarcodeHelper;
use PHPUnit\Framework\TestCase;

class BarcodeHelperTest extends TestCase
{
    public function test_code128_pattern_table_matches_iso_15417_rules(): void
    {
        $patterns = BarcodeHelper::getCode128Patterns();
        $this->assertCount(107, $patterns);

        $seen = [];
        for ($i = 0; $i < 106; $i++) {
            $pattern = $patterns[$i];
            $this->assertSame(6, strlen($pattern), "Pattern {$i} must have 6 elements.");
            $digits = array_map('intval', str_split($pattern));
            $this->assertSame(11, array_sum($digits), "Pattern {$i} must sum to 11 modules.");
            $this->assertSame(0, ($digits[0] + $digits[2] + $digits[4]) % 2, "Pattern {$i} bar sum must be even.");
            $this->assertSame(1, ($digits[1] + $digits[3] + $digits[5]) % 2, "Pattern {$i} space sum must be odd.");
            $this->assertLessThanOrEqual(4, max($digits), "Pattern {$i} max element width must be <= 4.");
            $this->assertGreaterThanOrEqual(1, min($digits), "Pattern {$i} min element width must be >= 1.");
            $this->assertArrayNotHasKey($pattern, $seen, "Duplicate pattern detected at index {$i}.");
            $seen[$pattern] = $i;
        }

        $this->assertSame('2331112', $patterns[106]);
    }

    public function test_encode_code128_computes_expected_modules_for_auto_and_code_b(): void
    {
        $auto = BarcodeHelper::encodeCode128('8991234567890', true);
        $codeB = BarcodeHelper::encodeCode128('8991234567890', false);

        $this->assertSame(123, $auto['modules']);
        $this->assertSame(178, $codeB['modules']);
        $this->assertSame(105, $auto['values'][0]); // Start C
        $this->assertSame(104, $codeB['values'][0]); // Start B
        $this->assertSame(106, end($auto['values'])); // Stop
        $this->assertSame(106, end($codeB['values'])); // Stop
    }

    public function test_generate_code128_svg_includes_balanced_quiet_zones(): void
    {
        $svg = BarcodeHelper::generateCode128Svg('8991234567890', 220, 40, 10);

        $this->assertStringContainsString('viewBox="0 0 220 40"', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);
        preg_match_all('/<rect x="([0-9.]+)" y="0" width="([0-9.]+)" height="40" fill="#000000" \/>/', $svg, $matches, PREG_SET_ORDER);
        $this->assertNotEmpty($matches);

        $firstX = (float) $matches[0][1];
        $last = end($matches);
        $lastEnd = (float) $last[1] + (float) $last[2];

        $this->assertGreaterThan(0.0, $firstX, 'Left quiet zone must be greater than 0.');
        $this->assertLessThan(220.0, $lastEnd, 'Right quiet zone must leave margin before SVG width.');
        $this->assertEqualsWithDelta($firstX, 220.0 - $lastEnd, 0.5, 'Left and right quiet zones must be balanced.');
    }

    public function test_generate_code128_png_has_white_quiet_zone_margins(): void
    {
        $b64 = BarcodeHelper::generateCode128PngBase64('8991234567890', 2, 40, 10);
        $png = base64_decode($b64, true);
        $this->assertNotFalse($png);

        $img = imagecreatefromstring($png);
        $this->assertNotFalse($img);

        $width = imagesx($img);
        $leftColor = imagecolorsforindex($img, imagecolorat($img, 0, 20));
        $leftEdgeColor = imagecolorsforindex($img, imagecolorat($img, 19, 20));
        $rightEdgeColor = imagecolorsforindex($img, imagecolorat($img, $width - 20, 20));
        $rightColor = imagecolorsforindex($img, imagecolorat($img, $width - 1, 20));

        imagedestroy($img);

        $this->assertSame(255, $leftColor['red']);
        $this->assertSame(255, $leftEdgeColor['red']);
        $this->assertSame(255, $rightEdgeColor['red']);
        $this->assertSame(255, $rightColor['red']);
    }
}

