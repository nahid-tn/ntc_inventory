
@php
    // =========================================
    // BANGLA NUMBER CONVERTER
    // =========================================
    $bn = function ($num, $decimals = 2) {
        $num = is_numeric($num) ? (float) $num : 0;

        $formatted = number_format($num, $decimals, '.', ',');

        return str_replace(
            ['0','1','2','3','4','5','6','7','8','9'],
            ['০','১','২','৩','৪','৫','৬','৭','৮','৯'],
            $formatted
        );
    };

    // =========================================
    // BANGLA PHONE
    // =========================================
    $bnPhone = function ($num) {
        if (empty($num)) {
            return '';
        }

        return str_replace(
            ['0','1','2','3','4','5','6','7','8','9'],
            ['০','১','২','৩','৪','৫','৬','৭','৮','৯'],
            (string) $num
        );
    };

    // =========================================
    // BANGLA DATE
    // =========================================
    $bnDate = function ($date) {
        if (empty($date)) {
            return '';
        }

        try {
            $formatted = \Carbon\Carbon::parse($date)
                ->timezone('Asia/Dhaka')
                ->format('d-m-Y');

            return str_replace(
                ['0','1','2','3','4','5','6','7','8','9'],
                ['০','১','২','৩','৪','৫','৬','৭','৮','৯'],
                $formatted
            );
        } catch (\Throwable $e) {
            return '';
        }
    };

    // =========================================
    // BANGLA INVOICE
    // =========================================
    $bnInv = function ($invoice) {
        if (empty($invoice)) {
            return '';
        }

        $invoice = str_ireplace('INV-', '', (string) $invoice);

        return str_replace(
            ['0','1','2','3','4','5','6','7','8','9'],
            ['০','১','২','৩','৪','৫','৬','৭','৮','৯'],
            $invoice
        );
    };

    // =========================================
    // UNIT CONVERTER
    // =========================================
    $unitMap = [
        'PC'   => 'প্যাকেট',
        'PCS'  => 'টি',
        'SET'  => 'সেট',
        'KG'   => 'কেজি',
        'KGS'  => 'কেজি',
        'BOX'  => 'বক্স',
        'DGN'  => 'ডজন',
        'JOR'  => 'জোড়া',
        'GUR'  => 'গুরুস',
        'DRM'  => 'ড্রাম',
        'DRAM' => 'ড্রাম',
        'PAC'  => 'প্যাকেট',
        'Goj'  => 'গজ',
    ];

    $bnUnit = function ($unit) use ($unitMap) {
        if (empty($unit)) {
            return '';
        }

        $key = strtoupper(trim($unit));

        return $unitMap[$key] ?? $unit;
    };

    // =========================================
    // COMPANY INFORMATION
    // =========================================
    $companyName = $companyInfo->company_name_bangla
        ?? 'নাফিস ট্রেড কর্পোরেশন';

    $companyAddress = $companyInfo->company_address_bangla
        ?? 'কালিবাড়ী রোড, মনিরামপুর, শাহজাদপুর, সিরাজগঞ্জ';

    $companyPhone = $companyInfo->phone_bangla
        ?? $companyInfo->phone_english
        ?? '০১৭১২৪০৭০৪২, ০১৫৫১৮০৬১০২';

    $companyEmail = $companyInfo->email ?? 'nahidtn@gmail.com';

    // =========================================
    // LOGO
    // =========================================
    $logoPath = public_path(
        $companyInfo->logo ?? 'images/logo.png'
    );

    $logoBase64 = null;

    if (file_exists($logoPath)) {
        $extension = strtolower(
            pathinfo($logoPath, PATHINFO_EXTENSION)
        );

        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        $logoBase64 = 'data:' . $mime . ';base64,' .
            base64_encode(file_get_contents($logoPath));
    }
@endphp

<style>
    * {
        font-family: solaimanlipi;
    }

    body {
        font-family: solaimanlipi;
        font-size: 12px;
        color: #222;
        line-height: 1.4;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        vertical-align: middle;
    }

    .company-header {
        width: 100%;
        border-bottom: 2px solid #000;
        padding-bottom: 7px;
        margin-bottom: 8px;
    }

    .company-header td {
        border: none;
        vertical-align: middle;
    }

    .company-name {
        font-size: 20px;
        font-weight: bold;
        line-height: 1.5;
    }

    .company-info {
        font-size: 12px;
        line-height: 1.5;
    }

    .report-title {
        text-align: center;
        font-size: 17px;
        font-weight: bold;
        margin: 6px 0;
    }

    .info-table td {
        border: none;
        padding: 2px 4px;
        font-size: 13px;
    }

    .section-title {
        font-size: 14px;
        font-weight: bold;
        margin: 7px 0 3px 0;
    }

    .data-table th,
    .data-table td {
        border: 1px solid #999;
        padding: 3px 5px;
        font-size: 12px;
        line-height: 1.3;
    }

    .data-table th {
        background: #eeeeee;
        font-weight: bold;
        text-align: center;
    }

    .total-row {
        font-weight: bold;
        background: #e9ecef;
    }

    .summary-table td {
        border: none;
        padding: 3px 5px;
        font-size: 13px;
    }

    .summary-total {
        font-weight: bold;
        background: #eeeeee;
    }

    .text-center {
        text-align: center;
    }

    .text-right {
        text-align: right;
    }

    .current-row {
        background: #fff3cd;
    }
