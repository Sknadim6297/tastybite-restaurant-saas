@extends('layouts.restaurant-admin')

@section('title', 'Record Vendor Payment')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>Record vendor payment</h1><p>Allocate one payment across one or more unpaid bills. Overpayment is blocked.</p></div>
    </div>
    <section class="panel-card">
        <form method="GET" action="{{ route('restaurant.vendors.payments.create') }}" class="form-grid" style="margin-bottom:1.5rem">
            <div class="form-field">
                <label for="vendor_pick">Vendor</label>
                <select id="vendor_pick" name="vendor_id" onchange="this.form.submit()">
                    <option value="">Select vendor</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected((string)$selectedVendorId === (string)$vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if($selectedVendorId)
        <form method="POST" action="{{ route('restaurant.vendors.payments.store') }}" enctype="multipart/form-data" class="form-grid" id="payment-form">
            @csrf
            <input type="hidden" name="vendor_id" value="{{ $selectedVendorId }}">
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <div class="form-field">
                <label for="payment_date">Payment date</label>
                <input id="payment_date" type="date" name="payment_date" value="{{ old('payment_date', today()->toDateString()) }}" required>
            </div>
            <div class="form-field">
                <label for="payment_method">Payment method</label>
                <select id="payment_method" name="payment_method" required>
                    @foreach($methods as $method)
                        <option value="{{ $method }}" @selected(old('payment_method', 'cash') === $method)>{{ str($method)->replace('_',' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="transaction_reference">Transaction / cheque reference</label>
                <input id="transaction_reference" type="text" name="transaction_reference" value="{{ old('transaction_reference') }}" placeholder="Not required for cash">
                @error('transaction_reference')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field">
                <label for="amount">Payment amount</label>
                <input id="amount" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required>
                @error('amount')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field">
                <label for="proof">Payment proof (optional for cash)</label>
                <input id="proof" type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="form-field form-field-full">
                <label for="notes">Remarks</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-field form-field-full">
                <h2>Allocate to bills</h2>
                @error('allocations')<span class="field-error">{{ $message }}</span>@enderror
                <div class="table-shell"><table class="data-table">
                    <thead><tr><th>Bill</th><th>Due</th><th>Status</th><th>Outstanding</th><th>Allocate</th></tr></thead>
                    <tbody>
                    @forelse($openBills as $bill)
                        <tr>
                            <td>{{ $bill['bill_number'] }}</td>
                            <td>{{ $bill['due_date'] ?? '—' }}</td>
                            <td>{{ str($bill['status'])->replace('_',' ')->title() }}</td>
                            <td>INR {{ $bill['outstanding'] }}</td>
                            <td>
                                <input type="hidden" name="allocations[{{ $loop->index }}][vendor_bill_id]" value="{{ $bill['id'] }}">
                                <input type="number" step="0.01" min="0" max="{{ $bill['outstanding'] }}" name="allocations[{{ $loop->index }}][amount]" value="{{ old('allocations.'.$loop->index.'.amount', (string)$preselectedBillId === (string)$bill['id'] ? $bill['outstanding'] : '0.00') }}" class="alloc-amount" data-outstanding="{{ $bill['outstanding'] }}">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>No open bills for this vendor.</p></div></td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="form-field"><button class="button button-primary" type="submit">Confirm payment</button></div>
        </form>
        @endif
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('payment-form');
    if (!form) return;
    const amount = document.getElementById('amount');
    const method = document.getElementById('payment_method');
    const syncTotal = () => {
        let total = 0;
        form.querySelectorAll('.alloc-amount').forEach((input) => {
            total += Math.round((parseFloat(input.value || '0') || 0) * 100);
        });
        if (amount && (!amount.value || amount.dataset.auto === '1')) {
            amount.value = (total / 100).toFixed(2);
            amount.dataset.auto = '1';
        }
    };
    form.querySelectorAll('.alloc-amount').forEach((input) => input.addEventListener('input', () => {
        if (amount) amount.dataset.auto = '1';
        syncTotal();
    }));
    amount?.addEventListener('input', () => { amount.dataset.auto = '0'; });
    syncTotal();
})();
</script>
@endpush
