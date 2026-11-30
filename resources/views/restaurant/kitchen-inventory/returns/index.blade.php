@extends('layouts.restaurant-admin')

@section('title', 'Return History')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen returns</span>
            <h1>Return history</h1>
            <p>Stock transferred from Kitchen back to Main Store.</p>
        </div>
        <div class="page-actions">
            <a class="button button-primary" href="{{ route('restaurant.kitchen-inventory.returns.create') }}">New return</a>
        </div>
    </div>

    <section class="panel-card">
        <form method="GET" class="form-grid" style="margin-bottom:1rem">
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
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="KSR number">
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
                        <th>From → To</th>
                        <th>Reason</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $return)
                        <tr>
                            <td>{{ $return->business_date?->format('M j, Y') }}</td>
                            <td>{{ $return->return_number }}</td>
                            <td>{{ stock_area($return->kitchen) }}</td>
                            <td>{{ stock_transfer_direction($return->sourceLocation, $return->destinationLocation) }}</td>
                            <td>{{ $return->reason ?: '—' }}</td>
                            <td class="table-actions">
                                <a href="{{ route('restaurant.kitchen-inventory.returns.show', $return) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No returns yet</h3>
                                    <p>Confirmed kitchen returns appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($returns->hasPages())
            <div class="page-tools pagination-tools">{{ $returns->links() }}</div>
        @endif
    </section>
@endsection