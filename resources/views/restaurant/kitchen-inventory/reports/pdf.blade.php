<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Kitchen Daily Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f1a14; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        .meta { color: #5b5248; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d9d0c4; padding: 5px 4px; text-align: left; }
        th { background: #f5f0e8; font-size: 10px; }
    </style>
</head>
<body>
    <h1>{{ $restaurant->name }}</h1>
    <div class="meta">Kitchen daily report · {{ $filters['from'] }} to {{ $filters['to'] }}</div>

    <p>
        Consumption: {{ $summary['consumption']->doc_count ?? 0 }} · {{ qty($summary['consumption']->base_qty ?? 0) }} base · cost {{ money_qty($summary['consumption']->value ?? 0) }}<br>
        Wastage: {{ $summary['wastage']->doc_count ?? 0 }} · {{ qty($summary['wastage']->base_qty ?? 0) }} base<br>
        Returns: {{ $summary['returns']->doc_count ?? 0 }} · {{ qty($summary['returns']->base_qty ?? 0) }} base<br>
        Closings: {{ $summary['closings_count'] }}
    </p>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Consumed (base)</th>
                <th>Wastage (base)</th>
                <th>Returned (base)</th>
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

    @if($closings->isNotEmpty())
        <h2 style="font-size:14px;margin-top:16px">Closings</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Number</th>
                    <th>Kitchen</th>
                    <th>Status</th>
                    <th>Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach($closings as $closing)
                    <tr>
                        <td>{{ $closing->business_date }}</td>
                        <td>{{ $closing->closing_number }}</td>
                        <td>{{ \App\Support\StockAreaDisplay::kitchen() }}</td>
                        <td>{{ $closing->status }}</td>
                        <td>{{ inr($closing->total_value) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>