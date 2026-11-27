<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorPayment;
use App\Models\VendorPurchaseOrder;
use App\Services\RestaurantAccessContext;
use App\Services\VendorAccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorReportController extends Controller
{
    public function __construct(private readonly VendorAccountingService $accounting) {}

    public function index(Request $request): View
    {
        return view('restaurant.vendors.reports.index', $this->payload($request));
    }

    public function print(Request $request): View
    {
        return view('restaurant.vendors.reports.print', $this->payload($request));
    }

    public function pdf(Request $request)
    {
        $data = $this->payload($request);

        return Pdf::loadView('restaurant.vendors.reports.pdf', $data)
            ->setPaper('a4')
            ->download('vendor-'.$data['report'].'-report.pdf');
    }

    public function csv(Request $request): StreamedResponse
    {
        $data = $this->payload($request);

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, $data['headers']);
            foreach ($data['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'vendor-'.$data['report'].'-report.csv', ['Content-Type' => 'text/csv']);
    }

    private function payload(Request $request): array
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(['purchases', 'bills', 'payments', 'outstanding', 'overdue', 'ledger'])],
            'vendor_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['nullable', Rule::in(['cash', 'upi', 'bank_transfer', 'cheque', 'other'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $report = $filters['report'] ?? 'outstanding';
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();

        return array_merge([
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'vendors' => $owner->restaurant->vendors()->orderBy('name')->get(['id', 'name']),
            'filters' => array_merge($filters, ['report' => $report, 'from' => $from, 'to' => $to]),
            'report' => $report,
            'money' => VendorAccountingService::class,
        ], $this->buildReport($owner, $report, $filters, $from, $to));
    }

    private function buildReport(User $owner, string $report, array $filters, string $from, string $to): array
    {
        $restaurantId = (int) $owner->restaurant_id;

        return match ($report) {
            'purchases' => $this->purchaseRows($restaurantId, $filters, $from, $to),
            'bills' => $this->billRows($restaurantId, $filters, $from, $to),
            'payments' => $this->paymentRows($restaurantId, $filters, $from, $to),
            'overdue' => $this->overdueRows($restaurantId, $filters),
            'ledger' => $this->ledgerRows($restaurantId, $filters, $from, $to),
            default => $this->outstandingRows($restaurantId, $filters),
        };
    }

    private function purchaseRows(int $restaurantId, array $filters, string $from, string $to): array
    {
        $orders = VendorPurchaseOrder::query()->with('vendor')
            ->where('restaurant_id', $restaurantId)
            ->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->whereBetween('order_date', [$from, $to])
            ->orderBy('order_date')->get();

        return [
            'title' => 'Vendor purchase report',
            'headers' => ['PO', 'Vendor', 'Date', 'Status', 'Total'],
            'table' => $orders->map(fn ($o) => [
                $o->po_number,
                $o->vendor?->name,
                $o->order_date?->format('Y-m-d'),
                $o->status,
                number_format((float) $o->grand_total, 2, '.', ''),
            ])->all(),
            'rows' => $orders->map(fn ($o) => [
                $o->po_number, $o->vendor?->name, $o->order_date?->format('Y-m-d'), $o->status, (string) $o->grand_total,
            ])->all(),
        ];
    }

    private function billRows(int $restaurantId, array $filters, string $from, string $to): array
    {
        $bills = VendorBill::query()->with('vendor')
            ->where('restaurant_id', $restaurantId)
            ->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->whereBetween('invoice_date', [$from, $to])
            ->orderBy('invoice_date')->get();

        return [
            'title' => 'Vendor bill report',
            'headers' => ['Bill', 'Vendor invoice', 'Vendor', 'Date', 'Due', 'Status', 'Total', 'Outstanding'],
            'table' => $bills->map(function (VendorBill $b) {
                $outstanding = $this->accounting->billOutstandingCents($b);

                return [
                    $b->bill_number,
                    $b->vendor_invoice_number,
                    $b->vendor?->name,
                    $b->invoice_date?->format('Y-m-d'),
                    $b->due_date?->format('Y-m-d'),
                    $this->accounting->billStatus($b),
                    number_format((float) $b->total_amount, 2, '.', ''),
                    VendorAccountingService::formatCents($outstanding),
                ];
            })->all(),
            'rows' => $bills->map(fn (VendorBill $b) => [
                $b->bill_number, $b->vendor_invoice_number, $b->vendor?->name,
                $b->invoice_date?->format('Y-m-d'), $b->due_date?->format('Y-m-d'),
                $this->accounting->billStatus($b), (string) $b->total_amount,
                VendorAccountingService::formatCents($this->accounting->billOutstandingCents($b)),
            ])->all(),
        ];
    }

    private function paymentRows(int $restaurantId, array $filters, string $from, string $to): array
    {
        $payments = VendorPayment::query()->with('vendor')
            ->where('restaurant_id', $restaurantId)
            ->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->when($filters['payment_method'] ?? null, fn ($q, $m) => $q->where('payment_method', $m))
            ->whereBetween('payment_date', [$from, $to])
            ->orderBy('payment_date')->get();

        return [
            'title' => 'Vendor payment report',
            'headers' => ['Payment', 'Vendor', 'Date', 'Method', 'Type', 'Amount', 'Reference'],
            'table' => $payments->map(fn ($p) => [
                $p->payment_reference, $p->vendor?->name, $p->payment_date?->format('Y-m-d'),
                $p->payment_method, $p->payment_type, number_format((float) $p->amount, 2, '.', ''),
                $p->transaction_reference,
            ])->all(),
            'rows' => $payments->map(fn ($p) => [
                $p->payment_reference, $p->vendor?->name, $p->payment_date?->format('Y-m-d'),
                $p->payment_method, $p->payment_type, (string) $p->amount, $p->transaction_reference,
            ])->all(),
        ];
    }

    private function outstandingRows(int $restaurantId, array $filters): array
    {
        $rows = $this->accounting->vendorOutstandingRows($restaurantId)
            ->when($filters['vendor_id'] ?? null, fn (Collection $c, $id) => $c->filter(fn ($r) => (int) $r['vendor']->id === (int) $id)->values());

        return [
            'title' => 'Vendor outstanding report',
            'headers' => ['Vendor', 'Code', 'Outstanding'],
            'table' => $rows->map(fn ($r) => [$r['vendor']->name, $r['vendor']->vendor_code, $r['balance']])->all(),
            'rows' => $rows->map(fn ($r) => [$r['vendor']->name, $r['vendor']->vendor_code, $r['balance']])->all(),
        ];
    }

    private function overdueRows(int $restaurantId, array $filters): array
    {
        $bills = VendorBill::query()->with('vendor')
            ->where('restaurant_id', $restaurantId)
            ->whereNotNull('posted_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
            ->when($filters['vendor_id'] ?? null, fn ($q, $id) => $q->where('vendor_id', $id))
            ->orderBy('due_date')->get()
            ->filter(fn (VendorBill $b) => $this->accounting->billOutstandingCents($b) > 0);

        return [
            'title' => 'Overdue payment report',
            'headers' => ['Bill', 'Vendor', 'Due', 'Days overdue', 'Outstanding'],
            'table' => $bills->map(function (VendorBill $b) {
                $outstanding = $this->accounting->billOutstandingCents($b);

                return [
                    $b->bill_number,
                    $b->vendor?->name,
                    $b->due_date?->format('Y-m-d'),
                    $b->due_date?->diffInDays(today()),
                    VendorAccountingService::formatCents($outstanding),
                ];
            })->all(),
            'rows' => $bills->map(fn (VendorBill $b) => [
                $b->bill_number, $b->vendor?->name, $b->due_date?->format('Y-m-d'),
                $b->due_date?->diffInDays(today()),
                VendorAccountingService::formatCents($this->accounting->billOutstandingCents($b)),
            ])->all(),
        ];
    }

    private function ledgerRows(int $restaurantId, array $filters, string $from, string $to): array
    {
        if (empty($filters['vendor_id'])) {
            return [
                'title' => 'Vendor ledger statement',
                'headers' => ['Date', 'Type', 'Reference', 'Description', 'Debit', 'Credit', 'Balance'],
                'table' => [],
                'rows' => [],
                'notice' => 'Select a vendor to generate the ledger statement.',
            ];
        }
        $vendor = Vendor::query()->where('restaurant_id', $restaurantId)->findOrFail($filters['vendor_id']);
        $ledger = $this->accounting->ledgerForVendor($vendor, $from, $to);

        return [
            'title' => 'Vendor ledger statement · '.$vendor->name,
            'headers' => ['Date', 'Type', 'Reference', 'Description', 'Debit', 'Credit', 'Balance'],
            'table' => collect($ledger['entries'])->map(fn ($e) => [
                $e['date'], $e['type'], $e['reference'], $e['description'], $e['debit'], $e['credit'], $e['balance'],
            ])->all(),
            'rows' => collect($ledger['entries'])->map(fn ($e) => [
                $e['date'], $e['type'], $e['reference'], $e['description'], $e['debit'], $e['credit'], $e['balance'],
            ])->all(),
            'ledger' => $ledger,
            'vendor' => $vendor,
        ];
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
