<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPaymentRefund;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperAdminPaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_routes_require_super_admin_authorization(): void
    {
        $this->get(route('super-admin.payments.index'))
            ->assertRedirect(route('super-admin.login'));

        $this->post(route('super-admin.payments.store'), [])
            ->assertRedirect(route('super-admin.login'));
    }

    public function test_offline_payment_form_targets_the_multipart_store_route(): void
    {
        $this->actingAsSuperAdmin();

        $this->get(route('super-admin.payments.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'method="POST"',
                'action="'.route('super-admin.payments.store').'"',
                'enctype="multipart/form-data"',
                'Record pending payment',
            ], false);
    }

    public function test_payment_id_has_a_padded_professional_display_format(): void
    {
        foreach ([1 => 'PAY000001', 2 => 'PAY000002', 125 => 'PAY000125'] as $id => $expected) {
            $payment = new SubscriptionPayment;
            $payment->setAttribute('id', $id);

            $this->assertSame($expected, $payment->formatted_id);
        }
    }

    public function test_payment_list_and_details_render_saved_values_and_working_actions(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Payment Owner',
            'email' => 'payment-owner@example.test',
            'mobile' => '+91 98765 43210',
            'password' => 'StrongOwnerPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin));

        $this->get(route('super-admin.payments.index'))
            ->assertOk()
            ->assertSee('PAY000001')
            ->assertSee($restaurant->name)
            ->assertSee('Payment Owner')
            ->assertSee($plan->name)
            ->assertSee('INR 1,299.50')
            ->assertSee('UPI')
            ->assertSee('TXN-1')
            ->assertSee('Pending')
            ->assertSee($payment->paid_at->timezone(config('app.timezone'))->format('M j, Y'))
            ->assertSee(route('super-admin.payments.show', $payment), false);

        $this->get(route('super-admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('PAY000001')
            ->assertSee($restaurant->name)
            ->assertSee('Payment Owner')
            ->assertSee($plan->name)
            ->assertSee('TXN-1')
            ->assertSee('Approve payment')
            ->assertSee('Reject payment')
            ->assertSee(route('super-admin.payments.approve', $payment), false)
            ->assertSee(route('super-admin.payments.reject', $payment), false);
    }

    public function test_payment_list_uses_fallbacks_when_optional_relationship_values_are_missing(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'transaction_reference' => null,
            'plan_name' => '',
        ]));

        $this->get(route('super-admin.payments.index'))
            ->assertOk()
            ->assertSee('No owner listed')
            ->assertSee('—')
            ->assertSee($plan->name);
    }

    public function test_payment_entry_is_pending_and_duplicate_method_reference_is_rejected(): void
    {
        $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan);

        $this->post(route('super-admin.payments.store'), $this->paymentInput($restaurant, $plan))
            ->assertRedirect(route('super-admin.payments.show', SubscriptionPayment::query()->firstOrFail()))
            ->assertSessionHas('status', 'Payment recorded as pending. Subscription activation still requires payment approval.');

        $payment = SubscriptionPayment::query()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('1299.50', $payment->amount);
        $this->assertSame($subscription->id, $payment->restaurant_subscription_id);
        $this->assertSame($subscription->plan_name, $payment->plan_name);
        $this->assertDatabaseCount('restaurant_subscriptions', 1);
        $this->assertDatabaseHas('restaurant_audit_logs', [
            'target_type' => 'subscription_payment',
            'target_id' => $payment->id,
            'action' => 'payment_recorded',
        ]);

        $this->from(route('super-admin.payments.create'))
            ->post(route('super-admin.payments.store'), $this->paymentInput($restaurant, $plan))
            ->assertSessionHasErrors('transaction_reference');
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_approval_records_payment_without_changing_subscription_or_creating_another_period(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $expiryBefore = $subscription->expires_at->toDateTimeString();
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin));

        $this->from(route('super-admin.notifications.feed'))
            ->post(route('super-admin.payments.approve', $payment))
            ->assertRedirect(route('super-admin.payments.show', $payment))
            ->assertSessionHas('status', 'Payment approved successfully.');
        $approved = $payment->fresh();
        $this->assertSame('approved', $approved->status);
        $this->assertSame($subscription->id, $approved->restaurant_subscription_id);
        $this->assertDatabaseCount('restaurant_subscriptions', 1);
        $this->assertSame($expiryBefore, $subscription->fresh()->expires_at->toDateTimeString());
        $this->assertDatabaseHas('subscription_invoices', [
            'subscription_payment_id' => $payment->id,
            'restaurant_subscription_id' => $subscription->id,
        ]);

        $this->from(route('super-admin.payments.show', $payment))
            ->post(route('super-admin.payments.approve', $payment))
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('restaurant_subscriptions', 1);
        $this->assertDatabaseHas('restaurant_audit_logs', [
            'target_type' => 'subscription_payment',
            'target_id' => $payment->id,
            'action' => 'payment_approved',
        ]);
    }

    public function test_rejection_does_not_create_subscription_and_invalid_refund_is_rejected(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin));

        $this->post(route('super-admin.payments.reject', $payment), ['reason' => 'Transfer could not be verified.'])
            ->assertRedirect();
        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertDatabaseCount('restaurant_subscriptions', 1);

        $approved = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'status' => 'approved',
            'transaction_reference' => 'TXN-2',
        ]));
        $this->from(route('super-admin.payments.show', $approved))
            ->post(route('super-admin.payments.refunds.store', $approved), $this->refundInput('1299.51'))
            ->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('subscription_payment_refunds', 0);
    }

    public function test_partial_and_full_refunds_are_decimal_safe_audited_and_immutable(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'status' => 'approved',
        ]));

        $this->post(route('super-admin.payments.refunds.store', $payment), $this->refundInput('299.50'))
            ->assertRedirect();
        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame('1000.00', $payment->fresh()->remainingRefundableAmount());

        $this->post(route('super-admin.payments.refunds.store', $payment), $this->refundInput('1000.00', [
            'reference' => 'REFUND-2',
        ]))->assertRedirect();
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertDatabaseCount('subscription_payment_refunds', 2);
        $this->assertDatabaseHas('restaurant_audit_logs', [
            'target_type' => 'subscription_payment',
            'target_id' => $payment->id,
            'action' => 'payment_refund_recorded',
        ]);

        $this->expectException(\LogicException::class);
        SubscriptionPaymentRefund::query()->firstOrFail()->delete();
    }

    public function test_filters_reports_and_csv_export_use_recorded_payments(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'status' => 'approved',
        ]));

        $this->get(route('super-admin.payments.index', ['status' => 'approved', 'restaurant_id' => $restaurant->id]))
            ->assertOk()
            ->assertSee($restaurant->name)
            ->assertSee('TXN-1');
        $this->get(route('super-admin.payments.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertDontSee('TXN-1');
        $today = now(config('app.timezone'))->format('Y-m-d');
        $this->get(route('super-admin.payments.index', ['date_from' => $today, 'date_to' => $today]))
            ->assertOk()
            ->assertSee('TXN-1');
        $this->get(route('super-admin.payments.index', ['date_to' => $today]))
            ->assertOk()
            ->assertSee('data-auto-filter', false);
        $this->get(route('super-admin.payments.reports', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Gross approved payments')
            ->assertSee($plan->name)
            ->assertSee('data-auto-filter', false);
        $this->get(route('super-admin.reports.payments'))
            ->assertOk()
            ->assertSee('PAY000001')
            ->assertSee($restaurant->name);
        $this->get(route('super-admin.payments.export', ['restaurant_id' => $restaurant->id]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_demo_payments_are_hidden_from_super_admin_business_views(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);
        $demoPayment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'status' => 'pending',
            'notes' => 'DEMO DATA ONLY - not actual money',
        ]));

        $this->get(route('super-admin.payments.index', ['scope' => 'demo']))
            ->assertOk()
            ->assertDontSee($demoPayment->formatted_id)
            ->assertDontSee('Demo records');
        $this->get(route('super-admin.payments.reports'))
            ->assertOk()
            ->assertSee('Gross approved payments')
            ->assertSee('INR 0.00');
        $this->get(route('super-admin.payments.reports', ['scope' => 'demo']))
            ->assertOk()
            ->assertSee('Gross approved payments')
            ->assertSee('INR 0.00')
            ->assertDontSee('demo scope');
        $this->get(route('super-admin.payments.show', $demoPayment))
            ->assertNotFound();
        $this->post(route('super-admin.payments.approve', $demoPayment))
            ->assertNotFound();
        $this->assertSame('pending', $demoPayment->fresh()->status);
    }

    public function test_payment_proof_is_stored_in_private_local_disk(): void
    {
        Storage::fake('local');
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan, $admin);

        $this->post(route('super-admin.payments.store'), array_merge(
            $this->paymentInput($restaurant, $plan),
            ['proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')],
        ))->assertRedirect(route('super-admin.payments.show', SubscriptionPayment::query()->firstOrFail()));

        $payment = SubscriptionPayment::query()->firstOrFail();
        $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->get(route('super-admin.payments.proof', $payment))->assertOk();
    }

    public function test_offline_payment_rejects_an_invalid_proof_without_creating_a_payment(): void
    {
        $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan);

        $this->from(route('super-admin.payments.create'))
            ->post(route('super-admin.payments.store'), array_merge(
                $this->paymentInput($restaurant, $plan),
                ['proof' => UploadedFile::fake()->create('receipt.txt', 10, 'text/plain')],
            ))
            ->assertRedirect(route('super-admin.payments.create'))
            ->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_cash_payment_does_not_require_proof_when_proof_is_otherwise_required(): void
    {
        $admin = $this->actingAsSuperAdmin();
        app(\App\Services\PlatformSettingsService::class)->saveGroup('payment', [
            'manual_enabled' => true,
            'currency' => 'INR',
            'allowed_methods' => ['cash', 'bank_transfer', 'upi', 'other'],
            'instructions' => '',
            'proof_required' => true,
        ], $admin);

        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan);

        $createPage = $this->get(route('super-admin.payments.create'))
            ->assertOk()
            ->assertSee('data-proof-required-by-settings="1"', false)
            ->assertSee('data-proof-field', false)
            ->assertSee('data-reference-field', false);

        $createHtml = $createPage->getContent();
        $this->assertMatchesRegularExpression('/data-proof-field\s+hidden\b/', $createHtml);
        $this->assertMatchesRegularExpression('/data-reference-field\s+hidden\b/', $createHtml);
        $this->assertMatchesRegularExpression('/id="proof"[^>]*\sdisabled\b/', $createHtml);
        $this->assertDoesNotMatchRegularExpression('/id="proof"[^>]*(?<![\w-])required(?![\w-])/', $createHtml);
        $this->assertStringContainsString('.form-field[hidden]', file_get_contents(public_path('assets/super-admin.css')));

        $this->post(route('super-admin.payments.store'), array_merge(
            $this->paymentInput($restaurant, $plan),
            [
                'payment_method' => 'cash',
                'transaction_reference' => null,
            ],
        ))->assertRedirect(route('super-admin.payments.show', SubscriptionPayment::query()->firstOrFail()));

        $payment = SubscriptionPayment::query()->firstOrFail();
        $this->assertSame('cash', $payment->payment_method);
        $this->assertNull($payment->transaction_reference);
        $this->assertNull($payment->proof_path);
        $this->assertSame('pending', $payment->status);

        $this->post(route('super-admin.payments.approve', $payment))
            ->assertRedirect(route('super-admin.payments.show', $payment))
            ->assertSessionHas('status', 'Payment approved successfully.');

        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->proof_path);
    }

    public function test_non_cash_payment_still_requires_proof_when_proof_is_required(): void
    {
        $admin = $this->actingAsSuperAdmin();
        app(\App\Services\PlatformSettingsService::class)->saveGroup('payment', [
            'manual_enabled' => true,
            'currency' => 'INR',
            'allowed_methods' => ['cash', 'bank_transfer', 'upi', 'other'],
            'instructions' => '',
            'proof_required' => true,
        ], $admin);

        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan);

        $this->from(route('super-admin.payments.create'))
            ->post(route('super-admin.payments.store'), $this->paymentInput($restaurant, $plan))
            ->assertRedirect(route('super-admin.payments.create'))
            ->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_online_payment_with_valid_proof_succeeds_when_proof_is_required(): void
    {
        Storage::fake('local');

        $admin = $this->actingAsSuperAdmin();
        app(\App\Services\PlatformSettingsService::class)->saveGroup('payment', [
            'manual_enabled' => true,
            'currency' => 'INR',
            'allowed_methods' => ['cash', 'bank_transfer', 'upi', 'other'],
            'instructions' => '',
            'proof_required' => true,
        ], $admin);

        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $this->createSubscription($restaurant, $plan);

        $this->post(route('super-admin.payments.store'), array_merge(
            $this->paymentInput($restaurant, $plan),
            [
                'payment_method' => 'upi',
                'transaction_reference' => 'UPI-PROOF-1',
                'proof' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf'),
            ],
        ))->assertRedirect(route('super-admin.payments.show', SubscriptionPayment::query()->firstOrFail()));

        $payment = SubscriptionPayment::query()->firstOrFail();
        $this->assertSame('upi', $payment->payment_method);
        $this->assertSame('UPI-PROOF-1', $payment->transaction_reference);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
    }

    public function test_payment_create_form_marks_proof_required_for_non_cash_old_input(): void
    {
        $admin = $this->actingAsSuperAdmin();
        app(\App\Services\PlatformSettingsService::class)->saveGroup('payment', [
            'manual_enabled' => true,
            'currency' => 'INR',
            'allowed_methods' => ['cash', 'bank_transfer', 'upi', 'other'],
            'instructions' => '',
            'proof_required' => true,
        ], $admin);

        $html = $this->withSession(['_old_input' => ['payment_method' => 'upi']])
            ->get(route('super-admin.payments.create'))
            ->assertOk()
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/data-proof-field\s+hidden\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-reference-field\s+hidden\b/', $html);
        $this->assertMatchesRegularExpression('/id="proof"[^>]*(?<![\w-])required(?![\w-])/', $html);
        $this->assertStringContainsString('(required; PDF, JPG or PNG, up to 5 MB)', $html);
        $script = file_get_contents(public_path('assets/super-admin.js'));
        $this->assertIsString($script);
        $this->assertStringContainsString('proofField.hidden = isCash', $script);
        $this->assertStringContainsString('referenceField.hidden = isCash', $script);
        $this->assertStringContainsString("methodSelect.value === 'cash'", $script);
        $this->assertStringContainsString('proofInput.removeAttribute(\'required\')', $script);
    }

    public function test_restaurant_subscription_endpoint_returns_saved_subscription_and_payment_summary(): void
    {
        $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $restaurant->update(['phone' => '+1 555 555 0100']);
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'No Mobile Owner',
            'email' => 'no-mobile-owner@example.test',
            'password' => 'StrongOwnerPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $payment = SubscriptionPayment::create($this->paymentAttributes(
            $restaurant,
            $plan,
            auth('super_admin')->user(),
            ['restaurant_subscription_id' => $subscription->id, 'status' => 'approved', 'amount' => '300.00'],
        ));

        $this->get(route('super-admin.payments.restaurants.subscriptions', $restaurant))
            ->assertOk()
            ->assertJsonPath('restaurant.name', $restaurant->name)
            ->assertJsonPath('restaurant.phone', '+1 555 555 0100')
            ->assertJsonPath('owner.id', $owner->id)
            ->assertJsonPath('owner.mobile', null)
            ->assertJsonPath('subscriptions.0.id', $subscription->id)
            ->assertJsonPath('subscriptions.0.price', '1299.50')
            ->assertJsonPath('subscriptions.0.status_label', 'Active')
            ->assertJsonPath('subscriptions.0.starts_at', $subscription->starts_at->timezone(config('app.timezone'))->format('M j, Y'))
            ->assertJsonPath('subscriptions.0.expires_at', $subscription->expires_at->timezone(config('app.timezone'))->format('M j, Y'))
            ->assertJsonPath('subscriptions.0.already_paid', '300.00')
            ->assertJsonPath('subscriptions.0.outstanding', '999.50');

        $this->assertSame($subscription->id, $payment->fresh()->restaurant_subscription_id);
    }

    public function test_payment_subscription_endpoint_humanizes_pending_status_and_handles_missing_dates_and_owner_mobile(): void
    {
        $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan);
        $subscription->update(['status' => 'pending_payment']);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Pending Subscription Owner',
            'email' => 'pending-owner@example.test',
            'mobile' => '+91 98765 43210',
            'password' => 'StrongOwnerPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->get(route('super-admin.payments.restaurants.subscriptions', $restaurant))
            ->assertOk()
            ->assertJsonPath('restaurant.id', $restaurant->id)
            ->assertJsonPath('owner.id', $owner->id)
            ->assertJsonPath('owner.mobile', '+91 98765 43210')
            ->assertJsonPath('owner.edit_url', route('super-admin.restaurant-owners.edit', $owner))
            ->assertJsonPath('subscriptions.0.id', $subscription->id)
            ->assertJsonPath('subscriptions.0.status', 'pending_payment')
            ->assertJsonPath('subscriptions.0.status_label', 'Pending Payment')
            ->assertJsonPath('subscriptions.0.starts_at', 'Not Activated Yet')
            ->assertJsonPath('subscriptions.0.expires_at', 'Not Activated Yet');

        $script = file_get_contents(public_path('assets/super-admin.js'));
        $this->assertIsString($script);
        $this->assertStringContainsString('SUB #${subscription.id}', $script);
        $this->assertStringContainsString('status_label', $script);
        $this->assertStringContainsString('Not Activated Yet', $script);
    }

    public function test_payment_creation_rejects_subscription_from_another_restaurant_and_overpayment(): void
    {
        $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $otherRestaurant = Restaurant::create([
            'name' => 'Other Payment Restaurant',
            'slug' => 'other-payment-restaurant',
            'email' => 'other-payment@example.test',
            'status' => 'active',
        ]);
        $plan = $this->createPlan();
        $otherPlan = SubscriptionPlan::create([
            'name' => 'Other Monthly Plan',
            'code' => 'OTHER-MONTHLY-PLAN',
            'price' => '1299.50',
            'currency' => 'INR',
            'billing_period' => 'monthly',
            'duration_months' => 1,
            'status' => 'active',
        ]);
        $subscription = $this->createSubscription($otherRestaurant, $otherPlan);
        $ownSubscription = $this->createSubscription($restaurant, $plan);

        $this->from(route('super-admin.payments.create'))
            ->post(route('super-admin.payments.store'), array_merge(
                $this->paymentInput($restaurant, $plan),
                ['restaurant_subscription_id' => $subscription->id],
            ))
            ->assertSessionHasErrors('restaurant_subscription_id');

        $this->from(route('super-admin.payments.create'))
            ->post(route('super-admin.payments.store'), array_merge(
                $this->paymentInput($restaurant, $plan),
                ['restaurant_subscription_id' => $ownSubscription->id, 'amount' => '1299.51'],
            ))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_approval_of_a_payment_linked_to_an_active_subscription_does_not_renew_or_change_dates(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $before = $subscription->fresh()->only(['starts_at', 'expires_at', 'status']);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'restaurant_subscription_id' => $subscription->id,
        ]));

        $this->post(route('super-admin.payments.approve', $payment))->assertRedirect();

        $this->assertSame(1, RestaurantSubscription::query()->where('restaurant_id', $restaurant->id)->count());
        $this->assertSame($before['starts_at']->toDateTimeString(), $subscription->fresh()->starts_at->toDateTimeString());
        $this->assertSame($before['expires_at']->toDateTimeString(), $subscription->fresh()->expires_at->toDateTimeString());
        $this->assertSame($before['status'], $subscription->fresh()->status);
    }

    public function test_approving_full_payment_activates_pending_subscription_from_approval_date(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $subscription->update(['status' => 'pending_payment']);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'restaurant_subscription_id' => $subscription->id,
            'amount' => $subscription->price,
        ]));

        $this->post(route('super-admin.payments.approve', $payment))->assertRedirect();

        $activated = $subscription->fresh();
        $expectedStart = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $expectedExpiry = app(SubscriptionService::class)->planExpiry(
            $subscription->duration_months,
            $subscription->duration_days,
            $expectedStart,
        );
        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame('active', $activated->status);
        $this->assertSame($expectedStart->utc()->toDateTimeString(), $activated->starts_at->toDateTimeString());
        $this->assertSame($expectedExpiry->utc()->toDateTimeString(), $activated->expires_at->toDateTimeString());
        $this->assertDatabaseHas('restaurant_subscription_events', [
            'restaurant_subscription_id' => $subscription->id,
            'action' => 'payment_activated',
            'new_status' => 'active',
        ]);
        $this->assertDatabaseHas('subscription_invoices', [
            'subscription_payment_id' => $payment->id,
            'restaurant_subscription_id' => $subscription->id,
        ]);
    }

    public function test_owner_submission_requires_review_and_is_scoped_to_the_owners_restaurant(): void
    {
        Storage::fake('local');
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan);
        $subscription->update(['status' => 'pending_payment']);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Payment Owner',
            'email' => 'owner-billing@example.test',
            'password' => 'StrongOwnerPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);

        $this->get(route('restaurant.subscription'))
            ->assertOk()
            ->assertSee('Submit payment for verification')
            ->assertSee('Available after payment approval');
        $this->post(route('restaurant.subscription.payments.store', $subscription), [
            'amount' => $subscription->price,
            'payment_method' => 'upi',
            'transaction_reference' => 'OWNER-PAYMENT-1',
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect(route('restaurant.subscription'))
            ->assertSessionHas('status', 'Payment details submitted for verification.');

        $payment = SubscriptionPayment::query()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('pending_approval', $subscription->fresh()->status);
        $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertDatabaseMissing('subscription_invoices', ['subscription_payment_id' => $payment->id]);
        $this->assertDatabaseHas('restaurant_audit_logs', [
            'target_type' => 'subscription_payment',
            'target_id' => $payment->id,
            'action' => 'payment_submitted',
            'actor_type' => 'restaurant_owner',
        ]);

        $otherRestaurant = $this->createRestaurant();
        $otherPlan = $this->createPlan();
        $otherSubscription = $this->createSubscription($otherRestaurant, $otherPlan);
        $this->post(route('restaurant.subscription.payments.store', $otherSubscription), [
            'amount' => $otherSubscription->price,
            'payment_method' => 'upi',
        ])->assertRedirect(route('restaurant.subscription'))
            ->assertSessionHasErrors('subscription');
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_owner_cash_payment_succeeds_without_proof_when_proof_is_required(): void
    {
        $admin = $this->actingAsSuperAdmin();
        app(\App\Services\PlatformSettingsService::class)->saveGroup('payment', [
            'manual_enabled' => true,
            'currency' => 'INR',
            'allowed_methods' => ['cash', 'bank_transfer', 'upi', 'other'],
            'instructions' => '',
            'proof_required' => true,
        ], $admin);

        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $subscription->update(['status' => 'pending_payment']);
        $owner = User::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Cash Owner',
            'email' => 'cash-owner@example.test',
            'password' => 'StrongOwnerPass123!',
            'role' => 'owner',
            'status' => 'active',
        ]);
        $this->actingAs($owner, 'web')->withSession([
            'restaurant_user_password_version' => hash('sha256', $owner->getAuthPassword()),
        ]);

        $this->from(route('restaurant.subscription'))
            ->post(route('restaurant.subscription.payments.store', $subscription), [
                'amount' => '100.00',
                'payment_method' => 'upi',
            ])
            ->assertRedirect(route('restaurant.subscription'))
            ->assertSessionHasErrors('proof');

        $this->post(route('restaurant.subscription.payments.store', $subscription), [
            'amount' => '100.00',
            'payment_method' => 'cash',
        ])->assertRedirect(route('restaurant.subscription'))
            ->assertSessionHas('status', 'Payment details submitted for verification.');

        $this->assertDatabaseHas('subscription_payments', [
            'restaurant_subscription_id' => $subscription->id,
            'payment_method' => 'cash',
            'amount' => '100.00',
            'proof_path' => null,
            'status' => 'pending',
        ]);
    }

    public function test_rejecting_owner_payment_keeps_subscription_inactive_and_allows_resubmission(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $subscription->update(['status' => 'pending_approval']);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'restaurant_subscription_id' => $subscription->id,
        ]));

        $this->post(route('super-admin.payments.reject', $payment), ['reason' => 'Transfer could not be verified.'])
            ->assertRedirect();

        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertSame('pending_payment', $subscription->fresh()->status);
        $this->assertDatabaseMissing('subscription_invoices', ['subscription_payment_id' => $payment->id]);
        $this->assertDatabaseHas('restaurant_subscription_events', [
            'restaurant_subscription_id' => $subscription->id,
            'action' => 'payment_rejected',
            'new_status' => 'pending_payment',
        ]);
    }

    public function test_future_fully_paid_subscription_is_scheduled_then_activated_by_reconciliation(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $restaurant = $this->createRestaurant();
        $plan = $this->createPlan();
        $futureStart = CarbonImmutable::now(config('app.timezone'))->addDays(3)->startOfDay();
        $subscription = $this->createSubscription($restaurant, $plan, $admin);
        $subscription->update([
            'status' => 'pending_payment',
            'starts_at' => $futureStart->utc(),
        ]);
        $payment = SubscriptionPayment::create($this->paymentAttributes($restaurant, $plan, $admin, [
            'restaurant_subscription_id' => $subscription->id,
            'amount' => $subscription->price,
        ]));

        $this->post(route('super-admin.payments.approve', $payment))->assertRedirect();
        $this->assertSame('scheduled', $subscription->fresh()->status);
        $this->assertSame('scheduled', $subscription->fresh()->effectiveStatus());

        $this->travelTo($futureStart->addHour());
        $this->artisan('subscriptions:reconcile')->assertSuccessful();
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertDatabaseHas('restaurant_subscription_events', [
            'restaurant_subscription_id' => $subscription->id,
            'action' => 'scheduled_period_activated',
            'new_status' => 'active',
        ]);
    }

    private function actingAsSuperAdmin(): SuperAdmin
    {
        $admin = SuperAdmin::create([
            'name' => 'Payments Admin',
            'email' => 'payments-admin@example.test',
            'password' => 'StrongAdminPass123!',
            'is_active' => true,
        ]);
        $this->actingAs($admin, 'super_admin');
        $this->app['session']->put('super_admin_password_version', hash('sha256', $admin->getAuthPassword()));

        return $admin;
    }

    private function createRestaurant(): Restaurant
    {
        $suffix = bin2hex(random_bytes(4));

        return Restaurant::create([
            'name' => 'Payment Test Restaurant',
            'slug' => 'payment-test-restaurant-'.$suffix,
            'email' => 'payment-test-'.$suffix.'@example.test',
            'status' => 'active',
        ]);
    }

    private function createPlan(): SubscriptionPlan
    {
        $suffix = bin2hex(random_bytes(4));

        return SubscriptionPlan::create([
            'name' => 'Monthly Plan',
            'code' => 'MONTHLY-PLAN-'.$suffix,
            'price' => '1299.50',
            'currency' => 'INR',
            'billing_period' => 'monthly',
            'duration_months' => 1,
            'status' => 'active',
        ]);
    }

    private function createSubscription(
        Restaurant $restaurant,
        SubscriptionPlan $plan,
        ?SuperAdmin $admin = null,
    ): RestaurantSubscription {
        $admin ??= auth('super_admin')->user() ?? $this->actingAsSuperAdmin();
        $startsAt = now()->startOfDay();

        return RestaurantSubscription::create([
            'restaurant_id' => $restaurant->id,
            'subscription_plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'plan_code' => $plan->code,
            'price' => $plan->price,
            'currency' => $plan->currency,
            'billing_period' => $plan->billing_period,
            'duration_months' => $plan->duration_months,
            'duration_days' => $plan->duration_days,
            'status' => 'active',
            'is_trial' => false,
            'starts_at' => $startsAt,
            'expires_at' => $startsAt->copy()->addMonth()->endOfDay(),
            'created_by' => $admin->id,
        ]);
    }

    private function paymentInput(Restaurant $restaurant, SubscriptionPlan $plan): array
    {
        $subscription = RestaurantSubscription::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('subscription_plan_id', $plan->id)
            ->latest('id')
            ->firstOrFail();

        return [
            'restaurant_id' => $restaurant->id,
            'restaurant_subscription_id' => $subscription->id,
            'amount' => '1299.50',
            'payment_method' => 'upi',
            'transaction_reference' => 'TXN-1',
            'paid_at' => now(config('app.timezone'))->format('Y-m-d H:i:s'),
            'notes' => 'Test payment',
        ];
    }

    private function paymentAttributes(Restaurant $restaurant, SubscriptionPlan $plan, SuperAdmin $admin, array $overrides = []): array
    {
        return array_merge([
            'restaurant_id' => $restaurant->id,
            'subscription_plan_id' => $plan->id,
            'restaurant_subscription_id' => RestaurantSubscription::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('subscription_plan_id', $plan->id)
                ->latest('id')
                ->value('id'),
            'created_by' => $admin->id,
            'plan_name' => $plan->name,
            'plan_code' => $plan->code,
            'amount' => '1299.50',
            'currency' => 'INR',
            'payment_method' => 'upi',
            'transaction_reference' => 'TXN-1',
            'status' => 'pending',
            'paid_at' => now()->utc(),
        ], $overrides);
    }

    private function refundInput(string $amount, array $overrides = []): array
    {
        return array_merge([
            'amount' => $amount,
            'method' => 'bank_transfer',
            'reference' => 'REFUND-1',
            'refunded_at' => now(config('app.timezone'))->format('Y-m-d H:i:s'),
            'reason' => 'Manual refund confirmed by finance.',
        ], $overrides);
    }
}
