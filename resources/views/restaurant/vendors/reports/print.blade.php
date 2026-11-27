<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>body{font-family:Georgia,serif;margin:1.5rem}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #ddd;padding:.4rem;text-align:left;font-size:12px}</style>
</head><body>
<h1>{{ $title }}</h1>
<p>{{ $restaurant->name }} · {{ $filters['from'] ?? '' }} to {{ $filters['to'] ?? '' }}</p>
<table><thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
<tbody>@foreach($table as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
<script>window.print()</script>
</body></html>
