<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VendorBill;
use App\Models\VendorGoodsReceipt;
use App\Services\RestaurantAccessContext;
use App\Services\VendorAccountingService;
use App\Services\VendorBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorBillController extends Controller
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
            'status' => ['nullable', Rule::in(['draft', 'unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $query = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->with('vendor');
        if (filled($filters['search'] ?? null)) {
            $term = trim((string) $filters['search']);
            $query->where(fn ($q) => $q->where('bill_number', 'like', "%{$term}%")
                ->orWhere('vendor_invoice_number', 'like', "%{$term}%")
                ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%{$term}%")));
        }
        $query->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('invoice_date', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('invoice_date', '<=', $d));

        $bills = $query->latest('invoice_date')->latest('id')->paginate(15)->withQueryString();
        foreach ($bills as $bill) {
            if ($bill->isPosted()) {
                $derived = $this->accounting->billStatus($bill);
                if ($derived !== $bill->status) {
                    $bill->status = $derived;
                }
            }
            $bill->outstanding_display = VendorAccountingService::formatCents($this->accounting->billOutstandingCents($bill));
        }

        return view('restaurant.vendors.bills.index', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'bills' => $bills,
            'vendors' => $owner->restaurant->vendors()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner();
        $validated = $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'goods_receipt_id' => ['nullable', 'integer'],
        ]);

        $receipt = null;
        $prefillItems = collect();
        if (! empty($validated['goods_receipt_id'])) {
            $receipt = VendorGoodsReceipt::query()->where('restaurant_id', $owner->restaurant_id)
                ->with(['items.purchaseOrderItem', 'purchaseOrder', 'vendor'])
                ->findOrFail($validated['goods_receipt_id']);
            $validated['vendor_id'] = $receipt->vendor_id;
            foreach ($receipt->items as $item) {
                if ((float) $item->accepted_quantity <= 0) {
                    continue;
                }
                $poItem = $item->purchaseOrderItem;
                $prefillItems->push([
                    'item_name' => $item->item_name,
                    'quantity' => $item->accepted_quantity,
                    'unit' => $item->unit,
                    'unit_price' => $poItem?->unit_price ?? '0.00',
                    'discount_amount' => '0.00',
                    'tax_rate' => $poItem?->tax_rate ?? '0.00',
                    'goods_receipt_item_id' => $item->id,
                    'purchase_order_item_id' => $item->purchase_order_item_id,
                ]);
            }
        }

        return view('restaurant.vendors.bills.form', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'bill' => new VendorBill([
                'invoice_date' => today(),
                'due_date' => today()->addDays(15),
                'additional_charges' => '0.00',
            ]),
            'items' => $prefillItems,
            'vendors' => $owner->restaurant->vendors()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'receipts' => VendorGoodsReceipt::query()->where('restaurant_id', $owner->restaurant_id)
                ->with('vendor')->latest('received_date')->limit(100)->get(),
            'selectedVendorId' => $validated['vendor_id'] ?? null,
            'selectedReceiptId' => $receipt?->id,
            'receipt' => $receipt,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $this->validateBill($request, $owner);
        $attachment = $this->storeAttachment($request);

        if (! empty($validated['goods_receipt_id'])) {
            $receipt = VendorGoodsReceipt::query()->where('restaurant_id', $owner->restaurant_id)
                ->findOrFail($validated['goods_receipt_id']);
            $bill = $this->billing->createDraftFromGoodsReceipt($owner, $receipt, $validated, $attachment);
        } else {
            $bill = $this->billing->createDraft($owner, $validated, $attachment);
        }

        return redirect()->route('restaurant.vendors.bills.show', $bill)
            ->with('status', 'Vendor bill saved as a draft.');
    }

    public function show(int $bill): View
    {
        $owner = $this->owner();
        $record = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)
            ->with(['vendor', 'purchaseOrder', 'goodsReceipt', 'items', 'creator', 'poster', 'allocations.payment'])
            ->findOrFail($bill);
        if ($record->isPosted()) {
            $record->status = $this->accounting->billStatus($record);
        }

        return view('restaurant.vendors.bills.show', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'bill' => $record,
            'paid' => VendorAccountingService::formatCents($this->accounting->billPaidCents($record)),
            'outstanding' => VendorAccountingService::formatCents($this->accounting->billOutstandingCents($record)),
            'displayStatus' => $this->accounting->billStatus($record),
        ]);
    }

    public function edit(int $bill): View
    {
        $owner = $this->owner();
        $record = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->with('items')->findOrFail($bill);
        abort_unless($record->isDraft(), 404);

        return view('restaurant.vendors.bills.form', [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'bill' => $record,
            'items' => $record->items,
            'vendors' => $owner->restaurant->vendors()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'receipts' => VendorGoodsReceipt::query()->where('restaurant_id', $owner->restaurant_id)
                ->with('vendor')->latest('received_date')->limit(100)->get(),
            'selectedVendorId' => $record->vendor_id,
            'selectedReceiptId' => $record->goods_receipt_id,
            'receipt' => $record->goodsReceipt,
            'idempotencyKey' => $record->idempotency_key ?: (string) Str::uuid(),
        ]);
    }

    public function update(Request $request, int $bill): RedirectResponse
    {
        $owner = $this->owner();
        $record = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($bill);
        abort_unless($record->isDraft(), 404);
        $validated = $this->validateBill($request, $owner);
        $attachment = $this->storeAttachment($request);
        $this->billing->updateDraft($owner, $record, $validated, $attachment);

        return redirect()->route('restaurant.vendors.bills.show', $record)
            ->with('status', 'Vendor bill draft updated.');
    }

    public function post(int $bill): RedirectResponse
    {
        $owner = $this->owner();
        $record = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($bill);
        $this->billing->post($owner, $record);

        return redirect()->route('restaurant.vendors.bills.show', $record)
            ->with('status', 'Vendor bill confirmed. Payable recorded without changing inventory.');
    }

    public function cancel(int $bill): RedirectResponse
    {
        $owner = $this->owner();
        $record = VendorBill::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($bill);
        $this->billing->cancelDraft($owner, $record);

        return redirect()->route('restaurant.vendors.bills.show', $record)
            ->with('status', 'Draft vendor bill cancelled.');
    }

    private function validateBill(Request $request, User $owner): array
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('restaurant_id', $owner->restaurant_id)],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('vendor_purchase_orders', 'id')->where('restaurant_id', $owner->restaurant_id)],
            'goods_receipt_id' => ['nullable', 'integer', Rule::exists('vendor_goods_receipts', 'id')->where('restaurant_id', $owner->restaurant_id)],
            'vendor_invoice_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'additional_charges' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:180'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.unit' => ['required_with:items', 'string', 'max:32'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'items.*.goods_receipt_item_id' => ['nullable', 'integer'],
            'items.*.purchase_order_item_id' => ['nullable', 'integer'],
        ]);

        if (empty($data['goods_receipt_id']) && empty($data['items'])) {
            throw ValidationException::withMessages(['items' => 'Add bill lines or select a goods receipt.']);
        }

        return $data;
    }

    private function storeAttachment(Request $request): ?string
    {
        if (! $request->hasFile('attachment')) {
            return null;
        }

        return $request->file('attachment')->store('vendor-bills', 'public');
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
