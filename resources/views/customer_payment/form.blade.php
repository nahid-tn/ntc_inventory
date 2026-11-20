@php
    $isEdit = isset($payment);

    $selectedCustomerId = old(
        'customer_id',
        $payment->customer_id ?? ''
    );

    $selectedCustomerName = old(
        'customer_name',
        $payment->customer->customer_name ?? ''
    );

    $selectedSaleId = old(
        'sale_id',
        $payment->sale_id ?? ''
    );

    $selectedMethod = old(
        'received_method',
        $payment->received_method ?? ''
    );
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $isEdit
        ? route('customer-payment.update', $payment->id)
        : route('customer-payment.store') }}"
      method="POST">

    @csrf

    @if($isEdit)
        @method('PUT')
    @endif

    <div class="row mb-3">

        <div class="col-md-6">
            <label class="form-label">
                Customer <span class="text-danger">*</span>
            </label>

            <input type="text"
                   id="customer_name"
                   name="customer_name"
                   class="form-control"
                   value="{{ $selectedCustomerName }}"
                   placeholder="Type customer name..."
                   autocomplete="off"
                   required>

            <input type="hidden"
                   id="customer_id"
                   name="customer_id"
                   value="{{ $selectedCustomerId }}">
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Sales Invoice (Optional)
            </label>

            <select name="sale_id"
                    id="sale_id"
                    class="form-control">

                <option value="">-- Without Invoice --</option>

                @if($isEdit && $payment->sale)
                    <option value="{{ $payment->sale_id }}" selected>
                        {{ $payment->sale->invoice_no }}
                    </option>
                @endif

            </select>

            <small class="text-muted">
                Invoice ছাড়া পেমেন্ট নিলে সেটি Customer-এর Unallocated Payment হিসেবে থাকবে।
            </small>
        </div>

    </div>

    <div id="invoice_result"
         class="alert alert-info"
         style="display:none;">

        <h5>Invoice Information</h5>

        <div class="row">
            <div class="col-md-4">
                Invoice:
                <strong id="res_invoice_no"></strong>
            </div>

            <div class="col-md-4">
                Date:
                <strong id="res_invoice_date"></strong>
            </div>

            <div class="col-md-4">
                Total:
                <strong id="res_total"></strong>
            </div>

            <div class="col-md-4">
                Paid:
                <strong id="res_paid"></strong>
            </div>

            <div class="col-md-4">
                Due:
                <strong id="res_due"></strong>
            </div>
        </div>

        <hr>

        <strong>Previous Payments:</strong>

        <ul id="res_payments" class="mb-0"></ul>
    </div>

    <div class="row mb-3">

        <div class="col-md-4">
            <label class="form-label">
                Amount <span class="text-danger">*</span>
            </label>

            <input type="number"
                   step="0.01"
                   min="0.01"
                   name="amount"
                   class="form-control"
                   value="{{ old('amount', $payment->amount ?? '') }}"
                   required>
        </div>

        <div class="col-md-4">
            <label class="form-label">
                Payment Method <span class="text-danger">*</span>
            </label>

            <select name="received_method"
                    id="received_method"
                    class="form-control"
                    required>

                <option value="">-- Select Method --</option>

                @foreach(['Cash', 'Cheque', 'Bank', 'Mobile Banking'] as $method)
                    <option value="{{ $method }}"
                        {{ $selectedMethod == $method ? 'selected' : '' }}>
                        {{ $method }}
                    </option>
                @endforeach

            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label"> Payment Date <span class="text-danger">*</span></label>
            <input type="date" name="received_date" class="form-control" value="{{ old( 'received_date', isset($payment) ? $payment->received_date->format('Y-m-d'): date('Y-m-d')) }}" required>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Note (নোট) Optional</label>
        <input type="text" name="tracking_no" class="form-control" value="{{ old('tracking_no', $payment->tracking_no ?? '') }}" placeholder="Enter cheque or transaction number">
    </div>
    <button type="submit" class="btn btn-primary"> {{ $isEdit ? 'Update Payment' : 'Save Payment' }} </button>
    <a href="{{ route('customer-payment.index') }}" class="btn btn-secondary"> Back </a>
</form>