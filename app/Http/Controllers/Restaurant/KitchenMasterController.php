<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantAuditLog;
use App\Models\RestaurantKitchen;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\KitchenMasterService;
use App\Services\RestaurantAccessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenMasterController extends Controller
{
    public function __construct(
        private readonly KitchenMasterService $kitchens,
    ) {}

    public function index(): View
    {
        $owner = $this->owner();

        return view('restaurant.kitchen-inventory.kitchens.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchens' => RestaurantKitchen::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->with('location')
                ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'inactive' THEN 1 ELSE 2 END")
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        $owner = $this->owner();

        return view('restaurant.kitchen-inventory.kitchens.form', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchen' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('restaurant_kitchens', 'name')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'code' => [
                'required', 'string', 'max:24', 'alpha_dash',
                Rule::unique('restaurant_kitchens', 'code')->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id)),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $kitchen = $this->kitchens->create($owner, $data);
        $this->audit($owner, 'kitchen_master_created', 'restaurant_kitchen', $kitchen->id, [
            'code' => $kitchen->code,
            'inventory_location_id' => $kitchen->inventory_location_id,
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.kitchens.index')
            ->with('status', 'Kitchen created and linked to a dedicated inventory location.');
    }

    public function edit(int $kitchen): View
    {
        $owner = $this->owner();
        $model = $this->kitchenInRestaurant($owner, $kitchen);

        return view('restaurant.kitchen-inventory.kitchens.form', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchen' => $model->load('location'),
        ]);
    }

    public function update(Request $request, int $kitchen): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $model = $this->kitchenInRestaurant($owner, $kitchen);
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:120',
                Rule::unique('restaurant_kitchens', 'name')
                    ->where(fn ($q) => $q->where('restaurant_id', $owner->restaurant_id))
                    ->ignore($model->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ]);

        $updated = $this->kitchens->update($owner, $model, $data);
        $this->audit($owner, 'kitchen_master_updated', 'restaurant_kitchen', $updated->id, [
            'status' => $updated->status,
        ]);

        return redirect()
            ->route('restaurant.kitchen-inventory.kitchens.index')
            ->with('status', 'Kitchen master updated.');
    }

    public function destroy(int $kitchen): RedirectResponse
    {
        abort_unless(! app(RestaurantAccessContext::class)->isSuperAdminAccess(), 403);
        $owner = $this->owner();
        $model = $this->kitchenInRestaurant($owner, $kitchen);
        $this->kitchens->archive($owner, $model);
        $this->audit($owner, 'kitchen_master_archived', 'restaurant_kitchen', $model->id, [
            'code' => $model->code,
        ]);

        return back()->with('status', 'Kitchen archived.');
    }

    private function kitchenInRestaurant(User $owner, int $kitchenId): RestaurantKitchen
    {
        return RestaurantKitchen::query()
            ->where('restaurant_id', $owner->restaurant_id)
            ->findOrFail($kitchenId);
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
