<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\RestaurantAuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPurchaseOrder;
use App\Services\DirectPurchaseService;
use App\Services\InventoryFixedUnitService;
use App\Services\MainStoreLocationService;
use App\Services\RestaurantAccessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DirectPurchaseController extends Controller
{
    public function __construct(
        private readonly DirectPurchaseService $purchases,
        private readonly MainStoreLocationService $mainStore,
        private readonly InventoryFixedUnitService $fixedUnits,
    ) {}

    public function create(): View
    {
        $owner = $this->owner();
        $this->mainStore->ensureMainStore((int) $owner->restaurant_id);
        $this->fixedUnits->ensureFixedUnits((int) $owner->restaurant_id);

        $items = InventoryItem::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('status', 'active')
            ->with(['baseUnit'])
            ->orderBy('name')
            ->get();

        return view('restaurant.vendors.direct-purchase.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'vendors' => Vendor::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'vendor_code']),
            'items' => $items,
            'itemsJson' => $items->map(static function (InventoryItem $item): array {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'base_unit_id' => $item->base_unit_id,
                    'base_unit' => $item->baseUnit?->abbreviation,
                    'tax_rate' => (string) $item->tax_rate,
                    'track_batches' => (bool) $item->track_batches,
                    'track_expiry' => (bool) $item->track_expiry,
                ];
            })->values()->all(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $data = $request->validate([
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'purchase_date' => ['required', 'date'],
            'vendor_invoice_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.inventory_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0', 'decimal:0,2'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'gte:0', 'decimal:0,2'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'gte:0', 'lte:100', 'decimal:0,2'],
            'items.*.batch_number' => ['nullable', 'string', 'max:80'],
            'items.*.manufactured_at' => ['nullable', 'date'],
            'items.*.expires_at' => ['nullable', 'date'],
        ]);

        $result = $this->purchases->purchaseAndReceive($owner, $data);
        RestaurantAuditLog::query()->create([
            'restaurant_id' => $owner->restaurant_id,
            'actor_type' => 'restaurant_owner',
            'actor_id' => null,
            'action' => 'direct_purchase_received',
            'target_type' => 'vendor_goods_receipt',
            'target_id' => $result['receipt']->id,
            'details' => [
                'po_number' => $result['order']->po_number,
                'grn_number' => $result['receipt']->grn_number,
                'vendor_id' => $result['order']->vendor_id,
                'owner_id' => $owner->id,
            ],
        ]);

        return redirect()
            ->route('restaurant.vendors.goods-received.show', $result['receipt'])
            ->with('status', 'Purchase received. Main Store stock updated automatically.');
    }

    public function history(Request $request): View
    {
        $owner = $this->owner();
        $orders = VendorPurchaseOrder::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->where('is_direct_purchase', true)
            ->with('vendor')
            ->latest('order_date')
            ->latest('id')
            ->paginate(20);

        return view('restaurant.vendors.direct-purchase.history', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'orders' => $orders,
        ]);
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
