@extends('layouts.restaurant-admin')

@section('title', 'Closing '.$closing->closing_number)
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Daily closing</span>
            <h1>{{ $closing->closing_number }}</h1>
            <p>{{ $closing->business_date?->format('M j, Y') }} · {{ str($closing->status)->title() }}</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.closings.index') }}">History</a>
        </div>
    </div>

    <section class="panel-card">
        <div class="detail-grid">
            <div class="detail-item"><span>Kitchen</span><strong>{{ stock_area($closing->kitchen) }}</strong></div>
            <div class="detail-item"><span>Location</span><strong>{{ stock_area($closing->location) }}</strong></div>
            <div class="detail-item"><span>Confirmed</span><strong>{{ $closing->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</strong></div>
            @if($closing->status === 'reopened')
                <div class="detail-item"><span>Reopened</span><strong>{{ $closing->reopened_at?->format('M j, Y g:i A') }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $closing->reopen_reason }}</strong></div>
            @endif
        </div>
        @if($closing->notes)
            <p style="margin-top:1rem">{{ $closing->notes }}</p>
        @endif
    </section>

    <section class="panel-card">
        <h2>Closing lines</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Expected</th>
                        <th>Actual</th>
                        <th>Variance</th>
                        <th>Value</th>
                        <th>Variance reason</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($closing->items as $line)
                        <tr>
                            <td>{{ $line->item?->name }}</td>
                            <td>{{ qty($line->expected_closing_quantity) }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                            <td>{{ qty($line->actual_closing_quantity) }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                            <td>{{ qty($line->variance_quantity) }}</td>
                            <td>{{ inr($line->closing_value) }}</td>
                            <td>{{ $line->variance_reason ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($closing->status === 'draft')
        <section class="panel-card">
            <h2>Confirm closing</h2>
            <p>Posts physical-count adjustments for lines with variance. Variance reasons are required where counts differ.</p>
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.closings.confirm', $closing) }}" class="form-grid">
                @csrf
                @foreach($closing->items as $line)
                    @if(bccomp((string) $line->variance_quantity, '0', 6) !== 0 && blank($line->variance_reason))
                        <div class="form-field form-field-full">
                            <label for="variance_{{ $line->inventory_item_id }}">{{ $line->item?->name }} variance reason</label>
                            <input type="text" id="variance_{{ $line->inventory_item_id }}"
                                   name="items[{{ $line->inventory_item_id }}][variance_reason]" maxlength="500" required>
                            @error('items.'.$line->inventory_item_id.'.variance_reason')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endif
                @endforeach
                @error('closing')<span class="field-error">{{ $message }}</span>@enderror
                <div class="form-field">
                    <button class="button button-primary" type="submit">Confirm closing</button>
                </div>
            </form>
        </section>
    @endif

    @if($closing->isConfirmed())
        <section class="panel-card">
            <h2>Reopen closing</h2>
            <p>Allows new stock activity for this kitchen business date. Does not undo posted adjustments automatically.</p>
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.closings.reopen', $closing) }}" class="form-grid">
                @csrf
                <div class="form-field form-field-full">
                    <label for="reopen_reason">Reason</label>
                    <textarea id="reopen_reason" name="reopen_reason" rows="2" required>{{ old('reopen_reason') }}</textarea>
                    @error('reopen_reason')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-field">
                    <button class="button button-danger" type="submit">Reopen closing</button>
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
                    @forelse($closing->histories as $history)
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