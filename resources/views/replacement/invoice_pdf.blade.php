
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Replacement Details</title>

    <style>
        @page {
            margin: 30px 35px;
        }

        body {
            font-family: solaimanlipi, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.5;
        }

        .company-header {
            width: 100%;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .company-header td {
            vertical-align: middle;
        }

        .company-logo {
            width: 85px;
            height: 75px;
        }

        .company-details {
            text-align: center;
            line-height: 1.35;
        }
        .company-details,
        .company-name-bangla {
            font-family: solaimanlipi, sans-serif;
        }

        .company-name {
            font-size: 19px;
            font-weight: bold;
            margin: 0;
        }

        .company-name-bangla {
            font-size: 16px;
            font-weight: bold;
            margin: 2px 0;
        }

        .document-title {
            text-align: center;
            font-size: 17px;
            font-weight: bold;
            margin: 12px 0;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin: 12px 0 6px;
        }

        .replacement-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .replacement-table th,
        .replacement-table td {
            border: 0.5px solid #999;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .replacement-table th {
            font-family: solaimanlipi, sans-serif;
            font-weight: bold;
        }

        .info-table th {
            width: 25%;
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
            text-align: center;
            background: #eeeeee !important;
        }

        .row-label {
            background: #f5f5f5;
            font-weight: bold;
        }

        .text-left {
            text-align: left;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fee-row td {
            background: #fff8e6;
            font-weight: bold;
        }

        .positive {
            color: #15803d;
            font-weight: bold;
        }

        .negative {
            color: #dc2626;
            font-weight: bold;
        }

        .signatures {
            width: 100%;
            margin-top: 55px;
        }

        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
        }

        .signature-line {
            display: inline-block;
            width: 120px;
            border-top: 1px solid #333;
            padding-top: 4px;
        }
    </style>
</head>

<body>

@php
    /*
    |--------------------------------------------------------------------------
    | Company Information
    |--------------------------------------------------------------------------
    */

    $companyNameEnglish = $companyInfo?->company_name_english
        ?? 'Nafis Trade Corporation';

    $companyNameBangla = $companyInfo?->company_name_bangla
        ?? '';

    $companyAddress = $companyInfo?->company_address_bangla
        ?? $companyInfo?->company_address_english
        ?? '';

    $companyPhone = $companyInfo?->company_phone_bangla
        ?? $companyInfo?->company_phone_english
        ?? '';

    $companyEmail = $companyInfo?->email ?? '';

    /*
    |--------------------------------------------------------------------------
    | Logo
    |--------------------------------------------------------------------------
    */

    $logoPath = public_path(
        ltrim($companyInfo?->logo ?? 'images/logo.png', '/\\')
    );

    $logoUrl = file_exists($logoPath)
        ? 'file://' . str_replace('\\', '/', $logoPath)
        : null;

    /*
    |--------------------------------------------------------------------------
    | Sale Information
    |--------------------------------------------------------------------------
    */

    $sale = $replacement->sale;
    $customer = $sale?->customer;

    $saleDate = $sale?->sale_date
        ? \Carbon\Carbon::parse($sale->sale_date)->format('d-m-Y')
        : '-';

    $replacementDate = $replacement->replaceMent_date
        ? \Carbon\Carbon::parse($replacement->replaceMent_date)->format('d-m-Y')
        : '-';

    /*
    |--------------------------------------------------------------------------
    | Old Product Information
    |--------------------------------------------------------------------------
    | প্রথমে Replacement টেবিলের তথ্য নেওয়া হবে।
    | সেখানে পরিমাণ বা মূল্য শূন্য/অনুপস্থিত হলে Sale Detail থেকে নেওয়া হবে।
    */

    $oldSaleDetail = $oldSaleDetail ?? $replacement->saleDetail;

    $oldProductName = $replacement->oldProduct?->product_name
        ?? $oldSaleDetail?->product?->product_name
        ?? '-';

    $storedOldQty = (float) ($replacement->old_qty ?? 0);

    $oldQty = $storedOldQty > 0
        ? $storedOldQty
        : (float) ($replacement->qty ?? $oldSaleDetail?->qty ?? 0);

    $storedOldPrice = (float) ($replacement->old_price ?? 0);

    $oldPrice = $storedOldPrice > 0
        ? $storedOldPrice
        : (float) ($oldSaleDetail?->price ?? 0);

    $storedOldTotal = (float) ($replacement->old_total ?? 0);

    $oldTotal = $storedOldTotal > 0
        ? $storedOldTotal
        : round($oldPrice * $oldQty, 2);

    $oldUnit = $replacement->old_unit
        ?? $oldSaleDetail?->unit
        ?? $replacement->unit
        ?? '-';

    /*
    |--------------------------------------------------------------------------
    | New Product Information
    |--------------------------------------------------------------------------
    */

    $newProductName = $replacement->newProduct?->product_name ?? '-';
    $newQty = (float) ($replacement->qty ?? 0);
    $newPrice = (float) ($replacement->price ?? 0);
    $newTotal = (float) ($replacement->total ?? 0);

    if ($newTotal <= 0) {
        $newTotal = round($newPrice * $newQty, 2);
    }

    $newUnit = $replacement->new_unit
        ?? $replacement->unit
        ?? '-';

    /*
    |--------------------------------------------------------------------------
    | Replacement Accounting
    |--------------------------------------------------------------------------
    | Price Difference = New Product Total - Old Product Total
    | Total Adjustment = Price Difference + Replacement Fee
    */

    $replacementFee = (float) ($replacement->replaceMent_fee ?? 0);
    // Stored price_difference শূন্য/ভুল হলেও প্রকৃত Total থেকে হিসাব হবে।
    $priceDifference = round($newTotal - $oldTotal, 2);
    $adjustmentTotal = round(
        $priceDifference + $replacementFee,
        2
    );

    $receivedAmount = (float) ($replacement->received_amount ?? 0);
    $dueAmount = max(
        round($adjustmentTotal - $receivedAmount, 2),
        0
    );

    $customerCredit = max(
        round(-$adjustmentTotal, 2),
        0
    );

    $money = fn($amount) => number_format((float) $amount, 2);
    $showAmount = fn($amount) => abs((float) $amount) > 0.00001;
@endphp


{{-- Company Header --}}

<table class="company-header">
    <tr>
        <td width="10%">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" class="company-logo">
            @endif
        </td>

        <td width="90%" class="company-details">
            @if($companyNameEnglish)
                <div class="company-name">
                    {{ $companyNameEnglish }}
                </div>
            @endif

            @if($companyNameBangla)
                <div class="company-name-bangla">
                    {{ $companyNameBangla }}
                </div>
            @endif

            @if($companyAddress)
                <div>{{ $companyAddress }}</div>
            @endif

            @if($companyPhone)
                <div>মোবাইল: {{ $companyPhone }}</div>
            @endif

            @if($companyEmail)
                <div>Email: {{ $companyEmail }}</div>
            @endif

        </td>
    </tr>
</table>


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
        <td>{{ $sale?->invoice_no ?? '-' }}</td>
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
        <td>{{ $replacement->id }}</td>
    </tr>

</table>


{{-- Product Replacement Information --}}

<h3 class="section-title">
    Product Replacement Information
</h3>

<table class="replacement-table product-table">

    <thead>
        <tr>
            <th class="product-heading"></th>
            <th class="product-heading">Old Product</th>
            <th class="product-heading">New Product</th>
        </tr>
    </thead>

    <tbody>

        <tr>
            <td>Product Name</td>
            <td class="text-center">{{ $oldProductName }}</td>
            <td class="text-center">{{ $newProductName }}</td>
        </tr>

        <tr>
            <td>Quantity</td>
            <td class="text-center">
                {{ $money($oldQty) }} | {{ $oldUnit }}
            </td>
            <td class="text-center">
                {{ $money($newQty) }} | {{ $newUnit }}
            </td>
        </tr>

        <tr>
            <td>Price</td>
            <td class="text-right">{{ $money($oldPrice) }}</td>
            <td class="text-right">{{ $money($newPrice) }}</td>
        </tr>

        <tr>
            <td>Total</td>
            <td class="text-right">{{ $money($oldTotal) }}</td>
            <td class="text-right">{{ $money($newTotal) }}</td>
        </tr>

        @if($showAmount($replacementFee))
            <tr class="fee-row">
                <td class="row-label">Replacement Fee</td>
                <td class="text-center">-</td>
                <td class="text-right">
                    {{ $money($replacementFee) }}
                </td>
            </tr>
        @endif

    </tbody>
</table>


{{-- Replacement Adjustment Summary --}}

<h3 class="section-title">
    Replacement Adjustment Summary
</h3>

<table class="replacement-table">

    {{-- এগুলো সবসময় থাকবে --}}

    <tr>
        <th class="text-left">Old Product Total</th>
        <td class="text-right">{{ $money($oldTotal) }}</td>
    </tr>

    <tr>
        <th class="text-left">New Product Total</th>
        <td class="text-right">{{ $money($newTotal) }}</td>
    </tr>

    {{-- শূন্য হলে রো দেখাবে না --}}

    @if($showAmount($priceDifference))
        <tr>
            <th class="text-left">Price Difference</th>
            <td class="text-right {{ $priceDifference < 0 ? 'negative' : 'positive' }}">
                {{ $money($priceDifference) }}
            </td>
        </tr>
    @endif

    @if($showAmount($replacementFee))
        <tr>
            <th class="text-left">Replacement Fee</th>
            <td class="text-right">
                {{ $money($replacementFee) }}
            </td>
        </tr>
    @endif

    @if($showAmount($adjustmentTotal))
        <tr>
            <th class="text-left">Total Adjustment</th>
            <td class="text-right {{ $adjustmentTotal < 0 ? 'negative' : 'positive' }}">
                <strong>{{ $money($adjustmentTotal) }}</strong>
            </td>
        </tr>
    @endif

    @if($showAmount($receivedAmount))
        <tr>
            <th class="text-left">Received Amount</th>
            <td class="text-right">
                {{ $money($receivedAmount) }}
            </td>
        </tr>
    @endif

    @if($showAmount($dueAmount))
        <tr>
            <th class="text-left">Due Amount</th>
            <td class="text-right negative">
                {{ $money($dueAmount) }}
            </td>
        </tr>
    @endif

    @if($showAmount($customerCredit))
        <tr>
            <th class="text-left">Customer Credit</th>
            <td class="text-right positive">
                {{ $money($customerCredit) }}
            </td>
        </tr>
    @endif

</table>


{{-- Signatures --}}

<table class="signatures">
    <tr>
        <td>
            <span class="signature-line">
                Customer Signature
            </span>
        </td>

        <td>
            <span class="signature-line">
                Authorized Signature
            </span>
        </td>
    </tr>
</table>

</body>
</html>
