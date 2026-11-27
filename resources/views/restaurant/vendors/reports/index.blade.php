@extends('layouts.restaurant-admin')

@section('title', 'Vendor Reports')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Analytics</span><h1>{{ $title ?? 'Vendor reports' }}</h1><p>Purchase, bill, payment, outstanding, overdue and ledger exports.</p></div>
        <div class="toolbar-actions">
            <a class="button button-secondary" href="{{ route('restaurant.vendors.reports.print', request()->query()) }}" target="_blank">Print</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.reports.pdf', request()->query()) }}">PDF</a>
            <a class="button button-secondary" href="{{ route('restaurant.vendors.reports.csv', request()->query()) }}">CSV</a>
        </div>
    </div>
    <div class="page-tools">
        <form method="GET" class="toolbar-actions">
            <select class="toolbar-search" name="report">
                @foreach(['purchases'=>'Purchase report','bills'=>'Bill report','payments'=>'Payment report','outstanding'=>'Outstanding report','overdue'=>'Overdue report','ledger'=>'Ledger statement'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['report'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="toolbar-search" name="vendor_id"><option value="">All vendors</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string)($filters['vendor_id'] ?? '') === (string)$vendor->id)>{{ $vendor->name }}</option>@endforeach</select>
            <input class="toolbar-search" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            <input class="toolbar-search" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            <input class="toolbar-search" type="text" name="status" value="{{ $filters['status'] ?? '' }}" placeholder="Status filter">
            <select class="toolbar-search" name="payment_method">
                <option value="">Payment method</option>
                @foreach(['cash','upi','bank_transfer','cheque','other'] as $method)
                    <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ str($method)->replace('_',' ')->title() }}</option>
                @endforeach
            </select>
            <button class="button button-primary" type="submit">Apply</button>
        </form>
    </div>
    @isset($notice)<div class="notice-card">{{ $notice }}</div>@endisset
    @isset($ledger)
        <section class="summary-row report-summary">
            <article class="summary-tile"><span>Opening</span><strong>INR {{ $ledger['opening'] }}</strong></article>
            <article class="summary-tile"><span>Closing</span><strong>INR {{ $ledger['closing'] }}</strong></article>
        </section>
    @endisset
    <div class="table-shell"><table class="data-table">
        <thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($table as $row)
            <tr>@foreach($row as $cell)<td>{{ $cell ?? '—' }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($headers) }}"><div class="empty-state"><p>No rows for this report.</p></div></td></tr>
        @endforelse
        </tbody>
    </table></div>
@endsection
