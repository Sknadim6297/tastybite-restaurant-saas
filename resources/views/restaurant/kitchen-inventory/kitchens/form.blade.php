@extends('layouts.restaurant-admin')

@section('title', $kitchen ? 'Edit Kitchen' : 'Add Kitchen')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen master</span>
            <h1>{{ $kitchen ? 'Edit kitchen' : 'Add kitchen' }}</h1>
            <p>{{ $kitchen ? 'Update kitchen details. The linked inventory location stays dedicated to this kitchen.' : 'Creating a kitchen also creates a dedicated kitchen inventory location.' }}</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="POST"
              action="{{ $kitchen ? route('restaurant.kitchen-inventory.kitchens.update', $kitchen) : route('restaurant.kitchen-inventory.kitchens.store') }}"
              class="form-grid">
            @csrf
            @if($kitchen) @method('PUT') @endif

            <div class="form-field">
                <label for="name">Kitchen name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $kitchen?->name) }}" required maxlength="120">
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="code">Code</label>
                <input id="code" name="code" type="text" value="{{ old('code', $kitchen?->code) }}" {{ $kitchen ? 'readonly' : 'required' }} maxlength="24">
                @error('code')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach(['active', 'inactive', 'archived'] as $status)
                        @if(! $kitchen && $status === 'archived')
                            @continue
                        @endif
                        <option value="{{ $status }}" @selected(old('status', $kitchen?->status ?? 'active') === $status)>{{ str($status)->title() }}</option>
                    @endforeach
                </select>
                @error('status')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            @if($kitchen?->location)
                <div class="form-field">
                    <label>Linked inventory location</label>
                    <input type="text" value="{{ $kitchen->location->name }} ({{ $kitchen->location->code }})" readonly>
                </div>
            @endif

            <div class="form-field form-field-full">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3">{{ old('description', $kitchen?->description) }}</textarea>
                @error('description')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <button class="button button-primary" type="submit">{{ $kitchen ? 'Save kitchen' : 'Create kitchen' }}</button>
                <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.kitchens.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
