<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kitchen Daily Report</title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; color: #1f1a14; margin: 24px; background: #fff; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .meta { color: #5b5248; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #d9d0c4; padding: 8px 6px; text-align: left; font-size: 13px; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6a5f53; }
        .actions { margin-bottom: 16px; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    @if(!empty($print))
        <div class="actions">
            <button type="button" onclick="window.print()">Print</button>
            <a href="{{ route('restaurant.kitchen-inventory.reports.index', $filters) }}">Back</a>
        </div>
    @endif

    <h1>{{ $restaurant->name }}</h1>
    <div class="meta">
        Kitchen daily report · {{ $filters['from'] }} to {{ $filters['to'] }}
    </div>

    <p>
        Consumption: {{ $summary['consumption']->doc_count ?? 0 }} docs, {{ qty($summary['consumption']->base_qty ?? 0) }} base<br>
        Wastage: {{ $summary['wastage']->doc_count ?? 0 }}, {{ qty($summary['wastage']->base_qty ?? 0) }} base<br>
        Returns: {{ $summary['returns']->doc_count ?? 0 }}, {{ qty($summary['returns']->base_qty ?? 0) }} base<br>
        Closings: {{ $summary['closings_count'] }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Consumed</th>
                <th>Wastage</th>
                <th>Returned</th>
            </tr>
        </thead>
        <tbody>
            @foreach($itemTotals as $row)
                <tr>
                    <td>{{ $row['item_name'] }}</td>
                    <td>{{ qty($row['consumed_base']) }}</td>
                    <td>{{ qty($row['wastage_base']) }}</td>
                    <td>{{ qty($row['returned_base']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>