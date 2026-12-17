
<x-app-layout>

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Customer Due Report
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                {{-- ================= FILTER FORM ================= --}}
                <form action="{{ route('reports.due_reports') }}"
                      method="GET"
                      class="mb-4">

                    <div class="row g-3">

                        <div class="col-md-3">
                            <input type="text"
                                   name="customer"
                                   class="form-control"
                                   placeholder="Customer / Mobile"
                                   value="{{ $customerFilter }}">
                        </div>

                        <div class="col-md-3">
                            <input type="text"
                                   name="invoice"
                                   class="form-control"
                                   placeholder="Invoice"
                                   value="{{ $invoiceFilter }}">
                        </div>

                        <div class="col-md-3">
                            <input type="date"
                                   name="from_date"
                                   class="form-control"
                                   value="{{ $fromDate }}">
                        </div>

                        <div class="col-md-3">
                            <input type="date"
                                   name="to_date"
                                   class="form-control"
                                   value="{{ $toDate }}">
                        </div>

                        <div class="col-md-3">
                            <input type="number"
                                   step="0.01"
                                   name="due_min"
                                   class="form-control"
                                   placeholder="Min Due"
                                   value="{{ $dueMin }}">
                        </div>

                        <div class="col-md-3">
                            <input type="number"
                                   step="0.01"
                                   name="due_max"
                                   class="form-control"
                                   placeholder="Max Due"
                                   value="{{ $dueMax }}">
                        </div>

                        <div class="col-md-2">
                            <select name="report_type" class="form-control">
                                <option value="">All Reports</option>

                                <option value="customer"
                                    {{ $reportType == 'customer' ? 'selected' : '' }}>
                                    Customer Wise
                                </option>

                                <option value="invoice"
                                    {{ $reportType == 'invoice' ? 'selected' : '' }}>
                                    Invoice Wise
                                </option>

                                <option value="payment"
                                    {{ $reportType == 'payment' ? 'selected' : '' }}>
                                    Payment History
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>

                        <div class="col-md-2">
                            <a href="{{ route('reports.due_reports') }}"
                               class="btn btn-secondary w-100">
                                <i class="fas fa-sync"></i> Reset
                            </a>
                        </div>

                        <div class="col-md-2">
                            <a href="{{ route('reports.due_reports.pdf', request()->query()) }}"
                               class="btn btn-danger w-100">
                                <i class="fas fa-file-pdf"></i> Download PDF
                            </a>
                        </div>

                    </div>
                </form>

                <hr>

                {{-- =====================================================
                     CUSTOMER WISE DUE
                ====================================================== --}}

                @if($reportType == 'customer' || $reportType == null)

                    <h5 class="mb-3">
                        <i class="fas fa-users"></i>
                        Customer Wise Due
                    </h5>

                    @php
                        $totalSales = 0;
                        $totalPaid = 0;
                        $totalAdvance = 0;
                        $totalDue = 0;
                    @endphp

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>SL</th>
                                    <th>Customer</th>
                                    <th>Mobile</th>
                                    <th class="text-end">Total Sales</th>
                                    <th class="text-end">Total Paid</th>
                                    <th class="text-end">Unallocated Advance</th>
                                    <th class="text-end">Due</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($customers as $row)

                                    @php
                                        $rowSales = (float) ($row->total_sales ?? 0);
                                        $rowPaid = (float) ($row->total_paid ?? 0);
                                        $rowAdvance = (float) ($row->unallocated_advance ?? 0);
                                        $rowDue = (float) ($row->total_due ?? 0);

                                        $totalSales += $rowSales;
                                        $totalPaid += $rowPaid;
                                        $totalAdvance += $rowAdvance;
                                        $totalDue += $rowDue;
                                    @endphp

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>

                                        <td>
                                            {{ $row->customer_name }}
                                        </td>

                                        <td>
                                            {{ $row->mobile }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format($rowSales, 2) }}
                                        </td>

                                        <td class="text-end text-success">
                                            {{ number_format($rowPaid, 2) }}
                                        </td>

                                        <td class="text-end text-primary">
                                            {{ number_format($rowAdvance, 2) }}
                                        </td>

                                        <td class="text-end text-danger fw-bold">
                                            {{ number_format($rowDue, 2) }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            কোনো কাস্টমারের বাকি পাওয়া যায়নি।
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3" class="text-end">
                                        Total
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalSales, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalPaid, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalAdvance, 2) }}
                                    </td>

                                    <td class="text-end text-danger">
                                        {{ number_format($totalDue, 2) }}
                                    </td>
                                </tr>
                            </tfoot>

                        </table>

                    </div>

                @endif


                {{-- =====================================================
                     INVOICE WISE DUE
                ====================================================== --}}

                @if($reportType == 'invoice' || $reportType == null)

                    <hr>

                    <h5 class="mb-3">
                        <i class="fas fa-file-invoice"></i>
                        Invoice Wise Due
                    </h5>

                    @php
                        $totalInvoice = 0;
                        $totalInvoicePaid = 0;
                        $totalInvoiceAllocated = 0;
                        $totalInvoiceDue = 0;
                    @endphp

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>SL</th>
                                    <th>Invoice</th>
                                    <th>Customer</th>
                                    <th>Sale Date</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Direct Received</th>
                                    <th class="text-end">Advance Allocated</th>
                                    <th class="text-end">Due</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($invoices as $row)

                                    @php
                                        $invoiceTotal = (float) ($row->total_amount ?? 0);
                                        $invoiceReceived = (float) ($row->total_received ?? 0);
                                        $invoiceAllocated = (float) ($row->allocated_advance ?? 0);
                                        $invoiceDue = (float) ($row->due ?? 0);

                                        $totalInvoice += $invoiceTotal;
                                        $totalInvoicePaid += $invoiceReceived;
                                        $totalInvoiceAllocated += $invoiceAllocated;
                                        $totalInvoiceDue += $invoiceDue;
                                    @endphp

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>

                                        <td>
                                            <a href="{{ route('sale.view', $row->id) }}"
                                            class="text-primary fw-bold text-decoration-none"
                                            title="ইনভয়েস বিস্তারিত দেখুন">
                                                {{ $row->invoice_no }}
                                                <i class="fas fa-external-link-alt ms-1"></i>
                                            </a>
                                        </td>

                                        <td>
                                            {{ $row->customer_name }}
                                        </td>

                                        <td>
                                            {{ $row->sale_date }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format($invoiceTotal, 2) }}
                                        </td>

                                        <td class="text-end text-success">
                                            {{ number_format($invoiceReceived, 2) }}
                                        </td>

                                        <td class="text-end text-primary">
                                            {{ number_format($invoiceAllocated, 2) }}
                                        </td>

                                        <td class="text-end text-danger fw-bold">
                                            {{ number_format($invoiceDue, 2) }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            কোনো বাকি ইনভয়েস পাওয়া যায়নি।
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="text-end">
                                        Total
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalInvoice, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalInvoicePaid, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalInvoiceAllocated, 2) }}
                                    </td>

                                    <td class="text-end text-danger">
                                        {{ number_format($totalInvoiceDue, 2) }}
                                    </td>
                                </tr>
                            </tfoot>

                        </table>

                    </div>

                @endif


                {{-- =====================================================
                     PAYMENT HISTORY
                ====================================================== --}}

                @if($reportType == 'payment' || $reportType == null)

                    <hr>

                    <h5 class="mb-3">
                        <i class="fas fa-money-bill-wave"></i> Invoice + Payment History
                    </h5>

                    @php
                        $totalAmount = 0;
                        $totalInitialPaid = 0;
                        $totalReceived = 0;
                        $totalAllocated = 0;
                        $totalDueAmount = 0;
                    @endphp

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>SL</th>
                                    <th>Invoice</th>
                                    <th style="width: 25%;">Customer</th>
                                    <th style="width: 10%;">Sale Date</th>
                                    <th class="text-end">Total Amount</th>
                                    <th class="text-end">Initial Paid</th>
                                    <th class="text-end">Direct Received</th>
                                    <th class="text-end">Advance Allocated</th>
                                    <th class="text-end">Due</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($salesPayments as $row)

                                    @php
                                        $amount = (float) ($row->total_amount ?? 0);
                                        $initialPaid = (float) ($row->paid_amount ?? 0);
                                        $received = (float) ($row->total_received ?? 0);
                                        $allocated = (float) ($row->allocated_advance ?? 0);
                                        $due = (float) ($row->due ?? 0);

                                        $totalAmount += $amount;
                                        $totalInitialPaid += $initialPaid;
                                        $totalReceived += $received;
                                        $totalAllocated += $allocated;
                                        $totalDueAmount += $due;
                                    @endphp

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>

                                       <td>
                                            <a href="{{ route('sale.view', $row->id) }}"
                                            class="text-primary fw-bold text-decoration-none"
                                            title="ইনভয়েস বিস্তারিত দেখুন">
                                                {{ $row->invoice_no }}
                                                <i class="fas fa-external-link-alt ms-1"></i>
                                            </a>
                                        </td>

                                        <td>
                                            {{ $row->customer_name }}
                                        </td>

                                        <td>
                                            {{ $row->sale_date }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format($amount, 2) }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format($initialPaid, 2) }}
                                        </td>

                                        <td class="text-end text-success">
                                            {{ number_format($received, 2) }}
                                        </td>

                                        <td class="text-end text-primary">
                                            {{ number_format($allocated, 2) }}
                                        </td>

                                        <td class="text-end text-danger fw-bold">
                                            {{ number_format($due, 2) }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            কোনো ইনভয়েস পাওয়া যায়নি।
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="text-end">
                                        Total
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalAmount, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalInitialPaid, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalReceived, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalAllocated, 2) }}
                                    </td>

                                    <td class="text-end text-danger">
                                        {{ number_format($totalDueAmount, 2) }}
                                    </td>
                                </tr>
                            </tfoot>

                        </table>

                    </div>


                    {{-- ================= ADVANCE PAYMENT HISTORY ================= --}}

                    <h5 class="mt-4 mb-3">
                        <i class="fas fa-wallet"></i>
                        Customer Advance Payment (Without Invoice)
                    </h5>

                    @php
                        $totalAdvanceReceived = 0;
                        $totalAdvanceAllocated = 0;
                        $totalAdvanceBalance = 0;
                    @endphp

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>SL</th>
                                    <th>Received Date</th>
                                    <th>Customer</th>
                                    <th>Mobile</th>
                                    <th class="text-end">Received Amount</th>
                                    <th class="text-end">Allocated Amount</th>
                                    <th class="text-end">Unallocated Advance</th>
                                    <th>Payment Method</th>
                                    <th>Tracking No</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($advancePayments as $payment)

                                    @php
                                        $advanceReceived = (float) ($payment->amount ?? 0);
                                        $advanceAllocated = (float) ($payment->allocated_amount ?? 0);
                                        $advanceBalance = (float) ($payment->unallocated_amount ?? 0);

                                        $totalAdvanceReceived += $advanceReceived;
                                        $totalAdvanceAllocated += $advanceAllocated;
                                        $totalAdvanceBalance += $advanceBalance;
                                    @endphp

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>

                                        <td>
                                            {{ $payment->received_date }}
                                        </td>

                                        <td>
                                            {{ $payment->customer_name }}
                                        </td>

                                        <td>
                                            {{ $payment->mobile }}
                                        </td>

                                        <td class="text-end">
                                            {{ number_format($advanceReceived, 2) }}
                                        </td>

                                        <td class="text-end text-primary">
                                            {{ number_format($advanceAllocated, 2) }}
                                        </td>

                                        <td class="text-end text-success fw-bold">
                                            {{ number_format($advanceBalance, 2) }}
                                        </td>

                                        <td>
                                            {{ $payment->received_method }}
                                        </td>

                                        <td>
                                            {{ $payment->tracking_no }}
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            কোনো অগ্রিম জমা পাওয়া যায়নি।
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="4" class="text-end">
                                        Total
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalAdvanceReceived, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($totalAdvanceAllocated, 2) }}
                                    </td>

                                    <td class="text-end text-success">
                                        {{ number_format($totalAdvanceBalance, 2) }}
                                    </td>

                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>

                        </table>

                    </div>

                @endif

            </div>
        </div>
    </div>

</x-app-layout>
