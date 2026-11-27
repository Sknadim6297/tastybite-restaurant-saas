<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Restaurant;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosOrder;
use App\Models\RestaurantSubscription;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class KitchenKotManagementTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Restaurant $otherRestaurant;

    private User $owner;

    private User $otherOwner;

    private RestaurantMenuItem $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Kitchen House', 'kitchen-house');
        $this->otherRestaurant = $this->createRestaurant('Other Kitchen', 'other-kitchen');
        $this->owner = $this->createOwner($this->restaurant, 'owner@kitchen-house.test');
        $this->otherOwner = $this->createOwner($this->otherRestaurant, 'owner@other-kitchen.test');
        $this->enablePosAndKitchen($this->restaurant, 'kitchen-plan-a');
        $this->enablePosAndKitchen($this->otherRestaurant, 'kitchen-plan-b');
        $this->product = RestaurantMenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Paneer Tikka',
            'price' => '180.00',
            'food_type' => 'veg',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $this->loginOwner($this->owner);
    }

    private function loginOwner(User $owner): void
    {
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);
    }

    public function test_unpaid_kot_appears_on_kitchen_dashboard_immediately(): void
    {
        $response = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-unpaid-1', 'dine_in'));
        $response->assertOk();
        $orderId = (int) $response->json('order_id');
        $kotNumber = (string) $response->json('kot_number');

        $order = RestaurantPosOrder::query()->findOrFail($orderId);
        $this->assertSame('draft', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertDatabaseHas('restaurant_pos_kots', [
            'pos_order_id' => $orderId,
            'kitchen_status' => 'pending',
            'kot_number' => $kotNumber,
        ]);

        $this->get(route('restaurant.kitchen.index'))
            ->assertOk()
            ->assertSee($kotNumber)
            ->assertSee('Paneer Tikka')
            ->assertSee('Unpaid');
    }

    public function test_paid_checkout_preserves_kitchen_progress_and_does_not_duplicate_ticket(): void
    {
        $kotResponse = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-paid-1', 'takeaway'));
        $orderId = (int) $kotResponse->json('order_id');
        $kot = RestaurantPosKot::query()->where('pos_order_id', $orderId)->firstOrFail();

        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $kot->fresh()), ['status' => 'preparing'])->assertRedirect();
        $this->assertSame('preparing', $kot->fresh()->kitchen_status);

        $this->postJson(route('pos.orders.store'), $this->checkoutPayload('kot-paid-1', 'takeaway', $orderId))
            ->assertOk();

        $order = RestaurantPosOrder::query()->findOrFail($orderId);
        $this->assertSame('completed', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('preparing', $order->fulfillment_status);
        $this->assertSame('preparing', $kot->fresh()->kitchen_status);
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', $orderId)->count());

        $this->get(route('restaurant.kitchen.index', ['status' => 'preparing']))
            ->assertOk()
            ->assertSee($kot->kot_number)
            ->assertSee('Paid');
    }

    public function test_valid_kitchen_transitions_succeed_and_invalid_transitions_fail(): void
    {
        $kotResponse = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-flow-1', 'delivery'));
        $kot = RestaurantPosKot::query()->where('pos_order_id', (int) $kotResponse->json('order_id'))->firstOrFail();

        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'preparing'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $kot->fresh()->kitchen_status);

        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $kot->fresh()), ['status' => 'preparing'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $kot->fresh()), ['status' => 'ready'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $kot->fresh()), ['status' => 'dispatched'])->assertRedirect();
        $this->assertSame('dispatched', $kot->fresh()->kitchen_status);

        $this->assertDatabaseHas('restaurant_pos_kot_status_histories', [
            'pos_kot_id' => $kot->id,
            'to_status' => 'accepted',
        ]);
        $this->assertDatabaseHas('restaurant_audit_logs', [
            'restaurant_id' => $this->restaurant->id,
            'action' => 'kitchen_status_changed',
            'target_type' => 'pos_kot',
            'target_id' => $kot->id,
        ]);
    }

    public function test_cancelled_order_cannot_continue_kitchen_preparation(): void
    {
        $kotResponse = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-cancel-1', 'dine_in'));
        $orderId = (int) $kotResponse->json('order_id');
        $kot = RestaurantPosKot::query()->where('pos_order_id', $orderId)->firstOrFail();
        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertRedirect();

        RestaurantPosOrder::query()->whereKey($orderId)->update([
            'status' => 'completed',
            'payment_status' => 'unpaid',
            'order_number' => sprintf('POS%06d', $orderId),
            'completed_at' => now(),
            'total' => '100.00',
            'subtotal' => '95.24',
            'tax' => '4.76',
            'discount' => '0.00',
        ]);

        $this->post(route('restaurant.orders.cancel', $orderId), [
            'reason' => 'Customer left before food was prepared',
        ])->assertRedirect();

        $this->assertSame('cancelled', RestaurantPosOrder::query()->findOrFail($orderId)->status);
        $this->assertSame('cancelled', $kot->fresh()->kitchen_status);

        $this->patch(route('restaurant.kitchen.status', $kot->fresh()), ['status' => 'preparing'])
            ->assertSessionHasErrors('status');
        $this->assertSame(0, InventoryMovement::query()->where('restaurant_id', $this->restaurant->id)->count());
    }

    public function test_reprint_does_not_create_duplicate_kitchen_ticket_or_reset_status(): void
    {
        $first = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-reprint-1', 'takeaway'))->assertOk();
        $orderId = (int) $first->json('order_id');
        $kot = RestaurantPosKot::query()->where('pos_order_id', $orderId)->firstOrFail();
        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertRedirect();

        $second = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-reprint-1', 'takeaway'))->assertOk();
        $this->assertSame($kot->kot_number, $second->json('kot_number'));
        $this->assertSame(1, RestaurantPosKot::query()->where('pos_order_id', $orderId)->count());
        $this->assertSame('accepted', $kot->fresh()->kitchen_status);
        $this->assertSame(1, (int) $kot->fresh()->reprint_count);
    }

    public function test_kitchen_routes_are_tenant_scoped(): void
    {
        $kotResponse = $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-tenant-1', 'takeaway'));
        $kot = RestaurantPosKot::query()->where('pos_order_id', (int) $kotResponse->json('order_id'))->firstOrFail();

        $this->loginOwner($this->otherOwner);
        $this->get(route('restaurant.kitchen.index'))->assertOk()->assertDontSee($kot->kot_number);
        $this->getJson(route('restaurant.kitchen.feed'))->assertOk()
            ->assertJsonPath('tickets', []);
        $this->patch(route('restaurant.kitchen.status', $kot), ['status' => 'accepted'])->assertNotFound();
    }

    public function test_kitchen_feed_lists_dine_in_takeaway_and_delivery_filters(): void
    {
        foreach (['dine_in', 'takeaway', 'delivery'] as $index => $type) {
            $this->postJson(route('pos.kot.store'), $this->kotPayload('kot-type-'.$index, $type))->assertOk();
        }

        $this->getJson(route('restaurant.kitchen.feed', ['order_type' => 'delivery']))
            ->assertOk()
            ->assertJsonCount(1, 'tickets')
            ->assertJsonPath('tickets.0.order_type', 'delivery');

        $html = $this->get(route('restaurant.kitchen.index'))
            ->assertOk()
            ->assertSee('Kitchen Display')
            ->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*restaurant\/kitchen"[^>]*>[\s\S]*Kitchen \/ KOT/i', $html);
        $this->assertDoesNotMatchRegularExpression('/Kitchen \/ KOT<\/span>\s*<span class="nav-soon">Soon<\/span>/', $html);
    }

    public function test_saas_kitchen_feature_is_implemented_and_sidebar_is_linked(): void
    {
        $feature = SaasFeature::query()->where('code', 'kitchen')->firstOrFail();
        $this->assertTrue((bool) $feature->implemented);
        $this->assertTrue((bool) $feature->is_enabled);

        $this->get(route('restaurant.dashboard'))
            ->assertOk()
            ->assertSee(route('restaurant.kitchen.index'), false)
            ->assertDontSee('>Kitchen / KOT</span><span class="nav-soon">Soon</span>', false);
    }

    private function kotPayload(string $key, string $orderType): array
    {
        return [
            'idempotency_key' => $key,
            'items_json' => json_encode([
                ['menu_item_id' => $this->product->id, 'quantity' => 2, 'instructions' => 'Less spicy'],
            ], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => $orderType,
        ];
    }

    private function checkoutPayload(string $key, string $orderType, int $resumedOrderId): array
    {
        return [
            'idempotency_key' => $key,
            'items_json' => json_encode([
                ['menu_item_id' => $this->product->id, 'quantity' => 2, 'instructions' => 'Less spicy'],
            ], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => $orderType,
            'payment_method' => 'cash',
            'payment_verified' => '1',
            'cash_received' => '500.00',
            'resumed_order_id' => $resumedOrderId,
        ];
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
            'name' => 'Kitchen Owner',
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
