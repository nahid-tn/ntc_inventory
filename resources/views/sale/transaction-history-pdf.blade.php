
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">

    <style>
        * {
            font-family: solaimanlipi !important;
        }

        body {
            font-family: solaimanlipi;
            font-size: 12px;
            line-height: 1.6;
            color: #222;
        }

        h1, h2, h3, h4, p, div, span, table, th, td {
            font-family: solaimanlipi !important;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #000;
            padding: 5px;
            font-size: 11px;
            vertical-align: middle;
        }

        th {
            font-weight: bold;
            text-align: center;
            background-color: #eeeeee;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .company-header {
            text-align: center;
            line-height: 1.5;
            margin-bottom: 8px;
        }

        .company-logo {
            text-align: center;
            margin-bottom: 5px;
        }

        .company-logo img {
            width: 80px;
            height: auto;
        }

        .company-header h2 {
            font-size: 20px;
            margin: 3px 0;
            font-weight: bold;
        }

        .company-header p {
            margin: 2px 0;
            font-size: 11px;
        }

        .report-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 12px 0;
            padding: 5px;
            border: 1px solid #000;
            background-color: #eeeeee;
        }

        .customer-box {
            margin-bottom: 12px;
        }

        .customer-box td {
            padding: 6px;
        }

        .transaction-table {
            margin-top: 8px;
        }

        .transaction-table thead th {
            background-color: #e5e5e5;
        }

        .transaction-table tbody tr:nth-child(even) {
            background-color: #f8f8f8;
        }

        .summary {
            width: 55%;
            margin-left: auto;
            margin-top: 12px;
        }

        .summary td {
            padding: 6px;
            font-size: 12px;
        }

        .summary .label {
            font-weight: bold;
        }

        .summary .due {
            font-weight: bold;
            background-color: #eeeeee;
        }

        .footer {
            margin-top: 50px;
            border: none;
        }

        .footer td {
            border: none;
            text-align: center;
            padding-top: 25px;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 5px;
        }

        .print-date {
            text-align: right;
            margin-top: 15px;
            font-size: 10px;
        }
    </style>
</head>

<body>

@php

    /*
    |--------------------------------------------------------------------------
    | বাংলা সংখ্যা
    |--------------------------------------------------------------------------
    */

    $bn = function ($number, $decimal = 2) {

        $number = number_format(
            (float) $number,
            $decimal,
            '.',
            ','
        );

        return strtr($number, [
            '0' => '০',
            '1' => '১',
            '2' => '২',
            '3' => '৩',
            '4' => '৪',
            '5' => '৫',
            '6' => '৬',
            '7' => '৭',
            '8' => '৮',
            '9' => '৯',
        ]);
    };

    /*
    |--------------------------------------------------------------------------
    | বাংলা তারিখ
    |--------------------------------------------------------------------------
    */

    $bnDate = function ($date) use ($bn) {

        if (!$date) {
            return '-';
        }

        try {

            $formattedDate = \Carbon\Carbon::parse($date)
                ->timezone('Asia/Dhaka')
                ->format('d-m-Y');

            return $bn($formattedDate, 0);

        } catch (\Throwable $e) {

            return '-';
        }
    };

    /*
    |--------------------------------------------------------------------------
    | বাংলা রিপোর্ট তৈরির তারিখ ও সময়
    |--------------------------------------------------------------------------
    */

    $bnDateTime = function ($date) use ($bn) {

        if (!$date) {
            return '-';
        }

        $date = str_replace(
            ['AM', 'PM'],
            ['পূর্বাহ্ণ', 'অপরাহ্ণ'],
            $date
        );

        return $bn($date, 0);
    };

    /*
    |--------------------------------------------------------------------------
    | Company Name
    |--------------------------------------------------------------------------
    | ডাটাবেজের প্রকৃত কলামের নাম ব্যবহার করা হয়েছে।
    |--------------------------------------------------------------------------
    */

    $companyName = $company->company_name_bangla
        ?? $company->company_name_english
        ?? 'কোম্পানির নাম';

    /*
    |--------------------------------------------------------------------------
    | Company Address
    |--------------------------------------------------------------------------
    */

    $companyAddress = $company->company_address_bangla
        ?? $company->company_address_english
        ?? '';

    /*
    |--------------------------------------------------------------------------
    | Company Phone
    |--------------------------------------------------------------------------
    */

    $companyPhone = $company->company_phone_bangla
        ?? $company->company_phone_english
        ?? '';

    /*
    |--------------------------------------------------------------------------
    | Company Email
    |--------------------------------------------------------------------------
    */

    $companyEmail = $company->email ?? '';

    /*
    |--------------------------------------------------------------------------
    | Customer Information
    |--------------------------------------------------------------------------
    */

    $customerName = $customer->customer_name ?? '';

    $customerMobile = $customer->mobile ?? '';

    /*
    |--------------------------------------------------------------------------
    | Logo
    |--------------------------------------------------------------------------
    | company_info.logo-তে images/logo.png থাকলে সেটি ব্যবহার হবে।
    |--------------------------------------------------------------------------
    */

    $logoBase64 = null;

    $logoFile = $company->logo ?? 'images/logo.png';

    $logoFile = ltrim(str_replace('\\', '/', $logoFile), '/');

    $logoPath = public_path($logoFile);

    if (file_exists($logoPath) && is_file($logoPath)) {

        $extension = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));

        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $logoBase64 = 'data:' . $mimeType . ';base64,' .
            base64_encode(file_get_contents($logoPath));
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Method Translation
    |--------------------------------------------------------------------------
    */

    $paymentMethodName = function ($method) {

        $methods = [
            'cash' => 'নগদ',
            'bank' => 'ব্যাংক',
            'mobile' => 'মোবাইল ব্যাংকিং',
            'cheque' => 'চেক',
            'other' => 'অন্যান্য',
        ];

        $key = strtolower(trim((string) $method));

        return $methods[$key] ?? ($method ?: '-');
    };

