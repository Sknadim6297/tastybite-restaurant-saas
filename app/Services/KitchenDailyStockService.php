<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\KitchenDailyClosing;
use App\Models\KitchenDailyClosingHistory;
use App\Models\KitchenDailyClosingItem;
use App\Models\KitchenDailyConsumption;
use App\Models\KitchenDailyConsumptionHistory;
use App\Models\KitchenDailyConsumptionItem;
use App\Models\KitchenStockReturn;
use App\Models\KitchenStockReturnHistory;
use App\Models\KitchenStockReturnItem;
use App\Models\KitchenWastageRecord;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KitchenDailyStockService
{
    public const WASTAGE_REASONS = [
        'spoilage',
        'expired',
        'cooking_damage',
        'preparation_waste',
        'storage_damage',
        'other',
    ];

    public function __construct(
        private readonly InventoryStockService $stock,
        private readonly KitchenStockAssignmentService $assignments,
    ) {}

    public function assertKitchenOpen(int $restaurantId, int $kitchenId, string $businessDate): void
    {
        $closed = KitchenDailyClosing::query()
            ->where('restaurant_id', $restaurantId)
            ->where('kitchen_id', $kitchenId)
            ->whereDate('business_date', $businessDate)
            ->where('status', 'confirmed')
            ->exists();

        if ($closed) {
            throw ValidationException::withMessages([
                'business_date' => 'This kitchen business date is already closed. Reopen the closing before posting new stock activity.',
            ]);
        }
    }

    public function availableBaseQuantity(InventoryItem $item, InventoryLocation $location): string
    {
        return $this->assignments->availableBaseQuantity($item, $location);
    }

    public function confirmConsumption(User $actor, array $payload): KitchenDailyConsumption
    {
        return DB::transaction(function () use ($actor, $payload): KitchenDailyConsumption {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = KitchenDailyConsumption::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing->load(['items.item.baseUnit', 'items.unit', 'kitchen']);
            }

            $kitchen = $this->activeKitchen($actor, (int) $payload['kitchen_id']);
            $this->assertKitchenOpen((int) $actor->restaurant_id, $kitchen->id, $payload['business_date']);
            $location = $this->kitchenLocation($actor, $kitchen);

            $lines = $this->normalizeOutboundLines($actor, $location, $payload['items'] ?? [], 'consumption');
            $consumption = KitchenDailyConsumption::create([
                'restaurant_id' => $actor->restaurant_id,
                'kitchen_id' => $kitchen->id,
                'location_id' => $location->id,
                'consumption_number' => 'TMP-'.Str::random(12),
                'business_date' => $payload['business_date'],
                'status' => 'confirmed',
                'idempotency_key' => $payload['idempotency_key'],
                'notes' => $payload['notes'] ?? null,
                'created_by' => $actor->id,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);
            $consumption->update(['consumption_number' => sprintf('KDC%06d', $consumption->id)]);

            foreach ($lines as $index => $line) {
                $movements = $this->stock->issue(
                    $actor,
                    $line['item'],
                    $location,
                    $line['base_quantity'],
                    'kitchen_consumption',
                    'kitchen-consumption:'.$consumption->id.':line:'.$line['inventory_item_id'].':'.$index,
                    [
                        'batch_id' => $line['batch_id'],
                        'source_type' => 'kitchen_consumption',
                        'source_id' => $consumption->id,
                        'reference' => $consumption->fresh()->consumption_number,
                        'occurred_at' => $payload['business_date'].' 12:00:00',
                        'notes' => $line['remarks'] ?? ($payload['notes'] ?? null),
                    ],
                );
                $lineCost = BigDecimal::zero();
                $unitCost = BigDecimal::zero();
                foreach ($movements as $movement) {
                    $lineCost = $lineCost->plus((string) $movement->value);
                    $unitCost = BigDecimal::of((string) $movement->unit_cost);
                }
                KitchenDailyConsumptionItem::create([
                    'restaurant_id' => $actor->restaurant_id,
                    'consumption_id' => $consumption->id,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'unit_id' => $line['unit_id'],
                    'batch_id' => $line['batch_id'],
                    'quantity' => $line['quantity'],
                    'base_quantity' => $line['base_quantity'],
                    'available_quantity_snapshot' => $line['available_quantity_snapshot'],
                    'unit_cost' => $unitCost->abs()->toScale(6, RoundingMode::HALF_UP)->__toString(),
                    'line_cost' => $lineCost->abs()->toScale(6, RoundingMode::HALF_UP)->__toString(),
                    'movement_id' => $movements[0]->id ?? null,
                    'line_no' => $index + 1,
                    'remarks' => $line['remarks'],
                ]);
            }

            $this->history($actor, 'kitchen_daily_consumption_histories', 'consumption_id', $consumption->id, 'confirmed', null, 'confirmed', [
                'line_count' => count($lines),
            ]);

            return $consumption->fresh()->load(['items.item.baseUnit', 'items.unit', 'kitchen']);
        });
    }

    public function reverseConsumption(User $actor, KitchenDailyConsumption $consumption, string $reason, string $idempotencyKey): KitchenDailyConsumption
    {
        abort_unless((int) $actor->restaurant_id === (int) $consumption->restaurant_id, 404);

        return DB::transaction(function () use ($actor, $consumption, $reason, $idempotencyKey): KitchenDailyConsumption {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $locked = KitchenDailyConsumption::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $consumption->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->reversal_idempotency_key === $idempotencyKey && $locked->status === 'reversed') {
                return $locked->load(['items.item.baseUnit', 'items.unit', 'kitchen']);
            }
            if ($locked->status === 'reversed') {
                throw ValidationException::withMessages(['consumption' => 'This consumption entry is already reversed.']);
            }
            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages(['consumption' => 'Only confirmed consumption entries can be reversed.']);
            }
            $this->assertKitchenOpen((int) $actor->restaurant_id, (int) $locked->kitchen_id, $locked->business_date->toDateString());

            foreach ($locked->items()->orderBy('line_no')->get() as $line) {
                if (! $line->movement_id) {
                    continue;
                }
                $movement = \App\Models\InventoryMovement::query()
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->findOrFail($line->movement_id);
                $this->stock->reverseIssue(
                    $actor,
                    $movement,
                    'kitchen-consumption-reverse:'.$locked->id.':line:'.$line->id.':'.$idempotencyKey,
                );
            }

            $locked->update([
                'status' => 'reversed',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => $reason,
                'reversal_idempotency_key' => $idempotencyKey,
            ]);
            $this->history($actor, 'kitchen_daily_consumption_histories', 'consumption_id', $locked->id, 'reversed', 'confirmed', 'reversed', [
                'reason' => $reason,
            ]);

            return $locked->fresh()->load(['items.item.baseUnit', 'items.unit', 'kitchen']);
        });
    }

    public function confirmReturn(User $actor, array $payload): KitchenStockReturn
    {
        return DB::transaction(function () use ($actor, $payload): KitchenStockReturn {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = KitchenStockReturn::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
            }

            $kitchen = $this->activeKitchen($actor, (int) $payload['kitchen_id']);
            $this->assertKitchenOpen((int) $actor->restaurant_id, $kitchen->id, $payload['business_date']);
            $source = $this->kitchenLocation($actor, $kitchen);
            $destination = $this->assignments->resolveMainStoreLocation((int) $actor->restaurant_id);
            $lines = $this->normalizeOutboundLines($actor, $source, $payload['items'] ?? [], 'return');

            $return = KitchenStockReturn::create([
                'restaurant_id' => $actor->restaurant_id,
                'kitchen_id' => $kitchen->id,
                'source_location_id' => $source->id,
                'destination_location_id' => $destination->id,
                'return_number' => 'TMP-'.Str::random(12),
                'business_date' => $payload['business_date'],
                'status' => 'confirmed',
                'idempotency_key' => $payload['idempotency_key'],
                'reason' => $payload['reason'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'returned_by' => $actor->id,
                'received_by' => $payload['received_by'] ?? $actor->id,
                'confirmed_at' => now(),
            ]);
            $return->update(['return_number' => sprintf('KSR%06d', $return->id)]);

            foreach ($lines as $index => $line) {
                $key = 'kitchen-return:'.$return->id.':line:'.$line['inventory_item_id'].':'.$index;
                $this->stock->transfer(
                    $actor,
                    $line['item'],
                    $source,
                    $destination,
                    $line['base_quantity'],
                    $key,
                    $payload['business_date'].' 12:00:00',
                    'Kitchen stock return '.$return->fresh()->return_number,
                );
                $transferId = DB::table('inventory_stock_transfers')
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->where('idempotency_key', $key)
                    ->value('id');
                KitchenStockReturnItem::create([
                    'restaurant_id' => $actor->restaurant_id,
                    'return_id' => $return->id,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'unit_id' => $line['unit_id'],
                    'batch_id' => $line['batch_id'],
                    'quantity' => $line['quantity'],
                    'base_quantity' => $line['base_quantity'],
                    'available_quantity_snapshot' => $line['available_quantity_snapshot'],
                    'stock_transfer_id' => $transferId,
                    'line_no' => $index + 1,
                    'notes' => $line['remarks'],
                ]);
            }

            $this->history($actor, 'kitchen_stock_return_histories', 'return_id', $return->id, 'confirmed', null, 'confirmed', [
                'line_count' => count($lines),
            ]);

            return $return->fresh()->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);
        });
    }

    public function recordWastage(User $actor, array $payload): KitchenWastageRecord
    {
        return DB::transaction(function () use ($actor, $payload): KitchenWastageRecord {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = KitchenWastageRecord::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing->load(['item.baseUnit', 'unit', 'kitchen', 'location']);
            }

            $kitchen = $this->activeKitchen($actor, (int) $payload['kitchen_id']);
            $this->assertKitchenOpen((int) $actor->restaurant_id, $kitchen->id, $payload['business_date']);
            $location = $this->kitchenLocation($actor, $kitchen);
            $item = InventoryItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('status', 'active')
                ->findOrFail((int) $payload['inventory_item_id']);

            $baseQuantity = $this->stock->convertQuantity(
                (int) $actor->restaurant_id,
                (string) $payload['quantity'],
                (int) $payload['unit_id'],
                (int) $item->base_unit_id,
            );
            $available = $this->availableBaseQuantity($item, $location);
            if (BigDecimal::of($available)->isLessThan(BigDecimal::of($baseQuantity))) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient kitchen stock for {$item->name}. Available {$available}.",
                ]);
            }

            $record = KitchenWastageRecord::create([
                'restaurant_id' => $actor->restaurant_id,
                'kitchen_id' => $kitchen->id,
                'location_id' => $location->id,
                'inventory_item_id' => $item->id,
                'unit_id' => (int) $payload['unit_id'],
                'batch_id' => $payload['batch_id'] ?? null,
                'wastage_number' => 'TMP-'.Str::random(12),
                'business_date' => $payload['business_date'],
                'quantity' => BigDecimal::of((string) $payload['quantity'])->toScale(6, RoundingMode::HALF_UP)->__toString(),
                'base_quantity' => $baseQuantity,
                'cost' => '0',
                'reason' => $payload['reason'],
                'idempotency_key' => $payload['idempotency_key'],
                'recorded_by' => $actor->id,
                'wasted_at' => $payload['wasted_at'] ?? ($payload['business_date'].' 12:00:00'),
                'notes' => $payload['notes'] ?? null,
            ]);
            $record->update(['wastage_number' => sprintf('KWS%06d', $record->id)]);

            $movements = $this->stock->issue(
                $actor,
                $item,
                $location,
                $baseQuantity,
                'wastage',
                'kitchen-wastage:'.$payload['idempotency_key'],
                [
                    'batch_id' => $payload['batch_id'] ?? null,
                    'source_type' => 'kitchen_wastage',
                    'source_id' => $record->id,
                    'reference' => $record->fresh()->wastage_number,
                    'reason' => $payload['reason'],
                    'occurred_at' => $record->wasted_at?->toDateTimeString(),
                    'notes' => $payload['notes'] ?? null,
                ],
            );
            $cost = BigDecimal::zero();
            foreach ($movements as $movement) {
                $cost = $cost->plus((string) $movement->value);
            }
            $record->update([
                'movement_id' => $movements[0]->id ?? null,
                'cost' => $cost->abs()->toScale(6, RoundingMode::HALF_UP)->__toString(),
            ]);

            return $record->fresh()->load(['item.baseUnit', 'unit', 'kitchen', 'location']);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildClosingSheet(User $actor, RestaurantKitchen $kitchen, string $businessDate): array
    {
        $location = $this->kitchenLocation($actor, $kitchen);
        $date = CarbonImmutable::parse($businessDate)->toDateString();
        $itemIds = $this->relevantItemIds((int) $actor->restaurant_id, $kitchen->id, $location->id, $date);
        $rows = [];

        foreach ($itemIds as $itemId) {
            $item = InventoryItem::query()->where('restaurant_id', $actor->restaurant_id)->with('baseUnit')->findOrFail($itemId);
            $opening = $this->openingQuantity((int) $actor->restaurant_id, $kitchen->id, $location->id, $itemId, $date);
            $assigned = $this->sumAssigned((int) $actor->restaurant_id, $kitchen->id, $itemId, $date);
            $consumed = $this->sumConsumed((int) $actor->restaurant_id, $kitchen->id, $itemId, $date);
            $wastage = $this->sumWastage((int) $actor->restaurant_id, $kitchen->id, $itemId, $date);
            $returned = $this->sumReturned((int) $actor->restaurant_id, $kitchen->id, $itemId, $date);
            $adjustment = $this->sumAdjustments((int) $actor->restaurant_id, $location->id, $itemId, $date);

            $classified = BigDecimal::of($assigned)
                ->minus($consumed)
                ->minus($wastage)
                ->minus($returned)
                ->plus($adjustment);
            $ledgerNet = $this->ledgerNet((int) $actor->restaurant_id, $location->id, $itemId, $date);
            $otherNet = BigDecimal::of($ledgerNet)->minus($classified);
            $otherIn = $otherNet->isGreaterThan(0)
                ? $otherNet->toScale(6, RoundingMode::HALF_UP)->__toString()
                : '0.000000';
            $otherOut = $otherNet->isLessThan(0)
                ? $otherNet->abs()->toScale(6, RoundingMode::HALF_UP)->__toString()
                : '0.000000';

            $expected = BigDecimal::of($opening)
                ->plus($ledgerNet)
                ->toScale(6, RoundingMode::HALF_UP);

            $unitCost = (string) (DB::table('inventory_stock_balances')
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('inventory_item_id', $itemId)
                ->where('location_id', $location->id)
                ->value('average_unit_cost') ?? $item->standard_cost ?? '0');

            $rows[] = [
                'inventory_item_id' => $itemId,
                'item_name' => $item->name,
                'item_code' => $item->item_code,
                'unit' => $item->baseUnit?->abbreviation,
                'opening_quantity' => $opening,
                'assigned_quantity' => $assigned,
                'other_in_quantity' => $otherIn,
                'consumed_quantity' => $consumed,
                'wastage_quantity' => $wastage,
                'returned_quantity' => $returned,
                'other_out_quantity' => $otherOut,
                'adjustment_quantity' => $adjustment,
                'expected_closing_quantity' => $expected->__toString(),
                'actual_closing_quantity' => $expected->__toString(),
                'variance_quantity' => '0.000000',
                'unit_cost' => BigDecimal::of($unitCost)->toScale(6, RoundingMode::HALF_UP)->__toString(),
                'closing_value' => $expected->multipliedBy($unitCost)->toScale(6, RoundingMode::HALF_UP)->__toString(),
            ];
        }

        return $rows;
    }

    public function saveDraftClosing(User $actor, array $payload): KitchenDailyClosing
    {
        return DB::transaction(function () use ($actor, $payload): KitchenDailyClosing {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existing) {
                return $existing->load(['items.item.baseUnit', 'kitchen']);
            }

            $kitchen = $this->activeKitchen($actor, (int) $payload['kitchen_id']);
            $location = $this->kitchenLocation($actor, $kitchen);
            $date = $payload['business_date'];

            $confirmed = KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('kitchen_id', $kitchen->id)
                ->whereDate('business_date', $date)
                ->where('status', 'confirmed')
                ->exists();
            if ($confirmed) {
                throw ValidationException::withMessages([
                    'business_date' => 'A confirmed closing already exists for this kitchen and date.',
                ]);
            }

            KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('kitchen_id', $kitchen->id)
                ->whereDate('business_date', $date)
                ->where('status', 'draft')
                ->delete();

            $sheet = $this->buildClosingSheet($actor, $kitchen, $date);
            $actuals = collect($payload['items'] ?? [])->keyBy(fn ($row) => (int) ($row['inventory_item_id'] ?? 0));

            $closing = KitchenDailyClosing::create([
                'restaurant_id' => $actor->restaurant_id,
                'kitchen_id' => $kitchen->id,
                'location_id' => $location->id,
                'closing_number' => 'TMP-'.Str::random(12),
                'business_date' => $date,
                'status' => 'draft',
                'idempotency_key' => $payload['idempotency_key'],
                'notes' => $payload['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
            $closing->update(['closing_number' => sprintf('KCL%06d', $closing->id)]);

            foreach ($sheet as $row) {
                $actualInput = $actuals->get($row['inventory_item_id']);
                $actual = isset($actualInput['actual_closing_quantity'])
                    ? BigDecimal::of((string) $actualInput['actual_closing_quantity'])->toScale(6, RoundingMode::HALF_UP)
                    : BigDecimal::of($row['expected_closing_quantity']);
                $expected = BigDecimal::of($row['expected_closing_quantity']);
                $variance = $actual->minus($expected)->toScale(6, RoundingMode::HALF_UP);
                $unitCost = BigDecimal::of($row['unit_cost']);

                KitchenDailyClosingItem::create([
                    'restaurant_id' => $actor->restaurant_id,
                    'closing_id' => $closing->id,
                    'inventory_item_id' => $row['inventory_item_id'],
                    'opening_quantity' => $row['opening_quantity'],
                    'assigned_quantity' => $row['assigned_quantity'],
                    'other_in_quantity' => $row['other_in_quantity'],
                    'consumed_quantity' => $row['consumed_quantity'],
                    'wastage_quantity' => $row['wastage_quantity'],
                    'returned_quantity' => $row['returned_quantity'],
                    'other_out_quantity' => $row['other_out_quantity'],
                    'adjustment_quantity' => $row['adjustment_quantity'],
                    'expected_closing_quantity' => $expected->__toString(),
                    'actual_closing_quantity' => $actual->__toString(),
                    'variance_quantity' => $variance->__toString(),
                    'unit_cost' => $unitCost->__toString(),
                    'closing_value' => $actual->multipliedBy($unitCost)->toScale(6, RoundingMode::HALF_UP)->__toString(),
                    'variance_reason' => $actualInput['variance_reason'] ?? null,
                ]);
            }

            $this->history($actor, 'kitchen_daily_closing_histories', 'closing_id', $closing->id, 'drafted', null, 'draft', [
                'line_count' => count($sheet),
            ]);

            return $closing->fresh()->load(['items.item.baseUnit', 'kitchen']);
        });
    }

    public function confirmClosing(User $actor, KitchenDailyClosing $closing, array $payload = []): KitchenDailyClosing
    {
        abort_unless((int) $actor->restaurant_id === (int) $closing->restaurant_id, 404);

        return DB::transaction(function () use ($actor, $closing, $payload): KitchenDailyClosing {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $locked = KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $closing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'confirmed') {
                return $locked->load(['items.item.baseUnit', 'kitchen']);
            }
            if ($locked->status !== 'draft') {
                throw ValidationException::withMessages(['closing' => 'Only draft closings can be confirmed.']);
            }

            $duplicate = KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('kitchen_id', $locked->kitchen_id)
                ->whereDate('business_date', $locked->business_date)
                ->where('status', 'confirmed')
                ->where('id', '!=', $locked->id)
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'closing' => 'Another confirmed closing already exists for this kitchen and date.',
                ]);
            }

            $location = InventoryLocation::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->findOrFail($locked->location_id);

            foreach ($locked->items()->get() as $line) {
                $actual = BigDecimal::of((string) $line->actual_closing_quantity);
                $expected = BigDecimal::of((string) $line->expected_closing_quantity);
                $variance = $actual->minus($expected);
                if ($variance->isZero()) {
                    continue;
                }
                if (blank($line->variance_reason) && blank($payload['items'][$line->inventory_item_id]['variance_reason'] ?? null)) {
                    throw ValidationException::withMessages([
                        'items.'.$line->inventory_item_id.'.variance_reason' => 'A variance reason is required for physical stock differences.',
                    ]);
                }
                $reason = $line->variance_reason
                    ?? $payload['items'][$line->inventory_item_id]['variance_reason']
                    ?? 'physical_count';
                $item = InventoryItem::query()->where('restaurant_id', $actor->restaurant_id)->findOrFail($line->inventory_item_id);
                $adjKey = 'kitchen-closing-adj:'.$locked->id.':item:'.$line->inventory_item_id;
                $this->stock->adjust(
                    $actor,
                    $item,
                    $location,
                    $actual->__toString(),
                    'physical_count',
                    $adjKey,
                    $locked->business_date->toDateString().' 23:59:00',
                    $reason,
                    'KCA',
                );
                $adjustmentId = DB::table('inventory_adjustments')
                    ->where('restaurant_id', $actor->restaurant_id)
                    ->where('idempotency_key', $adjKey)
                    ->value('id');
                $line->update([
                    'variance_reason' => $reason,
                    'adjustment_id' => $adjustmentId,
                    'variance_quantity' => $variance->toScale(6, RoundingMode::HALF_UP)->__toString(),
                    'closing_value' => $actual->multipliedBy((string) $line->unit_cost)->toScale(6, RoundingMode::HALF_UP)->__toString(),
                ]);
            }

            $locked->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
                'notes' => $payload['notes'] ?? $locked->notes,
            ]);
            $this->history($actor, 'kitchen_daily_closing_histories', 'closing_id', $locked->id, 'confirmed', 'draft', 'confirmed', []);

            return $locked->fresh()->load(['items.item.baseUnit', 'kitchen', 'histories']);
        });
    }

    public function reopenClosing(User $actor, KitchenDailyClosing $closing, string $reason): KitchenDailyClosing
    {
        abort_unless((int) $actor->restaurant_id === (int) $closing->restaurant_id, 404);

        return DB::transaction(function () use ($actor, $closing, $reason): KitchenDailyClosing {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $locked = KitchenDailyClosing::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('id', $closing->id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages(['closing' => 'Only confirmed closings can be reopened.']);
            }
            $locked->update([
                'status' => 'reopened',
                'reopened_by' => $actor->id,
                'reopened_at' => now(),
                'reopen_reason' => $reason,
            ]);
            $this->history($actor, 'kitchen_daily_closing_histories', 'closing_id', $locked->id, 'reopened', 'confirmed', 'reopened', [
                'reason' => $reason,
            ]);

            return $locked->fresh()->load(['items.item.baseUnit', 'kitchen', 'histories']);
        });
    }

    public function openingQuantity(int $restaurantId, int $kitchenId, int $locationId, int $itemId, string $businessDate): string
    {
        $previous = KitchenDailyClosing::query()
            ->where('restaurant_id', $restaurantId)
            ->where('kitchen_id', $kitchenId)
            ->where('status', 'confirmed')
            ->whereDate('business_date', '<', $businessDate)
            ->orderByDesc('business_date')
            ->first();

        if ($previous) {
            $qty = KitchenDailyClosingItem::query()
                ->where('closing_id', $previous->id)
                ->where('inventory_item_id', $itemId)
                ->value('actual_closing_quantity');
            if ($qty !== null) {
                return BigDecimal::of((string) $qty)->toScale(6, RoundingMode::HALF_UP)->__toString();
            }
        }

        // Reconstruct start-of-day quantity from current balance minus today's ledger net.
        $current = BigDecimal::of((string) (DB::table('inventory_stock_balances')
            ->where('restaurant_id', $restaurantId)
            ->where('inventory_item_id', $itemId)
            ->where('location_id', $locationId)
            ->value('quantity') ?? '0'));

        $in = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $businessDate)
            ->sum('quantity_in');
        $out = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $businessDate)
            ->sum('quantity_out');
        $netToday = BigDecimal::of((string) ($in ?: '0'))->minus((string) ($out ?: '0'));

        return $current->minus($netToday)->toScale(6, RoundingMode::HALF_UP)->__toString();
    }

    private function relevantItemIds(int $restaurantId, int $kitchenId, int $locationId, string $date): array
    {
        $ids = collect();
        $ids = $ids->merge(DB::table('kitchen_stock_assignment_items as i')
            ->join('kitchen_stock_assignments as a', 'a.id', '=', 'i.assignment_id')
            ->where('a.restaurant_id', $restaurantId)->where('a.kitchen_id', $kitchenId)
            ->where('a.status', 'confirmed')->whereDate('a.business_date', $date)
            ->pluck('i.inventory_item_id'));
        $ids = $ids->merge(DB::table('kitchen_daily_consumption_items as i')
            ->join('kitchen_daily_consumptions as c', 'c.id', '=', 'i.consumption_id')
            ->where('c.restaurant_id', $restaurantId)->where('c.kitchen_id', $kitchenId)
            ->where('c.status', 'confirmed')->whereDate('c.business_date', $date)
            ->pluck('i.inventory_item_id'));
        $ids = $ids->merge(DB::table('kitchen_wastage_records')
            ->where('restaurant_id', $restaurantId)->where('kitchen_id', $kitchenId)
            ->whereDate('business_date', $date)->pluck('inventory_item_id'));
        $ids = $ids->merge(DB::table('kitchen_stock_return_items as i')
            ->join('kitchen_stock_returns as r', 'r.id', '=', 'i.return_id')
            ->where('r.restaurant_id', $restaurantId)->where('r.kitchen_id', $kitchenId)
            ->where('r.status', 'confirmed')->whereDate('r.business_date', $date)
            ->pluck('i.inventory_item_id'));
        $ids = $ids->merge(DB::table('inventory_stock_balances')
            ->where('restaurant_id', $restaurantId)->where('location_id', $locationId)
            ->where('quantity', '!=', 0)->pluck('inventory_item_id'));

        $previous = KitchenDailyClosing::query()
            ->where('restaurant_id', $restaurantId)->where('kitchen_id', $kitchenId)
            ->where('status', 'confirmed')->whereDate('business_date', '<', $date)
            ->orderByDesc('business_date')->first();
        if ($previous) {
            $ids = $ids->merge(
                KitchenDailyClosingItem::query()->where('closing_id', $previous->id)
                    ->where('actual_closing_quantity', '!=', 0)
                    ->pluck('inventory_item_id')
            );
        }

        return $ids->filter()->unique()->sort()->values()->all();
    }

    private function sumAssigned(int $restaurantId, int $kitchenId, int $itemId, string $date): string
    {
        $qty = DB::table('kitchen_stock_assignment_items as i')
            ->join('kitchen_stock_assignments as a', 'a.id', '=', 'i.assignment_id')
            ->where('a.restaurant_id', $restaurantId)->where('a.kitchen_id', $kitchenId)
            ->where('a.status', 'confirmed')->whereDate('a.business_date', $date)
            ->where('i.inventory_item_id', $itemId)
            ->sum('i.base_quantity');

        return BigDecimal::of((string) ($qty ?: '0'))->toScale(6, RoundingMode::HALF_UP)->__toString();
    }

    private function sumConsumed(int $restaurantId, int $kitchenId, int $itemId, string $date): string
    {
        $qty = DB::table('kitchen_daily_consumption_items as i')
            ->join('kitchen_daily_consumptions as c', 'c.id', '=', 'i.consumption_id')
            ->where('c.restaurant_id', $restaurantId)->where('c.kitchen_id', $kitchenId)
            ->where('c.status', 'confirmed')->whereDate('c.business_date', $date)
            ->where('i.inventory_item_id', $itemId)
            ->sum('i.base_quantity');

        return BigDecimal::of((string) ($qty ?: '0'))->toScale(6, RoundingMode::HALF_UP)->__toString();
    }

    private function sumWastage(int $restaurantId, int $kitchenId, int $itemId, string $date): string
    {
        $qty = DB::table('kitchen_wastage_records')
            ->where('restaurant_id', $restaurantId)->where('kitchen_id', $kitchenId)
            ->whereDate('business_date', $date)->where('inventory_item_id', $itemId)
            ->sum('base_quantity');

        return BigDecimal::of((string) ($qty ?: '0'))->toScale(6, RoundingMode::HALF_UP)->__toString();
    }

    private function sumReturned(int $restaurantId, int $kitchenId, int $itemId, string $date): string
    {
        $qty = DB::table('kitchen_stock_return_items as i')
            ->join('kitchen_stock_returns as r', 'r.id', '=', 'i.return_id')
            ->where('r.restaurant_id', $restaurantId)->where('r.kitchen_id', $kitchenId)
            ->where('r.status', 'confirmed')->whereDate('r.business_date', $date)
            ->where('i.inventory_item_id', $itemId)
            ->sum('i.base_quantity');

        return BigDecimal::of((string) ($qty ?: '0'))->toScale(6, RoundingMode::HALF_UP)->__toString();
    }

    private function ledgerNet(int $restaurantId, int $locationId, int $itemId, string $date): string
    {
        $in = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $date)
            ->sum('quantity_in');
        $out = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $date)
            ->sum('quantity_out');

        return BigDecimal::of((string) ($in ?: '0'))
            ->minus((string) ($out ?: '0'))
            ->toScale(6, RoundingMode::HALF_UP)
            ->__toString();
    }

    private function sumAdjustments(int $restaurantId, int $locationId, int $itemId, string $date): string
    {
        $in = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $date)
            ->where('movement_type', 'adjustment_in')
            ->sum('quantity_in');
        $out = DB::table('inventory_movements')
            ->where('restaurant_id', $restaurantId)
            ->where('location_id', $locationId)
            ->where('inventory_item_id', $itemId)
            ->whereDate('occurred_at', $date)
            ->where('movement_type', 'adjustment_out')
            ->sum('quantity_out');

        return BigDecimal::of((string) ($in ?: '0'))
            ->minus((string) ($out ?: '0'))
            ->toScale(6, RoundingMode::HALF_UP)
            ->__toString();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalizeOutboundLines(User $actor, InventoryLocation $location, array $items, string $context): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one inventory line.']);
        }

        $normalized = [];
        $seen = [];
        foreach (array_values($items) as $index => $row) {
            $itemId = (int) ($row['inventory_item_id'] ?? 0);
            $unitId = (int) ($row['unit_id'] ?? 0);
            if ($itemId <= 0 || $unitId <= 0) {
                throw ValidationException::withMessages(["items.$index.inventory_item_id" => 'Each line needs an item and unit.']);
            }
            if (isset($seen[$itemId])) {
                throw ValidationException::withMessages(["items.$index.inventory_item_id" => 'Duplicate items are not allowed. Combine quantities instead.']);
            }
            $seen[$itemId] = true;
            $item = InventoryItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('status', 'active')
                ->findOrFail($itemId);
            $amount = BigDecimal::of((string) ($row['quantity'] ?? '0'));
            if ($amount->isLessThanOrEqualTo(0)) {
                throw ValidationException::withMessages(["items.$index.quantity" => 'Quantity must be greater than zero.']);
            }
            $base = $this->stock->convertQuantity(
                (int) $actor->restaurant_id,
                $amount->toScale(6, RoundingMode::HALF_UP)->__toString(),
                $unitId,
                (int) $item->base_unit_id,
            );
            $available = $this->availableBaseQuantity($item, $location);
            if (BigDecimal::of($available)->isLessThan(BigDecimal::of($base))) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => "Insufficient kitchen stock for {$item->name}. Available {$available}.",
                ]);
            }
            $normalized[] = [
                'inventory_item_id' => $itemId,
                'unit_id' => $unitId,
                'batch_id' => isset($row['batch_id']) ? (int) $row['batch_id'] : null,
                'quantity' => $amount->toScale(6, RoundingMode::HALF_UP)->__toString(),
                'base_quantity' => $base,
                'available_quantity_snapshot' => $available,
                'remarks' => isset($row['remarks']) ? (string) $row['remarks'] : (isset($row['notes']) ? (string) $row['notes'] : null),
                'item' => $item->loadMissing('baseUnit'),
                'context' => $context,
            ];
        }

        return $normalized;
    }

    private function activeKitchen(User $actor, int $kitchenId): RestaurantKitchen
    {
        return RestaurantKitchen::query()
            ->where('restaurant_id', $actor->restaurant_id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->lockForUpdate()
            ->findOrFail($kitchenId);
    }

    private function kitchenLocation(User $actor, RestaurantKitchen $kitchen): InventoryLocation
    {
        return InventoryLocation::query()
            ->where('restaurant_id', $actor->restaurant_id)
            ->where('id', $kitchen->inventory_location_id)
            ->where('status', 'active')
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function history(
        User $actor,
        string $table,
        string $fk,
        int $fkId,
        string $event,
        ?string $from,
        ?string $to,
        array $details,
    ): void {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        $superAdmin = $admin instanceof SuperAdmin ? $admin : null;
        DB::table($table)->insert([
            'restaurant_id' => $actor->restaurant_id,
            $fk => $fkId,
            'actor_id' => $superAdmin?->id ?? $actor->id,
            'actor_type' => $superAdmin ? 'super_admin' : 'restaurant_owner',
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'details' => json_encode($details),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
