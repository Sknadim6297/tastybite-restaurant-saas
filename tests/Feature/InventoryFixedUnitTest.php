<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\Restaurant;
use App\Models\RestaurantSubscription;
use App\Models\SaasFeature;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DirectPurchaseService;
use App\Services\InventoryFixedUnitService;
use App\Services\KitchenMasterService;
use App\Services\KitchenStockAssignmentService;
use App\Services\MainStoreLocationService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryFixedUnitTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Fixed Unit House', 'fixed-unit-house');
        $this->owner = $this->createOwner($this->restaurant, 'owner@fixed-unit-house.test');
        $this->enablePosAndKitchen($this->restaurant, 'fixed-unit-plan');
        $this->loginOwner($this->owner);
    }

    public function test_fixed_units_auto_provision_and_owner_cannot_manage_units(): void
    {
        $units = app(InventoryFixedUnitService::class)->ensureFixedUnits((int) $this->restaurant->id);
        $this->assertCount(10, $units);
        $this->assertTrue($units->contains(fn (InventoryUnit $unit) => $unit->abbreviation === 'kg'));
        $this->assertTrue($units->contains(fn (InventoryUnit $unit) => $unit->abbreviation === 'pcs'));

        $again = app(InventoryFixedUnitService::class)->ensureFixedUnits((int) $this->restaurant->id);
        $this->assertSame(
            $units->pluck('id')->sort()->values()->all(),
            $again->pluck('id')->sort()->values()->all()
        );

        $this->get(route('restaurant.inventory.units.index'))
            ->assertRedirect(route('restaurant.inventory.categories.index'));
        $this->post(route('restaurant.inventory.units.store'), [
            'name' => 'Custom',
            'abbreviation' => 'cust',
            'dimension' => 'mass',
        ])->assertRedirect(route('restaurant.inventory.categories.index'));
        $this->assertDatabaseMissing('inventory_units', [
            'restaurant_id' => $this->restaurant->id,
            'abbreviation' => 'cust',
        ]);

        $this->get(route('restaurant.inventory.items.create'))
            ->assertOk()
            ->assertSee('Kilogram')
            ->assertSee('Bag')
            ->assertSee('Dozen')
            ->assertDontSee('Units & Conversions')
            ->assertDontSee('Purchase unit');
        $this->get(route('restaurant.dashboard'))
            ->assertOk()
            ->assertSee('Item Categories')
            ->assertDontSee('Categories & Units');
    }

    public function test_purchase_and_assignment_use_item_unit_without_conversion_setup(): void
    {
        $units = app(InventoryFixedUnitService::class)->catalogUnits((int) $this->restaurant->id);
        $kg = $units->firstWhere('abbreviation', 'kg');
        $category = InventoryCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Raw',
            'status' => 'active',
        ]);
        $rice = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'base_unit_id' => $kg->id,
            'item_code' => 'RICE01',
            'name' => 'Rice',
            'reorder_level' => '0',
            'reorder_quantity' => '0',
            'standard_cost' => '40',
            'tax_rate' => '0',
            'status' => 'active',
        ]);
        $vendor = Vendor::create([
            'restaurant_id' => $this->restaurant->id,
            'vendor_code' => 'VNDFIX1',
            'name' => 'Grain Mart',
            'mobile' => '9000099999',
            'status' => 'active',
            'country' => 'India',
            'payment_terms_days' => 0,
            'created_by' => $this->owner->id,
        ]);

        app(DirectPurchaseService::class)->purchaseAndReceive($this->owner, [
            'vendor_id' => $vendor->id,
            'purchase_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $rice->id,
                'quantity' => '100',
                'unit_price' => '40',
            ]],
        ]);

        $main = app(MainStoreLocationService::class)->resolveMainStore((int) $this->restaurant->id);
        $this->assertSame(0, $this->qty($rice->id, $main->id)->compareTo('100'));

        $kitchen = app(KitchenMasterService::class)->create($this->owner, [
            'name' => 'Main Kitchen',
            'status' => 'active',
        ]);
        app(KitchenStockAssignmentService::class)->confirmAssignment($this->owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $rice->id,
                'quantity' => '40',
            ]],
        ]);

        $this->assertSame(0, $this->qty($rice->id, $main->id)->compareTo('60'));
        $this->assertSame(0, $this->qty($rice->id, (int) $kitchen->inventory_location_id)->compareTo('40'));

        try {
            app(KitchenStockAssignmentService::class)->confirmAssignment($this->owner, [
                'kitchen_id' => $kitchen->id,
                'business_date' => now()->toDateString(),
                'idempotency_key' => (string) Str::uuid(),
                'items' => [[
                    'inventory_item_id' => $rice->id,
                    'quantity' => '70',
                ]],
            ]);
            $this->fail('Expected insufficient stock validation.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'Insufficient Main Store stock',
                collect($exception->errors())->flatten()->first() ?? ''
            );
        }
    }

    private function qty(int $itemId, int $locationId): BigDecimal
    {
        $value = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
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
