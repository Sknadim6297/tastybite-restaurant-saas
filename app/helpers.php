<?php

use App\Support\NumberDisplay;

if (! function_exists('qty')) {
    /**
     * Format inventory quantity without trailing zeros.
     */
    function qty(mixed $value, int $maxScale = 6): string
    {
        return NumberDisplay::qty($value, $maxScale);
    }
}

if (! function_exists('money_qty')) {
    /**
     * Format money amount without trailing zeros (₹ not included).
     */
    function money_qty(mixed $value, int $maxScale = 2): string
    {
        return NumberDisplay::money($value, $maxScale);
    }
}

if (! function_exists('inr')) {
    /**
     * Format INR with ₹ prefix and clean decimals.
     */
    function inr(mixed $value, int $maxScale = 2): string
    {
        return NumberDisplay::inr($value, $maxScale);
    }
}
