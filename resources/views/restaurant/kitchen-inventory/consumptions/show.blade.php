@extends('layouts.restaurant-admin')

@section('title', 'Consumption '.$consumption->consumption_number)
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen consumption</span>
            <h1>{{ $consumption->consumption_number }}</h1>
            <p>{{ $consumption->business_date?->format('M j, Y') }} · {{ str($consumption->status)->title() }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.consumptions.index') }}">History</a>
        </div>
    </div>

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Kitchen</span><strong>{{ stock_area($consumption->kitchen) }}</strong></div>
            <div class="detail-item"><span>Location</span><strong>{{ stock_area($consumption->location) }}</strong></div>
            <div class="detail-item"><span>Confirmed</span><strong>{{ $consumption->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</strong></div>
            @if($consumption->status === 'reversed')
                <div class="detail-item"><span>Reversed</span><strong>{{ $consumption->reversed_at?->format('M j, Y g:i A') }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $consumption->reversal_reason }}</strong></div>
            @endif
        </div>
        @if($consumption->notes)
            <p style="margin-top:1rem">{{ $consumption->notes }}</p>
        @endif
    </section>

    <section class="panel-card">
        <h2>Lines</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th>Base qty</th>
                        <th>Line cost</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($consumption->items as $line)
                        <tr>
                            <td>{{ $line->line_no }}</td>
                            <td>{{ $line->item?->name }}</td>
                            <td>{{ qty($line->quantity) }}</td>
                            <td>{{ $line->unit?->abbreviation }}</td>
                            <td>{{ qty($line->base_quantity) }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                            <td>{{ $line->line_cost }}</td>
                            <td>{{ $line->remarks }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($consumption->status === 'confirmed')
        <section class="panel-card">
            <h2>Reverse consumption</h2>
            <p>Restores base quantities back to the kitchen stock balance.</p>
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.consumptions.reverse', $consumption) }}" class="form-grid">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $reversalKey }}">
                <div class="form-field form-field-full">
                    <label for="reversal_reason">Reason</label>
                    <textarea id="reversal_reason" name="reversal_reason" rows="2" required>{{ old('reversal_reason') }}</textarea>
                    @error('reversal_reason')<span class="field-error">{{ $message }}</span>@enderror
                    @error('consumption')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <button class="button button-danger" type="submit">Reverse entry</button>
                </div>
            </form>
        </section>
    @endif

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
                    @forelse($consumption->histories as $history)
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