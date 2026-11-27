@extends('layouts.restaurant-admin')

@section('title', 'Stock Assignment')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Material issue</span>
            <h1>Assign stock to kitchen</h1>
            <p>Bulk-transfer raw materials from Main Store into a kitchen inventory location. Totals stay conserved.</p>
        </div>
    </div>

    @unless($mainStore)
        <section class="panel-card">
            <div class="empty-state">
                <h3>Main Store required</h3>
                <p>Create an active inventory location and set it as the default stock location before assigning materials.</p>
                <a class="button button-primary" href="{{ route('restaurant.inventory.locations.index') }}">Manage locations</a>
            </div>
        </section>
    @else
        <section class="panel-card">
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.assignments.store') }}" class="form-grid" id="kitchen-assignment-form">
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
                    <label>Source location</label>
                    <input type="text" value="{{ $mainStore->name }} ({{ $mainStore->code }})" readonly>
                </div>

                <div class="form-field form-field-full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                </div>

                <div class="form-field form-field-full">
                    <div class="page-tools" style="justify-content:space-between;margin-bottom:0.75rem">
                        <h2 style="margin:0;font-size:1.05rem">Material lines</h2>
                        <button type="button" class="button button-secondary" id="add-assignment-line">Add item</button>
                    </div>
                    <div class="table-shell">
                        <table class="data-table" id="assignment-lines-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Available (base)</th>
                                    <th>Unit</th>
                                    <th>Quantity</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="assignment-lines">
                            </tbody>
                        </table>
                    </div>
                    @error('items')<span class="field-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <button class="button button-primary" type="submit">Confirm material issue</button>
                </div>
            </form>
        </section>
    @endunless
@endsection

@push('scripts')
@if($mainStore)
<script>
(() => {
    const items = @json($itemsJson);
    const units = @json($unitsJson);
    const balances = @json($balances);
    const availableUrl = @json(route('restaurant.kitchen-inventory.available-stock'));
    const oldItems = @json(old('items', []));
    const tbody = document.getElementById('assignment-lines');
    let lineIndex = 0;

    function unitOptions(selectedIds, selected) {
        const allowed = selectedIds && selectedIds.length
            ? units.filter((unit) => selectedIds.map(String).includes(String(unit.id)))
            : [];
        const placeholder = `<option value="">Select unit</option>`;
        return placeholder + allowed.map((unit) => `<option value="${unit.id}" ${String(unit.id) === String(selected) ? 'selected' : ''}>${unit.name} (${unit.abbreviation})</option>`).join('');
    }

    function itemOptions(selected) {
        return `<option value="">Select item</option>` + items.map((item) =>
            `<option value="${item.id}" ${String(item.id) === String(selected) ? 'selected' : ''}>${item.name}</option>`
        ).join('');
    }

    function availableText(itemId) {
        const item = items.find((row) => String(row.id) === String(itemId));
        if (!item) return '—';
        const qty = balances[String(itemId)] ?? balances[itemId] ?? '0.000000';
        return `${qty} ${item.base_unit || ''}`.trim();
    }

    async function refreshAvailable(selectEl, availableCell) {
        const itemId = selectEl.value;
        availableCell.textContent = availableText(itemId);
        if (!itemId) return;
        try {
            const response = await fetch(`${availableUrl}?inventory_item_id=${encodeURIComponent(itemId)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) return;
            const payload = await response.json();
            balances[String(itemId)] = payload.available_base_quantity;
            availableCell.textContent = `${payload.available_base_quantity} ${payload.base_unit || ''}`.trim();
        } catch (e) {}
    }

    function addLine(preset = {}) {
        const tr = document.createElement('tr');
        const idx = lineIndex++;
        const itemMeta = items.find((row) => String(row.id) === String(preset.inventory_item_id));
        tr.innerHTML = `
            <td>
                <select name="items[${idx}][inventory_item_id]" required data-item-select>
                    ${itemOptions(preset.inventory_item_id || '')}
                </select>
            </td>
            <td data-available>—</td>
            <td>
                <select name="items[${idx}][unit_id]" required data-unit-select>
                    ${unitOptions(itemMeta?.unit_ids, preset.unit_id || itemMeta?.base_unit_id || '')}
                </select>
            </td>
            <td><input type="number" name="items[${idx}][quantity]" min="0.000001" step="0.000001" value="${preset.quantity || ''}" required></td>
            <td><button type="button" class="button button-secondary" data-remove-line>Remove</button></td>
        `;
        tbody.appendChild(tr);
        const itemSelect = tr.querySelector('[data-item-select]');
        const unitSelect = tr.querySelector('[data-unit-select]');
        const availableCell = tr.querySelector('[data-available]');
        itemSelect.addEventListener('change', () => {
            const meta = items.find((row) => String(row.id) === String(itemSelect.value));
            unitSelect.innerHTML = unitOptions(meta?.unit_ids, meta?.base_unit_id || '');
            refreshAvailable(itemSelect, availableCell);
        });
        tr.querySelector('[data-remove-line]').addEventListener('click', () => tr.remove());
        refreshAvailable(itemSelect, availableCell);
    }

    document.getElementById('add-assignment-line')?.addEventListener('click', () => addLine());
    if (Array.isArray(oldItems) && oldItems.length) {
        oldItems.forEach((row) => addLine(row));
    } else {
        addLine();
    }
})();
</script>
@endif
@endpush