</style>

<div style="width:100%;">

    {{-- =====================================
         COMPANY HEADER
    ====================================== --}}
    <table class="company-header">
        <tr>
            <td style="width:20%; text-align:left;">
                @if($logoBase64)
                    <img
                        src="{{ $logoBase64 }}"
                        alt="NTC Logo"
                        style="height:60px; width:auto;"
                    >
                @endif
            </td>

            <td style="width:80%; text-align:center;">
                <div class="company-name">
                    {{ $companyName }}
                </div>

                <div class="company-info">
                    {{ $companyAddress }}
                </div>

                <div class="company-info">
                    মোবাইল: {{ $companyPhone }}
                </div>

                <div class="company-info">
                    ইমেইল: {{ $companyEmail }}
                </div>
            </td>
        </tr>
    </table>

    {{-- =====================================
         REPORT TITLE
    ====================================== --}}
    <div class="report-title">
        আংশিক পেমেন্ট / লেজার বিবরণী
    </div>

    {{-- =====================================
         CUSTOMER INFORMATION
    ====================================== --}}
    <table class="info-table">
        <tr>
            <td style="width:60%;">
                <strong>চালান নম্বর:</strong>
                {{ $bnInv($sale->invoice_no) }}
            </td>

            <td style="width:40%;">
                <strong>তারিখ:</strong>
                {{ $bnDate($sale->sale_date) }}
            </td>
        </tr>

        <tr>
            <td>
                <strong>ক্রেতা:</strong>
                {{ $sale->customer->customer_name ?? 'N/A' }}
            </td>

            <td>
                <strong>মোবাইল:</strong>
                {{ $bnPhone($sale->customer->mobile ?? '') }}
            </td>
        </tr>

        <tr>
            <td colspan="2">
                <strong>ঠিকানা:</strong>
                {{ $sale->customer->address ?? 'N/A' }}
            </td>
        </tr>
    </table>

    {{-- =====================================
         CURRENT INVOICE PRODUCTS
    ====================================== --}}
    <div class="section-title">
        <u>বর্তমান চালানের পণ্যসমূহঃ</u>
    </div>

    @php
        $sl = 1;
        $productTotal = 0;
    @endphp

    <table class="data-table">
        <thead>
            <tr>
                <th width="7%">ক্রমিক</th>
                <th width="35%">পণ্যের নাম</th>
                <th width="12%">পরিমাণ</th>
                <th width="12%">একক</th>
                <th width="16%">দর</th>
                <th width="18%">মোট</th>
            </tr>
        </thead>

        <tbody>
            @foreach($sale->details as $item)
                @php
                    $line = (float) ($item->qty ?? 0)
                        * (float) ($item->price ?? 0);

                    $productTotal += $line;
                @endphp

                <tr>
                    <td class="text-center">
                        {{ $bn($sl++, 0) }}
                    </td>

                    <td>
                        {{ $item->product->product_name ?? 'N/A' }}
                    </td>

                    <td class="text-right">
                        {{ $bn($item->qty) }}
                    </td>

                    <td class="text-center">
                        {{ $bnUnit($item->unit ?? 'PC') }}
                    </td>

                    <td class="text-right">
                        {{ $bn($item->price) }}
                    </td>

                    <td class="text-right">
                        {{ $bn($line) }}
                    </td>
                </tr>
            @endforeach

            {{-- OLD PRODUCTS --}}
            @foreach($oldProducts as $item)
                @php
                    $productTotal -= (float) $item->total;
                @endphp

                <tr>
                    <td class="text-center">
                        {{ $bn($sl++, 0) }}
                    </td>

                    <td>
                        {{ $item->product_name }} (পুরাতন)
                    </td>

                    <td class="text-right">
                        {{ $bn($item->qty) }}
                    </td>

                    <td class="text-center">-</td>

                    <td class="text-right">
                        {{ $bn($item->price) }}
                    </td>

                    <td class="text-right">
                        (-) {{ $bn($item->total) }}
                    </td>
                </tr>
            @endforeach

            <tr class="total-row">
                <td colspan="5" class="text-right">
                    সর্বমোট:
                </td>

                <td class="text-right">
                    {{ $bn($productTotal) }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- =====================================
         PAYMENT SUMMARY
    ====================================== --}}
    <div class="section-title">
        <u>পেমেন্টের সারসংক্ষেপঃ</u>
    </div>

    <table class="summary-table">
        <tr>
            <td width="70%" class="text-right">
                বর্তমান চালানের মোট
            </td>

            <td width="30%" class="text-right">
                {{ $bn($netTotal) }}
            </td>
        </tr>

        <tr>
            <td class="text-right">
                পরিশোধিত (চালান নং: {{ $bnInv($sale->invoice_no) }})
            </td>

            <td class="text-right">
                {{ $bn($totalPaid) }}
            </td>
        </tr>

        <tr>
            <td class="text-right">
                বর্তমান বাকি
            </td>

            <td class="text-right">
                {{ $bn($currentDue) }}
            </td>
        </tr>

        <tr>
            <td class="text-right">
                পূর্ববর্তী বাকি
            </td>

            <td class="text-right">
                {{ $bn($previousDue) }}
            </td>
        </tr>

        <tr class="summary-total">
            <td class="text-right">
                সর্বমোট বাকি
            </td>

            <td class="text-right">
                {{ $bn($totalDue) }}
            </td>
        </tr>
    </table>

    {{-- =====================================
         LAST 10 CUSTOMER TRANSACTIONS
    ====================================== --}}
    <h4 style="margin:8px 0 4px 0; font-size:15px; font-weight:bold;">
    <u>সর্বশেষ ১০টি লেনদেনঃ</u>
