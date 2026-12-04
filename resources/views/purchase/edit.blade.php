
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Edit Purchase') }}
        </h2>
    </x-slot>

    <style>
        .purchase-wrap { padding: 22px 12px; }
        .purchase-card { max-width: 1240px; margin: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 24px; box-shadow: 0 5px 20px rgba(0,0,0,.05); }
        .purchase-card h3 { font-size: 1.1rem; font-weight: 700; margin: 20px 0 12px; }
        .form-group { margin-bottom: 14px; }
        .table-wrap { overflow-x: auto; }
        #product_table { min-width: 1050px; }
        #product_table td, #product_table th { vertical-align: middle; }
        .barcode-preview { display: block; max-width: 160px; height: 48px; object-fit: contain; margin: auto; }
        .stock-info { display: block; font-size: 12px; color: #64748b; margin-top: 4px; }
        .action-row { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .ui-autocomplete { z-index: 99999 !important; max-height: 260px; overflow-y: auto; overflow-x: hidden; }
        @media(max-width:767px) { .purchase-card { padding: 14px; } }
    </style>

    <div class="purchase-wrap">
        <div class="purchase-card">
            <h1 class="text-2xl font-bold mb-2">Purchase Edit</h1>
            <p class="text-sm text-gray-500 mb-4">ইনভয়েস, পণ্য, বারকোড ও পেমেন্টের তথ্য আপডেট করুন।</p>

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

            @php
                $initialPaymentValue = (float) old('paid_amount', $paidAmount ?? 0);
                $allPaidValue = (float) ($totalPaidAmount ?? 0);
                $otherPaymentsValue = max(0, $allPaidValue - (float) ($paidAmount ?? 0));
                $purchaseDateValue = $purchase->date
                    ? \Carbon\Carbon::parse($purchase->date)->format('Y-m-d')
                    : date('Y-m-d');
            @endphp

            <form action="{{ route('purchase.update', $purchase->id) }}" method="POST"
                  enctype="multipart/form-data" id="purchaseEditForm">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="Invoice_no">Invoice No <span class="text-danger">*</span></label>
                        <input type="text" name="Invoice_no" id="Invoice_no" class="form-control"
                               value="{{ old('Invoice_no', $purchase->Invoice_no) }}" maxlength="255" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="date">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="date" class="form-control"
                               value="{{ old('date', $purchaseDateValue) }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="purchase_order_no">Purchase Order No</label>
                        <input type="text" name="purchase_order_no" id="purchase_order_no" class="form-control"
                               value="{{ old('purchase_order_no', $purchase->purchase_order_no) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-6">
                        <label for="supplier_search">Supplier <span class="text-danger">*</span></label>
                        <input type="text" id="supplier_search" class="form-control"
                               placeholder="Search supplier..." autocomplete="off"
                               value="{{ old('supplier_name', $purchase->supplier->supplier_name ?? '') }}" required>
                        <input type="hidden" name="supplier_id" id="supplier_id"
                               value="{{ old('supplier_id', $purchase->supplier_id) }}">
                        <small id="supplier_info" class="text-muted">
                            Mobile: {{ $purchase->supplier->mobile ?? 'N/A' }}
                        </small>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="payment_method">Payment Method <span class="text-danger">*</span></label>
                        @php($paymentMethod = old('payment_method', $purchase->payment_method))
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="">-- Select Method --</option>
                            @foreach(['cash'=>'Cash','bank'=>'Bank','mobile'=>'Mobile Banking','cheque'=>'Cheque'] as $value=>$label)
                                <option value="{{ $value }}" {{ $paymentMethod == $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                            @if($paymentMethod && !in_array($paymentMethod, ['cash','bank','mobile','cheque'], true))
                                <option value="{{ $paymentMethod }}" selected>{{ $paymentMethod }}</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="challan_file">Replace Purchase Challan (PDF/Image)</label>
                    <input type="file" name="challan_file" id="challan_file" class="form-control"
                           accept=".pdf,.jpg,.jpeg,.png">
                    @if($purchase->challan_file)
                        <small class="text-muted">
                            Current file:
                            <a href="{{ asset('storage/'.$purchase->challan_file) }}" target="_blank">View Challan</a>
                        </small>
                    @endif
                </div>

                <hr>
                <h3>Product Details & Barcode</h3>

                <div class="table-wrap">
                    <table class="table table-bordered" id="product_table">
                        <thead>
                            <tr class="text-center">
                                <th style="min-width:280px">Product</th>
                                <th style="min-width:100px">Qty</th>
                                <th style="min-width:110px">Unit</th>
                                <th style="min-width:130px">Unit Price</th>
                                <th style="min-width:130px">Total</th>
                                <th style="min-width:180px">Barcode</th>
                                <th style="min-width:90px">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchase->details as $index => $item)
                                <tr>
                                    <td>
                                        <input type="text" name="products[{{ $index }}][name]"
                                               class="form-control product_search"
                                               value="{{ old("products.$index.name", $item->product->product_name ?? '') }}"
                                               placeholder="Search or type product name..." autocomplete="off" required>
                                        <input type="hidden" name="products[{{ $index }}][product_id]"
                                               class="product_id"
                                               value="{{ old("products.$index.product_id", $item->product_id) }}">
                                        <input type="hidden" name="products[{{ $index }}][is_others]"
                                               class="is_others" value="0">
                                        <small class="stock-info">
                                            @if($item->product) Stock: {{ $item->product->stock }} @endif
                                        </small>
                                    </td>
                                    <td>
                                        <input type="number" name="products[{{ $index }}][qty]"
                                               class="form-control qty"
                                               value="{{ old("products.$index.qty", $item->qty) }}"
                                               min="0.001" step="0.001" required>
                                    </td>
                                    <td>
                                        <select name="products[{{ $index }}][unit]" class="form-control unit" required>
                                            <option value="">-- Select Unit --</option>
                                            @foreach($units as $unit)
                                                <option value="{{ $unit->ShortName }}"
                                                    {{ old("products.$index.unit", $item->unit) == $unit->ShortName ? 'selected' : '' }}>
                                                    {{ $unit->ShortName }}
                                                </option>
                                            @endforeach
                                            @if($item->unit && !$units->contains(fn($u) => $u->ShortName == $item->unit))
                                                <option value="{{ $item->unit }}" selected>{{ $item->unit }}</option>
                                            @endif
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="products[{{ $index }}][price]"
                                               class="form-control price"
                                               value="{{ old("products.$index.price", $item->price) }}"
                                               min="0" step="0.00001" required>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control row_total"
                                               value="{{ number_format((float)$item->qty * (float)$item->price, 2, '.', '') }}"
                                               readonly>
                                    </td>
                                    <td class="text-center">
                                        @if(!empty($item->barcode))
                                            <img class="barcode-preview"
                                                 src="data:image/png;base64,{{ $item->barcode }}"
                                                 alt="Product barcode">
                                            <small class="text-muted">Saved barcode</small>
                                        @else
                                            <span class="text-muted">Generated on update</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td>
                                        <input type="text" name="products[0][name]" class="form-control product_search"
                                               placeholder="Search or type product name..." autocomplete="off" required>
                                        <input type="hidden" name="products[0][product_id]" class="product_id">
                                        <input type="hidden" name="products[0][is_others]" class="is_others" value="0">
                                        <small class="stock-info"></small>
                                    </td>
                                    <td><input type="number" name="products[0][qty]" class="form-control qty" value="1" min="0.001" step="0.001" required></td>
                                    <td>
                                        <select name="products[0][unit]" class="form-control unit" required>
                                            <option value="">-- Select Unit --</option>
                                            @foreach($units as $unit)
                                                <option value="{{ $unit->ShortName }}">{{ $unit->ShortName }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" name="products[0][price]" class="form-control price" value="0" min="0" step="0.00001" required></td>
                                    <td><input type="text" class="form-control row_total" value="0.00" readonly></td>
                                    <td><span class="text-muted">Generated on update</span></td>
                                    <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn btn-success btn-sm mt-2" id="addRowBtn">＋ Add Product</button>

                <h3>Calculation & Payment</h3>
                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="tax_percentage">Tax (%)</label>
                        <input type="number" name="tax_percentage" id="tax_percentage" class="form-control"
                               value="{{ old('tax_percentage', $purchase->tax_percentage ?? 0) }}" min="0" step="0.01">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="tax_amount">Tax Amount</label>
                        <input type="number" name="tax_amount" id="tax_amount" class="form-control"
                               value="{{ old('tax_amount', $purchase->tax_amount ?? 0) }}" readonly>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="shipping_amount">Shipping Amount</label>
                        <input type="number" name="shipping_amount" id="shipping_amount" class="form-control"
                               value="{{ old('shipping_amount', $purchase->shipping_amount ?? 0) }}" min="0" step="0.01">
                    </div>
                </div>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="discount_amount">Discount Amount (টাকা)</label>

                        <input type="number"
                            name="discount_amount"
                            id="discount_amount"
                            class="form-control"
                            value="{{ old('discount_amount', $purchase->discount_amount ?? 0) }}"
                            min="0"
                            step="0.01">

                        <small class="text-success">
                            Purchase Discount
                        </small>
                    </div>

                    <div class="form-group col-md-4">
                        <label for="subtotal_display">Subtotal</label>
                        <input type="number" id="subtotal_display" class="form-control"
                               value="{{ number_format((float)$purchase->subtotal, 2, '.', '') }}" readonly>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="total_amount">Total Amount</label>
                        <input type="number" name="total_amount" id="total_amount" class="form-control"
                               value="{{ number_format((float)$purchase->total_amount, 2, '.', '') }}" readonly>
                        <small class="text-muted">Subtotal + Tax (Shipping আলাদা)</small>
                    </div>
                    
                    
                </div>

                <div class="row">
                    <div class="form-group col-md-4">
                        <label for="paid_amount">Initial Paid Amount</label>
                        <input type="number" name="paid_amount" id="paid_amount" class="form-control"
                               value="{{ number_format($initialPaymentValue, 2, '.', '') }}"
                               min="0" step="0.01">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="due_amount">Current Due Amount</label>
                        <input type="number" id="due_amount" class="form-control"
                               value="{{ number_format((float)$purchase->total_amount - $allPaidValue, 2, '.', '') }}" readonly>
                        <small class="text-muted">
                            অতিরিক্ত পেমেন্ট: {{ number_format($otherPaymentsValue, 2) }}
                        </small>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="BankName">Bank Name</label>
                        <input type="text" name="BankName" id="BankName" class="form-control"
                               value="{{ old('BankName') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="account_number">Account Number</label>
                        <input type="text" name="account_number" id="account_number" class="form-control"
                               value="{{ old('account_number') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="cheque_number">Cheque Number</label>
                        <input type="text" name="cheque_number" id="cheque_number" class="form-control"
                               value="{{ old('cheque_number') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="transaction_number">Transaction Number</label>
                        <input type="text" name="transaction_number" id="transaction_number" class="form-control"
                               value="{{ old('transaction_number') }}">
                    </div>
                </div>

                <div class="action-row">
                    <button type="button" class="btn btn-secondary" onclick="history.back()">← Back</button>
                    <button type="submit" class="btn btn-primary">Update Purchase</button>
                </div>
            </form>
        </div>
    </div>

    @include('layouts.footer')

    <script>
    (function () {
        'use strict';

        const form = document.getElementById('purchaseEditForm');
        const tbody = document.querySelector('#product_table tbody');
        const units = @json($units->map(fn($u) => $u->ShortName)->values());
        const otherPayments = {{ json_encode($otherPaymentsValue) }};
        let rowIndex = {{ max((int) $purchase->details->count(), 1) }};

        function num(value) {
            const n = parseFloat(String(value ?? '').replace(/,/g, ''));
            return Number.isFinite(n) ? n : 0;
        }

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, c => ({
                '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
            })[c]);
        }

        function calculate() {
            let subtotal = 0;

            tbody.querySelectorAll('tr').forEach(row => {
                const qty = num(row.querySelector('.qty').value);
                const price = num(row.querySelector('.price').value);
                const lineTotal = qty * price;

                row.querySelector('.row_total').value = lineTotal.toFixed(2);
                subtotal += lineTotal;
            });

            const taxPercent = Math.max(0, num(document.getElementById('tax_percentage').value));
            const tax = subtotal * taxPercent / 100;
            const total = subtotal + tax;
            const initialPaid = num(document.getElementById('paid_amount').value);

            document.getElementById('subtotal_display').value = subtotal.toFixed(2);
            document.getElementById('tax_amount').value = tax.toFixed(2);
            document.getElementById('total_amount').value = total.toFixed(2);
            document.getElementById('due_amount').value = (total - initialPaid - otherPayments).toFixed(2);
        }

        function initProductAutocomplete(input) {
            if (!window.jQuery || !jQuery.fn.autocomplete || input.dataset.ready === '1') return;
            input.dataset.ready = '1';

            jQuery(input).autocomplete({
                minLength: 1,
                delay: 250,
                source: function (request, response) {
                    jQuery.getJSON('/product-autocomplete', { term: request.term })
                        .done(function (items) {
                            const list = Array.isArray(items) ? items : [];
                            const exactExists = list.some(item =>
                                String(item.value || item.label || '').trim().toLowerCase() === request.term.trim().toLowerCase()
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
                        .fail(() => response([{
                            id: null,
                            label: '➕ নতুন পণ্য হিসেবে যোগ করুন: ' + request.term,
                            value: request.term,
                            is_new_option: true
                        }]));
                },
                focus: function () { return false; },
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
                        if (num(price.value) === 0) price.value = ui.item.purchase_price ?? 0;
                    }

                    calculate();
                    return false;
                }
            });
        }

        function addRow() {
            const i = rowIndex++;
            const unitOptions = ['<option value="">-- Select Unit --</option>']
                .concat(units.map(u => `<option value="${esc(u)}">${esc(u)}</option>`)).join('');

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="text" name="products[${i}][name]" class="form-control product_search" placeholder="Search or type product name..." autocomplete="off" required>
                    <input type="hidden" name="products[${i}][product_id]" class="product_id">
                    <input type="hidden" name="products[${i}][is_others]" class="is_others" value="0">
                    <small class="stock-info"></small>
                </td>
                <td><input type="number" name="products[${i}][qty]" class="form-control qty" value="1" min="0.001" step="0.001" required></td>
                <td><select name="products[${i}][unit]" class="form-control unit" required>${unitOptions}</select></td>
                <td><input type="number" name="products[${i}][price]" class="form-control price" value="0" min="0" step="0.00001" required></td>
                <td><input type="text" class="form-control row_total" value="0.00" readonly></td>
                <td><span class="text-muted">Generated on update</span></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>`;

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

            if (e.target.matches('.qty, .price, #tax_percentage, #paid_amount')) {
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

                if (!name || qty <= 0 || !unit || (!id && isOthers !== '1')) valid = false;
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
                    document.getElementById('supplier_info').textContent = 'Mobile: ' + (ui.item.mobile || 'N/A');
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
