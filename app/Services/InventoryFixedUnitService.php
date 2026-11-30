<?php

namespace App\Services;

use App\Models\InventoryUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InventoryFixedUnitService
{
    /**
     * Canonical owner-facing units. Owners cannot create or edit these.
     * Abbreviations are the primary match key; aliases resolve legacy rows.
     *
     * @var list<array{name:string,abbreviation:string,dimension:string,aliases:list<string>}>
     */
    public const CATALOG = [
        ['name' => 'Kilogram', 'abbreviation' => 'kg', 'dimension' => 'mass', 'aliases' => ['kg', 'KG']],
        ['name' => 'Gram', 'abbreviation' => 'g', 'dimension' => 'mass', 'aliases' => ['g', 'gm', 'gram']],
        ['name' => 'Litre', 'abbreviation' => 'L', 'dimension' => 'volume', 'aliases' => ['L', 'l', 'lt', 'litre', 'liter']],
        ['name' => 'Millilitre', 'abbreviation' => 'ml', 'dimension' => 'volume', 'aliases' => ['ml', 'mL', 'ML']],
        ['name' => 'Piece', 'abbreviation' => 'pcs', 'dimension' => 'count', 'aliases' => ['pcs', 'pc', 'piece', 'pieces']],
        ['name' => 'Bag', 'abbreviation' => 'bag', 'dimension' => 'package', 'aliases' => ['bag', 'bags']],
        ['name' => 'Packet', 'abbreviation' => 'packet', 'dimension' => 'package', 'aliases' => ['packet', 'pkt']],
        ['name' => 'Box', 'abbreviation' => 'box', 'dimension' => 'package', 'aliases' => ['box', 'boxes']],
        ['name' => 'Bottle', 'abbreviation' => 'bottle', 'dimension' => 'package', 'aliases' => ['bottle', 'btl']],
        ['name' => 'Dozen', 'abbreviation' => 'dozen', 'dimension' => 'count', 'aliases' => ['dozen', 'dz']],
    ];

    /**
     * Standard conversions provisioned for historical convertQuantity / reversals only.
     * Normal owner workflows use the item base unit with no conversion UX.
     *
     * @var list<array{from:string,to:string,factor:string}>
     */
    private const STANDARD_CONVERSIONS = [
        ['from' => 'kg', 'to' => 'g', 'factor' => '1000'],
        ['from' => 'L', 'to' => 'ml', 'factor' => '1000'],
        ['from' => 'dozen', 'to' => 'pcs', 'factor' => '12'],
    ];

    /**
     * Ensure the fixed unit catalog exists for the restaurant. Idempotent; never deletes custom legacy units.
     *
     * @return Collection<int, InventoryUnit>
     */
    public function ensureFixedUnits(int $restaurantId): Collection
    {
        return DB::transaction(function () use ($restaurantId): Collection {
            DB::table('restaurants')->where('id', $restaurantId)->lockForUpdate()->firstOrFail();

            $resolved = collect();
            foreach (self::CATALOG as $definition) {
                $unit = $this->resolveOrCreate($restaurantId, $definition);
                $resolved->push($unit);
            }

            $this->ensureStandardConversions($restaurantId, $resolved);

            return $resolved->values();
        });
    }

    /**
     * Active fixed units for dropdowns (catalog order).
     *
     * @return Collection<int, InventoryUnit>
     */
    public function catalogUnits(int $restaurantId): Collection
    {
        $units = $this->ensureFixedUnits($restaurantId);
        $order = collect(self::CATALOG)->pluck('abbreviation')->values()->all();

        return $units
            ->sortBy(static fn (InventoryUnit $unit): int => (int) array_search($unit->abbreviation, $order, true))
            ->values();
    }

    public function findByAbbreviation(int $restaurantId, string $abbreviation): ?InventoryUnit
    {
        $definition = collect(self::CATALOG)->first(
            static fn (array $row): bool => strcasecmp($row['abbreviation'], $abbreviation) === 0
                || in_array(strtolower($abbreviation), array_map('strtolower', $row['aliases']), true)
        );
        if (! $definition) {
            return null;
        }

        return $this->findExisting($restaurantId, $definition);
    }

    /**
     * @param  array{name:string,abbreviation:string,dimension:string,aliases:list<string>}  $definition
     */
    private function resolveOrCreate(int $restaurantId, array $definition): InventoryUnit
    {
        $existing = $this->findExisting($restaurantId, $definition);
        if ($existing) {
            $dirty = false;
            if ($existing->status !== 'active') {
                $existing->status = 'active';
                $dirty = true;
            }
            if ($existing->name !== $definition['name']) {
                $existing->name = $definition['name'];
                $dirty = true;
            }
            if ($existing->abbreviation !== $definition['abbreviation']
                && ! $this->abbreviationTaken($restaurantId, $definition['abbreviation'], (int) $existing->id)) {
                $existing->abbreviation = $definition['abbreviation'];
                $dirty = true;
            }
            if ($existing->dimension !== $definition['dimension']) {
                $existing->dimension = $definition['dimension'];
                $dirty = true;
            }
            if ($dirty) {
                $existing->save();
            }

            return $existing;
        }

        return InventoryUnit::create([
            'restaurant_id' => $restaurantId,
            'name' => $definition['name'],
            'abbreviation' => $definition['abbreviation'],
            'dimension' => $definition['dimension'],
            'status' => 'active',
        ]);
    }

    /**
     * @param  array{name:string,abbreviation:string,dimension:string,aliases:list<string>}  $definition
     */
    private function findExisting(int $restaurantId, array $definition): ?InventoryUnit
    {
        $aliases = array_values(array_unique(array_map('strtolower', array_merge(
            [$definition['abbreviation']],
            $definition['aliases']
        ))));

        return InventoryUnit::query()
            ->where('restaurant_id', $restaurantId)
            ->whereRaw('LOWER(abbreviation) in ('.implode(',', array_fill(0, count($aliases), '?')).')', $aliases)
            ->orderByRaw('CASE WHEN abbreviation = ? THEN 0 ELSE 1 END', [$definition['abbreviation']])
            ->orderBy('id')
            ->first();
    }

    private function abbreviationTaken(int $restaurantId, string $abbreviation, int $exceptId): bool
    {
        return InventoryUnit::query()
            ->where('restaurant_id', $restaurantId)
            ->where('abbreviation', $abbreviation)
            ->where('id', '!=', $exceptId)
            ->exists();
    }

    /**
     * @param  Collection<int, InventoryUnit>  $units
     */
    private function ensureStandardConversions(int $restaurantId, Collection $units): void
    {
        if (! Schema::hasTable('inventory_unit_conversions')) {
            return;
        }

        $byAbbrev = $units->keyBy(static fn (InventoryUnit $unit): string => strtolower($unit->abbreviation));

        foreach (self::STANDARD_CONVERSIONS as $edge) {
            $from = $byAbbrev->get(strtolower($edge['from']));
            $to = $byAbbrev->get(strtolower($edge['to']));
            if (! $from || ! $to || (int) $from->id === (int) $to->id) {
                continue;
            }

            $exists = DB::table('inventory_unit_conversions')
                ->where('restaurant_id', $restaurantId)
                ->where('from_unit_id', $from->id)
                ->where('to_unit_id', $to->id)
                ->exists();
            if ($exists) {
                continue;
            }

            DB::table('inventory_unit_conversions')->insert([
                'restaurant_id' => $restaurantId,
                'from_unit_id' => $from->id,
                'to_unit_id' => $to->id,
                'factor' => $edge['factor'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
