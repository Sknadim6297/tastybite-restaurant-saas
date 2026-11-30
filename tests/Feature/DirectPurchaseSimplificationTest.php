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
use App\Services\KitchenMasterService;
use App\Services\KitchenStockAssignmentService;
use App\Services\MainStoreLocationService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DirectPurchaseSimplificationTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $owner;

    private InventoryUnit $kg;

    private InventoryItem $potato;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->restaurant = $this->createRestaurant('Simplify House', 'simplify-house');
        $this->owner = $this->createOwner($this->restaurant, 'owner@simplify-house.test');
        $this->enablePosAndKitchen($this->restaurant, 'simplify-plan');

        $this->kg = InventoryUnit::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        $category = InventoryCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Raw',
            'status' => 'active',
        ]);
        $this->potato = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'base_unit_id' => $this->kg->id,
            'item_code' => 'POT001',
            'name' => 'Potato',
            'reorder_level' => '5.000000',
            'reorder_quantity' => '20.000000',
            'standard_cost' => '25.000000',
            'tax_rate' => '5.00',
            'status' => 'active',
        ]);
        $this->vendor = Vendor::create([
            'restaurant_id' => $this->restaurant->id,
            'vendor_code' => 'VNDSIMP1',
            'name' => 'Fresh Mart',
            'mobile' => '9000011122',
            'status' => 'active',
            'country' => 'India',
            'payment_terms_days' => 0,
            'created_by' => $this->owner->id,
        ]);

        $this->loginOwner($this->owner);
    }

    public function test_main_store_auto_create_direct_purchase_assignment_and_over_assign_block(): void
    {
        $this->assertNull(app(MainStoreLocationService::class)->findExistingMainStore((int) $this->restaurant->id));

        $result = app(DirectPurchaseService::class)->purchaseAndReceive($this->owner, [
            'vendor_id' => $this->vendor->id,
            'purchase_date' => now()->toDateString(),
            'vendor_invoice_number' => 'INV-DP-1',
            'idempotency_key' => (string) Str::uuid(),
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'quantity' => '100',
                'unit_id' => $this->kg->id,
                'unit_price' => '25',
                'discount_amount' => '0',
                'tax_rate' => '5',
            ]],
        ]);

        $main = app(MainStoreLocationService::class)->resolveMainStore((int) $this->restaurant->id);
        $this->assertSame('Main Store', $main->name);
        $this->assertTrue((bool) $result['order']->fresh()->is_direct_purchase);
        $this->assertSame(0, $this->qty($this->potato->id, $main->id)->compareTo('100'));

        $kitchen = app(KitchenMasterService::class)->create($this->owner, [
            'name' => 'Biryani Kitchen',
            'status' => 'active',
        ]);

        $assignment = app(KitchenStockAssignmentService::class)->confirmAssignment($this->owner, [
            'kitchen_id' => $kitchen->id,
            'business_date' => now()->toDateString(),
            'idempotency_key' => (string) Str::uuid(),
            'received_by' => 'Chef Ali',
            'items' => [[
                'inventory_item_id' => $this->potato->id,
                'unit_id' => $this->kg->id,
                'quantity' => '50',
            ]],
        ]);

        $this->assertSame('Chef Ali', $assignment->received_by);
        $this->assertSame(0, $this->qty($this->potato->id, $main->id)->compareTo('50'));
        $this->assertSame(0, $this->qty($this->potato->id, $kitchen->inventory_location_id)->compareTo('50'));

        try {
            app(KitchenStockAssignmentService::class)->confirmAssignment($this->owner, [
                'kitchen_id' => $kitchen->id,
                'business_date' => now()->toDateString(),
                'idempotency_key' => (string) Str::uuid(),
                'items' => [[
                    'inventory_item_id' => $this->potato->id,
                    'unit_id' => $this->kg->id,
                    'quantity' => '60',
                ]],
            ]);
            $this->fail('Over-assignment should fail');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        $this->get(route('restaurant.inventory.stock.overview'))->assertOk()->assertSee('Potato');
        $this->get(route('restaurant.vendors.direct-purchase.create'))->assertOk()->assertSee('Direct Purchase');
        $this->get(route('restaurant.inventory.locations.index'))
            ->assertRedirect(route('restaurant.inventory.stock.overview'));
        $this->get(route('restaurant.inventory.items.create'))
            ->assertOk()
            ->assertSee('Item Master')
            ->assertDontSee('Default stock location');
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
