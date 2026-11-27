<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VendorBill;
use App\Services\RestaurantAccessContext;
use App\Services\VendorAccountingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorOutstandingController extends Controller
{
    public function __construct(private readonly VendorAccountingService $accounting) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'aging' => ['nullable', Rule::in(['not_due', 'days_1_30', 'days_31_60', 'days_61_90', 'days_90_plus'])],
        ]);

        $bills = VendorBill::query()
            ->with('vendor')
            ->where('restaurant_id', $owner->restaurant_id)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
            ->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->orderBy('due_date')
            ->get()
            ->map(function (VendorBill $bill) {
                $outstanding = $this->accounting->billOutstandingCents($bill);
                $status = $this->accounting->billStatus($bill);
                $bucket = 'not_due';
                if ($bill->due_date && $bill->due_date->isBefore(today()) && $outstanding > 0) {
                    $days = $bill->due_date->diffInDays(today());
                    $bucket = match (true) {
                        $days <= 30 => 'days_1_30',
                        $days <= 60 => 'days_31_60',
                        $days <= 90 => 'days_61_90',
                        default => 'days_90_plus',
                    };
                }

                return [
                    'bill' => $bill,
                    'outstanding_cents' => $outstanding,
                    'outstanding' => VendorAccountingService::formatCents($outstanding),
                    'status' => $status,
                    'aging' => $bucket,
                ];
            })
            ->filter(fn (array $row): bool => $row['outstanding_cents'] > 0)
            ->when($filters['aging'] ?? null, fn ($rows, $aging) => $rows->filter(fn ($r) => $r['aging'] === $aging))
            ->values();

        $aging = $this->accounting->agingBucketsCents((int) $owner->restaurant_id, $filters['vendor_id'] ?? null);

        return view('restaurant.vendors.outstanding.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'rows' => $bills,
            'vendors' => $owner->restaurant->vendors()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'aging' => $aging,
            'vendorBalances' => $this->accounting->vendorOutstandingRows((int) $owner->restaurant_id),
            'money' => VendorAccountingService::class,
        ]);
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
