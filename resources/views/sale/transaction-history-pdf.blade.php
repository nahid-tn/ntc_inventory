<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: solaimanlipi;
            font-size: 12px;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            font-family: solaimanlipi;
            border: 1px solid #000;
            padding: 5px;
        }

        th {
            font-weight: bold;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }
        .company-header {
            text-align: center;
            font-family: solaimanlipi;
            line-height: 1.5;
        }
    </style>
</head>

<body>

@php
    $logoPath = public_path('images/logo.png');

    $logoBase64 = null;

    if (file_exists($logoPath)) {
        $logoBase64 = 'data:image/png;base64,' .
            base64_encode(file_get_contents($logoPath));
    }

    $companyName = $company->company_name_bn ?? $company->company_name ?? $company->name ?? 'কোম্পানির নাম';
    $companyAddress = $company->address ?? '';
    $companyPhone = $company->phone ?? '';
    $companyEmail = $company->email ?? '';
    $customerName = $customer->customer_name ?? '';
    $customerMobile = $customer->mobile ?? '';
    $paymentMethodName = function ($method) {
        $methods = [
            'cash' => 'নগদ',
            'bank' => 'ব্যাংক',
            'mobile' => 'মোবাইল ব্যাংকিং',
            'cheque' => 'চেক',
            'other' => 'অন্যান্য',
        ];

        return $methods[strtolower($method)] ?? $method;
    };
@endphp


{{-- ========================================================
     COMPANY INFORMATION
======================================================== --}}

<div class="company-header">

    {{-- Company Logo --}}
    @if(!empty($company->logo))
        <div class="company-logo">
            <img src="{{ public_path('images/logo.png') }}"
                 style="width: 80px; height: auto;">
        </div>
    @endif

    {{-- Company Name --}}
    <h2>
        {{ $company->company_name_bn ?? $company->company_name ?? 'কোম্পানির নাম' }}
    </h2>

    {{-- Company Address --}}
    <p>
        {{ $company->address_bn ?? $company->address ?? '' }}
    </p>

    {{-- Company Mobile --}}
    <p>
        মোবাইল:
        {{ $company->phone ?? $company->mobile ?? '' }}
    </p>

    {{-- Company Email --}}
    <p>
        ইমেইল:
        {{ $company->email ?? '' }}
    </p>

</div>

<hr>


{{-- Report Title --}}
<div class="report-title">
    কাস্টমার লেনদেন বিবরণী
</div>

{{-- Customer Information --}}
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
                {{ $customer->id }}
            </td>
        </tr>

        <tr>
            <td>
                <strong>মোবাইল নম্বর:</strong>
            </td>

            <td>
                {{ $customerMobile }}
            </td>

            <td>
                <strong>রিপোর্ট তারিখ:</strong>
            </td>

            <td>
                {{ date('d-m-Y') }}
            </td>
        </tr>
    </table>

</div>

{{-- Transaction Table --}}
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
                    {{ $index + 1 }}
                </td>

                <td class="center">
                    {{ $row['date'] ? date('d-m-Y', strtotime($row['date'])) : '-' }}
                </td>

                <td class="center">
                    {{ $row['invoice_no'] }}
                </td>

                <td>
                    {{ $row['description'] }}

                    @if(!empty($row['tracking_no']))
                        <br>
                        <small>ট্র্যাকিং: {{ $row['tracking_no'] }}</small>
                    @endif
                </td>

                <td class="center">
                    {{ $paymentMethodName($row['payment_method']) }}
                </td>

                <td class="right">
                    @if($row['credit'] > 0)
                        {{ number_format($row['credit'], 2) }}
                    @else
                        -
                    @endif
                </td>

                <td class="right">
                    @if($row['debit'] > 0)
                        {{ number_format($row['debit'], 2) }}
                    @else
                        -
                    @endif
                </td>

                <td class="right">
                    {{ number_format($row['balance'], 2) }}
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

{{-- Summary --}}
<table class="summary">

    <tr>
        <td class="label">
            মোট বিক্রয়:
        </td>

        <td class="right">
            {{ number_format($totalSales, 2) }} টাকা
        </td>
    </tr>

    <tr>
        <td class="label">
            মোট জমা:
        </td>

        <td class="right">
            {{ number_format($totalReceived, 2) }} টাকা
        </td>
    </tr>

    <tr>
        <td class="label due">
            সর্বশেষ বকেয়া:
        </td>

        <td class="right due">
            {{ number_format($dueAmount, 2) }} টাকা
        </td>
    </tr>

</table>

{{-- Signature --}}
<table class="footer">
    <tr>
        <td>
            <div class="signature-line">
                প্রস্তুতকারীর স্বাক্ষর
            </div>
        </td>

        <td>
            <div class="signature-line">
                যাচাইকারীর স্বাক্ষর
            </div>
        </td>

        <td>
            <div class="signature-line">
                অনুমোদনকারীর স্বাক্ষর
            </div>
        </td>
    </tr>
</table>

<div class="print-date">
    রিপোর্ট তৈরি: {{ date('d-m-Y h:i A') }}
</div>

</body>
</html>