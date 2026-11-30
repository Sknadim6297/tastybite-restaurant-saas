@extends('layouts.restaurant-admin')

@section('title', 'Stock Transfer to Kitchen')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Stock Transfer to Kitchen</span>
            <h1>Transfer stock to kitchen</h1>
            <p>Stock moves from Main Store to the restaurant Kitchen automatically. No kitchen or location selection required.</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="POST" action="{{ route('restaurant.kitchen-inventory.assignments.store') }}" class="form-grid" id="kitchen-assignment-form">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div class="form-field">
                <label for="business_date">Transfer date</label>
                <input id="business_date" type="date" name="business_date" value="{{ old('business_date', now()->toDateString()) }}" required>
                @error('business_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field form-field-full">
                <label for="notes">Remarks <span class="field-hint-inline">(optional)</span></label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-field form-field-full">
                <div class="page-tools" style="justify-content:space-between;margin-bottom:0.75rem">
                    <h2 style="margin:0;font-size:1.05rem">Items</h2>
                    <button type="button" class="button button-secondary" id="add-assignment-line">Add item</button>
                </div>
                <div class="table-shell">
                    <table class="data-table" id="assignment-lines-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Available Main Store</th>
                                <th>Unit</th>
                                <th>Transfer qty</th>
                                <th>Remaining Main Store</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="assignment-lines"></tbody>
                    </table>
                </div>
                @error('items')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <button class="button button-primary" type="submit">Confirm transfer</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const items = @json($itemsJson);
    const balances = @json($balances);
    const availableUrl = @json(route('restaurant.kitchen-inventory.available-stock'));
    const oldItems = @json(old('items', []));
    const tbody = document.getElementById('assignment-lines');
    let lineIndex = 0;

    function itemOptions(selected) {
        return `<option value="">Select item</option>` + items.map((item) =>
            `<option value="${item.id}" ${String(item.id) === String(selected) ? 'selected' : ''}>${item.name}</option>`
        ).join('');
    }

    function parseQty(value) {
        const n = Number(value);
        return Number.isFinite(n) ? n : 0;
    }

    function formatQty(value) {
        const n = parseQty(value);
        if (!Number.isFinite(n)) return '0';
        return String(Number(n.toFixed(6)));
    }

    function updateRemaining(tr) {
        const itemId = tr.querySelector('[data-item-select]')?.value;
        const qtyInput = tr.querySelector('[data-qty]');
        const remainingCell = tr.querySelector('[data-remaining]');
        const available = parseQty(balances[String(itemId)] ?? 0);
        const qty = parseQty(qtyInput?.value);
        const item = items.find((row) => String(row.id) === String(itemId));
        const unit = item?.base_unit || '';
        if (!itemId) {
            remainingCell.textContent = '—';
            qtyInput?.removeAttribute('max');
            return;
        }
        qtyInput.max = String(available);
        const remaining = Math.max(available - qty, 0);
        remainingCell.textContent = `${formatQty(remaining)} ${unit}`.trim();
        if (qty > available + 1e-9) {
            qtyInput.setCustomValidity(`Only ${formatQty(available)} ${unit} available in Main Store.`);
        } else {
            qtyInput.setCustomValidity('');
        }
    }

    async function refreshAvailable(tr) {
        const selectEl = tr.querySelector('[data-item-select]');
        const availableCell = tr.querySelector('[data-available]');
        const unitLabel = tr.querySelector('[data-unit-label]');
        const unitInput = tr.querySelector('[data-unit-id]');
        const itemId = selectEl.value;
        const item = items.find((row) => String(row.id) === String(itemId));
        if (!itemId || !item) {
            availableCell.textContent = '—';
            unitLabel.textContent = '—';
            unitInput.value = '';
            updateRemaining(tr);
            return;
        }
        unitLabel.textContent = item.base_unit || '—';
        unitInput.value = item.base_unit_id || '';
        availableCell.textContent = `${formatQty(balances[String(itemId)] ?? 0)} ${item.base_unit || ''}`.trim();
        try {
            const response = await fetch(`${availableUrl}?inventory_item_id=${encodeURIComponent(itemId)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (response.ok) {
                const payload = await response.json();
                balances[String(itemId)] = payload.available_base_quantity;
                availableCell.textContent = `${formatQty(payload.available_base_quantity)} ${payload.base_unit || ''}`.trim();
            }
        } catch (e) {}
        updateRemaining(tr);
    }

    function addLine(preset = {}) {
        const tr = document.createElement('tr');
        const idx = lineIndex++;
        const itemMeta = items.find((row) => String(row.id) === String(preset.inventory_item_id));
        tr.innerHTML = `
            <td><select name="items[${idx}][inventory_item_id]" required data-item-select>${itemOptions(preset.inventory_item_id || '')}</select></td>
            <td data-available>—</td>
            <td>
                <span data-unit-label>${itemMeta?.base_unit || '—'}</span>
                <input type="hidden" name="items[${idx}][unit_id]" value="${preset.unit_id || itemMeta?.base_unit_id || ''}" data-unit-id>
            </td>
            <td><input type="number" name="items[${idx}][quantity]" min="0.000001" step="0.000001" value="${preset.quantity || ''}" required data-qty></td>
            <td data-remaining>—</td>
            <td><button type="button" class="button button-secondary" data-remove-line>Remove</button></td>
        `;
        tbody.appendChild(tr);
        const itemSelect = tr.querySelector('[data-item-select]');
        const qtyInput = tr.querySelector('[data-qty]');
        itemSelect.addEventListener('change', () => refreshAvailable(tr));
        qtyInput.addEventListener('input', () => updateRemaining(tr));
        tr.querySelector('[data-remove-line]').addEventListener('click', () => tr.remove());
        refreshAvailable(tr);
    }

    document.getElementById('add-assignment-line')?.addEventListener('click', () => addLine());
    document.getElementById('kitchen-assignment-form')?.addEventListener('submit', (event) => {
        [...tbody.querySelectorAll('tr')].forEach((tr) => updateRemaining(tr));
        if (!event.target.checkValidity()) {
            event.preventDefault();
            event.target.reportValidity();
        }
    });
    if (Array.isArray(oldItems) && oldItems.length) {
        oldItems.forEach((row) => addLine(row));
    } else {
        addLine();
    }
})();
</script>
@endpush