@endphp


{{-- ========================================================
     COMPANY INFORMATION
======================================================== --}}

<div class="company-header">

    {{-- Company Logo --}}

    @if($logoBase64)

        <div class="company-logo">

            <img src="{{ $logoBase64 }}">

        </div>

    @endif


    {{-- Company Name --}}

    <h2>
        {{ $companyName }}
    </h2>


    {{-- Company Address --}}

    @if($companyAddress)

        <p>
            {{ $companyAddress }}
        </p>

    @endif


    {{-- Company Phone --}}

    @if($companyPhone)

        <p>
            মোবাইল: {{ $companyPhone }}
        </p>

    @endif


    {{-- Company Email --}}

    @if($companyEmail)

        <p>
            ইমেইল: {{ $companyEmail }}
        </p>

    @endif

</div>

<hr>


{{-- ========================================================
     REPORT TITLE
======================================================== --}}

<div class="report-title">

    কাস্টমার লেনদেন বিবরণী

</div>


{{-- ========================================================
     CUSTOMER INFORMATION
======================================================== --}}

<div class="customer-box">

    <table>

        <tr>

            <td width="20%">
                <strong>কাস্টমারের নাম:</strong>
            </td>

            <td width="45%">
                {{ $customerName }}
            </td>

            <td width="15%">
                <strong>কাস্টমার ID:</strong>
            </td>

            <td width="20%">
                {{ $bn($customer->id, 0) }}
            </td>

        </tr>

        <tr>

            <td>
                <strong>মোবাইল নম্বর:</strong>
            </td>

            <td>
                {{ $customerMobile ?: '-' }}
            </td>

            <td>
                <strong>রিপোর্ট তারিখ:</strong>
            </td>

<td>
    {{ strtr(
        \Carbon\Carbon::now('Asia/Dhaka')->format('d-m-Y'),
        ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪',
         '5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']
    ) }}
</td>

        </tr>

    </table>

</div>


{{-- ========================================================
     TRANSACTION TABLE
======================================================== --}}

<table class="transaction-table">

    <thead>

        <tr>
            <th width="5%">ক্রমিক</th>
            <th width="12%">তারিখ</th>
            <th width="17%">ইনভয়েস</th>
            <th width="19%">বিবরণ</th>
            <th width="12%">পেমেন্ট মাধ্যম</th>
            <th width="12%">জমা (Credit)</th>
            <th width="12%">বিক্রয় (Debit)</th>
            <th width="11%">ব্যালেন্স</th>
        </tr>

    </thead>

    <tbody>

        @forelse($transactions as $index => $row)

            <tr>

                <td class="center">
                    {{ $bn($index + 1, 0) }}
                </td>

                <td class="center">
    {{ $row['date'] ? strtr(\Carbon\Carbon::parse($row['date'])->format('d/m/Y'), [
        '0'=>'০', '1'=>'১', '2'=>'২', '3'=>'৩', '4'=>'৪',
        '5'=>'৫', '6'=>'৬', '7'=>'৭', '8'=>'৮', '9'=>'৯'
    ]) : '-' }}
</td>

                <td class="center">{{ $row['invoice_no'] ? str_replace('INV-', '', $row['invoice_no']) : '-' }}</td>

                <td>
                    {{ $row['description'] }}

                    @if(!empty($row['tracking_no']))

                        <br>

                        <small>
                            ট্র্যাকিং: {{ $row['tracking_no'] }}
                        </small>

                    @endif
                </td>

                <td class="center">
                    {{ $paymentMethodName($row['payment_method']) }}
                </td>

                <td class="right">

                    @if((float) $row['credit'] > 0)

                        {{ $bn($row['credit']) }}

                    @else

                        -

                    @endif

                </td>

                <td class="right">

                    @if((float) $row['debit'] > 0)

                        {{ $bn($row['debit']) }}

                    @else

                        -

                    @endif

                </td>

                <td class="right">
                    {{ $bn($row['balance']) }}
                </td>

            </tr>

        @empty

            <tr>

                <td colspan="8" class="center">
                    কোনো লেনদেন পাওয়া যায়নি।
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ========================================================
     SUMMARY
======================================================== --}}

<table class="summary">

    <tr>

        <td class="label">
            মোট বিক্রয়:
        </td>

        <td class="right">
            {{ $bn($totalSales) }} টাকা
        </td>

    </tr>

    <tr>

        <td class="label">
            মোট জমা:
        </td>

        <td class="right">
            {{ $bn($totalReceived) }} টাকা
        </td>

    </tr>

    <tr>

        <td class="label due">
            সর্বশেষ বকেয়া:
        </td>

        <td class="right due">
            {{ $bn($dueAmount) }} টাকা
        </td>

    </tr>

</table>


{{-- ========================================================
     SIGNATURE
======================================================== --}}

<table class="footer">

    <tr>

        <td width="33%">

            <div class="signature-line">
                প্রস্তুতকারীর স্বাক্ষর
            </div>

        </td>

        <td width="34%">

            <div class="signature-line">
                যাচাইকারীর স্বাক্ষর
            </div>

        </td>

        <td width="33%">

            <div class="signature-line">
                অনুমোদনকারীর স্বাক্ষর
            </div>

        </td>

    </tr>

</table>


{{-- ========================================================
     REPORT GENERATED DATE
======================================================== --}}

{{-- <div class="print-date">

    রিপোর্ট তৈরি:
    {{ $bnDateTime($reportGeneratedAt) }}

</div> --}}


</body>
</html>
