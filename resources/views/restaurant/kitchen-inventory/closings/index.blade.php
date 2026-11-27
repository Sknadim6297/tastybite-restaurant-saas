@extends('layouts.restaurant-admin')

@section('title', 'Closing History')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">End of day</span>
            <h1>Daily closing history</h1>
            <p>Draft, confirmed, and reopened kitchen closings.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.closings.create') }}">New closing</a>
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
                    <option value="draft" @selected(($filters['status'] ?? null) === 'draft')>Draft</option>
                    <option value="confirmed" @selected(($filters['status'] ?? null) === 'confirmed')>Confirmed</option>
                    <option value="reopened" @selected(($filters['status'] ?? null) === 'reopened')>Reopened</option>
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
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="KCL number">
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
                        <th>Status</th>
                        <th>Confirmed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($closings as $closing)
                        <tr>
                            <td>{{ $closing->business_date?->format('M j, Y') }}</td>
                            <td>{{ $closing->closing_number }}</td>
                            <td>{{ $closing->kitchen?->name }}</td>
                            <td><span class="status-pill status-{{ $closing->status }}">{{ str($closing->status)->title() }}</span></td>
                            <td>{{ $closing->confirmed_at?->format('M j, Y g:i A') ?? '—' }}</td>
                            <td class="table-actions">
                                <a href="{{ route('restaurant.kitchen-inventory.closings.show', $closing) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No closings yet</h3>
                                    <p>Save a daily closing draft to begin.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($closings->hasPages())
            <div class="page-tools pagination-tools">{{ $closings->links() }}</div>
        @endif
    </section>
@endsection