<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantPosKot;
use App\Models\RestaurantPosKotItem;
use App\Models\User;
use App\Services\KitchenTicketService;
use App\Services\RestaurantAccessContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function __construct(
        private readonly KitchenTicketService $kitchen,
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request);
        $tickets = $this->ticketQuery($owner, $filters)
            ->with(['order', 'kotItems'])
            ->orderByRaw("CASE kitchen_status
                WHEN 'pending' THEN 1
                WHEN 'accepted' THEN 2
                WHEN 'preparing' THEN 3
                WHEN 'ready' THEN 4
                WHEN 'served' THEN 5
                WHEN 'dispatched' THEN 5
                ELSE 6 END")
            ->orderByRaw("CASE kot_type WHEN 'void' THEN 0 ELSE 1 END")
            ->orderBy('printed_at')
            ->paginate(24)
            ->withQueryString();

        $roundTotals = $this->roundTotals($owner, $tickets->getCollection()->pluck('pos_order_id')->all());

        return view('restaurant.kitchen.index', [
            'owner' => $owner,
            'restaurant' => $owner->restaurant,
            'tickets' => $tickets,
            'counts' => $this->counts($owner),
            'filters' => $filters,
            'feedUrl' => route('restaurant.kitchen.feed', $filters),
            'adminMode' => app(RestaurantAccessContext::class)->isSuperAdminAccess(),
            'kitchen' => $this->kitchen,
            'roundTotals' => $roundTotals,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request);
        $tickets = $this->ticketQuery($owner, $filters)
            ->with(['order', 'kotItems'])
            ->orderByRaw("CASE kot_type WHEN 'void' THEN 0 ELSE 1 END")
            ->orderBy('printed_at')
            ->limit(100)
            ->get();
        $roundTotals = $this->roundTotals($owner, $tickets->pluck('pos_order_id')->all());

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'counts' => $this->counts($owner),
            'tickets' => $tickets->map(fn (RestaurantPosKot $kot): array => $this->ticketPayload($kot, $roundTotals))->values(),
        ]);
    }

    public function updateStatus(Request $request, int $kot): RedirectResponse|JsonResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'preparing', 'ready', 'served', 'dispatched', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $ticket = RestaurantPosKot::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->findOrFail($kot);
        $updated = $this->kitchen->transition($owner, $ticket, $data['status'], $data['reason'] ?? null);
        $roundTotals = $this->roundTotals($owner, [$updated->pos_order_id]);

        if ($request->expectsJson()) {
            return response()->json([
                'ticket' => $this->ticketPayload($updated->load(['order', 'kotItems']), $roundTotals),
                'counts' => $this->counts($owner),
            ]);
        }

        return back()->with('status', 'Kitchen ticket updated.');
    }

    public function cancelItem(Request $request, int $kotItem): RedirectResponse|JsonResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $item = RestaurantPosKotItem::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('line_status', '!=', 'void_notice')
            ->findOrFail($kotItem);
        $voidKot = $this->kitchen->cancelItem($owner, $item, (int) $data['quantity'], $data['reason']);
        $roundTotals = $this->roundTotals($owner, [$voidKot->pos_order_id]);

        if ($request->expectsJson()) {
            return response()->json([
                'void_ticket' => $this->ticketPayload($voidKot->load(['order', 'kotItems']), $roundTotals),
                'counts' => $this->counts($owner),
            ]);
        }

        return back()->with('status', 'Cancellation sent to kitchen as a void ticket.');
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in(array_merge(KitchenTicketService::STATUSES, ['active', 'completed']))],
            'order_type' => ['nullable', Rule::in(['dine_in', 'takeaway', 'delivery'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function ticketQuery(User $owner, array $filters)
    {
        $status = $filters['status'] ?? 'active';

        return RestaurantPosKot::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->when($status === 'active' || $status === '', function ($query): void {
                $query->whereIn('kitchen_status', ['pending', 'accepted', 'preparing', 'ready']);
            })
            ->when($status === 'completed', function ($query): void {
                $query->whereIn('kitchen_status', ['served', 'dispatched']);
            })
            ->when($status !== '' && $status !== 'active' && $status !== 'completed', function ($query) use ($status): void {
                $query->where('kitchen_status', $status);
            })
            ->when($filters['order_type'] ?? null, fn ($query, string $type) => $query->where('order_type', $type))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('kot_number', 'like', $like)
                        ->orWhere('order_number', 'like', $like)
                        ->orWhere('table_number', 'like', $like);
                });
            });
    }

    private function counts(User $owner): array
    {
        $base = RestaurantPosKot::query()->where('restaurant_id', $owner->restaurant_id);
        $count = fn (string $status): int => (clone $base)->where('kitchen_status', $status)->count();

        return [
            'pending' => $count('pending'),
            'accepted' => $count('accepted'),
            'preparing' => $count('preparing'),
            'ready' => $count('ready'),
            'served' => $count('served'),
            'dispatched' => $count('dispatched'),
            'cancelled' => $count('cancelled'),
            'completed' => (clone $base)->whereIn('kitchen_status', ['served', 'dispatched'])->count(),
        ];
    }

    /**
     * @param  array<int, int|string>  $orderIds
     * @return array<int, int>
     */
    private function roundTotals(User $owner, array $orderIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
        if ($ids === []) {
            return [];
        }

        return RestaurantPosKot::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->whereIn('pos_order_id', $ids)
            ->where('kot_type', 'standard')
            ->selectRaw('pos_order_id, COUNT(*) as total')
            ->groupBy('pos_order_id')
            ->pluck('total', 'pos_order_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<int, int>  $roundTotals
     */
    private function ticketPayload(RestaurantPosKot $kot, array $roundTotals = []): array
    {
        $order = $kot->order;
        $orderType = $kot->order_type ?: ($order?->order_type ?: 'dine_in');
        $printedAt = $kot->printed_at instanceof CarbonImmutable
            ? $kot->printed_at
            : CarbonImmutable::parse((string) $kot->printed_at);
        $next = $order ? $this->kitchen->nextPrimaryStatus($kot, $order) : null;
        $isVoid = ($kot->kot_type ?? 'standard') === 'void';
        $lines = $kot->relationLoaded('kotItems') && $kot->kotItems->isNotEmpty()
            ? $kot->kotItems->map(fn (RestaurantPosKotItem $item): array => [
                'id' => $item->id,
                'name' => $item->item_name,
                'quantity' => (int) $item->quantity,
                'cancelled_quantity' => (int) $item->cancelled_quantity,
                'active_quantity' => $item->activeQuantity(),
                'instructions' => $item->special_instructions,
                'line_status' => $item->line_status,
                'is_void' => $item->line_status === 'void_notice' || $isVoid,
                'can_cancel' => ! $isVoid
                    && $item->line_status !== 'void_notice'
                    && $item->activeQuantity() > 0
                    && $kot->kitchen_status !== 'cancelled'
                    && $order?->status !== 'cancelled',
                'cancel_url' => route('restaurant.kitchen.items.cancel', $item),
            ])->values()->all()
            : collect($kot->items ?? [])->map(fn (array $item): array => [
                'id' => null,
                'name' => $item['name'] ?? 'Item',
                'quantity' => (int) ($item['quantity'] ?? 0),
                'cancelled_quantity' => 0,
                'active_quantity' => (int) ($item['quantity'] ?? 0),
                'instructions' => $item['instructions'] ?? null,
                'line_status' => ! empty($item['is_void']) ? 'void_notice' : 'active',
                'is_void' => ! empty($item['is_void']),
                'can_cancel' => false,
                'cancel_url' => null,
            ])->values()->all();

        return [
            'id' => $kot->id,
            'kot_number' => $kot->kot_number,
            'kot_sequence' => (int) ($kot->kot_sequence ?? 1),
            'kot_type' => $kot->kot_type ?? 'standard',
            'is_additional' => ! $isVoid && (int) ($kot->kot_sequence ?? 1) > 1,
            'is_void' => $isVoid,
            'rounds_total' => (int) ($roundTotals[$kot->pos_order_id] ?? ((int) ($kot->kot_sequence ?? 1))),
            'order_number' => $kot->order_number,
            'order_id' => $kot->pos_order_id,
            'order_status' => $order?->status,
            'payment_status' => $order?->payment_status,
            'order_type' => $orderType,
            'table_number' => $kot->table_number,
            'kitchen_status' => $kot->kitchen_status,
            'items' => $lines,
            'printed_at' => $printedAt->timezone(config('app.timezone'))->toIso8601String(),
            'printed_at_label' => $printedAt->timezone(config('app.timezone'))->format('H:i'),
            'elapsed_seconds' => max(0, now()->getTimestamp() - $printedAt->getTimestamp()),
            'next_status' => $next,
            'next_label' => $next ? $this->kitchen->nextActionLabel(
                $kot->kitchen_status,
                $orderType,
            ) : null,
            'can_cancel' => $order && ! $isVoid && in_array('cancelled', $this->kitchen->allowedTransitions($kot, $order), true),
            'update_url' => route('restaurant.kitchen.status', $kot),
            'print_url' => route('restaurant.orders.kot.show', ['order' => $kot->pos_order_id, 'kot' => $kot->id]),
        ];
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
