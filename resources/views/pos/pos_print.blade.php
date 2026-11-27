<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt - {{ $order->order_number }}</title>
    @php
        $invoice = $order->invoice;
        $money = fn ($value) => '₹'.number_format((float) $value, 2);
        $billDate = $invoice?->issued_at ?? $order->completed_at ?? $order->created_at;
        $payment = $order->payments
            ->where('status', 'recorded')
            ->sortByDesc('recorded_at')
            ->first();
        $paymentMethod = strtolower((string) ($invoice?->payment_method ?? $payment?->method ?? $order->payment_method ?? ''));
        $paymentMethodLabel = match ($paymentMethod) {
            'cash' => 'CASH',
            'card' => 'CARD',
            'upi' => 'UPI',
            '' => 'N/A',
            default => strtoupper(str_replace('_', ' ', $paymentMethod)),
        };
        $orderType = ucwords(str_replace('_', ' ', $order->order_type ?? ''));
        $billName = $invoice?->restaurant_name ?? $restaurant->name;
        $billAddress = $invoice?->restaurant_address ?? $restaurant->address;
        $billPhone = $invoice?->restaurant_phone ?? $restaurant->phone;
        $taxPaise = (int) round(((float) ($invoice?->tax ?? $order->tax)) * 100);
        $cgstPaise = intdiv($taxPaise, 2);
        $sgstPaise = $taxPaise - $cgstPaise;
        $requestedPaper = (int) request()->query('paper', 0);
        $paperMm = in_array($requestedPaper, [58, 80], true)
            ? $requestedPaper
            : $restaurant->receiptPaperMm();
        $isNarrow = $paperMm === 58;
        $contentMm = $isNarrow ? 54 : 74;
        $pageMarginMm = $isNarrow ? 1.5 : 2;
        $bodySize = $isNarrow ? '11.5px' : '12.5px';
        $shopSize = $isNarrow ? '15px' : '17px';
        $grandSize = $isNarrow ? '13px' : '14.5px';
        $logoSrc = null;
        $logoPath = $restaurant->logo_path;
        $ownedPathPattern = '/\Arestaurant-branding\/'.preg_quote((string) $restaurant->getKey(), '/').'\/[A-Za-z0-9._-]+\z/';
        if (
            is_string($logoPath)
            && preg_match($ownedPathPattern, $logoPath)
            && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)
        ) {
            if ($pdf ?? false) {
                $binary = \Illuminate\Support\Facades\Storage::disk('public')->get($logoPath);
                $extension = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                $mime = match ($extension) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };
                $logoSrc = 'data:'.$mime.';base64,'.base64_encode($binary);
            } else {
                $logoSrc = $restaurant->logo_url;
            }
        }
    @endphp
    <style>
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-weight: 700;
            -webkit-font-smoothing: none;
        }
        body {
            padding: 12px;
            background: #e9edf2;
        }
        .toolbar {
            width: {{ $contentMm }}mm;
            max-width: 100%;
            margin: 0 auto 10px;
            text-align: center;
        }
        .toolbar button,
        .toolbar a {
            display: inline-block;
            border: 0;
            margin: 0 4px 6px;
            padding: 11px 22px;
            background: #ea580c;
            color: #ffffff;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            font-family: Arial, sans-serif;
            transition: background 0.16s ease;
        }
        .toolbar button:hover,
        .toolbar a:hover {
            background: #c2410c;
        }
        .toolbar .hint {
            margin: 0;
            color: #64748b;
            font: 12px/1.4 Arial, sans-serif;
            font-weight: 400;
        }
        .receipt {
            width: {{ $contentMm }}mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 2mm 1.5mm;
            background: #ffffff;
            color: #000000;
            font-size: {{ $bodySize }};
            line-height: 1.25;
            font-weight: 700;
        }
        .center { text-align: center; }
        .logo-wrap {
            margin: 0 auto 6px;
            text-align: center;
        }
        .logo-wrap img {
            display: inline-block;
            width: auto;
            height: auto;
            max-width: {{ $isNarrow ? '42px' : '54px' }};
            max-height: {{ $isNarrow ? '42px' : '54px' }};
            object-fit: contain;
        }
        .shop-name {
            margin: 0;
            font-size: {{ $shopSize }};
            font-weight: 900;
            line-height: 1.15;
            text-transform: uppercase;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .meta {
            margin: 2px 0 0;
            font-size: {{ $isNarrow ? '10.5px' : '11.5px' }};
            font-weight: 700;
            line-height: 1.3;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .rule {
            border: 0;
            border-top: 2px solid #000000;
            margin: 5px 0;
        }
        .rule-thin {
            border: 0;
            border-top: 1px solid #000000;
            margin: 4px 0;
        }
        .meta-table,
        .items,
        .totals {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
            font-weight: 700;
            color: #000000;
        }
        .meta-table td:first-child {
            width: 38%;
            padding-right: 4px;
            white-space: nowrap;
        }
        .meta-table td:last-child {
            text-align: right;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .items th,
        .items td {
            padding: 3px 1px;
            vertical-align: top;
            font-weight: 700;
            color: #000000;
        }
        .items thead th {
            border-bottom: 1px solid #000000;
            text-align: left;
            font-size: {{ $isNarrow ? '10.5px' : '11.5px' }};
            text-transform: uppercase;
        }
        .items .col-item { width: {{ $isNarrow ? '40%' : '44%' }}; }
        .items .col-qty { width: 12%; text-align: center; }
        .items .col-rate { width: {{ $isNarrow ? '24%' : '22%' }}; text-align: right; }
        .items .col-amt { width: {{ $isNarrow ? '24%' : '22%' }}; text-align: right; }
        .item-name {
            word-break: break-word;
            overflow-wrap: break-word;
            white-space: normal;
        }
        .num {
            text-align: right;
            white-space: nowrap;
            overflow-wrap: normal;
            word-break: keep-all;
            font-variant-numeric: tabular-nums;
        }
        .totals td {
            padding: 2px 0;
            vertical-align: top;
            font-weight: 700;
            color: #000000;
        }
        .totals td:first-child {
            padding-right: 6px;
            word-break: break-word;
        }
        .totals td:last-child {
            width: 42%;
            text-align: right;
            white-space: nowrap;
        }
        .grand td {
            padding-top: 5px;
            padding-bottom: 5px;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            font-size: {{ $grandSize }};
            font-weight: 900;
        }
        .footer {
            margin-top: 6px;
            text-align: center;
            font-weight: 700;
            line-height: 1.35;
        }
        .footer .small {
            font-size: {{ $isNarrow ? '10px' : '11px' }};
            font-weight: 700;
        }
        @page {
            size: {{ $paperMm }}mm auto;
            margin: {{ $pageMarginMm }}mm;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color-adjust: exact;
            }
            .toolbar { display: none !important; }
            .receipt {
                width: {{ $contentMm }}mm !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            .receipt,
            .receipt * {
                color: #000000 !important;
                background: transparent !important;
                box-shadow: none !important;
                text-shadow: none !important;
                opacity: 1 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .logo-wrap img {
                filter: grayscale(100%) contrast(220%) brightness(85%) !important;
            }
            .rule,
            .rule-thin,
            .items thead th,
            .grand td {
                border-color: #000000 !important;
            }
        }
    </style>
</head>
<body data-print-document="bill">
    @unless($pdf ?? false)
    <div class="toolbar">
        <button type="button" data-print-trigger>Print</button>
        @if($invoice)
            <a href="{{ route('restaurant.orders.invoice.pdf', $order) }}" download>Download PDF</a>
        @endif
        <p class="hint">Paper: {{ $paperMm }}mm · Preview only until Print is clicked · Set printer density/darkness to maximum · Prefer “Actual size” / 100% scale</p>
    </div>
    @endunless

    <div class="receipt" data-paper-mm="{{ $paperMm }}">
        <div class="center">
            @if($logoSrc)
                <div class="logo-wrap"><img src="{{ $logoSrc }}" alt=""></div>
            @endif
            <h1 class="shop-name">{{ $billName }}</h1>
            <div class="meta">
                @if($billAddress)<div>{{ $billAddress }}</div>@endif
                @if($billPhone)<div>Ph: {{ $billPhone }}</div>@endif
            </div>
        </div>

        <hr class="rule">

        <table class="meta-table">
            <tr>
                <td>Bill No</td>
                <td><strong>{{ $order->order_number }}</strong></td>
            </tr>
            @if($invoice)
                <tr>
                    <td>Invoice</td>
                    <td><strong>{{ $invoice->invoice_number }}</strong></td>
                </tr>
            @endif
            <tr>
                <td>Date</td>
                <td>{{ $billDate?->format('d/m/Y') ?? '—' }}</td>
            </tr>
            <tr>
                <td>Time</td>
                <td>{{ $billDate?->format('h:i A') ?? '—' }}</td>
            </tr>
            <tr>
                <td>Order</td>
                <td><strong>{{ $orderType }}</strong></td>
            </tr>
            @if($order->table_number)
                <tr>
                    <td>Table</td>
                    <td>{{ $order->table_number }}</td>
                </tr>
            @endif
            @if($order->customer_name)
                <tr>
                    <td>Customer</td>
                    <td>{{ $order->customer_name }}</td>
                </tr>
            @endif
            @if($order->customer_mobile)
                <tr>
                    <td>Mobile</td>
                    <td>{{ $order->customer_mobile }}</td>
                </tr>
            @endif
        </table>

        <hr class="rule">

        <table class="items">
            <thead>
                <tr>
                    <th class="col-item">Item</th>
                    <th class="col-qty">Qty</th>
                    <th class="col-rate">Rate</th>
                    <th class="col-amt">Amt</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->items as $item)
                    <tr>
                        <td class="item-name">{{ $item->item_name }}</td>
                        <td class="col-qty">{{ $item->quantity }}</td>
                        <td class="num">{{ $money($item->unit_price) }}</td>
                        <td class="num">{{ $money((float) $item->unit_price * (float) $item->quantity) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="center">No items found</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <hr class="rule">

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="num">{{ $money($order->subtotal) }}</td>
            </tr>
            <tr>
                <td>Discount</td>
                <td class="num">-{{ $money($order->discount) }}</td>
            </tr>
            <tr>
                <td>CGST (2.5%)</td>
                <td class="num">{{ $money($cgstPaise / 100) }}</td>
            </tr>
            <tr>
                <td>SGST (2.5%)</td>
                <td class="num">{{ $money($sgstPaise / 100) }}</td>
            </tr>
            <tr class="grand">
                <td>GRAND TOTAL</td>
                <td class="num">{{ $money($invoice?->total ?? $order->total) }}</td>
            </tr>
            <tr>
                <td>Payment</td>
                <td class="num"><strong>{{ $paymentMethodLabel }}</strong></td>
            </tr>
            <tr>
                <td>Status</td>
                <td class="num"><strong>{{ ucwords(str_replace('_', ' ', $order->payment_status ?? 'unpaid')) }}</strong></td>
            </tr>
            @if($payment)
                <tr>
                    <td>Amount Paid</td>
                    <td class="num">{{ $money($payment->amount) }}</td>
                </tr>
                @if($invoice?->payment_reference ?: $payment->payment_reference)
                    <tr>
                        <td>Pay Ref</td>
                        <td class="num">{{ $invoice->payment_reference ?? $payment->payment_reference }}</td>
                    </tr>
                @endif
            @endif
            @if($paymentMethod === 'cash' && $invoice?->cash_received)
                <tr>
                    <td>Cash Recd</td>
                    <td class="num">{{ $money($invoice->cash_received) }}</td>
                </tr>
                <tr>
                    <td>Change</td>
                    <td class="num">{{ $money($invoice->change_amount ?? 0) }}</td>
                </tr>
            @endif
            @if($paymentMethod === 'upi' && $invoice?->upi_reference)
                <tr>
                    <td>UPI UTR</td>
                    <td class="num">{{ $invoice->upi_reference }}</td>
                </tr>
            @endif
            @if($paymentMethod === 'card' && $invoice)
                <tr>
                    <td>Card</td>
                    <td class="num">**** {{ $invoice->card_last_four }}</td>
                </tr>
                @if($invoice->card_reference)
                    <tr>
                        <td>Term Ref</td>
                        <td class="num">{{ $invoice->card_reference }}</td>
                    </tr>
                @endif
            @endif
        </table>

        <hr class="rule">

        <div class="footer">
            <strong>THANK YOU</strong>
            <div>Please Visit Again</div>
            <div class="small">Computer Generated Bill</div>
        </div>
    </div>

    @unless($pdf ?? false)
        <script src="{{ asset('assets/pos-print.js') }}?v={{ filemtime(public_path('assets/pos-print.js')) }}" defer></script>
    @endunless
</body>
</html>
