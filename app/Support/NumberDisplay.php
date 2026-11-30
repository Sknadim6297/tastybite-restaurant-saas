<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class NumberDisplay
{
    /**
     * Stock quantity for UI: 500.000000 → 500, 12.500000 → 12.5
     */
    public static function qty(mixed $value, int $maxScale = 6): string
    {
        return self::trim(BigDecimal::of(self::normalize($value))->toScale($maxScale, RoundingMode::HALF_UP)->__toString());
    }

    /**
     * Money for UI: 14.980000 → 14.98, 7490.000000 → 7490
     */
    public static function money(mixed $value, int $maxScale = 2): string
    {
        return self::trim(BigDecimal::of(self::normalize($value))->toScale($maxScale, RoundingMode::HALF_UP)->__toString());
    }

    /**
     * INR label with clean decimals.
     */
    public static function inr(mixed $value, int $maxScale = 2): string
    {
        return '₹'.self::money($value, $maxScale);
    }

    private static function normalize(mixed $value): string
    {
        if ($value instanceof BigDecimal) {
            return $value->__toString();
        }

        if ($value === null || $value === '') {
            return '0';
        }

        return (string) $value;
    }

    private static function trim(string $scaled): string
    {
        if (! str_contains($scaled, '.')) {
            return $scaled;
        }

        $trimmed = rtrim(rtrim($scaled, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }
}
