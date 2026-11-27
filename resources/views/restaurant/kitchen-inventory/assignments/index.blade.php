@extends('layouts.restaurant-admin')

@section('title', 'Assignment History')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Material issues</span>
            <h1>Assignment history</h1>
            <p>Date-wise Main Store to kitchen material issues, including reversals.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.assignments.create') }}">New assignment</a>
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
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="MIS / KSA number">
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
                        <th>Slip</th>
                        <th>Assignment</th>
                        <th>Kitchen</th>
                        <th>From → To</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>{{ $assignment->business_date?->format('M j, Y') }}</td>
                            <td>{{ $assignment->slip_number }}</td>
                            <td>{{ $assignment->assignment_number }}</td>
                            <td>{{ $assignment->kitchen?->name }}</td>
                            <td>{{ $assignment->sourceLocation?->name }} → {{ $assignment->destinationLocation?->name }}</td>
                            <td><span class="status-pill status-{{ $assignment->status }}">{{ str($assignment->status)->title() }}</span></td>
                            <td class="table-actions">
                                <a href="{{ route('restaurant.kitchen-inventory.assignments.show', $assignment) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <h3>No assignments yet</h3>
                                    <p>Confirmed material issues appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assignments->hasPages())
            <div class="page-tools pagination-tools">{{ $assignments->links() }}</div>
        @endif
    </section>
@endsection
