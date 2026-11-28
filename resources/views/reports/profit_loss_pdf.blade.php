<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Profit Loss Report</title>
    <style>
        @font-face { font-family:'SolaimanLipi'; src:url("{{ public_path('fonts/SolaimanLipi.ttf') }}") format('truetype'); }
        * { font-family:'SolaimanLipi',DejaVu Sans,sans-serif !important; }
        body { font-family:'SolaimanLipi',DejaVu Sans,sans-serif; font-size:12px; color:#333; }
        table { width:100%; border-collapse:collapse; margin-bottom:10px; }
        table,th,td { border:1px solid #999; font-family:'SolaimanLipi',DejaVu Sans,sans-serif; }
        th,td { padding:6px; text-align:center; font-family:'SolaimanLipi',DejaVu Sans,sans-serif; }
        .total-row { font-weight:bold; background:#eef2ff; }
        .summary-box { margin-bottom:10px; text-align:center; font-size:13px; }
        h4 { margin-top:15px; }
        h1,h2,h3,h4,p,span,div { font-family:'SolaimanLipi',DejaVu Sans,sans-serif !important; text-align:center; }
    </style>
</head>
<body>
<table style="width:100%;border:none;margin-bottom:10px;">
    <tr>
        <td style="width:10%;border:none;text-align:left;vertical-align:top;">
            @php $logo = public_path('images/logo.png'); @endphp
            @if(file_exists($logo)) <img src="file://{{ $logo }}" style="width:80px;height:50px;"> @endif
        </td>
        <td style="width:80%;border:none;text-align:center;vertical-align:middle;">
            <h1 style="margin:0;font-size:18px;">{{ $company->company_name_bangla ?? 'Company Name' }}</h1>
            <p style="margin:2px 0;font-size:12px;">{{ $company->company_address_bangla ?? '' }}</p>
            <p style="margin:2px 0;font-size:12px;">মোবাইল: {{ $company->company_phone_bangla ?? '' }}</p>
        </td>
        <td style="width:10%;border:none;"></td>
    </tr>
</table>
<hr>
<h3 style="text-align:center;font-size:16px;margin:0;">লাভ-ক্ষতি রিপোর্ট</h3>
<p style="text-align:center;font-size:12px;margin:1px;">{{ $startDate->format('d M, Y') }} - {{ $endDate->format('d M, Y') }}</p>
<hr>

@php
    $newTotalCost=$newProducts->sum('total_cost');
    $newTotalSale=$newProducts->sum('total_sale');
    $newTotalQty=$newProducts->sum('total_qty');
    $oldTotalCost=$oldProducts->sum('total_cost');
    $oldTotalSale=$oldProducts->sum('total_sale');
    $oldTotalQty=$oldProducts->sum('total_qty');
    $exchangeGivenQty=$exchangeProducts->sum('display_qty');
    $exchangeGivenCost=$exchangeProducts->sum('total_cost');
    $exchangeGivenSale=$exchangeProducts->sum('total_sale');
    $exchangeReceivedQty=$exchangeReceivedProducts->sum('display_qty');
    $exchangeReceivedCost=$exchangeReceivedProducts->sum('total_cost');
    $grossProfit=$totalSale-$totalCost;
    $totalExpense=$expenses;
    $netProfitFinal=$grossProfit-$totalExpense;
@endphp

<div class="summary-box">
    <strong>মোট বিক্রয়:</strong> {{ number_format($totalSale,2) }} |
    <strong>মোট ডিসকাউন্ট:</strong> {{ number_format($totalDiscount,2) }} |
    <strong>মোট বিক্রয় (ডিসকাউন্ট ছাড়া):</strong> {{ number_format($totalSaleWithoutDiscount,2) }}<br>
    <strong>মোট খরচ:</strong> {{ number_format($totalCost,2) }} |
    <strong>অন্যান্য ব্যয়:</strong> {{ number_format($expenses,2) }} |
    <strong>পরিবহন:</strong> {{ number_format($transport,2) }}<br>
    <strong>মোট লাভ (ডিসকাউন্ট ছাড়া):</strong> {{ number_format($grossProfitWithoutDiscount,2) }} |
    <strong>নিট লাভ:</strong>
    <b style="color:{{ $netProfitFinal>=0?'green':'red' }}">{{ number_format($netProfitFinal,2) }} /= টাকা</b>
</div>

<h4>নতুন পণ্য</h4>
<table>
    <thead><tr><th>নাম</th><th>পরিমাণ</th><th>ক্রয়মূল্য</th><th>বিক্রয়মূল্য (ডিস্কাউন্ট ছাড়া)</th><th>ডিসকাউন্ট</th><th>নেট বিক্রয়</th><th>লাভ (ডিস্কাউন্ট ছাড়া)</th></tr></thead>
    <tbody>
    @forelse($newProducts as $p)
        <tr>
            <td>{{ $p->product_name }}</td><td>{{ number_format($p->total_qty,2) }}</td>
            <td>{{ number_format($p->total_cost,2) }}</td><td>{{ number_format($p->total_sale_without_discount,2) }}</td>
            <td>{{ number_format($p->product_discount+$p->sale_discount,2) }}</td><td>{{ number_format($p->total_sale,2) }}</td>
            <td style="color:{{ $p->profit_without_discount>=0?'green':'red' }}">{{ number_format($p->profit_without_discount,2) }}</td>
        </tr>
    @empty <tr><td colspan="7">কোনো তথ্য নেই</td></tr>
    @endforelse
    <tr class="total-row"><td>মোট</td><td>{{ number_format($newTotalQty,2) }}</td><td>{{ number_format($newTotalCost,2) }}</td>
        <td>{{ number_format($newProducts->sum('total_sale_without_discount'),2) }}</td>
        <td>{{ number_format($newProducts->sum('product_discount')+$newProducts->sum('sale_discount'),2) }}</td>
        <td>{{ number_format($newTotalSale,2) }}</td><td>{{ number_format($newProducts->sum('profit_without_discount'),2) }}</td></tr>
    </tbody>
</table>


<h4>নতুন পণ্যের Replacement হিসাব</h4>
<p style="margin:4px 0 8px;color:#555;">প্রাপ্ত মূল্য = Replacement Fee + মূল্য পার্থক্য। মূল্য পার্থক্য = নতুন পণ্যের মোট মূল্য − পুরাতন পণ্যের মোট মূল্য।</p>
<table>
    <thead><tr>
        <th>তারিখ</th><th>পুরাতন পণ্য</th><th>পরিমাণ</th><th>দর</th><th>মোট মূল্য</th>
        <th>নতুন পণ্য</th><th>পরিমাণ</th><th>দর</th><th>মোট মূল্য</th>
        <th>Replacement Fee</th><th>মূল্য পার্থক্য</th><th>প্রাপ্ত মূল্য</th>
    </tr></thead>
    <tbody>
    @forelse($replacementRows as $replacement)
        <tr>
            <td>{{ \Carbon\Carbon::parse($replacement->replaceMent_date)->format('d-m-Y') }}</td>
            <td>{{ $replacement->old_product_name }}</td>
            <td>{{ number_format($replacement->old_qty,2) }} {{ $replacement->unit }}</td>
            <td>{{ number_format($replacement->old_unit_price,2) }}</td>
            <td>{{ number_format($replacement->old_total_value,2) }}</td>
            <td>{{ $replacement->new_product_name }}</td>
            <td>{{ number_format($replacement->new_qty,2) }} {{ $replacement->unit }}</td>
            <td>{{ number_format($replacement->new_unit_price,2) }}</td>
            <td>{{ number_format($replacement->new_total_value,2) }}</td>
            <td>{{ number_format($replacement->replaceMent_fee,2) }}</td>
            <td>{{ number_format($replacement->price_difference,2) }}</td>
            <td>{{ number_format($replacement->received_value,2) }}</td>
        </tr>
    @empty <tr><td colspan="12">এই সময়ে কোনো Replacement নেই</td></tr>
    @endforelse
    <tr class="total-row">
        <td colspan="4">মোট Replacement ({{ $replacementCount }}টি)</td>
        <td>{{ number_format($replacementRows->sum('old_total_value'),2) }}</td>
        <td></td><td>{{ number_format($replacementRows->sum('new_qty'),2) }}</td><td></td>
        <td>{{ number_format($replacementRows->sum('new_total_value'),2) }}</td>
        <td>{{ number_format($replacementFeeTotal,2) }}</td>
        <td>{{ number_format($replacementPriceDifferenceTotal,2) }}</td>
        <td>{{ number_format($replacementReceivedTotal,2) }}</td>
    </tr>
    </tbody>
</table>

<h4>পুরাতন পণ্য</h4>
<table>
    <thead><tr><th>নাম</th><th>পরিমাণ</th><th>ক্রয়মূল্য</th><th>বিক্রয়মূল্য (ডিস্কাউন্ট ছাড়া)</th><th>ডিসকাউন্ট</th><th>নেট বিক্রয়</th><th>লাভ (ডিস্কাউন্ট ছাড়া)</th></tr></thead>
    <tbody>
    @forelse($oldProducts as $p)
        <tr>
            <td>{{ $p->product_name }}</td><td>{{ number_format($p->total_qty,2) }}</td><td>{{ number_format($p->total_cost,2) }}</td>
            <td>{{ number_format($p->total_sale_without_discount,2) }}</td><td>{{ number_format($p->product_discount+$p->sale_discount,2) }}</td>
            <td>{{ number_format($p->total_sale,2) }}</td><td style="color:{{ $p->profit_without_discount>=0?'green':'red' }}">{{ number_format($p->profit_without_discount,2) }}</td>
        </tr>
    @empty <tr><td colspan="7">কোনো তথ্য নেই</td></tr>
    @endforelse
    <tr class="total-row"><td>মোট</td><td>{{ number_format($oldTotalQty,2) }}</td><td>{{ number_format($oldTotalCost,2) }}</td>
        <td>{{ number_format($oldProducts->sum('total_sale_without_discount'),2) }}</td>
        <td>{{ number_format($oldProducts->sum('product_discount')+$oldProducts->sum('sale_discount'),2) }}</td>
        <td>{{ number_format($oldTotalSale,2) }}</td><td>{{ number_format($oldProducts->sum('profit_without_discount'),2) }}</td></tr>
    </tbody>
</table>

<h4>পুরাতন পণ্য এক্সচেঞ্জ — গ্রাহককে দেওয়া পণ্য</h4>
<table>
    <thead><tr><th>পণ্যের নাম</th><th>পরিমাণ</th><th>ক্রয়মূল্য</th><th>মোট ক্রয়</th><th>এক্সচেঞ্জ মূল্য</th><th>মোট মূল্য</th><th>লাভ/ক্ষতি</th></tr></thead>
    <tbody>
    @forelse($exchangeProducts as $p)
        @php $profit=(float)$p->total_sale-(float)$p->total_cost; @endphp
        <tr>
            <td>{{ $p->product_name }}</td><td>{{ number_format($p->display_qty,2) }} {{ $p->display_unit }}</td>
            <td>{{ number_format($p->purchase_price,2) }}</td><td>{{ number_format($p->total_cost,2) }}</td>
            <td>{{ number_format($p->sale_price,2) }}</td><td>{{ number_format($p->total_sale,2) }}</td>
            <td style="color:{{ $profit>=0?'green':'red' }}">{{ number_format($profit,2) }}</td>
        </tr>
    @empty <tr><td colspan="7">কোনো এক্সচেঞ্জ পণ্য নেই</td></tr>
    @endforelse
    <tr class="total-row"><td>মোট</td><td>{{ number_format($exchangeGivenQty,2) }}</td><td>-</td><td>{{ number_format($exchangeGivenCost,2) }}</td>
        <td>-</td><td>{{ number_format($exchangeGivenSale,2) }}</td><td>{{ number_format($exchangeGivenSale-$exchangeGivenCost,2) }}</td></tr>
    </tbody>
</table>

<h4>এক্সচেঞ্জে গ্রাহকের কাছ থেকে পাওয়া পুরাতন পণ্য</h4>
<table>
    <thead><tr><th>পণ্যের নাম</th><th>পরিমাণ</th><th>মোট ওজন (KG)</th><th>প্রতি ইউনিট মূল্য</th><th>মোট পণ্যমূল্য</th></tr></thead>
    <tbody>
    @forelse($exchangeReceivedProducts as $p)
        <tr><td>{{ $p->product_name }}</td><td>{{ number_format($p->display_qty,2) }} {{ $p->display_unit }}</td>
            <td>{{ number_format($p->total_weight_kg,2) }}</td><td>{{ number_format($p->purchase_price,2) }}</td><td>{{ number_format($p->total_cost,2) }}</td></tr>
    @empty <tr><td colspan="5">কোনো পাওয়া পণ্য নেই</td></tr>
    @endforelse
    <tr class="total-row"><td>মোট</td><td>{{ number_format($exchangeReceivedQty,2) }}</td>
        <td>{{ number_format($exchangeReceivedProducts->sum('total_weight_kg'),2) }}</td><td>-</td><td>{{ number_format($exchangeReceivedCost,2) }}</td></tr>
    </tbody>
</table>

<h4>এক্সচেঞ্জের সারসংক্ষেপ</h4>
<table>
    <tr><td>মোট এক্সচেঞ্জ সংখ্যা</td><td>{{ number_format($totalExchangeCount) }}</td></tr>
    <tr><td>গ্রাহককে দেওয়া পণ্যের মোট মূল্য</td><td>{{ number_format($exchangeGivenValue,2) }}</td></tr>
    <tr><td>গ্রাহকের কাছ থেকে পাওয়া পণ্যের মূল্য (স্টক)</td><td>{{ number_format($exchangeReceivedValue,2) }}</td></tr>
    <tr><td>এক্সচেঞ্জ ফি</td><td>{{ number_format($exchangeFee,2) }}</td></tr>
    <tr><td>ওজন সমন্বয় (+/-)</td><td>{{ number_format($weightAdjustment,2) }}</td></tr>
    <tr class="total-row"><th>এক্সচেঞ্জ থেকে মোট আয়</th><th>{{ number_format($exchangeIncome,2) }}</th></tr>
    <tr><td>এক্সচেঞ্জে দেওয়া পণ্যের ক্রয়মূল্য</td><td>{{ number_format($exchangeProductCost,2) }}</td></tr>
    <tr class="total-row"><th>এক্সচেঞ্জ পণ্যের লাভ/ক্ষতি</th><th>{{ number_format($exchangeIncome-$exchangeProductCost,2) }}</th></tr>
</table>

<h4>Replacement সমন্বয়ের সারসংক্ষেপ</h4>
<table>
    <tr><td>পুরাতন বিক্রয়ের আয় বাতিল</td><td>-{{ number_format($replacementSaleReversal,2) }}</td></tr>
    <tr><td>Replacement থেকে প্রাপ্ত মূল্য (Fee + পার্থক্য)</td><td>+{{ number_format($replacementReceivedTotal,2) }}</td></tr>
    <tr><td>পুরাতন পণ্যের COGS ফেরত</td><td>+{{ number_format($replacementOldCostReturn,2) }}</td></tr>
    <tr><td>নতুন পণ্যের COGS</td><td>-{{ number_format($replacementNewProductCost,2) }}</td></tr>
    <tr class="total-row"><th>Replacement-এর কারণে লাভের মোট পরিবর্তন</th><th>{{ number_format($replacementProfitAdjustment,2) }}</th></tr>
</table>

<h4>ব্যয়</h4>
<table>
    <tr><td>অন্যান্য খরচ</td><td>-{{ number_format($expenses,2) }}</td></tr>
    <tr><td>পরিবহন (পণ্যের ক্রয়মূল্যের অন্তর্ভুক্ত)</td><td>{{ number_format($transport,2) }}</td></tr>
    <tr class="total-row"><td>নিট লাভ থেকে বাদযোগ্য মোট ব্যয়</td><td style="color:red;">-{{ number_format($totalExpense,2) }}</td></tr>
    <tr><td>মোট লাভ/ক্ষতি</td><td style="color:{{ $grossProfit>=0?'green':'red' }}">{{ number_format($grossProfit,2) }}</td></tr>
    <tr class="total-row"><th>Net Profit / Loss</th><th style="color:{{ $netProfitFinal>=0?'green':'red' }}">{{ number_format($netProfitFinal,2) }}</th></tr>
</table>

<h3>নিট লাভ/ক্ষতি (ডিসকাউন্ট বাদ দিয়ে):
    <span style="color:{{ $netProfitFinal>=0?'green':'red' }}">{{ number_format($netProfitFinal,2) }} টাকা</span>
</h3>
</body>
</html>
