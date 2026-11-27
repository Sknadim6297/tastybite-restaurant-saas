@extends('layouts.restaurant-admin')

@section('title', $bill->exists ? 'Edit Vendor Bill' : 'Create Vendor Bill')
@section('section', 'Vendor Management')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">Accounts payable</span><h1>{{ $bill->exists ? 'Edit draft bill' : 'Create vendor bill' }}</h1><p>Bill accepted GRN quantities only. Inventory is not increased when this bill is saved.</p></div>
    </div>
    <section class="panel-card">
        <form method="POST" action="{{ $bill->exists ? route('restaurant.vendors.bills.update', $bill) : route('restaurant.vendors.bills.store') }}" enctype="multipart/form-data" class="form-grid">
            @csrf
            @if($bill->exists) @method('PUT') @endif
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div class="form-field">
                <label for="vendor_id">Vendor</label>
                <select id="vendor_id" name="vendor_id" required>
                    <option value="">Select vendor</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected((string) old('vendor_id', $selectedVendorId) === (string) $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
                @error('vendor_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field">
                <label for="goods_receipt_id">Goods receipt (recommended)</label>
                <select id="goods_receipt_id" name="goods_receipt_id">
                    <option value="">Manual bill lines</option>
                    @foreach($receipts as $grn)
                        <option value="{{ $grn->id }}" @selected((string) old('goods_receipt_id', $selectedReceiptId) === (string) $grn->id)>{{ $grn->grn_number }} · {{ $grn->vendor?->name }} · {{ $grn->received_date?->format('Y-m-d') }}</option>
                    @endforeach
                </select>
                @error('goods_receipt_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-field">
                <label for="vendor_invoice_number">Vendor invoice number</label>
                <input id="vendor_invoice_number" type="text" name="vendor_invoice_number" value="{{ old('vendor_invoice_number', $bill->vendor_invoice_number) }}">
            </div>
            <div class="form-field">
                <label for="invoice_date">Invoice date</label>
                <input id="invoice_date" type="date" name="invoice_date" value="{{ old('invoice_date', optional($bill->invoice_date)->format('Y-m-d') ?? today()->toDateString()) }}" required>
            </div>
            <div class="form-field">
                <label for="due_date">Payment due date</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', optional($bill->due_date)->format('Y-m-d')) }}">
            </div>
            <div class="form-field">
                <label for="payment_terms">Payment terms</label>
                <input id="payment_terms" type="text" name="payment_terms" value="{{ old('payment_terms', $bill->payment_terms) }}" placeholder="Net 15 / COD">
            </div>
            <div class="form-field">
                <label for="additional_charges">Additional charges</label>
                <input id="additional_charges" type="number" step="0.01" min="0" name="additional_charges" value="{{ old('additional_charges', $bill->additional_charges ?? '0.00') }}">
            </div>
            <div class="form-field">
                <label for="attachment">Invoice attachment</label>
                <input id="attachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="form-field form-field-full">
                <label for="notes">Remarks</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes', $bill->notes) }}</textarea>
            </div>

            @if(! $selectedReceiptId)
                <div class="form-field form-field-full">
                    <h2>Bill lines</h2>
                    <div class="table-shell"><table class="data-table" id="bill-lines">
                        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Unit price</th><th>Discount</th><th>Tax %</th></tr></thead>
                        <tbody>
                        @php $rows = old('items', $items->count() ? $items->toArray() : [['item_name'=>'','quantity'=>'','unit'=>'','unit_price'=>'','discount_amount'=>'0','tax_rate'=>'0']]); @endphp
                        @foreach($rows as $i => $row)
                            <tr>
                                <td><input name="items[{{ $i }}][item_name]" value="{{ $row['item_name'] ?? '' }}" required></td>
                                <td><input type="number" step="0.001" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? '' }}" required></td>
                                <td><input name="items[{{ $i }}][unit]" value="{{ $row['unit'] ?? '' }}" required></td>
                                <td><input type="number" step="0.01" name="items[{{ $i }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}" required></td>
                                <td><input type="number" step="0.01" name="items[{{ $i }}][discount_amount]" value="{{ $row['discount_amount'] ?? '0' }}"></td>
                                <td><input type="number" step="0.01" name="items[{{ $i }}][tax_rate]" value="{{ $row['tax_rate'] ?? '0' }}"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    @error('items')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            @else
                <div class="form-field form-field-full">
                    <p>Lines will be taken from accepted quantities on <strong>{{ $receipt?->grn_number }}</strong>. Rejected quantities are excluded.</p>
                </div>
            @endif

            <div class="form-field"><button class="button button-primary" type="submit">Save draft bill</button></div>
        </form>
    </section>
@endsection
