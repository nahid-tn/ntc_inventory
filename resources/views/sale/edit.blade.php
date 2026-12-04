
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('বিক্রয় সম্পাদনা') }}
        </h2>
    </x-slot>

    <style>
        .sale-edit-page { padding: 28px 12px; background: #f4f7fb; }
        .sale-edit-container { max-width: 1240px; margin: 0 auto; }
        .sale-edit-card { background: #fff; border: 1px solid #e5eaf1; border-radius: 16px; box-shadow: 0 8px 28px rgba(15,23,42,.07); padding: 24px; }
        .sale-page-title { color: #172554; font-size: 1.45rem; font-weight: 800; margin: 0; }
        .sale-subtitle { color: #64748b; font-size: .92rem; margin-top: 5px; }
        .section-heading { display: flex; align-items: center; gap: 10px; color: #1e293b; font-size: 1.05rem; font-weight: 800; margin: 8px 0 14px; }
        .section-heading:before { content: ''; display: block; width: 5px; height: 24px; border-radius: 8px; background: #2563eb; }
        .section-card { background: #fbfdff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; margin-bottom: 20px; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; color: #334155; font-weight: 700; font-size: .9rem; margin-bottom: 6px; }
        .form-control { min-height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 11px; box-shadow: none; }
        .form-control:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(59,130,246,.13); }
        .table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
        .table { margin-bottom: 0; min-width: 940px; }
        .table th, .table td { vertical-align: middle; padding: 8px !important; font-size: 14px !important; }
        .table thead th { background: #eff6ff; color: #1e3a8a; font-weight: 800; border-bottom: 1px solid #dbeafe; white-space: nowrap; }
        .table .form-control, .table .form-select { min-width: 72px; min-height: 38px; height: auto; padding: 6px 8px !important; font-size: 14px !important; border-radius: 7px; }
        .serial-no { font-weight: 800; color: #475569; text-align: center; background: #f8fafc; width: 48px; }
        .qty, .old_qty { text-align: center !important; }
        .price, .old_price, .row_total, .row_total_old, #shipping_amount, #discount_amount, #paid_amount, #total_amount_display, #due_amount_display, input[name="tax_percentage"] { text-align: right !important; }
        .row_total, .row_total_old { background: #f8fafc; font-weight: 700; }
        .stock_info { display: block; margin-top: 4px; color: #64748b; font-size: 12px; }
        .new-product-info { display: block; margin-top: 4px; color: #b45309; font-size: 12px; font-weight: 700; }
        .narration { min-width: 100px; }
        .btn { border-radius: 8px; font-weight: 700; padding: 9px 14px; }
        .btn-sm { padding: 6px 10px !important; font-size: 13px !important; }
        .btn-add-row { margin-top: 12px; }
        .summary-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; height: 100%; }
        .summary-box.total-box { background: #eff6ff; border-color: #bfdbfe; }
        .summary-box.total-box input { font-weight: 800; color: #1d4ed8; }
        .form-actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; padding-top: 18px; border-top: 1px solid #e2e8f0; }
        .alert-danger { border-radius: 10px; }
        .ui-autocomplete { z-index: 99999 !important; max-height: 260px; overflow-y: auto; overflow-x: hidden; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 5px; }
        .ui-menu-item-wrapper { padding: 8px 10px; cursor: pointer; }
        .ui-state-active { background: #eff6ff !important; color: #1d4ed8 !important; border: 1px solid #bfdbfe !important; }
        @media (max-width: 767px) {
            .sale-edit-page { padding: 14px 8px; }
            .sale-edit-card { padding: 14px; }
            .section-card { padding: 12px; }
            .sale-page-title { font-size: 1.2rem; }
        }
    </style>

    @php
        /*
        |--------------------------------------------------------------------------
        | Unit options
        |--------------------------------------------------------------------------
        */

        $unitOptions = collect($units ?? [])->map(function ($unit) {
            $attrs = method_exists($unit, 'getAttributes')
                ? $unit->getAttributes()
                : (array) $unit;

            $value = $attrs['unit_name']
                ?? $attrs['name']
                ?? $attrs['unit']
                ?? $attrs['short_name']
                ?? $attrs['ShortName']
                ?? $attrs['symbol']
                ?? $attrs['title']
                ?? null;

            $label = $attrs['unit_name_bn']
                ?? $attrs['name_bn']
                ?? $attrs['unit_name']
                ?? $attrs['name']
                ?? $attrs['unit']
                ?? $attrs['short_name']
                ?? $attrs['ShortName']
                ?? $attrs['symbol']
                ?? $attrs['title']
                ?? $value;

            if ($value === null || trim((string) $value) === '') {
                return null;
            }

            return [
                'value' => trim((string) $value),
                'label' => trim((string) $label),
            ];
        })->filter()->unique('value')->values();

        $standardUnits = collect([
            ['value' => 'set',  'label' => 'সেট'],
            ['value' => 'kg',   'label' => 'কেজি'],
            ['value' => 'pcs',  'label' => 'পিস'],
            ['value' => 'box',  'label' => 'বক্স'],
            ['value' => 'dram', 'label' => 'ড্রাম'],
        ]);

        $unitOptions = $standardUnits
            ->concat($unitOptions)
            ->unique('value')
            ->values();

        $paidAmount = $sale->receivedPayments->sum('amount');
        $dueAmount = (float) $sale->total_amount - (float) $paidAmount;
    @endphp

    <div class="sale-edit-page">
        <div class="sale-edit-container">

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="sale-edit-card">

                <div class="mb-4">
                    <h1 class="sale-page-title">বিক্রয় সম্পাদনা</h1>
                    <p class="sale-subtitle">
                        ইনভয়েস, পণ্য, মূল্য এবং পেমেন্টের তথ্য যাচাই করে আপডেট করুন।
                    </p>
                </div>

                <form action="{{ route('sale.update', $sale->id) }}"
                      method="post"
                      id="saleForm">

                    @csrf
                    @method('PUT')

                    {{-- গ্রাহক ও ইনভয়েস --}}
                    <div class="section-card">
                        <h3 class="section-heading">গ্রাহক ও ইনভয়েসের তথ্য</h3>

                        <div class="form-row mb-0">

                            <div class="form-group col-md-2">
                                <label>ইনভয়েস নং <span class="text-danger">*</span></label>
                                <input type="text"
                                       name="invoice_no"
                                       class="form-control"
                                       value="{{ old('invoice_no', $sale->invoice_no) }}"
                                       required>
                            </div>

                            <div class="form-group col-md-4">
                                <label>গ্রাহকের নাম</label>

                                <input type="text"
                                       id="customer_search"
                                       class="form-control"
                                       placeholder="গ্রাহক খুঁজুন..."
                                       autocomplete="off"
                                       required
                                       value="{{ old('customer_search', $sale->customer->customer_name ?? '') }}">

                                <input type="hidden"
                                       name="customer_id"
                                       id="customer_id"
                                       value="{{ old('customer_id', $sale->customer_id) }}">

                                <small class="text-muted" id="customer_info">
                                    @if($sale->customer)
                                        মোবাইল: {{ $sale->customer->mobile ?? '' }}
                                        | ঠিকানা: {{ $sale->customer->address ?? '' }}
                                    @endif
                                </small>
                            </div>

                            <div class="form-group col-md-2">
                                <label>বিক্রয়ের তারিখ</label>
                                <input type="date"
                                       name="sale_date"
                                       class="form-control"
                                       value="{{ old('sale_date', \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d')) }}"
                                       required>
                            </div>

                        </div>
                    </div>

                    {{-- নতুন পণ্য --}}
                    <div class="section-card">

                        <h3 class="section-heading">নতুন পণ্য</h3>

                        <div class="alert alert-info py-2">
                            পণ্য খুঁজে না পেলে অটোকমপ্লিট তালিকা থেকে
                            <strong>অন্যান্য (নতুন পণ্য হিসেবে যোগ করুন)</strong>
                            নির্বাচন করুন।
                        </div>

                        <div class="table-wrap">
                            <table class="table table-bordered" id="product_table">
                                <thead>
                                    <tr>
                                        <th style="width:5%;">ক্রমিক</th>
                                        <th style="width:36%;">পণ্য</th>
                                        <th style="width:7%;">পরিমাণ</th>
                                        <th style="width:10%;">একক</th>
                                        <th style="width:8%;">একক মূল্য</th>
                                        <th style="width:10%;">মোট</th>
                                        <th style="width:10%;">বিবরণ</th>
                                        <th style="width:10%;">কার্যক্রম</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($sale->details as $index => $item)
                                        @php
                                            $currentUnit = trim((string) old(
                                                "products.$index.unit",
                                                $item->unit ?? 'pcs'
                                            ));

                                            $hasCurrentUnit = $unitOptions->contains(
                                                fn ($option) => $option['value'] === $currentUnit
                                            );

                                            $isOthers = empty($item->product_id)
                                                || !$item->product;
                                        @endphp

                                        <tr>
                                            <td class="serial-no"></td>

                                            <td>
                                                <input type="text"
                                                       name="products[{{ $index }}][product_name]"
                                                       class="form-control product_search"
                                                       placeholder="পণ্য খুঁজুন অথবা নতুন পণ্যের নাম লিখুন"
                                                       value="{{ old("products.$index.product_name", $item->product->product_name ?? '') }}"
                                                       autocomplete="off">

                                                <input type="hidden"
                                                       name="products[{{ $index }}][product_id]"
                                                       class="product_id"
                                                       value="{{ $isOthers ? '' : $item->product_id }}">

                                                <input type="hidden"
                                                       name="products[{{ $index }}][is_others]"
                                                       class="is_others"
                                                       value="{{ $isOthers ? '1' : '0' }}">

                                                <small class="stock_info">
                                                    @if(!$isOthers)
                                                        স্টক: {{ $item->product->stock ?? 0 }}
                                                    @endif
                                                </small>

                                                <small class="new-product-info"
                                                       style="{{ $isOthers ? '' : 'display:none;' }}">
                                                    নতুন পণ্য হিসেবে যোগ হবে
                                                </small>
                                            </td>

                                            <td>
                                                <input type="text"
                                                       name="products[{{ $index }}][qty]"
                                                       class="form-control qty bn-number"
                                                       value="{{ old("products.$index.qty", $item->qty) }}"
                                                       required>
                                            </td>

                                            <td>
                                                <select name="products[{{ $index }}][unit]"
                                                        class="form-control unit"
                                                        required>

                                                    @if($currentUnit !== '' && !$hasCurrentUnit)
                                                        <option value="{{ $currentUnit }}" selected>
                                                            {{ $currentUnit }}
                                                        </option>
                                                    @endif

                                                    @foreach($unitOptions as $unitOption)
                                                        <option value="{{ $unitOption['value'] }}"
                                                            {{ $currentUnit === $unitOption['value'] ? 'selected' : '' }}>
                                                            {{ $unitOption['label'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>

                                            <td>
                                                <input type="text"
                                                       name="products[{{ $index }}][price]"
                                                       class="form-control price bn-number"
                                                       value="{{ old("products.$index.price", $item->price) }}"
                                                       required>
                                            </td>

                                            <td>
                                                <input type="text"
                                                       class="form-control row_total"
                                                       value="{{ $item->total }}"
                                                       readonly>
                                            </td>

                                            <td>
                                                <input type="text"
                                                       name="products[{{ $index }}][narration]"
                                                       class="form-control narration"
                                                       value="{{ old("products.$index.narration", $item->narration) }}">
                                            </td>

                                            <td>
                                                <button type="button"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="removeRow(this)">
                                                    মুছুন
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="button"
                                class="btn btn-success btn-sm btn-add-row"
                                onclick="addRow()">
                            ＋ নতুন পণ্য যোগ করুন
                        </button>
                    </div>

                    {{-- পুরাতন পণ্য --}}
                    <div class="section-card">

                        <h3 class="section-heading">পুরাতন পণ্য / এক্সচেঞ্জ</h3>

                        <div class="table-wrap">
                            <table class="table table-bordered" id="old_product_table">

                                <thead>
                                    <tr>
                                        <th style="width:6%;">ক্রমিক</th>
                                        <th style="width:25%;">পণ্য</th>
                                        <th style="width:10%;">পরিমাণ</th>
                                        <th style="width:10%;">একক</th>
                                        <th style="width:12%;">একক মূল্য</th>
                                        <th style="width:12%;">মোট</th>
                                        <th style="width:15%;">বিবরণ</th>
                                        <th style="width:10%;">কার্যক্রম</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @php $oldRowIndex = 0; @endphp

                                    @foreach($sale->oldProductPurchases as $purchase)
                                        @foreach($purchase->details as $i)
                                            @php
                                                $currentOldUnit = trim((string) old(
                                                    "old_products.$oldRowIndex.unit",
                                                    $i->unit ?? 'pcs'
                                                ));

                                                $hasCurrentOldUnit = $unitOptions->contains(
                                                    fn ($option) => $option['value'] === $currentOldUnit
                                                );
                                            @endphp

                                            <tr>
                                                <td class="serial-no"></td>

                                                <td>
                                                    <select name="old_products[{{ $oldRowIndex }}][product_name]"
                                                            class="form-control old_product_name"
                                                            required>
                                                        <option value="">-- পণ্যের নাম নির্বাচন করুন --</option>

                                                        @foreach($old_products as $old_product)
                                                            <option value="{{ $old_product->product_name }}"
                                                                {{ (isset($i->oldProduct) && $i->oldProduct->product_name == $old_product->product_name) ? 'selected' : '' }}>
                                                                {{ $old_product->product_name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>

                                                <td>
                                                    <input type="text"
                                                           name="old_products[{{ $oldRowIndex }}][qty]"
                                                           class="form-control old_qty bn-number"
                                                           value="{{ old("old_products.$oldRowIndex.qty", $i->qty) }}">
                                                </td>

                                                <td>
                                                    <select name="old_products[{{ $oldRowIndex }}][unit]"
                                                            class="form-control old_unit">

                                                        @if($currentOldUnit !== '' && !$hasCurrentOldUnit)
                                                            <option value="{{ $currentOldUnit }}" selected>
                                                                {{ $currentOldUnit }}
                                                            </option>
                                                        @endif

                                                        @foreach($unitOptions as $unitOption)
                                                            <option value="{{ $unitOption['value'] }}"
                                                                {{ $currentOldUnit === $unitOption['value'] ? 'selected' : '' }}>
                                                                {{ $unitOption['label'] }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>

                                                <td>
                                                    <input type="text"
                                                           name="old_products[{{ $oldRowIndex }}][price]"
                                                           class="form-control old_price bn-number"
                                                           value="{{ old("old_products.$oldRowIndex.price", $i->price) }}">
                                                </td>

                                                <td>
                                                    <input type="text"
                                                           class="form-control row_total_old"
                                                           readonly>
                                                </td>

                                                <td>
                                                    <input type="text"
                                                           name="old_products[{{ $oldRowIndex }}][narration]"
                                                           class="form-control narration"
                                                           value="{{ old("old_products.$oldRowIndex.narration", $i->narration) }}">
                                                </td>

                                                <td>
                                                    <button type="button"
                                                            class="btn btn-danger btn-sm"
                                                            onclick="removeRow(this)">
                                                        মুছুন
                                                    </button>
                                                </td>
                                            </tr>

                                            @php $oldRowIndex++; @endphp
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <button type="button"
                                class="btn btn-success btn-sm btn-add-row"
                                onclick="addOldRow()">
                            ＋ পুরাতন পণ্য যোগ করুন
                        </button>
                    </div>

                    {{-- বিলের হিসাব ও পেমেন্ট --}}
                    <div class="section-card">

                        <h3 class="section-heading">বিলের হিসাব ও পেমেন্ট</h3>

                        <div class="form-row mb-3">

                            <div class="form-group col-md-4">
                                <label>কর %</label>
                                <input type="text"
                                       class="form-control bn-number"
                                       name="tax_percentage"
                                       value="{{ old('tax_percentage', $sale->tax_percentage) }}">
                            </div>

                            <div class="form-group col-md-4">
                                <label>শিপিং</label>
                                <input type="text"
                                       class="form-control bn-number"
                                       id="shipping_amount"
                                       name="shipping_amount"
                                       value="{{ old('shipping_amount', $sale->shipping_amount) }}">
                            </div>

                            <div class="form-group col-md-4">
                                <label>মোট পরিমাণ</label>
                                <input type="text"
                                       class="form-control"
                                       id="total_amount_display"
                                       readonly>

                                <input type="hidden"
                                       name="total_amount"
                                       id="total_amount">
                            </div>
                        </div>

                        <div class="form-row mb-3">

                            <div class="form-group col-md-4">
                                <label>ছাড়ের পরিমাণ</label>
                                <input type="text"
                                       name="discount_amount"
                                       id="discount_amount"
                                       class="form-control bn-number"
                                       value="{{ old('discount_amount', $sale->discount_amount) }}">
                            </div>

                            <div class="form-group col-md-4">
                                <label>পরিশোধিত পরিমাণ</label>
                                <input type="text"
                                       inputmode="decimal"
                                       class="form-control bn-number"
                                       name="paid_amount"
                                       id="paid_amount"
                                       value="{{ old('paid_amount', number_format($paidAmount, 2, '.', '')) }}">
                            </div>

                            <div class="form-group col-md-4">
                                <label>বাকি পরিমাণ</label>
                                <input type="text"
                                       class="form-control"
                                       id="due_amount_display"
                                       value="{{ number_format($dueAmount, 2, '.', '') }}"
                                       readonly>

                                <input type="hidden"
                                       name="due_amount"
                                       id="due_amount"
                                       value="{{ number_format($dueAmount, 2, '.', '') }}">
                            </div>
                        </div>

                        <div class="form-row mb-3">

                            <div class="form-group col-md-4">
                                <label>পেমেন্ট পদ্ধতি</label>

                                @php
                                    $paymentMethods = [
                                        'cash'   => 'নগদ',
                                        'bank'   => 'ব্যাংক',
                                        'mobile' => 'মোবাইল ব্যাংকিং',
                                        'cheque' => 'চেক',
                                    ];

                                    $currentMethod = old(
                                        'payment_method',
                                        $sale->payment_method
                                    );
                                @endphp

                                <select name="payment_method"
                                        class="form-control"
                                        required>
                                    <option value="">-- পদ্ধতি নির্বাচন করুন --</option>

                                    @foreach($paymentMethods as $value => $label)
                                        <option value="{{ $value }}"
                                            {{ (string) $currentMethod === (string) $value ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach

                                    @if(!empty($currentMethod) && !array_key_exists($currentMethod, $paymentMethods))
                                        <option value="{{ $currentMethod }}" selected>
                                            {{ $currentMethod }}
                                        </option>
                                    @endif
                                </select>
                            </div>

                            <div class="form-group col-md-4">
                                <label>গ্যারান্টি সময়কাল</label>
                                <input type="text"
                                       class="form-control"
                                       id="warranty_period"
                                       name="warranty_period"
                                       value="{{ old('warranty_period', $sale->warranty_period) }}">
                            </div>

                            <div class="form-group col-md-4">
                                <label>ব্যাটারি বডি তারিখ</label>
                                <input type="date"
                                       class="form-control"
                                       id="body_date"
                                       name="body_date"
                                       value="{{ $sale->body_date ? \Carbon\Carbon::parse($sale->body_date)->format('Y-m-d') : '' }}">
                            </div>

                        </div>

                        <div class="form-group">
                            <label>নোট</label>
                            <input type="text"
                                   class="form-control"
                                   id="note"
                                   name="note"
                                   value="{{ old('note', $sale->note) }}">
                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                onclick="history.back()">
                            ← পিছনে
                        </button>

                        <button type="submit" class="btn btn-primary">
                            ✓ বিক্রয় আপডেট করুন
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <br>
        <span>@include('layouts.footer')</span>
    </div>

    <script>
        // =========================================================
        // বাংলা ↔ ইংরেজি সংখ্যা
        // =========================================================

        const bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];

        function toBn(value) {
            if (value === null || value === undefined || value === '') {
                return '';
            }

            return value.toString().replace(/\d/g, digit => bnDigits[digit]);
        }

        function toEn(value) {
            if (value === null || value === undefined) {
                return '';
            }

            const map = {
                '০':'0', '১':'1', '২':'2', '৩':'3', '৪':'4',
                '৫':'5', '৬':'6', '৭':'7', '৮':'8', '৯':'9'
            };

            return value.toString().replace(/[০-৯]/g, digit => map[digit]);
        }

        function formatBn(value) {
            const number = parseFloat(toEn(value)) || 0;
            return toBn(number.toFixed(2));
        }

        function numberValue(value) {
            return parseFloat(toEn(value)) || 0;
        }

        // =========================================================
        // JavaScript data
        // =========================================================

        let rowIndex = {{ $sale->details->count() }};
        let oldRowIndex = {{ $oldRowIndex }};

        const oldProductsList = @json($old_products->pluck('product_name'));
        const unitOptionsForJs = @json($unitOptions);

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
        }

        // =========================================================
        // Serial number
        // =========================================================

        function updateSerialNumbers() {
            document.querySelectorAll('#product_table tbody tr').forEach(function (row, index) {
                const cell = row.querySelector('.serial-no');
                if (cell) cell.textContent = toBn(index + 1);
            });

            document.querySelectorAll('#old_product_table tbody tr').forEach(function (row, index) {
                const cell = row.querySelector('.serial-no');
                if (cell) cell.textContent = toBn(index + 1);
            });
        }

        // =========================================================
        // Row total
        // =========================================================

        function updateRowTotal(row) {
            const qty = row.querySelector('.qty');
            const price = row.querySelector('.price');

            if (qty && price) {
                const total = numberValue(qty.value) * numberValue(price.value);
                const output = row.querySelector('.row_total');

                if (output) output.value = formatBn(total);
            }

            const oldQty = row.querySelector('.old_qty');
            const oldPrice = row.querySelector('.old_price');

            if (oldQty && oldPrice) {
                const total = numberValue(oldQty.value) * numberValue(oldPrice.value);
                const output = row.querySelector('.row_total_old');

                if (output) output.value = formatBn(total);
            }
        }

        // =========================================================
        // Grand total
        // =========================================================

        function calculateGrandTotal() {
            let newTotal = 0;
            let oldTotal = 0;

            document.querySelectorAll('#product_table .row_total').forEach(function (el) {
                newTotal += numberValue(el.value);
            });

            document.querySelectorAll('#old_product_table .row_total_old').forEach(function (el) {
                oldTotal += numberValue(el.value);
            });

            const taxInput = document.querySelector('[name="tax_percentage"]');

            const taxPercent = taxInput
                ? numberValue(taxInput.value)
                : 0;

            const taxAmount = newTotal * taxPercent / 100;

            const shipping = numberValue(
                document.getElementById('shipping_amount').value
            );

            const discount = numberValue(
                document.getElementById('discount_amount').value
            );

            // মোট বিল শূন্যের নিচে যাবে না।
            const total = Math.max(
                0,
                newTotal + taxAmount + shipping - oldTotal - discount
            );

            document.getElementById('total_amount_display').value = formatBn(total);
            document.getElementById('total_amount').value = total.toFixed(2);

            calculateDue();
        }

        // =========================================================
        // Due calculation
        // =========================================================

        function calculateDue() {
            const total = numberValue(
                document.getElementById('total_amount').value
            );

            const paid = numberValue(
                document.getElementById('paid_amount').value
            );

            // অতিরিক্ত পরিশোধ হলে বাকি ঋণাত্মক দেখাবে।
            const due = total - paid;

            document.getElementById('due_amount_display').value = formatBn(due);
            document.getElementById('due_amount').value = due.toFixed(2);
        }

        // =========================================================
        // Add new product row
        // =========================================================

        function addRow() {
            const tbody = document.querySelector('#product_table tbody');
            const row = tbody.insertRow();

            row.innerHTML = `
                <td class="serial-no"></td>

                <td>
                    <input type="text"
                           name="products[${rowIndex}][product_name]"
                           class="form-control product_search"
                           placeholder="পণ্য খুঁজুন অথবা নতুন পণ্যের নাম লিখুন"
                           autocomplete="off">

                    <input type="hidden"
                           name="products[${rowIndex}][product_id]"
                           class="product_id">

                    <input type="hidden"
                           name="products[${rowIndex}][is_others]"
                           class="is_others"
                           value="0">

                    <small class="stock_info"></small>
                    <small class="new-product-info" style="display:none;">
                        নতুন পণ্য হিসেবে যোগ হবে
                    </small>
                </td>

                <td>
                    <input type="text"
                           name="products[${rowIndex}][qty]"
                           class="form-control qty bn-number"
                           value="১"
                           required>
                </td>

                <td>
                    <select name="products[${rowIndex}][unit]"
                            class="form-control unit"
                            required>
                        ${unitOptionsForJs.map(u =>
                            `<option value="${escapeHtml(u.value)}">${escapeHtml(u.label)}</option>`
                        ).join('')}
                    </select>
                </td>

                <td>
                    <input type="text"
                           name="products[${rowIndex}][price]"
                           class="form-control price bn-number"
                           value="০"
                           required>
                </td>

                <td>
                    <input type="text"
                           class="form-control row_total"
                           value="০.০০"
                           readonly>
                </td>

                <td>
                    <input type="text"
                           name="products[${rowIndex}][narration]"
                           class="form-control narration">
                </td>

                <td>
                    <button type="button"
                            class="btn btn-danger btn-sm"
                            onclick="removeRow(this)">
                        মুছুন
                    </button>
                </td>
            `;

            rowIndex++;

            updateRowTotal(row);
            updateSerialNumbers();

            const qtyInput = row.querySelector('.qty');
            if (qtyInput) qtyInput.focus();
        }

        // =========================================================
        // Add old product row
        // =========================================================

        function addOldRow() {
            const tbody = document.querySelector('#old_product_table tbody');
            const row = tbody.insertRow();

            let options = '<option value="">-- পণ্যের নাম নির্বাচন করুন --</option>';

            oldProductsList.forEach(function (productName) {
                const safeName = escapeHtml(productName);

                options += `
                    <option value="${safeName}">
                        ${safeName}
                    </option>
                `;
            });

            row.innerHTML = `
                <td class="serial-no"></td>

                <td>
                    <select name="old_products[${oldRowIndex}][product_name]"
                            class="form-control old_product_name"
                            required>
                        ${options}
                    </select>
                </td>

                <td>
                    <input type="text"
                           name="old_products[${oldRowIndex}][qty]"
                           class="form-control old_qty bn-number"
                           value="০">
                </td>

                <td>
                    <select name="old_products[${oldRowIndex}][unit]"
                            class="form-control old_unit">
                        ${unitOptionsForJs.map(u =>
                            `<option value="${escapeHtml(u.value)}">${escapeHtml(u.label)}</option>`
                        ).join('')}
                    </select>
                </td>

                <td>
                    <input type="text"
                           name="old_products[${oldRowIndex}][price]"
                           class="form-control old_price bn-number"
                           value="০">
                </td>

                <td>
                    <input type="text"
                           class="form-control row_total_old"
                           value="০.০০"
                           readonly>
                </td>

                <td>
                    <input type="text"
                           name="old_products[${oldRowIndex}][narration]"
                           class="form-control narration">
                </td>

                <td>
                    <button type="button"
                            class="btn btn-danger btn-sm"
                            onclick="removeRow(this)">
                        মুছুন
                    </button>
                </td>
            `;

            oldRowIndex++;

            updateRowTotal(row);
            updateSerialNumbers();
        }

        // =========================================================
        // Remove row
        // =========================================================

        function removeRow(button) {
            const row = button.closest('tr');

            if (row) row.remove();

            updateSerialNumbers();
            calculateGrandTotal();
        }

        // =========================================================
        // Input events
        // =========================================================

        document.addEventListener('input', function (event) {
            const target = event.target;
            const row = target.closest('tr');

            if (row) {
                if (
                    target.classList.contains('qty') ||
                    target.classList.contains('price') ||
                    target.classList.contains('old_qty') ||
                    target.classList.contains('old_price')
                ) {
                    updateRowTotal(row);
                    calculateGrandTotal();
                }

                /*
                 * পণ্যের নাম হাতে পরিবর্তন করলে আগের Product ID বাতিল।
                 * ব্যবহারকারীকে আবার autocomplete থেকে পণ্য নির্বাচন করতে হবে
                 * অথবা "অন্যান্য" নির্বাচন করতে হবে।
                 */
                if (target.classList.contains('product_search')) {
                    const productId = row.querySelector('.product_id');
                    const isOthers = row.querySelector('.is_others');

                    if (productId) productId.value = '';
                    if (isOthers) isOthers.value = '0';

                    const stockInfo = row.querySelector('.stock_info');
                    const newInfo = row.querySelector('.new-product-info');

                    if (stockInfo) stockInfo.textContent = '';
                    if (newInfo) newInfo.style.display = 'none';
                }
            }

            if (
                target.id === 'shipping_amount' ||
                target.id === 'discount_amount' ||
                target.name === 'tax_percentage'
            ) {
                calculateGrandTotal();
            }

            if (target.id === 'paid_amount') {
                calculateDue();
            }
        });

        // =========================================================
        // Customer autocomplete
        // =========================================================

        if (window.jQuery && typeof $.fn.autocomplete === 'function') {

            $('#customer_search').autocomplete({
                source: "{{ route('customer.autocomplete') }}",
                minLength: 1,

                select: function (event, ui) {
                    $('#customer_search').val(ui.item.value);
                    $('#customer_id').val(ui.item.id);

                    $('#customer_info').text(
                        'মোবাইল: ' + toBn(ui.item.mobile ?? '') +
                        ' | ঠিকানা: ' + (ui.item.address ?? '')
                    );

                    return false;
                }
            });

            // গ্রাহকের নাম পরিবর্তন করলে পুরোনো ID বাতিল।
            $('#customer_search').on('input', function () {
                $('#customer_id').val('');
                $('#customer_info').text('');
            });

            // =====================================================
            // Product autocomplete
            // =====================================================

            $(document).on('focus', '.product_search', function () {

                const input = $(this);

                if (input.data('ui-autocomplete')) {
                    return;
                }

                input.autocomplete({

                    minLength: 1,

                    source: function (request, response) {

                        $.getJSON(
                            "{{ route('product.autocomplete') }}",
                            { term: request.term },
                            function (data) {

                                let products = Array.isArray(data)
                                    ? data
                                    : [];

                                /*
                                 * পণ্য না পাওয়া গেলে নতুন পণ্য হিসেবে
                                 * যোগ করার অপশন দেখানো হবে।
                                 */
                                if (products.length === 0) {

                                    response([{
                                        label: '➕ ' + request.term +
                                            ' (নতুন পণ্য হিসেবে যোগ করুন)',

                                        value: request.term,

                                        is_others: true
                                    }]);

                                    return;
                                }

                                response(products);
                            }
                        ).fail(function () {
                            response([{
                                label: '➕ ' + request.term +
                                    ' (নতুন পণ্য হিসেবে যোগ করুন)',

                                value: request.term,

                                is_others: true
                            }]);
                        });
                    },

                    select: function (event, ui) {

                        const row = $(this).closest('tr');

                        const productId = row.find('.product_id');
                        const isOthers = row.find('.is_others');

                        const stockInfo = row.find('.stock_info');
                        const newInfo = row.find('.new-product-info');

                        const priceInput = row.find('.price');

                        if (ui.item.is_others) {

                            // নতুন পণ্য
                            productId.val('');
                            isOthers.val('1');

                            stockInfo.text('');
                            newInfo.show();

                            $(this).val(ui.item.value);

                            // নতুন পণ্যের মূল্য ব্যবহারকারী লিখবেন।
                            priceInput.val('০');

                            row.find('.qty').trigger('input');

                            priceInput.focus();

                        } else {

                            // আগে থেকে থাকা পণ্য
                            productId.val(ui.item.id);
                            isOthers.val('0');

                            newInfo.hide();

                            stockInfo.text(
                                'স্টক: ' + toBn(ui.item.stock ?? 0)
                            );

                            $(this).val(ui.item.value);

                            /*
                             * বিক্রয় মূল্য নির্ধারণ:
                             * wholesale_price থাকলে সেটি,
                             * না থাকলে selling_price,
                             * তারপর purchase_price।
                             */
                            const productPrice =
                                ui.item.wholesale_price ??
                                ui.item.selling_price ??
                                ui.item.purchase_price ??
                                0;

                            priceInput.val(toBn(productPrice));

                            row.find('.qty').trigger('input');
                        }

                        calculateGrandTotal();

                        return false;
                    }
                });
            });
        }

        // =========================================================
        // Form validation and submit
        // =========================================================

        document.getElementById('saleForm').addEventListener('submit', function (event) {

            const customerId = document.getElementById('customer_id').value;

            if (!customerId) {
                event.preventDefault();

                alert('অনুগ্রহ করে অটোকমপ্লিট থেকে গ্রাহক নির্বাচন করুন।');

                document.getElementById('customer_search').focus();
                return;
            }

            const productRows = document.querySelectorAll(
                '#product_table tbody tr'
            );

            if (productRows.length === 0) {
                event.preventDefault();

                alert('কমপক্ষে একটি পণ্য যোগ করুন।');
                return;
            }

            let invalidProduct = false;
            let invalidMessage = '';

            productRows.forEach(function (row, index) {

                const productName = row.querySelector('.product_search')?.value.trim() ?? '';
                const productId = row.querySelector('.product_id')?.value ?? '';
                const isOthers = row.querySelector('.is_others')?.value ?? '0';

                const qty = numberValue(
                    row.querySelector('.qty')?.value
                );

                const unit = row.querySelector('.unit')?.value ?? '';

                if (qty <= 0) {
                    invalidProduct = true;
                    invalidMessage = `পণ্যের ${index + 1} নম্বর সারিতে পরিমাণ সঠিকভাবে দিন।`;
                    return;
                }

                if (!productName) {
                    invalidProduct = true;
                    invalidMessage = `পণ্যের ${index + 1} নম্বর সারিতে পণ্যের নাম দিন।`;
                    return;
                }

                if (!unit) {
                    invalidProduct = true;
                    invalidMessage = `পণ্যের ${index + 1} নম্বর সারিতে একক নির্বাচন করুন।`;
                    return;
                }

                if (isOthers === '1') {
                    // নতুন পণ্যের নাম ও একক থাকা আবশ্যক।
                    return;
                }

                if (!productId) {
                    invalidProduct = true;
                    invalidMessage =
                        `পণ্যের ${index + 1} নম্বর সারির পণ্যটি অটোকমপ্লিট থেকে নির্বাচন করুন অথবা নতুন পণ্য হিসেবে যোগ করুন।`;
                }
            });

            if (invalidProduct) {
                event.preventDefault();
                alert(invalidMessage);
                return;
            }

            // সার্ভারে পাঠানোর আগে বাংলা সংখ্যা ইংরেজি করা।
            document.querySelectorAll('.bn-number').forEach(function (input) {
                input.value = toEn(input.value);
            });

            // পেমেন্ট ফিল্ডও ইংরেজি সংখ্যায় পাঠানো হবে।
            const paidInput = document.getElementById('paid_amount');

            if (paidInput) {
                paidInput.value = toEn(paidInput.value);
            }

            calculateGrandTotal();
        });

        // =========================================================
        // Page load
        // =========================================================

        document.addEventListener('DOMContentLoaded', function () {

            document.querySelectorAll('.bn-number').forEach(function (input) {
                if (input.value !== '' && !isNaN(numberValue(input.value))) {
                    input.value = toBn(numberValue(input.value));
                }
            });

            document.querySelectorAll('#product_table tbody tr').forEach(function (row) {
                updateRowTotal(row);
            });

            document.querySelectorAll('#old_product_table tbody tr').forEach(function (row) {
                updateRowTotal(row);
            });

            updateSerialNumbers();
            calculateGrandTotal();
        });
    </script>

</x-app-layout>
