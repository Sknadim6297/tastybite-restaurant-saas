@extends('layouts.restaurant-admin')

@section('title', $kitchen->exists ? 'Edit Kitchen' : 'Add Kitchen')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen Master</span>
            <h1>{{ $kitchen->exists ? 'Edit kitchen' : 'Add kitchen' }}</h1>
            <p>Kitchen stock locations are created automatically. You only need the kitchen name.</p>
        </div>
    </div>
    <form method="POST" action="{{ $kitchen->exists ? route('restaurant.kitchen-inventory.kitchens.update', $kitchen) : route('restaurant.kitchen-inventory.kitchens.store') }}" class="form-stack">
        @csrf
        @if($kitchen->exists) @method('PUT') @endif
        <section class="panel-card">
            <div class="form-grid">
                <div class="form-field">
                    <label for="name">Kitchen name</label>
                    <input id="name" name="name" value="{{ old('name', $kitchen->name) }}" maxlength="120" required>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="responsible_person">Responsible person <span class="field-hint-inline">(optional)</span></label>
                    <input id="responsible_person" name="responsible_person" value="{{ old('responsible_person', $kitchen->responsible_person) }}" maxlength="120">
                    @error('responsible_person')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="active" @selected(old('status', $kitchen->status ?: 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $kitchen->status) === 'inactive')>Inactive</option>
                        @if($kitchen->exists)
                            <option value="archived" @selected(old('status', $kitchen->status) === 'archived')>Archived</option>
                        @endif
                    </select>
                    @error('status')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field form-field-full">
                    <label for="description">Description <span class="field-hint-inline">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="2000">{{ old('description', $kitchen->description) }}</textarea>
                    @error('description')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.kitchens.index') }}">Cancel</a>
            <button class="button button-primary" type="submit">{{ $kitchen->exists ? 'Save changes' : 'Create kitchen' }}</button>
        </div>
    </form>
@endsection
