@extends('layouts.restaurant-admin')

@section('title', 'Daily Closing')
@section('section', 'Kitchen Inventory')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">End of day</span>
            <h1>Kitchen daily closing</h1>
            <p>Compare expected kitchen stock with a physical count, then save a draft for confirmation.</p>
        </div>
        <div class="page-actions">
            <a class="button button-secondary" href="{{ route('restaurant.kitchen-inventory.closings.index') }}">Closing history</a>
        </div>
    </div>

    <section class="panel-card">
        <form method="GET" action="{{ route('restaurant.kitchen-inventory.closings.create') }}" class="form-grid" style="margin-bottom:1rem">
            <div class="form-field">
                <label for="filter_kitchen_id">Kitchen</label>
                <select id="filter_kitchen_id" name="kitchen_id" required>
                    <option value="">Select kitchen</option>
                    @foreach($kitchens as $k)
                        <option value="{{ $k->id }}" @selected(($filters['kitchen_id'] ?? null) == $k->id)>{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="filter_business_date">Business date</label>
                <input id="filter_business_date" type="date" name="business_date" value="{{ $businessDate }}" required>
            </div>
            <div class="form-field">
                <button class="button button-secondary" type="submit">Load closing sheet</button>
            </div>
        </form>

        @if($kitchen && $sheet !== [])
            <form method="POST" action="{{ route('restaurant.kitchen-inventory.closings.store-draft') }}" class="form-grid">
                @csrf
                <input type="hidden" name="kitchen_id" value="{{ $kitchen->id }}">
                <input type="hidden" name="business_date" value="{{ $businessDate }}">
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                <div class="form-field form-field-full">
                    <p><strong>{{ $kitchen->name }}</strong> · {{ $kitchen->location?->name }} · {{ \Carbon\Carbon::parse($businessDate)->format('M j, Y') }}</p>
                </div>

                <div class="form-field form-field-full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                </div>

                <div class="form-field form-field-full">
                    <div class="table-shell">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Opening</th>
                                    <th>Assigned</th>
                                    <th>Consumed</th>
                                    <th>Wastage</th>
                                    <th>Returned</th>
                                    <th>Expected</th>
                                    <th>Actual count</th>
                                    <th>Variance reason</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sheet as $index => $row)
                                    @php $oldItem = old('items.'.$index); @endphp
                                    <tr>
                                        <td>
                                            {{ $row['item_name'] }}
                                            <input type="hidden" name="items[{{ $index }}][inventory_item_id]" value="{{ $row['inventory_item_id'] }}">
                                        </td>
                                        <td>{{ $row['opening_quantity'] }} {{ $row['unit'] }}</td>
                                        <td>{{ $row['assigned_quantity'] }}</td>
                                        <td>{{ $row['consumed_quantity'] }}</td>
                                        <td>{{ $row['wastage_quantity'] }}</td>
                                        <td>{{ $row['returned_quantity'] }}</td>
                                        <td>{{ $row['expected_closing_quantity'] }} {{ $row['unit'] }}</td>
                                        <td>
                                            <input type="number" name="items[{{ $index }}][actual_closing_quantity]" step="0.000001"
                                                   value="{{ $oldItem['actual_closing_quantity'] ?? $row['actual_closing_quantity'] }}" style="min-width:7rem">
                                        </td>
                                        <td>
                                            <input type="text" name="items[{{ $index }}][variance_reason]" maxlength="500"
                                                   value="{{ $oldItem['variance_reason'] ?? '' }}" placeholder="If different from expected">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-field">
                    <button class="button button-primary" type="submit">Save draft closing</button>
                </div>
            </form>
        @elseif($kitchen)
            <div class="empty-state">
                <h3>No stock activity</h3>
                <p>No items to close for this kitchen and date.</p>
            </div>
        @else
            <div class="empty-state">
                <p>Select a kitchen and business date, then load the closing sheet.</p>
            </div>
        @endif
    </section>
@endsection