<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Vendor ledger</title>
<style>body{font-family:Georgia,serif;margin:1.5rem}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #ddd;padding:.4rem;text-align:left;font-size:13px}</style>
</head><body>
<h1>Vendor ledger · {{ $vendor?->name }}</h1>
<p>{{ $restaurant->name }} · {{ $filters['from'] }} to {{ $filters['to'] }}</p>
<p>Opening: INR {{ $ledger['opening'] }} · Closing: INR {{ $ledger['closing'] }}</p>
<table><thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
<tbody>
@foreach($ledger['entries'] as $entry)
<tr><td>{{ $entry['date'] }}</td><td>{{ $entry['type'] }}</td><td>{{ $entry['reference'] }}</td><td>{{ $entry['debit'] }}</td><td>{{ $entry['credit'] }}</td><td>{{ $entry['balance'] }}</td></tr>
@endforeach
</tbody></table>
<script>window.print()</script>
</body></html>
