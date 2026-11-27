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
    /**
     * @param  array{name:string,code:string,description?:?string,status?:string}  $data
     */
    public function create(User $actor, array $data): RestaurantKitchen
    {
        return DB::transaction(function () use ($actor, $data): RestaurantKitchen {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $code = Str::upper(trim($data['code']));
            $name = trim($data['name']);
            $locationCode = 'KIT-'.$code;
            if (strlen($locationCode) > 24) {
                $locationCode = 'K'.substr(preg_replace('/[^A-Z0-9]/', '', $code) ?: 'LOC', 0, 23);
            }

            if (InventoryLocation::query()->where('restaurant_id', $actor->restaurant_id)->where('code', $locationCode)->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'A kitchen inventory location with a matching code already exists.',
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
                'inventory_location_id' => $location->id,
                'status' => $data['status'] ?? 'active',
            ])->load('location');
        });
    }

    /**
     * @param  array{name:string,description?:?string,status?:string}  $data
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
            'status' => 'archived',
        ]);
    }
}
