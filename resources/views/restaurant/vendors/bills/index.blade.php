@extends('layouts.restaurant-admin')

@section('title', 'Vendor Bills')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>Vendor bills</h1><p>Purchase invoices linked to goods received. Confirming a bill does not post inventory again.</p></div>
        <div class="toolbar-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.outstanding.index') }}">Outstanding</a>
            <a class="button button-primary" href="{{ route('restaurant.vendors.bills.create') }}">Create vendor bill</a>
        </div>
    </div>
    <div class="page-tools">
        <form method="GET" action="{{ route('restaurant.vendors.bills.index') }}" class="toolbar-actions">
            <input class="toolbar-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Bill / invoice / vendor">
            <select class="toolbar-search" name="vendor_id"><option value="">All vendors</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string) ($filters['vendor_id'] ?? '') === (string) $vendor->id)>{{ $vendor->name }}</option>@endforeach</select>
            <select class="toolbar-search" name="status"><option value="">All statuses</option>@foreach(['draft','unpaid','partially_paid','paid','overdue','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select>
            <input class="toolbar-search" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"><input class="toolbar-search" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
    </div>
    <div class="table-shell"><table class="data-table">
        <thead><tr><th>Bill</th><th>Vendor</th><th>Invoice date</th><th>Due</th><th>Status</th><th>Total</th><th>Outstanding</th><th></th></tr></thead>
        <tbody>
        @forelse($bills as $bill)
            <tr>
                <td><a class="table-primary-link" href="{{ route('restaurant.vendors.bills.show', $bill) }}">{{ $bill->bill_number }}</a>@if($bill->vendor_invoice_number)<div class="muted">Inv {{ $bill->vendor_invoice_number }}</div>@endif</td>
                <td>{{ $bill->vendor?->name }}</td>
                <td>{{ $bill->invoice_date?->format('M j, Y') }}</td>
                <td>{{ $bill->due_date?->format('M j, Y') ?? '—' }}</td>
                <td>{{ str($bill->status)->replace('_',' ')->title() }}</td>
                <td>INR {{ number_format((float) $bill->total_amount, 2) }}</td>
                <td>INR {{ $bill->outstanding_display }}</td>
                <td><a class="button button-secondary" href="{{ route('restaurant.vendors.bills.show', $bill) }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="empty-state"><h3>No vendor bills</h3><p>Create a bill from a confirmed goods receipt.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($bills->hasPages())<div class="page-tools pagination-tools">{{ $bills->links() }}</div>@endif
@endsection
