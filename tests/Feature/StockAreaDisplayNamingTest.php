<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryUnit;
use App\Models\Restaurant;
use App\Models\RestaurantKitchen;
use App\Models\RestaurantSubscription;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\InventoryStockService;
use App\Services\KitchenStockAssignmentService;
use App\Services\MainStoreLocationService;
use App\Support\StockAreaDisplay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAreaDisplayNamingTest extends TestCase
{
    use RefreshDatabase;

    public function test_helpers_normalize_legacy_kitchen_store_names(): void
    {
        $store = new InventoryLocation(['name' => 'Main Store', 'location_kind' => 'store']);
        $kitchenLoc = new InventoryLocation(['name' => 'Hot Kitchen Kitchen Store', 'location_kind' => 'kitchen']);
        $kitchen = new RestaurantKitchen(['name' => 'Hot Kitchen']);

        $this->assertSame('Main Store', stock_area($store));
        $this->assertSame('Kitchen', stock_area($kitchenLoc));
        $this->assertSame('Kitchen', stock_area($kitchen));
        $this->assertSame('Main Store → Kitchen', stock_transfer_direction($store, $kitchenLoc));
        $this->assertSame('Kitchen → Main Store', stock_transfer_direction($kitchenLoc, $store));
        $this->assertSame('Kitchen', StockAreaDisplay::kitchen());
    }

    public function test_owner_ui_hides_legacy_kitchen_store_names(): void
    {
        [$restaurant, $owner, $item, $main, $kitchen] = $this->seedRestaurantWithLegacyKitchenNames();
        $this->loginOwner($owner);

        app(InventoryStockService::class)->receive(
            $owner,
            $item,
            $main,
            '100.000000',
            '20.000000',
            'opening',
            'naming-open-100'
        );

        app(KitchenStockAssignmentService::class)->confirmAssignment($owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $item->id,
                'quantity' => '25',
            ]],
        ]);

        $this->assertDatabaseHas('inventory_locations', [
            'id' => $kitchen->inventory_location_id,
            'name' => 'Hot Kitchen Kitchen Store',
        ]);

        $history = $this->get(route('restaurant.kitchen-inventory.assignments.index'));
        $history->assertOk();
        $history->assertDontSee('Kitchen Store');
        $history->assertDontSee('Hot Kitchen');
        $history->assertSee('Main Store → Kitchen', false);

        $assignmentId = DB::table('kitchen_stock_assignments')
            ->where('restaurant_id', $restaurant->id)
            ->latest('id')
            ->value('id');
        $this->assertNotNull($assignmentId);

        $show = $this->get(route('restaurant.kitchen-inventory.assignments.show', $assignmentId));
        $show->assertOk();
        $show->assertDontSee('Kitchen Store');
        $show->assertDontSee('Hot Kitchen');

        $slip = $this->get(route('restaurant.kitchen-inventory.assignments.slip', $assignmentId));
        $slip->assertOk();
        $slip->assertDontSee('Kitchen Store');
        $slip->assertSee('Main Store → Kitchen', false);

        $balances = $this->get(route('restaurant.kitchen-inventory.balances.index'));
        $balances->assertOk();
        $balances->assertDontSee('Kitchen Store');
        $balances->assertDontSee('Hot Kitchen');

        $overview = $this->get(route('restaurant.inventory.stock.overview'));
        $overview->assertOk();
        $overview->assertDontSee('Kitchen Store');
        $overview->assertSee('Main Store', false);
    }

    /**
     * @return array{0:Restaurant,1:User,2:InventoryItem,3:InventoryLocation,4:RestaurantKitchen}
     */
    private function seedRestaurantWithLegacyKitchenNames(): array
    {
        $restaurant = Restaurant::create([
            'name' => 'Naming Cafe',
            'slug' => 'naming-cafe-'.Str::lower(Str::random(6)),
            'email' => 'naming-'.Str::lower(Str::random(6)).'@example.test',
            'status' => 'active',
        ]);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Owner',
            'email' => 'owner-naming-'.Str::lower(Str::random(6)).'@example.test',
            'password' => 'StrongTestPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $this->enableFeatures($restaurant);

        $main = app(MainStoreLocationService::class)->ensureMainStore((int) $restaurant->id);

        $kitchenLocation = InventoryLocation::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Hot Kitchen Kitchen Store',
            'code' => 'KIT-HOT',
            'description' => 'Legacy kitchen location label',
            'status' => 'active',
            'location_kind' => 'kitchen',
        ]);
        $kitchen = RestaurantKitchen::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Hot Kitchen',
            'code' => 'HOT',
            'description' => 'Legacy kitchen name',
            'inventory_location_id' => $kitchenLocation->id,
            'status' => 'active',
        ]);

        DB::table('inventory_settings')->updateOrInsert(
            ['restaurant_id' => $restaurant->id],
            [
                'default_location_id' => $main->id,
                'default_kitchen_id' => $kitchen->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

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
        $item = InventoryItem::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'base_unit_id' => $kg->id,
            'item_code' => 'ON001',
            'name' => 'Onion',
            'reorder_level' => '1.000000',
            'reorder_quantity' => '5.000000',
            'standard_cost' => '20.000000',
            'tax_rate' => '0.00',
            'status' => 'active',
        ]);

        return [$restaurant, $owner, $item, $main, $kitchen];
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
            'name' => 'naming-'.$restaurant->id,
            'code' => 'NM'.$restaurant->id,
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
