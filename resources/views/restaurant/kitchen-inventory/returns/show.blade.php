@extends('layouts.restaurant-admin')

@section('title', 'Return '.$return->return_number)
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen return</span>
            <h1>{{ $return->return_number }}</h1>
            <p>{{ $return->business_date?->format('M j, Y') }} · {{ str($return->status)->title() }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.returns.index') }}">History</a>
        </div>
    </div>

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Kitchen</span><strong>{{ stock_area($return->kitchen) }}</strong></div>
            <div class="detail-item"><span>From</span><strong>{{ stock_area($return->sourceLocation) }}</strong></div>
            <div class="detail-item"><span>To</span><strong>{{ stock_area($return->destinationLocation) }}</strong></div>
            <div class="detail-item"><span>Confirmed</span><strong>{{ $return->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</strong></div>
            @if($return->reason)
                <div class="detail-item"><span>Reason</span><strong>{{ $return->reason }}</strong></div>
            @endif
        </div>
        @if($return->notes)
            <p style="margin-top:1rem">{{ $return->notes }}</p>
        @endif
    </section>

    <section class="panel-card">
        <h2>Returned materials</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th>Base qty</th>
                        <th>Available at return</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($return->items as $line)
                        <tr>
                            <td>{{ $line->line_no }}</td>
                            <td>{{ $line->item?->name }}</td>
                            <td>{{ qty($line->quantity) }}</td>
                            <td>{{ $line->unit?->abbreviation }}</td>
                            <td>{{ qty($line->base_quantity) }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                            <td>{{ $line->available_quantity_snapshot }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <h2>Audit history</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Event</th>
                        <th>Status</th>
                        <th>Actor</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($return->histories as $history)
                        <tr>
                            <td>{{ $history->occurred_at?->format('M j, Y g:i A') }}</td>
                            <td>{{ str($history->event)->replace('_', ' ')->title() }}</td>
                            <td>{{ $history->from_status ? str($history->from_status)->title().' → ' : '' }}{{ str($history->to_status)->title() }}</td>
                            <td>{{ str($history->actor_type)->replace('_', ' ')->title() }} #{{ $history->actor_id }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><p>No history recorded.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection