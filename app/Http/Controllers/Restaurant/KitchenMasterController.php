<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DefaultKitchenService;
use App\Services\MainStoreLocationService;
use App\Services\RestaurantAccessContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KitchenMasterController extends Controller
{
    public function __construct(
        private readonly DefaultKitchenService $defaultKitchen,
        private readonly MainStoreLocationService $mainStore,
    ) {}

    public function index(): RedirectResponse
    {
        return $this->redirectAway();
    }

    public function create(): RedirectResponse
    {
        return $this->redirectAway();
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->redirectAway('Kitchen Master is disabled. Each restaurant uses one automatic Kitchen.');
    }

    public function edit(int $kitchen): RedirectResponse
    {
        return $this->redirectAway();
    }

    public function update(Request $request, int $kitchen): RedirectResponse
    {
        return $this->redirectAway('Kitchen Master editing is disabled.');
    }

    public function destroy(int $kitchen): RedirectResponse
    {
        return $this->redirectAway('Kitchen Master deletion is disabled. Historical kitchens and stock are preserved.');
    }

    private function redirectAway(?string $message = null): RedirectResponse
    {
        $owner = $this->owner();
        $this->mainStore->ensureMainStore((int) $owner->restaurant_id);
        try {
            $this->defaultKitchen->ensureDefaultKitchen((int) $owner->restaurant_id);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return redirect()
                ->route('restaurant.kitchen-inventory.assignments.create')
                ->with('status', collect($exception->errors())->flatten()->first())
                ->with('toast_type', 'warning');
        }

        return redirect()
            ->route('restaurant.kitchen-inventory.assignments.create')
            ->with('status', $message ?? 'Kitchen is managed automatically. Use Stock Transfer to Kitchen.')
            ->with('toast_type', $message ? 'warning' : 'success');
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
