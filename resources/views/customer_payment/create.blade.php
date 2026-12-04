<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Receive Customer Payment') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Receive Customer Payment</h4>

        <a href="{{ route('customer-payment.index') }}"
           class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>New Customer Payment</strong>
        </div>

        <div class="card-body">

            <form action="{{ route('customer-payment.store') }}"
                  method="POST">

                @csrf

                @include('customer_payment._form')

                <hr>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Save Payment
                </button>

                <a href="{{ route('customer-payment.index') }}"
                   class="btn btn-light">
                    Cancel
                </a>

            </form>

        </div>
    </div>

</div>

</x-app-layout>