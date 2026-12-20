<?php

namespace Tests\Unit\Helpers;

use App\Helpers\FormatHelper;
use PHPUnit\Framework\TestCase;

class FormatHelperTest extends TestCase
{
    public function test_parse_rupiah_handles_indonesian_thousands_sql_decimals_and_edge_cases(): void
    {
        $this->assertSame(1500000.0, FormatHelper::parseRupiah('1.500.000'));
        $this->assertSame(1500000.0, FormatHelper::parseRupiah('Rp 1.500.000'));
        $this->assertSame(250000.0, FormatHelper::parseRupiah('250.000'));
        $this->assertSame(1000.0, FormatHelper::parseRupiah('1.000'));
        $this->assertSame(1500000.0, FormatHelper::parseRupiah('1500000.00'));
        $this->assertSame(250000.5, FormatHelper::parseRupiah('250000.50'));
        $this->assertSame(1500000.75, FormatHelper::parseRupiah('1.500.000,75'));
        $this->assertSame(-1500000.0, FormatHelper::parseRupiah('-1.500.000'));
        $this->assertSame(0.0, FormatHelper::parseRupiah(''));
        $this->assertSame(0.0, FormatHelper::parseRupiah('-'));
        $this->assertSame(0.0, FormatHelper::parseRupiah(null));
        $this->assertSame(1500000.0, FormatHelper::parseRupiah(1500000));
        $this->assertSame(1500000.0, FormatHelper::parseRupiah(1500000.0));
        $this->assertSame(4597500.0, FormatHelper::parseRupiah('4.597.500'));
        $this->assertSame(4597500.0, FormatHelper::parseRupiah('4597500'));
        $this->assertSame(4597500.0, FormatHelper::parseRupiah('4597.500'));
        $this->assertSame(4597500.0, FormatHelper::parseRupiah('4597500.00'));
    }

    public function test_parse_nullable_rupiah_returns_null_for_empty_and_clean_numbers_for_values(): void
    {
        $this->assertNull(FormatHelper::parseNullableRupiah(null));
        $this->assertNull(FormatHelper::parseNullableRupiah(''));
        $this->assertNull(FormatHelper::parseNullableRupiah('   '));
        $this->assertSame(1500000, FormatHelper::parseNullableRupiah('1.500.000'));
        $this->assertSame(1500000, FormatHelper::parseNullableRupiah('1500000.00'));
        $this->assertSame(1500000.25, FormatHelper::parseNullableRupiah('1.500.000,25', 2));
    }
}
