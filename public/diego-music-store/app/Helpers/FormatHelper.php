<?php

namespace App\Helpers;

class FormatHelper
{
    /**
     * Format currency value as rupiah string (e.g. Rp 1.000).
     *
     * @param  int|float  $value
     * @return string
     */
    public static function rupiah(int|float $value): string
    {
        return 'Rp ' . number_format($value, 0, ',', '.');
    }

    /**
     * Format the cash change amount or show unpaid deficiency.
     *
     * @param  int  $amountPaid
     * @param  int  $grandTotal
     * @return string
     */
    public static function formatChange(int $amountPaid, int $grandTotal): string
    {
        $change = $amountPaid - $grandTotal;
        if ($change >= 0) {
            return self::rupiah($change);
        }

        return 'Kurang ' . self::rupiah(abs($change));
    }

    /**
     * Parse formatted currency string (Indonesian dots or SQL decimals) back to float.
     * e.g. "1.000.000" / "Rp 1.000.000" / "1500000.00" / "1.500.000,50" -> float.
     *
     * @param  string|int|float|null  $value
     * @return float
     */
    public static function parseRupiah(string|int|float|null $value): float
    {
        if (is_null($value) || $value === '') {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        $cleaned = preg_replace('/[^\d.,\-]/', '', $str) ?? '';
        if ($cleaned === '' || $cleaned === '-') {
            return 0.0;
        }

        $hasDot = str_contains($cleaned, '.');
        $hasComma = str_contains($cleaned, ',');

        if ($hasDot && $hasComma) {
            // Indonesian formatted with decimal comma: 1.500.000,50 -> 1500000.50
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } elseif ($hasComma) {
            // Single comma decimal (1500,50) vs English thousands (1,500,000)
            if (substr_count($cleaned, ',') === 1 && ! preg_match('/^\-?\d{1,3},\d{3}$/', $cleaned)) {
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif ($hasDot) {
            // Multiple dots (1.500.000) or Indonesian thousand format (250.000) -> strip dots.
            // Single dot like SQL decimal "1500000.00" or "2.5" stays decimal point.
            if (substr_count($cleaned, '.') > 1 || preg_match('/^\-?\d{1,3}\.\d{3}$/', $cleaned)) {
                $cleaned = str_replace('.', '', $cleaned);
            }
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * Parse formatted currency string back to int/float or null when empty.
     */
    public static function parseNullableRupiah(string|int|float|null $value, int $precision = 0): int|float|null
    {
        if (is_null($value) || trim((string) $value) === '') {
            return null;
        }

        $parsed = self::parseRupiah($value);

        return $precision > 0 ? round($parsed, $precision) : (int) round($parsed);
    }

    /**
     * Format number for input field with thousands separator.
     * e.g. 1000000 -> "1.000.000"
     *
     * @param  int|float|string|null  $value
     * @return string
     */
    public static function formatInputNumber(int|float|string|null $value): string
    {
        $num = self::parseRupiah($value);
        if ($num == 0) {
            return '0';
        }

        return number_format($num, 0, ',', '.');
    }
}
