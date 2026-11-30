<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #222; font-size: 11px; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .meta { margin-bottom: 14px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #ddd; padding: 7px 5px; text-align: left; }
        th { font-size: 10px; text-transform: uppercase; color: #555; }
    </style>
</head>
<body>
    <h1>{{ $restaurant->name }} · Material Issue Slip</h1>
    <div class="meta">
        Slip {{ $assignment->slip_number }} · Assignment {{ $assignment->assignment_number }}<br>
        Business date {{ $assignment->business_date?->format('M j, Y') }} · Status {{ str($assignment->status)->title() }}<br>
        From {{ $assignment->sourceLocation?->name }} → {{ $assignment->destinationLocation?->name }} ({{ $assignment->kitchen?->name }})
    </div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Base qty</th>
            </tr>
        </thead>
        <tbody>
            @foreach($assignment->items as $line)
                <tr>
                    <td>{{ $line->line_no }}</td>
                    <td>{{ $line->item?->name }}</td>
                    <td>{{ qty($line->quantity) }}</td>
                    <td>{{ $line->unit?->abbreviation }}</td>
                    <td>{{ qty($line->base_quantity) }} {{ $line->item?->baseUnit?->abbreviation }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($assignment->notes)
        <p style="margin-top:14px">Notes: {{ $assignment->notes }}</p>
    @endif
</body>
</html>
