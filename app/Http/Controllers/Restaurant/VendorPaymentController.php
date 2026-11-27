<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorPayment;
use App\Services\RestaurantAccessContext;
use App\Services\VendorAccountingService;
use App\Services\VendorBillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class VendorPaymentController extends Controller
{
    public function __construct(
        private readonly VendorBillingService $billing,
        private readonly VendorAccountingService $accounting,
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', Rule::in(VendorBillingService::PAYMENT_METHODS)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $query = VendorPayment::query()->where('restaurant_id', $owner->restaurant_id)->with('vendor');
        if (filled($filters['search'] ?? null)) {
            $term = trim((string) $filters['search']);
            $query->where(fn ($q) => $q->where('payment_reference', 'like', "%{$term}%")
                ->orWhere('transaction_reference', 'like', "%{$term}%")
                ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$term}%")));
        }
        $query->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->when($filters['payment_method'] ?? null, fn ($q, $m) => $q->where('payment_method', $m))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('payment_date', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('payment_date', '<=', $d));

        return view('restaurant.vendors.payments.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'payments' => $query->latest('payment_date')->latest('id')->paginate(15)->withQueryString(),
            'vendors' => $owner->restaurant->vendors()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'methods' => VendorBillingService::PAYMENT_METHODS,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner();
        $validated = $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'vendor_bill_id' => ['nullable', 'integer'],
        ]);

        $selectedVendorId = $validated['vendor_id'] ?? null;
        $preselectedBillId = $validated['vendor_bill_id'] ?? null;
        if ($preselectedBillId) {
            $bill = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($preselectedBillId);
            $selectedVendorId = $bill->vendor_id;
        }

        $openBills = collect();
        if ($selectedVendorId) {
            $openBills = VendorBill::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->where('vendor_id', $selectedVendorId)
                ->whereNotNull('posted_at')
                ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
                ->orderBy('due_date')
                ->get()
                ->map(function (VendorBill $bill): array {
                    $outstanding = $this->accounting->billOutstandingCents($bill);

                    return [
                        'id' => $bill->id,
                        'bill_number' => $bill->bill_number,
                        'invoice_date' => $bill->invoice_date?->toDateString(),
                        'due_date' => $bill->due_date?->toDateString(),
                        'total' => (string) $bill->total_amount,
                        'outstanding_cents' => $outstanding,
                        'outstanding' => VendorAccountingService::formatCents($outstanding),
                        'status' => $this->accounting->billStatus($bill),
                    ];
                })
                ->filter(fn (array $row): bool => $row['outstanding_cents'] > 0)
                ->values();
        }

        return view('restaurant.vendors.payments.create', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'vendors' => $owner->restaurant->vendors()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'selectedVendorId' => $selectedVendorId,
            'preselectedBillId' => $preselectedBillId,
            'openBills' => $openBills,
            'methods' => VendorBillingService::PAYMENT_METHODS,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('restaurant_id', $owner->restaurant_id)],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method' => ['required', Rule::in(VendorBillingService::PAYMENT_METHODS)],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'proof' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.vendor_bill_id' => ['required', 'integer'],
            'allocations.*.amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $validated['allocations'] = collect($validated['allocations'] ?? [])
            ->filter(fn (array $row): bool => VendorAccountingService::toCents((string) ($row['amount'] ?? '0')) > 0)
            ->values()
            ->all();

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('vendor-payments', 'public')
            : null;

        $payment = $this->billing->recordAllocatedPayment($owner, $validated, $proofPath);

        return redirect()->route('restaurant.vendors.payments.show', $payment)
            ->with('status', 'Vendor payment recorded.');
    }

    public function show(int $payment): View
    {
        $owner = $this->owner();
        $record = VendorPayment::query()->where('restaurant_id', $owner->restaurant_id)
            ->with(['vendor', 'recorder', 'allocations.bill', 'reversal', 'reverses'])
            ->findOrFail($payment);

        return view('restaurant.vendors.payments.show', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'payment' => $record,
        ]);
    }

    public function reverse(Request $request, int $payment): RedirectResponse
    {
        $owner = $this->owner();
        $record = VendorPayment::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($payment);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $this->billing->reversePayment($owner, $record, $validated['reason']);

        return redirect()->route('restaurant.vendors.payments.show', $record)
            ->with('status', 'Payment reversed with audit trail.');
    }

    public function print(int $payment): View
    {
        return $this->receiptView($payment);
    }

    public function pdf(int $payment): Response
    {
        $data = $this->receiptData($payment);

        return Pdf::loadView('restaurant.vendors.payments.receipt-pdf', $data)
            ->setPaper('a4')
            ->download(($data['payment']->payment_reference ?? 'vendor-payment').'.pdf');
    }

    private function receiptView(int $payment): View
    {
        return view('restaurant.vendors.payments.receipt', $this->receiptData($payment));
    }

    private function receiptData(int $payment): array
    {
        $owner = $this->owner();
        $record = VendorPayment::query()->where('restaurant_id', $owner->restaurant_id)
            ->with(['vendor', 'recorder', 'allocations.bill'])
            ->findOrFail($payment);

        return [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'payment' => $record,
        ];
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
