
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Profit Loss Report</title>

    <style>
        @font-face {
            font-family: 'SolaimanLipi';
            src: url("{{ public_path('fonts/SolaimanLipi.ttf') }}") format('truetype');
        }

        * {
            font-family: 'SolaimanLipi', DejaVu Sans, sans-serif !important;
        }

        body {
            font-family: 'SolaimanLipi', DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table, th, td {
            border: 1px solid #999;
        }

        th, td {
            padding: 6px;
            text-align: center;
        }

        th {
            background-color: #f2f2f2;
        }

        .total-row {
            font-weight: bold;
            background: #eef2ff;
        }

        .summary-box {
            margin-bottom: 10px;
            text-align: center;
            font-size: 13px;
            padding: 8px;
            border: 1px solid #ddd;
        }

        h1, h2, h3, h4, p, span, div {
            font-family: 'SolaimanLipi', DejaVu Sans, sans-serif !important;
            text-align: center;
        }

        h4 {
            margin-top: 15px;
            margin-bottom: 6px;
        }

        .positive { color: green; }
        .negative { color: red; }
    </style>
</head>

<body>

{{-- Company Header --}}
<table style="width:100%;border:none;margin-bottom:10px;">
    <tr>
        <td style="width:10%;border:none;text-align:left;vertical-align:top;">
            @php
                $logo = public_path('images/logo.png');
            @endphp

            @if(file_exists($logo))
                <img src="file://{{ $logo }}" style="width:80px;height:50px;">
            @endif
        </td>

        <td style="width:80%;border:none;text-align:center;vertical-align:middle;">
            <h1 style="margin:0;font-size:18px;">
                {{ $company->company_name_bangla ?? 'Company Name' }}
            </h1>

            <p style="margin:2px 0;font-size:12px;">
                {{ $company->company_address_bangla ?? '' }}
            </p>

            <p style="margin:2px 0;font-size:12px;">
                মোবাইল: {{ $company->company_phone_bangla ?? '' }}
            </p>
        </td>

        <td style="width:10%;border:none;"></td>
    </tr>
</table>

<hr>

<h3 style="text-align:center;font-size:16px;margin:0;">লাভ-ক্ষতি রিপোর্ট</h3>

<p style="text-align:center;font-size:12px;margin:1px;">
    {{ $startDate->format('d M, Y') }} - {{ $endDate->format('d M, Y') }}
</p>

<hr>

@php
    /*
    |--------------------------------------------------------------------------
    | Safe Collections
    |--------------------------------------------------------------------------
    */

    $newProducts = collect($newProducts ?? []);
    $oldProducts = collect($oldProducts ?? []);
    $exchangeProducts = collect($exchangeProducts ?? []);
    $exchangeReceivedProducts = collect($exchangeReceivedProducts ?? []);
    $replacementRows = collect($replacementRows ?? []);
    $exchangeRows = collect($exchangeRows ?? []);

    /*
    |--------------------------------------------------------------------------
    | New Product Totals
    |--------------------------------------------------------------------------
    */

    $newTotalCost = (float) $newProducts->sum('total_cost');
    $newTotalSale = (float) $newProducts->sum('total_sale');
    $newTotalQty = (float) $newProducts->sum('total_qty');

    $newTotalSaleWithoutDiscount = (float) $newProducts->sum('total_sale_without_discount');
    $newTotalDiscount = (float) $newProducts->sum('sale_discount');

    /*
    |--------------------------------------------------------------------------
    | Old Product Totals
    |--------------------------------------------------------------------------
    */

    $oldTotalCost = (float) $oldProducts->sum('total_cost');
    $oldTotalSale = (float) $oldProducts->sum('total_sale');
    $oldTotalQty = (float) $oldProducts->sum('total_qty');

    $oldTotalSaleWithoutDiscount = (float) $oldProducts->sum('total_sale_without_discount');
    $oldTotalDiscount = (float) $oldProducts->sum('sale_discount');

    /*
    |--------------------------------------------------------------------------
    | Exchange Product Totals
    |--------------------------------------------------------------------------
    */

    $exchangeGivenQty = (float) $exchangeProducts->sum('display_qty');
    $exchangeGivenCost = (float) $exchangeProducts->sum('total_cost');
    $exchangeGivenSale = (float) $exchangeProducts->sum('total_sale');

    $exchangeReceivedQty = (float) $exchangeReceivedProducts->sum('display_qty');
    $exchangeReceivedCost = (float) $exchangeReceivedProducts->sum('total_cost');

    /*
    |--------------------------------------------------------------------------
    | Exchange Lookup Maps
    |--------------------------------------------------------------------------
    */

    $givenProductMap = $exchangeProducts->keyBy('product_id');

    $receivedProductMap = $exchangeReceivedProducts->keyBy(function ($item) {
        return $item->product_id ?? $item->old_product_id ?? null;
    });

    /*
    |--------------------------------------------------------------------------
    | Exchange Display Totals
    |--------------------------------------------------------------------------
    */

    $exchangeDisplayGivenValue = 0;
    $exchangeDisplayReceivedValue = 0;
    $exchangeDisplayFee = 0;
    $exchangeDisplayDifference = 0;
    $exchangeDisplayFinal = 0;

    foreach ($exchangeRows as $exchangeRow) {
        $givenValue = (float) ($exchangeRow->exchange_total ?? 0);
        $receivedValue = (float) ($exchangeRow->old_total ?? 0);
        $fee = (float) ($exchangeRow->exchange_fee ?? 0);

        $exchangeDisplayGivenValue += $givenValue;
        $exchangeDisplayReceivedValue += $receivedValue;
        $exchangeDisplayFee += $fee;
        $exchangeDisplayDifference += ($givenValue - $receivedValue);
        $exchangeDisplayFinal += ($givenValue - $receivedValue + $fee);
    }

    /*
    |--------------------------------------------------------------------------
    | Final Profit & Loss
    |--------------------------------------------------------------------------
    */

    $grossProfit = (float) ($totalSale ?? 0) - (float) ($totalCost ?? 0);

    // Transport is already included in landed purchase cost.
    // Only daily expenses are deducted again.
    $totalExpense = (float) ($expenses ?? 0);

    $netProfitFinal = $grossProfit - $totalExpense;

    /*
    |--------------------------------------------------------------------------
    | Exchange Profit Summary
    |--------------------------------------------------------------------------
    */

    $exchangeGivenValueSafe = (float) ($exchangeGivenValue ?? $exchangeGivenSale);
    $exchangeFeeSafe = (float) ($exchangeFee ?? 0);
    $exchangeCostSafe = (float) ($exchangeProductCost ?? $exchangeGivenCost);

    $exchangePriceDifferenceSafe = (float) (
        $exchangePriceDifference ?? ($exchangeGivenValueSafe - $exchangeCostSafe)
    );

    $exchangeProfitSafe = (float) (
        $exchangeProfit ?? ($exchangePriceDifferenceSafe + $exchangeFeeSafe)
    );
@endphp

{{-- Main Summary --}}
<div class="summary-box">
    <strong>মোট বিক্রয়:</strong>
    {{ number_format($totalSale, 2) }} |

    <strong>মোট ডিসকাউন্ট:</strong>
    {{ number_format($totalDiscount, 2) }} |

    <strong>মোট বিক্রয় (ডিস্কাউন্ট ছাড়া):</strong>
    {{ number_format($totalSaleWithoutDiscount, 2) }}

    <br>

    <strong>মোট খরচ:</strong>
    {{ number_format($totalCost, 2) }} |

    <strong>অন্যান্য ব্যয়:</strong>
    {{ number_format($expenses, 2) }} |

    <strong>পরিবহন:</strong>
    {{ number_format($transport, 2) }}

    <br>

    <strong>মোট লাভ (ডিস্কাউন্ট ছাড়া):</strong>
    {{ number_format($grossProfitWithoutDiscount, 2) }} |

    <strong>নিট লাভ:</strong>

    <b style="color:{{ $netProfitFinal >= 0 ? 'green' : 'red' }}">
        {{ number_format($netProfitFinal, 2) }} টাকা
    </b>
</div>

{{-- New Products --}}
<h4>নতুন পণ্য</h4>

<table>
    <thead>
        <tr>
            <th>নাম</th>
            <th>পরিমাণ</th>
            <th>ক্রয়মূল্য</th>
            <th>বিক্রয়মূল্য (ডিস্কাউন্ট ছাড়া)</th>
            <th>ডিসকাউন্ট</th>
            <th>নেট বিক্রয়</th>
            <th>লাভ (ডিস্কাউন্ট ছাড়া)</th>
        </tr>
    </thead>

    <tbody>
    @forelse($newProducts as $p)
        @php
            $productDiscount = (float) ($p->product_discount ?? 0);
            $saleDiscount = (float) ($p->sale_discount ?? 0);

            $saleWithoutDiscount = (float) (
                $p->total_sale_without_discount ?? $p->total_sale
            );

            $profitWithoutDiscount = (float) (
                $p->profit_without_discount ??
                ($saleWithoutDiscount - $p->total_cost)
            );
        @endphp

        <tr>
            <td>{{ $p->product_name }}</td>
            <td>{{ number_format($p->total_qty, 2) }}</td>
            <td>{{ number_format($p->total_cost, 2) }}</td>
            <td>{{ number_format($saleWithoutDiscount, 2) }}</td>
            <td>{{ number_format($productDiscount + $saleDiscount, 2) }}</td>
            <td>{{ number_format($p->total_sale, 2) }}</td>
            <td style="color:{{ $profitWithoutDiscount >= 0 ? 'green' : 'red' }}">
                {{ number_format($profitWithoutDiscount, 2) }}
            </td>
        </tr>
    @empty
        <tr><td colspan="7">কোনো তথ্য নেই</td></tr>
    @endforelse

    <tr class="total-row">
        <td>মোট</td>
        <td>{{ number_format($newTotalQty, 2) }}</td>
        <td>{{ number_format($newTotalCost, 2) }}</td>
        <td>{{ number_format($newTotalSaleWithoutDiscount, 2) }}</td>
        <td>
            {{ number_format(
                $newProducts->sum('product_discount') + $newTotalDiscount,
                2
            ) }}
        </td>
        <td>{{ number_format($newTotalSale, 2) }}</td>
        <td>
            {{ number_format(
                $newProducts->sum('profit_without_discount') ?:
                ($newTotalSaleWithoutDiscount - $newTotalCost),
                2
            ) }}
        </td>
    </tr>
    </tbody>
</table>

{{-- Replacement Details --}}
<h4>নতুন পণ্যের Replacement হিসাব</h4>

<p style="margin:4px 0 8px;color:#555;">
    প্রাপ্ত মূল্য = Replacement Fee + মূল্য পার্থক্য।
    মূল্য পার্থক্য = নতুন পণ্যের মোট মূল্য − পুরাতন পণ্যের মোট মূল্য।
</p>

<table>
    <thead>
        <tr>
            <th>তারিখ</th>
            <th>পুরাতন পণ্য</th>
            <th>পরিমাণ</th>
            <th>দর</th>
            <th>মোট মূল্য</th>
            <th>নতুন পণ্য</th>
            <th>পরিমাণ</th>
            <th>দর</th>
            <th>মোট মূল্য</th>
            <th>Replacement Fee</th>
            <th>মূল্য পার্থক্য</th>
            <th>প্রাপ্ত মূল্য</th>
        </tr>
    </thead>

    <tbody>
    @forelse($replacementRows as $replacement)
        <tr>
            <td>{{ \Carbon\Carbon::parse($replacement->replaceMent_date)->format('d-m-Y') }}</td>
            <td>{{ $replacement->old_product_name }}</td>
            <td>{{ number_format($replacement->old_qty, 2) }} {{ $replacement->unit }}</td>
            <td>{{ number_format($replacement->old_unit_price, 2) }}</td>
            <td>{{ number_format($replacement->old_total_value, 2) }}</td>
            <td>{{ $replacement->new_product_name }}</td>
            <td>{{ number_format($replacement->new_qty, 2) }} {{ $replacement->unit }}</td>
            <td>{{ number_format($replacement->new_unit_price, 2) }}</td>
            <td>{{ number_format($replacement->new_total_value, 2) }}</td>
            <td>{{ number_format($replacement->replaceMent_fee, 2) }}</td>
            <td style="color:{{ $replacement->price_difference >= 0 ? 'green' : 'red' }}">
                {{ number_format($replacement->price_difference, 2) }}
            </td>
            <td style="color:{{ $replacement->received_value >= 0 ? 'green' : 'red' }}">
                {{ number_format($replacement->received_value, 2) }}
            </td>
        </tr>
    @empty
        <tr><td colspan="12">এই সময়ে কোনো Replacement নেই</td></tr>
    @endforelse

    <tr class="total-row">
        <td colspan="4">মোট Replacement ({{ $replacementCount }}টি)</td>
        <td>{{ number_format($replacementRows->sum('old_total_value'), 2) }}</td>
        <td></td>
        <td>{{ number_format($replacementRows->sum('new_qty'), 2) }}</td>
        <td></td>
        <td>{{ number_format($replacementRows->sum('new_total_value'), 2) }}</td>
        <td>{{ number_format($replacementFeeTotal, 2) }}</td>
        <td>{{ number_format($replacementPriceDifferenceTotal, 2) }}</td>
        <td>{{ number_format($replacementReceivedTotal, 2) }}</td>
    </tr>
    </tbody>
</table>

{{-- Old Products --}}
<h4>পুরাতন পণ্য</h4>

<table>
    <thead>
        <tr>
            <th>নাম</th>
            <th>পরিমাণ</th>
            <th>ক্রয়মূল্য</th>
            <th>বিক্রয়মূল্য (ডিস্কাউন্ট ছাড়া)</th>
            <th>ডিসকাউন্ট</th>
            <th>নেট বিক্রয়</th>
            <th>লাভ (ডিস্কাউন্ট ছাড়া)</th>
        </tr>
    </thead>

    <tbody>
    @forelse($oldProducts as $p)
        @php
            $productDiscount = (float) ($p->product_discount ?? 0);
            $saleDiscount = (float) ($p->sale_discount ?? 0);

            $saleWithoutDiscount = (float) (
                $p->total_sale_without_discount ?? $p->total_sale
            );

            $profitWithoutDiscount = (float) (
                $p->profit_without_discount ??
                ($saleWithoutDiscount - $p->total_cost)
            );
        @endphp

        <tr>
            <td>{{ $p->product_name }}</td>
            <td>{{ number_format($p->total_qty, 2) }}</td>
            <td>{{ number_format($p->total_cost, 2) }}</td>
            <td>{{ number_format($saleWithoutDiscount, 2) }}</td>
            <td>{{ number_format($productDiscount + $saleDiscount, 2) }}</td>
            <td>{{ number_format($p->total_sale, 2) }}</td>
            <td style="color:{{ $profitWithoutDiscount >= 0 ? 'green' : 'red' }}">
                {{ number_format($profitWithoutDiscount, 2) }}
            </td>
        </tr>
    @empty
        <tr><td colspan="7">কোনো তথ্য নেই</td></tr>
    @endforelse

    <tr class="total-row">
        <td>মোট</td>
        <td>{{ number_format($oldTotalQty, 2) }}</td>
        <td>{{ number_format($oldTotalCost, 2) }}</td>
        <td>{{ number_format($oldTotalSaleWithoutDiscount, 2) }}</td>
        <td>
            {{ number_format(
                $oldProducts->sum('product_discount') + $oldTotalDiscount,
                2
            ) }}
        </td>
        <td>{{ number_format($oldTotalSale, 2) }}</td>
        <td>
            {{ number_format(
                $oldProducts->sum('profit_without_discount') ?:
                ($oldTotalSaleWithoutDiscount - $oldTotalCost),
                2
            ) }}
        </td>
    </tr>
    </tbody>
</table>

{{-- Combined Exchange Table --}}
<h4>পুরাতন পণ্য এক্সচেঞ্জের বিস্তারিত হিসাব</h4>

<table>
    <thead>
        <tr>
            <th>প্রদত্ত পণ্য / প্রাপ্ত পণ্য</th>
            <th>প্রদত্ত পরিমাণ</th>
            <th>প্রদত্ত পণ্যের দর</th>
            <th>প্রদত্ত মোট মূল্য</th>
            <th>প্রাপ্ত পরিমাণ</th>
            <th>প্রাপ্ত পণ্যের ক্রয় দর</th>
            <th>প্রাপ্ত মোট ক্রয়মূল্য</th>
            <th>মূল্য পার্থক্য</th>
            <th>এক্সচেঞ্জ ফি</th>
            <th>সর্বমোট অতিরিক্ত</th>
        </tr>
    </thead>

    <tbody>
    @forelse($exchangeRows as $exchange)
        @php
            $given = $givenProductMap->get($exchange->exchange_product_id);
            $received = $receivedProductMap->get($exchange->old_product_id);

            $givenQty = (float) (
                ($exchange->exchange_weight_kg ?? 0) > 0
                    ? $exchange->exchange_weight_kg
                    : ($exchange->exchange_qty ?? 0)
            );

            $receivedQty = (float) (
                ($exchange->old_weight_kg ?? 0) > 0
                    ? $exchange->old_weight_kg
                    : ($exchange->old_qty ?? 0)
            );

            $givenUnit = (float) ($exchange->exchange_weight_kg ?? 0) > 0
                ? 'KG'
                : ($exchange->exchange_unit ?? 'টি');

            $receivedUnit = (float) ($exchange->old_weight_kg ?? 0) > 0
                ? 'KG'
                : ($exchange->old_unit ?? 'টি');

            $givenName = data_get($given, 'product_name')
                ?? ($exchange->exchange_product_name ?? 'প্রদত্ত পণ্য');

            $receivedName = data_get($received, 'product_name')
                ?? ($exchange->old_product_name ?? 'প্রাপ্ত পণ্য');

            $givenRate = (float) data_get($given, 'sale_price', 0);
            $receivedRate = (float) data_get($received, 'purchase_price', 0);

            $givenValue = (float) ($exchange->exchange_total ?? 0);
            $receivedValue = (float) ($exchange->old_total ?? 0);
            $fee = (float) ($exchange->exchange_fee ?? 0);

            $priceDifference = $givenValue - $receivedValue;
            $finalExtra = $priceDifference + $fee;
        @endphp

        <tr>
            <td>
                <strong>দেওয়া:</strong> {{ $givenName }}
                <br>
                <strong>পাওয়া:</strong> {{ $receivedName }}
            </td>

            <td>{{ number_format($givenQty, 2) }} {{ $givenUnit }}</td>
            <td>{{ number_format($givenRate, 2) }}</td>
            <td>{{ number_format($givenValue, 2) }}</td>

            <td>{{ number_format($receivedQty, 2) }} {{ $receivedUnit }}</td>
            <td>{{ number_format($receivedRate, 2) }}</td>
            <td>{{ number_format($receivedValue, 2) }}</td>

            <td style="color:{{ $priceDifference >= 0 ? 'green' : 'red' }}">
                {{ number_format($priceDifference, 2) }}
            </td>

            <td>{{ number_format($fee, 2) }}</td>

            <td style="color:{{ $finalExtra >= 0 ? 'green' : 'red' }}">
                {{ number_format($finalExtra, 2) }}
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="10">এই সময়ে কোনো এক্সচেঞ্জ নেই</td>
        </tr>
    @endforelse

    <tr class="total-row">
        <td>মোট</td>
        <td>{{ number_format($exchangeGivenQty, 2) }}</td>
        <td>-</td>
        <td>{{ number_format($exchangeDisplayGivenValue, 2) }}</td>
        <td>{{ number_format($exchangeReceivedQty, 2) }}</td>
        <td>-</td>
        <td>{{ number_format($exchangeDisplayReceivedValue, 2) }}</td>
        <td>{{ number_format($exchangeDisplayDifference, 2) }}</td>
        <td>{{ number_format($exchangeDisplayFee, 2) }}</td>
        <td>{{ number_format($exchangeDisplayFinal, 2) }}</td>
    </tr>
    </tbody>
</table>

{{-- Exchange Summary --}}
<h4>এক্সচেঞ্জের সারসংক্ষেপ</h4>

<table>
    <tr>
        <td>মোট এক্সচেঞ্জ সংখ্যা</td>
        <td>{{ number_format($totalExchangeCount) }}</td>
    </tr>
    <tr>
        <td>গ্রাহককে দেওয়া পণ্যের মোট মূল্য</td>
        <td>{{ number_format($exchangeGivenValueSafe, 2) }}</td>
    </tr>
    <tr>
        <td>এক্সচেঞ্জে দেওয়া পণ্যের ক্রয়মূল্য</td>
        <td>{{ number_format($exchangeCostSafe, 2) }}</td>
    </tr>
    <tr>
        <td>এক্সচেঞ্জ মূল্য পার্থক্য</td>
        <td style="color:{{ $exchangePriceDifferenceSafe >= 0 ? 'green' : 'red' }}">
            {{ number_format($exchangePriceDifferenceSafe, 2) }}
        </td>
    </tr>
    <tr>
        <td>এক্সচেঞ্জ ফি</td>
        <td style="color:green">+{{ number_format($exchangeFeeSafe, 2) }}</td>
    </tr>
    <tr>
        <td>গ্রাহকের কাছ থেকে পাওয়া পুরাতন পণ্যের মূল্য (স্টক)</td>
        <td>{{ number_format($exchangeReceivedValue, 2) }}</td>
    </tr>
    <tr>
        <td>ওজন সমন্বয় (তথ্য হিসেবে, লাভে যোগ নয়)</td>
        <td>{{ number_format($weightAdjustment, 2) }}</td>
    </tr>
    <tr class="total-row">
        <th>এক্সচেঞ্জ থেকে মোট লাভ/ক্ষতি</th>
        <th style="color:{{ $exchangeProfitSafe >= 0 ? 'green' : 'red' }}">
            {{ number_format($exchangeProfitSafe, 2) }}
        </th>
    </tr>
</table>

{{-- Replacement Summary --}}
<h4>Replacement সমন্বয়ের সারসংক্ষেপ</h4>

<table>
    <tr>
        <td>পুরাতন বিক্রয়ের আয় বাতিল</td>
        <td>-{{ number_format($replacementSaleReversal, 2) }}</td>
    </tr>
    <tr>
        <td>Replacement থেকে প্রাপ্ত মূল্য (Fee + পার্থক্য)</td>
        <td>+{{ number_format($replacementReceivedTotal, 2) }}</td>
    </tr>
    <tr>
        <td>পুরাতন পণ্যের COGS ফেরত</td>
        <td>+{{ number_format($replacementOldCostReturn, 2) }}</td>
    </tr>
    <tr>
        <td>নতুন পণ্যের COGS</td>
        <td>-{{ number_format($replacementNewProductCost, 2) }}</td>
    </tr>
    <tr class="total-row">
        <th>Replacement-এর কারণে লাভের মোট পরিবর্তন</th>
        <th style="color:{{ $replacementProfitAdjustment >= 0 ? 'green' : 'red' }}">
            {{ number_format($replacementProfitAdjustment, 2) }}
        </th>
    </tr>
</table>

{{-- Expense Summary --}}
<h4>ব্যয় ও চূড়ান্ত লাভ/ক্ষতি</h4>

<table>
    <tr>
        <td>অন্যান্য খরচ</td>
        <td>-{{ number_format($expenses, 2) }}</td>
    </tr>
    <tr>
        <td>পরিবহন (পণ্যের ক্রয়মূল্যের অন্তর্ভুক্ত)</td>
        <td>{{ number_format($transport, 2) }}</td>
    </tr>
    <tr class="total-row">
        <td>নিট লাভ থেকে বাদযোগ্য মোট ব্যয়</td>
        <td style="color:red;">-{{ number_format($totalExpense, 2) }}</td>
    </tr>
    <tr>
        <td>মোট লাভ/ক্ষতি</td>
        <td style="color:{{ $grossProfit >= 0 ? 'green' : 'red' }}">
            {{ number_format($grossProfit, 2) }}
        </td>
    </tr>
    <tr class="total-row">
        <th>Net Profit / Loss</th>
        <th style="color:{{ $netProfitFinal >= 0 ? 'green' : 'red' }}">
            {{ number_format($netProfitFinal, 2) }} টাকা
        </th>
    </tr>
</table>

<h3>
    নিট লাভ/ক্ষতি:
    <span style="color:{{ $netProfitFinal >= 0 ? 'green' : 'red' }}">
        {{ number_format($netProfitFinal, 2) }} টাকা
    </span>
</h3>

</body>
</html>
