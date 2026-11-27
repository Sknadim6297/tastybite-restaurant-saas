<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->payment_reference }}</title>
    <style>body{font-family:Georgia,serif;margin:2rem;color:#222}h1{margin:0 0 .25rem}table{width:100%;border-collapse:collapse;margin-top:1.5rem}th,td{border-bottom:1px solid #ddd;padding:.5rem;text-align:left}.meta{display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-top:1rem}</style>
</head>
<body>
    <h1>Vendor payment receipt</h1>
    <p>{{ $restaurant->name }}</p>
    <div class="meta">
        <div><strong>Payment</strong><br>{{ $payment->payment_reference }}</div>
        <div><strong>Date</strong><br>{{ $payment->payment_date?->format('M j, Y') }}</div>
        <div><strong>Vendor</strong><br>{{ $payment->vendor?->name }}</div>
        <div><strong>Method</strong><br>{{ str($payment->payment_method)->replace('_',' ')->title() }}</div>
        <div><strong>Amount</strong><br>INR {{ number_format((float) $payment->amount, 2) }}</div>
        <div><strong>Reference</strong><br>{{ $payment->transaction_reference ?: '—' }}</div>
    </div>
    <table>
        <thead><tr><th>Bill</th><th>Allocated</th></tr></thead>
        <tbody>
        @foreach($payment->allocations as $allocation)
            <tr><td>{{ $allocation->bill?->bill_number }}</td><td>INR {{ number_format((float) $allocation->amount, 2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <script>window.print()</script>
</body>
</html>
