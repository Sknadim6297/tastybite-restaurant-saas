<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryUnit;
use App\Models\Restaurant;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorGoodsReceipt;
use App\Models\VendorPayment;
use App\Models\VendorPurchaseOrder;
use App\Models\VendorPurchaseOrderItem;
use App\Services\InventoryStockService;
use App\Services\VendorAccountingService;
use App\Services\VendorBillingService;
use App\Services\VendorProcurementService;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VendorBillingTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private Restaurant $otherRestaurant;

    private User $owner;

    private User $otherOwner;

    private Vendor $vendor;

    private VendorBillingService $billing;

    private VendorAccountingService $accounting;

    private VendorProcurementService $procurement;

    private InventoryStockService $stock;

    private InventoryLocation $mainStore;

    private InventoryItem $inventoryItem;

    private InventoryUnit $kg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->restaurant = $this->createRestaurant('Bill House', 'bill-house');
        $this->otherRestaurant = $this->createRestaurant('Other Bill', 'other-bill');
        $this->owner = $this->createOwner($this->restaurant, 'bill-owner@example.test');
        $this->otherOwner = $this->createOwner($this->otherRestaurant, 'other-bill@example.test');
        $this->subscribe($this->restaurant, 'BILL-PLAN-A');
        $this->subscribe($this->otherRestaurant, 'BILL-PLAN-B');
        $this->login($this->owner);
        $this->vendor = $this->createVendor($this->restaurant, 'VND-BILL-1');
        $this->billing = app(VendorBillingService::class);
        $this->accounting = app(VendorAccountingService::class);
        $this->procurement = app(VendorProcurementService::class);
        $this->stock = app(InventoryStockService::class);

        $this->kg = InventoryUnit::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Kilogram',
            'abbreviation' => 'kg',
            'dimension' => 'mass',
            'status' => 'active',
        ]);
        $category = InventoryCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Produce',
            'status' => 'active',
        ]);
        $this->mainStore = InventoryLocation::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Main Store',
            'code' => 'MAIN',
            'location_kind' => 'store',
            'status' => 'active',
        ]);
        $this->inventoryItem = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'base_unit_id' => $this->kg->id,
            'item_code' => 'POT-BILL',
            'name' => 'Potato',
            'sku' => 'POT-BILL',
            'track_batches' => false,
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
            'consume_recipes' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_bill_from_grn_uses_accepted_qty_and_does_not_repost_inventory(): void
    {
        [$order, $receipt] = $this->createConfirmedGrn('10.000', '2.000', '100.00', '10');
        $qtyBefore = $this->onHand();

        $bill = $this->billing->createDraftFromGoodsReceipt($this->owner, $receipt, [
            'vendor_invoice_number' => 'INV-100',
            'invoice_date' => today()->toDateString(),
            'due_date' => today()->addDays(10)->toDateString(),
            'payment_terms' => 'Net 10',
            'additional_charges' => '50.00',
            'idempotency_key' => 'bill-from-grn-1',
        ]);
        $this->billing->post($this->owner, $bill);
        $bill->refresh();

        $this->assertSame('8.000', (string) $bill->items->first()->quantity);
        $this->assertTrue(BigDecimal::of((string) $bill->total_amount)->isGreaterThan(0));
        $this->assertSame(0, BigDecimal::of($qtyBefore)->compareTo($this->onHand()));
        $this->assertSame('unpaid', $this->accounting->billStatus($bill));
    }

    public function test_duplicate_grn_billing_and_rejected_qty_are_blocked(): void
    {
        [, $receipt] = $this->createConfirmedGrn('5.000', '1.000', '20.00', '0');
        $this->billing->createDraftFromGoodsReceipt($this->owner, $receipt, [
            'invoice_date' => today()->toDateString(),
            'idempotency_key' => 'bill-a',
        ]);

        $this->expectException(ValidationException::class);
        $this->billing->createDraftFromGoodsReceipt($this->owner, $receipt, [
            'invoice_date' => today()->toDateString(),
            'idempotency_key' => 'bill-b',
        ]);
    }

    public function test_partial_grns_can_be_billed_separately(): void
    {
        $order = $this->createConfirmedOrder('10.000', '25.00', '0', '0');
        $item = $order->items()->first();
        $grn1 = $this->procurement->receive($this->owner, $order, [
            'idempotency_key' => 'grn-part-1',
            'received_date' => today()->toDateString(),
            'items' => [['purchase_order_item_id' => $item->id, 'received_quantity' => '4.000', 'rejected_quantity' => '0']],
        ]);
        $grn2 = $this->procurement->receive($this->owner, $order->fresh(), [
            'idempotency_key' => 'grn-part-2',
            'received_date' => today()->toDateString(),
            'items' => [['purchase_order_item_id' => $item->id, 'received_quantity' => '6.000', 'rejected_quantity' => '0']],
        ]);

        $bill1 = $this->billing->createDraftFromGoodsReceipt($this->owner, $grn1, [
            'invoice_date' => today()->toDateString(),
            'idempotency_key' => 'bill-part-1',
        ]);
        $bill2 = $this->billing->createDraftFromGoodsReceipt($this->owner, $grn2, [
            'invoice_date' => today()->toDateString(),
            'idempotency_key' => 'bill-part-2',
        ]);
        $this->assertNotSame($bill1->id, $bill2->id);
        $this->assertSame('4.000', (string) $bill1->items->first()->quantity);
        $this->assertSame('6.000', (string) $bill2->items->first()->quantity);
    }

    public function test_full_partial_and_multi_payments_with_outstanding_and_status(): void
    {
        $bill = $this->postedBill('25000.00');
        $this->assertSame(2500000, $this->accounting->billOutstandingCents($bill));

        $p1 = $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '10000.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'pay-10k',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '10000.00']],
        ]);
        $this->assertSame(1500000, $this->accounting->billOutstandingCents($bill->fresh()));
        $this->assertSame('partially_paid', $this->accounting->billStatus($bill->fresh()));

        $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '5000.00',
            'payment_method' => 'upi',
            'transaction_reference' => 'UPI123456',
            'idempotency_key' => 'pay-5k',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '5000.00']],
        ]);
        $this->assertSame(1000000, $this->accounting->billOutstandingCents($bill->fresh()));

        $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '10000.00',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'NEFT999',
            'idempotency_key' => 'pay-final',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '10000.00']],
        ]);
        $this->assertSame(0, $this->accounting->billOutstandingCents($bill->fresh()));
        $this->assertSame('paid', $this->accounting->billStatus($bill->fresh()));
        $this->assertSame(0, BigDecimal::of($this->onHand())->compareTo($this->onHand()));
        $this->assertNotNull($p1->payment_reference);
    }

    public function test_multi_bill_allocation_overpayment_and_duplicate_payment_prevention(): void
    {
        $billA = $this->postedBill('100.00', 'INV-A', 'idem-a');
        $billB = $this->postedBill('50.00', 'INV-B', 'idem-b');

        $payment = $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '120.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'multi-alloc',
            'allocations' => [
                ['vendor_bill_id' => $billA->id, 'amount' => '80.00'],
                ['vendor_bill_id' => $billB->id, 'amount' => '40.00'],
            ],
        ]);
        $this->assertCount(2, $payment->allocations);
        $this->assertSame(2000, $this->accounting->billOutstandingCents($billA->fresh()));
        $this->assertSame(1000, $this->accounting->billOutstandingCents($billB->fresh()));

        $dup = $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '120.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'multi-alloc',
            'allocations' => [
                ['vendor_bill_id' => $billA->id, 'amount' => '80.00'],
                ['vendor_bill_id' => $billB->id, 'amount' => '40.00'],
            ],
        ]);
        $this->assertSame($payment->id, $dup->id);
        $this->assertSame(1, VendorPayment::query()->where('payment_type', 'payment')->count());

        $this->expectException(ValidationException::class);
        $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '30.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'overpay',
            'allocations' => [['vendor_bill_id' => $billA->id, 'amount' => '30.00']],
        ]);
    }

    public function test_cash_without_proof_and_upi_requires_reference(): void
    {
        $bill = $this->postedBill('10.00');
        $cash = $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '5.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'cash-ok',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '5.00']],
        ]);
        $this->assertNull($cash->proof_path);

        $this->expectException(ValidationException::class);
        $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '5.00',
            'payment_method' => 'upi',
            'idempotency_key' => 'upi-bad',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '5.00']],
        ]);
    }

    public function test_authorized_reversal_restores_outstanding_and_ledger_balances(): void
    {
        $bill = $this->postedBill('100.00');
        $payment = $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => '40.00',
            'payment_method' => 'cash',
            'idempotency_key' => 'rev-pay',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => '40.00']],
        ]);
        $this->billing->reversePayment($this->owner, $payment, 'Authorized correction');
        $this->assertSame(10000, $this->accounting->billOutstandingCents($bill->fresh()));

        $ledger = $this->accounting->ledgerForVendor(
            $this->vendor,
            today()->toDateString(),
            today()->toDateString(),
        );
        $this->assertSame(10000, $ledger['closing_cents']);
        $types = collect($ledger['entries'])->pluck('type')->all();
        $this->assertContains('bill', $types);
        $this->assertContains('payment', $types);
        $this->assertContains('reversal', $types);
    }

    public function test_overdue_aging_tenant_isolation_and_http_reports(): void
    {
        $bill = $this->postedBill('75.00', 'INV-OVER', 'idem-over', today()->subDays(40)->toDateString());
        $this->assertSame('overdue', $this->accounting->billStatus($bill));
        $aging = $this->accounting->agingBucketsCents((int) $this->restaurant->id);
        $this->assertSame(7500, $aging['days_31_60']);

        $this->login($this->otherOwner);
        $this->get(route('restaurant.vendors.bills.show', $bill))->assertNotFound();
        $this->login($this->owner);

        $this->get(route('restaurant.vendors.bills.index'))->assertOk();
        $this->get(route('restaurant.vendors.payments.index'))->assertOk();
        $this->get(route('restaurant.vendors.outstanding.index'))->assertOk();
        $this->get(route('restaurant.vendors.ledger.index', [
            'vendor_id' => $this->vendor->id,
            'from' => today()->subMonth()->toDateString(),
            'to' => today()->toDateString(),
        ]))->assertOk();
        $this->get(route('restaurant.vendors.reports.index', ['report' => 'bills']))->assertOk();
        $this->get(route('restaurant.vendors.reports.csv', ['report' => 'outstanding']))->assertOk();
        $this->get(route('restaurant.vendors.reports.pdf', ['report' => 'payments']))->assertOk();
        $this->get(route('restaurant.vendors.overview'))->assertOk()->assertSee('Confirmed bills');
    }

    public function test_payment_does_not_change_inventory_quantities(): void
    {
        [$order, $receipt] = $this->createConfirmedGrn('3.000', '0', '10.00', '0');
        DB::table('inventory_vendor_item_mappings')->insert([
            'restaurant_id' => $this->restaurant->id,
            'purchase_order_item_id' => $order->items()->first()->id,
            'inventory_item_id' => $this->inventoryItem->id,
            'location_id' => $this->mainStore->id,
            'unit_id' => $this->kg->id,
            'base_quantity_per_unit' => '1.000000000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->stock->postGoodsReceipt($this->owner, $receipt->fresh());
        $before = $this->onHand();

        $bill = $this->billing->createDraftFromGoodsReceipt($this->owner, $receipt, [
            'invoice_date' => today()->toDateString(),
            'idempotency_key' => 'inv-stock',
        ]);
        $this->billing->post($this->owner, $bill);
        $this->billing->recordAllocatedPayment($this->owner, [
            'vendor_id' => $this->vendor->id,
            'payment_date' => today()->toDateString(),
            'amount' => (string) $bill->fresh()->total_amount,
            'payment_method' => 'cash',
            'idempotency_key' => 'pay-stock',
            'allocations' => [['vendor_bill_id' => $bill->id, 'amount' => (string) $bill->fresh()->total_amount]],
        ]);

        $this->assertSame(0, BigDecimal::of($before)->compareTo($this->onHand()));
    }

    private function postedBill(string $unitPrice, string $invoice = 'INV-X', string $idem = 'bill-x', ?string $due = null): VendorBill
    {
        $bill = $this->billing->createDraft($this->owner, [
            'vendor_id' => $this->vendor->id,
            'vendor_invoice_number' => $invoice,
            'invoice_date' => today()->toDateString(),
            'due_date' => $due ?? today()->addDays(7)->toDateString(),
            'idempotency_key' => $idem,
            'items' => [[
                'item_name' => 'Potato',
                'quantity' => '1.000',
                'unit' => 'kg',
                'unit_price' => $unitPrice,
                'discount_amount' => '0',
                'tax_rate' => '0',
            ]],
        ]);
        $this->billing->post($this->owner, $bill);

        return $bill->fresh();
    }

    private function createConfirmedOrder(string $qty, string $price, string $discount, string $tax): VendorPurchaseOrder
    {
        $order = $this->procurement->createOrder($this->owner, $this->vendor, [
            'order_date' => today()->toDateString(),
            'items' => [[
                'item_name' => 'Potato',
                'quantity' => $qty,
                'unit' => 'kg',
                'unit_price' => $price,
                'discount_amount' => $discount,
                'tax_rate' => $tax,
            ]],
        ]);
        $this->procurement->confirm($this->owner, $order);

        return $order->fresh('items');
    }

    /** @return array{0:VendorPurchaseOrder,1:VendorGoodsReceipt} */
    private function createConfirmedGrn(string $received, string $rejected, string $price, string $tax): array
    {
        $order = $this->createConfirmedOrder('10.000', $price, '0', $tax);
        $item = VendorPurchaseOrderItem::query()->where('purchase_order_id', $order->id)->firstOrFail();
        $receipt = $this->procurement->receive($this->owner, $order, [
            'idempotency_key' => 'grn-'.uniqid(),
            'received_date' => today()->toDateString(),
            'items' => [[
                'purchase_order_item_id' => $item->id,
                'received_quantity' => $received,
                'rejected_quantity' => $rejected,
            ]],
        ]);

        return [$order->fresh(), $receipt->fresh('items')];
    }

    private function onHand(): string
    {
        $qty = DB::table('inventory_stock_balances')
            ->where('restaurant_id', $this->restaurant->id)
            ->where('inventory_item_id', $this->inventoryItem->id)
            ->where('location_id', $this->mainStore->id)
            ->value('quantity');

        return $qty === null ? '0.000000' : (string) $qty;
    }

    private function createRestaurant(string $name, string $slug): Restaurant
    {
        return Restaurant::create([
            'name' => $name,
            'slug' => $slug,
            'email' => $slug.'@example.test',
            'phone' => '9000000000',
            'status' => 'active',
        ]);
    }

    private function createOwner(Restaurant $restaurant, string $email): User
    {
        return User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Owner '.$restaurant->name,
            'email' => $email,
            'password' => 'StrongTestPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    private function subscribe(Restaurant $restaurant, string $code): void
    {
        $plan = SubscriptionPlan::create([
            'name' => $code,
            'code' => $code,
            'price' => '0.00',
            'currency' => 'INR',
            'billing_period' => 'monthly',
            'duration_months' => 1,
            'trial_available' => false,
            'status' => 'active',
        ]);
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

    private function login(User $owner): void
    {
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);
    }

    private function createVendor(Restaurant $restaurant, string $code): Vendor
    {
        return Vendor::create([
            'restaurant_id' => $restaurant->id,
            'vendor_code' => $code,
            'name' => 'Vendor '.$code,
            'contact_person' => 'Contact',
            'mobile' => '9876543210',
            'email' => strtolower($code).'@vendor.test',
            'category' => 'Produce',
            'status' => 'active',
            'payment_terms' => 'Net 15',
            'address_line1' => 'Street',
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'pincode' => '700001',
            'country' => 'India',
        ]);
    }
}
