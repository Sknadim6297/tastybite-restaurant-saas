<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#222}h1{font-size:18px;margin:0 0 8px}table{width:100%;border-collapse:collapse;margin-top:16px}th,td{border:1px solid #ccc;padding:6px;text-align:left}</style>
</head>
<body>
    <h1>Vendor payment receipt</h1>
    <p>{{ $restaurant->name }} · {{ $payment->payment_reference }} · {{ $payment->payment_date?->format('Y-m-d') }}</p>
    <p>Vendor: {{ $payment->vendor?->name }} · Amount: INR {{ number_format((float) $payment->amount, 2) }} · Method: {{ $payment->payment_method }}</p>
    <table>
        <thead><tr><th>Bill</th><th>Allocated</th></tr></thead>
        <tbody>
        @foreach($payment->allocations as $allocation)
            <tr><td>{{ $allocation->bill?->bill_number }}</td><td>{{ number_format((float) $allocation->amount, 2) }}</td></tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
