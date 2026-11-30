@extends('layouts.restaurant-admin')

@section('title', 'Daily Consumption')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen usage</span>
            <h1>Record consumption</h1>
            <p>Issue stock from the Kitchen for production or service use. Kitchen is selected automatically.</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="POST" action="{{ route('restaurant.kitchen-inventory.consumptions.store') }}" class="form-grid" id="kitchen-consumption-form">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <input type="hidden" id="kitchen_id" name="kitchen_id" value="{{ $kitchen->id }}">

            <div class="form-field">
                <label for="business_date">Business date</label>
                <input id="business_date" type="date" name="business_date" value="{{ old('business_date', now()->toDateString()) }}" required>
                @error('business_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field form-field-full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-field form-field-full">
                <div class="page-tools" style="justify-content:space-between;margin-bottom:0.75rem">
                    <h2 style="margin:0;font-size:1.05rem">Consumption lines</h2>
                    <button type="button" class="button button-secondary" id="add-consumption-line">Add item</button>
                </div>
                <div class="table-shell">
                    <table class="data-table" id="consumption-lines-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Available (base)</th>
                                <th>Unit</th>
                                <th>Quantity</th>
                                <th>Remarks</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="consumption-lines"></tbody>
                    </table>
                </div>
                @error('items')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <button class="button button-primary" type="submit">Confirm consumption</button>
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
    const oldItems = @json(old('items', []));
    const kitchenSelect = document.getElementById('kitchen_id');
    const tbody = document.getElementById('consumption-lines');
    let lineIndex = 0;
    let balances = {};

    function syncBalances() {
        const kid = kitchenSelect?.value;
        balances = kid ? (balancesByKitchen[kid] || {}) : {};
        tbody.querySelectorAll('[data-item-select]').forEach((select) => {
            const cell = select.closest('tr')?.querySelector('[data-available]');
            if (cell) refreshAvailable(select, cell);
        });
    }

    function unitOptions(selectedIds, selected) {
        const allowed = selectedIds?.length ? units.filter((u) => selectedIds.map(String).includes(String(u.id))) : [];
        return `<option value="">Select unit</option>` + allowed.map((u) =>
            `<option value="${u.id}" ${String(u.id) === String(selected) ? 'selected' : ''}>${u.name} (${u.abbreviation})</option>`
        ).join('');
    }

    function itemOptions(selected) {
        return `<option value="">Select item</option>` + items.map((item) =>
            `<option value="${item.id}" ${String(item.id) === String(selected) ? 'selected' : ''}>${item.name}</option>`
        ).join('');
    }

    function formatQty(value) {
        const n = Number(value);
        if (!Number.isFinite(n)) return '0';
        return String(Number(n.toFixed(6)));
    }

    function availableText(itemId) {
        const item = items.find((r) => String(r.id) === String(itemId));
        if (!item) return '—';
        const amount = balances[String(itemId)] ?? balances[itemId] ?? 0;
        return `${formatQty(amount)} ${item.base_unit || ''}`.trim();
    }

    async function refreshAvailable(selectEl, availableCell) {
        const itemId = selectEl.value;
        availableCell.textContent = availableText(itemId);
        if (!itemId || !kitchenSelect?.value) return;
        try {
            const params = new URLSearchParams({
                inventory_item_id: itemId,
                kitchen_id: kitchenSelect.value,
            });
            const response = await fetch(`${availableUrl}?${params}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) return;
            const payload = await response.json();
            balances[String(itemId)] = payload.available_base_quantity;
            availableCell.textContent = `${formatQty(payload.available_base_quantity)} ${payload.base_unit || ''}`.trim();
        } catch (e) {}
    }

    function addLine(preset = {}) {
        const tr = document.createElement('tr');
        const idx = lineIndex++;
        const itemMeta = items.find((r) => String(r.id) === String(preset.inventory_item_id));
        tr.innerHTML = `
            <td><select name="items[${idx}][inventory_item_id]" required data-item-select>${itemOptions(preset.inventory_item_id || '')}</select></td>
            <td data-available>—</td>
            <td>
                <span data-unit-label>${itemMeta?.base_unit || '—'}</span>
                <input type="hidden" name="items[${idx}][unit_id]" value="${preset.unit_id || itemMeta?.base_unit_id || ''}" data-unit-id>
            </td>
            <td><input type="number" name="items[${idx}][quantity]" min="0.000001" step="0.000001" value="${preset.quantity || ''}" required></td>
            <td><input type="text" name="items[${idx}][remarks]" value="${preset.remarks || ''}" maxlength="500"></td>
            <td><button type="button" class="button button-secondary" data-remove-line>Remove</button></td>
        `;
        tbody.appendChild(tr);
        const itemSelect = tr.querySelector('[data-item-select]');
        const unitLabel = tr.querySelector('[data-unit-label]');
        const unitInput = tr.querySelector('[data-unit-id]');
        const availableCell = tr.querySelector('[data-available]');
        itemSelect.addEventListener('change', () => {
            const meta = items.find((r) => String(r.id) === String(itemSelect.value));
            unitLabel.textContent = meta?.base_unit || '—';
            unitInput.value = meta?.base_unit_id || '';
            refreshAvailable(itemSelect, availableCell);
        });
        tr.querySelector('[data-remove-line]').addEventListener('click', () => tr.remove());
        refreshAvailable(itemSelect, availableCell);
    }

    kitchenSelect?.addEventListener('change', syncBalances);
    document.getElementById('add-consumption-line')?.addEventListener('click', () => addLine());
    syncBalances();
    if (Array.isArray(oldItems) && oldItems.length) oldItems.forEach((row) => addLine(row));
    else addLine();
})();
</script>
@endpush