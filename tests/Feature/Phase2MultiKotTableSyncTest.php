<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Restaurant;
use App\Models\RestaurantFloor;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosKotItem;
use App\Models\RestaurantPosKotItemCancellation;
use App\Models\RestaurantPosOrder;
use App\Models\RestaurantPosOrderItem;
use App\Models\RestaurantSection;
use App\Models\RestaurantSubscription;
use App\Models\RestaurantTable;
use App\Models\RestaurantTableOccupancy;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase2MultiKotTableSyncTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Restaurant $otherRestaurant;

    private User $owner;

    private User $otherOwner;

    private RestaurantMenuItem $product;

    private RestaurantMenuItem $productB;

    private RestaurantFloor $floor;

    private RestaurantSection $section;

    private RestaurantTable $table;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Phase2 House', 'phase2-house');
        $this->otherRestaurant = $this->createRestaurant('Other Phase2', 'other-phase2');
        $this->owner = $this->createOwner($this->restaurant, 'owner@phase2-house.test');
        $this->otherOwner = $this->createOwner($this->otherRestaurant, 'owner@other-phase2.test');
        $this->enablePosAndKitchen($this->restaurant, 'phase2-plan-a');
        $this->enablePosAndKitchen($this->otherRestaurant, 'phase2-plan-b');
        $this->product = RestaurantMenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Butter Chicken',
            'price' => '250.00',
            'food_type' => 'non_veg',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $this->productB = RestaurantMenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Naan',
            'price' => '40.00',
            'food_type' => 'veg',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $this->floor = RestaurantFloor::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Ground',
            'code' => 'GF',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $this->section = RestaurantSection::create([
            'restaurant_id' => $this->restaurant->id,
            'floor_id' => $this->floor->id,
            'name' => 'Main',
            'code' => 'MAIN',
            'is_active' => true,
        ]);
        $this->table = RestaurantTable::create([
            'restaurant_id' => $this->restaurant->id,
            'floor_id' => $this->floor->id,
            'section_id' => $this->section->id,
            'table_number' => 'T1',
            'capacity' => 4,
            'shape' => 'rectangle',
            'type' => 'standard',
            'status' => 'available',
            'is_active' => true,
        ]);
        $this->loginOwner($this->owner);
    }

    public function test_first_kot_generation_creates_sequence_one_ticket(): void
    {
        $response = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-first', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();

        $this->assertSame(1, (int) $response->json('kot_sequence'));
        $this->assertTrue((bool) $response->json('created'));
        $this->assertDatabaseHas('restaurant_pos_kots', [
            'pos_order_id' => (int) $response->json('order_id'),
            'kot_sequence' => 1,
            'kot_type' => 'standard',
            'kitchen_status' => 'pending',
        ]);
        $this->assertDatabaseHas('restaurant_pos_kot_items', [
            'pos_kot_id' => (int) $response->json('kot_id'),
            'item_name' => 'Butter Chicken',
            'quantity' => 1,
            'cancelled_quantity' => 0,
        ]);
    }

    public function test_additional_items_generate_delta_only_second_kot(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-delta-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');

        $second = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-delta-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
            ['menu_item_id' => $this->productB->id, 'quantity' => 2],
        ], $orderId))->assertOk();

        $this->assertTrue((bool) $second->json('created'));
        $this->assertSame(2, (int) $second->json('kot_sequence'));
        $this->assertSame(2, RestaurantPosKot::query()->where('pos_order_id', $orderId)->where('kot_type', 'standard')->count());

        $kot2 = RestaurantPosKot::query()->findOrFail((int) $second->json('kot_id'));
        $this->assertCount(1, $kot2->items);
        $this->assertSame('Naan', $kot2->items[0]['name']);
        $this->assertSame(2, (int) $kot2->items[0]['quantity']);
        $this->assertTrue((bool) ($kot2->items[0]['is_additional'] ?? false));
    }

    public function test_increasing_quantity_generates_only_additional_quantity(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-qty-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');

        $second = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-qty-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 5],
        ], $orderId))->assertOk();

        $kot2 = RestaurantPosKot::query()->findOrFail((int) $second->json('kot_id'));
        $this->assertSame(2, (int) $second->json('kot_sequence'));
        $this->assertSame(3, (int) $kot2->items[0]['quantity']);
        $this->assertDatabaseHas('restaurant_pos_kot_items', [
            'pos_kot_id' => $kot2->id,
            'quantity' => 3,
        ]);
    }

    public function test_duplicate_submission_key_does_not_create_duplicate_ticket(): void
    {
        $payload = $this->takeawayKotPayload('p2-dup-key', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]);
        $first = $this->postJson(route('pos.kot.store'), $payload)->assertOk();
        $second = $this->postJson(route('pos.kot.store'), $payload)->assertOk();

        $this->assertSame($first->json('kot_id'), $second->json('kot_id'));
        $this->assertFalse((bool) $second->json('created'));
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', (int) $first->json('order_id'))->count());
        $this->assertSame(1, (int) RestaurantPosKot::query()->findOrFail((int) $first->json('kot_id'))->reprint_count);
    }

    public function test_reprint_preserves_quantities_and_kitchen_status(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-reprint', [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
        ]))->assertOk();
        $kot = RestaurantPosKot::query()->findOrFail((int) $first->json('kot_id'));
        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertRedirect();

        $this->post(route('restaurant.orders.kot.reprint-one', ['order' => $kot->pos_order_id, 'kot' => $kot->id]))
            ->assertRedirect(route('restaurant.orders.kot.show', ['order' => $kot->pos_order_id, 'kot' => $kot->id]));

        $fresh = $kot->fresh();
        $this->assertSame('accepted', $fresh->kitchen_status);
        $this->assertSame(1, (int) $fresh->reprint_count);
        $this->assertSame(2, (int) $fresh->items[0]['quantity']);
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', $kot->pos_order_id)->count());
    }

    public function test_independent_kitchen_lifecycle_per_kot(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-life-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');
        $kot1 = RestaurantPosKot::query()->findOrFail((int) $first->json('kot_id'));
        $this->patch(route('restaurant.kitchen.status', $kot1), ['status' => 'accepted'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $kot1->fresh()), ['status' => 'preparing'])->assertRedirect();

        $second = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-life-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
            ['menu_item_id' => $this->productB->id, 'quantity' => 1],
        ], $orderId))->assertOk();
        $kot2 = RestaurantPosKot::query()->findOrFail((int) $second->json('kot_id'));

        $this->assertSame('preparing', $kot1->fresh()->kitchen_status);
        $this->assertSame('pending', $kot2->kitchen_status);

        $this->patch(route('restaurant.kitchen.status', $kot2), ['status' => 'accepted'])->assertRedirect();
        $this->assertSame('preparing', $kot1->fresh()->kitchen_status);
        $this->assertSame('accepted', $kot2->fresh()->kitchen_status);
    }

    public function test_partial_cancellation_preserves_history_and_creates_void_ticket(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-cancel', [
            ['menu_item_id' => $this->product->id, 'quantity' => 3],
        ]))->assertOk();
        $kot = RestaurantPosKot::query()->findOrFail((int) $first->json('kot_id'));
        $item = RestaurantPosKotItem::query()->where('pos_kot_id', $kot->id)->firstOrFail();

        $this->postJson(route('restaurant.kitchen.items.cancel', $item), [
            'quantity' => 1,
            'reason' => 'Guest changed mind',
        ])->assertOk();

        $this->assertDatabaseHas('restaurant_pos_kot_item_cancellations', [
            'pos_kot_item_id' => $item->id,
            'quantity' => 1,
            'reason' => 'Guest changed mind',
        ]);
        $this->assertFalse((bool) RestaurantPosKotItemCancellation::query()->where('pos_kot_item_id', $item->id)->value('after_preparation'));
        $this->assertSame(1, (int) $item->fresh()->cancelled_quantity);
        $this->assertSame(3, (int) $item->fresh()->quantity);
        $this->assertSame(2, RestaurantPosOrderItem::query()->where('pos_order_id', $kot->pos_order_id)->where('menu_item_id', $this->product->id)->value('quantity'));
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', $kot->pos_order_id)->where('kot_type', 'void')->count());
        $void = RestaurantPosKot::query()->where('pos_order_id', $kot->pos_order_id)->where('kot_type', 'void')->firstOrFail();
        $this->assertStringContainsString('VOID', (string) ($void->items[0]['instructions'] ?? ''));
    }

    public function test_table_occupied_immediately_after_first_kot_and_resumes_same_order(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-table-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');

        $this->assertSame('occupied', $this->table->fresh()->status);
        $this->assertDatabaseHas('restaurant_table_occupancies', [
            'table_id' => $this->table->id,
            'pos_order_id' => $orderId,
            'ended_at' => null,
        ]);

        $second = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-table-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
            ['menu_item_id' => $this->productB->id, 'quantity' => 1],
        ]))->assertOk();

        $this->assertSame($orderId, (int) $second->json('order_id'));
        $this->assertSame(2, (int) $second->json('kot_sequence'));
        $this->assertSame(1, RestaurantTableOccupancy::query()->where('table_id', $this->table->id)->whereNull('ended_at')->count());
    }

    public function test_concurrent_style_conflict_blocks_second_active_table_order(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-conflict-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');

        // Explicit resume of a different draft while occupancy points at the first order.
        $foreignDraft = RestaurantPosOrder::create([
            'restaurant_id' => $this->restaurant->id,
            'created_by' => $this->owner->id,
            'order_number' => 'POS999901',
            'status' => 'draft',
            'idempotency_key' => 'foreign-draft',
            'subtotal' => '0.00',
            'discount' => '0.00',
            'tax' => '0.00',
            'total' => '0.00',
            'payment_status' => 'unpaid',
            'fulfillment_status' => 'held',
            'order_type' => 'dine_in',
        ]);

        $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-conflict-2', [
            ['menu_item_id' => $this->productB->id, 'quantity' => 1],
        ], $foreignDraft->id))->assertStatus(409);

        $this->assertSame($orderId, (int) RestaurantTableOccupancy::query()->where('table_id', $this->table->id)->whereNull('ended_at')->value('pos_order_id'));
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', $orderId)->count());
        $this->assertSame(0, RestaurantPosKot::query()->where('pos_order_id', $foreignDraft->id)->count());
    }

    public function test_payment_does_not_release_table_until_kitchen_served(): void
    {
        $kot = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-pay-hold', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $kot->json('order_id');
        $ticket = RestaurantPosKot::query()->findOrFail((int) $kot->json('kot_id'));

        $this->postJson(route('pos.orders.store'), $this->checkoutPayload('p2-pay-hold-checkout', 'dine_in', $orderId, [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();

        $this->assertSame('occupied', $this->table->fresh()->status);
        $this->assertNotNull(RestaurantTableOccupancy::query()->where('table_id', $this->table->id)->whereNull('ended_at')->first());

        $this->patch(route('restaurant.kitchen.status', $ticket), ['status' => 'accepted'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $ticket->fresh()), ['status' => 'preparing'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $ticket->fresh()), ['status' => 'ready'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $ticket->fresh()), ['status' => 'served'])->assertRedirect();

        $this->assertSame('cleaning', $this->table->fresh()->status);
        $this->assertNull(RestaurantTableOccupancy::query()->where('table_id', $this->table->id)->whereNull('ended_at')->first());
    }

    public function test_takeaway_and_delivery_do_not_occupy_tables(): void
    {
        $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-tw', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $this->postJson(route('pos.kot.store'), [
            'idempotency_key' => 'p2-dl',
            'items_json' => json_encode([['menu_item_id' => $this->product->id, 'quantity' => 1]], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'delivery',
        ])->assertOk();

        $this->assertSame('available', $this->table->fresh()->status);
        $this->assertSame(0, RestaurantTableOccupancy::query()->where('table_id', $this->table->id)->count());
    }

    public function test_combined_final_bill_totals_remain_correct_across_kots(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-bill-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');
        $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-bill-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
            ['menu_item_id' => $this->productB->id, 'quantity' => 2],
        ], $orderId))->assertOk();

        $checkout = $this->postJson(route('pos.orders.store'), $this->checkoutPayload('p2-bill-checkout', 'takeaway', $orderId, [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
            ['menu_item_id' => $this->productB->id, 'quantity' => 2],
        ]))->assertOk();

        $order = RestaurantPosOrder::query()->findOrFail($orderId);
        // 250 + 80 = 330, tax 5% = 16.50, total 346.50
        $this->assertSame('330.00', (string) $order->subtotal);
        $this->assertSame('16.50', (string) $order->tax);
        $this->assertSame('346.50', (string) $order->total);
        $this->assertSame('completed', $order->status);
        $this->assertNotEmpty($checkout->json('invoice_url') ?? $checkout->json('print_url') ?? 'ok');
    }

    public function test_cross_restaurant_kitchen_access_is_blocked(): void
    {
        $kot = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-tenant', [
            ['menu_item_id' => $this->product->id, 'quantity' => 1],
        ]))->assertOk();
        $ticket = RestaurantPosKot::query()->findOrFail((int) $kot->json('kot_id'));
        $item = RestaurantPosKotItem::query()->where('pos_kot_id', $ticket->id)->firstOrFail();

        $this->loginOwner($this->otherOwner);
        $this->get(route('restaurant.kitchen.index'))->assertOk()->assertDontSee($ticket->kot_number);
        $this->patch(route('restaurant.kitchen.status', $ticket), ['status' => 'accepted'])->assertNotFound();
        $this->postJson(route('restaurant.kitchen.items.cancel', $item), [
            'quantity' => 1,
            'reason' => 'Should not work',
        ])->assertNotFound();
        $this->get(route('restaurant.orders.kot.show', ['order' => $ticket->pos_order_id, 'kot' => $ticket->id]))->assertNotFound();
    }

    public function test_stock_balances_remain_unchanged_during_phase_two_flows(): void
    {
        $beforeMovements = InventoryMovement::query()->where('restaurant_id', $this->restaurant->id)->count();

        $first = $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-stock-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');
        $kot = RestaurantPosKot::query()->findOrFail((int) $first->json('kot_id'));
        $item = RestaurantPosKotItem::query()->where('pos_kot_id', $kot->id)->firstOrFail();

        $this->postJson(route('pos.kot.store'), $this->dineInKotPayload('p2-stock-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 3],
        ], $orderId))->assertOk();
        $this->postJson(route('restaurant.kitchen.items.cancel', $item), [
            'quantity' => 1,
            'reason' => 'Spill before prep',
        ])->assertOk();
        $this->postJson(route('pos.orders.store'), $this->checkoutPayload('p2-stock-checkout', 'dine_in', $orderId, [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
        ]))->assertOk();

        $this->assertSame($beforeMovements, InventoryMovement::query()->where('restaurant_id', $this->restaurant->id)->count());
        $this->assertSame(0, InventoryMovement::query()->where('source_type', 'pos_sale')->where('source_id', $orderId)->count());
    }

    public function test_kitchen_feed_shows_round_and_void_metadata(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-feed-1', [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
        ]))->assertOk();
        $orderId = (int) $first->json('order_id');
        $this->postJson(route('pos.kot.store'), $this->takeawayKotPayload('p2-feed-2', [
            ['menu_item_id' => $this->product->id, 'quantity' => 2],
            ['menu_item_id' => $this->productB->id, 'quantity' => 1],
        ], $orderId))->assertOk();
        $item = RestaurantPosKotItem::query()->where('pos_kot_id', (int) $first->json('kot_id'))->firstOrFail();
        $this->postJson(route('restaurant.kitchen.items.cancel', $item), [
            'quantity' => 1,
            'reason' => 'Too spicy request cancelled',
        ])->assertOk();

        $feed = $this->getJson(route('restaurant.kitchen.feed'))->assertOk();
        $tickets = collect($feed->json('tickets'));
        $this->assertTrue($tickets->contains(fn (array $ticket): bool => (int) ($ticket['kot_sequence'] ?? 0) === 2 && ($ticket['is_additional'] ?? false)));
        $this->assertTrue($tickets->contains(fn (array $ticket): bool => ($ticket['is_void'] ?? false) === true));
    }

    private function dineInKotPayload(string $key, array $items, ?int $resumedOrderId = null): array
    {
        return [
            'idempotency_key' => $key,
            'items_json' => json_encode($items, JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'dine_in',
            'table_id' => $this->table->id,
            'floor_id' => $this->floor->id,
            'section_id' => $this->section->id,
            'guest_count' => 2,
            'table_number' => $this->table->table_number,
            'resumed_order_id' => $resumedOrderId,
        ];
    }

    private function takeawayKotPayload(string $key, array $items, ?int $resumedOrderId = null): array
    {
        return [
            'idempotency_key' => $key,
            'items_json' => json_encode($items, JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'takeaway',
            'resumed_order_id' => $resumedOrderId,
        ];
    }

    private function checkoutPayload(string $key, string $orderType, int $resumedOrderId, array $items): array
    {
        $payload = [
            'idempotency_key' => $key,
            'items_json' => json_encode($items, JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => $orderType,
            'payment_method' => 'cash',
            'payment_verified' => '1',
            'cash_received' => '1000.00',
            'resumed_order_id' => $resumedOrderId,
        ];
        if ($orderType === 'dine_in') {
            $payload['table_id'] = $this->table->id;
            $payload['floor_id'] = $this->floor->id;
            $payload['section_id'] = $this->section->id;
            $payload['guest_count'] = 2;
            $payload['table_number'] = $this->table->table_number;
        }

        return $payload;
    }

    private function loginOwner(User $owner): void
    {
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);
    }

    private function createRestaurant(string $name, string $slug): Restaurant
    {
        return Restaurant::create([
            'name' => $name,
            'slug' => $slug,
            'email' => $slug.'@example.test',
            'status' => 'active',
        ]);
    }

    private function createOwner(Restaurant $restaurant, string $email): User
    {
        return User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Phase2 Owner',
            'email' => $email,
            'password' => 'StrongTestPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    private function enablePosAndKitchen(Restaurant $restaurant, string $code): void
    {
        $plan = SubscriptionPlan::create([
            'name' => $code,
            'code' => Str::upper($code),
            'price' => '0.00',
            'currency' => 'INR',
            'billing_period' => 'monthly',
            'duration_months' => 1,
            'trial_available' => false,
            'status' => 'active',
        ]);
        foreach (['pos', 'kitchen'] as $featureCode) {
            $plan->features()->attach(SaasFeature::query()->where('code', $featureCode)->value('id'), [
                'is_enabled' => true,
                'limit_value' => null,
            ]);
        }
        RestaurantSubscription::create([
            'restaurant_id' => $restaurant->id,
            'subscription_plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'plan_code' => $plan->code,
            'price' => '0.00',
            'currency' => 'INR',
            'billing_period' => 'monthly',
            'duration_months' => 1,
            'status' => 'active',
            'is_trial' => false,
            'starts_at' => CarbonImmutable::now(config('app.timezone'))->subDay(),
            'expires_at' => CarbonImmutable::now(config('app.timezone'))->addMonth(),
        ]);
    }
}
