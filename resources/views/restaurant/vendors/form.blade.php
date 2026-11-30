@extends('layouts.restaurant-admin')

@section('title', $vendor->exists ? 'Edit Vendor' : 'Add Vendor')
@section('section', 'Vendor & Purchase')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Vendor Master</span>
            <h1>{{ $vendor->exists ? 'Edit vendor' : 'Add vendor' }}</h1>
            <p>Keep supplier details simple. The same inventory item can be purchased from multiple vendors.</p>
        </div>
    </div>
    <form method="POST" action="{{ $vendor->exists ? route('restaurant.vendors.update', $vendor) : route('restaurant.vendors.store') }}" class="form-stack">
        @csrf
        @if($vendor->exists) @method('PUT') @endif
        <section class="panel-card">
            <div class="form-grid">
                @if($vendor->exists)
                    <div class="form-field"><label>Vendor code</label><input value="{{ $vendor->vendor_code }}" readonly></div>
                @endif
                <div class="form-field">
                    <label for="vendor-name">Vendor name</label>
                    <input id="vendor-name" name="name" value="{{ old('name', $vendor->name) }}" maxlength="180" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="business_name">Business name <span class="field-hint-inline">(optional)</span></label>
                    <input id="business_name" name="business_name" value="{{ old('business_name', $vendor->business_name) }}" maxlength="180">
                    @error('business_name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor-mobile">Mobile number</label>
                    <input id="vendor-mobile" name="mobile" value="{{ old('mobile', $vendor->mobile) }}" maxlength="32" required>
                    @error('mobile')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor-email">Email <span class="field-hint-inline">(optional)</span></label>
                    <input id="vendor-email" name="email" type="email" value="{{ old('email', $vendor->email) }}" maxlength="255">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="gstin">GSTIN <span class="field-hint-inline">(optional)</span></label>
                    <input id="gstin" name="gstin" value="{{ old('gstin', $vendor->gstin) }}" maxlength="20">
                    @error('gstin')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor-status">Status</label>
                    <select id="vendor-status" name="status" required>
                        <option value="active" @selected(old('status', $vendor->status ?: 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $vendor->status) === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="form-field form-field-full">
                    <label for="vendor-address-1">Address</label>
                    <input id="vendor-address-1" name="address_line_1" value="{{ old('address_line_1', $vendor->address_line_1) }}" maxlength="180">
                    @error('address_line_1')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor-city">City</label>
                    <input id="vendor-city" name="city" value="{{ old('city', $vendor->city) }}" maxlength="100">
                </div>
                <div class="form-field">
                    <label for="vendor-state">State</label>
                    <input id="vendor-state" name="state" value="{{ old('state', $vendor->state) }}" maxlength="100" list="indian-state-options">
                    <datalist id="indian-state-options">@foreach($states as $state)<option value="{{ $state }}">@endforeach</datalist>
                </div>
                <div class="form-field">
                    <label for="vendor-postal">Postal code</label>
                    <input id="vendor-postal" name="postal_code" value="{{ old('postal_code', $vendor->postal_code) }}" maxlength="20">
                </div>
                @unless($vendor->exists)
                    <div class="form-field">
                        <label for="opening_balance">Opening payable balance (₹) <span class="field-hint-inline">(optional)</span></label>
                        <input id="opening_balance" name="opening_balance" type="number" min="0" step="0.01" value="{{ old('opening_balance', '0') }}">
                        <span class="field-hint">Only for existing dues when onboarding a vendor.</span>
                        @error('opening_balance')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endunless
            </div>
            <input type="hidden" name="country" value="{{ old('country', $vendor->country ?: 'India') }}">
            <input type="hidden" name="payment_terms_days" value="{{ old('payment_terms_days', $vendor->payment_terms_days ?? 0) }}">
        </section>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ $vendor->exists ? route('restaurant.vendors.show', $vendor) : route('restaurant.vendors.index') }}">Cancel</a>
            <button class="button button-primary" type="submit">{{ $vendor->exists ? 'Save changes' : 'Create vendor' }}</button>
        </div>
    </form>
@endsection
