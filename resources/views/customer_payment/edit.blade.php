@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Update Customer Payment</h4>

        <a href="{{ route('customer-payment.show', $payment->id) }}"
           class="btn btn-secondary">
            Back
        </a>
    </div>

    @if($payment->allocations->isNotEmpty())
        <div class="alert alert-warning">
            <strong>Notice:</strong>
            এই Payment থেকে
            {{ number_format($payment->allocations->sum('amount'), 2) }}
            টাকা ইতোমধ্যে Invoice-এ বরাদ্দ আছে।

            Customer পরিবর্তন করা যাবে না, এবং সরাসরি Invoice নির্বাচন করা যাবে না।
            বরাদ্দকৃত টাকার চেয়ে কম Amount দেওয়া যাবে না।
        </div>
    @endif

    <div class="card">

        <div class="card-header">
            <strong>Edit Payment #{{ $payment->id }}</strong>
        </div>

        <div class="card-body">

            <form action="{{ route('customer-payment.update', $payment->id) }}"
                  method="POST">

                @csrf
                @method('PUT')

                @include('customer_payment._form')

                <hr>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Payment
                </button>

                <a href="{{ route('customer-payment.index') }}"
                   class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>

    </div>

</div>
@endsection