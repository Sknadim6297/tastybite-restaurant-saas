<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Material Issue Slip {{ $assignment->slip_number }}</title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; color: #1f1a14; margin: 24px; background: #fff; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .meta { color: #5b5248; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #d9d0c4; padding: 8px 6px; text-align: left; font-size: 13px; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6a5f53; }
        .actions { margin-bottom: 16px; }
        .actions button, .actions a { margin-right: 8px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    @if(!empty($print))
        <div class="actions">
            <button type="button" onclick="window.print()">Print</button>
            <a href="{{ route('restaurant.kitchen-inventory.assignments.pdf', $assignment) }}">Download PDF</a>
            <a href="{{ route('restaurant.kitchen-inventory.assignments.show', $assignment) }}">Back</a>
        </div>
    @endif

    <h1>{{ $restaurant->name }}</h1>
    <div class="meta">
        Material Issue Slip {{ $assignment->slip_number }} · Assignment {{ $assignment->assignment_number }}<br>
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
        <p style="margin-top:18px"><strong>Notes:</strong> {{ $assignment->notes }}</p>
    @endif
</body>
</html>
