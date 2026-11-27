<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\KitchenStockReturn;
use App\Models\RestaurantAuditLog;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\KitchenDailyStockService;
use App\Services\RestaurantAccessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenStockReturnController extends Controller
{
    public function __construct(
        private readonly KitchenDailyStockService $daily,
    ) {}

    public function create(): View
    {
        $owner = $this->owner();
        $kitchens = $this->activeKitchens($owner);
        [$items, $units, $itemsJson, $unitsJson] = $this->catalog($owner);

        return view('restaurant.kitchen-inventory.returns.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => $kitchens,
            'items' => $items,
            'units' => $units,
            'itemsJson' => $itemsJson,
            'unitsJson' => $unitsJson,
            'balancesByKitchen' => $this->balancesByKitchen($owner, $kitchens),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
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
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => [
                'required', 'integer',
                Rule::exists('inventory_items', 'id')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'items.*.unit_id' => [
                'required', 'integer',
                Rule::exists('inventory_units', 'id')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $return = $this->daily->confirmReturn($owner, $data);
        $this->audit($owner, 'kitchen_stock_return_confirmed', 'kitchen_stock_return', $return->id, [
            'return_number' => $return->return_number,
            'kitchen_id' => $return->kitchen_id,
            'line_count' => $return->items->count(),
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.returns.show', $return)
            ->with('status', 'Kitchen stock return confirmed.');
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = KitchenStockReturn::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'confirmed')
            ->with(['kitchen', 'sourceLocation', 'destinationLocation'])
            ->latest('business_date')
            ->latest('id');

        if (! empty($filters['kitchen_id'])) {
            $query->where('kitchen_id', (int) $filters['kitchen_id']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('business_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('business_date', '<=', $filters['to']);
        }
        if (! empty($filters['q'])) {
            $query->where('return_number', 'like', '%'.$filters['q'].'%');
        }

        return view('restaurant.kitchen-inventory.returns.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'returns' => $query->paginate(20)->withQueryString(),
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'filters' => $filters,
        ]);
    }

    public function show(int $stockReturn): View
    {
        $owner = $this->owner();
        $model = $this->returnInRestaurant($owner, $stockReturn)
            ->load(['items.item.baseUnit', 'items.unit', 'kitchen.location', 'sourceLocation', 'destinationLocation', 'histories']);

        return view('restaurant.kitchen-inventory.returns.show', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'return' => $model,
        ]);
    }

    private function activeKitchens(User $owner)
    {
        return RestaurantKitchen::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->with('location')
            ->orderBy('name')
            ->get();
    }

    private function catalog(User $owner): array
    {
        $items = InventoryItem::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->with(['baseUnit', 'purchaseUnit', 'consumptionUnit'])
            ->orderBy('name')
            ->get();
        $units = InventoryUnit::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $itemsJson = $items->map(static function (InventoryItem $item): array {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'base_unit_id' => $item->base_unit_id,
                'base_unit' => $item->baseUnit?->abbreviation,
                'unit_ids' => collect([
                    $item->base_unit_id,
                    $item->purchase_unit_id,
                    $item->consumption_unit_id,
                ])->filter()->unique()->values()->all(),
            ];
        })->values()->all();

        $unitsJson = $units->map(static function (InventoryUnit $unit): array {
            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
                'dimension' => $unit->dimension,
            ];
        })->values()->all();

        return [$items, $units, $itemsJson, $unitsJson];
    }

    private function balancesByKitchen(User $owner, $kitchens): array
    {
        $out = [];
        foreach ($kitchens as $kitchen) {
            if (! $kitchen->inventory_location_id) {
                $out[$kitchen->id] = [];

                continue;
            }
            $out[$kitchen->id] = DB::table('inventory_stock_balances')
                ->where('restaurant_id', $owner->restaurant_id)
                ->where('location_id', $kitchen->inventory_location_id)
                ->pluck('quantity', 'inventory_item_id')
                ->map(fn ($qty) => (string) $qty)
                ->all();
        }

        return $out;
    }

    private function returnInRestaurant(User $owner, int $returnId): KitchenStockReturn
    {
        return KitchenStockReturn::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->findOrFail($returnId);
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