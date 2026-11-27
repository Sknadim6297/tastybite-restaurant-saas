@extends('layouts.restaurant-admin')

@section('title', 'Kitchen Display')
@section('section', 'Kitchen / KOT')

@section('content')
    <div class="page-heading orders-page-heading">
        <div>
            <span class="eyebrow">KITCHEN / KOT</span>
            <h1>Kitchen Display</h1>
            <p>Live kitchen tickets for unpaid and paid orders. Additional rounds and void notices appear as separate tickets.</p>
        </div>
        <div class="orders-heading-actions">
            <span class="kitchen-live-pill" data-kitchen-live>Live · refreshing</span>
            <a class="button button-secondary" href="{{ route('pos.index') }}">Open POS</a>
        </div>
    </div>

    @if (session('status'))
        <div class="notice-card" role="status">{{ session('status') }}</div>
    @endif

    <section class="order-kpi-grid kitchen-kpi-grid" aria-label="Kitchen ticket counts" data-kitchen-counts>
        @foreach([
            ['Pending', $counts['pending'], 'pending', 'bi-hourglass-split'],
            ['Accepted', $counts['accepted'], 'accepted', 'bi-hand-thumbs-up'],
            ['Preparing', $counts['preparing'], 'preparing', 'bi-fire'],
            ['Ready', $counts['ready'], 'ready', 'bi-bell'],
            ['Served / Done', $counts['completed'], 'completed', 'bi-check2-circle'],
            ['Cancelled', $counts['cancelled'], 'cancelled', 'bi-x-circle'],
        ] as [$label, $value, $status, $icon])
            <a class="order-kpi-card kitchen-kpi-card @if(($filters['status'] ?? 'active') === $status) is-active @endif" href="{{ route('restaurant.kitchen.index', array_filter(['status' => $status, 'order_type' => $filters['order_type'] ?? null, 'q' => $filters['q'] ?? null])) }}">
                <span class="order-kpi-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                <span class="order-kpi-label">{{ $label }}</span>
                <strong data-count="{{ $status }}">{{ $value }}</strong>
            </a>
        @endforeach
    </section>

    <form class="panel-card kitchen-filter-bar" method="GET" action="{{ route('restaurant.kitchen.index') }}" data-kitchen-filters>
        <div class="form-field">
            <label for="kitchen-status">Status</label>
            <select id="kitchen-status" name="status" data-auto-submit>
                <option value="active" @selected(($filters['status'] ?? 'active') === 'active')>Active tickets</option>
                <option value="completed" @selected(($filters['status'] ?? null) === 'completed')>Served / Dispatched</option>
                @foreach(['pending', 'accepted', 'preparing', 'ready', 'served', 'dispatched', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field">
            <label for="kitchen-type">Order type</label>
            <select id="kitchen-type" name="order_type" data-auto-submit>
                <option value="">All types</option>
                <option value="dine_in" @selected(($filters['order_type'] ?? null) === 'dine_in')>Dine-in</option>
                <option value="takeaway" @selected(($filters['order_type'] ?? null) === 'takeaway')>Takeaway</option>
                <option value="delivery" @selected(($filters['order_type'] ?? null) === 'delivery')>Delivery</option>
            </select>
        </div>
        <div class="form-field kitchen-search-field">
            <label for="kitchen-q">Search</label>
            <input id="kitchen-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="KOT, order or table" data-debounce>
        </div>
        <div class="form-field kitchen-filter-actions">
            <label>&nbsp;</label>
            <button class="button button-secondary" type="submit">Filter</button>
        </div>
    </form>

    <div
        class="kitchen-board"
        id="kitchen-board"
        data-kitchen-board
        data-feed-url="{{ $feedUrl }}"
        data-csrf="{{ csrf_token() }}"
        data-admin-mode="{{ $adminMode ? '1' : '0' }}"
    >
        @forelse ($tickets as $ticket)
            @php
                $order = $ticket->order;
                $orderType = $ticket->order_type ?: ($order?->order_type ?: 'dine_in');
                $next = $order ? $kitchen->nextPrimaryStatus($ticket, $order) : null;
                $isVoid = ($ticket->kot_type ?? 'standard') === 'void';
                $canCancel = $order && ! $isVoid && in_array('cancelled', $kitchen->allowedTransitions($ticket, $order), true);
                $elapsed = max(0, now()->getTimestamp() - $ticket->printed_at->getTimestamp());
                $roundsTotal = (int) ($roundTotals[$ticket->pos_order_id] ?? (int) ($ticket->kot_sequence ?? 1));
                $lines = $ticket->relationLoaded('kotItems') && $ticket->kotItems->isNotEmpty()
                    ? $ticket->kotItems
                    : collect($ticket->items ?? []);
            @endphp
            <article class="kitchen-ticket kitchen-status-{{ $ticket->kitchen_status }} @if($isVoid) is-void @elseif((int) ($ticket->kot_sequence ?? 1) > 1) is-additional @endif" data-kitchen-ticket="{{ $ticket->id }}" data-status="{{ $ticket->kitchen_status }}" data-printed-at="{{ $ticket->printed_at->toIso8601String() }}">
                <header class="kitchen-ticket-header">
                    <div>
                        <strong class="kitchen-ticket-number">{{ $ticket->kot_number }}</strong>
                        <span class="kitchen-ticket-order">{{ $ticket->order_number }}</span>
                    </div>
                    <span class="order-status-badge order-status-{{ $ticket->kitchen_status === 'accepted' ? 'confirmed' : $ticket->kitchen_status }}">{{ str($ticket->kitchen_status)->title() }}</span>
                </header>
                <div class="kitchen-ticket-meta">
                    <span>{{ str($orderType)->replace('_', ' ')->title() }}</span>
                    @if ($ticket->table_number)
                        <span>Table {{ $ticket->table_number }}</span>
                    @endif
                    <span>Round {{ (int) ($ticket->kot_sequence ?? 1) }}@if(! $isVoid)/{{ $roundsTotal }}@endif</span>
                    @if ($isVoid)
                        <span class="kitchen-void-pill">Void notice</span>
                    @elseif ((int) ($ticket->kot_sequence ?? 1) > 1)
                        <span class="kitchen-add-pill">Additional</span>
                    @endif
                    <span>{{ $ticket->printed_at->timezone(config('app.timezone'))->format('H:i') }}</span>
                    <span class="kitchen-elapsed" data-elapsed>{{ intdiv($elapsed, 60) }}m {{ $elapsed % 60 }}s</span>
                    <span class="kitchen-pay-pill">{{ str($order?->payment_status ?: 'unpaid')->replace('_', ' ')->title() }}</span>
                </div>
                <ul class="kitchen-item-list">
                    @foreach ($lines as $item)
                        @php
                            $isModel = $item instanceof \App\Models\RestaurantPosKotItem;
                            $name = $isModel ? $item->item_name : ($item['name'] ?? 'Item');
                            $qty = $isModel ? (int) $item->quantity : (int) ($item['quantity'] ?? 0);
                            $cancelled = $isModel ? (int) $item->cancelled_quantity : 0;
                            $active = $isModel ? $item->activeQuantity() : $qty;
                            $instructions = $isModel ? $item->special_instructions : ($item['instructions'] ?? null);
                            $lineVoid = $isModel ? $item->line_status === 'void_notice' : ! empty($item['is_void']);
                            $canCancelLine = $isModel
                                && ! $isVoid
                                && $item->line_status !== 'void_notice'
                                && $active > 0
                                && $ticket->kitchen_status !== 'cancelled'
                                && $order?->status !== 'cancelled'
                                && ! $adminMode;
                        @endphp
                        <li class="@if($lineVoid) is-void-line @elseif($cancelled > 0) is-partial-cancel @endif">
                            <strong>{{ $lineVoid ? $qty : $active }}×</strong>
                            <span>
                                {{ $name }}
                                @if ($cancelled > 0 && ! $lineVoid)
                                    <small class="kitchen-cancelled-note">{{ $cancelled }} cancelled</small>
                                @endif
                            </span>
                            @if ($instructions)
                                <em>{{ $instructions }}</em>
                            @endif
                            @if ($canCancelLine)
                                <form method="POST" action="{{ route('restaurant.kitchen.items.cancel', $item) }}" data-kitchen-cancel-item>
                                    @csrf
                                    <input type="hidden" name="quantity" value="{{ $active }}">
                                    <input type="hidden" name="reason" value="">
                                    <button class="button button-secondary kitchen-cancel-item-btn" type="submit">Cancel qty</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @unless ($adminMode)
                    <footer class="kitchen-ticket-actions">
                        @if ($next)
                            <form method="POST" action="{{ route('restaurant.kitchen.status', $ticket) }}" data-kitchen-action>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="button button-primary" type="submit">{{ $kitchen->nextActionLabel($ticket->kitchen_status, $orderType) }}</button>
                            </form>
                        @endif
                        @if ($canCancel)
                            <form method="POST" action="{{ route('restaurant.kitchen.status', $ticket) }}" data-kitchen-action data-confirm="Cancel this kitchen ticket?">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <input type="hidden" name="reason" value="Cancelled from kitchen display">
                                <button class="button button-secondary" type="submit">Cancel ticket</button>
                            </form>
                        @endif
                        <a class="button button-secondary" href="{{ route('restaurant.orders.kot.show', ['order' => $ticket->pos_order_id, 'kot' => $ticket->id]) }}" target="_blank" rel="noopener">Print</a>
                    </footer>
                @endunless
            </article>
        @empty
            <div class="empty-state kitchen-empty" data-kitchen-empty>
                <h3>No kitchen tickets</h3>
                <p>Print a KOT from POS to send tickets here. Unpaid drafts appear immediately.</p>
            </div>
        @endforelse
    </div>

    @if ($tickets->hasPages())
        <div class="pagination-wrap">{{ $tickets->links() }}</div>
    @endif
@endsection
