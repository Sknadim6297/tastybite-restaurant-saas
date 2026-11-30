<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\InventoryUnit;
use App\Models\KitchenStockAssignment;
use App\Models\Restaurant;
use App\Models\RestaurantKitchen;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosOrder;
use App\Models\RestaurantSubscription;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\InventoryStockService;
use App\Services\KitchenMasterService;
use App\Services\KitchenStockAssignmentService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KitchenStockAllocationTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Restaurant $otherRestaurant;

    private User $owner;

    private User $otherOwner;

    private InventoryUnit $kg;

    private InventoryUnit $gram;

    private InventoryCategory $category;

    private InventoryLocation $mainStore;

    private InventoryItem $rice;

    private InventoryItem $oil;

    private InventoryStockService $stock;

    private KitchenMasterService $kitchenMaster;

    private KitchenStockAssignmentService $assignments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Allocation House', 'allocation-house');
        $this->otherRestaurant = $this->createRestaurant('Other House', 'other-house');
        $this->owner = $this->createOwner($this->restaurant, 'owner@allocation-house.test');
        $this->otherOwner = $this->createOwner($this->otherRestaurant, 'owner@other-house.test');
        $this->enablePosAndKitchen($this->restaurant, 'alloc-plan-a');
        $this->enablePosAndKitchen($this->otherRestaurant, 'alloc-plan-b');

        $this->kg = InventoryUnit::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        $this->gram = InventoryUnit::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Gram',
            'abbreviation' => 'g',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        DB::table('inventory_unit_conversions')->insert([
            'restaurant_id' => $this->restaurant->id,
            'from_unit_id' => $this->kg->id,
            'to_unit_id' => $this->gram->id,
            'factor' => '1000.000000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->category = InventoryCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Dry Goods',
            'status' => 'active',
        ]);
        $this->mainStore = InventoryLocation::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Main Store',
            'code' => 'MAIN',
            'status' => 'active',
            'location_kind' => 'store',
        ]);
        $this->rice = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $this->category->id,
            'base_unit_id' => $this->kg->id,
            'item_code' => 'RICE001',
            'name' => 'Basmati Rice',
            'reorder_level' => '1.000000',
            'reorder_quantity' => '5.000000',
            'standard_cost' => '80.000000',
            'tax_rate' => '0.00',
            'status' => 'active',
        ]);
        $this->oil = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $this->category->id,
            'base_unit_id' => $this->kg->id,
            'item_code' => 'OIL001',
            'name' => 'Cooking Oil',
            'reorder_level' => '1.000000',
            'reorder_quantity' => '5.000000',
            'standard_cost' => '120.000000',
            'tax_rate' => '0.00',
            'status' => 'active',
        ]);
        DB::table('inventory_settings')->insert([
            'restaurant_id' => $this->restaurant->id,
            'default_location_id' => $this->mainStore->id,
            'expiry_warning_days' => 30,
            'deduction_event' => 'sale_completed',
            'allow_negative_stock' => false,
            'valuation_method' => 'weighted_average',
            'consume_recipes' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->stock = app(InventoryStockService::class);
        $this->kitchenMaster = app(KitchenMasterService::class);
        $this->assignments = app(KitchenStockAssignmentService::class);

        $this->stock->receive($this->owner, $this->rice, $this->mainStore, '10.000000', '80.000000', 'opening', 'rice-open');
        $this->stock->receive($this->owner, $this->oil, $this->mainStore, '5.000000', '120.000000', 'opening', 'oil-open');

        $this->loginOwner($this->owner);
    }

    public function test_kitchen_master_http_is_disabled_and_default_kitchen_is_auto_managed(): void
    {
        $response = $this->post(route('restaurant.kitchen-inventory.kitchens.store'), [
            'name' => 'Hot Kitchen',
            'code' => 'HOT',
            'description' => 'Main hot line',
            'status' => 'active',
        ]);
        $response->assertRedirect(route('restaurant.kitchen-inventory.assignments.create'));

        $kitchen = app(\App\Services\DefaultKitchenService::class)
            ->ensureDefaultKitchen((int) $this->restaurant->id);
        $this->assertSame('Kitchen', $kitchen->name);
        $this->assertDatabaseHas('inventory_locations', [
            'id' => $kitchen->inventory_location_id,
            'restaurant_id' => $this->restaurant->id,
            'location_kind' => 'kitchen',
        ]);
        $this->assertSame(1, RestaurantKitchen::query()
            ->where('restaurant_id', $this->restaurant->id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->count());
    }

    public function test_bulk_assignment_moves_stock_preserves_totals_and_is_idempotent(): void
    {
        $kitchen = $this->kitchenMaster->create($this->owner, [
            'name' => 'Pastry',
            'code' => 'PST',
        ]);
        $key = (string) Str::uuid();

        $payload = [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => $key,
            'notes' => 'Morning issue',
            'items' => [
                [
                    'inventory_item_id' => $this->rice->id,
                    'unit_id' => $this->kg->id,
                    'quantity' => '1.500000',
                ],
                [
                    'inventory_item_id' => $this->oil->id,
                    'unit_id' => $this->kg->id,
                    'quantity' => '1.250000',
                ],
            ],
        ];

        $first = $this->post(route('restaurant.kitchen-inventory.assignments.store'), $payload);
        $first->assertRedirect();
        $assignment = KitchenStockAssignment::query()->where('idempotency_key', $key)->firstOrFail();
        $first->assertRedirect(route('restaurant.kitchen-inventory.assignments.show', $assignment));

        $retry = $this->post(route('restaurant.kitchen-inventory.assignments.store'), $payload);
        $retry->assertRedirect(route('restaurant.kitchen-inventory.assignments.show', $assignment));
        $this->assertSame(1, KitchenStockAssignment::query()->where('restaurant_id', $this->restaurant->id)->count());
        $this->assertSame(2, $assignment->items()->count());

        $mainRice = $this->balanceQty($this->rice->id, $this->mainStore->id);
        $kitchenRice = $this->balanceQty($this->rice->id, $kitchen->inventory_location_id);
        $mainOil = $this->balanceQty($this->oil->id, $this->mainStore->id);
        $kitchenOil = $this->balanceQty($this->oil->id, $kitchen->inventory_location_id);

        $this->assertSame(0, BigDecimal::of($mainRice)->compareTo('8.500000'));
        $this->assertSame(0, BigDecimal::of($kitchenRice)->compareTo('1.500000'));
        $this->assertSame(0, BigDecimal::of($mainOil)->compareTo('3.750000'));
        $this->assertSame(0, BigDecimal::of($kitchenOil)->compareTo('1.250000'));

        $this->assertSame(0, BigDecimal::of($mainRice)->plus($kitchenRice)->compareTo('10'));
        $this->assertSame(0, BigDecimal::of($mainOil)->plus($kitchenOil)->compareTo('5'));

        $mainValue = $this->balanceValue($this->rice->id, $this->mainStore->id)
            ->plus($this->balanceValue($this->oil->id, $this->mainStore->id));
        $kitchenValue = $this->balanceValue($this->rice->id, $kitchen->inventory_location_id)
            ->plus($this->balanceValue($this->oil->id, $kitchen->inventory_location_id));
        $this->assertSame(0, $mainValue->plus($kitchenValue)->compareTo('1400'));

        $this->get(route('restaurant.kitchen-inventory.balances.index'))
            ->assertOk()
            ->assertSee('Basmati Rice')
            ->assertSee('Cooking Oil');

        $this->get(route('restaurant.kitchen-inventory.assignments.slip', $assignment))
            ->assertOk()
            ->assertSee($assignment->slip_number)
            ->assertSee('Basmati Rice');

        $this->get(route('restaurant.kitchen-inventory.assignments.pdf', $assignment))
            ->assertOk();
    }

    public function test_assignment_blocked_when_source_stock_insufficient(): void
    {
        $kitchen = $this->kitchenMaster->create($this->owner, ['name' => 'Grill', 'code' => 'GRL']);

        $this->post(route('restaurant.kitchen-inventory.assignments.store'), [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $this->rice->id,
                'unit_id' => $this->kg->id,
                'quantity' => '25.000000',
            ]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, BigDecimal::of($this->balanceQty($this->rice->id, $this->mainStore->id))->compareTo('10'));
        $this->assertDatabaseCount('kitchen_stock_assignments', 0);
    }

    public function test_safe_reversal_restores_main_store_and_records_audit(): void
    {
        $kitchen = $this->kitchenMaster->create($this->owner, ['name' => 'Tandoor', 'code' => 'TND']);
        $assignment = $this->assignments->confirmAssignment($this->owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => 'assign-reverse-1',
            'items' => [[
                'inventory_item_id' => $this->rice->id,
                'unit_id' => $this->kg->id,
                'quantity' => '2.000000',
            ]],
        ]);

        $this->post(route('restaurant.kitchen-inventory.assignments.reverse', $assignment), [
            'reversal_reason' => 'Issued to wrong kitchen',
            'idempotency_key' => 'reverse-1',
        ])->assertRedirect(route('restaurant.kitchen-inventory.assignments.show', $assignment));

        $this->assertSame('reversed', $assignment->fresh()->status);
        $this->assertSame(0, BigDecimal::of($this->balanceQty($this->rice->id, $this->mainStore->id))->compareTo('10'));
        $this->assertSame(0, BigDecimal::of($this->balanceQty($this->rice->id, $kitchen->inventory_location_id))->compareTo('0'));
        $this->assertDatabaseHas('kitchen_stock_assignment_histories', [
            'assignment_id' => $assignment->id,
            'event' => 'reversed',
        ]);

        $this->post(route('restaurant.kitchen-inventory.assignments.reverse', $assignment), [
            'reversal_reason' => 'Issued to wrong kitchen',
            'idempotency_key' => 'reverse-1',
        ])->assertRedirect();
        $this->assertSame(1, $assignment->histories()->where('event', 'reversed')->count());
    }

    public function test_tenant_isolation_blocks_cross_restaurant_kitchen_access(): void
    {
        $kitchen = $this->kitchenMaster->create($this->owner, ['name' => 'Private', 'code' => 'PRV']);
        $assignment = $this->assignments->confirmAssignment($this->owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => 'tenant-assign-1',
            'items' => [[
                'inventory_item_id' => $this->rice->id,
                'unit_id' => $this->kg->id,
                'quantity' => '1.000000',
            ]],
        ]);

        $this->loginOwner($this->otherOwner);
        $this->get(route('restaurant.kitchen-inventory.assignments.show', $assignment))->assertNotFound();
        $this->get(route('restaurant.kitchen-inventory.kitchens.edit', $kitchen))
            ->assertRedirect(route('restaurant.kitchen-inventory.assignments.create'));
    }

    public function test_pos_and_kitchen_flow_does_not_auto_deduct_raw_materials(): void
    {
        $product = RestaurantMenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Rice Bowl',
            'price' => '120.00',
            'food_type' => 'veg',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $before = $this->balanceQty($this->rice->id, $this->mainStore->id);
        $kot = $this->postJson(route('pos.kot.store'), [
            'idempotency_key' => 'no-auto-deduct-kot',
            'items_json' => json_encode([
                ['menu_item_id' => $product->id, 'quantity' => 2, 'instructions' => null],
            ], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'takeaway',
        ]);
        $kot->assertOk();
        $orderId = (int) $kot->json('order_id');
        $ticket = RestaurantPosKot::query()->where('pos_order_id', $orderId)->firstOrFail();

        $this->patch(route('restaurant.kitchen.status', $ticket), ['status' => 'accepted'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $ticket->fresh()), ['status' => 'preparing'])->assertRedirect();
        $this->patch(route('restaurant.kitchen.status', $ticket->fresh()), ['status' => 'ready'])->assertRedirect();

        $this->postJson(route('pos.orders.store'), [
            'idempotency_key' => 'no-auto-deduct-pay',
            'items_json' => json_encode([
                ['menu_item_id' => $product->id, 'quantity' => 2, 'instructions' => null],
            ], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_verified' => '1',
            'cash_received' => '500.00',
            'resumed_order_id' => $orderId,
        ])->assertOk();

        $this->assertSame(0, BigDecimal::of($before)->compareTo($this->balanceQty($this->rice->id, $this->mainStore->id)));
        $this->assertSame(0, InventoryMovement::query()
            ->where('restaurant_id', $this->restaurant->id)
            ->where('movement_type', 'consumption')
            ->count());
        $order = RestaurantPosOrder::query()->findOrFail($orderId);
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_sidebar_and_pages_render(): void
    {
        $this->get(route('restaurant.kitchen-inventory.kitchens.index'))
            ->assertRedirect(route('restaurant.kitchen-inventory.assignments.create'));
        $this->get(route('restaurant.kitchen-inventory.assignments.create'))
            ->assertOk()
            ->assertSee('Stock Transfer to Kitchen')
            ->assertDontSee('Select kitchen')
            ->assertSee('Kitchen Inventory');
        $this->get(route('restaurant.dashboard'))
            ->assertOk()
            ->assertSee('Stock Transfer to Kitchen')
            ->assertDontSee('Kitchen Master');
        $this->get(route('restaurant.kitchen-inventory.assignments.index'))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.balances.index'))
            ->assertOk()
            ->assertDontSee('All kitchens');
    }

    public function test_service_rejects_duplicate_items_in_one_assignment(): void
    {
        $kitchen = $this->kitchenMaster->create($this->owner, ['name' => 'Bakery', 'code' => 'BKR']);

        $this->expectException(ValidationException::class);
        $this->assignments->confirmAssignment($this->owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => 'dup-items',
            'items' => [
                ['inventory_item_id' => $this->rice->id, 'unit_id' => $this->kg->id, 'quantity' => '1'],
                ['inventory_item_id' => $this->rice->id, 'unit_id' => $this->kg->id, 'quantity' => '1'],
            ],
        ]);
    }

    private function balanceQty(int $itemId, int $locationId): string
    {
        $qty = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
            ->where('inventory_item_id', $itemId)
            ->where('location_id', $locationId)
            ->value('quantity');

        return BigDecimal::of((string) ($qty ?? '0'))->toScale(6)->__toString();
    }

    private function balanceValue(int $itemId, int $locationId): BigDecimal
    {
        $row = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
            ->where('inventory_item_id', $itemId)
            ->where('location_id', $locationId)
            ->first();
        if (! $row) {
            return BigDecimal::zero();
        }

        return BigDecimal::of((string) $row->quantity)->multipliedBy((string) $row->average_unit_cost);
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
            'name' => 'Owner',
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
            $featureId = SaasFeature::query()->where('code', $featureCode)->value('id');
            if ($featureId) {
                $plan->features()->attach($featureId, [
                    'is_enabled' => true,
                    'limit_value' => null,
                ]);
            }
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
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);
    }
}
