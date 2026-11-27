@extends('layouts.restaurant-admin')

@section('title', 'Kitchen Daily Report')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">Analytics</span>
            <h1>Kitchen daily report</h1>
            <p>Consumption, wastage, returns, and closings for a date range.</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.reports.print', $filters) }}" target="_blank">Print</a>
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.reports.pdf', $filters) }}">PDF</a>
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.reports.csv', $filters) }}">CSV</a>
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
                <label for="inventory_item_id">Item</label>
                <select id="inventory_item_id" name="inventory_item_id">
                    <option value="">All items</option>
                    @foreach($items as $item)
                        <option value="{{ $item->id }}" @selected(($filters['inventory_item_id'] ?? null) == $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="from">From</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="form-field">
                <label for="to">To</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] }}">
            </div>
            <div class="form-field">
                <button class="button button-secondary" type="submit">Apply</button>
            </div>
        </form>

        <div class="detail-grid" style="margin-bottom:1.5rem">
            <div class="detail-item">
                <span>Consumption</span>
                <strong>{{ $summary['consumption']->doc_count ?? 0 }} docs · {{ $summary['consumption']->base_qty ?? 0 }} base · {{ $summary['consumption']->value ?? 0 }} cost</strong>
            </div>
            <div class="detail-item">
                <span>Wastage</span>
                <strong>{{ $summary['wastage']->doc_count ?? 0 }} records · {{ $summary['wastage']->base_qty ?? 0 }} base · {{ $summary['wastage']->value ?? 0 }} cost</strong>
            </div>
            <div class="detail-item">
                <span>Returns</span>
                <strong>{{ $summary['returns']->doc_count ?? 0 }} docs · {{ $summary['returns']->base_qty ?? 0 }} base</strong>
            </div>
            <div class="detail-item">
                <span>Closings</span>
                <strong>{{ $summary['closings_count'] }} · value {{ number_format($summary['closing_value'], 2) }}</strong>
            </div>
        </div>

        <h2 style="margin-bottom:0.75rem;font-size:1.05rem">Per-item totals (base qty)</h2>
        <div class="table-shell" style="margin-bottom:1.5rem">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Consumed</th>
                        <th>Wastage</th>
                        <th>Returned</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($itemTotals as $row)
                        <tr>
                            <td>{{ $row['item_name'] }} @if($row['item_code'])<span style="color:#6a5f53">· {{ $row['item_code'] }}</span>@endif</td>
                            <td>{{ $row['consumed_base'] }}</td>
                            <td>{{ $row['wastage_base'] }}</td>
                            <td>{{ $row['returned_base'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty-state"><p>No activity in this range.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h2 style="margin-bottom:0.75rem;font-size:1.05rem">Closings in range</h2>
        <div class="table-shell">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Number</th>
                        <th>Kitchen</th>
                        <th>Status</th>
                        <th>Closing value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($closings as $closing)
                        <tr>
                            <td>{{ $closing->business_date }}</td>
                            <td>{{ $closing->closing_number }}</td>
                            <td>{{ $closing->kitchen_name }}</td>
                            <td>{{ str($closing->status)->title() }}</td>
                            <td>{{ $closing->total_value }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><p>No closings in range.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection