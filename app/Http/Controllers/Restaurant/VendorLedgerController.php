<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Services\RestaurantAccessContext;
use App\Services\VendorAccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorLedgerController extends Controller
{
    public function __construct(private readonly VendorAccountingService $accounting) {}

    public function index(Request $request): View
    {
        return view('restaurant.vendors.ledger.index', $this->payload($request));
    }

    public function print(Request $request): View
    {
        return view('restaurant.vendors.ledger.print', $this->payload($request));
    }

    public function pdf(Request $request)
    {
        $data = $this->payload($request);

        return Pdf::loadView('restaurant.vendors.ledger.pdf', $data)
            ->setPaper('a4')
            ->download('vendor-ledger-'.($data['vendor']?->vendor_code ?? 'statement').'.pdf');
    }

    public function csv(Request $request): StreamedResponse
    {
        $data = $this->payload($request);
        $filename = 'vendor-ledger-'.($data['vendor']?->vendor_code ?? 'statement').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Type', 'Reference', 'Description', 'Debit', 'Credit', 'Balance']);
            fputcsv($out, ['', 'opening', '', 'Opening payable', '', '', $data['ledger']['opening'] ?? '0.00']);
            foreach ($data['ledger']['entries'] ?? [] as $entry) {
                fputcsv($out, [
                    $entry['date'],
                    $entry['type'],
                    $entry['reference'],
                    $entry['description'],
                    $entry['debit'],
                    $entry['credit'],
                    $entry['balance'],
                ]);
            }
            fputcsv($out, ['', 'closing', '', 'Closing payable', '', '', $data['ledger']['closing'] ?? '0.00']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function payload(Request $request): array
    {
        $owner = $this->owner();
        $filters = $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $vendor = null;
        $ledger = ['opening' => '0.00', 'closing' => '0.00', 'entries' => [], 'opening_cents' => 0, 'closing_cents' => 0];
        if (! empty($filters['vendor_id'])) {
            $vendor = Vendor::query()->where('restaurant_id', $owner->restaurant_id)->findOrFail($filters['vendor_id']);
            $ledger = $this->accounting->ledgerForVendor($vendor, $from, $to);
        }

        return [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'vendors' => $owner->restaurant->vendors()->orderBy('name')->get(['id', 'name', 'vendor_code']),
            'vendor' => $vendor,
            'filters' => ['vendor_id' => $filters['vendor_id'] ?? null, 'from' => $from, 'to' => $to],
            'ledger' => $ledger,
            'money' => VendorAccountingService::class,
        ];
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}
