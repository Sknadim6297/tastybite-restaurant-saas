<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\KitchenDailyClosing;
use App\Models\RestaurantKitchen;
use App\Models\User;
use App\Services\DefaultKitchenService;
use App\Services\RestaurantAccessContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KitchenDailyReportController extends Controller
{
    public function __construct(
        private readonly DefaultKitchenService $defaultKitchen,
    ) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request, $owner);

        return view('restaurant.kitchen-inventory.reports.index', $this->reportViewData($owner, $filters));
    }

    public function print(Request $request): View
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request, $owner);
        $data = $this->reportViewData($owner, $filters);
        $data['print'] = true;

        return view('restaurant.kitchen-inventory.reports.print', $data);
    }

    public function pdf(Request $request): Response
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request, $owner);
        $data = $this->reportViewData($owner, $filters);
        $name = 'kitchen-daily-report-'.$filters['from'].'-'.$filters['to'].'.pdf';

        return Pdf::loadView('restaurant.kitchen-inventory.reports.pdf', $data)->download($name);
    }

    public function csv(Request $request): StreamedResponse
    {
        $owner = $this->owner();
        $filters = $this->validatedFilters($request, $owner);
        $report = $this->buildReport($owner, $filters);
        $filename = 'kitchen-daily-report-'.$filters['from'].'-'.$filters['to'].'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Type', 'Reference', 'Date', 'Kitchen', 'Item', 'Qty (base)', 'Value / cost']);
            foreach ($report['consumptionLines'] as $row) {
                fputcsv($out, ['Consumption', $row->consumption_number, $row->business_date, \App\Support\StockAreaDisplay::kitchen(), $row->item_name, $row->base_quantity, $row->line_cost]);
            }
            foreach ($report['wastageLines'] as $row) {
                fputcsv($out, ['Wastage', $row->wastage_number, $row->business_date, \App\Support\StockAreaDisplay::kitchen(), $row->item_name, $row->base_quantity, $row->cost]);
            }
            foreach ($report['returnLines'] as $row) {
                fputcsv($out, ['Return', $row->return_number, $row->business_date, \App\Support\StockAreaDisplay::kitchen(), $row->item_name, $row->base_quantity, '']);
            }
            foreach ($report['closings'] as $row) {
                fputcsv($out, ['Closing', $row->closing_number, $row->business_date, \App\Support\StockAreaDisplay::kitchen(), '(all items)', '', $row->total_value]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function reportViewData(User $owner, array $filters): array
    {
        $report = $this->buildReport($owner, $filters);
        $kitchen = $this->defaultKitchen->ensureDefaultKitchen((int) $owner->restaurant_id);

        return [
            'user' => $owner,
            'restaurant' => $owner->restaurant,
            'kitchen' => $kitchen,
            'kitchens' => collect([$kitchen]),
            'items' => InventoryItem::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'item_code']),
            'filters' => $filters,
            'summary' => $report['summary'],
            'itemTotals' => $report['itemTotals'],
            'closings' => $report['closings'],
        ];
    }

    private function validatedFilters(Request $request, User $owner): array
    {
        $filters = $request->validate([
            'inventory_item_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $filters['from'] = $filters['from'] ?? now()->subDays(30)->toDateString();
        $filters['to'] = $filters['to'] ?? now()->toDateString();
        $kitchen = $this->defaultKitchen->ensureDefaultKitchen((int) $owner->restaurant_id);
        $filters['kitchen_id'] = (int) $kitchen->id;

        if (! empty($filters['inventory_item_id'])) {
            InventoryItem::query()
                ->where('restaurant_id', $owner->restaurant_id)
                ->findOrFail((int) $filters['inventory_item_id']);
        }

        return $filters;
    }

    private function buildReport(User $owner, array $filters): array
    {
        $restaurantId = (int) $owner->restaurant_id;
        $kitchenId = $filters['kitchen_id'] ?? null;
        $itemId = $filters['inventory_item_id'] ?? null;

        $consumptionQuery = DB::table('kitchen_daily_consumption_items as i')
            ->join('kitchen_daily_consumptions as c', 'c.id', '=', 'i.consumption_id')
            ->join('inventory_items as items', 'items.id', '=', 'i.inventory_item_id')
            ->join('restaurant_kitchens as kitchens', 'kitchens.id', '=', 'c.kitchen_id')
            ->where('c.restaurant_id', $restaurantId)
            ->where('c.status', 'confirmed')
            ->whereDate('c.business_date', '>=', $filters['from'])
            ->whereDate('c.business_date', '<=', $filters['to']);

        $wastageQuery = DB::table('kitchen_wastage_records as w')
            ->join('inventory_items as items', 'items.id', '=', 'w.inventory_item_id')
            ->join('restaurant_kitchens as kitchens', 'kitchens.id', '=', 'w.kitchen_id')
            ->where('w.restaurant_id', $restaurantId)
            ->whereDate('w.business_date', '>=', $filters['from'])
            ->whereDate('w.business_date', '<=', $filters['to']);

        $returnQuery = DB::table('kitchen_stock_return_items as i')
            ->join('kitchen_stock_returns as r', 'r.id', '=', 'i.return_id')
            ->join('inventory_items as items', 'items.id', '=', 'i.inventory_item_id')
            ->join('restaurant_kitchens as kitchens', 'kitchens.id', '=', 'r.kitchen_id')
            ->where('r.restaurant_id', $restaurantId)
            ->where('r.status', 'confirmed')
            ->whereDate('r.business_date', '>=', $filters['from'])
            ->whereDate('r.business_date', '<=', $filters['to']);

        if ($kitchenId) {
            $consumptionQuery->where('c.kitchen_id', (int) $kitchenId);
            $wastageQuery->where('w.kitchen_id', (int) $kitchenId);
            $returnQuery->where('r.kitchen_id', (int) $kitchenId);
        }
        if ($itemId) {
            $consumptionQuery->where('i.inventory_item_id', (int) $itemId);
            $wastageQuery->where('w.inventory_item_id', (int) $itemId);
            $returnQuery->where('i.inventory_item_id', (int) $itemId);
        }

        $consumptionLines = (clone $consumptionQuery)
            ->select([
                'c.consumption_number',
                'c.business_date',
                'kitchens.name as kitchen_name',
                'items.name as item_name',
                'i.base_quantity',
                'i.line_cost',
            ])
            ->orderBy('c.business_date')
            ->get();

        $wastageLines = (clone $wastageQuery)
            ->select([
                'w.wastage_number',
                'w.business_date',
                'kitchens.name as kitchen_name',
                'items.name as item_name',
                'w.base_quantity',
                'w.cost',
            ])
            ->orderBy('w.business_date')
            ->get();

        $returnLines = (clone $returnQuery)
            ->select([
                'r.return_number',
                'r.business_date',
                'kitchens.name as kitchen_name',
                'items.name as item_name',
                'i.base_quantity',
            ])
            ->orderBy('r.business_date')
            ->get();

        $consumptionAgg = (clone $consumptionQuery)
            ->selectRaw('COUNT(DISTINCT c.id) as doc_count, COALESCE(SUM(i.base_quantity), 0) as base_qty, COALESCE(SUM(i.line_cost), 0) as value')
            ->first();

        $wastageAgg = (clone $wastageQuery)
            ->selectRaw('COUNT(*) as doc_count, COALESCE(SUM(w.base_quantity), 0) as base_qty, COALESCE(SUM(w.cost), 0) as value')
            ->first();

        $returnAgg = (clone $returnQuery)
            ->selectRaw('COUNT(DISTINCT r.id) as doc_count, COALESCE(SUM(i.base_quantity), 0) as base_qty')
            ->first();

        $closingQuery = KitchenDailyClosing::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('status', ['confirmed', 'reopened'])
            ->whereDate('business_date', '>=', $filters['from'])
            ->whereDate('business_date', '<=', $filters['to'])
            ->with('kitchen');

        if ($kitchenId) {
            $closingQuery->where('kitchen_id', (int) $kitchenId);
        }

        $closings = $closingQuery->latest('business_date')->get()->map(function (KitchenDailyClosing $closing) use ($itemId): object {
            $itemsQuery = $closing->items();
            if ($itemId) {
                $itemsQuery->where('inventory_item_id', (int) $itemId);
            }
            $totalValue = (string) $itemsQuery->sum('closing_value');

            return (object) [
                'closing_number' => $closing->closing_number,
                'business_date' => $closing->business_date?->format('Y-m-d'),
                'kitchen_name' => \App\Support\StockAreaDisplay::kitchen(),
                'status' => $closing->status,
                'total_value' => $totalValue,
            ];
        });

        $itemTotals = $this->itemTotals($restaurantId, $filters, $kitchenId, $itemId);

        return [
            'summary' => [
                'consumption' => $consumptionAgg,
                'wastage' => $wastageAgg,
                'returns' => $returnAgg,
                'closings_count' => $closings->count(),
                'closing_value' => $closings->sum(fn ($row) => (float) $row->total_value),
            ],
            'itemTotals' => $itemTotals,
            'consumptionLines' => $consumptionLines,
            'wastageLines' => $wastageLines,
            'returnLines' => $returnLines,
            'closings' => $closings,
        ];
    }

    private function itemTotals(int $restaurantId, array $filters, ?int $kitchenId, ?int $itemId): array
    {
        $consumed = DB::table('kitchen_daily_consumption_items as i')
            ->join('kitchen_daily_consumptions as c', 'c.id', '=', 'i.consumption_id')
            ->join('inventory_items as items', 'items.id', '=', 'i.inventory_item_id')
            ->where('c.restaurant_id', $restaurantId)
            ->where('c.status', 'confirmed')
            ->whereDate('c.business_date', '>=', $filters['from'])
            ->whereDate('c.business_date', '<=', $filters['to'])
            ->when($kitchenId, fn ($q) => $q->where('c.kitchen_id', (int) $kitchenId))
            ->when($itemId, fn ($q) => $q->where('i.inventory_item_id', (int) $itemId))
            ->groupBy('i.inventory_item_id', 'items.name', 'items.item_code')
            ->selectRaw('i.inventory_item_id, items.name as item_name, items.item_code, COALESCE(SUM(i.base_quantity), 0) as consumed_base')
            ->get()
            ->keyBy('inventory_item_id');

        $wasted = DB::table('kitchen_wastage_records as w')
            ->where('w.restaurant_id', $restaurantId)
            ->whereDate('w.business_date', '>=', $filters['from'])
            ->whereDate('w.business_date', '<=', $filters['to'])
            ->when($kitchenId, fn ($q) => $q->where('w.kitchen_id', (int) $kitchenId))
            ->when($itemId, fn ($q) => $q->where('w.inventory_item_id', (int) $itemId))
            ->groupBy('w.inventory_item_id')
            ->selectRaw('w.inventory_item_id, COALESCE(SUM(w.base_quantity), 0) as wastage_base')
            ->pluck('wastage_base', 'inventory_item_id');

        $returned = DB::table('kitchen_stock_return_items as i')
            ->join('kitchen_stock_returns as r', 'r.id', '=', 'i.return_id')
            ->where('r.restaurant_id', $restaurantId)
            ->where('r.status', 'confirmed')
            ->whereDate('r.business_date', '>=', $filters['from'])
            ->whereDate('r.business_date', '<=', $filters['to'])
            ->when($kitchenId, fn ($q) => $q->where('r.kitchen_id', (int) $kitchenId))
            ->when($itemId, fn ($q) => $q->where('i.inventory_item_id', (int) $itemId))
            ->groupBy('i.inventory_item_id')
            ->selectRaw('i.inventory_item_id, COALESCE(SUM(i.base_quantity), 0) as returned_base')
            ->pluck('returned_base', 'inventory_item_id');

        $ids = $consumed->keys()->merge($wasted->keys())->merge($returned->keys())->unique()->sort();

        return $ids->map(function ($id) use ($consumed, $wasted, $returned) {
            $row = $consumed->get($id);

            return [
                'inventory_item_id' => $id,
                'item_name' => $row->item_name ?? 'Item #'.$id,
                'item_code' => $row->item_code ?? '',
                'consumed_base' => (string) ($row->consumed_base ?? '0'),
                'wastage_base' => (string) ($wasted[$id] ?? '0'),
                'returned_base' => (string) ($returned[$id] ?? '0'),
            ];
        })->values()->all();
    }

    private function owner(): User
    {
        return app(RestaurantAccessContext::class)->owner();
    }
}