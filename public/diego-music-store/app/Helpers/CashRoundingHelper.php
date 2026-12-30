<?php

namespace App\Helpers;

class CashRoundingHelper
{
    /** @var array<int, int> */
    public const ALLOWED_UNITS = [100, 500, 1000];

    /** @var array<int, string> */
    public const ALLOWED_DIRECTIONS = ['up', 'down', 'none'];

    public const DEFAULT_DIRECTION = 'up';

    public const DEFAULT_UNIT = 100;

    public static function normalizeDirection(?string $direction): string
    {
        $normalized = strtolower(trim((string) $direction));

        return in_array($normalized, self::ALLOWED_DIRECTIONS, true)
            ? $normalized
            : self::DEFAULT_DIRECTION;
    }

    public static function normalizeUnit(?int $unit): int
    {
        $value = (int) ($unit ?? self::DEFAULT_UNIT);

        return in_array($value, self::ALLOWED_UNITS, true)
            ? $value
            : self::DEFAULT_UNIT;
    }

    public static function calculate(int $amount, string $direction = self::DEFAULT_DIRECTION, int $unit = self::DEFAULT_UNIT): int
    {
        $direction = self::normalizeDirection($direction);
        if ($amount <= 0 || $direction === 'none') {
            return 0;
        }

        $unit = self::normalizeUnit($unit);
        $remainder = $amount % $unit;
        if ($remainder === 0) {
            return 0;
        }

        if ($direction === 'up') {
            return $unit - $remainder;
        }

        return -min($amount, $remainder);
    }

    /**
     * Check whether the selected payment methods list represents a 100% pure Cash checkout.
     *
     * @param  array<int, mixed>  $selectedPaymentMethods
     */
    public static function isPureCashPayment(array $selectedPaymentMethods): bool
    {
        $normalized = array_values(array_filter(
            array_map(fn ($method) => strtolower(trim((string) $method)), $selectedPaymentMethods),
            fn (string $method) => $method !== ''
        ));

        return count($normalized) === 1 && $normalized[0] === 'cash';
    }

    /**
     * Check whether a CreatePOSSale/UpdatePOSSale payments payload represents a 100% pure Cash payment.
     *
     * @param  array<int, array<string, mixed>>  $payments
     */
    public static function isPureCashPaymentsPayload(array $payments, string $paymentMethodLabel = ''): bool
    {
        $activePayments = array_values(array_filter(
            $payments,
            fn ($pay) => is_array($pay) && intval($pay['amount'] ?? 0) > 0
        ));

        if ($activePayments !== []) {
            foreach ($activePayments as $pay) {
                $method = strtolower(trim((string) ($pay['method'] ?? '')));
                if ($method !== 'cash' && $method !== 'tunai') {
                    return false;
                }
            }

            return true;
        }

        $label = strtolower(trim($paymentMethodLabel));
        if ($label === '') {
            return false;
        }

        foreach (['&', 'piutang', 'credit', 'debit', 'qris', 'transfer', 'voucher'] as $forbidden) {
            if (str_contains($label, $forbidden)) {
                return false;
            }
        }

        return $label === 'cash' || $label === 'tunai';
    }

    public static function formatSigned(int $roundingAmount): string
    {
        if ($roundingAmount > 0) {
            return '+Rp ' . number_format($roundingAmount, 0, ',', '.');
        }
        if ($roundingAmount < 0) {
            return '-Rp ' . number_format(abs($roundingAmount), 0, ',', '.');
        }

        return 'Rp 0';
    }

    public static function directionLabel(?string $direction): string
    {
        return match (self::normalizeDirection($direction)) {
            'up' => 'Round Up',
            'down' => 'Round Down',
            default => 'Nonaktif',
        };
    }
}

