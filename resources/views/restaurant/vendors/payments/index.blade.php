@extends('layouts.restaurant-admin')

@section('title', 'Vendor Payments')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>Vendor payments</h1><p>Full and partial payments against confirmed bills. Payments never change inventory.</p></div>
        <div class="toolbar-actions"><a class="button button-primary" href="{{ route('restaurant.vendors.payments.create') }}">Record payment</a></div>
    </div>
    <div class="page-tools">
        <form method="GET" class="toolbar-actions">
            <input class="toolbar-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Payment / reference / vendor">
            <select class="toolbar-search" name="vendor_id"><option value="">All vendors</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string)($filters['vendor_id'] ?? '') === (string)$vendor->id)>{{ $vendor->name }}</option>@endforeach</select>
            <select class="toolbar-search" name="payment_method"><option value="">All methods</option>@foreach($methods as $method)<option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ str($method)->replace('_',' ')->title() }}</option>@endforeach</select>
            <input class="toolbar-search" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"><input class="toolbar-search" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-shell"><table class="data-table">
        <thead><tr><th>Payment</th><th>Vendor</th><th>Date</th><th>Method</th><th>Type</th><th>Amount</th><th></th></tr></thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td><a class="table-primary-link" href="{{ route('restaurant.vendors.payments.show', $payment) }}">{{ $payment->payment_reference }}</a></td>
                <td>{{ $payment->vendor?->name }}</td>
                <td>{{ $payment->payment_date?->format('M j, Y') }}</td>
                <td>{{ str($payment->payment_method)->replace('_',' ')->title() }}</td>
                <td>{{ str($payment->payment_type)->title() }}</td>
                <td>INR {{ number_format((float) $payment->amount, 2) }}</td>
                <td><a class="button button-secondary" href="{{ route('restaurant.vendors.payments.show', $payment) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="empty-state"><h3>No payments yet</h3></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($payments->hasPages())<div class="page-tools pagination-tools">{{ $payments->links() }}</div>@endif
@endsection
