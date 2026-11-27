<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\KitchenStockAssignment;
use App\Models\KitchenStockAssignmentHistory;
use App\Models\KitchenStockAssignmentItem;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KitchenStockAssignmentService
{
    public function __construct(
        private readonly InventoryStockService $stock,
    ) {}

    /**
     * Optional closer used after container boot to avoid circular constructor deps.
     */
    public function assertDateOpen(int $restaurantId, int $kitchenId, string $businessDate): void
    {
        app(KitchenDailyStockService::class)->assertKitchenOpen($restaurantId, $kitchenId, $businessDate);
    }

    public function resolveMainStoreLocation(int $restaurantId): InventoryLocation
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

        $fallback = InventoryLocation::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('location_kind')->orWhere('location_kind', '!=', 'kitchen');
            })
            ->orderBy('id')
            ->first();

        if (! $fallback) {
            throw ValidationException::withMessages([
                'source_location_id' => 'Create an active Main Store inventory location before assigning stock to a kitchen.',
            ]);
        }

        return $fallback;
    }

    public function availableBaseQuantity(InventoryItem $item, InventoryLocation $location): string
    {
        $quantity = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $item->restaurant_id)
            ->where('inventory_item_id', $item->id)
            ->where('location_id', $location->id)
            ->value('quantity');

        return BigDecimal::of((string) ($quantity ?? '0'))
            ->toScale(6, RoundingMode::HALF_UP)
            ->__toString();
    }

    /**
     * @param  array{business_date:string,kitchen_id:int,idempotency_key:string,notes?:?string,items:list<array{inventory_item_id:int,unit_id:int,quantity:numeric-string|float|int,notes?:?string}>}  $payload
     */
    public function confirmAssignment(User $actor, array $payload): KitchenStockAssignment
    {
        abort_unless((int) $actor->restaurant_id > 0, 404);

        return DB::transaction(function () use ($actor, $payload): KitchenStockAssignment {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = KitchenStockAssignment::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
            }

            $kitchen = RestaurantKitchen::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('status', 'active')
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->findOrFail((int) $payload['kitchen_id']);

            if (class_exists(KitchenDailyStockService::class) && Schema::hasTable('kitchen_daily_closings')) {
                $this->assertDateOpen((int) $actor->restaurant_id, $kitchen->id, $payload['business_date']);
            }

            $source = $this->resolveMainStoreLocation((int) $actor->restaurant_id);
            $destination = InventoryLocation::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $kitchen->inventory_location_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            if ($source->id === $destination->id) {
                throw ValidationException::withMessages([
                    'kitchen_id' => 'Kitchen location cannot be the same as the Main Store location.',
                ]);
            }

            $lines = $this->normalizeLines($actor, $source, $payload['items'] ?? []);
            $assignment = KitchenStockAssignment::create([
                'restaurant_id' => $actor->restaurant_id,
                'kitchen_id' => $kitchen->id,
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'assignment_number' => 'TMP-'.Str::random(16),
                'slip_number' => 'TMP-'.Str::random(16),
                'business_date' => $payload['business_date'],
                'status' => 'confirmed',
                'idempotency_key' => $payload['idempotency_key'],
                'notes' => $payload['notes'] ?? null,
                'created_by' => $actor->id,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            $assignment->update([
                'assignment_number' => sprintf('KSA%06d', $assignment->id),
                'slip_number' => sprintf('MIS%06d', $assignment->id),
            ]);

            foreach ($lines as $index => $line) {
                $transferKey = 'kitchen-assign:'.$assignment->id.':line:'.$line['inventory_item_id'].':'.$index;
                $this->stock->transfer(
                    $actor,
                    $line['item'],
                    $source,
                    $destination,
                    $line['base_quantity'],
                    $transferKey,
                    $payload['business_date'].' 12:00:00',
                    'Kitchen material issue '.$assignment->fresh()->assignment_number,
                );

                $transferId = DB::table('inventory_stock_transfers')
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->where('idempotency_key', $transferKey)
                    ->value('id');

                KitchenStockAssignmentItem::create([
                    'restaurant_id' => $actor->restaurant_id,
                    'assignment_id' => $assignment->id,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'unit_id' => $line['unit_id'],
                    'quantity' => $line['quantity'],
                    'base_quantity' => $line['base_quantity'],
                    'available_quantity_snapshot' => $line['available_quantity_snapshot'],
                    'stock_transfer_id' => $transferId,
                    'line_no' => $index + 1,
                    'notes' => $line['notes'],
                ]);
            }

            $this->recordHistory($actor, $assignment, 'confirmed', null, 'confirmed', [
                'line_count' => count($lines),
                'kitchen_id' => $kitchen->id,
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
            ]);

            return $assignment->fresh()->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
        });
    }

    public function reverseAssignment(User $actor, KitchenStockAssignment $assignment, string $reason, string $idempotencyKey): KitchenStockAssignment
    {
        abort_unless((int) $actor->restaurant_id === (int) $assignment->restaurant_id, 404);

        return DB::transaction(function () use ($actor, $assignment, $reason, $idempotencyKey): KitchenStockAssignment {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $locked = KitchenStockAssignment::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->reversal_idempotency_key === $idempotencyKey && $locked->isReversed()) {
                return $locked->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
            }

            if ($locked->isReversed()) {
                throw ValidationException::withMessages([
                    'assignment' => 'This material issue has already been reversed.',
                ]);
            }

            if (! $locked->isConfirmed()) {
                throw ValidationException::withMessages([
                    'assignment' => 'Only confirmed kitchen stock assignments can be reversed.',
                ]);
            }

            $source = InventoryLocation::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $locked->destination_location_id)
                ->lockForUpdate()
                ->firstOrFail();
            $destination = InventoryLocation::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $locked->source_location_id)
                ->lockForUpdate()
                ->firstOrFail();

            $items = KitchenStockAssignmentItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('assignment_id', $locked->id)
                ->orderBy('line_no')
                ->lockForUpdate()
                ->get();

            foreach ($items as $line) {
                $item = InventoryItem::query()
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->findOrFail((int) $line->inventory_item_id);
                $available = BigDecimal::of($this->availableBaseQuantity($item, $source));
                $needed = BigDecimal::of((string) $line->base_quantity);
                if ($available->isLessThan($needed)) {
                    throw ValidationException::withMessages([
                        'assignment' => "Kitchen stock for {$item->name} is insufficient to reverse this issue. Available {$available->__toString()}, required {$needed->__toString()}.",
                    ]);
                }
            }

            foreach ($items as $line) {
                $item = InventoryItem::query()
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->findOrFail((int) $line->inventory_item_id);
                $transferKey = 'kitchen-assign-reverse:'.$locked->id.':line:'.$line->id;
                $this->stock->transfer(
                    $actor,
                    $item,
                    $source,
                    $destination,
                    (string) $line->base_quantity,
                    $transferKey,
                    now()->toDateTimeString(),
                    'Reversal of material issue '.$locked->assignment_number,
                );
                $transferId = DB::table('inventory_stock_transfers')
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->where('idempotency_key', $transferKey)
                    ->value('id');
                $line->update(['reversal_stock_transfer_id' => $transferId]);
            }

            $locked->update([
                'status' => 'reversed',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => $reason,
                'reversal_idempotency_key' => $idempotencyKey,
            ]);

            $this->recordHistory($actor, $locked, 'reversed', 'confirmed', 'reversed', [
                'reason' => $reason,
                'line_count' => $items->count(),
            ]);

            return $locked->fresh()->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
        });
    }

    /**
     * @param  list<array{inventory_item_id:int|string,unit_id:int|string,quantity:mixed,notes?:?string}>  $items
     * @return list<array{inventory_item_id:int,unit_id:int,quantity:string,base_quantity:string,available_quantity_snapshot:string,notes:?string,item:InventoryItem}>
     */
    private function normalizeLines(User $actor, InventoryLocation $source, array $items): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one raw material line.']);
        }

        $normalized = [];
        $seen = [];
        foreach (array_values($items) as $index => $row) {
            $itemId = (int) ($row['inventory_item_id'] ?? 0);
            $unitId = (int) ($row['unit_id'] ?? 0);
            $quantity = (string) ($row['quantity'] ?? '');
            if ($itemId <= 0 || $unitId <= 0) {
                throw ValidationException::withMessages(["items.$index.inventory_item_id" => 'Each line needs an inventory item and unit.']);
            }
            if (isset($seen[$itemId])) {
                throw ValidationException::withMessages(["items.$index.inventory_item_id" => 'Duplicate items are not allowed in one assignment. Combine quantities instead.']);
            }
            $seen[$itemId] = true;

            $item = InventoryItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('status', 'active')
                ->findOrFail($itemId);

            try {
                $amount = BigDecimal::of($quantity);
            } catch (\Throwable) {
                throw ValidationException::withMessages(["items.$index.quantity" => 'Enter a valid quantity.']);
            }
            if ($amount->isLessThanOrEqualTo(0)) {
                throw ValidationException::withMessages(["items.$index.quantity" => 'Quantity must be greater than zero.']);
            }

            $baseQuantity = $this->stock->convertQuantity(
                (int) $actor->restaurant_id,
                $amount->toScale(6, RoundingMode::HALF_UP)->__toString(),
                $unitId,
                (int) $item->base_unit_id,
            );
            $available = $this->availableBaseQuantity($item, $source);
            if (BigDecimal::of($available)->isLessThan(BigDecimal::of($baseQuantity))) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => "Insufficient Main Store stock for {$item->name}. Available {$available} {$item->baseUnit?->abbreviation}.",
                ]);
            }

            $normalized[] = [
                'inventory_item_id' => $itemId,
                'unit_id' => $unitId,
                'quantity' => $amount->toScale(6, RoundingMode::HALF_UP)->__toString(),
                'base_quantity' => $baseQuantity,
                'available_quantity_snapshot' => $available,
                'notes' => isset($row['notes']) ? (string) $row['notes'] : null,
                'item' => $item->loadMissing('baseUnit'),
            ];
        }

        return $normalized;
    }

    private function recordHistory(
        User $actor,
        KitchenStockAssignment $assignment,
        string $event,
        ?string $fromStatus,
        ?string $toStatus,
        array $details = [],
    ): void {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        $superAdmin = $admin instanceof SuperAdmin ? $admin : null;

        KitchenStockAssignmentHistory::create([
            'restaurant_id' => $assignment->restaurant_id,
            'assignment_id' => $assignment->id,
            'actor_id' => $superAdmin?->id ?? $actor->id,
            'actor_type' => $superAdmin ? 'super_admin' : 'restaurant_owner',
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'details' => $details,
            'occurred_at' => now(),
        ]);
    }
}
