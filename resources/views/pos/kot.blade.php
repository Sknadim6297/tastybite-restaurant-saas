<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KOT {{ $kot->kot_number }}</title>
    @php
        $requestedPaper = (int) request()->query('paper', 0);
        $paperMm = in_array($requestedPaper, [58, 80], true)
            ? $requestedPaper
            : ($restaurant->receiptPaperMm() ?? 80);
        $isNarrow = $paperMm === 58;
        $contentMm = $isNarrow ? 54 : 74;
        $pageMarginMm = $isNarrow ? 1.5 : 2;
        $bodySize = $isNarrow ? '11.5px' : '12.5px';
        $shopSize = $isNarrow ? '15px' : '17px';
        $logoSrc = null;
        $logoPath = $restaurant->logo_path ?? null;
        $ownedPathPattern = '/\Arestaurant-branding\/'.preg_quote((string) $restaurant->getKey(), '/').'\/[A-Za-z0-9._-]+\z/';
        if (
            is_string($logoPath)
            && preg_match($ownedPathPattern, $logoPath)
            && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)
        ) {
            $logoSrc = $restaurant->logo_url;
        }
        $kitchenName = $kot->restaurant_name ?? $restaurant->name;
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
        .toolbar button {
            display: inline-block;
            border: 0;
            margin: 0 4px 6px;
            padding: 11px 22px;
            background: #ea580c;
            color: #ffffff;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-family: Arial, sans-serif;
            transition: background 0.16s ease;
        }
        .toolbar button:hover {
            background: #c2410c;
        }
        .toolbar .hint {
            margin: 0;
            color: #64748b;
            font: 12px/1.4 Arial, sans-serif;
            font-weight: 400;
        }
        .ticket {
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
        .eyebrow {
            margin: 3px 0 0;
            font-size: {{ $isNarrow ? '10.5px' : '11.5px' }};
            font-weight: 700;
            letter-spacing: 0.8px;
        }
        .rule {
            border: 0;
            border-top: 2px solid #000000;
            margin: 5px 0;
        }
        .meta-table,
        .items {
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
        .items .col-item { width: 78%; }
        .items .col-qty { width: 22%; text-align: right; }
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
        .note {
            margin: 0 0 4px;
            font-size: {{ $isNarrow ? '10.5px' : '11px' }};
            font-weight: 700;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .reprint {
            margin-top: 8px;
            font-size: {{ $isNarrow ? '10.5px' : '11.5px' }};
            font-weight: 900;
            text-align: center;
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
            .ticket {
                width: {{ $contentMm }}mm !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
            .ticket,
            .ticket * {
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
            .items thead th {
                border-color: #000000 !important;
            }
        }
    </style>
</head>
<body data-print-document="kot">
    <div class="toolbar">
        <button type="button" data-print-trigger>Print KOT</button>
        <p class="hint">Paper: {{ $paperMm }}mm · Preview only until Print is clicked · Set printer density/darkness to maximum · Prefer “Actual size” / 100% scale</p>
    </div>

    <main class="ticket" data-paper-mm="{{ $paperMm }}">
        <header class="center">
            @if($logoSrc)
                <div class="logo-wrap"><img src="{{ $logoSrc }}" alt=""></div>
            @endif
            <h1 class="shop-name">{{ $kitchenName }}</h1>
            <p class="eyebrow">{{ ($kot->kot_type ?? 'standard') === 'void' ? 'KITCHEN VOID NOTICE' : 'KITCHEN ORDER TICKET' }}</p>
        </header>

        <hr class="rule">

        <table class="meta-table">
            <tr>
                <td>KOT No</td>
                <td><strong>{{ $kot->kot_number }}</strong></td>
            </tr>
            <tr>
                <td>Order No</td>
                <td><strong>{{ $kot->order_number }}</strong></td>
            </tr>
            <tr>
                <td>Round</td>
                <td><strong>{{ (int) ($kot->kot_sequence ?? 1) }}{{ ($kot->kot_type ?? 'standard') === 'void' ? ' · VOID' : '' }}</strong></td>
            </tr>
            <tr>
                <td>Type</td>
                <td><strong>{{ str($kot->order_type)->replace('_', ' ')->title() }}</strong></td>
            </tr>
            @if($kot->table_number)
                <tr>
                    <td>Table</td>
                    <td><strong>{{ $kot->table_number }}</strong></td>
                </tr>
            @endif
            <tr>
                <td>Time</td>
                <td>{{ $kot->printed_at?->timezone(config('app.timezone'))->format('d/m/Y h:i A') }}</td>
            </tr>
        </table>

        <hr class="rule">

        <table class="items">
            <thead>
                <tr>
                    <th class="col-item">Item</th>
                    <th class="col-qty">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kot->items as $item)
                    <tr>
                        <td class="item-name">{{ $item['name'] ?? 'Item' }}</td>
                        <td class="num">{{ $item['quantity'] ?? 0 }}</td>
                    </tr>
                    @if(! empty($item['instructions']))
                        <tr>
                            <td colspan="2"><p class="note">Note: {{ $item['instructions'] }}</p></td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="2" class="center">No items</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if((int) $kot->reprint_count > 0)
            <p class="reprint">REPRINT {{ $kot->reprint_count }} · {{ $kot->last_printed_at?->timezone(config('app.timezone'))->format('d/m/Y h:i A') }}</p>
        @endif
    </main>

    <script src="{{ asset('assets/pos-print.js') }}?v={{ filemtime(public_path('assets/pos-print.js')) }}" defer></script>
</body>
</html>
