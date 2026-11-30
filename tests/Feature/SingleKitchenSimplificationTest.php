<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\Restaurant;
use App\Models\RestaurantKitchen;
use App\Models\RestaurantSubscription;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\DefaultKitchenService;
use App\Services\InventoryStockService;
use App\Services\KitchenMasterService;
use App\Services\KitchenStockAssignmentService;
use App\Services\MainStoreLocationService;
use App\Services\RestaurantProvisioningService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SingleKitchenSimplificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisioning_creates_main_store_and_default_kitchen(): void
    {
        $result = app(RestaurantProvisioningService::class)->provision(
            [
                'name' => 'Single Kitchen Cafe',
                'slug' => 'single-kitchen-cafe',
                'email' => 'cafe@single-kitchen.test',
                'status' => 'active',
                'approval_status' => 'approved',
            ],
            [
                'name' => 'Cafe Owner',
                'email' => 'owner@single-kitchen.test',
                'status' => 'active',
            ]
        );

        $restaurantId = (int) $result['restaurant']->id;
        $main = app(MainStoreLocationService::class)->resolveMainStore($restaurantId);
        $kitchen = app(DefaultKitchenService::class)->resolveDefaultKitchen($restaurantId);

        $this->assertSame('Main Store', $main->name);
        $this->assertSame('Kitchen', $kitchen->name);
        $this->assertSame(1, RestaurantKitchen::query()
            ->where('restaurant_id', $restaurantId)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->count());
        $this->assertDatabaseHas('inventory_settings', [
            'restaurant_id' => $restaurantId,
            'default_kitchen_id' => $kitchen->id,
            'default_location_id' => $main->id,
        ]);
    }

    public function test_potato_stock_reconciliation_without_kitchen_selection(): void
    {
        [$restaurant, $owner, $kg, $potato] = $this->seedRestaurant();
        $this->loginOwner($owner);

        $main = app(MainStoreLocationService::class)->ensureMainStore((int) $restaurant->id);
        $kitchen = app(DefaultKitchenService::class)->ensureDefaultKitchen((int) $restaurant->id);

        app(InventoryStockService::class)->receive(
            $owner,
            $potato,
            $main,
            '100.000000',
            '20.000000',
            'opening',
            'potato-open-100'
        );

        $this->get(route('restaurant.kitchen-inventory.assignments.create'))
            ->assertOk()
            ->assertDontSee('name="kitchen_id"', false)
            ->assertSee('Transfer date')
            ->assertSee('Available Main Store');

        $this->post(route('restaurant.kitchen-inventory.assignments.store'), [
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $potato->id,
                'quantity' => '40',
            ]],
        ])->assertRedirect();

        $this->assertSame(0, $this->qty($restaurant->id, $potato->id, $main->id)->compareTo('60'));
        $this->assertSame(0, $this->qty($restaurant->id, $potato->id, $kitchen->inventory_location_id)->compareTo('40'));

        $rejected = false;
        try {
            app(KitchenStockAssignmentService::class)->confirmAssignment($owner, [
                'kitchen_id' => $kitchen->id,
                'business_date' => now()->toDateString(),
                'idempotency_key' => (string) Str::uuid(),
                'items' => [[
                    'inventory_item_id' => $potato->id,
                    'quantity' => '70',
                ]],
            ]);
        } catch (ValidationException) {
            $rejected = true;
        }
        $this->assertTrue($rejected);

        $this->post(route('restaurant.kitchen-inventory.consumptions.store'), [
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $potato->id,
                'quantity' => '20',
            ]],
        ])->assertRedirect();

        $this->post(route('restaurant.kitchen-inventory.returns.store'), [
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $potato->id,
                'quantity' => '5',
            ]],
        ])->assertRedirect();

        $this->post(route('restaurant.kitchen-inventory.wastage.store'), [
            'business_date' => now()->toDateString(),
            'inventory_item_id' => $potato->id,
            'quantity' => '2',
            'reason' => 'spoilage',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $mainQty = $this->qty($restaurant->id, $potato->id, $main->id);
        $kitchenQty = $this->qty($restaurant->id, $potato->id, $kitchen->inventory_location_id);
        $this->assertSame(0, $mainQty->compareTo('65'));
        $this->assertSame(0, $kitchenQty->compareTo('13'));
        $this->assertSame(0, $mainQty->plus($kitchenQty)->compareTo('78'));

        foreach ([
            'restaurant.kitchen-inventory.consumptions.create',
            'restaurant.kitchen-inventory.returns.create',
            'restaurant.kitchen-inventory.wastage.create',
            'restaurant.kitchen-inventory.closings.create',
            'restaurant.kitchen-inventory.balances.index',
            'restaurant.kitchen-inventory.reports.index',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertDontSee('Select kitchen')
                ->assertDontSee('All kitchens');
        }
    }

    public function test_multiple_active_kitchens_without_default_report_conflict(): void
    {
        [$restaurant, $owner] = $this->seedRestaurant();
        $master = app(KitchenMasterService::class);
        $master->create($owner, ['name' => 'Kitchen A', 'code' => 'KA']);
        $master->create($owner, ['name' => 'Kitchen B', 'code' => 'KB']);

        $this->expectException(ValidationException::class);
        app(DefaultKitchenService::class)->ensureDefaultKitchen((int) $restaurant->id);
    }

    public function test_existing_single_kitchen_is_reused(): void
    {
        [$restaurant, $owner] = $this->seedRestaurant();
        $existing = app(KitchenMasterService::class)->create($owner, [
            'name' => 'Hot Line',
            'code' => 'HOT',
        ]);

        $resolved = app(DefaultKitchenService::class)->ensureDefaultKitchen((int) $restaurant->id);
        $again = app(DefaultKitchenService::class)->ensureDefaultKitchen((int) $restaurant->id);

        $this->assertSame((int) $existing->id, (int) $resolved->id);
        $this->assertSame((int) $existing->id, (int) $again->id);
        $this->assertSame(1, RestaurantKitchen::query()
            ->where('restaurant_id', $restaurant->id)
            ->count());
    }

    /**
     * @return array{0:Restaurant,1:User,2:InventoryUnit,3:InventoryItem}
     */
    private function seedRestaurant(): array
    {
        $restaurant = Restaurant::create([
            'name' => 'Potato House',
            'slug' => 'potato-house-'.Str::lower(Str::random(6)),
            'email' => 'potato-'.Str::lower(Str::random(6)).'@example.test',
            'status' => 'active',
        ]);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Owner',
            'email' => 'owner-'.Str::lower(Str::random(6)).'@example.test',
            'password' => 'StrongTestPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $this->enableFeatures($restaurant);

        $kg = InventoryUnit::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        $category = InventoryCategory::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Veg',
            'status' => 'active',
        ]);
        $potato = InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'base_unit_id' => $kg->id,
            'item_code' => 'POT001',
            'name' => 'Potato',
            'reorder_level' => '1.000000',
            'reorder_quantity' => '5.000000',
            'standard_cost' => '20.000000',
            'tax_rate' => '0.00',
            'status' => 'active',
        ]);

        return [$restaurant, $owner, $kg, $potato];
    }

    private function qty(int $restaurantId, int $itemId, int $locationId): BigDecimal
    {
        $value = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $restaurantId)
            ->where('inventory_item_id', $itemId)
            ->where('location_id', $locationId)
            ->value('quantity');

        return BigDecimal::of((string) ($value ?? '0'));
    }

    private function loginOwner(User $owner): void
    {
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);
    }

    private function enableFeatures(Restaurant $restaurant): void
    {
        $plan = SubscriptionPlan::create([
            'name' => 'single-kitchen-'.$restaurant->id,
            'code' => 'SK'.$restaurant->id,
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
