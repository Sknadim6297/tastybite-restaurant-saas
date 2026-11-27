<?php

namespace App\Services;

use App\Models\RestaurantAuditLog;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosKotItem;
use App\Models\RestaurantPosKotItemCancellation;
use App\Models\RestaurantPosKotStatusHistory;
use App\Models\RestaurantPosOrder;
use App\Models\RestaurantTable;
use App\Models\RestaurantTableOccupancy;
use App\Models\RestaurantTableStatusHistory;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KitchenTicketService
{
    public const STATUSES = [
        'pending',
        'accepted',
        'preparing',
        'ready',
        'served',
        'dispatched',
        'cancelled',
    ];

    public function allowedTransitions(RestaurantPosKot $kot, RestaurantPosOrder $order): array
    {
        if ($order->status === 'cancelled' || $kot->kitchen_status === 'cancelled') {
            return [];
        }

        return match ($kot->kitchen_status) {
            'pending' => ['accepted', 'cancelled'],
            'accepted' => ['preparing', 'cancelled'],
            'preparing' => ['ready', 'cancelled'],
            'ready' => match ($order->order_type ?: 'dine_in') {
                'delivery' => ['dispatched', 'cancelled'],
                default => ['served', 'cancelled'],
            },
            default => [],
        };
    }

    public function nextActionLabel(string $status, string $orderType): ?string
    {
        return match ($status) {
            'pending' => 'Accept',
            'accepted' => 'Start preparing',
            'preparing' => 'Mark ready',
            'ready' => $orderType === 'delivery' ? 'Mark dispatched' : 'Mark served',
            default => null,
        };
    }

    public function nextPrimaryStatus(RestaurantPosKot $kot, RestaurantPosOrder $order): ?string
    {
        $allowed = array_values(array_filter(
            $this->allowedTransitions($kot, $order),
            fn (string $status): bool => $status !== 'cancelled',
        ));

        return $allowed[0] ?? null;
    }

    public function transition(User $actor, RestaurantPosKot $kot, string $toStatus, ?string $reason = null): RestaurantPosKot
    {
        return DB::transaction(function () use ($actor, $kot, $toStatus, $reason): RestaurantPosKot {
            abort_unless(DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->exists(), 404);
            $locked = RestaurantPosKot::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->lockForUpdate()
                ->findOrFail($kot->id);
            $order = RestaurantPosOrder::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->lockForUpdate()
                ->findOrFail($locked->pos_order_id);

            if ($order->status === 'cancelled' || $locked->kitchen_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Cancelled kitchen tickets cannot continue preparation.',
                ]);
            }

            $allowed = $this->allowedTransitions($locked, $order);
            if (! in_array($toStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'That kitchen status transition is not allowed.',
                ]);
            }

            $from = $locked->kitchen_status;
            $timestampColumn = match ($toStatus) {
                'accepted' => 'accepted_at',
                'preparing' => 'preparing_at',
                'ready' => 'ready_at',
                'served' => 'served_at',
                'dispatched' => 'dispatched_at',
                'cancelled' => 'cancelled_at',
                default => null,
            };

            $updates = ['kitchen_status' => $toStatus];
            if ($timestampColumn) {
                $updates[$timestampColumn] = now();
            }
            $locked->update($updates);

            $this->writeHistory($actor, $locked, $order, $from, $toStatus, $reason);
            $this->mirrorFulfillmentStatus($order, $actor);
            $this->audit($actor, 'kitchen_status_changed', $locked, $order, [
                'from' => $from,
                'to' => $toStatus,
                'reason' => $reason,
            ]);

            if (in_array($toStatus, ['served', 'dispatched'], true) && $this->allStandardKotsTerminal($order)) {
                if ($order->status === 'completed' && $order->order_type === 'dine_in') {
                    $order->update([
                        'fulfillment_status' => 'served',
                        'updated_by' => $actor->id,
                    ]);
                    $this->releaseDiningTable($actor->id, $order, 'All kitchen tickets served');
                }
            }

            return $locked->refresh();
        });
    }

    public function releaseDiningTable(int $actorId, RestaurantPosOrder $sale, string $reason): void
    {
        if (! $sale->table_id || $sale->order_type !== 'dine_in') {
            return;
        }
        if ($sale->status !== 'cancelled' && ! $this->allStandardKotsTerminal($sale)) {
            return;
        }
        $occupancies = RestaurantTableOccupancy::where('restaurant_id', $sale->restaurant_id)
            ->where('pos_order_id', $sale->id)->whereNull('ended_at')->orderBy('table_id')->lockForUpdate()->get();
        if ($occupancies->isEmpty()) {
            return;
        }
        foreach ($occupancies as $occupancy) {
            $table = RestaurantTable::where('restaurant_id', $sale->restaurant_id)->lockForUpdate()->find($occupancy->table_id);
            if (! $table) {
                continue;
            }
            $occupancy->update(['ended_at' => now(), 'ended_by' => $actorId]);
            RestaurantTableStatusHistory::create([
                'restaurant_id' => $sale->restaurant_id,
                'table_id' => $table->id,
                'actor_id' => $actorId,
                'actor_type' => 'restaurant_user',
                'from_status' => $table->status,
                'to_status' => 'cleaning',
                'reason' => $reason,
                'changed_at' => now(),
            ]);
            $table->update(['status' => 'cleaning']);
        }
    }

    public function cancelItem(User $actor, RestaurantPosKotItem $item, int $quantity, string $reason): RestaurantPosKot
    {
        return DB::transaction(function () use ($actor, $item, $quantity, $reason): RestaurantPosKot {
            abort_unless(DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->exists(), 404);
            $lockedItem = RestaurantPosKotItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->lockForUpdate()
                ->findOrFail($item->id);
            $kot = RestaurantPosKot::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->lockForUpdate()
                ->findOrFail($lockedItem->pos_kot_id);
            $order = RestaurantPosOrder::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->lockForUpdate()
                ->findOrFail($kot->pos_order_id);

            if ($order->status === 'cancelled' || $kot->kitchen_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'quantity' => 'Cancelled kitchen tickets cannot be adjusted.',
                ]);
            }

            $active = $lockedItem->activeQuantity();
            if ($quantity < 1 || $quantity > $active) {
                throw ValidationException::withMessages([
                    'quantity' => 'Cancellation quantity must be between 1 and the remaining active quantity.',
                ]);
            }

            $afterPreparation = in_array($kot->kitchen_status, ['preparing', 'ready', 'served', 'dispatched'], true);
            $lockedItem->cancelled_quantity = (int) $lockedItem->cancelled_quantity + $quantity;
            $lockedItem->line_status = $lockedItem->activeQuantity() === 0 ? 'cancelled' : 'partially_cancelled';
            $lockedItem->save();

            RestaurantPosKotItemCancellation::create([
                'restaurant_id' => (int) $actor->restaurant_id,
                'pos_kot_id' => $kot->id,
                'pos_kot_item_id' => $lockedItem->id,
                'pos_order_item_id' => $lockedItem->pos_order_item_id,
                'quantity' => $quantity,
                'reason' => $reason,
                'kitchen_status_at_cancel' => $kot->kitchen_status,
                'after_preparation' => $afterPreparation,
                'actor_id' => $actor->id,
                'actor_type' => 'restaurant_user',
                'cancelled_at' => now(),
            ]);

            if ($lockedItem->pos_order_item_id) {
                $orderItem = $order->items()->whereKey($lockedItem->pos_order_item_id)->lockForUpdate()->first();
                if ($orderItem) {
                    $newQty = max(0, (int) $orderItem->quantity - $quantity);
                    if ($newQty === 0) {
                        // Keep the row for history but zero quantity for billing.
                        $orderItem->update(['quantity' => 0]);
                    } else {
                        $orderItem->update(['quantity' => $newQty]);
                    }
                    $this->recalculateOrderTotals($order);
                }
            }

            $sequence = (int) RestaurantPosKot::query()
                ->where('restaurant_id', $order->restaurant_id)
                ->where('pos_order_id', $order->id)
                ->max('kot_sequence') + 1;
            $voidKot = RestaurantPosKot::create([
                'restaurant_id' => $order->restaurant_id,
                'pos_order_id' => $order->id,
                'kot_sequence' => $sequence,
                'kot_type' => 'void',
                'submission_idempotency_key' => 'void:'.$lockedItem->id.':'.Str::uuid(),
                'kot_number' => 'TMP-'.Str::upper(Str::random(12)),
                'restaurant_name' => (string) $order->restaurant?->name,
                'order_number' => $order->order_number,
                'items' => [[
                    'name' => $lockedItem->item_name,
                    'quantity' => $quantity,
                    'instructions' => 'VOID: '.$reason,
                    'is_void' => true,
                    'source_kot_number' => $kot->kot_number,
                    'after_preparation' => $afterPreparation,
                ]],
                'order_type' => $order->order_type ?: 'dine_in',
                'table_number' => $order->table_number,
                'kitchen_status' => 'pending',
                'reprint_count' => 0,
                'printed_at' => now(),
                'last_printed_at' => now(),
            ]);
            $voidKot->update(['kot_number' => sprintf('KOT%06d', $voidKot->id)]);
            RestaurantPosKotItem::create([
                'restaurant_id' => $order->restaurant_id,
                'pos_kot_id' => $voidKot->id,
                'pos_order_item_id' => $lockedItem->pos_order_item_id,
                'menu_item_id' => $lockedItem->menu_item_id,
                'item_name' => $lockedItem->item_name,
                'quantity' => $quantity,
                'cancelled_quantity' => 0,
                'special_instructions' => 'VOID: '.$reason,
                'line_status' => 'void_notice',
            ]);

            $this->audit($actor, 'kitchen_item_cancelled', $kot, $order, [
                'kot_item_id' => $lockedItem->id,
                'quantity' => $quantity,
                'reason' => $reason,
                'after_preparation' => $afterPreparation,
                'void_kot_number' => $voidKot->kot_number,
            ]);

            return $voidKot->refresh()->load(['kotItems', 'order']);
        });
    }

    public function cancelForOrder(User $actor, RestaurantPosOrder $order, ?string $reason = null): void
    {
        $kots = RestaurantPosKot::query()
            ->where('restaurant_id', $actor->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->where('kitchen_status', '!=', 'cancelled')
            ->lockForUpdate()
            ->get();

        foreach ($kots as $kot) {
            $from = $kot->kitchen_status;
            $kot->update([
                'kitchen_status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
            $this->writeHistory($actor, $kot, $order, $from, 'cancelled', $reason);
            $this->audit($actor, 'kitchen_ticket_cancelled', $kot, $order, [
                'from' => $from,
                'to' => 'cancelled',
                'reason' => $reason,
            ]);
        }
    }

    public function fulfillmentStatusForKitchen(string $kitchenStatus): string
    {
        return match ($kitchenStatus) {
            'accepted' => 'confirmed',
            'preparing' => 'preparing',
            'ready' => 'ready',
            'served' => 'served',
            'dispatched' => 'dispatched',
            'cancelled' => 'cancelled',
            default => 'pending',
        };
    }

    public function checkoutFulfillmentStatus(RestaurantPosOrder $order): string
    {
        $statuses = RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->where('kot_type', 'standard')
            ->where('kitchen_status', '!=', 'cancelled')
            ->pluck('kitchen_status');

        if ($statuses->isEmpty()) {
            return 'pending';
        }

        $rank = [
            'pending' => 1,
            'accepted' => 2,
            'preparing' => 3,
            'ready' => 4,
            'served' => 5,
            'dispatched' => 5,
        ];
        $best = $statuses->sortByDesc(fn (string $status): int => $rank[$status] ?? 0)->first();

        return $this->fulfillmentStatusForKitchen((string) $best);
    }

    public function allStandardKotsTerminal(RestaurantPosOrder $order): bool
    {
        $open = RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->where('kot_type', 'standard')
            ->whereNotIn('kitchen_status', ['served', 'dispatched', 'cancelled'])
            ->exists();

        return ! $open;
    }

    private function mirrorFulfillmentStatus(RestaurantPosOrder $order, User $actor): void
    {
        if ($order->status !== 'completed') {
            return;
        }

        $mirrored = $this->checkoutFulfillmentStatus($order);
        if ($order->fulfillment_status === $mirrored) {
            return;
        }

        $order->update([
            'fulfillment_status' => $mirrored,
            'updated_by' => $actor->id,
        ]);
    }

    private function recalculateOrderTotals(RestaurantPosOrder $order): void
    {
        $subtotal = '0.00';
        foreach ($order->items()->get() as $item) {
            $line = bcmul((string) $item->unit_price, (string) max(0, (int) $item->quantity), 2);
            $subtotal = bcadd($subtotal, $line, 2);
        }
        $discount = $order->discount ?: '0.00';
        $taxable = bcsub($subtotal, (string) $discount, 2);
        if (bccomp($taxable, '0', 2) < 0) {
            $taxable = '0.00';
        }
        $tax = bcmul($taxable, '0.05', 2);
        $total = bcadd($taxable, $tax, 2);
        $order->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
        ]);
    }

    private function writeHistory(
        User $actor,
        RestaurantPosKot $kot,
        RestaurantPosOrder $order,
        ?string $from,
        string $to,
        ?string $reason,
    ): void {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        RestaurantPosKotStatusHistory::create([
            'restaurant_id' => (int) $actor->restaurant_id,
            'pos_kot_id' => $kot->id,
            'pos_order_id' => $order->id,
            'actor_id' => $admin instanceof SuperAdmin ? $admin->id : $actor->id,
            'actor_type' => $admin instanceof SuperAdmin ? 'super_admin' : 'restaurant_user',
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_at' => now(),
        ]);
    }

    private function audit(
        User $actor,
        string $action,
        RestaurantPosKot $kot,
        RestaurantPosOrder $order,
        array $details,
    ): void {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        RestaurantAuditLog::create([
            'actor_id' => $admin instanceof SuperAdmin ? $admin->id : null,
            'actor_type' => $admin instanceof SuperAdmin ? 'super_admin' : 'restaurant_owner',
            'restaurant_id' => (int) $actor->restaurant_id,
            'action' => $action,
            'target_type' => 'pos_kot',
            'target_id' => $kot->id,
            'details' => $details + [
                'kot_number' => $kot->kot_number,
                'kot_sequence' => $kot->kot_sequence,
                'order_number' => $order->order_number,
                'pos_order_id' => $order->id,
            ] + ($admin instanceof SuperAdmin
                ? ['admin_id' => $admin->id]
                : ['owner_id' => $actor->id]),
        ]);
    }
}
