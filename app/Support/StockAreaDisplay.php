<?php

namespace App\Support;

use App\Models\InventoryLocation;
use App\Models\RestaurantKitchen;

/**
 * Owner-facing labels for the two operational stock areas.
 * Does not change stored location or kitchen names.
 */
final class StockAreaDisplay
{
    public const MAIN_STORE = 'Main Store';

    public const KITCHEN = 'Kitchen';

    /**
     * Resolve Main Store / Kitchen from a location, kitchen, kind, or query row.
     */
    public static function label(mixed $value = null, ?string $locationKind = null): string
    {
        if ($value instanceof RestaurantKitchen) {
            return self::KITCHEN;
        }

        if ($value instanceof InventoryLocation) {
            return $value->isKitchen() ? self::KITCHEN : self::MAIN_STORE;
        }

        $kind = $locationKind;
        if ($kind === null && is_object($value) && isset($value->location_kind)) {
            $kind = (string) $value->location_kind;
        }

        if ($kind !== null && $kind !== '') {
            return $kind === 'kitchen' ? self::KITCHEN : self::MAIN_STORE;
        }

        if (is_object($value) && isset($value->is_kitchen)) {
            return filter_var($value->is_kitchen, FILTER_VALIDATE_BOOLEAN) ? self::KITCHEN : self::MAIN_STORE;
        }

        $name = null;
        if (is_string($value) && $value !== '') {
            $name = $value;
        } elseif (is_object($value) && isset($value->name) && is_string($value->name)) {
            $name = $value->name;
        } elseif (is_object($value) && isset($value->location_name) && is_string($value->location_name)) {
            $name = $value->location_name;
        }

        if ($name !== null) {
            return self::fromStoredName($name);
        }

        return '—';
    }

    public static function kitchen(): string
    {
        return self::KITCHEN;
    }

    public static function mainStore(): string
    {
        return self::MAIN_STORE;
    }

    public static function direction(mixed $from, mixed $to): string
    {
        return self::label($from).' → '.self::label($to);
    }

    private static function fromStoredName(string $name): string
    {
        $normalized = trim($name);
        if ($normalized === '') {
            return '—';
        }

        if (strcasecmp($normalized, 'Main Store') === 0 || strcasecmp($normalized, 'MAIN') === 0) {
            return self::MAIN_STORE;
        }

        if (strcasecmp($normalized, 'Kitchen') === 0
            || strcasecmp($normalized, 'Main Kitchen') === 0
            || str_ends_with(mb_strtolower($normalized), ' kitchen store')
            || str_contains(mb_strtolower($normalized), 'kitchen')) {
            return self::KITCHEN;
        }

        // Non-kitchen operational locations are the Main Store in this product model.
        return self::MAIN_STORE;
    }
}
