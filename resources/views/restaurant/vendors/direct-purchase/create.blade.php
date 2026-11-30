@extends('layouts.restaurant-admin')

@section('title', 'Direct Purchase')
@section('section', 'Vendor & Purchase')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Direct Purchase</span>
            <h1>Buy and receive stock</h1>
            <p>Select vendor and items. Stock is received into Main Store automatically — no location mapping or separate GRN step.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('restaurant.vendors.direct-purchase.store') }}" class="form-stack" id="direct-purchase-form">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
        <section class="panel-card">
            <div class="form-grid">
                <div class="form-field">
                    <label for="purchase_date">Purchase date</label>
                    <input id="purchase_date" type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" required>
                    @error('purchase_date')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor_id">Vendor</label>
                    <select id="vendor_id" name="vendor_id" required>
                        <option value="">Select vendor</option>
                        @foreach($vendors as $vendor)
                            <option value="{{ $vendor->id }}" @selected(old('vendor_id') == $vendor->id)>{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                    @error('vendor_id')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <label for="vendor_invoice_number">Invoice number <span class="field-hint-inline">(optional)</span></label>
                    <input id="vendor_invoice_number" name="vendor_invoice_number" value="{{ old('vendor_invoice_number') }}" maxlength="80">
                </div>
                <div class="form-field form-field-full">
                    <label for="notes">Remarks <span class="field-hint-inline">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
        </section>

        <section class="panel-card">
            <div class="page-tools" style="justify-content:space-between;margin-bottom:0.75rem">
                <h2 style="margin:0;font-size:1.05rem">Items</h2>
                <button type="button" class="button button-secondary" id="add-purchase-line">Add item</button>
            </div>
            <div class="table-shell">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit</th>
                            <th>Rate</th>
                            <th>Discount</th>
                            <th>Tax %</th>
                            <th>Batch</th>
                            <th>Expiry</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="purchase-lines"></tbody>
                </table>
            </div>
            @error('items')<span class="field-error">{{ $message }}</span>@enderror
        </section>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.direct-purchase.history') }}">Cancel</a>
            <button class="button button-primary" type="submit">Save &amp; receive stock</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(() => {
    const items = @json($itemsJson);
    const oldItems = @json(old('items', []));
    const tbody = document.getElementById('purchase-lines');
    let idx = 0;

    function itemOptions(selected) {
        return `<option value="">Select item</option>` + items.map((item) =>
            `<option value="${item.id}" ${String(item.id) === String(selected) ? 'selected' : ''}>${item.name}</option>`
        ).join('');
    }

    function addLine(preset = {}) {
        const tr = document.createElement('tr');
        const i = idx++;
        const meta = items.find((row) => String(row.id) === String(preset.inventory_item_id));
        tr.innerHTML = `
            <td><select name="items[${i}][inventory_item_id]" required data-item>${itemOptions(preset.inventory_item_id || '')}</select></td>
            <td><input type="number" name="items[${i}][quantity]" min="0.001" step="0.001" value="${preset.quantity || ''}" required></td>
            <td>
                <span data-unit-label>${meta?.base_unit || '—'}</span>
                <input type="hidden" name="items[${i}][unit_id]" value="${preset.unit_id || meta?.base_unit_id || ''}" data-unit>
            </td>
            <td><input type="number" name="items[${i}][unit_price]" min="0" step="0.01" value="${preset.unit_price || ''}" required></td>
            <td><input type="number" name="items[${i}][discount_amount]" min="0" step="0.01" value="${preset.discount_amount || '0'}"></td>
            <td><input type="number" name="items[${i}][tax_rate]" min="0" max="100" step="0.01" value="${preset.tax_rate || meta?.tax_rate || '0'}" data-tax></td>
            <td><input name="items[${i}][batch_number]" value="${preset.batch_number || ''}" maxlength="80" data-batch ${meta?.track_batches ? 'required' : ''}></td>
            <td><input type="date" name="items[${i}][expires_at]" value="${preset.expires_at || ''}" data-expiry ${meta?.track_expiry ? 'required' : ''}></td>
            <td><button type="button" class="button button-secondary" data-remove>Remove</button></td>
        `;
        tbody.appendChild(tr);
        const itemSelect = tr.querySelector('[data-item]');
        const unitInput = tr.querySelector('[data-unit]');
        const unitLabel = tr.querySelector('[data-unit-label]');
        const taxInput = tr.querySelector('[data-tax]');
        const batchInput = tr.querySelector('[data-batch]');
        const expiryInput = tr.querySelector('[data-expiry]');
        itemSelect.addEventListener('change', () => {
            const selected = items.find((row) => String(row.id) === String(itemSelect.value));
            unitInput.value = selected?.base_unit_id || '';
            unitLabel.textContent = selected?.base_unit || '—';
            taxInput.value = selected?.tax_rate || '0';
            batchInput.required = !!selected?.track_batches;
            expiryInput.required = !!selected?.track_expiry;
        });
        tr.querySelector('[data-remove]').addEventListener('click', () => tr.remove());
    }

    document.getElementById('add-purchase-line')?.addEventListener('click', () => addLine());
    if (Array.isArray(oldItems) && oldItems.length) {
        oldItems.forEach((row) => addLine(row));
    } else {
        addLine();
    }
})();
</script>
@endpush
