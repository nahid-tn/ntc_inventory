
@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h4>Customer Payment Details</h4>

        <div>
            <a href="{{ route('customer-payment.edit', $payment->id) }}"
               class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit
            </a>

            <a href="{{ route('customer-payment.index') }}"
               class="btn btn-secondary">
                Back
            </a>
        </div>

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @php
        $allocatedAmount = (float) $payment->allocations->sum('amount');

        $remainingAdvance = max(
            0,
            round((float) $payment->amount - $allocatedAmount, 2)
        );
    @endphp

    {{-- Payment Information --}}
    <div class="card mb-3">

        <div class="card-header">
            <strong>Payment Information</strong>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Payment ID</small>
                    <h6>#{{ $payment->id }}</h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Received Date</small>
                    <h6>
                        {{ \Illuminate\Support\Carbon::parse($payment->received_date)->format('d-m-Y') }}
                    </h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Customer</small>
                    <h6>
                        {{ $payment->customer->customer_name ?? 'N/A' }}
                    </h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Mobile</small>
                    <h6>
                        {{ $payment->customer->mobile ?? '-' }}
                    </h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Payment Type</small>
                    <h6>
                        @if($payment->sale_id)
                            <span class="badge bg-primary">
                                Direct Invoice Payment
                            </span>
                        @else
                            <span class="badge bg-warning text-dark">
                                Customer Advance
                            </span>
                        @endif
                    </h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Invoice</small>
                    <h6>
                        @if($payment->sale)
                            {{ $payment->sale->invoice_no ?? 'INV-'.$payment->sale_id }}
                        @else
                            Not Linked
                        @endif
                    </h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Payment Method</small>
                    <h6>{{ $payment->received_method ?? '-' }}</h6>
                </div>

                <div class="col-md-3 mb-3">
                    <small class="text-muted">Tracking Number</small>
                    <h6>{{ $payment->tracking_no ?? '-' }}</h6>
                </div>

            </div>

        </div>

    </div>

    {{-- Amount Summary --}}
    <div class="row mb-3">

        <div class="col-md-4 mb-2">
            <div class="card border-primary">
                <div class="card-body">
                    <small class="text-muted">Total Received</small>
                    <h4 class="text-primary">
                        {{ number_format($payment->amount, 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-2">
            <div class="card border-info">
                <div class="card-body">
                    <small class="text-muted">Allocated Amount</small>
                    <h4 class="text-info">
                        {{ number_format($allocatedAmount, 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-2">
            <div class="card border-success">
                <div class="card-body">
                    <small class="text-muted">Remaining Advance</small>
                    <h4 class="text-success">
                        {{ number_format($remainingAdvance, 2) }}
                    </h4>
                </div>
            </div>
        </div>

    </div>

    {{-- Allocation List --}}
    @if(!$payment->sale_id)

        <div class="card mb-3">

            <div class="card-header d-flex justify-content-between">
                <strong>Invoice Allocation History</strong>
                <span class="badge bg-info">
                    {{ $payment->allocations->count() }} Allocation(s)
                </span>
            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-striped mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Invoice No.</th>
                            <th>Invoice Date</th>
                            <th class="text-end">Allocated Amount</th>
                            <th width="100">Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($payment->allocations as $allocation)

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ $allocation->sale->invoice_no
                                        ?? 'INV-'.$allocation->sale_id }}
                                </td>

                                <td>
                                    @if($allocation->sale?->sale_date)
                                        {{ \Illuminate\Support\Carbon::parse(
                                            $allocation->sale->sale_date
                                        )->format('d-m-Y') }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <td class="text-end">
                                    {{ number_format($allocation->amount, 2) }}
                                </td>

                                <td>
                                    <form action="{{ route(
                                        'customer-payment.delete-allocation',
                                        $allocation->id
                                    ) }}"
                                    method="POST"
                                    onsubmit="return confirm('এই Allocation বাতিল করবেন?')">

                                        @csrf
                                        @method('DELETE')

                                        <button class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                            Remove
                                        </button>

                                    </form>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center">
                                    No Allocation Found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

        {{-- Allocate Advance --}}
        @if($remainingAdvance > 0)

            <div class="card mb-3">

                <div class="card-header">
                    <strong>Allocate Advance To Invoice</strong>
                </div>

                <div class="card-body">

                    <form action="{{ route(
                        'customer-payment.allocate-advance',
                        $payment->id
                    ) }}"
                    method="POST">

                        @csrf

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label>Select Invoice *</label>

                                <select name="sale_id"
                                        id="allocation_sale_id"
                                        class="form-control"
                                        required>

                                    <option value="">Select Invoice</option>

                                </select>

                                @error('sale_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Allocation Amount *</label>

                                <input type="number"
                                       name="amount"
                                       class="form-control"
                                       step="0.01"
                                       min="0.01"
                                       max="{{ $remainingAdvance }}"
                                       required>

                                <small class="text-muted">
                                    Maximum:
                                    {{ number_format($remainingAdvance, 2) }}
                                </small>

                                @error('amount')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="col-md-2 mb-3 d-flex align-items-end">
                                <button class="btn btn-success w-100">
                                    Allocate
                                </button>
                            </div>

                        </div>

                    </form>

                </div>

            </div>

        @endif

    @endif

    {{-- Delete Payment --}}
    <div class="card border-danger">

        <div class="card-body d-flex justify-content-between align-items-center">

            <div>
                <strong>Delete Payment</strong>
                <p class="text-muted mb-0">
                    Payment ডিলিট করলে এর সব Allocation-ও ডিলিট হবে।
                </p>
            </div>

            <form action="{{ route('customer-payment.destroy', $payment->id) }}"
                  method="POST"
                  onsubmit="return confirm('এই Payment এবং এর সব Allocation স্থায়ীভাবে Delete করবেন?')">

                @csrf
                @method('DELETE')

                <button class="btn btn-danger">
                    <i class="fas fa-trash"></i>
                    Delete Payment
                </button>

            </form>

        </div>

    </div>

</div>

@if(!$payment->sale_id && $remainingAdvance > 0)

<script>
document.addEventListener('DOMContentLoaded', function () {

    const invoiceSelect = document.getElementById('allocation_sale_id');

    const customerId = @json($payment->customer_id);

    const url = @json(url('customer-payment/customer'));

    fetch(url + '/' + customerId + '/invoices')
        .then(response => response.json())
        .then(invoices => {

            invoices.forEach(invoice => {

                const option = document.createElement('option');

                option.value = invoice.id;

                option.textContent =
                    invoice.invoice_no +
                    ' | Date: ' + invoice.date +
                    ' | Due: ' + Number(invoice.due_amount).toFixed(2);

                invoiceSelect.appendChild(option);
            });

        })
        .catch(error => {
            console.error(error);
            alert('Invoice list load করা যায়নি।');
        });

});
</script>

@endif

@endsection
