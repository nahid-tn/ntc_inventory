
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Supplier Payment
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="payment_form"
                      action="{{ route('supplier.payment.update', $payment->id) }}"
                      method="POST"
                      enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- Supplier, Invoice, Date --}}
                    <div class="row mb-3">

                        <div class="col-md-4">
                            <label>Supplier <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="supplier_name"
                                   name="supplier_name"
                                   class="form-control"
                                   placeholder="Type supplier name..."
                                   value="{{ old('supplier_name', $payment->supplier->supplier_name ?? '') }}"
                                   required>

                            <input type="hidden"
                                   id="supplier_id"
                                   name="supplier_id"
                                   value="{{ old('supplier_id', $payment->supplier_id) }}">
                        </div>

                        <div class="col-md-4">
                            <label>Invoice (Optional)</label>
                            <select name="purchase_id" id="invoice_id" class="form-control">
                                <option value="">-- Without Invoice --</option>

                                @if($payment->purchase)
                                    <option value="{{ $payment->purchase_id }}" selected>
                                        {{ $payment->purchase->Invoice_no }}
                                        | Due: {{ $payment->purchase->due_amount ?? 0 }}
                                    </option>
                                @endif
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label>Payment Date <span class="text-danger">*</span></label>
                            <input type="date"
                                   name="payment_date"
                                   class="form-control"
                                   value="{{ old('payment_date', $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : date('Y-m-d')) }}"
                                   required>
                        </div>

                    </div>

                    {{-- Invoice Information --}}
                    <div id="invoice_result"
                         style="display:none; border:1px solid #ccc; padding:10px; margin-bottom:15px;">

                        <h5>Invoice Info:</h5>
                        <p>Invoice No: <span id="res_invoice_no"></span></p>
                        <p>Date: <span id="res_invoice_date"></span></p>
                        <p>Total: <span id="res_total"></span></p>
                        <p>Paid: <span id="res_paid"></span></p>
                        <p>Due: <span id="res_due"></span></p>

                        <h6>Previous Payments:</h6>
                        <ul id="res_payments"></ul>
                    </div>

                    {{-- Amount and Payment Method --}}
                    <div class="row mb-3">

                        <div class="col-md-4">
                            <label>Amount <span class="text-danger">*</span></label>
                            <input type="number"
                                   step="0.01"
                                   name="amount"
                                   class="form-control"
                                   value="{{ old('amount', $payment->amount) }}"
                                   required>
                        </div>

                        <div class="col-md-8">
                            <label>Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method"
                                    id="payment_method"
                                    class="form-control"
                                    required>
                                <option value="">-- Select Method --</option>
                                <option value="Cash" {{ old('payment_method', $payment->payment_method)=='Cash'?'selected':'' }}>Cash</option>
                                <option value="Cheque" {{ old('payment_method', $payment->payment_method)=='Cheque'?'selected':'' }}>Cheque</option>
                                <option value="Bank" {{ old('payment_method', $payment->payment_method)=='Bank'?'selected':'' }}>Bank</option>
                                <option value="Mobile Banking" {{ old('payment_method', $payment->payment_method)=='Mobile Banking'?'selected':'' }}>Mobile Banking</option>
                            </select>
                        </div>

                    </div>

                    {{-- Cheque Fields --}}
                    <div id="cheque_fields" class="mb-3" style="display:none;">

                        <label>Cheque Number</label>
                        <input type="text"
                               name="cheque_number"
                               id="cheque_number"
                               class="form-control"
                               value="{{ old('cheque_number', $payment->cheque_number) }}">

                        <label class="mt-2">Cheque Image</label>
                        <input type="file"
                               name="cheque_image"
                               id="cheque_image"
                               class="form-control">

                        @if($payment->cheque_image)
                            <div class="mt-2">
                                <a href="{{ asset('storage/'.$payment->cheque_image) }}"
                                   target="_blank">
                                    View Existing Cheque Image
                                </a>
                            </div>
                        @endif

                    </div>

                    {{-- Bank Basic Fields --}}
                    <div id="bank_basic_fields" class="row mb-3" style="display:none;">

                        <div class="col-md-6">
                            <label>Bank Name </label>
                            <input type="text"
                                   name="BankName"
                                   id="BankName"
                                   class="form-control"
                                   value="{{ old('BankName', $payment->BankName) }}">
                        </div>

                        <div class="col-md-6">
                            <label>A/C No.</label>
                            <input type="text"
                                   name="account_number"
                                   id="account_number"
                                   class="form-control"
                                   value="{{ old('account_number', $payment->account_number) }}">
                        </div>

                    </div>

                    {{-- Bank / Mobile Banking Fields --}}
                    <div id="bank_fields" class="row mb-3" style="display:none;">

                        <div class="col-md-6">
                            <label>Deposit Slip / Transaction Image</label>
                            <input type="file"
                                   name="deposit_slip"
                                   id="deposit_slip"
                                   class="form-control">

                            @if($payment->deposit_slip)
                                <div class="mt-2">
                                    <a href="{{ asset('storage/'.$payment->deposit_slip) }}"
                                       target="_blank">
                                        View Existing Deposit Slip
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label>Transaction / Tracking Number</label>
                            <input type="text"
                                   name="transaction_number"
                                   id="transaction_number"
                                   class="form-control"
                                   value="{{ old('transaction_number', $payment->transaction_number) }}">
                        </div>

                    </div>

                    {{-- Reason --}}
                    <div class="mb-3">
                        <label>Reason</label>
                        <textarea name="reason"
                                  class="form-control"
                                  rows="3">{{ old('reason', $payment->Reason) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Update Payment
                    </button>

                    <button type="button"
                            class="btn btn-secondary"
                            onclick="history.back()">
                        ← Back
                    </button>

                </form>
            </div>
        </div>
    </div>

    @include('layouts.footer')

    <link rel="stylesheet"
          href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

    <script>
    $(document).ready(function(){

        // Supplier Autocomplete
        $("#supplier_name").autocomplete({
            source: "{{ url('/supplier-autocomplete') }}",
            minLength: 1,

            select: function(event, ui){
                $("#supplier_id").val(ui.item.id);
                $("#supplier_name").val(ui.item.value);

                loadInvoices(ui.item.id);

                return false;
            }
        });

        // Load Supplier Invoices
        function loadInvoices(supplier_id, selectedInvoice = ''){

            if(!supplier_id){
                $('#invoice_id').html('<option value="">-- Without Invoice --</option>');
                return;
            }

            $.getJSON('/supplier/'+supplier_id+'/invoices', function(data){
                let options = '<option value="">-- Without Invoice --</option>';
                $.each(data, function(i, inv){
                    let paid = parseFloat(inv.payments_sum || 0);
                    let due = parseFloat(inv.total_amount || 0) - paid;
                    let selected = (inv.id == selectedInvoice) ? 'selected' : '';
                    options += `<option value="${inv.id}" ${selected}>
                        ${inv.Invoice_no} | Due: ${due.toFixed(2)}
                    </option>`;
                });
                $('#invoice_id').html(options);
            });
        }

        // Invoice Information
        $('#invoice_id').change(function(){

            let invoice_id = $(this).val();

            if(!invoice_id){
                $('#invoice_result').hide();
                return;
            }

            $.getJSON('/purchase/'+invoice_id+'/info', function(data){

                let paid = parseFloat(data.payments_sum || 0);
                let due = parseFloat(data.total_amount || 0) - paid;

                $('#res_invoice_no').text(data.Invoice_no);
                $('#res_invoice_date').text(data.date);
                $('#res_total').text(data.total_amount);
                $('#res_paid').text(paid.toFixed(2));
                $('#res_due').text(due.toFixed(2));

                let html = '';

                if(data.payments && data.payments.length){

                    $.each(data.payments, function(i,p){
                        html += `<li>${p.payment_date} | ${p.amount} | ${p.payment_method}</li>`;
                    });

                } else {
                    html = '<li>No payments yet.</li>';
                }

                $('#res_payments').html(html);
                $('#invoice_result').show();
            });
        });

        // Payment Method Fields
        function togglePaymentFields(){

            let method = $('#payment_method').val();

            $('#cheque_fields, #bank_basic_fields, #bank_fields').hide();

            $('#BankName, #account_number, #cheque_number, #cheque_image, #deposit_slip, #transaction_number')
                .prop('required', false);

            if(method === 'Cheque'){

                $('#cheque_fields').show();
                $('#cheque_number').prop('required', true);

            } else if(method === 'Bank'){

                $('#bank_basic_fields').show();
                $('#bank_fields').show();

                $('#BankName, #account_number').prop('required', true);

            } else if(method === 'Mobile Banking'){

                $('#bank_fields').show();
                $('#transaction_number').prop('required', true);
            }
        }

        // Initial Load
        togglePaymentFields();

        $('#payment_method').change(togglePaymentFields);

    });
    </script>

</x-app-layout>
