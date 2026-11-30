@extends('layouts.restaurant-admin')

@section('title', $bill->bill_number.' · Vendor Bill')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Vendor bill</span>
            <h1>{{ $bill->bill_number }}</h1>
            <p>{{ $bill->vendor?->name }} · {{ str($displayStatus)->replace('_',' ')->title() }}</p>
        </div>
        <div class="toolbar-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.bills.index') }}">All bills</a>
            @if($bill->isDraft())
                <a class="button button-secondary" href="{{ route('restaurant.vendors.bills.edit', $bill) }}">Edit draft</a>
                <form method="POST" action="{{ route('restaurant.vendors.bills.post', $bill) }}">@csrf<button class="button button-primary" type="submit">Confirm bill</button></form>
                <form method="POST" action="{{ route('restaurant.vendors.bills.cancel', $bill) }}">@csrf<button class="button button-danger" type="submit">Cancel draft</button></form>
            @elseif($bill->isPosted() && $displayStatus !== 'paid')
                <a class="button button-primary" href="{{ route('restaurant.vendors.payments.create', ['vendor_id' => $bill->vendor_id, 'vendor_bill_id' => $bill->id]) }}">Record payment</a>
            @endif
        </div>
    </div>
    @if(session('status'))<div class="notice-card" role="status">{{ session('status') }}</div>@endif

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Vendor invoice</span><strong>{{ $bill->vendor_invoice_number ?: '—' }}</strong></div>
            <div class="detail-item"><span>Invoice date</span><strong>{{ $bill->invoice_date?->format('M j, Y') }}</strong></div>
            <div class="detail-item"><span>Due date</span><strong>{{ $bill->due_date?->format('M j, Y') ?? '—' }}</strong></div>
            <div class="detail-item"><span>Payment terms</span><strong>{{ $bill->payment_terms ?: '—' }}</strong></div>
            <div class="detail-item"><span>PO</span><strong>{{ $bill->purchaseOrder?->po_number ?? '—' }}</strong></div>
            <div class="detail-item"><span>GRN</span><strong>@if($bill->goodsReceipt)<a href="{{ route('restaurant.vendors.goods-received.show', $bill->goodsReceipt) }}">{{ $bill->goodsReceipt->grn_number }}</a>@else—@endif</strong></div>
            <div class="detail-item"><span>Paid</span><strong>INR {{ $paid }}</strong></div>
            <div class="detail-item"><span>Outstanding</span><strong>INR {{ $outstanding }}</strong></div>
        </div>
        @if($bill->notes)<p style="margin-top:1rem">{{ $bill->notes }}</p>@endif
    </section>

    <section class="panel-card">
        <h2>Accepted / billed items</h2>
        <div class="table-shell"><table class="data-table">
            <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Price</th><th>Discount</th><th>Tax</th><th>Line total</th></tr></thead>
            <tbody>
            @foreach($bill->items as $item)
                <tr>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ qty($item->quantity) }}</td>
                    <td>{{ $item->unit }}</td>
                    <td>{{ money_qty($item->unit_price) }}</td>
                    <td>{{ money_qty($item->discount_amount) }}</td>
                    <td>{{ money_qty($item->tax_amount) }} ({{ qty($item->tax_rate) }}%)</td>
                    <td>{{ money_qty($item->line_total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="detail-grid" style="margin-top:1rem">
            <div class="detail-item"><span>Taxable</span><strong>INR {{ number_format((float) $bill->taxable_amount, 2) }}</strong></div>
            <div class="detail-item"><span>Tax</span><strong>INR {{ number_format((float) $bill->tax_amount, 2) }}</strong></div>
            <div class="detail-item"><span>Additional charges</span><strong>INR {{ number_format((float) ($bill->additional_charges ?? 0), 2) }}</strong></div>
            <div class="detail-item"><span>Total payable</span><strong>INR {{ number_format((float) $bill->total_amount, 2) }}</strong></div>
        </div>
    </section>

    <section class="panel-card">
        <h2>Payment allocations</h2>
        <div class="table-shell"><table class="data-table">
            <thead><tr><th>Payment</th><th>Date</th><th>Amount</th><th>Method</th></tr></thead>
            <tbody>
            @forelse($bill->allocations as $allocation)
                <tr>
                    <td><a href="{{ route('restaurant.vendors.payments.show', $allocation->payment) }}">{{ $allocation->payment?->payment_reference }}</a></td>
                    <td>{{ $allocation->payment?->payment_date?->format('M j, Y') }}</td>
                    <td>INR {{ number_format((float) $allocation->amount, 2) }}</td>
                    <td>{{ str($allocation->payment?->payment_method)->replace('_',' ')->title() }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty-state"><p>No payments allocated yet.</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
