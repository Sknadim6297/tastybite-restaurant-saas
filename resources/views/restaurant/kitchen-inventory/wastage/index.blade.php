@extends('layouts.restaurant-admin')

@section('title', 'Wastage History')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen wastage</span>
            <h1>Wastage history</h1>
            <p>Recorded kitchen write-offs by reason and date.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.wastage.create') }}">Record wastage</a>
        </div>
    </div>

    <section class="panel-card">
        <form method="GET" class="form-grid" style="margin-bottom:1rem">
            <div class="form-field">
                <label for="kitchen_id">Kitchen</label>
                <select id="kitchen_id" name="kitchen_id">
                    <option value="">All</option>
                    @foreach($kitchens as $kitchen)
                        <option value="{{ $kitchen->id }}" @selected(($filters['kitchen_id'] ?? null) == $kitchen->id)>{{ $kitchen->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="reason">Reason</label>
                <select id="reason" name="reason">
                    <option value="">All</option>
                    @foreach($reasons as $reason)
                        <option value="{{ $reason }}" @selected(($filters['reason'] ?? null) === $reason)>{{ str($reason)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="from">From</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="form-field">
                <label for="to">To</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="form-field">
                <label for="q">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="KWS number">
            </div>
            <div class="form-field">
                <button class="button button-secondary" type="submit">Filter</button>
            </div>
        </form>

        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Number</th>
                        <th>Kitchen</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Reason</th>
                        <th>Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td>{{ $record->business_date?->format('M j, Y') }}</td>
                            <td>{{ $record->wastage_number }}</td>
                            <td>{{ $record->kitchen?->name }}</td>
                            <td>{{ $record->item?->name }}</td>
                            <td>{{ $record->quantity }} {{ $record->unit?->abbreviation }} ({{ $record->base_quantity }} {{ $record->item?->baseUnit?->abbreviation }})</td>
                            <td>{{ str($record->reason)->replace('_', ' ')->title() }}</td>
                            <td>{{ $record->cost }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <h3>No wastage records</h3>
                                    <p>Kitchen write-offs appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="page-tools pagination-tools">{{ $records->links() }}</div>
        @endif
    </section>
@endsection