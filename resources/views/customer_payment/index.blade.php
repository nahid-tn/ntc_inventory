<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Customer Payment List') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            {{-- Success Message --}}
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Validation Errors --}}
            @if($errors->any())
                <div class="mb-4 p-4 bg-red-100 text-red-800 rounded-lg">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Summary --}}
            <div class="grid grid-cols-3 gap-2 mb-3">
                <div class="bg-white shadow-sm rounded-lg p-3 md:p-5 border-l-4 border-blue-500 min-w-0">
                    <p class="text-xs md:text-sm text-gray-500">Total Received</p>
                    <h3 class="text-base md:text-2xl font-bold text-blue-600">
                        {{ number_format($totalReceived, 2) }}
                    </h3>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-3 md:p-5 border-l-4 border-yellow-500 min-w-0">
                    <p class="text-xs md:text-sm text-gray-500">Unallocated Customer Advance</p>
                    <h3 class="text-base md:text-2xl font-bold text-yellow-600">
                        {{ number_format($unallocatedAdvance, 2) }}
                    </h3>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-3 md:p-5 border-l-4 border-cyan-500 min-w-0">
                    <p class="text-xs md:text-sm text-gray-500">Total Payment Records</p>
                    <h3 class="text-base md:text-2xl font-bold text-cyan-600">
                        {{ number_format($payments->total()) }}
                    </h3>
                </div>

            </div>

            {{-- Search --}}
            <div class="bg-white shadow-sm rounded-lg p-5 mb-3">
                <form method="GET" action="{{ route('customer-payment.index') }}">
                    <div style="display: flex; flex-wrap: nowrap; gap: 10px; align-items: center;">
                        <div style="flex: 2; min-width: 0;">
                            <input type="text" name="search" class="form-control w-100" placeholder="Customer Name / Mobile" value="{{ request('search') }}">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <input type="number" name="customer_id" class="form-control w-100" placeholder="Customer ID" value="{{ request('customer_id') }}">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <input type="date" name="from_date" class="form-control w-100" value="{{ request('from_date') }}">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <input type="date" name="to_date" class="form-control w-100" value="{{ request('to_date') }}">
                        </div>
                        <div style="display: flex; gap: 5px; flex-shrink: 0;">
                            <button type="submit" class="btn btn-info text-white"> <i class="fas fa-search"></i> Search </button>
                            <a href="{{ route('customer-payment.index') }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Payment Table --}}
            <div class="bg-white shadow-sm rounded-lg overflow-hidden p-3">

                {{-- Add Payment Button --}}
                <div class="d-flex justify-content-start mb-3">
                    <a href="{{ route('customer-payment.create') }}" class="btn btn-primary btn-lg rounded-pill px-4 shadow-sm"> <i class="fas fa-plus-circle me-2"></i> Receive Payment </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table mt-4 table-bordered table-striped">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-3 text-left">#</th>
                                <th class="px-3 py-3 text-left">Date</th>
                                <th class="px-3 py-3 text-left">Customer</th>
                                <th class="px-3 py-3 text-left">Invoice / Type</th>
                                <th class="px-3 py-3 text-left">Method</th>
                                <th class="px-3 py-3 text-left"><i class="fas fa-eye mr-1"></i></th>
                                <th class="px-3 py-3 text-right">Received</th>
                                <th class="px-3 py-3 text-right">Allocated</th>
                                <th class="px-3 py-3 text-right">Remaining</th>
                                <th class="px-3 py-3 text-center">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            @forelse($payments as $payment)
                                @php
                                    $allocated = (float) $payment->allocations->sum('amount');
                                    $remaining = max( 0, round((float) $payment->amount - $allocated, 2) );
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-3 py-3"> {{ $payments->firstItem() + $loop->index }} </td>
                                    <td class="px-3 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($payment->received_date)->format('d-m-Y') }}</td>
                                    <td class="px-3 py-3">
                                        <strong>{{ $payment->customer->customer_name ?? 'N/A' }}</strong>
                                        <br><small class="text-gray-500">{{ $payment->customer->mobile ?? '' }}</small>
                                    </td>

                                    <td class="px-3 py-3">
                                        @if($payment->sale_id)
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                                {{ $payment->sale->invoice_no ?? 'INV-'.$payment->sale_id }}
                                            </span>
                                        @else
                                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded">Customer Advance</span>
                                            @if($payment->allocations->isNotEmpty())
                                                <br>
                                                <small class="text-gray-500">
                                                    {{ $payment->allocations->count() }}
                                                    Invoice Allocation(s)
                                                </small>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">{{ $payment->received_method ?? '-' }}</td>
                                    <td class="px-3 py-3 border border-gray-300">
                                        @if($payment->tracking_no)
                                            <button type="button"
                                                    onclick="showTrackingDetails(
                                                        '{{ addslashes($payment->tracking_no) }}',
                                                        '{{ addslashes($payment->received_method ?? '-') }}',
                                                        '{{ number_format($payment->amount, 2) }}',
                                                        '{{ \Illuminate\Support\Carbon::parse($payment->received_date)->format('d-m-Y') }}')"
                                                    class="text-blue-600 hover:text-blue-800 font-semibold underline whitespace-nowrap">
                                                <i class="fas fa-eye mr-1"></i> </button>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">{{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">{{ number_format($allocated, 2) }}</td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        @if(!$payment->sale_id)
                                            <strong class="text-green-600">
                                                {{ number_format($remaining, 2) }}
                                            </strong>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        <a href="{{ route('customer-payment.show', $payment->id) }}" class="inline-block px-2 py-1 bg-cyan-600 text-white rounded" title="View"><i class="fa-solid fa-eye text-success"></i></a>
                                        <a href="{{ route('customer-payment.edit', $payment->id) }}" class="inline-block px-2 py-1 bg-yellow-500 text-white rounded" title="Edit"><i class="fa-solid fa-pen-to-square text-warning"></i></a>
                                        <form action="{{ route('customer-payment.destroy', $payment->id) }}" method="POST" class="inline-block" onsubmit="return confirm('এই Payment এবং এর Allocation মুছে ফেলতে চান?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 bg-red-600 text-white rounded" title="Delete"> <i class="fas fa-trash"></i> </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr> <td colspan="10" class="px-4 py-8 text-center text-gray-500"> No Payment Found. </td> </tr>
                            @endforelse

                        </tbody>

                        @if($payments->count())
                            <tfoot class="bg-gray-100 font-semibold">

                                <tr>
                                    <td colspan="6" class="px-3 py-3 text-right">
                                        Current Page Total:
                                    </td>

                                    <td class="px-3 py-3 text-right">
                                        {{ number_format($payments->sum('amount'), 2) }}
                                    </td>

                                    <td class="px-3 py-3 text-right">
                                        {{ number_format($payments->sum(function($p) {
                                            return $p->allocations->sum('amount');
                                        }), 2) }}
                                    </td>

                                    <td colspan="2"></td>
                                </tr>

                            </tfoot>
                        @endif

                    </table>
                    <div id="trackingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">

                        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4">
                            <div class="flex justify-between items-center p-4 border-b">
                                <h3 class="text-lg font-bold text-gray-800">
                                    <i class="fas fa-receipt text-blue-600"></i>
                                    Tracking Details
                                </h3>

                                <button type="button"
                                        onclick="closeTrackingModal()"
                                        class="text-gray-500 hover:text-red-600 text-xl">
                                    &times;
                                </button>
                            </div>

                            <div class="p-5 space-y-3">

                                <div>
                                    <label class="text-sm text-gray-500">Tracking Number</label>
                                    <p id="trackingNumber" class="font-bold text-blue-600"></p>
                                </div>

                                <div>
                                    <label class="text-sm text-gray-500">Payment Method</label>
                                    <p id="trackingMethod" class="font-semibold"></p>
                                </div>

                                <div>
                                    <label class="text-sm text-gray-500">Received Amount</label>
                                    <p id="trackingAmount" class="font-bold text-green-600"></p>
                                </div>

                                <div>
                                    <label class="text-sm text-gray-500">Received Date</label>
                                    <p id="trackingDate" class="font-semibold"></p>
                                </div>

                            </div>

                            <div class="p-4 border-t text-right">
                                <button type="button"
                                        onclick="closeTrackingModal()"
                                        class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                                    Close
                                </button>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="p-5">
                    {{ $payments->links() }}
                </div>

            </div>

        </div>
    </div>
    <script>
        function showTrackingDetails(number, method, amount, date) {
            document.getElementById('trackingNumber').textContent = number;
            document.getElementById('trackingMethod').textContent = method;
            document.getElementById('trackingAmount').textContent = amount;
            document.getElementById('trackingDate').textContent = date;
            const modal = document.getElementById('trackingModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeTrackingModal() {
            const modal = document.getElementById('trackingModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('trackingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTrackingModal();
            }
        });
    </script>
</x-app-layout>