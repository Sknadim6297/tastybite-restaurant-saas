<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\KitchenDailyClosing;
use App\Models\RestaurantAuditLog;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\KitchenDailyStockService;
use App\Services\RestaurantAccessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenDailyClosingController extends Controller
{
    public function __construct(
        private readonly KitchenDailyStockService $daily,
    ) {}

    public function create(Request $request): View
    {
        $owner = $this->owner();
        $kitchens = RestaurantKitchen::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->with('location')
            ->orderBy('name')
            ->get();

        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'business_date' => ['nullable', 'date'],
        ]);

        $businessDate = $filters['business_date'] ?? now()->toDateString();
        $sheet = [];
        $kitchen = null;

        if (! empty($filters['kitchen_id'])) {
            $kitchen = $kitchens->firstWhere('id', (int) $filters['kitchen_id'])
                ?? RestaurantKitchen::query()
                    ->where('restaurant_id', $owner->restaurant_id)
                    ->where('status', 'active')
                    ->whereNull('archived_at')
                    ->findOrFail((int) $filters['kitchen_id']);
            $sheet = $this->daily->buildClosingSheet($owner, $kitchen, $businessDate);
        }

        return view('restaurant.kitchen-inventory.closings.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => $kitchens,
            'kitchen' => $kitchen,
            'businessDate' => $businessDate,
            'sheet' => $sheet,
            'filters' => $filters + ['business_date' => $businessDate],
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function storeDraft(Request $request): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $data = $request->validate([
            'kitchen_id' => [
                'required', 'integer',
                Rule::exists('restaurant_kitchens', 'id')->where(fn ($q) => $q
                    ->where('restaurant_id', $owner->restaurant_id)
                    ->where('status', 'active')
                    ->whereNull('archived_at')),
            ],
            'business_date' => ['required', 'date'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.inventory_item_id' => ['required', 'integer'],
            'items.*.actual_closing_quantity' => ['nullable', 'numeric', 'decimal:0,6'],
            'items.*.variance_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $closing = $this->daily->saveDraftClosing($owner, $data);
        $this->audit($owner, 'kitchen_daily_closing_drafted', 'kitchen_daily_closing', $closing->id, [
            'closing_number' => $closing->closing_number,
            'kitchen_id' => $closing->kitchen_id,
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.closings.show', $closing)
            ->with('status', 'Daily closing draft saved.');
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['draft', 'confirmed', 'reopened'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = KitchenDailyClosing::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->with(['kitchen'])
            ->latest('business_date')
            ->latest('id');

        if (! empty($filters['kitchen_id'])) {
            $query->where('kitchen_id', (int) $filters['kitchen_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('business_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('business_date', '<=', $filters['to']);
        }
        if (! empty($filters['q'])) {
            $query->where('closing_number', 'like', '%'.$filters['q'].'%');
        }

        return view('restaurant.kitchen-inventory.closings.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'closings' => $query->paginate(20)->withQueryString(),
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'filters' => $filters,
        ]);
    }

    public function show(int $closing): View
    {
        $owner = $this->owner();
        $model = $this->closingInRestaurant($owner, $closing)
            ->load(['items.item.baseUnit', 'kitchen.location', 'histories']);

        return view('restaurant.kitchen-inventory.closings.show', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'closing' => $model,
            'reopenKey' => (string) Str::uuid(),
        ]);
    }

    public function confirm(Request $request, int $closing): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $model = $this->closingInRestaurant($owner, $closing);
        $payload = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.variance_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $confirmed = $this->daily->confirmClosing($owner, $model, $payload);
        $this->audit($owner, 'kitchen_daily_closing_confirmed', 'kitchen_daily_closing', $confirmed->id, [
            'closing_number' => $confirmed->closing_number,
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.closings.show', $confirmed)
            ->with('status', 'Daily closing confirmed.');
    }

    public function reopen(Request $request, int $closing): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $model = $this->closingInRestaurant($owner, $closing);
        $data = $request->validate([
            'reopen_reason' => ['required', 'string', 'max:2000'],
        ]);

        $reopened = $this->daily->reopenClosing($owner, $model, $data['reopen_reason']);
        $this->audit($owner, 'kitchen_daily_closing_reopened', 'kitchen_daily_closing', $reopened->id, [
            'closing_number' => $reopened->closing_number,
            'reason' => $data['reopen_reason'],
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.closings.show', $reopened)
            ->with('status', 'Daily closing reopened.');
    }

    private function closingInRestaurant(User $owner, int $closingId): KitchenDailyClosing
    {
        return KitchenDailyClosing::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->findOrFail($closingId);
    }

    private function audit(User $owner, string $action, string $targetType, int $targetId, array $details): void
    {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        $superAdmin = $admin instanceof SuperAdmin ? $admin : null;

        RestaurantAuditLog::create([
            'actor_id' => $superAdmin?->id,
            'actor_type' => $superAdmin ? 'super_admin' : 'restaurant_owner',
            'restaurant_id' => (int) $owner->restaurant_id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $superAdmin ? $details + ['admin_id' => $superAdmin->id] : $details + ['owner_id' => $owner->id],
        ]);
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}