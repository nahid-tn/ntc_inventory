<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profit & Loss Report') }}
        </h2>

        <style>
            @page { margin: 40px; }
            body { font-family: 'SolaimanLipi', sans-serif; font-size: 14px; color: #333; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            table, th, td { border: 1px solid #999; }
            th, td { padding: 8px; text-align: center; }
            th { background-color: #f2f2f2; }
            .filter-form { margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
            .filter-form input, .filter-form button { padding: 6px 10px; border: 1px solid #ccc; border-radius: 4px; }
            .filter-form button { background: #3b82f6; color: white; cursor: pointer; }
            .summary-box { background: #f9fafb; border: 1px solid #ddd; padding: 10px; margin-bottom: 20px; }
            .signatures { display: flex; justify-content: space-between; margin-top: 60px; }
            .signatures div { width: 45%; text-align: center; }
            .signatures div p { margin-top: 60px; border-top: 1px solid #333; }
            .total-row { font-weight: bold; background: #eef2ff; }
        </style>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form action="{{ route('reports.profit_loss') }}" method="GET" class="filter-form">
                <label>Start Date:</label>
                <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                <label>End Date:</label>
                <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
                <button type="submit">Generate</button>
                <a href="{{ route('reports.profit_loss_pdf', request()->all()) }}" class="btn btn-danger">Download PDF</a>
            </form>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                <h2 class="text-lg font-bold mb-3">
                    লাভ/ক্ষতির রিপোর্ট : {{ $startDate->format('d M, Y') }}
                    @if($startDate->toDateString() != $endDate->toDateString())
                        → {{ $endDate->format('d M, Y') }}
                    @endif
                </h2>

                @php
                    $newTotalQty = $newProducts->sum('total_qty');
                    $newTotalCost = $newProducts->sum('total_cost');
                    $newTotalSale = $newProducts->sum('total_sale');
                    $oldTotalQty = $oldProducts->sum('total_qty');
                    $oldTotalCost = $oldProducts->sum('total_cost');
                    $oldTotalSale = $oldProducts->sum('total_sale');

                    $exchangeGivenQty = $exchangeProducts->sum('display_qty');
                    $exchangeGivenCost = $exchangeProducts->sum('total_cost');
                    $exchangeGivenSale = $exchangeProducts->sum('total_sale');
                    $exchangeReceivedQty = $exchangeReceivedProducts->sum('display_qty');
                    $exchangeReceivedCost = $exchangeReceivedProducts->sum('total_cost');

                    $grossProfit = $totalSale - $totalCost;
                    // Freight is already included in landed purchase cost.
                    $totalExpense = $expenses;
                    $netProfitFinal = $grossProfit - $totalExpense;
                @endphp

                <div class="summary-box">
                    <strong>Total Sale:</strong> {{ number_format($totalSale, 2) }} |
                    <strong>Total Cost:</strong> {{ number_format($totalCost, 2) }} |
                    <strong>Expenses:</strong> {{ number_format($expenses, 2) }} |
                    <strong>Transport:</strong> {{ number_format($transport, 2) }} |
                    <strong>Net Profit:</strong>
                    <span style="color: {{ $netProfitFinal >= 0 ? 'green' : 'red' }}">
                        {{ number_format($netProfitFinal, 2) }}
                    </span>
                </div>

                <h3 class="font-bold mb-2">নতুন পণ্য</h3>
                <table>
                    <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>ক্রয় মূল্য</th><th>মোট ক্রয়</th><th>বিক্রয় মূল্য</th><th>মোট বিক্রয়</th><th>লাভ/ক্ষতি</th></tr></thead>
                    <tbody>
                    @forelse($newProducts as $product)
                        @php $profit = (float)$product->total_sale - (float)$product->total_cost; @endphp
                        <tr>
                            <td>{{ $product->product_name }}</td>
                            <td>{{ number_format($product->total_qty, 2) }}</td>
                            <td>{{ number_format($product->purchase_price, 2) }}</td>
                            <td>{{ number_format($product->total_cost, 2) }}</td>
                            <td>{{ number_format($product->sale_price, 2) }}</td>
                            <td>{{ number_format($product->total_sale, 2) }}</td>
                            <td style="color:{{ $profit >= 0 ? 'green' : 'red' }}">{{ number_format($profit, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">কোনো ডাটা নেই</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>Total</td><td>{{ number_format($newTotalQty,2) }}</td><td>-</td>
                        <td>{{ number_format($newTotalCost,2) }}</td><td>-</td><td>{{ number_format($newTotalSale,2) }}</td>
                        <td>{{ number_format($newTotalSale-$newTotalCost,2) }}</td>
                    </tr>
                    </tbody>
                </table>


<h3 class="font-bold mb-2">নতুন পণ্যের Replacement হিসাব</h3>
<p style="margin:4px 0 8px;color:#555;">প্রাপ্ত মূল্য = Replacement Fee + মূল্য পার্থক্য। মূল্য পার্থক্য = নতুন পণ্যের মোট মূল্য − পুরাতন পণ্যের মোট মূল্য।</p>
<table>
    <thead>
        <tr>
            <th>তারিখ</th><th>পুরাতন পণ্য</th><th>পরিমাণ</th><th>দর</th><th>মোট মূল্য</th>
            <th>নতুন পণ্য</th><th>পরিমাণ</th><th>দর</th><th>মোট মূল্য</th>
            <th>Replacement Fee</th><th>মূল্য পার্থক্য</th><th>প্রাপ্ত মূল্য</th>
        </tr>
    </thead>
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
            <td style="color:{{ $replacement->price_difference >= 0 ? 'green' : 'red' }}">{{ number_format($replacement->price_difference,2) }}</td>
            <td style="color:{{ $replacement->received_value >= 0 ? 'green' : 'red' }}">{{ number_format($replacement->received_value,2) }}</td>
        </tr>
    @empty
        <tr><td colspan="12">এই সময়ে কোনো Replacement নেই</td></tr>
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

                <h3 class="font-bold mb-2">পুরাতন পণ্য</h3>
                <table>
                    <thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>ক্রয় মূল্য</th><th>মোট ক্রয়</th><th>বিক্রয় মূল্য</th><th>মোট বিক্রয়</th><th>লাভ/ক্ষতি</th></tr></thead>
                    <tbody>
                    @forelse($oldProducts as $product)
                        @php $profit = (float)$product->total_sale - (float)$product->total_cost; @endphp
                        <tr>
                            <td>{{ $product->product_name }}</td><td>{{ number_format($product->total_qty,2) }}</td>
                            <td>{{ number_format($product->purchase_price,2) }}</td><td>{{ number_format($product->total_cost,2) }}</td>
                            <td>{{ number_format($product->sale_price,2) }}</td><td>{{ number_format($product->total_sale,2) }}</td>
                            <td style="color:{{ $profit >= 0 ? 'green' : 'red' }}">{{ number_format($profit,2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">কোনো ডাটা নেই</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>Total</td><td>{{ number_format($oldTotalQty,2) }}</td><td>-</td><td>{{ number_format($oldTotalCost,2) }}</td>
                        <td>-</td><td>{{ number_format($oldTotalSale,2) }}</td><td>{{ number_format($oldTotalSale-$oldTotalCost,2) }}</td>
                    </tr>
                    </tbody>
                </table>

                <h3 class="font-bold mb-2">পুরাতন পণ্য এক্সচেঞ্জ — গ্রাহককে দেওয়া পণ্য</h3>
                <table>
                    <thead><tr><th>পণ্যের নাম</th><th>পরিমাণ</th><th>ক্রয় মূল্য</th><th>মোট ক্রয়</th><th>এক্সচেঞ্জ মূল্য</th><th>মোট মূল্য</th><th>লাভ/ক্ষতি</th></tr></thead>
                    <tbody>
                    @forelse($exchangeProducts as $product)
                        @php $profit = (float)$product->total_sale - (float)$product->total_cost; @endphp
                        <tr>
                            <td>{{ $product->product_name }}</td>
                            <td>{{ number_format($product->display_qty,2) }} {{ $product->display_unit }}</td>
                            <td>{{ number_format($product->purchase_price,2) }}</td>
                            <td>{{ number_format($product->total_cost,2) }}</td>
                            <td>{{ number_format($product->sale_price,2) }}</td>
                            <td>{{ number_format($product->total_sale,2) }}</td>
                            <td style="color:{{ $profit >= 0 ? 'green' : 'red' }}">{{ number_format($profit,2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">কোনো এক্সচেঞ্জ পণ্য নেই</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>মোট</td><td>{{ number_format($exchangeGivenQty,2) }}</td><td>-</td>
                        <td>{{ number_format($exchangeGivenCost,2) }}</td><td>-</td><td>{{ number_format($exchangeGivenSale,2) }}</td>
                        <td>{{ number_format($exchangeGivenSale-$exchangeGivenCost,2) }}</td>
                    </tr>
                    </tbody>
                </table>

                <h3 class="font-bold mb-2">এক্সচেঞ্জে গ্রাহকের কাছ থেকে পাওয়া পুরাতন পণ্য</h3>
                <table>
                    <thead><tr><th>পণ্যের নাম</th><th>পরিমাণ</th><th>মোট ওজন (KG)</th><th>প্রতি ইউনিট মূল্য</th><th>মোট পণ্যমূল্য</th></tr></thead>
                    <tbody>
                    @forelse($exchangeReceivedProducts as $product)
                        <tr>
                            <td>{{ $product->product_name }}</td>
                            <td>{{ number_format($product->display_qty,2) }} {{ $product->display_unit }}</td>
                            <td>{{ number_format($product->total_weight_kg,2) }}</td>
                            <td>{{ number_format($product->purchase_price,2) }}</td>
                            <td>{{ number_format($product->total_cost,2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">কোনো পাওয়া পণ্য নেই</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>মোট</td><td>{{ number_format($exchangeReceivedQty,2) }}</td>
                        <td>{{ number_format($exchangeReceivedProducts->sum('total_weight_kg'),2) }}</td>
                        <td>-</td><td>{{ number_format($exchangeReceivedCost,2) }}</td>
                    </tr>
                    </tbody>
                </table>

                <h3 class="font-bold mb-2">এক্সচেঞ্জের সারসংক্ষেপ</h3>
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

                <h3 class="font-bold mb-2">Replacement সমন্বয়ের সারসংক্ষেপ</h3>
                <table>
                    <tr><td>পুরাতন বিক্রয়ের আয় বাতিল</td><td>-{{ number_format($replacementSaleReversal,2) }}</td></tr>
                    <tr><td>Replacement থেকে প্রাপ্ত মূল্য (Fee + পার্থক্য)</td><td>+{{ number_format($replacementReceivedTotal,2) }}</td></tr>
                    <tr><td>পুরাতন পণ্যের COGS ফেরত</td><td>+{{ number_format($replacementOldCostReturn,2) }}</td></tr>
                    <tr><td>নতুন পণ্যের COGS</td><td>-{{ number_format($replacementNewProductCost,2) }}</td></tr>
                    <tr class="total-row"><th>Replacement-এর কারণে লাভের মোট পরিবর্তন</th><th>{{ number_format($replacementProfitAdjustment,2) }}</th></tr>
                </table>

                <table>
                    <tr><td>দৈনন্দিন খরচ</td><td>-{{ number_format($expenses,2) }}</td></tr>
                    <tr><td>ট্রান্সপোর্ট খরচ (ক্রয়মূল্যের অন্তর্ভুক্ত)</td><td>{{ number_format($transport,2) }}</td></tr>
                    <tr class="total-row"><th>নিট লাভ থেকে বাদযোগ্য মোট ব্যয়</th><th style="color:red;">-{{ number_format($totalExpense,2) }}</th></tr>
                    <tr><td>মোট লাভ/ক্ষতি</td><td style="color:{{ $grossProfit>=0?'green':'red' }}">{{ number_format($grossProfit,2) }}</td></tr>
                    <tr class="total-row"><th>Net Profit / Loss</th><th style="color:{{ $netProfitFinal>=0?'green':'red' }}">{{ number_format($netProfitFinal,2) }}</th></tr>
                </table>

                <div class="signatures">
                    <div><p>Prepared By</p></div>
                    <div><p>Authorized By</p></div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
