
<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-semibold text-2xl text-white leading-tight">
                {{ __('Create Purchase') }}
            </h1>
        </div>
    </x-slot>

    <style>
        .purchase-wrap { padding: 22px 12px; }
        .purchase-card {
            max-width: 1240px; margin: auto; background: #fff;
            border: 1px solid #e5e7eb; border-radius: 14px;
            padding: 24px; box-shadow: 0 5px 20px rgba(0,0,0,.05);
        }
        .purchase-card h3 { font-size: 1.1rem; font-weight: 700; margin: 20px 0 12px; }
        .form-group { margin-bottom: 14px; }
        .table-wrap { overflow-x: auto; }
        #product_table { min-width: 900px; }
        #product_table td, #product_table th { vertical-align: middle; }
        .stock-info { display: block; font-size: 12px; color: #64748b; margin-top: 4px; }
        .action-row { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .new-product-option { color: #087443; font-weight: 700; }
        .ui-autocomplete { z-index: 99999 !important; max-height: 260px; overflow-y: auto; overflow-x: hidden; }
        .discount-field { background: #fff7ed; }
        .total-field { background: #f0fdf4; font-weight: 700; }
        @media(max-width:767px) { .purchase-card { padding: 14px; } }
    </style>

    <div class="purchase-wrap">
        <div class="purchase-card">

            <h1 class="text-2xl font-bold mb-2">Create Purchase</h1>
            {{-- <p class="text-sm text-gray-500 mb-4">নতুন Purchase Invoice তৈরি করুন।</p> --}}

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('purchase.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  id="purchaseCreateForm">
                @csrf

                {{-- Invoice Information --}}
                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="invoice_no">Invoice No</label>
                        <input type="text" name="invoice_no" id="invoice_no"
                               class="form-control"
                               value="{{ old('invoice_no') }}"
                               placeholder="Auto generate if empty">
                    </div>

                    <div class="form-group col-md-4">
                        <label for="date">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="date"
                               class="form-control"
                               value="{{ old('date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="purchase_order_no">Purchase Order No</label>
                        <input type="text" name="purchase_order_no"
                               id="purchase_order_no" class="form-control"
                               value="{{ old('purchase_order_no') }}">
                    </div>
                </div>

                {{-- Supplier and Payment Method --}}
                <div class="row">
                    <div class="form-group col-md-6">
                        <label for="supplier_search">
                            Supplier <span class="text-danger">*</span>
                        </label>

                        <input type="text" id="supplier_search"
                               class="form-control"
                               placeholder="Search supplier..."
                               autocomplete="off"
                               value="{{ old('supplier_name') }}" required>

                        <input type="hidden" name="supplier_id"
                               id="supplier_id" value="{{ old('supplier_id') }}">

                        <small id="supplier_info" class="text-muted"></small>
                    </div>

                    <div class="form-group col-md-6">
                        <label for="payment_method">
                            Payment Method <span class="text-danger">*</span>
                        </label>

                        <select name="payment_method" id="payment_method"
                                class="form-control" required>
                            <option value="">-- Select Method --</option>
                            @foreach(['cash'=>'Cash','bank'=>'Bank','mobile'=>'Mobile Banking','cheque'=>'Cheque'] as $value=>$label)
                                <option value="{{ $value }}"
                                    {{ old('payment_method') == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Challan --}}
                <div class="form-group">
                    <label for="challan_file">Purchase Challan (PDF/Image)</label>
                    <input type="file" name="challan_file" id="challan_file"
                           class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <small class="text-muted">সর্বোচ্চ ৫ MB</small>
                </div>

                <hr>

                <h3>Product Details</h3>

                <div class="table-wrap">
                    <table class="table table-bordered" id="product_table">
                        <thead>
                            <tr class="text-center">
                                <th style="min-width:280px">Product</th>
                                <th style="min-width:100px">Qty</th>
                                <th style="min-width:110px">Unit</th>
                                <th style="min-width:130px">Unit Price</th>
                                <th style="min-width:130px">Total</th>
                                <th style="min-width:90px">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>
                                    <input type="text"
                                           name="products[0][name]"
                                           class="form-control product_search"
                                           placeholder="Search or type product name..."
                                           autocomplete="off" required>

                                    <input type="hidden"
                                           name="products[0][product_id]"
                                           class="product_id">

                                    <input type="hidden"
                                           name="products[0][is_others]"
                                           class="is_others" value="0">

                                    <small class="stock-info"></small>
                                </td>

                                <td>
                                    <input type="number" name="products[0][qty]"
                                           class="form-control qty"
                                           value="1" min="0.001"
                                           step="0.001" required>
                                </td>

                                <td>
                                    <select name="products[0][unit]"
                                            class="form-control unit" required>
                                        <option value="">-- Select Unit --</option>
                                        @foreach($units as $unit)
                                            <option value="{{ $unit->ShortName }}">
                                                {{ $unit->ShortName }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>

                                <td>
                                    <input type="number" name="products[0][price]"
                                           class="form-control price"
                                           value="0" min="0"
                                           step="0.00001" required>
                                </td>

                                <td>
                                    <input type="text" class="form-control row_total"
                                           value="0.00" readonly>
                                </td>

                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-danger btn-sm remove-row">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn btn-success btn-sm mt-2"
                        id="addRowBtn">
                    ＋ Add Product
                </button>

                <h3>Calculation & Payment</h3>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="subtotal_display">Subtotal</label>
                        <input type="number" id="subtotal_display"
                               class="form-control" value="0.00" readonly>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="tax_percentage">Tax (%)</label>
                        <input type="number" name="tax_percentage"
                               id="tax_percentage" class="form-control"
                               value="{{ old('tax_percentage', 0) }}"
                               min="0" step="0.01">
                    </div>

                    <div class="form-group col-md-4">
                        <label for="tax_amount">Tax Amount</label>
                        <input type="number" name="tax_amount"
                               id="tax_amount" class="form-control"
                               value="0.00" readonly>
                    </div>
                </div>

                {{-- Discount --}}
                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="discount_amount">
                            Discount Amount (টাকা)
                        </label>

                        <input type="number"
                               name="discount_amount"
                               id="discount_amount"
                               class="form-control discount-field"
                               value="{{ old('discount_amount', 0) }}"
                               min="0" step="0.01">

                        <small class="text-success">
                            Purchase Invoice Discount
                        </small>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="shipping_amount">Shipping Amount</label>
                        <input type="number" name="shipping_amount"
                               id="shipping_amount" class="form-control"
                               value="{{ old('shipping_amount', 0) }}"
                               min="0" step="0.01">
                        <small class="text-muted">Shipping আলাদা হিসাব হবে</small>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="total_amount">Total Amount</label>
                        <input type="number" name="total_amount"
                               id="total_amount" class="form-control total-field"
                               value="0.00" readonly>
                        <small class="text-muted">
                            Subtotal + Tax - Discount
                        </small>
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="paid_amount">Paid Amount</label>
                        <input type="number" name="paid_amount"
                               id="paid_amount" class="form-control"
                               value="{{ old('paid_amount', 0) }}"
                               min="0" step="0.01">
                    </div>

                    <div class="form-group col-md-4">
                        <label for="due_amount">Due Amount</label>
                        <input type="number" id="due_amount"
                               class="form-control" value="0.00" readonly>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="BankName">Bank Name</label>
                        <input type="text" name="BankName" id="BankName"
                               class="form-control" value="{{ old('BankName') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="account_number">Account Number</label>
                        <input type="text" name="account_number"
                               id="account_number" class="form-control"
                               value="{{ old('account_number') }}">
                    </div>

                    <div class="form-group col-md-4">
                        <label for="cheque_number">Cheque Number</label>
                        <input type="text" name="cheque_number"
                               id="cheque_number" class="form-control"
                               value="{{ old('cheque_number') }}">
                    </div>

                    <div class="form-group col-md-4">
                        <label for="transaction_number">Transaction Number</label>
                        <input type="text" name="transaction_number"
                               id="transaction_number" class="form-control"
                               value="{{ old('transaction_number') }}">
                    </div>
                </div>

                <div class="action-row">
                    <button type="button" class="btn btn-secondary"
                            onclick="history.back()">
                        ← Back
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Save Purchase
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('layouts.footer')

    <script>
    (function () {
        'use strict';

        const form = document.getElementById('purchaseCreateForm');
        const tbody = document.querySelector('#product_table tbody');
        let rowIndex = 1;

        const units = @json($units->map(fn($u) => $u->ShortName)->values());

        function num(value) {
            const n = parseFloat(String(value ?? '').replace(/,/g, ''));
            return Number.isFinite(n) ? n : 0;
        }

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, c => ({
                '&':'&amp;',
                '<':'&lt;',
                '>':'&gt;',
                '"':'&quot;',
                "'":'&#039;'
            })[c]);
        }

        function calculate() {
            let subtotal = 0;

            tbody.querySelectorAll('tr').forEach(row => {
                const qty = num(row.querySelector('.qty').value);
                const price = num(row.querySelector('.price').value);
                const rowTotal = qty * price;

                row.querySelector('.row_total').value = rowTotal.toFixed(2);
                subtotal += rowTotal;
            });

            const taxPercentage = Math.max(
                0, num(document.getElementById('tax_percentage').value)
            );

            const tax = subtotal * taxPercentage / 100;
            const discountInput = document.getElementById('discount_amount');

            // Discount কখনো Subtotal + Tax-এর বেশি হবে না
            const maxDiscount = subtotal + tax;
            let discount = Math.max(0, num(discountInput.value));

            if (discount > maxDiscount) {
                discount = maxDiscount;
                discountInput.value = discount.toFixed(2);
            }

            const total = Math.max(0, subtotal + tax - discount);
            const paid = Math.max(0, num(document.getElementById('paid_amount').value));
            const due = total - paid;

            document.getElementById('subtotal_display').value = subtotal.toFixed(2);
            document.getElementById('tax_amount').value = tax.toFixed(2);
            document.getElementById('total_amount').value = total.toFixed(2);
            document.getElementById('due_amount').value = due.toFixed(2);
        }

        function initProductAutocomplete(input) {
            if (!window.jQuery || !jQuery.fn.autocomplete || input.dataset.ready === '1') {
                return;
            }

            input.dataset.ready = '1';

            jQuery(input).autocomplete({
                minLength: 1,
                delay: 250,

                source: function (request, response) {
                    jQuery.getJSON('/product-autocomplete', {
                        term: request.term
                    })
                    .done(function (items) {
                        const list = Array.isArray(items) ? items : [];

                        const exactExists = list.some(item =>
                            String(item.value || item.label || '').trim().toLowerCase()
                            === request.term.trim().toLowerCase()
                        );

                        if (!exactExists && request.term.trim() !== '') {
                            list.push({
                                id: null,
                                label: '➕ নতুন পণ্য হিসেবে যোগ করুন: ' + request.term,
                                value: request.term,
                                is_new_option: true
                            });
                        }

                        response(list);
                    })
                    .fail(function () {
                        response([{
                            id: null,
                            label: '➕ নতুন পণ্য হিসেবে যোগ করুন: ' + request.term,
                            value: request.term,
                            is_new_option: true
                        }]);
                    });
                },

                focus: function () {
                    return false;
                },

                select: function (event, ui) {
                    const row = input.closest('tr');
                    const id = row.querySelector('.product_id');
                    const isOthers = row.querySelector('.is_others');
                    const stock = row.querySelector('.stock-info');
                    const price = row.querySelector('.price');

                    input.value = ui.item.value || ui.item.label;

                    if (ui.item.is_new_option) {
                        id.value = '';
                        isOthers.value = '1';
                        stock.textContent = 'নতুন পণ্য হিসেবে সংরক্ষণ হবে';
                    } else {
                        id.value = ui.item.id;
                        isOthers.value = '0';
                        stock.textContent = 'Stock: ' + (ui.item.stock ?? 0);

                        if (num(price.value) === 0) {
                            price.value = ui.item.purchase_price ?? 0;
                        }
                    }

                    calculate();
                    return false;
                }
            });
        }

        function addRow() {
            const i = rowIndex++;

            const options = ['<option value="">-- Select Unit --</option>']
                .concat(units.map(u =>
                    `<option value="${esc(u)}">${esc(u)}</option>`
                )).join('');

            const tr = document.createElement('tr');

            tr.innerHTML = `
                <td>
                    <input type="text"
                           name="products[${i}][name]"
                           class="form-control product_search"
                           placeholder="Search or type product name..."
                           autocomplete="off" required>

                    <input type="hidden"
                           name="products[${i}][product_id]"
                           class="product_id">

                    <input type="hidden"
                           name="products[${i}][is_others]"
                           class="is_others" value="0">

                    <small class="stock-info"></small>
                </td>

                <td>
                    <input type="number" name="products[${i}][qty]"
                           class="form-control qty"
                           value="1" min="0.001" step="0.001" required>
                </td>

                <td>
                    <select name="products[${i}][unit]"
                            class="form-control unit" required>
                        ${options}
                    </select>
                </td>

                <td>
                    <input type="number" name="products[${i}][price]"
                           class="form-control price"
                           value="0" min="0" step="0.00001" required>
                </td>

                <td>
                    <input type="text" class="form-control row_total"
                           value="0.00" readonly>
                </td>

                <td class="text-center">
                    <button type="button"
                            class="btn btn-danger btn-sm remove-row">
                        Remove
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
            initProductAutocomplete(tr.querySelector('.product_search'));
            calculate();
        }

        document.getElementById('addRowBtn').addEventListener('click', addRow);

        tbody.addEventListener('click', function (e) {
            const btn = e.target.closest('.remove-row');

            if (!btn) return;

            if (tbody.querySelectorAll('tr').length <= 1) {
                alert('কমপক্ষে একটি পণ্য রাখতে হবে।');
                return;
            }

            btn.closest('tr').remove();
            calculate();
        });

        form.addEventListener('input', function (e) {
            if (e.target.matches('.product_search')) {
                const row = e.target.closest('tr');

                row.querySelector('.product_id').value = '';
                row.querySelector('.is_others').value = '0';
                row.querySelector('.stock-info').textContent = '';
            }

            if (e.target.matches('#supplier_search')) {
                document.getElementById('supplier_id').value = '';
                document.getElementById('supplier_info').textContent = '';
            }

            if (e.target.matches(
                '.qty, .price, #tax_percentage, #discount_amount, #paid_amount'
            )) {
                calculate();
            }
        });

        form.addEventListener('submit', function (e) {
            let valid = true;

            tbody.querySelectorAll('tr').forEach(row => {
                const name = row.querySelector('.product_search').value.trim();
                const id = row.querySelector('.product_id').value;
                const isOthers = row.querySelector('.is_others').value;
                const qty = num(row.querySelector('.qty').value);
                const unit = row.querySelector('.unit').value;

                if (!name || qty <= 0 || !unit || (!id && isOthers !== '1')) {
                    valid = false;
                }
            });

            if (!document.getElementById('supplier_id').value) {
                e.preventDefault();
                alert('Autocomplete থেকে Supplier নির্বাচন করুন।');
                document.getElementById('supplier_search').focus();
                return;
            }

            if (!valid) {
                e.preventDefault();
                alert('প্রতিটি পণ্যের নাম Autocomplete থেকে নির্বাচন করুন অথবা নতুন পণ্য হিসেবে যোগ করুন। Qty ও Unit সঠিকভাবে দিন।');
                return;
            }

            const total = num(document.getElementById('total_amount').value);
            const paid = num(document.getElementById('paid_amount').value);

            if (paid < 0) {
                e.preventDefault();
                alert('Paid Amount ঋণাত্মক হতে পারবে না।');
                return;
            }

            if (num(document.getElementById('discount_amount').value) > total + num(document.getElementById('discount_amount').value)) {
                e.preventDefault();
                alert('Discount সঠিকভাবে দিন।');
            }
        });

        function initSupplierAutocomplete() {
            const input = document.getElementById('supplier_search');

            if (!window.jQuery || !jQuery.fn.autocomplete) return;

            jQuery(input).autocomplete({
                source: '/supplier-autocomplete',
                minLength: 1,

                select: function (event, ui) {
                    input.value = ui.item.value || ui.item.label;

                    document.getElementById('supplier_id').value = ui.item.id;

                    document.getElementById('supplier_info').textContent =
                        'Mobile: ' + (ui.item.mobile || 'N/A');

                    return false;
                }
            });
        }

        tbody.querySelectorAll('.product_search').forEach(initProductAutocomplete);

        initSupplierAutocomplete();
        calculate();

    })();
    </script>
</x-app-layout>
