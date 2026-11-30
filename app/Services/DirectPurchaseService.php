<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryUnit;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorGoodsReceipt;
use App\Models\VendorPurchaseOrder;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DirectPurchaseService
{
    public function __construct(
        private readonly VendorProcurementService $procurement,
        private readonly InventoryStockService $stock,
        private readonly MainStoreLocationService $mainStore,
    ) {}

    /**
     * Vendor → items → receive into Main Store in one transactional workflow.
     * Internally: draft PO → confirm → auto-map → GRN → postGoodsReceipt.
     *
     * @param  array{
     *   vendor_id:int,
     *   purchase_date:string,
     *   vendor_invoice_number?:?string,
     *   notes?:?string,
     *   idempotency_key:string,
     *   items:list<array{
     *     inventory_item_id:int,
     *     quantity:numeric-string|float|int,
     *     unit_id?:int|null,
     *     unit_price:numeric-string|float|int,
     *     discount_amount?:numeric-string|float|int,
     *     tax_rate?:numeric-string|float|int,
     *     batch_number?:?string,
     *     manufactured_at?:?string,
     *     expires_at?:?string
     *   }>
     * }  $payload
     * @return array{order:VendorPurchaseOrder,receipt:VendorGoodsReceipt,post:array{complete:bool,pending:list<string>}}
     */
    public function purchaseAndReceive(User $actor, array $payload): array
    {
        abort_unless((int) $actor->restaurant_id > 0, 404);

        return DB::transaction(function () use ($actor, $payload): array {
            $restaurantId = (int) $actor->restaurant_id;
            $main = $this->mainStore->ensureMainStore($restaurantId);

            $existingKey = 'direct-purchase:'.$payload['idempotency_key'];
            $existingReceipt = VendorGoodsReceipt::query()
                ->where('restaurant_id', $restaurantId)
                ->where('idempotency_key', $existingKey)
                ->first();
            if ($existingReceipt) {
                $order = VendorPurchaseOrder::query()
                    ->where('restaurant_id', $restaurantId)
                    ->whereKey($existingReceipt->purchase_order_id)
                    ->with('items')
                    ->firstOrFail();

                return [
                    'order' => $order,
                    'receipt' => $existingReceipt->load('items'),
                    'post' => $this->stock->postGoodsReceipt($actor, $existingReceipt),
                ];
            }

            $vendor = Vendor::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey((int) $payload['vendor_id'])
                ->where('status', 'active')
                ->firstOrFail();

            $prepared = $this->prepareLines($actor, $payload['items'], $main->id);
            $order = $this->procurement->createOrder($actor, $vendor, [
                'order_date' => $payload['purchase_date'],
                'expected_delivery_date' => $payload['purchase_date'],
                'notes' => trim(($payload['notes'] ?? '').' [Direct Purchase]'),
                'items' => array_map(fn (array $line): array => [
                    'item_name' => $line['item_name'],
                    'quantity' => $line['quantity'],
                    'unit' => $line['unit_label'],
                    'unit_price' => $line['unit_price'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_rate' => $line['tax_rate'],
                ], $prepared),
            ]);

            $order->forceFill([
                'is_direct_purchase' => true,
                'vendor_invoice_number' => $payload['vendor_invoice_number'] ?? null,
            ])->save();

            $this->procurement->confirm($actor, $order->fresh());
            $order = $order->fresh()->load('items');

            foreach ($order->items as $index => $poItem) {
                $line = $prepared[$index];
                DB::table('inventory_vendor_item_mappings')->updateOrInsert(
                    [
                        'restaurant_id' => $restaurantId,
                        'purchase_order_item_id' => $poItem->id,
                    ],
                    [
                        'inventory_item_id' => $line['inventory_item_id'],
                        'location_id' => $main->id,
                        'unit_id' => $line['unit_id'],
                        'base_quantity_per_unit' => $line['base_quantity_per_unit'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $receipt = $this->procurement->receive($actor, $order, [
                'received_date' => $payload['purchase_date'],
                'notes' => $payload['notes'] ?? null,
                'idempotency_key' => $existingKey,
                'items' => $order->items->map(fn ($poItem): array => [
                    'purchase_order_item_id' => $poItem->id,
                    'received_quantity' => (string) $poItem->quantity,
                    'rejected_quantity' => '0',
                ])->all(),
            ]);

            foreach ($receipt->items as $index => $receiptItem) {
                $line = $prepared[$index] ?? null;
                if (! $line) {
                    continue;
                }
                $item = InventoryItem::query()->where('restaurant_id', $restaurantId)->find($line['inventory_item_id']);
                if (! $item || (! $item->track_batches && ! $item->track_expiry)) {
                    continue;
                }
                if (blank($line['batch_number']) || ($item->track_expiry && blank($line['expires_at']))) {
                    throw ValidationException::withMessages([
                        'items.'.$index.'.batch_number' => 'Batch and expiry are required for '.$item->name.'.',
                    ]);
                }
                DB::table('inventory_grn_item_details')->updateOrInsert(
                    [
                        'restaurant_id' => $restaurantId,
                        'receipt_item_id' => $receiptItem->id,
                    ],
                    [
                        'batch_number' => $line['batch_number'],
                        'manufactured_at' => $line['manufactured_at'],
                        'expires_at' => $line['expires_at'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $post = $this->stock->postGoodsReceipt($actor, $receipt->fresh());
            if (! ($post['complete'] ?? false)) {
                throw ValidationException::withMessages([
                    'items' => 'Stock could not be posted: '.implode('; ', $post['pending'] ?? ['unknown']),
                ]);
            }

            return [
                'order' => $order->fresh()->load('items'),
                'receipt' => $receipt->fresh()->load('items'),
                'post' => $post,
            ];
        });
    }

    /**
     * @param  list<array<string,mixed>>  $items
     * @return list<array<string,mixed>>
     */
    private function prepareLines(User $actor, array $items, int $mainLocationId): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one inventory item.']);
        }

        $prepared = [];
        $seen = [];
        foreach ($items as $index => $row) {
            $itemId = (int) ($row['inventory_item_id'] ?? 0);
            if (isset($seen[$itemId])) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.inventory_item_id' => 'Each inventory item may appear only once on a direct purchase.',
                ]);
            }
            $seen[$itemId] = true;

            $item = InventoryItem::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->where('status', 'active')
                ->whereKey($itemId)
                ->firstOrFail();

            $unit = InventoryUnit::query()
                ->where('restaurant_id', $actor->restaurant_id)
                ->whereKey((int) $item->base_unit_id)
                ->firstOrFail();

            $qty = BigDecimal::of((string) $row['quantity']);
            if ($qty->isLessThanOrEqualTo(0)) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.quantity' => 'Quantity must be greater than zero.',
                ]);
            }

            $prepared[] = [
                'inventory_item_id' => $item->id,
                'item_name' => $item->name,
                'quantity' => $qty->toScale(3, RoundingMode::HALF_UP)->__toString(),
                'unit_id' => $unit->id,
                'unit_label' => $unit->abbreviation ?: $unit->name,
                'unit_price' => (string) $row['unit_price'],
                'discount_amount' => (string) ($row['discount_amount'] ?? '0'),
                'tax_rate' => (string) ($row['tax_rate'] ?? $item->tax_rate ?? '0'),
                'base_quantity_per_unit' => '1',
                'batch_number' => $row['batch_number'] ?? null,
                'manufactured_at' => $row['manufactured_at'] ?? null,
                'expires_at' => $row['expires_at'] ?? null,
                'main_location_id' => $mainLocationId,
            ];
        }

        return $prepared;
    }
}
