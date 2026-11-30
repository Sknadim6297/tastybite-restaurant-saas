<?php

use App\Support\NumberDisplay;
use App\Support\StockAreaDisplay;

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

if (! function_exists('stock_area')) {
    /**
     * Owner-facing stock area label: Main Store or Kitchen.
     */
    function stock_area(mixed $value = null, ?string $locationKind = null): string
    {
        return StockAreaDisplay::label($value, $locationKind);
    }
}

if (! function_exists('stock_transfer_direction')) {
    /**
     * Owner-facing transfer direction, e.g. Main Store → Kitchen.
     */
    function stock_transfer_direction(mixed $from, mixed $to): string
    {
        return StockAreaDisplay::direction($from, $to);
    }
}
