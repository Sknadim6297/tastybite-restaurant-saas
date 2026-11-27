<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\KitchenWastageRecord;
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

class KitchenWastageController extends Controller
{
    public function __construct(
        private readonly KitchenDailyStockService $daily,
    ) {}

    public function create(): View
    {
        $owner = $this->owner();
        $kitchens = RestaurantKitchen::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->with('location')
            ->orderBy('name')
            ->get();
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

        return view('restaurant.kitchen-inventory.wastage.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => $kitchens,
            'itemsJson' => $items->map(static fn (InventoryItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'base_unit_id' => $item->base_unit_id,
                'base_unit' => $item->baseUnit?->abbreviation,
                'unit_ids' => collect([$item->base_unit_id, $item->purchase_unit_id, $item->consumption_unit_id])
                    ->filter()->unique()->values()->all(),
            ])->values()->all(),
            'unitsJson' => $units->map(static fn (InventoryUnit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'abbreviation' => $unit->abbreviation,
            ])->values()->all(),
            'balancesByKitchen' => $this->balancesByKitchen($owner, $kitchens),
            'reasons' => KitchenDailyStockService::WASTAGE_REASONS,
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
            'inventory_item_id' => [
                'required', 'integer',
                Rule::exists('inventory_items', 'id')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'unit_id' => [
                'required', 'integer',
                Rule::exists('inventory_units', 'id')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'reason' => ['required', Rule::in(KitchenDailyStockService::WASTAGE_REASONS)],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'batch_id' => ['nullable', 'integer'],
            'wasted_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $this->daily->recordWastage($owner, $data);
        $this->audit($owner, 'kitchen_wastage_recorded', 'kitchen_wastage_record', $record->id, [
            'wastage_number' => $record->wastage_number,
            'kitchen_id' => $record->kitchen_id,
            'reason' => $record->reason,
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.wastage.index')
            ->with('status', 'Wastage recorded ('.$record->wastage_number.').');
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'kitchen_id' => ['nullable', 'integer'],
            'reason' => ['nullable', Rule::in(KitchenDailyStockService::WASTAGE_REASONS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = KitchenWastageRecord::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->with(['kitchen', 'item.baseUnit', 'unit'])
            ->latest('business_date')
            ->latest('id');

        if (! empty($filters['kitchen_id'])) {
            $query->where('kitchen_id', (int) $filters['kitchen_id']);
        }
        if (! empty($filters['reason'])) {
            $query->where('reason', $filters['reason']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('business_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('business_date', '<=', $filters['to']);
        }
        if (! empty($filters['q'])) {
            $query->where('wastage_number', 'like', '%'.$filters['q'].'%');
        }

        return view('restaurant.kitchen-inventory.wastage.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'records' => $query->paginate(20)->withQueryString(),
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'reasons' => KitchenDailyStockService::WASTAGE_REASONS,
            'filters' => $filters,
        ]);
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