<?php

namespace App\Services;

use App\Models\InventoryLocation;
use App\Models\RestaurantKitchen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KitchenMasterService
{
    public function __construct(
        private readonly MainStoreLocationService $mainStore,
    ) {}

    /**
     * @param  array{name:string,code?:?string,description?:?string,responsible_person?:?string,status?:string}  $data
     */
    public function create(User $actor, array $data): RestaurantKitchen
    {
        return DB::transaction(function () use ($actor, $data): RestaurantKitchen {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $this->mainStore->ensureMainStore((int) $actor->restaurant_id);

            $name = trim($data['name']);
            $code = Str::upper(trim((string) ($data['code'] ?? '')));
            if ($code === '') {
                $code = $this->generateCode((int) $actor->restaurant_id, $name);
            }

            $locationCode = 'KIT-'.$code;
            if (strlen($locationCode) > 24) {
                $locationCode = 'K'.substr(preg_replace('/[^A-Z0-9]/', '', $code) ?: 'LOC', 0, 23);
            }

            if (InventoryLocation::query()->where('restaurant_id', $actor->restaurant_id)->where('code', $locationCode)->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'A kitchen inventory location with a matching code already exists. Rename the kitchen and try again.',
                ]);
            }

            if (RestaurantKitchen::query()->where('restaurant_id', $actor->restaurant_id)->where('code', $code)->exists()) {
                throw ValidationException::withMessages([
                    'name' => 'A kitchen with a similar name already exists.',
                ]);
            }

            $location = InventoryLocation::create([
                'restaurant_id' => $actor->restaurant_id,
                'name' => $name.' Kitchen Store',
                'code' => $locationCode,
                'description' => 'Dedicated inventory location for kitchen '.$name,
                'status' => 'active',
                'location_kind' => 'kitchen',
            ]);

            return RestaurantKitchen::create([
                'restaurant_id' => $actor->restaurant_id,
                'name' => $name,
                'code' => $code,
                'description' => $data['description'] ?? null,
                'responsible_person' => $data['responsible_person'] ?? null,
                'inventory_location_id' => $location->id,
                'status' => $data['status'] ?? 'active',
            ])->load('location');
        });
    }

    /**
     * @param  array{name:string,description?:?string,responsible_person?:?string,status?:string}  $data
     */
    public function update(User $actor, RestaurantKitchen $kitchen, array $data): RestaurantKitchen
    {
        abort_unless((int) $kitchen->restaurant_id === (int) $actor->restaurant_id, 404);

        return DB::transaction(function () use ($actor, $kitchen, $data): RestaurantKitchen {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $locked = RestaurantKitchen::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $kitchen->id)
                ->lockForUpdate()
                ->firstOrFail();

            $name = trim($data['name']);
            $status = $data['status'] ?? $locked->status;
            $locked->update([
                'name' => $name,
                'description' => $data['description'] ?? null,
                'responsible_person' => $data['responsible_person'] ?? null,
                'status' => $status,
                'archived_at' => $status === 'archived' ? ($locked->archived_at ?? now()) : null,
            ]);

            InventoryLocation::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $locked->inventory_location_id)
                ->update([
                    'name' => $name.' Kitchen Store',
                    'status' => $status === 'active' ? 'active' : 'inactive',
                    'updated_at' => now(),
                ]);

            return $locked->fresh()->load('location');
        });
    }

    public function archive(User $actor, RestaurantKitchen $kitchen): RestaurantKitchen
    {
        return $this->update($actor, $kitchen, [
            'name' => $kitchen->name,
            'description' => $kitchen->description,
            'responsible_person' => $kitchen->responsible_person,
            'status' => 'archived',
        ]);
    }

    private function generateCode(int $restaurantId, string $name): string
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($name)) ?: 'KITCHEN');
        $base = substr($base, 0, 8) ?: 'KITCHEN';
        $code = $base;
        $n = 2;
        while (RestaurantKitchen::query()->where('restaurant_id', $restaurantId)->where('code', $code)->exists()) {
            $suffix = (string) $n;
            $code = substr($base, 0, max(1, 8 - strlen($suffix))).$suffix;
            $n++;
        }

        return $code;
    }
}
