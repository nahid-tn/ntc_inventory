
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Sales Replacement Details') }}
        </h2>
    </x-slot>

    <style>
        .replacement-wrapper {
            font-family: 'SolaimanLipi', sans-serif;
            color: #333;
            font-size: 13px;
        }

        .company-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 8px 10px 12px;
            border-bottom: 2px solid #333;
            margin-bottom: 10px;
            text-align: center;
        }

        .company-logo {
            width: 85px;
            height: 85px;
            object-fit: contain;
        }

        .company-details {
            text-align: center;
            line-height: 1.35;
        }

        .company-name {
            font-size: 23px;
            font-weight: bold;
            margin: 0;
        }

        .company-name-bangla {
            font-size: 19px;
            font-weight: bold;
            margin: 0;
        }

        .company-nick {
            font-size: 13px;
            font-weight: bold;
        }

        .document-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 10px 0;
        }

        .section-title {
            font-size: 15px;
            font-weight: bold;
            margin: 12px 0 5px;
        }

        .replacement-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .replacement-table th,
        .replacement-table td {
            border: .5px solid #999;
            padding: 5px 8px;
            vertical-align: middle;
            line-height: 1.2;
            font-size: 14px;
        }

        .replacement-table th {
            background: #f2f2f2;
            font-weight: bold;
        }

        .info-table th {
            width: 20%;
            text-align: left;
        }

        .info-table td {
            text-align: left;
        }

        .product-table th:first-child {
            width: 20%;
        }

        .product-table th:nth-child(2),
        .product-table th:nth-child(3) {
            width: 40%;
        }

        .product-heading {
            background: #e8eef7 !important;
            font-size: 14px !important;
            text-align: center;
            padding: 5px !important;
        }

        .row-label {
            background: #f5f5f5;
            font-weight: bold;
            text-align: left;
        }

        .text-left {
            text-align: left !important;
        }

        .text-right {
            text-align: right !important;
        }

        .text-center {
            text-align: center !important;
        }

        .fee-row td {
            font-weight: bold;
            background: #fff8e6;
        }

        .positive {
            color: #15803d;
            font-weight: bold;
        }

        .negative {
            color: #dc2626;
            font-weight: bold;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .action-buttons a {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
            font-size: 13px;
        }

        .btn-pdf {
            background: #2563eb;
        }

        .btn-back {
            background: #4b5563;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }

        .signatures div {
            width: 35%;
            text-align: center;
        }

        .signatures p {
            border-top: 1px solid #333;
            padding-top: 5px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white !important;
            }

            .replacement-wrapper {
                padding: 0 !important;
            }

            .replacement-table {
                page-break-inside: avoid;
            }

            .company-header {
                break-inside: avoid;
            }

            .section-title {
                page-break-after: avoid;
            }
        }

        @media(max-width: 640px) {
            .company-header {
                flex-direction: column;
                gap: 6px;
            }

            .replacement-table th,
            .replacement-table td {
                padding: 4px 5px;
                font-size: 11px;
                line-height: 1.2;
            }

            .company-name {
                font-size: 20px;
            }

            .company-name-bangla {
                font-size: 17px;
            }

            .company-logo {
                width: 70px;
                height: 70px;
            }

            .signatures {
                margin-top: 25px;
            }
        }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-4 replacement-wrapper">

                {{-- Success / Error Message --}}
                @if(session('success'))
                    <div class="alert alert-success mb-4">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger mb-4">
                        {{ session('error') }}
                    </div>
                @endif

                @php
                    /*
                    |--------------------------------------------------------------------------
                    | Company Information
                    |--------------------------------------------------------------------------
                    */

                    $companyNameEnglish = $companyInfo?->company_name_english
                        ?? 'Nafis Trade Corporation';

                    $companyNameBangla = $companyInfo?->company_name_bangla
                        ?? 'নাফিস ট্রেড কর্পোরেশন';

                    $companyNickEnglish = $companyInfo?->company_nick_name_english;
                    $companyNickBangla = $companyInfo?->company_nick_name_bangla;

                    $companyAddressEnglish = $companyInfo?->company_address_english;
                    $companyAddressBangla = $companyInfo?->company_address_bangla;

                    $companyPhoneEnglish = $companyInfo?->company_phone_english;
                    $companyPhoneBangla = $companyInfo?->company_phone_bangla;

                    $companyEmail = $companyInfo?->email;

                    /*
                    |--------------------------------------------------------------------------
                    | Logo Path
                    |--------------------------------------------------------------------------
                    */

                    $logo = !empty($companyInfo?->logo)
                        ? asset(ltrim($companyInfo->logo, '/'))
                        : null;

                    /*
                    |--------------------------------------------------------------------------
                    | Sale & Replacement Information
                    |--------------------------------------------------------------------------
                    */

                    $saleDate = $replacement->sale?->sale_date
                        ? \Carbon\Carbon::parse($replacement->sale->sale_date)->format('d-M-Y')
                        : '-';

                    $replacementDate = $replacement->replaceMent_date
                        ? \Carbon\Carbon::parse($replacement->replaceMent_date)->format('d-M-Y')
                        : '-';

                    $customer = $replacement->sale?->customer;

                    /*
                    |--------------------------------------------------------------------------
                    | Product Information
                    |--------------------------------------------------------------------------
                    */

                    $oldQty = (float) (
                        $replacement->old_qty
                        ?? $replacement->qty
                        ?? 0
                    );

                    $newQty = (float) ($replacement->qty ?? 0);

                    $oldPrice = (float) ($replacement->old_price ?? 0);
                    $newPrice = (float) ($replacement->price ?? 0);

                    $oldTotal = (float) (
                        $replacement->old_total
                        ?? ($oldPrice * $oldQty)
                    );

                    $newTotal = (float) (
                        $replacement->total
                        ?? ($newPrice * $newQty)
                    );

                    $oldUnit = $replacement->old_unit
                        ?? $replacement->unit
                        ?? '-';

                    $newUnit = $replacement->new_unit
                        ?? $replacement->unit
                        ?? '-';

                    /*
                    |--------------------------------------------------------------------------
                    | Replacement Accounting
                    |--------------------------------------------------------------------------
                    */

                    $replacementFee = (float) (
                        $replacement->replaceMent_fee ?? 0
                    );

                    $priceDifference = (float) (
                        $replacement->price_difference
                        ?? ($newTotal - $oldTotal)
                    );

                    $adjustmentTotal = (float) (
                        $replacement->adjustment_total
                        ?? ($priceDifference + $replacementFee)
                    );

                    $receivedAmount = (float) (
                        $replacement->received_amount ?? 0
                    );

                    $dueAmount = (float) (
                        $replacement->due_amount ?? 0
                    );

                    $customerCredit = (float) (
                        $replacement->customer_credit ?? 0
                    );

                    $money = fn($amount) => number_format((float) $amount, 2);

                @endphp

                {{-- Company Header --}}
                <div class="company-header">

                    @if($logo)
                        <img
                            src="{{ $logo }}"
                            alt="Company Logo"
                            class="company-logo"
                        >
                    @endif

                    <div class="company-details">

                        {{-- <h1 class="company-name">
                            {{ $companyNameEnglish }}
                        </h1> --}}

                        {{-- @if($companyNickEnglish)
                            <div class="company-nick">
                                {{ $companyNickEnglish }}
                            </div>
                        @endif --}}

                        <h2 class="company-name-bangla">
                            {{ $companyNameBangla }}
                        </h2>

                        {{-- @if($companyNickBangla)
                            <div>
                                {{ $companyNickBangla }}
                            </div>
                        @endif --}}
{{-- 
                        @if($companyAddressEnglish)
                            <div>
                                {{ $companyAddressEnglish }}
                            </div>
                        @endif --}}

                        @if($companyAddressBangla)
                            <div>
                                {{ $companyAddressBangla }}
                            </div>
                        @endif

                        {{-- @if($companyPhoneEnglish)
                            <div>
                                Phone: {{ $companyPhoneEnglish }}
                            </div>
                        @endif --}}

                        @if($companyPhoneBangla)
                            <div>
                                মোবাইল: {{ $companyPhoneBangla }}
                            </div>
                        @endif

                        @if($companyEmail)
                            <div>
                                Email: {{ $companyEmail }}
                            </div>
                        @endif

                    </div>
                </div>

                {{-- Document Title --}}
                <h2 class="document-title">
                    SALES REPLACEMENT DETAILS
                </h2>

                {{-- Sale Replacement Information --}}
                <h3 class="section-title">
                    Sale Replacement Info
                </h3>

                <table class="replacement-table info-table">

                    <tr>
                        <th>Invoice No:</th>
                        <td>
                            <strong>
                                {{ $replacement->sale?->invoice_no ?? '-' }}
                            </strong>
                        </td>
                    </tr>

                    <tr>
                        <th>Sale Date:</th>
                        <td>
                            {{ $saleDate }}
                            &nbsp; | &nbsp;
                            <strong>Replacement Date:</strong>
                            {{ $replacementDate }}
                        </td>
                    </tr>

                    <tr>
                        <th>Customer:</th>
                        <td>
                            <strong>{{ $customer?->customer_name ?? '-' }}</strong>
                            &nbsp; | &nbsp;
                            {{ $customer?->mobile ?? '-' }}
                            &nbsp; | &nbsp;
                            {{ $customer?->address ?? '-' }}
                        </td>
                    </tr>

                    <tr>
                        <th>Replacement ID:</th>
                        <td>
                            {{ $replacement->id }}
                        </td>
                    </tr>

                </table>

                {{-- Old and New Product --}}
                <h3 class="section-title">
                    Product Replacement Information
                </h3>

                <table class="replacement-table product-table">

                    <thead>
                        <tr>
                            <th></th>

                            <th class="product-heading">
                                Old Product
                            </th>

                            <th class="product-heading">
                                New Product
                            </th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td class="row-label">
                                Product Name
                            </td>

                            <td class="text-center">
                                {{ $replacement->oldProduct?->product_name ?? '-' }}
                            </td>

                            <td class="text-center">
                                {{ $replacement->newProduct?->product_name ?? '-' }}
                            </td>
                        </tr>

                        <tr>
                            <td class="row-label">
                                Quantity
                            </td>

                            <td class="text-center">
                                {{ $money($oldQty) }} | {{ $oldUnit }}
                            </td>

                            <td class="text-center">
                                {{ $money($newQty) }} | {{ $newUnit }}
                            </td>
                        </tr>

                        <tr>
                            <td class="row-label">
                                Price
                            </td>

                            <td class="text-right">
                                {{ $money($oldPrice) }}
                            </td>

                            <td class="text-right">
                                {{ $money($newPrice) }}
                            </td>
                        </tr>

                        <tr>
                            <td class="row-label">
                                Total
                            </td>

                            <td class="text-right">
                                {{ $money($oldTotal) }}
                            </td>

                            <td class="text-right">
                                {{ $money($newTotal) }}
                            </td>
                        </tr>

                        <tr class="fee-row">
                            <td class="row-label">
                                Replacement Fee
                            </td>

                            <td class="text-center">
                                -
                            </td>

                            <td class="text-right">
                                {{ $money($replacementFee) }}
                            </td>
                        </tr>

                    </tbody>
                </table>

                {{-- Price Difference & Adjustment Summary --}}
                <h3 class="section-title">
                    Replacement Adjustment Summary
                </h3>

                <table class="replacement-table">

                    <tr>
                        <th class="text-left">
                            Old Product Total
                        </th>

                        <td class="text-right">
                            {{ $money($oldTotal) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            New Product Total
                        </th>

                        <td class="text-right">
                            {{ $money($newTotal) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Price Difference
                        </th>

                        <td class="text-right {{ $priceDifference < 0 ? 'negative' : ($priceDifference > 0 ? 'positive' : '') }}">
                            {{ $money($priceDifference) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Replacement Fee
                        </th>

                        <td class="text-right">
                            {{ $money($replacementFee) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Total Adjustment
                        </th>

                        <td class="text-right {{ $adjustmentTotal < 0 ? 'negative' : ($adjustmentTotal > 0 ? 'positive' : '') }}">
                            <strong>
                                {{ $money($adjustmentTotal) }}
                            </strong>
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Received Amount
                        </th>

                        <td class="text-right">
                            {{ $money($receivedAmount) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Due Amount
                        </th>

                        <td class="text-right {{ $dueAmount > 0 ? 'negative' : '' }}">
                            {{ $money($dueAmount) }}
                        </td>
                    </tr>

                    <tr>
                        <th class="text-left">
                            Customer Credit
                        </th>

                        <td class="text-right {{ $customerCredit > 0 ? 'positive' : '' }}">
                            {{ $money($customerCredit) }}
                        </td>
                    </tr>

                </table>

                {{-- Signatures --}}
                <div class="signatures">

                    <div>
                        <p>Customer Signature</p>
                    </div>

                    <div>
                        <p>Authorized Signature</p>
                    </div>

                </div>

                {{-- Action Buttons --}}
                <div class="action-buttons no-print">

                    <a
                        href="{{ route('replacement.invoice.pdf', $replacement->id) }}"
                        target="_blank"
                        class="btn-pdf"
                    >
                        🧾 Download Invoice (PDF)
                    </a>

                    <a
                        href="{{ route('replacement.index') }}"
                        class="btn-back"
                    >
                        Back to List
                    </a>

                    <a
                        href="javascript:window.print()"
                        class="btn-back"
                    >
                        Print
                    </a>

                </div>

            </div>
        </div>

        <br>

        <span>
            @include('layouts.footer')
        </span>
    </div>

</x-app-layout>
