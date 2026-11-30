@extends('layouts.restaurant-admin')

@section('title', 'Purchase History')
@section('section', 'Vendor & Purchase')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Purchase History</span>
            <h1>Direct purchases</h1>
            <p>Immediate buy-and-receive purchases that posted stock into Main Store.</p>
        </div>
        <div class="page-tools">
            <a class="button button-primary" href="{{ route('restaurant.vendors.direct-purchase.create') }}">New direct purchase</a>
        </div>
    </div>
    <section class="panel-card">
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>PO</th>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Invoice</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td><a href="{{ route('restaurant.vendors.purchase-orders.show', $order) }}">{{ $order->po_number }}</a></td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td>{{ $order->vendor?->name }}</td>
                            <td>{{ $order->vendor_invoice_number ?: '—' }}</td>
                            <td>₹{{ number_format((float) $order->grand_total, 2) }}</td>
                            <td>{{ $order->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No direct purchases yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </section>
@endsection
