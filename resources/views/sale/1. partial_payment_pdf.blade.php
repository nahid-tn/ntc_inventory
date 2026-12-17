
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
        'GOJ'  => 'গজ',
    ];

    $bnUnit = function ($unit) use ($unitMap) {
        if (empty($unit)) {
            return '';
        }

        $key = strtoupper(trim((string) $unit));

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

    // =========================================
    // CURRENT INVOICE PRODUCT TOTAL
    // =========================================
    $sl = 1;
    $productTotal = 0;

    // =========================================
    // OLD PRODUCT COLLECTION SAFETY
    // =========================================
    $oldProducts = $oldProducts ?? collect();

    // =========================================
    // LAST TRANSACTION COLLECTION SAFETY
    // =========================================
    $lastTransactions = $lastTransactions ?? collect();

    $lastTransactionCredit = $lastTransactionCredit ?? 0;
    $lastTransactionDebit = $lastTransactionDebit ?? 0;
    $lastTransactionDue = $lastTransactionDue ?? 0;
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

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th,
    .data-table td {
        border: 1px solid #999;
        padding: 3px 5px;
        font-size: 11px;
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

    .transaction-product-wrap {
        padding: 5px 8px;
        background: #fafafa;
    }

    .transaction-product-title {
        font-weight: bold;
        margin-bottom: 4px;
        font-size: 11px;
    }

    .product-sub-table {
        width: 100%;
        border-collapse: collapse;
    }

    .product-sub-table th,
    .product-sub-table td {
        border: 1px solid #bbb;
        padding: 3px;
        font-size: 10px;
    }

    .product-sub-table th {
        background: #eeeeee;
        text-align: center;
    }

    .no-data {
        text-align: center;
        padding: 8px;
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

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">ক্রমিক</th>
                <th width="45%">পণ্যের নাম</th>
                <th width="10%">পরিমাণ</th>
                <th width="10%">একক</th>
                <th width="15%">দর</th>
                <th width="15%">মোট</th>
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
                    $productTotal -= (float) ($item->total ?? 0);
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
                মোট বাকি
            </td>

            <td class="text-right">
                {{ $bn($totalDue) }}
            </td>
        </tr>
    </table>

    {{-- =====================================
         LAST 10 CUSTOMER TRANSACTIONS
    ====================================== --}}
    <div class="section-title">
        <u>সর্বশেষ ১০টি লেনদেনঃ</u>
    </div>

    @php
        $transactionSl = 1;
    @endphp

    <table class="data-table">
        <thead>
            <tr>
                <th width="6%">ক্রমিক</th>
                <th width="13%">তারিখ</th>
                <th width="15%">চালান নং</th>
                <th width="30%">বিবরণ</th>
                <th width="12%">পেমেন্ট মাধ্যম</th>
                <th width="12%">জমা</th>
                <th width="12%">বিক্রয়</th>
            </tr>
        </thead>

        <tbody>
            @forelse($lastTransactions as $row)

                {{-- TRANSACTION ROW --}}
                <tr class="{{ ($row['debit'] ?? 0) > 0 ? 'current-row' : '' }}">

                    <td class="text-center">
                        {{ $bn($transactionSl++, 0) }}
                    </td>

                    <td class="text-center">
                        {{ $bnDate($row['date'] ?? null) }}
                    </td>

                    <td class="text-center">
                        {{ $bnInv($row['invoice'] ?? '') ?: '-' }}
                    </td>

                    <td>
                        {{ $row['description'] ?? '' }}

                        @if(!empty($row['tracking_no']))
                            <br>
                            <small>
                                ট্র্যাকিং:
                                {{ $bnPhone($row['tracking_no']) }}
                            </small>
                        @endif
                    </td>

                    <td class="text-center">
                        {{ $row['payment_method'] ?: '-' }}
                    </td>

                    <td class="text-right">
                        {{ ($row['credit'] ?? 0) > 0
                            ? $bn($row['credit'])
                            : '-' }}
                    </td>

                    <td class="text-right">
                        {{ ($row['debit'] ?? 0) > 0
                            ? $bn($row['debit'])
                            : '-' }}
                    </td>
                </tr>

                {{-- PRODUCTS UNDER SALES INVOICE --}}
                @if(
                    ($row['debit'] ?? 0) > 0
                    && !empty($row['products'])
                    && count($row['products']) > 0
                )

                    <tr>
                        <td colspan="7" class="transaction-product-wrap">

                            <div class="transaction-product-title">
                                বিক্রিত পণ্যের বিবরণ:
                            </div>

                            <table class="product-sub-table">

                                <thead>
                                    <tr>
                                        <th width="7%">ক্রমিক</th>
                                        <th width="41%">পণ্যের নাম</th>
                                        <th width="12%">পরিমাণ</th>
                                        <th width="12%">একক</th>
                                        <th width="14%">দর</th>
                                        <th width="14%">মোট</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @php
                                        $productSl = 1;
                                        $invoiceProductTotal = 0;
                                    @endphp

                                    @foreach($row['products'] as $product)
                                        @php
                                            $invoiceProductTotal +=
                                                (float) ($product['total'] ?? 0);
                                        @endphp

                                        <tr>
                                            <td class="text-center">
                                                {{ $bn($productSl++, 0) }}
                                            </td>

                                            <td>
                                                {{ $product['product_name'] ?? 'N/A' }}
                                            </td>

                                            <td class="text-right">
                                                {{ $bn($product['qty'] ?? 0) }}
                                            </td>

                                            <td class="text-center">
                                                {{ $bnUnit($product['unit'] ?? '') ?: '-' }}
                                            </td>

                                            <td class="text-right">
                                                {{ $bn($product['price'] ?? 0) }}
                                            </td>

                                            <td class="text-right">
                                                {{ $bn($product['total'] ?? 0) }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    <tr class="total-row">
                                        <td colspan="5" class="text-right">
                                            পণ্যের সর্বমোট:
                                        </td>

                                        <td class="text-right">
                                            {{ $bn($invoiceProductTotal) }}
                                        </td>
                                    </tr>
                                </tbody>

                            </table>

                        </td>
                    </tr>

                @endif

            @empty

                <tr>
                    <td colspan="7" class="no-data">
                        কোনো লেনদেন পাওয়া যায়নি
                    </td>
                </tr>

            @endforelse

            {{-- LAST 10 TRANSACTIONS TOTAL --}}
            <tr class="total-row">
                <td colspan="5" class="text-right">
                    সর্বমোট:
                </td>

                <td class="text-right">
                    {{ $bn($lastTransactionCredit) }}
                </td>

                <td class="text-right">
                    {{ $bn($lastTransactionDebit) }}
                </td>
            </tr>

            {{-- LAST 10 TRANSACTIONS BALANCE --}}
            <tr>
                <td colspan="5" class="text-right">
                    মোট বাকি:
                </td>

                <td colspan="2" class="text-right">
                    {{ $bn($lastTransactionDue) }}
                </td>
            </tr>

        </tbody>
    </table>

</div>
