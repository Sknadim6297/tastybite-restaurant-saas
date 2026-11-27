<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\VendorBill;
use App\Models\VendorPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VendorAccountingService
{
    public function balancesForRestaurant(int $restaurantId): array
    {
        $vendorIds = Vendor::query()->where('restaurant_id', $restaurantId)->pluck('id')->all();
        $balances = array_fill_keys($vendorIds, 0);
        if ($vendorIds === []) {
            return $balances;
        }

        $billTotals = VendorBill::query()
            ->where('restaurant_id', $restaurantId)
            ->whereIn('vendor_id', $vendorIds)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->selectRaw('vendor_id, SUM(total_amount) as total')
            ->groupBy('vendor_id')
            ->pluck('total', 'vendor_id');

        foreach ($billTotals as $vendorId => $total) {
            $balances[(int) $vendorId] += self::toCents((string) $total);
        }

        $adjustments = DB::table('vendor_financial_adjustments')
            ->where('restaurant_id', $restaurantId)
            ->whereIn('vendor_id', $vendorIds)
            ->selectRaw('vendor_id, entry_type, SUM(amount) as total')
            ->groupBy('vendor_id', 'entry_type')
            ->get();

        foreach ($adjustments as $adjustment) {
            $sign = $adjustment->entry_type === 'opening_payable' ? 1 : -1;
            $balances[(int) $adjustment->vendor_id] += $sign * self::toCents((string) $adjustment->total);
        }

        $allocations = DB::table('vendor_payment_allocations as allocation')
            ->join('vendor_payments as payment', 'payment.id', '=', 'allocation.vendor_payment_id')
            ->where('allocation.restaurant_id', $restaurantId)
            ->where('payment.payment_type', 'payment')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('vendor_payments as reversal')
                    ->whereColumn('reversal.reverses_payment_id', 'payment.id');
            })
            ->selectRaw('payment.vendor_id, SUM(allocation.amount) as total')
            ->groupBy('payment.vendor_id')
            ->get();

        foreach ($allocations as $allocation) {
            $balances[(int) $allocation->vendor_id] -= self::toCents((string) $allocation->total);
        }

        return $balances;
    }

    public function billPaidCents(VendorBill $bill): int
    {
        $total = DB::table('vendor_payment_allocations as allocation')
            ->join('vendor_payments as payment', 'payment.id', '=', 'allocation.vendor_payment_id')
            ->where('allocation.restaurant_id', $bill->restaurant_id)
            ->where('allocation.vendor_bill_id', $bill->id)
            ->where('payment.payment_type', 'payment')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('vendor_payments as reversal')
                    ->whereColumn('reversal.reverses_payment_id', 'payment.id');
            })
            ->sum('allocation.amount');

        return self::toCents((string) $total);
    }

    public function paidCentsForVendor(Vendor $vendor): int
    {
        $total = DB::table('vendor_payment_allocations as allocation')
            ->join('vendor_payments as payment', 'payment.id', '=', 'allocation.vendor_payment_id')
            ->where('allocation.restaurant_id', $vendor->restaurant_id)
            ->where('payment.vendor_id', $vendor->id)
            ->where('payment.payment_type', 'payment')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('vendor_payments as reversal')
                    ->whereColumn('reversal.reverses_payment_id', 'payment.id');
            })
            ->sum('allocation.amount');

        return self::toCents((string) $total);
    }

    public function billOutstandingCents(VendorBill $bill): int
    {
        return max(0, self::toCents((string) $bill->total_amount) - $this->billPaidCents($bill));
    }

    public function billStatus(VendorBill $bill): string
    {
        if ($bill->status === 'draft' || $bill->status === 'cancelled') {
            return $bill->status;
        }

        $outstanding = $this->billOutstandingCents($bill);
        if ($outstanding === 0) {
            return 'paid';
        }
        if ($bill->due_date?->isBefore(today()) ?? false) {
            return 'overdue';
        }

        return $outstanding < self::toCents((string) $bill->total_amount)
            ? 'partially_paid'
            : 'unpaid';
    }

    public function billPaymentsThisMonthCents(int $restaurantId): int
    {
        $start = now(config('app.timezone'))->startOfMonth()->toDateString();
        $end = now(config('app.timezone'))->endOfMonth()->toDateString();
        $amount = DB::table('vendor_payments as payment')
            ->where('payment.restaurant_id', $restaurantId)
            ->where('payment.payment_type', 'payment')
            ->whereBetween('payment.payment_date', [$start, $end])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('vendor_payments as reversal')
                    ->whereColumn('reversal.reverses_payment_id', 'payment.id');
            })
            ->sum('payment.amount');

        return self::toCents((string) $amount);
    }

    public function totalPaidCents(int $restaurantId): int
    {
        $amount = DB::table('vendor_payments as payment')
            ->where('payment.restaurant_id', $restaurantId)
            ->where('payment.payment_type', 'payment')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('vendor_payments as reversal')
                    ->whereColumn('reversal.reverses_payment_id', 'payment.id');
            })
            ->sum('payment.amount');

        return self::toCents((string) $amount);
    }

    public function totalPostedBillsCents(int $restaurantId): int
    {
        $total = VendorBill::query()
            ->where('restaurant_id', $restaurantId)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->sum('total_amount');

        return self::toCents((string) $total);
    }

    /**
     * @return array{not_due:int, days_1_30:int, days_31_60:int, days_61_90:int, days_90_plus:int}
     */
    public function agingBucketsCents(int $restaurantId, ?int $vendorId = null): array
    {
        $buckets = [
            'not_due' => 0,
            'days_1_30' => 0,
            'days_31_60' => 0,
            'days_61_90' => 0,
            'days_90_plus' => 0,
        ];

        $bills = VendorBill::query()
            ->where('restaurant_id', $restaurantId)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
            ->when($vendorId, fn ($q) => $q->where('vendor_id', $vendorId))
            ->get();

        $today = CarbonImmutable::today();
        foreach ($bills as $bill) {
            $outstanding = $this->billOutstandingCents($bill);
            if ($outstanding <= 0) {
                continue;
            }
            if ($bill->due_date === null || ! $bill->due_date->isBefore($today)) {
                $buckets['not_due'] += $outstanding;

                continue;
            }
            $days = $bill->due_date->diffInDays($today);
            if ($days <= 30) {
                $buckets['days_1_30'] += $outstanding;
            } elseif ($days <= 60) {
                $buckets['days_31_60'] += $outstanding;
            } elseif ($days <= 90) {
                $buckets['days_61_90'] += $outstanding;
            } else {
                $buckets['days_90_plus'] += $outstanding;
            }
        }

        return $buckets;
    }

    /**
     * Date-wise vendor ledger with running payable balance.
     *
     * @return array{opening_cents:int, closing_cents:int, entries:list<array<string, mixed>>}
     */
    public function ledgerForVendor(Vendor $vendor, string $fromDate, string $toDate): array
    {
        $openingCents = $this->balanceAsOf($vendor, CarbonImmutable::parse($fromDate)->subDay()->toDateString());

        $entries = [];

        $adjustments = DB::table('vendor_financial_adjustments')
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereBetween('entry_date', [$fromDate, $toDate])
            ->orderBy('entry_date')->orderBy('id')
            ->get();
        foreach ($adjustments as $adjustment) {
            $cents = self::toCents((string) $adjustment->amount);
            $signed = $adjustment->entry_type === 'opening_payable' ? $cents : -$cents;
            $entries[] = [
                'date' => (string) $adjustment->entry_date,
                'type' => 'adjustment',
                'reference' => $adjustment->adjustment_reference,
                'description' => $adjustment->description,
                'debit_cents' => $signed > 0 ? $signed : 0,
                'credit_cents' => $signed < 0 ? abs($signed) : 0,
                'signed_cents' => $signed,
                'source_type' => 'vendor_financial_adjustment',
                'source_id' => (int) $adjustment->id,
            ];
        }

        $bills = VendorBill::query()
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereDate('invoice_date', '>=', $fromDate)
            ->whereDate('invoice_date', '<=', $toDate)
            ->orderBy('invoice_date')->orderBy('id')
            ->get();
        foreach ($bills as $bill) {
            $cents = self::toCents((string) $bill->total_amount);
            $entries[] = [
                'date' => $bill->invoice_date?->toDateString(),
                'type' => 'bill',
                'reference' => $bill->bill_number,
                'description' => 'Purchase bill'.($bill->vendor_invoice_number ? ' · Inv '.$bill->vendor_invoice_number : ''),
                'debit_cents' => $cents,
                'credit_cents' => 0,
                'signed_cents' => $cents,
                'source_type' => 'vendor_bill',
                'source_id' => $bill->id,
            ];
        }

        $payments = VendorPayment::query()
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereDate('payment_date', '>=', $fromDate)
            ->whereDate('payment_date', '<=', $toDate)
            ->orderBy('payment_date')->orderBy('id')
            ->get();
        foreach ($payments as $payment) {
            $cents = self::toCents((string) $payment->amount);
            if ($payment->payment_type === 'payment') {
                $entries[] = [
                    'date' => $payment->payment_date?->toDateString(),
                    'type' => 'payment',
                    'reference' => $payment->payment_reference,
                    'description' => 'Vendor payment ('.str_replace('_', ' ', $payment->payment_method).')',
                    'debit_cents' => 0,
                    'credit_cents' => $cents,
                    'signed_cents' => -$cents,
                    'source_type' => 'vendor_payment',
                    'source_id' => $payment->id,
                ];
            } else {
                $entries[] = [
                    'date' => $payment->payment_date?->toDateString(),
                    'type' => 'reversal',
                    'reference' => $payment->payment_reference,
                    'description' => 'Payment reversal'.($payment->notes ? ': '.$payment->notes : ''),
                    'debit_cents' => $cents,
                    'credit_cents' => 0,
                    'signed_cents' => $cents,
                    'source_type' => 'vendor_payment',
                    'source_id' => $payment->id,
                ];
            }
        }

        usort($entries, static function (array $a, array $b): int {
            return [$a['date'], $a['source_type'], $a['source_id']] <=> [$b['date'], $b['source_type'], $b['source_id']];
        });

        $running = $openingCents;
        foreach ($entries as &$entry) {
            $running += $entry['signed_cents'];
            $entry['balance_cents'] = $running;
            $entry['debit'] = self::formatCents($entry['debit_cents']);
            $entry['credit'] = self::formatCents($entry['credit_cents']);
            $entry['balance'] = self::formatCents($running);
        }
        unset($entry);

        return [
            'opening_cents' => $openingCents,
            'opening' => self::formatCents($openingCents),
            'closing_cents' => $running,
            'closing' => self::formatCents($running),
            'entries' => $entries,
        ];
    }

    public function balanceAsOf(Vendor $vendor, string $asOfDate): int
    {
        $cents = 0;

        $adj = DB::table('vendor_financial_adjustments')
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereDate('entry_date', '<=', $asOfDate)
            ->selectRaw('entry_type, SUM(amount) as total')
            ->groupBy('entry_type')
            ->get();
        foreach ($adj as $row) {
            $sign = $row->entry_type === 'opening_payable' ? 1 : -1;
            $cents += $sign * self::toCents((string) $row->total);
        }

        $bills = VendorBill::query()
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereNotNull('posted_at')
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->whereDate('invoice_date', '<=', $asOfDate)
            ->sum('total_amount');
        $cents += self::toCents((string) $bills);

        $payments = VendorPayment::query()
            ->where('restaurant_id', $vendor->restaurant_id)
            ->where('vendor_id', $vendor->id)
            ->whereDate('payment_date', '<=', $asOfDate)
            ->get();
        foreach ($payments as $payment) {
            $amount = self::toCents((string) $payment->amount);
            $cents += $payment->payment_type === 'payment' ? -$amount : $amount;
        }

        return $cents;
    }

    /**
     * @return Collection<int, array{vendor:Vendor, balance_cents:int, balance:string}>
     */
    public function vendorOutstandingRows(int $restaurantId): Collection
    {
        $balances = $this->balancesForRestaurant($restaurantId);
        $vendors = Vendor::query()->where('restaurant_id', $restaurantId)->orderBy('name')->get()->keyBy('id');

        return collect($balances)
            ->filter(fn (int $cents): bool => $cents > 0)
            ->map(fn (int $cents, int $vendorId): array => [
                'vendor' => $vendors->get($vendorId),
                'balance_cents' => $cents,
                'balance' => self::formatCents($cents),
            ])
            ->filter(fn (array $row): bool => $row['vendor'] !== null)
            ->sortByDesc('balance_cents')
            ->values();
    }

    public static function toCents(string $amount): int
    {
        if (! preg_match('/^-?\d{1,10}(?:\.\d{1,2})?$/', $amount)) {
            throw new \InvalidArgumentException('Invalid vendor amount.');
        }
        $negative = str_starts_with($amount, '-');
        $amount = ltrim($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');
        $cents = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return $negative ? -$cents : $cents;
    }

    public static function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
