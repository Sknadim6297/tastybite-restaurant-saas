@extends('layouts.restaurant-admin')

@section('title', 'Consumption History')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen usage</span>
            <h1>Consumption history</h1>
            <p>Confirmed kitchen consumption entries and reversals.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.consumptions.create') }}">New consumption</a>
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
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All</option>
                    <option value="confirmed" @selected(($filters['status'] ?? null) === 'confirmed')>Confirmed</option>
                    <option value="reversed" @selected(($filters['status'] ?? null) === 'reversed')>Reversed</option>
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
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="KDC number">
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
                        <th>Location</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($consumptions as $consumption)
                        <tr>
                            <td>{{ $consumption->business_date?->format('M j, Y') }}</td>
                            <td>{{ $consumption->consumption_number }}</td>
                            <td>{{ $consumption->kitchen?->name }}</td>
                            <td>{{ $consumption->location?->name }}</td>
                            <td><span class="status-pill status-{{ $consumption->status }}">{{ str($consumption->status)->title() }}</span></td>
                            <td class="table-actions">
                                <a href="{{ route('restaurant.kitchen-inventory.consumptions.show', $consumption) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No consumption entries</h3>
                                    <p>Record kitchen usage to see it here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($consumptions->hasPages())
            <div class="page-tools pagination-tools">{{ $consumptions->links() }}</div>
        @endif
    </section>
@endsection