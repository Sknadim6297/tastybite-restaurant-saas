@extends('layouts.restaurant-admin')

@section('title', 'Kitchen Stock Balance')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Kitchen inventory</span>
            <h1>Kitchen stock balance</h1>
            <p>Current on-hand quantities held at kitchen inventory locations after material issues.</p>
        </div>
    </div>

    <section class="panel-card">
        <form method="GET" class="form-grid" style="margin-bottom:1rem">
            <div class="form-field">
                <label for="kitchen_id">Kitchen</label>
                <select id="kitchen_id" name="kitchen_id">
                    <option value="">All kitchens</option>
                    @foreach($kitchens as $kitchen)
                        <option value="{{ $kitchen->id }}" @selected(($filters['kitchen_id'] ?? null) == $kitchen->id)>{{ $kitchen->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="q">Search item</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name or code">
            </div>
            <div class="form-field">
                <button class="button button-secondary" type="submit">Filter</button>
            </div>
        </form>

        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kitchen</th>
                        <th>Location</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Avg cost</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($balances as $row)
                        <tr>
                            <td>{{ $row->kitchen_name }}</td>
                            <td>{{ $row->location_name }}</td>
                            <td>{{ $row->item_name }} <span class="muted">({{ $row->item_code }})</span></td>
                            <td>{{ $row->quantity }} {{ $row->unit_abbr }}</td>
                            <td>₹{{ number_format((float) $row->average_unit_cost, 2) }}</td>
                            <td>₹{{ number_format((float) $row->total_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No kitchen stock</h3>
                                    <p>Balances appear after confirmed material issues.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(is_object($balances) && method_exists($balances, 'hasPages') && $balances->hasPages())
            <div class="page-tools pagination-tools">{{ $balances->links() }}</div>
        @endif
    </section>
@endsection
