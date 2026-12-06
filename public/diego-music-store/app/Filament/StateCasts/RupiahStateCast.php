<?php

namespace App\Filament\StateCasts;

use App\Helpers\FormatHelper;
use Closure;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

class RupiahStateCast implements StateCast
{
    public function __construct(
        protected int $precision = 0,
        protected ?Closure $isEnabled = null,
    ) {}

    public function get(mixed $state): mixed
    {
        if ($this->isEnabled && ! ($this->isEnabled)()) {
            if ($state === null || $state === '') {
                return null;
            }

            return is_numeric($state) ? (float) $state : FormatHelper::parseRupiah($state);
        }

        return FormatHelper::parseNullableRupiah($state, $this->precision);
    }

    public function set(mixed $state): mixed
    {
        if ($state === null || $state === '') {
            return null;
        }

        if ($this->isEnabled && ! ($this->isEnabled)()) {
            return $state;
        }

        $num = FormatHelper::parseRupiah($state);

        return number_format($num, $this->precision, ',', '.');
    }
}

