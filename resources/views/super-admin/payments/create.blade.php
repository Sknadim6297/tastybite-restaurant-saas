@extends('layouts.super-admin')

@section('title', 'Record Payment')
@section('section', 'Payments')

@section('content')
    <div class="page-heading"><div><span class="eyebrow">SUBSCRIPTION BILLING</span><h1>Record an offline payment</h1><p>Payments remain pending verification until an authorized Super Admin approves them.</p></div></div>
    @if($paymentPreferences['instructions'] !== '')
        <div class="notice-card"><strong>Payment recording guidance</strong><p>{{ $paymentPreferences['instructions'] }}</p></div>
    @endif
    <form
        method="POST"
        action="{{ route('super-admin.payments.store') }}"
        enctype="multipart/form-data"
        class="panel-card form-stack"
        data-loading-form
        data-subscription-payment-form
        data-subscriptions-url="{{ route('super-admin.payments.restaurants.subscriptions', ['restaurant' => '__RESTAURANT__']) }}"
        data-old-subscription="{{ old('restaurant_subscription_id', $selectedSubscriptionId) }}"
        data-old-amount="{{ old('amount', '') }}"
    >
        @csrf
        <div class="form-grid">
            <div class="form-field form-field-full">
                <label for="restaurant_id">Restaurant</label>
                <select id="restaurant_id" name="restaurant_id" required data-payment-restaurant>
                    <option value="">Select a restaurant</option>
                    @foreach($restaurants as $restaurant)
                        <option value="{{ $restaurant->id }}" @selected((string) old('restaurant_id', $selectedRestaurantId) === (string) $restaurant->id)>{{ $restaurant->name }} (ID #{{ $restaurant->id }})</option>
                    @endforeach
                </select>
                @error('restaurant_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field form-field-full">
                <div class="payment-details-section">
                    <div class="section-heading"><div><h2>Restaurant and owner</h2><p>Restaurant contact and owner contact are shown separately.</p></div></div>
                    <div class="detail-grid payment-details-grid">
                        <div class="detail-item"><span>Restaurant name</span><strong data-payment-restaurant-name>—</strong></div>
                        <div class="detail-item"><span>Restaurant ID</span><strong data-payment-restaurant-id>—</strong></div>
                        <div class="detail-item"><span>Restaurant email</span><strong data-payment-restaurant-email>—</strong></div>
                        <div class="detail-item"><span>Restaurant phone</span><strong data-payment-restaurant-phone>—</strong></div>
                        <div class="detail-item"><span>Owner name</span><strong data-payment-owner-name>—</strong></div>
                        <div class="detail-item"><span>Owner email</span><strong data-payment-owner-email>—</strong></div>
                        <div class="detail-item payment-owner-mobile"><span>Owner mobile</span><strong data-payment-owner-mobile>Not provided</strong><a class="payment-edit-owner" data-payment-owner-edit hidden>Edit owner</a></div>
                    </div>
                </div>
            </div>

            <div class="form-field form-field-full">
                <label for="restaurant_subscription_id">Existing subscription</label>
                <select id="restaurant_subscription_id" name="restaurant_subscription_id" required disabled data-payment-subscription>
                    <option value="">Select a restaurant first</option>
                </select>
                @error('restaurant_subscription_id')<span class="field-error">{{ $message }}</span>@enderror
                <span class="field-hint" data-payment-loader role="status" aria-live="polite" hidden>Loading subscription details...</span>
                <span class="field-error" data-payment-load-error role="alert" hidden></span>
                <span class="field-hint" data-payment-empty hidden>No subscription found for this restaurant.</span>
            </div>

            <div class="form-field form-field-full">
                <div class="payment-details-section">
                    <div class="section-heading"><div><h2>Subscription details</h2><p>Dates remain pending until the subscription is activated under the existing approval workflow.</p></div></div>
                    <div class="detail-grid payment-details-grid">
                        <div class="detail-item"><span>Subscription ID</span><strong data-payment-subscription-id>—</strong></div>
                        <div class="detail-item"><span>Plan name</span><strong data-payment-plan-name>—</strong></div>
                        <div class="detail-item"><span>Plan code</span><strong data-payment-plan-code>—</strong></div>
                        <div class="detail-item"><span>Plan price</span><strong data-payment-plan-price>—</strong></div>
                        <div class="detail-item"><span>Billing duration</span><strong data-payment-duration>—</strong></div>
                        <div class="detail-item"><span>Start date</span><strong data-payment-start>—</strong></div>
                        <div class="detail-item"><span>Expiry date</span><strong data-payment-expiry>—</strong></div>
                        <div class="detail-item"><span>Subscription status</span><strong><span class="status-pill" data-payment-status>—</span></strong></div>
                        <div class="detail-item"><span>Payment status</span><strong><span class="status-pill" data-payment-balance-status>—</span></strong></div>
                    </div>
                </div>
            </div>

            <div class="form-field form-field-full">
                <strong>Payment summary</strong>
                <div class="detail-grid">
                    <div class="detail-item"><span>Total payable</span><strong data-payment-total>—</strong></div>
                    <div class="detail-item"><span>Already paid</span><strong data-payment-paid>—</strong></div>
                    <div class="detail-item"><span>Outstanding amount</span><strong data-payment-outstanding>—</strong></div>
                    <div class="detail-item"><span>Pending payments</span><strong data-payment-pending>—</strong></div>
                </div>
                <span class="field-hint" data-payment-fully-paid hidden>Fully Paid</span>
                <span class="field-hint" data-payment-no-available hidden>The outstanding balance is reserved by pending payments.</span>
            </div>

            <div class="form-field">
                <label for="amount">Payment amount (INR)</label>
                <input id="amount" type="number" name="amount" min="0.01" max="99999999.99" step="0.01" value="{{ old('amount') }}" required data-payment-amount>
                @error('amount')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @php
                $paymentMethodOptions = collect(['cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'upi' => 'UPI', 'other' => 'Other'])
                    ->only($paymentPreferences['allowed_methods']);
                $selectedPaymentMethod = old('payment_method', $paymentMethodOptions->keys()->first());
                $isCashMethod = $selectedPaymentMethod === 'cash';
                $proofRequiredForMethod = $paymentPreferences['proof_required'] && ! $isCashMethod;
            @endphp
            <div class="form-field"><label for="payment_method">Payment method</label><select id="payment_method" name="payment_method" required data-payment-method>@foreach($paymentMethodOptions as $value => $label)<option value="{{ $value }}" @selected($selectedPaymentMethod === $value)>{{ $label }}</option>@endforeach</select>@error('payment_method')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="form-field" data-reference-field @if($isCashMethod) hidden @endif>
                <label for="transaction_reference">Transaction reference <span class="field-hint-inline">(optional)</span></label>
                <input id="transaction_reference" name="transaction_reference" value="{{ old('transaction_reference') }}" maxlength="255" data-transaction-reference @if($isCashMethod) disabled @endif>
                @error('transaction_reference')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field"><label for="paid_at">Payment date</label><input id="paid_at" type="datetime-local" name="paid_at" value="{{ old('paid_at', $paidAt) }}" required>@error('paid_at')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="form-field" data-proof-field @if($isCashMethod) hidden @endif>
                <label for="proof">Payment proof <span class="field-hint-inline" data-proof-requirement-label data-required-text="(required; PDF, JPG or PNG, up to 5 MB)" data-optional-text="(optional; PDF, JPG or PNG, up to 5 MB)">({{ $proofRequiredForMethod ? 'required' : 'optional' }}; PDF, JPG or PNG, up to 5 MB)</span></label>
                <input id="proof" type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png" data-proof-input data-proof-required-by-settings="{{ $paymentPreferences['proof_required'] ? '1' : '0' }}" @if($proofRequiredForMethod) required @endif @if($isCashMethod) disabled @endif>
                @error('proof')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field form-field-full"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes') }}</textarea>@error('notes')<span class="field-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="form-actions"><a class="button button-secondary" href="{{ route('super-admin.payments.index') }}">Cancel</a><button class="button button-primary" type="submit" disabled data-payment-submit><span class="button-label">Record pending payment</span><span class="button-spinner" aria-hidden="true"></span></button></div>
    </form>
@endsection
