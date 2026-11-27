@extends('layouts.restaurant-admin')

@section('title', 'Vendor Ledger')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>Vendor ledger</h1><p>Date-wise payable statement with running outstanding balance.</p></div>
        @if($vendor)
        <div class="toolbar-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.ledger.print', request()->query()) }}" target="_blank">Print</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.ledger.pdf', request()->query()) }}">PDF</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.ledger.csv', request()->query()) }}">CSV</a>
        </div>
        @endif
    </div>
    <div class="page-tools">
        <form method="GET" class="toolbar-actions">
            <select class="toolbar-search" name="vendor_id" required>
                <option value="">Select vendor</option>
                @foreach($vendors as $option)
                    <option value="{{ $option->id }}" @selected((string)($filters['vendor_id'] ?? '') === (string)$option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <input class="toolbar-search" type="date" name="from" value="{{ $filters['from'] }}">
            <input class="toolbar-search" type="date" name="to" value="{{ $filters['to'] }}">
            <button class="button button-primary" type="submit">Load ledger</button>
        </form>
    </div>

    @if($vendor)
        <section class="summary-row report-summary">
            <article class="summary-tile"><span>Opening payable</span><strong>INR {{ $ledger['opening'] }}</strong></article>
            <article class="summary-tile"><span>Closing payable</span><strong>INR {{ $ledger['closing'] }}</strong></article>
        </section>
        <div class="table-shell"><table class="data-table">
            <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Description</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
            <tbody>
                <tr><td>{{ $filters['from'] }}</td><td>Opening</td><td>—</td><td>Opening payable</td><td>—</td><td>—</td><td>INR {{ $ledger['opening'] }}</td></tr>
                @forelse($ledger['entries'] as $entry)
                    <tr>
                        <td>{{ $entry['date'] }}</td>
                        <td>{{ str($entry['type'])->title() }}</td>
                        <td>{{ $entry['reference'] }}</td>
                        <td>{{ $entry['description'] }}</td>
                        <td>{{ $entry['debit_cents'] ? 'INR '.$entry['debit'] : '—' }}</td>
                        <td>{{ $entry['credit_cents'] ? 'INR '.$entry['credit'] : '—' }}</td>
                        <td>INR {{ $entry['balance'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><p>No ledger activity in this range.</p></div></td></tr>
                @endforelse
            </tbody>
        </table></div>
    @else
        <div class="empty-state"><h3>Select a vendor</h3><p>Choose a vendor and date range to view the payable ledger.</p></div>
    @endif
@endsection
