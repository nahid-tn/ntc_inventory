<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Customer Payment List
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

            <div class="card shadow-sm">

                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>Customer Payment History</h5>
                </div>

                <div class="card-body">

                    {{-- Search --}}
                    <form method="GET" action="{{ route('customer-payment.index') }}" class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('customer-payment.create') }}" class="btn btn-primary">+ Receive Payment</a>
                        </div>
                        
                        {{-- <div class="col-md-3 mb-2">
                            <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Customer / Mobile / Invoice">
                        </div> --}}
                        <div class="col-md-3 mb-2 position-relative">
                            <input type="text" name="search" id="paymentSearch" class="form-control" value="{{ request('search') }}" placeholder="Customer / Mobile / Invoice" autocomplete="off">
                            <div id="paymentSearchSuggestions" class="list-group position-absolute w-100 shadow" style="z-index: 9999; display:none; max-height:300px; overflow-y:auto;">
                        </div>
                    </div>
                        <div class="col-md-2 mb-2">
                            <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                        </div>

                        <div class="col-md-2 mb-2">
                            <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                        </div>

                        <div class="col-md-2 mb-2">
                            <button type="submit" class="btn btn-success"> Search </button>
                            <a href="{{ route('customer-payment.index') }}" class="btn btn-secondary"> Reset </a>
                        </div>
                        

                    </form>

                    <div class="alert alert-info">
                        <strong>Current Page Total:</strong>
                        {{ number_format($payments->sum('amount'), 2) }} টাকা

                        <span class="mx-3">|</span>

                        <strong>Filtered Total:</strong>
                        {{ number_format($totalReceived, 2) }} টাকা
                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped">

                            <thead class="table-dark">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th style="width: 10%">Date</th>
                                    <th>Customer</th>
                                    <th>Mobile</th>
                                    <th>Invoice</th>
                                    <th>Payment Method</th>
                                    <th>Tracking No.</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-center" style="width: 15%;">Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($payments as $index => $payment)

                                    <tr>

                                        <td class="text-center align-middle">
                                            {{ $payments->firstItem() + $index }}
                                        </td>

                                        <td class="align-middle">
                                            {{ $payment->received_date?->format('d-m-Y') }}
                                        </td>

                                        <td class="align-middle">
                                            {{ $payment->customer->customer_name ?? 'N/A' }}
                                        </td>

                                        <td class="align-middle">
                                            {{ $payment->customer->mobile ?? '' }}
                                        </td>

                                        <td class="align-middle">
                                            @if($payment->sale)
                                                {{ $payment->sale->invoice_no }}
                                            @else
                                                <span class="badge bg-warning text-dark">
                                                    Without Invoice
                                                </span>
                                            @endif
                                        </td>

                                        <td class="align-middle">
                                            {{ $payment->received_method }}
                                        </td>

                                        <td class="align-middle">
                                            {{ $payment->tracking_no ?? '-' }}
                                        </td>

                                        <td class="text-end align-middle">
                                            {{ number_format($payment->amount, 2) }}
                                        </td>

                                        <td class="text-center align-middle">

                                            <a href="{{ route('customer-payment.edit', $payment->id) }}"
                                            class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form action="{{ route('customer-payment.destroy', $payment->id) }}"
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete this payment?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="btn btn-sm btn-danger">
                                                    Delete
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="9"
                                            class="text-center text-danger">
                                            No payment records found.
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                            <tfoot>
                                <tr class="table-info">
                                    <th colspan="7" class="text-end">
                                        Total Received:
                                    </th>
                                    
                                    <th class="text-end">
                                        {{ number_format($payments->sum('amount'), 2) }}
                                    </th>

                                    <th></th>
                                </tr>
                            </tfoot>

                        </table>

                    </div>

                    <div class="mt-3">
                        {{ $payments->links() }}
                    </div>

                </div>

            </div>
        </div>

    </div>

    @include('layouts.footer')

    
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const input = document.getElementById('paymentSearch');
        const suggestionBox = document.getElementById('paymentSearchSuggestions');

        if (!input || !suggestionBox) return;

        let timer = null;

        input.addEventListener('input', function () {

            const term = this.value.trim();

            clearTimeout(timer);
            suggestionBox.innerHTML = '';

            if (term.length < 1) {
                suggestionBox.style.display = 'none';
                return;
            }

            timer = setTimeout(function () {

                fetch(
                    "{{ route('customer-payment.searchAutocomplete') }}?term=" +
                    encodeURIComponent(term),
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                )
                .then(response => response.json())
                .then(data => {

                    suggestionBox.innerHTML = '';

                    if (!data.length) {
                        suggestionBox.innerHTML = `
                            <div class="list-group-item text-muted">
                                কোনো তথ্য পাওয়া যায়নি
                            </div>
                        `;
                        suggestionBox.style.display = 'block';
                        return;
                    }

                    data.forEach(item => {

                        const option = document.createElement('button');

                        option.type = 'button';
                        option.className = 'list-group-item list-group-item-action';
                        option.textContent = item.label;

                        option.addEventListener('click', function () {
                            input.value = item.value;
                            suggestionBox.style.display = 'none';
                        });

                        suggestionBox.appendChild(option);
                    });

                    suggestionBox.style.display = 'block';

                })
                .catch(error => {
                    console.error('Autocomplete error:', error);
                    suggestionBox.style.display = 'none';
                });

            }, 300);

        });

        document.addEventListener('click', function (event) {
            if (
                !input.contains(event.target) &&
                !suggestionBox.contains(event.target)
            ) {
                suggestionBox.style.display = 'none';
            }
        });

    });
    </script>
    @endpush

</x-app-layout>

