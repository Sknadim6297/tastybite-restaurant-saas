@extends('layouts.restaurant-admin')

@section('title', $item->exists ? 'Edit Inventory Item' : 'Add Inventory Item')
@section('section', 'Inventory Management')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Item Master</span>
            <h1>{{ $item->exists ? 'Edit item' : 'Add inventory item' }}</h1>
            <p>Create raw materials such as Potato, Rice or Cooking Oil. Creating an item does not add stock.</p>
        </div>
    </div>
    <form method="POST" action="{{ $item->exists ? route('restaurant.inventory.items.update', $item) : route('restaurant.inventory.items.store') }}" class="form-stack">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <section class="panel-card">
            <div class="form-grid">
                <div class="form-field">
                    <label for="name">Item name</label>
                    <input id="name" name="name" value="{{ old('name', $item->name) }}" maxlength="180" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                @if($item->exists)
                    <div class="form-field">
                        <label>Item code</label>
                        <input value="{{ $item->item_code }}" readonly>
                    </div>
                @endif
                <div class="form-field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="base_unit_id">Unit</label>
                    <select id="base_unit_id" name="base_unit_id" required @disabled($item->exists && $item->movements()->exists())>
                        <option value="">Select unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" @selected(old('base_unit_id', $item->base_unit_id) == $unit->id)>{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                        @endforeach
                    </select>
                    @if($item->exists && $item->movements()->exists())
                        <input type="hidden" name="base_unit_id" value="{{ $item->base_unit_id }}">
                        <span class="field-hint">Unit is locked because this item already has stock history.</span>
                    @else
                        <span class="field-hint">Fixed list — all purchases and kitchen movements use this unit.</span>
                    @endif
                    @error('base_unit_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="reorder_level">Minimum stock <span class="field-hint-inline">(optional)</span></label>
                    <input id="reorder_level" name="reorder_level" type="number" min="0" step="0.000001" value="{{ old('reorder_level', $item->reorder_level ?? '0') }}">
                    @error('reorder_level')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="active" @selected(old('status', $item->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $item->status) === 'inactive')>Inactive</option>
                    </select>
                    @error('status')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field form-field-full">
                    <label for="description">Description <span class="field-hint-inline">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="4000">{{ old('description', $item->description) }}</textarea>
                    @error('description')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
            <details class="advanced-settings" style="margin-top:1rem;">
                <summary>Advanced settings (optional)</summary>
                <div class="form-grid" style="margin-top:1rem;">
                    <div class="form-field">
                        <label for="sku">SKU / Barcode</label>
                        <input id="sku" name="sku" value="{{ old('sku', $item->sku) }}" maxlength="80">
                    </div>
                    <div class="form-field">
                        <label for="reorder_quantity">Reorder quantity</label>
                        <input id="reorder_quantity" name="reorder_quantity" type="number" min="0" step="0.000001" value="{{ old('reorder_quantity', $item->reorder_quantity ?? '0') }}">
                    </div>
                    <div class="form-field">
                        <label for="standard_cost">Standard cost per unit (₹)</label>
                        <input id="standard_cost" name="standard_cost" type="number" min="0" step="0.000001" value="{{ old('standard_cost', $item->standard_cost ?? '0') }}">
                    </div>
                    <div class="form-field">
                        <label for="tax_rate">Default tax rate (%)</label>
                        <input id="tax_rate" name="tax_rate" type="number" min="0" max="100" step="0.01" value="{{ old('tax_rate', $item->tax_rate ?? '0') }}">
                    </div>
                    <div class="form-field form-field-full">
                        <label for="notes">Internal notes</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="4000">{{ old('notes', $item->notes) }}</textarea>
                    </div>
                    <label class="checkbox-field"><input type="checkbox" name="track_batches" value="1" @checked(old('track_batches', $item->track_batches))> Track batches</label>
                    <label class="checkbox-field"><input type="checkbox" name="track_expiry" value="1" @checked(old('track_expiry', $item->track_expiry))> Track expiry</label>
                </div>
            </details>
            {{-- Hidden defaults for simplified create --}}
            <input type="hidden" name="preferred_vendor_id" value="">
            <input type="hidden" name="default_location_id" value="">
        </section>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('restaurant.inventory.items.index') }}">Cancel</a>
            <button class="button button-primary" type="submit">{{ $item->exists ? 'Save changes' : 'Create item' }}</button>
        </div>
    </form>
@endsection
