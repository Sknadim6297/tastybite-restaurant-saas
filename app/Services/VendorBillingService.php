<?php

namespace App\Services;

use App\Models\RestaurantAuditLog;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorGoodsReceipt;
use App\Models\VendorGoodsReceiptItem;
use App\Models\VendorPayment;
use App\Models\VendorPurchaseOrder;
use App\Models\VendorPurchaseOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorBillingService
{
    public const PAYMENT_METHODS = ['cash', 'upi', 'bank_transfer', 'cheque', 'other'];

    public function __construct(
        private readonly VendorProcurementService $procurement,
        private readonly VendorAccountingService $accounting,
    ) {}

    public function createDraft(User $actor, array $data, ?string $attachmentPath = null): VendorBill
    {
        return DB::transaction(function () use ($actor, $data, $attachmentPath): VendorBill {
            if (! empty($data['idempotency_key'])) {
                $existing = VendorBill::query()->where('restaurant_id', $actor->restaurant_id)
                    ->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing->load('items');
                }
            }

            $vendor = Vendor::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($data['vendor_id'])->lockForUpdate()->firstOrFail();
            $this->assertLinksMatchVendor($actor, $vendor, $data);
            if (! empty($data['goods_receipt_id'])) {
                $this->assertGoodsReceiptBillable($actor, (int) $data['goods_receipt_id']);
            }

            [$items, $totals] = $this->procurement->calculateItems($data['items']);
            $items = $this->mergeLineReferences($data['items'], $items);
            $additionalCents = VendorAccountingService::toCents((string) ($data['additional_charges'] ?? '0'));
            $taxableCents = VendorAccountingService::toCents($totals['subtotal'])
                - VendorAccountingService::toCents($totals['discount_total']);
            $totalCents = VendorAccountingService::toCents($totals['grand_total']) + $additionalCents;

            $bill = VendorBill::create([
                'restaurant_id' => $actor->restaurant_id,
                'vendor_id' => $vendor->id,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'goods_receipt_id' => $data['goods_receipt_id'] ?? null,
                'vendor_invoice_number' => $data['vendor_invoice_number'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'taxable_amount' => VendorAccountingService::formatCents($taxableCents),
                'tax_amount' => $totals['tax_total'],
                'additional_charges' => VendorAccountingService::formatCents($additionalCents),
                'total_amount' => VendorAccountingService::formatCents($totalCents),
                'status' => 'draft',
                'attachment_path' => $attachmentPath,
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);
            $bill->forceFill(['bill_number' => sprintf('VBILL%06d', $bill->id)])->save();
            $bill->items()->createMany(array_map(
                fn (array $item): array => ['restaurant_id' => $actor->restaurant_id, ...$item],
                $items,
            ));
            $this->audit($actor, $bill->restaurant_id, 'vendor_bill_drafted', 'vendor_bill', $bill->id, [
                'bill_number' => $bill->bill_number,
                'vendor_id' => $vendor->id,
            ]);

            return $bill->load('items');
        });
    }

    public function createDraftFromGoodsReceipt(User $actor, VendorGoodsReceipt $receipt, array $data, ?string $attachmentPath = null): VendorBill
    {
        return DB::transaction(function () use ($actor, $receipt, $data, $attachmentPath): VendorBill {
            $receipt = VendorGoodsReceipt::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($receipt->id)->with(['items.purchaseOrderItem', 'purchaseOrder.items'])
                ->lockForUpdate()->firstOrFail();
            $this->assertGoodsReceiptBillable($actor, $receipt->id);

            $order = $receipt->purchaseOrder;
            $lines = [];
            foreach ($receipt->items as $grnItem) {
                $acceptedMilli = $this->quantityToMilli((string) $grnItem->accepted_quantity);
                if ($acceptedMilli <= 0) {
                    continue;
                }
                $poItem = $grnItem->purchaseOrderItem
                    ?? $order->items->firstWhere('id', $grnItem->purchase_order_item_id);
                if (! $poItem instanceof VendorPurchaseOrderItem) {
                    throw ValidationException::withMessages(['goods_receipt_id' => 'A GRN line is missing its purchase order item.']);
                }
                $orderedMilli = $this->quantityToMilli((string) $poItem->quantity);
                $discountCents = VendorAccountingService::toCents((string) $poItem->discount_amount);
                $proratedDiscount = $orderedMilli > 0
                    ? intdiv(($discountCents * $acceptedMilli) + intdiv($orderedMilli, 2), $orderedMilli)
                    : 0;

                $lines[] = [
                    'item_name' => $grnItem->item_name,
                    'quantity' => $this->quantityFromMilli($acceptedMilli),
                    'unit' => $grnItem->unit,
                    'unit_price' => (string) $poItem->unit_price,
                    'discount_amount' => VendorAccountingService::formatCents($proratedDiscount),
                    'tax_rate' => (string) $poItem->tax_rate,
                    'goods_receipt_item_id' => $grnItem->id,
                    'purchase_order_item_id' => $poItem->id,
                ];
            }
            if ($lines === []) {
                throw ValidationException::withMessages(['goods_receipt_id' => 'No accepted quantities remain to bill on this GRN.']);
            }

            return $this->createDraft($actor, [
                'vendor_id' => $receipt->vendor_id,
                'purchase_order_id' => $receipt->purchase_order_id,
                'goods_receipt_id' => $receipt->id,
                'vendor_invoice_number' => $data['vendor_invoice_number'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'additional_charges' => $data['additional_charges'] ?? '0',
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'items' => $lines,
            ], $attachmentPath);
        });
    }

    public function updateDraft(User $actor, VendorBill $bill, array $data, ?string $attachmentPath = null): VendorBill
    {
        return DB::transaction(function () use ($actor, $bill, $data, $attachmentPath): VendorBill {
            $bill = VendorBill::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->status !== 'draft' || $bill->posted_at !== null) {
                throw ValidationException::withMessages(['bill' => 'Only a draft vendor bill can be edited.']);
            }
            $vendor = Vendor::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($data['vendor_id'])->lockForUpdate()->firstOrFail();
            $this->assertLinksMatchVendor($actor, $vendor, $data);
            if (! empty($data['goods_receipt_id']) && (int) $data['goods_receipt_id'] !== (int) $bill->goods_receipt_id) {
                $this->assertGoodsReceiptBillable($actor, (int) $data['goods_receipt_id'], $bill->id);
            }

            [$items, $totals] = $this->procurement->calculateItems($data['items']);
            $items = $this->mergeLineReferences($data['items'], $items);
            $additionalCents = VendorAccountingService::toCents((string) ($data['additional_charges'] ?? '0'));
            $taxableCents = VendorAccountingService::toCents($totals['subtotal'])
                - VendorAccountingService::toCents($totals['discount_total']);
            $totalCents = VendorAccountingService::toCents($totals['grand_total']) + $additionalCents;

            $bill->update([
                'vendor_id' => $vendor->id,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'goods_receipt_id' => $data['goods_receipt_id'] ?? null,
                'vendor_invoice_number' => $data['vendor_invoice_number'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'taxable_amount' => VendorAccountingService::formatCents($taxableCents),
                'tax_amount' => $totals['tax_total'],
                'additional_charges' => VendorAccountingService::formatCents($additionalCents),
                'total_amount' => VendorAccountingService::formatCents($totalCents),
                'attachment_path' => $attachmentPath ?? $bill->attachment_path,
                'notes' => $data['notes'] ?? null,
            ]);
            $bill->items()->delete();
            $bill->items()->createMany(array_map(
                fn (array $item): array => ['restaurant_id' => $actor->restaurant_id, ...$item],
                $items,
            ));
            $this->audit($actor, $bill->restaurant_id, 'vendor_bill_draft_updated', 'vendor_bill', $bill->id, [
                'bill_number' => $bill->bill_number,
            ]);

            return $bill->load('items');
        });
    }

    public function post(User $actor, VendorBill $bill): VendorBill
    {
        return DB::transaction(function () use ($actor, $bill): VendorBill {
            $bill = VendorBill::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->status !== 'draft' || $bill->items()->count() === 0) {
                throw ValidationException::withMessages(['bill' => 'Only a complete draft bill can be posted.']);
            }
            if (VendorAccountingService::toCents((string) $bill->total_amount) <= 0) {
                throw ValidationException::withMessages(['bill' => 'A vendor bill total must be greater than zero.']);
            }
            if ($bill->goods_receipt_id) {
                $this->assertGoodsReceiptBillable($actor, (int) $bill->goods_receipt_id, $bill->id);
            }

            $bill->update([
                'status' => 'unpaid',
                'posted_by' => $actor->id,
                'posted_at' => now(),
            ]);
            $bill->refresh();
            $bill->update(['status' => $this->accounting->billStatus($bill)]);

            $this->audit($actor, $bill->restaurant_id, 'vendor_bill_posted', 'vendor_bill', $bill->id, [
                'bill_number' => $bill->bill_number,
                'total_amount' => $bill->total_amount,
            ]);

            return $bill->fresh();
        });
    }

    public function cancelDraft(User $actor, VendorBill $bill): VendorBill
    {
        return DB::transaction(function () use ($actor, $bill): VendorBill {
            $bill = VendorBill::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->status !== 'draft' || $bill->posted_at !== null || $bill->allocations()->exists()) {
                throw ValidationException::withMessages(['bill' => 'Posted financial records cannot be cancelled without an authorized reversal workflow.']);
            }
            $bill->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $this->audit($actor, $bill->restaurant_id, 'vendor_bill_cancelled', 'vendor_bill', $bill->id, [
                'bill_number' => $bill->bill_number,
            ]);

            return $bill;
        });
    }

    /**
     * @deprecated Prefer recordAllocatedPayment for multi-bill support.
     */
    public function recordPayment(User $actor, VendorBill $bill, array $data, ?string $proofPath = null): VendorPayment
    {
        return $this->recordAllocatedPayment($actor, [
            'vendor_id' => $data['vendor_id'] ?? $bill->vendor_id,
            'payment_date' => $data['payment_date'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'idempotency_key' => $data['idempotency_key'],
            'notes' => $data['notes'] ?? null,
            'allocations' => [[
                'vendor_bill_id' => $bill->id,
                'amount' => $data['amount'],
            ]],
        ], $proofPath);
    }

    public function recordAllocatedPayment(User $actor, array $data, ?string $proofPath = null): VendorPayment
    {
        return DB::transaction(function () use ($actor, $data, $proofPath): VendorPayment {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();

            $existing = VendorPayment::query()->where('restaurant_id', $actor->restaurant_id)
                ->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('allocations');
            }

            $vendor = Vendor::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($data['vendor_id'])->lockForUpdate()->firstOrFail();

            $method = (string) $data['payment_method'];
            if (! in_array($method, self::PAYMENT_METHODS, true)) {
                throw ValidationException::withMessages(['payment_method' => 'Select a supported payment method.']);
            }
            $this->assertPaymentReferences($method, $data, $proofPath);

            $amountCents = VendorAccountingService::toCents((string) $data['amount']);
            if ($amountCents <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }

            $allocations = $data['allocations'] ?? [];
            if ($allocations === []) {
                throw ValidationException::withMessages(['allocations' => 'Allocate this payment to at least one vendor bill.']);
            }

            $allocatedTotal = 0;
            $billIds = [];
            foreach ($allocations as $index => $allocation) {
                $billId = (int) ($allocation['vendor_bill_id'] ?? 0);
                $lineCents = VendorAccountingService::toCents((string) ($allocation['amount'] ?? '0'));
                if ($billId <= 0 || $lineCents <= 0) {
                    throw ValidationException::withMessages(["allocations.{$index}.amount" => 'Each allocation must be a positive amount against a bill.']);
                }
                if (isset($billIds[$billId])) {
                    throw ValidationException::withMessages(['allocations' => 'Allocate each bill only once in a payment.']);
                }
                $billIds[$billId] = true;
                $allocatedTotal += $lineCents;
            }
            if ($allocatedTotal !== $amountCents) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must equal the sum of bill allocations.']);
            }

            $payment = VendorPayment::create([
                'restaurant_id' => $actor->restaurant_id,
                'vendor_id' => $vendor->id,
                'payment_type' => 'payment',
                'payment_date' => $data['payment_date'],
                'amount' => VendorAccountingService::formatCents($amountCents),
                'payment_method' => $method,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'proof_path' => $proofPath,
                'idempotency_key' => $data['idempotency_key'],
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);
            $payment->forceFill(['payment_reference' => sprintf('VPAY%06d', $payment->id)])->save();

            foreach ($allocations as $allocation) {
                $bill = VendorBill::query()->where('restaurant_id', $actor->restaurant_id)
                    ->whereKey((int) $allocation['vendor_bill_id'])->lockForUpdate()->firstOrFail();
                if ((int) $bill->vendor_id !== (int) $vendor->id || $bill->posted_at === null || $bill->status === 'cancelled') {
                    throw ValidationException::withMessages(['allocations' => 'Select posted, unpaid bills for this vendor.']);
                }
                $lineCents = VendorAccountingService::toCents((string) $allocation['amount']);
                $outstandingCents = $this->accounting->billOutstandingCents($bill);
                if ($lineCents > $outstandingCents) {
                    throw ValidationException::withMessages([
                        'allocations' => "Payment for {$bill->bill_number} cannot exceed outstanding INR "
                            .VendorAccountingService::formatCents($outstandingCents).'.',
                    ]);
                }
                $payment->allocations()->create([
                    'restaurant_id' => $actor->restaurant_id,
                    'vendor_bill_id' => $bill->id,
                    'amount' => VendorAccountingService::formatCents($lineCents),
                ]);
                $bill->update(['status' => $this->accounting->billStatus($bill->fresh())]);
            }

            $this->audit($actor, $payment->restaurant_id, 'vendor_payment_recorded', 'vendor_payment', $payment->id, [
                'payment_reference' => $payment->payment_reference,
                'amount' => $payment->amount,
                'allocation_count' => count($allocations),
            ]);

            return $payment->load('allocations.bill');
        });
    }

    public function reversePayment(User $actor, VendorPayment $payment, string $reason): VendorPayment
    {
        return DB::transaction(function () use ($actor, $payment, $reason): VendorPayment {
            DB::table('restaurants')->where('id', $actor->restaurant_id)->lockForUpdate()->firstOrFail();
            $original = VendorPayment::query()->where('restaurant_id', $actor->restaurant_id)
                ->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($original->payment_type !== 'payment' || $original->reversal()->exists()) {
                throw ValidationException::withMessages(['payment' => 'Only an unreversed payment can be reversed.']);
            }
            if (trim($reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Provide an authorized reversal reason.']);
            }

            $reversal = VendorPayment::create([
                'restaurant_id' => $original->restaurant_id,
                'vendor_id' => $original->vendor_id,
                'payment_type' => 'reversal',
                'reverses_payment_id' => $original->id,
                'payment_date' => today(),
                'amount' => $original->amount,
                'payment_method' => $original->payment_method,
                'transaction_reference' => $original->transaction_reference,
                'notes' => $reason,
                'recorded_by' => $actor->id,
            ]);
            $reversal->forceFill(['payment_reference' => sprintf('VREV%06d', $reversal->id)])->save();
            foreach ($original->allocations as $allocation) {
                $bill = VendorBill::query()->where('restaurant_id', $original->restaurant_id)
                    ->whereKey($allocation->vendor_bill_id)->lockForUpdate()->firstOrFail();
                $bill->update(['status' => $this->accounting->billStatus($bill->fresh())]);
            }
            $this->audit($actor, $original->restaurant_id, 'vendor_payment_reversed', 'vendor_payment', $original->id, [
                'reversal_id' => $reversal->id,
                'reason' => $reason,
            ]);

            return $reversal;
        });
    }

    public function refreshBillStatus(VendorBill $bill): VendorBill
    {
        if ($bill->posted_at === null || $bill->status === 'cancelled' || $bill->status === 'draft') {
            return $bill;
        }
        $bill->update(['status' => $this->accounting->billStatus($bill)]);

        return $bill->fresh();
    }

    private function assertGoodsReceiptBillable(User $actor, int $goodsReceiptId, ?int $exceptBillId = null): void
    {
        $exists = VendorBill::query()
            ->where('restaurant_id', $actor->restaurant_id)
            ->where('goods_receipt_id', $goodsReceiptId)
            ->whereNotIn('status', ['cancelled'])
            ->when($exceptBillId, fn ($q) => $q->where('id', '!=', $exceptBillId))
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'goods_receipt_id' => 'This goods receipt already has a vendor bill. Partial GRNs must be billed separately per receipt.',
            ]);
        }

        $grnItems = VendorGoodsReceiptItem::query()
            ->where('restaurant_id', $actor->restaurant_id)
            ->where('goods_receipt_id', $goodsReceiptId)
            ->pluck('id');
        if ($grnItems->isNotEmpty()) {
            $alreadyBilled = DB::table('vendor_bill_items as items')
                ->join('vendor_bills as bills', 'bills.id', '=', 'items.vendor_bill_id')
                ->where('items.restaurant_id', $actor->restaurant_id)
                ->whereIn('items.goods_receipt_item_id', $grnItems->all())
                ->whereNotIn('bills.status', ['cancelled'])
                ->when($exceptBillId, fn ($q) => $q->where('bills.id', '!=', $exceptBillId))
                ->exists();
            if ($alreadyBilled) {
                throw ValidationException::withMessages([
                    'goods_receipt_id' => 'Accepted quantities on this GRN are already billed.',
                ]);
            }
        }
    }

    private function assertPaymentReferences(string $method, array $data, ?string $proofPath): void
    {
        $reference = trim((string) ($data['transaction_reference'] ?? ''));
        if (in_array($method, ['upi', 'bank_transfer'], true) && $reference === '') {
            throw ValidationException::withMessages([
                'transaction_reference' => 'Enter the UPI/bank transaction reference after verifying the transfer.',
            ]);
        }
        if ($method === 'cheque' && $reference === '') {
            throw ValidationException::withMessages([
                'transaction_reference' => 'Enter the cheque number.',
            ]);
        }
        if ($method === 'cash' && ($proofPath || $reference !== '')) {
            // Cash may optionally carry a note reference, but proof is never required.
        }
    }

    /**
     * @param  list<array<string, mixed>>  $submitted
     * @param  list<array<string, mixed>>  $calculated
     * @return list<array<string, mixed>>
     */
    private function mergeLineReferences(array $submitted, array $calculated): array
    {
        foreach ($calculated as $index => $item) {
            $source = $submitted[$index] ?? [];
            $calculated[$index]['goods_receipt_item_id'] = $source['goods_receipt_item_id'] ?? null;
            $calculated[$index]['purchase_order_item_id'] = $source['purchase_order_item_id'] ?? null;
        }

        return $calculated;
    }

    private function assertLinksMatchVendor(User $actor, Vendor $vendor, array $data): void
    {
        if (! empty($data['purchase_order_id'])) {
            $orderMatches = VendorPurchaseOrder::query()->where('restaurant_id', $actor->restaurant_id)
                ->where('vendor_id', $vendor->id)->whereKey($data['purchase_order_id'])->exists();
            if (! $orderMatches) {
                throw ValidationException::withMessages(['purchase_order_id' => 'Select a purchase order for this vendor.']);
            }
        }
        if (! empty($data['goods_receipt_id'])) {
            $receiptMatches = VendorGoodsReceipt::query()->where('restaurant_id', $actor->restaurant_id)
                ->where('vendor_id', $vendor->id)->whereKey($data['goods_receipt_id'])->exists();
            if (! $receiptMatches) {
                throw ValidationException::withMessages(['goods_receipt_id' => 'Select a goods receipt for this vendor.']);
            }
        }
    }

    private function quantityToMilli(string $quantity): int
    {
        if (! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/', $quantity)) {
            throw ValidationException::withMessages(['items' => 'Invalid quantity.']);
        }
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '0');

        return ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0');
    }

    private function quantityFromMilli(int $quantityMilli): string
    {
        return intdiv($quantityMilli, 1000).'.'.str_pad((string) ($quantityMilli % 1000), 3, '0', STR_PAD_LEFT);
    }

    private function audit(User $owner, int $restaurantId, string $action, string $targetType, int $targetId, array $details): void
    {
        $admin = request()->attributes->get('restaurant_admin_access_admin');
        $superAdmin = $admin instanceof SuperAdmin ? $admin : null;
        RestaurantAuditLog::create([
            'actor_id' => $superAdmin?->id,
            'actor_type' => $superAdmin ? 'super_admin' : 'restaurant_owner',
            'restaurant_id' => $restaurantId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $superAdmin ? $details + ['admin_id' => $superAdmin->id] : $details + ['owner_id' => $owner->id],
        ]);
    }
}
