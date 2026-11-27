<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\KitchenStockAssignment;
use App\Models\RestaurantAuditLog;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\KitchenStockAssignmentService;
use App\Services\RestaurantAccessContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenStockAssignmentController extends Controller
{
    public function __construct(
        private readonly KitchenStockAssignmentService $assignments,
    ) {}

    public function create(): View
    {
        $owner = $this->owner();
        $mainStore = null;
        try {
            $mainStore = $this->assignments->resolveMainStoreLocation((int) $owner->restaurant_id);
        } catch (\Illuminate\Validation\ValidationException) {
            $mainStore = null;
        }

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

        return view('restaurant.kitchen-inventory.assignments.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->where('status', 'active')
                ->whereNull('archived_at')
                ->with('location')
                ->orderBy('name')
                ->get(),
            'items' => $items,
            'units' => $units,
            'itemsJson' => $items->map(static function (InventoryItem $item): array {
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
            })->values()->all(),
            'unitsJson' => $units->map(static function (InventoryUnit $unit): array {
                return [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'abbreviation' => $unit->abbreviation,
                    'dimension' => $unit->dimension,
                ];
            })->values()->all(),
            'mainStore' => $mainStore,
            'balances' => $this->sourceBalances($owner, $mainStore?->id),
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

        $assignment = $this->assignments->confirmAssignment($owner, $data);
        $this->audit($owner, 'kitchen_stock_assignment_confirmed', 'kitchen_stock_assignment', $assignment->id, [
            'assignment_number' => $assignment->assignment_number,
            'slip_number' => $assignment->slip_number,
            'kitchen_id' => $assignment->kitchen_id,
            'line_count' => $assignment->items->count(),
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.assignments.show', $assignment)
            ->with('status', 'Material issue confirmed. Stock moved from Main Store to kitchen.');
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['confirmed', 'reversed'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = KitchenStockAssignment::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->with(['kitchen', 'sourceLocation', 'destinationLocation'])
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
            $term = '%'.$filters['q'].'%';
            $query->where(function ($inner) use ($term): void {
                $inner->where('assignment_number', 'like', $term)
                    ->orWhere('slip_number', 'like', $term);
            });
        }

        return view('restaurant.kitchen-inventory.assignments.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'assignments' => $query->paginate(20)->withQueryString(),
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'filters' => $filters,
        ]);
    }

    public function show(int $assignment): View
    {
        $owner = $this->owner();
        $model = $this->assignmentInRestaurant($owner, $assignment)
            ->load(['items.item.baseUnit', 'items.unit', 'kitchen.location', 'sourceLocation', 'destinationLocation', 'histories']);

        return view('restaurant.kitchen-inventory.assignments.show', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'assignment' => $model,
            'reversalKey' => (string) Str::uuid(),
        ]);
    }

    public function slip(int $assignment): View
    {
        $owner = $this->owner();
        $model = $this->assignmentInRestaurant($owner, $assignment)
            ->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);

        return view('restaurant.kitchen-inventory.assignments.slip', [
            'restaurant' => $owner->restaurant,
            'assignment' => $model,
            'print' => true,
        ]);
    }

    public function pdf(int $assignment): Response
    {
        $owner = $this->owner();
        $model = $this->assignmentInRestaurant($owner, $assignment)
            ->load(['items.item.baseUnit', 'items.unit', 'kitchen', 'sourceLocation', 'destinationLocation']);

        return Pdf::loadView('restaurant.kitchen-inventory.assignments.slip-pdf', [
            'restaurant' => $owner->restaurant,
            'assignment' => $model,
        ])->download($model->slip_number.'.pdf');
    }

    public function reverse(Request $request, int $assignment): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $model = $this->assignmentInRestaurant($owner, $assignment);
        $data = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
        ]);

        $reversed = $this->assignments->reverseAssignment(
            $owner,
            $model,
            $data['reversal_reason'],
            $data['idempotency_key'],
        );
        $this->audit($owner, 'kitchen_stock_assignment_reversed', 'kitchen_stock_assignment', $reversed->id, [
            'assignment_number' => $reversed->assignment_number,
            'reason' => $data['reversal_reason'],
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.assignments.show', $reversed)
            ->with('status', 'Material issue reversed. Stock returned to Main Store.');
    }

    public function balances(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $kitchens = RestaurantKitchen::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->with('location')
            ->orderBy('name')
            ->get();

        $locationIds = $kitchens
            ->when(! empty($filters['kitchen_id']), fn ($c) => $c->where('id', (int) $filters['kitchen_id']))
            ->pluck('inventory_location_id')
            ->filter()
            ->values()
            ->all();

        $balances = collect();
        if ($locationIds !== []) {
            $query = DB::table('inventory_stock_balances as bal')
                ->join('inventory_items as items', 'items.id', '=', 'bal.inventory_item_id')
                ->join('inventory_locations as locs', 'locs.id', '=', 'bal.location_id')
                ->leftJoin('inventory_units as units', 'units.id', '=', 'items.base_unit_id')
                ->leftJoin('restaurant_kitchens as kitchens', 'kitchens.inventory_location_id', '=', 'locs.id')
                ->where('bal.restaurant_id', $owner->restaurant_id)
                ->whereIn('bal.location_id', $locationIds)
                ->where('bal.quantity', '!=', 0)
                ->select([
                    'bal.quantity',
                    'bal.average_unit_cost',
                    DB::raw('(bal.quantity * bal.average_unit_cost) as total_value'),
                    'items.name as item_name',
                    'items.item_code',
                    'units.abbreviation as unit_abbr',
                    'locs.name as location_name',
                    'kitchens.name as kitchen_name',
                    'kitchens.id as kitchen_id',
                ])
                ->orderBy('kitchens.name')
                ->orderBy('items.name');

            if (! empty($filters['q'])) {
                $term = '%'.$filters['q'].'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('items.name', 'like', $term)
                        ->orWhere('items.item_code', 'like', $term);
                });
            }

            $balances = $query->paginate(30)->withQueryString();
        }

        return view('restaurant.kitchen-inventory.balances.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => $kitchens,
            'balances' => $balances,
            'filters' => $filters,
        ]);
    }

    public function availableStock(Request $request): JsonResponse
    {
        $owner = $this->owner();
        $data = $request->validate([
            'inventory_item_id' => [
                'required', 'integer',
                Rule::exists('inventory_items', 'id')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'kitchen_id' => [
                'nullable', 'integer',
                Rule::exists('restaurant_kitchens', 'id')->where(fn ($q) => $q
                    ->where('restaurant_id', $owner->restaurant_id)
                    ->where('status', 'active')
                    ->whereNull('archived_at')),
            ],
        ]);

        $item = InventoryItem::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->with('baseUnit')
            ->findOrFail((int) $data['inventory_item_id']);

        if (! empty($data['kitchen_id'])) {
            $kitchen = RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->with('location')
                ->findOrFail((int) $data['kitchen_id']);
            abort_unless($kitchen->inventory_location_id && $kitchen->location, 422, 'Kitchen has no inventory location.');
            $location = $kitchen->location;
        } else {
            $location = $this->assignments->resolveMainStoreLocation((int) $owner->restaurant_id);
        }

        $available = $this->assignments->availableBaseQuantity($item, $location);

        return response()->json([
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'location_name' => $location->name,
            'available_base_quantity' => $available,
            'base_unit' => $item->baseUnit?->abbreviation,
            'base_unit_id' => $item->base_unit_id,
        ]);
    }

    private function sourceBalances(User $owner, ?int $locationId): array
    {
        if (! $locationId) {
            return [];
        }

        return DB::table('inventory_stock_balances')
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('location_id', $locationId)
            ->pluck('quantity', 'inventory_item_id')
            ->map(fn ($qty) => (string) $qty)
            ->all();
    }

    private function assignmentInRestaurant(User $owner, int $assignmentId): KitchenStockAssignment
    {
        return KitchenStockAssignment::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->findOrFail($assignmentId);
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
