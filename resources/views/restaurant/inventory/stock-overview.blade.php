@extends('layouts.restaurant-admin')

@section('title', 'Stock Management')
@section('section', 'Inventory Management')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Stock Management</span>
            <h1>Stock overview</h1>
            <p>Main Store availability is shown separately from kitchen stock. No location selection required.</p>
        </div>
        <div class="page-tools">
            <a class="button button-secondary" href="{{ route('restaurant.inventory.stock.create', ['kind' => 'opening']) }}">Opening / adjustments</a>
            <a class="button button-primary" href="{{ route('restaurant.vendors.direct-purchase.create') }}">Direct purchase</a>
        </div>
    </div>

    <section class="panel-card" style="margin-bottom:1rem;">
        <p style="margin:0;">Default store: <strong>{{ stock_area($mainStore) }}</strong> · Kitchen stock is assigned separately and does not reduce restaurant totals until consumed.</p>
    </section>

    <section class="panel-card">
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>Opening</th>
                        <th>Purchased</th>
                        <th>Assigned to Kitchen</th>
                        <th>Returned</th>
                        <th>Main Store available</th>
                        <th>Total kitchen stock</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td><a href="{{ route('restaurant.inventory.items.show', $row['item']) }}">{{ $row['item']->name }}</a><div class="muted">{{ $row['item']->item_code }}</div></td>
                            <td>{{ $row['item']->category?->name ?: '—' }}</td>
                            <td>{{ $row['item']->baseUnit?->abbreviation }}</td>
                            <td>{{ $row['opening'] }}</td>
                            <td>{{ $row['purchased'] }}</td>
                            <td>{{ $row['assigned'] }}</td>
                            <td>{{ $row['returned'] }}</td>
                            <td><strong>{{ $row['main_qty'] }}</strong></td>
                            <td>{{ $row['kitchen_qty'] }}</td>
                            <td>
                                @if($row['low_stock'])
                                    <span class="badge badge-warning">Low stock</span>
                                @else
                                    <span class="badge">OK</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10">No inventory items yet. Create items in Item Master, then use Direct Purchase.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
