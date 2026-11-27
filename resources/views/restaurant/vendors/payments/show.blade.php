@extends('layouts.restaurant-admin')

@section('title', $payment->payment_reference.' · Vendor Payment')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Vendor payment</span>
            <h1>{{ $payment->payment_reference }}</h1>
            <p>{{ $payment->vendor?->name }} · {{ str($payment->payment_type)->title() }} · {{ str($payment->payment_method)->replace('_',' ')->title() }}</p>
        </div>
        <div class="toolbar-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.payments.print', $payment) }}" target="_blank">Print</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.payments.pdf', $payment) }}">PDF</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.payments.index') }}">History</a>
        </div>
    </div>
    @if(session('status'))<div class="notice-card" role="status">{{ session('status') }}</div>@endif

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Payment date</span><strong>{{ $payment->payment_date?->format('M j, Y') }}</strong></div>
            <div class="detail-item"><span>Amount</span><strong>INR {{ number_format((float) $payment->amount, 2) }}</strong></div>
            <div class="detail-item"><span>Reference</span><strong>{{ $payment->transaction_reference ?: '—' }}</strong></div>
            <div class="detail-item"><span>Recorded by</span><strong>{{ $payment->recorder?->name ?? '—' }}</strong></div>
        </div>
        @if($payment->notes)<p style="margin-top:1rem">{{ $payment->notes }}</p>@endif
    </section>

    <section class="panel-card">
        <h2>Bill allocations</h2>
        <div class="table-shell"><table class="data-table">
            <thead><tr><th>Bill</th><th>Invoice date</th><th>Allocated</th></tr></thead>
            <tbody>
            @foreach($payment->allocations as $allocation)
                <tr>
                    <td><a href="{{ route('restaurant.vendors.bills.show', $allocation->bill) }}">{{ $allocation->bill?->bill_number }}</a></td>
                    <td>{{ $allocation->bill?->invoice_date?->format('M j, Y') }}</td>
                    <td>INR {{ number_format((float) $allocation->amount, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </section>

    @if($payment->payment_type === 'payment' && $payment->reversal->isEmpty())
        <section class="panel-card">
            <h2>Authorized reversal</h2>
            <form method="POST" action="{{ route('restaurant.vendors.payments.reverse', $payment) }}" class="form-grid">
                @csrf
                <div class="form-field form-field-full">
                    <label for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="2" required>{{ old('reason') }}</textarea>
                    @error('reason')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field"><button class="button button-danger" type="submit">Reverse payment</button></div>
            </form>
        </section>
    @endif
@endsection
