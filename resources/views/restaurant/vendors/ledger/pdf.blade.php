<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #ccc;padding:4px;text-align:left}</style>
</head><body>
<h2>Vendor ledger · {{ $vendor?->name }}</h2>
<p>{{ $restaurant->name }} · {{ $filters['from'] }} to {{ $filters['to'] }}</p>
<p>Opening INR {{ $ledger['opening'] }} · Closing INR {{ $ledger['closing'] }}</p>
<table><thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
<tbody>@foreach($ledger['entries'] as $entry)<tr><td>{{ $entry['date'] }}</td><td>{{ $entry['type'] }}</td><td>{{ $entry['reference'] }}</td><td>{{ $entry['debit'] }}</td><td>{{ $entry['credit'] }}</td><td>{{ $entry['balance'] }}</td></tr>@endforeach</tbody>
</table>
</body></html>
