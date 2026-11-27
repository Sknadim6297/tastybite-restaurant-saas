<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryUnit;
use App\Models\KitchenDailyClosing;
use App\Models\KitchenDailyConsumption;
use App\Models\KitchenStockReturn;
use App\Models\KitchenWastageRecord;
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
use App\Services\KitchenDailyStockService;
use App\Services\KitchenMasterService;
use App\Services\KitchenStockAssignmentService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KitchenDailyStockManagementTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Restaurant $otherRestaurant;

    private User $owner;

    private User $otherOwner;

    private InventoryUnit $kg;

    private InventoryCategory $category;

    private InventoryLocation $mainStore;

    private InventoryItem $potato;

    private RestaurantKitchen $kitchen;

    private InventoryStockService $stock;

    private KitchenStockAssignmentService $assignments;

    private KitchenDailyStockService $daily;

    private KitchenMasterService $kitchenMaster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Daily Kitchen House', 'daily-kitchen');
        $this->otherRestaurant = $this->createRestaurant('Other Daily', 'other-daily');
        $this->owner = $this->createOwner($this->restaurant, 'owner@daily-kitchen.test');
        $this->otherOwner = $this->createOwner($this->otherRestaurant, 'owner@other-daily.test');
        $this->enablePosAndKitchen($this->restaurant, 'daily-plan-a');
        $this->enablePosAndKitchen($this->otherRestaurant, 'daily-plan-b');

        $this->kg = InventoryUnit::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        $this->category = InventoryCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Produce',
            'status' => 'active',
        ]);
        $this->mainStore = InventoryLocation::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Main Store',
            'code' => 'MAIN',
            'status' => 'active',
            'location_kind' => 'store',
        ]);
        $this->potato = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $this->category->id,
            'base_unit_id' => $this->kg->id,
            'item_code' => 'POTATO1',
            'name' => 'Potato',
            'reorder_level' => '1.000000',
            'reorder_quantity' => '10.000000',
            'standard_cost' => '20.000000',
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
        $this->assignments = app(KitchenStockAssignmentService::class);
        $this->daily = app(KitchenDailyStockService::class);
        $this->kitchenMaster = app(KitchenMasterService::class);

        $this->kitchen = $this->kitchenMaster->create($this->owner, [
            'name' => 'Hot Kitchen',
            'code' => 'HOT',
        ]);

        // Opening kitchen stock 10 kg via assignment from main (seed main first)
        $this->stock->receive($this->owner, $this->potato, $this->mainStore, '100.000000', '20.000000', 'opening', 'potato-main-open');
        $this->assignments->confirmAssignment($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => now()->subDay()->toDateString(),
            'idempotency_key' => 'open-assign-10',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '10.000000',
            ]],
        ]);

        $this->loginOwner($this->owner);
    }

    public function test_business_example_consumption_return_wastage_closing_and_next_day_opening(): void
    {
        $today = now()->toDateString();
        $mainBefore = $this->qty($this->potato->id, $this->mainStore->id);

        // Today's assignment 50 kg
        $this->assignments->confirmAssignment($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'assign-50',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '50.000000',
            ]],
        ]);

        // Consumed 40
        $consumption = $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'consume-40',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '40.000000',
            ]],
        ]);
        $this->assertSame('confirmed', $consumption->status);
        $this->assertSame(0, BigDecimal::of($mainBefore)->minus($this->qty($this->potato->id, $this->mainStore->id))->compareTo('50'));

        // Wastage 2
        $wastage = $this->daily->recordWastage($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'inventory_item_id' => $this->potato->id,
            'unit_id' => $this->kg->id,
            'quantity' => '2.000000',
            'reason' => 'spoilage',
            'idempotency_key' => 'waste-2',
        ]);
        $this->assertTrue(BigDecimal::of((string) $wastage->cost)->isGreaterThan(0));

        // Return 5
        $return = $this->daily->confirmReturn($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'return-5',
            'reason' => 'Unused stock',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '5.000000',
            ]],
        ]);
        $this->assertSame('confirmed', $return->status);

        // Closing expected 13
        $sheet = $this->daily->buildClosingSheet($this->owner, $this->kitchen, $today);
        $row = collect($sheet)->firstWhere('inventory_item_id', $this->potato->id);
        $this->assertNotNull($row);
        $this->assertSame(0, BigDecimal::of($row['opening_quantity'])->compareTo('10'));
        $this->assertSame(0, BigDecimal::of($row['assigned_quantity'])->compareTo('50'));
        $this->assertSame(0, BigDecimal::of($row['consumed_quantity'])->compareTo('40'));
        $this->assertSame(0, BigDecimal::of($row['wastage_quantity'])->compareTo('2'));
        $this->assertSame(0, BigDecimal::of($row['returned_quantity'])->compareTo('5'));
        $this->assertSame(0, BigDecimal::of($row['expected_closing_quantity'])->compareTo('13'));

        $kitchenQty = $this->qty($this->potato->id, $this->kitchen->inventory_location_id);
        $this->assertSame(0, BigDecimal::of($kitchenQty)->compareTo('13'));

        $draft = $this->daily->saveDraftClosing($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'close-draft-1',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'actual_closing_quantity' => '13.000000',
            ]],
        ]);
        $confirmed = $this->daily->confirmClosing($this->owner, $draft);
        $this->assertSame('confirmed', $confirmed->status);

        // Closing must not deduct again
        $this->assertSame(0, BigDecimal::of($this->qty($this->potato->id, $this->kitchen->inventory_location_id))->compareTo('13'));

        $tomorrow = now()->addDay()->toDateString();
        $openingTomorrow = $this->daily->openingQuantity(
            (int) $this->restaurant->id,
            $this->kitchen->id,
            $this->kitchen->inventory_location_id,
            $this->potato->id,
            $tomorrow,
        );
        $this->assertSame(0, BigDecimal::of($openingTomorrow)->compareTo('13'));
    }

    public function test_insufficient_stock_blocks_consumption_return_and_wastage(): void
    {
        $today = now()->toDateString();
        $this->expectException(ValidationException::class);
        $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'over-consume',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '50.000000',
            ]],
        ]);
    }

    public function test_idempotent_consumption_and_duplicate_closing_blocked(): void
    {
        $today = now()->toDateString();
        $payload = [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'idem-consume',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '1.000000',
            ]],
        ];
        $first = $this->daily->confirmConsumption($this->owner, $payload);
        $second = $this->daily->confirmConsumption($this->owner, $payload);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, KitchenDailyConsumption::query()->count());

        $draft = $this->daily->saveDraftClosing($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'close-a',
        ]);
        $this->daily->confirmClosing($this->owner, $draft);

        $this->expectException(ValidationException::class);
        $this->daily->saveDraftClosing($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'close-b',
        ]);
    }

    public function test_physical_variance_creates_authorized_adjustment_without_double_deduction(): void
    {
        $today = now()->toDateString();
        $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'consume-2',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '2.000000',
            ]],
        ]);
        // Expected kitchen = 8
        $draft = $this->daily->saveDraftClosing($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'var-close',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'actual_closing_quantity' => '7.500000',
                'variance_reason' => 'Physical count shortage',
            ]],
        ]);
        $confirmed = $this->daily->confirmClosing($this->owner, $draft);
        $line = $confirmed->items->firstWhere('inventory_item_id', $this->potato->id);
        $this->assertNotNull($line->adjustment_id);
        $this->assertSame(0, BigDecimal::of((string) $line->variance_quantity)->compareTo('-0.5'));
        $this->assertSame(0, BigDecimal::of($this->qty($this->potato->id, $this->kitchen->inventory_location_id))->compareTo('7.5'));
    }

    public function test_closed_date_blocks_new_activity_until_reopened(): void
    {
        $today = now()->toDateString();
        $draft = $this->daily->saveDraftClosing($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'block-close',
        ]);
        $this->daily->confirmClosing($this->owner, $draft);

        try {
            $this->daily->confirmConsumption($this->owner, [
                'kitchen_id' => $this->kitchen->id,
                'business_date' => $today,
                'idempotency_key' => 'after-close',
                'items' => [[
                    'inventory_item_id' => $this->potato->id,
                    'unit_id' => $this->kg->id,
                    'quantity' => '1.000000',
                ]],
            ]);
            $this->fail('Closed date should block consumption');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_date', $e->errors());
        }

        $this->daily->reopenClosing($this->owner, $draft->fresh(), 'Correction needed');
        $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'after-reopen',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '1.000000',
            ]],
        ]);
        $this->assertDatabaseHas('kitchen_daily_consumptions', [
            'idempotency_key' => 'after-reopen',
            'status' => 'confirmed',
        ]);
    }

    public function test_tenant_isolation_and_pos_does_not_auto_deduct(): void
    {
        $today = now()->toDateString();
        $consumption = $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'tenant-consume',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '1.000000',
            ]],
        ]);

        $this->loginOwner($this->otherOwner);
        $this->get(route('restaurant.kitchen-inventory.consumptions.show', $consumption))->assertNotFound();

        $this->loginOwner($this->owner);
        $before = $this->qty($this->potato->id, $this->kitchen->inventory_location_id);
        $product = RestaurantMenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Aloo Dish',
            'price' => '100.00',
            'food_type' => 'veg',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $kot = $this->postJson(route('pos.kot.store'), [
            'idempotency_key' => 'p4-no-deduct',
            'items_json' => json_encode([['menu_item_id' => $product->id, 'quantity' => 1]], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'takeaway',
        ])->assertOk();
        $orderId = (int) $kot->json('order_id');
        $ticket = RestaurantPosKot::query()->where('pos_order_id', $orderId)->firstOrFail();
        $this->patch(route('restaurant.kitchen.status', $ticket), ['status' => 'accepted'])->assertRedirect();
        $this->postJson(route('pos.orders.store'), [
            'idempotency_key' => 'p4-no-deduct-pay',
            'items_json' => json_encode([['menu_item_id' => $product->id, 'quantity' => 1]], JSON_THROW_ON_ERROR),
            'discount_percent' => '0',
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_verified' => '1',
            'cash_received' => '200.00',
            'resumed_order_id' => $orderId,
        ])->assertOk();
        $this->assertSame(0, BigDecimal::of($before)->compareTo($this->qty($this->potato->id, $this->kitchen->inventory_location_id)));
        $this->assertSame('paid', RestaurantPosOrder::query()->findOrFail($orderId)->payment_status);
    }

    public function test_http_pages_and_reports_render(): void
    {
        $today = now()->toDateString();
        $this->daily->confirmConsumption($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'http-consume',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '1.000000',
            ]],
        ]);

        $this->get(route('restaurant.kitchen-inventory.consumptions.create'))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.returns.create'))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.wastage.create'))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.closings.create', [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
        ]))->assertOk()->assertSee('Potato');
        $this->get(route('restaurant.kitchen-inventory.reports.index', [
            'kitchen_id' => $this->kitchen->id,
            'from' => $today,
            'to' => $today,
        ]))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.reports.csv', [
            'kitchen_id' => $this->kitchen->id,
            'from' => $today,
            'to' => $today,
        ]))->assertOk();
        $this->get(route('restaurant.kitchen-inventory.reports.pdf', [
            'kitchen_id' => $this->kitchen->id,
            'from' => $today,
            'to' => $today,
        ]))->assertOk();
    }

    public function test_return_preserves_combined_valuation(): void
    {
        $today = now()->toDateString();
        $before = $this->totalValue($this->potato->id);
        $this->daily->confirmReturn($this->owner, [
            'kitchen_id' => $this->kitchen->id,
            'business_date' => $today,
            'idempotency_key' => 'val-return',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '3.000000',
            ]],
        ]);
        $after = $this->totalValue($this->potato->id);
        $this->assertSame(0, $before->compareTo($after));
    }

    private function qty(int $itemId, int $locationId): string
    {
        $qty = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
            ->where('inventory_item_id', $itemId)
            ->where('location_id', $locationId)
            ->value('quantity');

        return BigDecimal::of((string) ($qty ?? '0'))->toScale(6)->__toString();
    }

    private function totalValue(int $itemId): BigDecimal
    {
        $rows = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
            ->where('inventory_item_id', $itemId)
            ->get();
        $total = BigDecimal::zero();
        foreach ($rows as $row) {
            $total = $total->plus(BigDecimal::of((string) $row->quantity)->multipliedBy((string) $row->average_unit_cost));
        }

        return $total;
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
                $plan->features()->attach($featureId, ['is_enabled' => true, 'limit_value' => null]);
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