</h4>

@php
    $transactionSl = 1;
@endphp

<table style="width:100%; border-collapse:collapse;">
    <thead>
        <tr style="background-color:#f0f0f0;">
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                ক্রমিক
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                তারিখ
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                চালান
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                বিবরণ
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                পেমেন্ট মাধ্যম
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                জমা
            </th>
            <th style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                বিক্রয়
            </th>
        </tr>
    </thead>

    <tbody>
        @forelse($lastTransactions as $row)
            <tr>
                <td style="border:1px solid #999; padding:3px 5px; text-align:center; font-size:13px;">
                    {{ $bn($transactionSl++, 0) }}
                </td>

                <td style="border:1px solid #999; padding:3px 5px; text-align:center; font-size:13px;">
                    {{ $bnDate($row['date']) }}
                </td>

                <td style="border:1px solid #999; padding:3px 5px; text-align:center; font-size:13px;">
                    {{ $bnInv($row['invoice']) ?: '-' }}
                </td>

                <td style="border:1px solid #999; padding:3px 5px; font-size:13px;">
                    {{ $row['description'] }}
                    @if(!empty($row['tracking_no']))
                        <br>
                        <small>ট্র্যাকিং: {{ $row['tracking_no'] }}</small>
                    @endif
                </td>

                <td style="border:1px solid #999; padding:3px 5px; text-align:center; font-size:13px;">
                    {{ $row['payment_method'] ?: '-' }}
                </td>

                <td style="border:1px solid #999; padding:3px 5px; text-align:right; font-size:13px;">
                    {{ $row['credit'] > 0 ? $bn($row['credit']) : '-' }}
                </td>

                <td style="border:1px solid #999; padding:3px 5px; text-align:right; font-size:13px;">
                    {{ $row['debit'] > 0 ? $bn($row['debit']) : '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="border:1px solid #999; padding:5px; text-align:center;">
                    কোনো লেনদেন পাওয়া যায়নি
                </td>
            </tr>
        @endforelse

        <tr style="font-weight:bold; background-color:#e9ecef;">
            <td colspan="5" style="border:1px solid #999; padding:3px 5px; text-align:right;">
                সর্বমোট:
            </td>

            <td style="border:1px solid #999; padding:3px 5px; text-align:right;">
                {{ $bn($lastTransactionCredit) }}
            </td>

            <td style="border:1px solid #999; padding:3px 5px; text-align:right;">
                {{ $bn($lastTransactionDebit) }}
            </td>
        </tr>
        <tr>
            <td colspan="5" style="border:1px solid #999; padding:3px 5px; text-align:right;">
                মোট বাকি:
            </td>

            <td colspan="2" style="border:1px solid #999; padding:3px 5px; text-align:right;">
                {{ $bn($lastTransactionDue) }}
            </td>
    </tbody>
</table>

</div>
