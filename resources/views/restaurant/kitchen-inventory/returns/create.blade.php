@extends('layouts.restaurant-admin')

@section('title', 'Stock Return')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen return</span>
            <h1>Return stock to Main Store</h1>
            <p>Unused materials return from Kitchen to Main Store automatically. No kitchen or location selection required.</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="POST" action="{{ route('restaurant.kitchen-inventory.returns.store') }}" class="form-grid" id="kitchen-return-form">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <input type="hidden" id="kitchen_id" name="kitchen_id" value="{{ $kitchen->id }}">

            <div class="form-field">
                <label for="business_date">Business date</label>
                <input id="business_date" type="date" name="business_date" value="{{ old('business_date', now()->toDateString()) }}" required>
                @error('business_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="reason">Return reason</label>
                <input id="reason" type="text" name="reason" value="{{ old('reason') }}" maxlength="500" placeholder="Optional summary">
            </div>

            <div class="form-field form-field-full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-field form-field-full">
                <div class="page-tools" style="justify-content:space-between;margin-bottom:0.75rem">
                    <h2 style="margin:0;font-size:1.05rem">Return lines</h2>
                    <button type="button" class="button button-secondary" id="add-return-line">Add item</button>
                </div>
                <div class="table-shell">
                    <table class="data-table" id="return-lines-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Available Kitchen</th>
                                <th>Unit</th>
                                <th>Quantity</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="return-lines"></tbody>
                    </table>
                </div>
                @error('items')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <button class="button button-primary" type="submit">Confirm return</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const items = @json($itemsJson);
    const balancesByKitchen = @json($balancesByKitchen);
    const availableUrl = @json(route('restaurant.kitchen-inventory.available-stock'));
    const oldItems = @json(old('items', []));
    const kitchenId = @json((string) $kitchen->id);
    const tbody = document.getElementById('return-lines');
    let lineIndex = 0;
    let balances = balancesByKitchen[kitchenId] || {};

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
        if (!itemId) return;
        try {
            const params = new URLSearchParams({ inventory_item_id: itemId, kitchen_id: kitchenId });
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

    document.getElementById('add-return-line')?.addEventListener('click', () => addLine());
    if (Array.isArray(oldItems) && oldItems.length) oldItems.forEach((row) => addLine(row));
    else addLine();
})();
</script>
@endpush
