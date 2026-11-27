<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #ccc;padding:4px;text-align:left}</style>
</head><body>
<h2>{{ $title }}</h2>
<p>{{ $restaurant->name }} · {{ $filters['from'] ?? '' }} to {{ $filters['to'] ?? '' }}</p>
<table><thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
<tbody>@foreach($table as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
