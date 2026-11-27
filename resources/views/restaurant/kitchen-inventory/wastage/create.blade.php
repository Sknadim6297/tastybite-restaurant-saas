@extends('layouts.restaurant-admin')

@section('title', 'Record Wastage')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen wastage</span>
            <h1>Record wastage</h1>
            <p>Write off spoiled, damaged, or otherwise unusable kitchen stock.</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="POST" action="{{ route('restaurant.kitchen-inventory.wastage.store') }}" class="form-grid">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div class="form-field">
                <label for="kitchen_id">Kitchen</label>
                <select id="kitchen_id" name="kitchen_id" required>
                    <option value="">Select kitchen</option>
                    @foreach($kitchens as $kitchen)
                        <option value="{{ $kitchen->id }}" @selected(old('kitchen_id') == $kitchen->id)>
                            {{ $kitchen->name }} · {{ $kitchen->location?->code }}
                        </option>
                    @endforeach
                </select>
                @error('kitchen_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="business_date">Business date</label>
                <input id="business_date" type="date" name="business_date" value="{{ old('business_date', now()->toDateString()) }}" required>
                @error('business_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="inventory_item_id">Item</label>
                <select id="inventory_item_id" name="inventory_item_id" required>
                    <option value="">Select item</option>
                    @foreach($itemsJson as $item)
                        <option value="{{ $item['id'] }}" @selected(old('inventory_item_id') == $item['id'])>{{ $item['name'] }}</option>
                    @endforeach
                </select>
                @error('inventory_item_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label>Available (base)</label>
                <input type="text" id="available_display" readonly value="—">
            </div>

            <div class="form-field">
                <label for="unit_id">Unit</label>
                <select id="unit_id" name="unit_id" required></select>
                @error('unit_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="quantity">Quantity</label>
                <input id="quantity" type="number" name="quantity" min="0.000001" step="0.000001" value="{{ old('quantity') }}" required>
                @error('quantity')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="reason">Reason</label>
                <select id="reason" name="reason" required>
                    <option value="">Select reason</option>
                    @foreach($reasons as $reason)
                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ str($reason)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                @error('reason')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="wasted_at">Wasted at</label>
                <input id="wasted_at" type="datetime-local" name="wasted_at" value="{{ old('wasted_at') }}">
            </div>

            <div class="form-field form-field-full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-field">
                <button class="button button-primary" type="submit">Record wastage</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const items = @json($itemsJson);
    const units = @json($unitsJson);
    const balancesByKitchen = @json($balancesByKitchen);
    const availableUrl = @json(route('restaurant.kitchen-inventory.available-stock'));
    const kitchenSelect = document.getElementById('kitchen_id');
    const itemSelect = document.getElementById('inventory_item_id');
    const unitSelect = document.getElementById('unit_id');
    const availableDisplay = document.getElementById('available_display');

    function unitOptions(itemId, selected) {
        const meta = items.find((r) => String(r.id) === String(itemId));
        const allowed = meta?.unit_ids?.length
            ? units.filter((u) => meta.unit_ids.map(String).includes(String(u.id)))
            : [];
        unitSelect.innerHTML = `<option value="">Select unit</option>` + allowed.map((u) =>
            `<option value="${u.id}" ${String(u.id) === String(selected || meta?.base_unit_id) ? 'selected' : ''}>${u.name} (${u.abbreviation})</option>`
        ).join('');
    }

    async function refreshAvailable() {
        const itemId = itemSelect.value;
        const kitchenId = kitchenSelect.value;
        if (!itemId) {
            availableDisplay.value = '—';
            return;
        }
        const meta = items.find((r) => String(r.id) === String(itemId));
        const balances = kitchenId ? (balancesByKitchen[kitchenId] || {}) : {};
        const qty = balances[String(itemId)] ?? balances[itemId] ?? '0.000000';
        availableDisplay.value = `${qty} ${meta?.base_unit || ''}`.trim();
        if (!kitchenId) return;
        try {
            const params = new URLSearchParams({ inventory_item_id: itemId, kitchen_id: kitchenId });
            const response = await fetch(`${availableUrl}?${params}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) return;
            const payload = await response.json();
            availableDisplay.value = `${payload.available_base_quantity} ${payload.base_unit || ''}`.trim();
        } catch (e) {}
    }

    itemSelect?.addEventListener('change', () => {
        unitOptions(itemSelect.value, @json(old('unit_id')));
        refreshAvailable();
    });
    kitchenSelect?.addEventListener('change', refreshAvailable);
    if (itemSelect.value) {
        unitOptions(itemSelect.value, @json(old('unit_id')));
        refreshAvailable();
    }
})();
</script>
@endpush