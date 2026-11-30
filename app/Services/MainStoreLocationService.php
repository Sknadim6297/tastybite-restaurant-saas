<?php

namespace App\Services;

use App\Models\InventoryLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MainStoreLocationService
{
    /**
     * Resolve or create the restaurant Main Store without exposing location UX.
     * Never merges distinct locations; prefers settings default, then code MAIN, then first store-kind row.
     */
    public function ensureMainStore(int $restaurantId): InventoryLocation
    {
        return DB::transaction(function () use ($restaurantId): InventoryLocation {
            DB::table('restaurants')->where('id', $restaurantId)->lockForUpdate()->firstOrFail();

            $resolved = $this->findExistingMainStore($restaurantId);
            if ($resolved) {
                $this->ensureSettingsDefault($restaurantId, (int) $resolved->id);

                return $resolved;
            }

            $location = InventoryLocation::create([
                'restaurant_id' => $restaurantId,
                'name' => 'Main Store',
                'code' => $this->uniqueMainCode($restaurantId),
                'description' => 'Default restaurant main store (auto-managed)',
                'status' => 'active',
                'location_kind' => 'store',
            ]);

            $this->ensureSettingsDefault($restaurantId, (int) $location->id);

            return $location;
        });
    }

    public function resolveMainStore(int $restaurantId): InventoryLocation
    {
        $resolved = $this->findExistingMainStore($restaurantId);
        if ($resolved) {
            return $resolved;
        }

        return $this->ensureMainStore($restaurantId);
    }

    public function findExistingMainStore(int $restaurantId): ?InventoryLocation
    {
        $settingsLocationId = DB::table('inventory_settings')
            ->where('restaurant_id', $restaurantId)
            ->value('default_location_id');

        if ($settingsLocationId) {
            $configured = InventoryLocation::query()
                ->where('restaurant_id', $restaurantId)
                ->where('id', $settingsLocationId)
                ->where('status', 'active')
                ->first();
            if ($configured && ! $configured->isKitchen()) {
                return $configured;
            }
        }

        $byCode = InventoryLocation::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->where('code', 'MAIN')
            ->where(function ($query): void {
                $query->where('location_kind', 'store')->orWhereNull('location_kind');
            })
            ->orderBy('id')
            ->first();
        if ($byCode) {
            return $byCode;
        }

        $store = InventoryLocation::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->where('location_kind', 'store')->orWhereNull('location_kind');
            })
            ->orderBy('id')
            ->first();
        if ($store) {
            return $store;
        }

        return InventoryLocation::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('location_kind')->orWhere('location_kind', '!=', 'kitchen');
            })
            ->orderBy('id')
            ->first();
    }

    public function requireMainStore(int $restaurantId): InventoryLocation
    {
        try {
            return $this->resolveMainStore($restaurantId);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'main_store' => 'Main Store could not be configured for this restaurant.',
            ]);
        }
    }

    private function uniqueMainCode(int $restaurantId): string
    {
        if (! InventoryLocation::query()->where('restaurant_id', $restaurantId)->where('code', 'MAIN')->exists()) {
            return 'MAIN';
        }

        $suffix = 2;
        while (InventoryLocation::query()->where('restaurant_id', $restaurantId)->where('code', 'MAIN'.$suffix)->exists()) {
            $suffix++;
        }

        return 'MAIN'.$suffix;
    }

    private function ensureSettingsDefault(int $restaurantId, int $locationId): void
    {
        if (! Schema::hasTable('inventory_settings')) {
            return;
        }

        $existing = DB::table('inventory_settings')->where('restaurant_id', $restaurantId)->first();
        if ($existing) {
            if ((int) ($existing->default_location_id ?? 0) !== $locationId) {
                DB::table('inventory_settings')->where('restaurant_id', $restaurantId)->update([
                    'default_location_id' => $locationId,
                    'updated_at' => now(),
                ]);
            }

            return;
        }

        $row = [
            'restaurant_id' => $restaurantId,
            'default_location_id' => $locationId,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $cols = Schema::getColumnListing('inventory_settings');
        foreach ([
            'valuation_method' => 'weighted_average',
            'allow_negative_stock' => 0,
            'consume_recipes' => 0,
            'deduction_event' => 'sale_completed',
            'expiry_warning_days' => 30,
            'low_stock_alerts_enabled' => 1,
            'expiry_alerts_enabled' => 1,
        ] as $key => $value) {
            if (in_array($key, $cols, true)) {
                $row[$key] = $value;
            }
        }
        DB::table('inventory_settings')->insert($row);
    }
}
