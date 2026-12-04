
@php
    $payment = $payment ?? null;
    $selectedCustomer = $payment?->customer;
    $selectedSale = $payment?->sale;
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>দয়া করে ভুলগুলো সংশোধন করুন:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">

    {{-- Customer --}}
    <div class="col-md-6 mb-3">
        <label class="form-label">Customer *</label>

        <input type="text"
           id="customer_search"
           class="form-control"
           placeholder="Customer Name / Mobile লিখুন"
           value="{{ old('customer_name', $selectedCustomer?->customer_name) }}"
           autocomplete="off">

    <input type="hidden"
           name="customer_id"
           id="customer_id"
           value="{{ old('customer_id', $selectedCustomer?->id) }}">

        <div id="customer_results"
             class="list-group position-relative"
             style="z-index:1000;"></div>

        @error('customer_id')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <small class="text-muted">
            Customer-এর নাম অথবা মোবাইল দিয়ে খুঁজুন।
        </small>
    </div>

    {{-- Invoice --}}
    <div class="col-md-6 mb-3">
        <label class="form-label">Invoice (Optional)</label>

        <select name="sale_id"
                id="sale_id"
                class="form-control">

            <option value="">Customer Advance / Invoice ছাড়া জমা</option>

            @if($selectedSale)
                <option value="{{ $selectedSale->id }}" selected>
                    {{ $selectedSale->invoice_no ?? 'INV-'.$selectedSale->id }}
                </option>
            @endif

        </select>

        @error('sale_id')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <small class="text-muted">
            Invoice নির্বাচন না করলে টাকা Customer Advance হিসেবে জমা হবে।
        </small>
    </div>

    {{-- Invoice Information --}}
    <div class="col-12 mb-3" id="invoice_info"
         style="display:none;">

        <div class="card bg-light">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <small>Invoice</small>
                        <h6 id="info_invoice">-</h6>
                    </div>

                    <div class="col-md-3">
                        <small>Total Amount</small>
                        <h6 id="info_total">0.00</h6>
                    </div>

                    <div class="col-md-3">
                        <small>Paid Amount</small>
                        <h6 id="info_paid">0.00</h6>
                    </div>

                    <div class="col-md-3">
                        <small>Due Amount</small>
                        <h6 id="info_due">0.00</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Amount --}}
    <div class="col-md-4 mb-3">
        <label class="form-label">Received Amount *</label>

        <input type="number"
               name="amount"
               id="amount"
               class="form-control"
               step="0.01"
               min="0.01"
               value="{{ old('amount', $payment?->amount) }}"
               required>

        @error('amount')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    {{-- Date --}}
    <div class="col-md-4 mb-3">
        <label class="form-label">Received Date *</label>

        <input type="date"
               name="received_date"
               class="form-control"
               value="{{ old('received_date', $payment?->received_date?->format('Y-m-d') ?? date('Y-m-d')) }}"
               required>

        @error('received_date')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    {{-- Method --}}
    <div class="col-md-4 mb-3">
        <label class="form-label">Payment Method *</label>

        <select name="received_method"
                class="form-control"
                required>

            <option value="">Select Method</option>

            @foreach(['Cash', 'Cheque', 'Bank', 'Mobile Banking'] as $method)
                <option value="{{ $method }}"
                    @selected(old('received_method', $payment?->received_method) == $method)>
                    {{ $method }}
                </option>
            @endforeach

        </select>

        @error('received_method')
            <small class="text-danger">{{ $message }}</small>
        @enderror
    </div>

    {{-- Tracking --}}
    <div class="col-md-6 mb-3">
        <label class="form-label">Tracking / Transaction No.</label>

        <input type="text"
               name="tracking_no"
               class="form-control"
               value="{{ old('tracking_no', $payment?->tracking_no) }}"
               placeholder="Optional">
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const customerSearch = document.getElementById('customer_search');
    const customerId = document.getElementById('customer_id');
    const customerResults = document.getElementById('customer_results');
    const saleSelect = document.getElementById('sale_id');
    const invoiceInfo = document.getElementById('invoice_info');

    let searchTimer = null;

    const autocompleteUrl =
        @json(route('customer-payment.customer-autocomplete'));

    const invoiceUrl =
        @json(url('customer-payment/customer'));

    const invoiceInfoUrl =
        @json(url('customer-payment/invoice'));

    function clearInvoiceInfo() {
        invoiceInfo.style.display = 'none';
    }

    function loadInvoices(selectedSaleId = null) {

        const id = customerId.value;

        saleSelect.innerHTML =
            '<option value="">Customer Advance / Invoice ছাড়া জমা</option>';

        clearInvoiceInfo();

        if (!id) return;

        fetch(invoiceUrl + '/' + id + '/invoices')
            .then(response => {
                if (!response.ok) throw new Error('Invoice loading failed');
                return response.json();
            })
            .then(invoices => {

                invoices.forEach(invoice => {

                    const option = document.createElement('option');

                    option.value = invoice.id;

                    option.textContent =
                        invoice.invoice_no +
                        ' | Date: ' + invoice.date +
                        ' | Total: ' + Number(invoice.total_amount).toFixed(2) +
                        ' | Due: ' + Number(invoice.due_amount).toFixed(2);

                    if (selectedSaleId &&
                        String(selectedSaleId) === String(invoice.id)) {
                        option.selected = true;
                    }

                    saleSelect.appendChild(option);
                });

                if (selectedSaleId) {
                    loadInvoiceInfo(selectedSaleId);
                }
            })
            .catch(error => {
                console.error(error);
                alert('Invoice load করা যায়নি।');
            });
    }

    function loadInvoiceInfo(id) {

        if (!id) {
            clearInvoiceInfo();
            return;
        }

        fetch(invoiceInfoUrl + '/' + id + '/info')
            .then(response => {
                if (!response.ok) throw new Error('Invoice information failed');
                return response.json();
            })
            .then(data => {

                document.getElementById('info_invoice').textContent =
                    data.invoice_no ?? '-';

                document.getElementById('info_total').textContent =
                    Number(data.total_amount).toFixed(2);

                document.getElementById('info_paid').textContent =
                    Number(data.paid_amount).toFixed(2);

                document.getElementById('info_due').textContent =
                    Number(data.due_amount).toFixed(2);

                invoiceInfo.style.display = 'block';
            })
            .catch(error => console.error(error));
    }

    // Customer Autocomplete
    customerSearch.addEventListener('input', function () {

        clearTimeout(searchTimer);

        const term = this.value.trim();

        customerId.value = '';
        saleSelect.innerHTML =
            '<option value="">Customer Advance / Invoice ছাড়া জমা</option>';

        clearInvoiceInfo();
        customerResults.innerHTML = '';

        if (term.length < 2) return;

        searchTimer = setTimeout(() => {

            fetch(autocompleteUrl + '?term=' + encodeURIComponent(term))
                .then(response => response.json())
                .then(customers => {

                    customerResults.innerHTML = '';

                    customers.forEach(customer => {

                        const button = document.createElement('button');

                        button.type = 'button';
                        button.className = 'list-group-item list-group-item-action';
                        button.textContent = customer.label;

                        button.addEventListener('click', function () {

                            customerSearch.value = customer.label;
                            customerId.value = customer.id;

                            customerResults.innerHTML = '';

                            loadInvoices();
                        });

                        customerResults.appendChild(button);
                    });
                })
                .catch(error => console.error(error));

        }, 300);
    });

    // Invoice Change
    saleSelect.addEventListener('change', function () {
        loadInvoiceInfo(this.value);
    });

    // Initial Customer / Invoice for Edit
    const initialCustomerId = customerId.value;
    const initialCustomerName = customerSearch.value;
    const initialSaleId = @json(old('sale_id', $payment?->sale_id));

    if (initialCustomerId) {
        customerId.value = initialCustomerId;
        customerSearch.value = initialCustomerName;
        loadInvoices(initialSaleId);
    }

    // Click outside autocomplete
    document.addEventListener('click', function (event) {
        if (!customerSearch.contains(event.target) &&
            !customerResults.contains(event.target)) {
            customerResults.innerHTML = '';
        }
    });

});

$(document).ready(function () {

    $("#customer_search").autocomplete({
        source: "{{ route('customer-payment.customer-autocomplete') }}",
        minLength: 1,
        delay: 300,

        select: function (event, ui) {
            $("#customer_search").val(ui.item.label);
            $("#customer_id").val(ui.item.id);

            return false;
        },

        change: function (event, ui) {
            if (!ui.item) {
                $("#customer_id").val('');
            }
        }
    });

    // নতুন করে লিখলে আগের Customer ID মুছে যাবে
    $("#customer_search").on('input', function () {
        $("#customer_id").val('');
    });

});
</script>