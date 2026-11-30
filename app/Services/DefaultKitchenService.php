<?php

namespace App\Services;

use App\Models\RestaurantKitchen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DefaultKitchenService
{
    public function __construct(
        private readonly KitchenMasterService $kitchens,
        private readonly MainStoreLocationService $mainStore,
    ) {}

    /**
     * Resolve or create the restaurant's single operational Kitchen.
     * Never merges multiple kitchens or moves stock between them.
     */
    public function ensureDefaultKitchen(int $restaurantId): RestaurantKitchen
    {
        return DB::transaction(function () use ($restaurantId): RestaurantKitchen {
            DB::table('restaurants')->where('id', $restaurantId)->lockForUpdate()->firstOrFail();
            $this->mainStore->ensureMainStore($restaurantId);

            $resolved = $this->findExistingDefaultKitchen($restaurantId);
            if ($resolved) {
                $this->rememberDefault($restaurantId, (int) $resolved->id);

                return $resolved->loadMissing('location');
            }

            $active = $this->activeKitchens($restaurantId);
            if ($active->count() > 1) {
                throw ValidationException::withMessages([
                    'kitchen' => 'Multiple active kitchens exist for this restaurant ('
                        .$active->pluck('name')->implode(', ')
                        .'). Preserve historical stock and reconcile kitchens before using the single-kitchen workflow.',
                ]);
            }

            if ($active->count() === 1) {
                $kitchen = $active->first();
                $this->rememberDefault($restaurantId, (int) $kitchen->id);

                return $kitchen->loadMissing('location');
            }

            $actor = User::query()
                ->where('restaurant_id', $restaurantId)
                ->where('role', 'owner')
                ->where('status', 'active')
                ->orderBy('id')
                ->first();

            if (! $actor) {
                $actor = new User([
                    'restaurant_id' => $restaurantId,
                    'role' => 'owner',
                    'status' => 'active',
                ]);
                $actor->id = 0;
            }

            $kitchen = $this->kitchens->create($actor, [
                'name' => 'Kitchen',
                'description' => 'Default restaurant kitchen (auto-managed)',
                'status' => 'active',
            ]);
            $this->rememberDefault($restaurantId, (int) $kitchen->id);

            return $kitchen->loadMissing('location');
        });
    }

    public function resolveDefaultKitchen(int $restaurantId): RestaurantKitchen
    {
        $existing = $this->findExistingDefaultKitchen($restaurantId);
        if ($existing) {
            return $existing->loadMissing('location');
        }

        return $this->ensureDefaultKitchen($restaurantId);
    }

    public function requireDefaultKitchen(int $restaurantId): RestaurantKitchen
    {
        return $this->resolveDefaultKitchen($restaurantId);
    }

    public function findExistingDefaultKitchen(int $restaurantId): ?RestaurantKitchen
    {
        if (Schema::hasColumn('inventory_settings', 'default_kitchen_id')) {
            $configuredId = DB::table('inventory_settings')
                ->where('restaurant_id', $restaurantId)
                ->value('default_kitchen_id');
            if ($configuredId) {
                $configured = RestaurantKitchen::query()
                    ->where('restaurant_id', $restaurantId)
                    ->where('id', $configuredId)
                    ->where('status', 'active')
                    ->whereNull('archived_at')
                    ->first();
                if ($configured) {
                    return $configured;
                }
            }
        }

        $active = $this->activeKitchens($restaurantId);
        if ($active->count() === 1) {
            return $active->first();
        }

        if ($active->count() === 0) {
            return null;
        }

        // Prefer a kitchen named/coded as the default without merging others.
        $preferred = $active->first(function (RestaurantKitchen $kitchen): bool {
            return strcasecmp((string) $kitchen->code, 'MAIN') === 0
                || strcasecmp((string) $kitchen->name, 'Kitchen') === 0
                || strcasecmp((string) $kitchen->name, 'Main Kitchen') === 0;
        });

        return $preferred;
    }

    public function hasMultipleActiveKitchenConflict(int $restaurantId): bool
    {
        return $this->activeKitchens($restaurantId)->count() > 1
            && $this->findExistingDefaultKitchen($restaurantId) === null;
    }

    /**
     * @return \Illuminate\Support\Collection<int, RestaurantKitchen>
     */
    private function activeKitchens(int $restaurantId)
    {
        return RestaurantKitchen::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->orderBy('id')
            ->get();
    }

    private function rememberDefault(int $restaurantId, int $kitchenId): void
    {
        if (! Schema::hasTable('inventory_settings') || ! Schema::hasColumn('inventory_settings', 'default_kitchen_id')) {
            return;
        }

        $exists = DB::table('inventory_settings')->where('restaurant_id', $restaurantId)->exists();
        if ($exists) {
            DB::table('inventory_settings')->where('restaurant_id', $restaurantId)->update([
                'default_kitchen_id' => $kitchenId,
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('inventory_settings')->insert([
            'restaurant_id' => $restaurantId,
            'default_kitchen_id' => $kitchenId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
