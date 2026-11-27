<?php

namespace App\Services;

use App\Models\RestaurantAuditLog;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosKotItem;
use App\Models\RestaurantPosOrder;
use App\Models\RestaurantPosOrderItem;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosTicketService
{
    /**
     * @param  array<int, array{order_item: RestaurantPosOrderItem, quantity: int, instructions: ?string}>  $deltaLines
     */
    public function issueDelta(
        User $actor,
        RestaurantPosOrder $order,
        array $deltaLines,
        string $submissionKey,
        string $kotType = 'standard',
    ): RestaurantPosKot {
        $order->loadMissing('restaurant');

        $existing = RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('submission_idempotency_key', $submissionKey)
            ->lockForUpdate()
            ->first();
        if ($existing) {
            return $this->reprint($actor, $existing);
        }

        if ($deltaLines === []) {
            throw ValidationException::withMessages([
                'items' => 'There are no new kitchen quantities to submit.',
            ]);
        }

        $sequence = (int) RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->max('kot_sequence') + 1;

        $snapshot = collect($deltaLines)->map(fn (array $line): array => [
            'name' => $line['order_item']->item_name,
            'quantity' => (int) $line['quantity'],
            'instructions' => $line['instructions'] ?: null,
            'order_item_id' => $line['order_item']->id,
            'menu_item_id' => $line['order_item']->menu_item_id,
            'is_additional' => $sequence > 1,
            'is_void' => $kotType === 'void',
        ])->values()->all();

        $kot = RestaurantPosKot::create([
            'restaurant_id' => $order->restaurant_id,
            'pos_order_id' => $order->id,
            'kot_sequence' => $sequence,
            'kot_type' => $kotType,
            'submission_idempotency_key' => $submissionKey,
            'kot_number' => 'TMP-'.Str::upper(Str::random(12)),
            'restaurant_name' => (string) $order->restaurant?->name,
            'order_number' => $order->order_number,
            'items' => $snapshot,
            'order_type' => $order->order_type ?: 'dine_in',
            'table_number' => $order->table_number,
            'kitchen_status' => 'pending',
            'reprint_count' => 0,
            'printed_at' => now(),
            'last_printed_at' => now(),
        ]);
        $kot->update(['kot_number' => sprintf('KOT%06d', $kot->id)]);

        foreach ($deltaLines as $line) {
            /** @var RestaurantPosOrderItem $orderItem */
            $orderItem = $line['order_item'];
            RestaurantPosKotItem::create([
                'restaurant_id' => $order->restaurant_id,
                'pos_kot_id' => $kot->id,
                'pos_order_item_id' => $orderItem->id,
                'menu_item_id' => $orderItem->menu_item_id,
                'item_name' => $orderItem->item_name,
                'quantity' => (int) $line['quantity'],
                'cancelled_quantity' => 0,
                'special_instructions' => $line['instructions'] ?: null,
                'line_status' => $kotType === 'void' ? 'cancelled' : 'active',
            ]);
        }

        $this->audit($actor, $kotType === 'void' ? 'pos_kot_void_issued' : 'pos_kot_printed', $order, [
            'kot_number' => $kot->kot_number,
            'kot_sequence' => $sequence,
            'kot_type' => $kotType,
            'kitchen_status' => 'pending',
            'item_count' => count($deltaLines),
        ]);

        return $kot->refresh()->load('kotItems');
    }

    public function reprint(User $actor, RestaurantPosKot $kot): RestaurantPosKot
    {
        $kot->loadMissing('order');
        $kot->reprint_count = (int) $kot->reprint_count + 1;
        $kot->last_printed_at = now();
        $kot->save();
        $this->audit($actor, 'pos_kot_reprinted', $kot->order, [
            'kot_number' => $kot->kot_number,
            'kot_sequence' => $kot->kot_sequence,
            'reprint_count' => $kot->reprint_count,
            'kitchen_status' => $kot->kitchen_status,
        ]);

        return $kot->refresh();
    }

    /**
     * Backward-compatible helper used by completed-order reprint routes.
     */
    public function issue(User $actor, RestaurantPosOrder $order, bool $refreshItems): RestaurantPosKot
    {
        $latest = RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->orderByDesc('kot_sequence')
            ->lockForUpdate()
            ->first();

        if ($latest) {
            return $this->reprint($actor, $latest);
        }

        $order->load('items');
        $delta = $order->items->map(fn (RestaurantPosOrderItem $item): array => [
            'order_item' => $item,
            'quantity' => (int) $item->quantity,
            'instructions' => $item->special_instructions,
        ])->all();

        return $this->issueDelta(
            $actor,
            $order,
            $delta,
            'compat-issue:'.$order->id.':'.Str::uuid(),
        );
    }

    public function refreshSnapshot(RestaurantPosOrder $order): void
    {
        $kots = RestaurantPosKot::query()
            ->where('restaurant_id', $order->restaurant_id)
            ->where('pos_order_id', $order->id)
            ->lockForUpdate()
            ->get();
        foreach ($kots as $kot) {
            $kot->update([
                'order_number' => $order->order_number,
                'order_type' => $order->order_type ?: $kot->order_type,
                'table_number' => $order->table_number,
            ]);
        }
    }

    /**
     * Net quantity already sent to kitchen for an order item.
     */
    public function submittedQuantity(int $restaurantId, int $orderItemId): int
    {
        $sent = (int) RestaurantPosKotItem::query()
            ->where('restaurant_id', $restaurantId)
            ->where('pos_order_item_id', $orderItemId)
            ->where('line_status', '!=', 'void_notice')
            ->sum(DB::raw('quantity - cancelled_quantity'));

        return max(0, $sent);
    }

    /**
     * @param  Collection<int, RestaurantPosOrderItem>  $orderItems
     * @param  array<int, array{menu_item_id:int, quantity:int, instructions?:?string}>  $cart
     * @return array{delta: array<int, array{order_item: RestaurantPosOrderItem, quantity: int, instructions: ?string}>, reductions: array<int, array{order_item: RestaurantPosOrderItem, quantity: int}>}
     */
    public function computeDelta(Collection $orderItems, array $cart): array
    {
        $byMenu = $orderItems->keyBy('menu_item_id');
        $delta = [];
        $reductions = [];
        foreach ($cart as $line) {
            $item = $byMenu->get((int) $line['menu_item_id']);
            if (! $item) {
                continue;
            }
            $submitted = $this->submittedQuantity((int) $item->restaurant_id, (int) $item->id);
            $desired = (int) $line['quantity'];
            if ($desired < $submitted) {
                $reductions[] = [
                    'order_item' => $item,
                    'quantity' => $submitted - $desired,
                ];
            } elseif ($desired > $submitted) {
                $delta[] = [
                    'order_item' => $item,
                    'quantity' => $desired - $submitted,
                    'instructions' => $line['instructions'] ?? $item->special_instructions,
                ];
            }
        }

        return ['delta' => $delta, 'reductions' => $reductions];
    }

    private function audit(User $actor, string $action, RestaurantPosOrder $order, array $details): void
    {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        $superAdmin = $admin instanceof SuperAdmin ? $admin : null;

        RestaurantAuditLog::create([
            'actor_id' => $superAdmin?->id,
            'actor_type' => $superAdmin ? 'super_admin' : 'restaurant_owner',
            'restaurant_id' => (int) $actor->restaurant_id,
            'action' => $action,
            'target_type' => 'pos_order',
            'target_id' => $order->id,
            'details' => $details + ($superAdmin ? ['admin_id' => $superAdmin->id] : ['owner_id' => $actor->id]),
        ]);
    }
}
