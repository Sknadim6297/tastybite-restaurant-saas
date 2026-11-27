@extends('layouts.restaurant-admin')

@section('title', 'Outstanding Dues')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>Outstanding dues</h1><p>Open vendor bills with aging buckets from real payable balances.</p></div>
        <div class="toolbar-actions"><a class="button button-secondary" href="{{ route('restaurant.vendors.reports.index', ['report' => 'overdue']) }}">Overdue report</a></div>
    </div>

    <section class="summary-row report-summary" aria-label="Aging">
        <article class="summary-tile"><span>Not yet due</span><strong>INR {{ $money::formatCents($aging['not_due']) }}</strong></article>
        <article class="summary-tile"><span>1–30 days</span><strong>INR {{ $money::formatCents($aging['days_1_30']) }}</strong></article>
        <article class="summary-tile"><span>31–60 days</span><strong>INR {{ $money::formatCents($aging['days_31_60']) }}</strong></article>
        <article class="summary-tile"><span>61–90 days</span><strong>INR {{ $money::formatCents($aging['days_61_90']) }}</strong></article>
        <article class="summary-tile"><span>90+ days</span><strong>INR {{ $money::formatCents($aging['days_90_plus']) }}</strong></article>
    </section>

    <div class="page-tools">
        <form method="GET" class="toolbar-actions">
            <select class="toolbar-search" name="vendor_id"><option value="">All vendors</option>@foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected((string)($filters['vendor_id'] ?? '') === (string)$vendor->id)>{{ $vendor->name }}</option>@endforeach</select>
            <select class="toolbar-search" name="aging">
                <option value="">All aging</option>
                @foreach(['not_due'=>'Not yet due','days_1_30'=>'1–30','days_31_60'=>'31–60','days_61_90'=>'61–90','days_90_plus'=>'90+'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['aging'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-secondary" type="submit">Filter</button>
        </form>
    </div>

    <div class="report-grid">
        <section>
            <div class="section-heading"><div><h2>Open bills</h2></div></div>
            <div class="table-shell"><table class="data-table">
                <thead><tr><th>Bill</th><th>Vendor</th><th>Due</th><th>Aging</th><th>Status</th><th>Outstanding</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a class="table-primary-link" href="{{ route('restaurant.vendors.bills.show', $row['bill']) }}">{{ $row['bill']->bill_number }}</a></td>
                        <td>{{ $row['bill']->vendor?->name }}</td>
                        <td>{{ $row['bill']->due_date?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ str($row['aging'])->replace('_',' ')->replace('days ','')->title() }}</td>
                        <td>{{ str($row['status'])->replace('_',' ')->title() }}</td>
                        <td>INR {{ $row['outstanding'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><p>No outstanding bills.</p></div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
        <section>
            <div class="section-heading"><div><h2>Vendor-wise outstanding</h2></div></div>
            <div class="table-shell"><table class="data-table">
                <thead><tr><th>Vendor</th><th>Balance</th></tr></thead>
                <tbody>
                @forelse($vendorBalances as $row)
                    <tr>
                        <td><a class="table-primary-link" href="{{ route('restaurant.vendors.show', $row['vendor']) }}">{{ $row['vendor']->name }}</a></td>
                        <td>INR {{ $row['balance'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2"><div class="empty-state"><p>No vendor balances.</p></div></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    </div>
@endsection
