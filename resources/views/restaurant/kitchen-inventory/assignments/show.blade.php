@extends('layouts.restaurant-admin')

@section('title', 'Material Issue '.$assignment->slip_number)
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Material issue slip</span>
            <h1>{{ $assignment->slip_number }}</h1>
            <p>{{ $assignment->assignment_number }} · {{ $assignment->business_date?->format('M j, Y') }} · {{ str($assignment->status)->title() }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.assignments.slip', $assignment) }}" target="_blank">Print slip</a>
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.assignments.pdf', $assignment) }}">Download PDF</a>
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.assignments.index') }}">History</a>
        </div>
    </div>

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Kitchen</span><strong>{{ stock_area($assignment->kitchen) }}</strong></div>
            <div class="detail-item"><span>Source</span><strong>{{ stock_area($assignment->sourceLocation) }}</strong></div>
            <div class="detail-item"><span>Destination</span><strong>{{ stock_area($assignment->destinationLocation) }}</strong></div>
            <div class="detail-item"><span>Confirmed</span><strong>{{ $assignment->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</strong></div>
            @if($assignment->isReversed())
                <div class="detail-item"><span>Reversed</span><strong>{{ $assignment->reversed_at?->format('M j, Y g:i A') }}</strong></div>
                <div class="detail-item"><span>Reversal reason</span><strong>{{ $assignment->reversal_reason }}</strong></div>
            @endif
        </div>
        @if($assignment->notes)
            <p style="margin-top:1rem">{{ $assignment->notes }}</p>
        @endif
    </section>

    <section class="panel-card">
        <h2>Issued materials</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th>Base qty</th>
                        <th>Available at issue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assignment->items as $line)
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

    @if($assignment->isConfirmed())
        <section class="panel-card">
            <h2>Reverse assignment</h2>
            <p>Returns the same base quantities from Kitchen back to Main Store. Blocked if kitchen stock is insufficient.</p>
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.assignments.reverse', $assignment) }}" class="form-grid">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $reversalKey }}">
                <div class="form-field form-field-full">
                    <label for="reversal_reason">Reason</label>
                    <textarea id="reversal_reason" name="reversal_reason" rows="2" required>{{ old('reversal_reason') }}</textarea>
                    @error('reversal_reason')<span class="field-error">{{ $message }}</span>@enderror
                    @error('assignment')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <button class="button button-danger" type="submit">Reverse material issue</button>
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
                    @forelse($assignment->histories as $history)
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
