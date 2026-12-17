
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profit & Loss Report') }}
        </h2>

        <style>
            @page {
                margin: 40px;
            }

            body {
                font-family: 'SolaimanLipi', sans-serif;
                font-size: 14px;
                color: #333;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }

            table, th, td {
                border: 1px solid #999;
            }

            th, td {
                padding: 8px;
                text-align: center;
                vertical-align: middle;
            }

            th {
                background-color: #f2f2f2;
            }

            .filter-form {
                margin-bottom: 20px;
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                align-items: center;
            }

            .filter-form input,
            .filter-form button {
                padding: 6px 10px;
                border: 1px solid #ccc;
                border-radius: 4px;
            }

            .filter-form button {
                background: #3b82f6;
                color: white;
                cursor: pointer;
            }

            .summary-box {
                background: #f9fafb;
                border: 1px solid #ddd;
                padding: 12px;
                margin-bottom: 20px;
                line-height: 2;
            }

            .signatures {
                display: flex;
                justify-content: space-between;
                margin-top: 60px;
            }

            .signatures div {
                width: 40%;
                text-align: center;
            }

            .signatures div p {
                margin-top: 60px;
                border-top: 1px solid #333;
                padding-top: 8px;
            }

            .total-row {
                font-weight: bold;
                background: #eef2ff;
            }

            .grand-total {
                font-weight: bold;
                background: #dbeafe;
                font-size: 16px;
            }

            .profit-positive {
                color: green;
                font-weight: bold;
            }

            .profit-negative {
                color: red;
                font-weight: bold;
            }

            .section-title {
                font-weight: bold;
                margin: 22px 0 8px;
                font-size: 16px;
            }

            .text-left {
                text-align: left;
            }

            .no-data {
                padding: 15px;
                color: #777;
            }

            @media print {
                .filter-form {
                    display: none;
                }

                .bg-white {
                    box-shadow: none !important;
                }

                table {
                    page-break-inside: auto;
                }

                tr {
                    page-break-inside: avoid;
                    page-break-after: auto;
                }

                .section-title {
                    page-break-after: avoid;
                }
            }
        </style>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- DATE FILTER --}}
            <form action="{{ route('reports.profit_loss') }}"
                  method="GET"
                  class="filter-form">

                <label>Start Date:</label>

                <input
                    type="date"
                    name="start_date"
                    value="{{ $startDate->format('Y-m-d') }}"
                >

                <label>End Date:</label>

                <input
                    type="date"
                    name="end_date"
                    value="{{ $endDate->format('Y-m-d') }}"
                >

                <button type="submit">Generate</button>

                <a href="{{ route('reports.profit_loss_pdf', request()->all()) }}"
                   style="padding:7px 12px;background:#dc2626;color:white;border-radius:4px;text-decoration:none;">
                    Download PDF
                </a>
            </form>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">

                <h2 class="text-lg font-bold mb-3">
                    লাভ/ক্ষতির রিপোর্ট :
                    {{ $startDate->format('d M, Y') }}

                    @if($startDate->toDateString() != $endDate->toDateString())
                        → {{ $endDate->format('d M, Y') }}
                    @endif
                </h2>

                @php
                    /*
                    |--------------------------------------------------------------------------
                    | SAFE COLLECTIONS
                    |--------------------------------------------------------------------------
                    */
                    $newProducts = collect($newProducts ?? []);
                    $oldProducts = collect($oldProducts ?? []);
                    $exchangeRows = collect($exchangeRows ?? []);
                    $replacementRows = collect($replacementRows ?? []);
                    $purchaseReturns = collect($purchaseReturns ?? []);

                    /*
                    |--------------------------------------------------------------------------
                    | FORMAT HELPERS
                    |--------------------------------------------------------------------------
                    */
                    $money = function ($amount) {
                        return number_format((float) ($amount ?? 0), 2);
                    };

                    // ইংরেজি সংখ্যা থেকে বাংলা সংখ্যা
                    $bn = function ($number, $decimals = 0) {
                        $number = number_format((float) ($number ?? 0), $decimals, '.', ',');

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

                    $profitClass = function ($amount) {
                        return (float) ($amount ?? 0) >= 0
                            ? 'profit-positive'
                            : 'profit-negative';
                    };

                    /*
                    |--------------------------------------------------------------------------
                    | NEW PRODUCT TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $newTotalQty = (float) $newProducts->sum('total_qty');
                    $newTotalCost = (float) $newProducts->sum('total_cost');
                    $newTotalSale = (float) $newProducts->sum('total_sale');

                    $newProductProfitLoss = (float) ($newProductProfitLoss ?? 0);

                    /*
                    |--------------------------------------------------------------------------
                    | OLD PRODUCT TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $oldTotalQty = (float) $oldProducts->sum('total_qty');
                    $oldTotalCost = (float) $oldProducts->sum('total_cost');
                    $oldTotalSale = (float) $oldProducts->sum('total_sale');

                    $normalOldProductProfitLoss =
                        (float) ($normalOldProductProfitLoss ?? 0);

                    /*
                    |--------------------------------------------------------------------------
                    | EXCHANGE TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $exchangeGivenBasis = (float) ($exchangeGivenBasis ?? 0);
                    $exchangeGivenCost = (float) ($exchangeGivenCost ?? 0);
                    $exchangeGivenValue = (float) ($exchangeGivenValue ?? 0);

                    $exchangePriceDifference =
                        (float) ($exchangePriceDifference ?? 0);

                    $exchangeFee = (float) ($exchangeFee ?? 0);
                    $weightAdjustment = (float) ($weightAdjustment ?? 0);

                    $exchangeProfit = (float) ($exchangeProfit ?? 0);

                    $totalExchangeCount = (int) (
                        $totalExchangeCount ?? $exchangeRows->count()
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | REPLACEMENT TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $replacementCount = (int) (
                        $replacementCount ?? $replacementRows->count()
                    );

                    $replacementOldTotal = (float) ($replacementOldTotal ?? 0);
                    $replacementNewTotal = (float) ($replacementNewTotal ?? 0);

                    $replacementFee = (float) ($replacementFeeTotal ?? 0);

                    $replacementPriceAdjustment =
                        (float) ($replacementPriceAdjustment ?? 0);

                    $replacementProfitAdjustment =
                        (float) ($replacementProfitAdjustment ?? 0);

                    /*
                    |--------------------------------------------------------------------------
                    | PURCHASE RETURN TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $purchaseReturnCount = (int) ($purchaseReturnCount ?? 0);

                    $purchaseReturnTotal = (float) ($purchaseReturnTotal ?? 0);

                    // Purchase Return পরিবহন খরচ
                    $purchaseReturnTransport =
                        (float) ($purchaseReturnTransport ?? 0);

                    /*
                    |--------------------------------------------------------------------------
                    | EXPENSE TOTALS
                    |--------------------------------------------------------------------------
                    */
                    $dailyExpense = (float) ($dailyExpense ?? $expenses ?? 0);

                    // Purchase Return transport-সহ মোট খরচ
                    $totalExpense = (float) (
                        $totalExpense
                        ?? ($dailyExpense + $purchaseReturnTransport)
                    );

                    // সাধারণ Purchase transport শুধুমাত্র তথ্যের জন্য
                    $transportExpense = (float) (
                        $transportExpense ?? $transport ?? 0
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | FINAL PROFIT & LOSS
                    |--------------------------------------------------------------------------
                    | Controller-এর হিসাবই এখানে চূড়ান্ত।
                    */
                    $totalIncome = (float) ($totalIncome ?? 0);

                    $grossProfit = (float) ($grossProfit ?? $totalIncome);

                    $netProfit = (float) ($netProfit ?? ($grossProfit - $totalExpense));
                @endphp

                {{-- ================================================= --}}
                {{-- MAIN SUMMARY --}}
                {{-- ================================================= --}}
                <div class="summary-box">

                    <strong>নতুন পণ্য বিক্রয়:</strong>
                    {{ $money($newTotalSale) }}

                    |

                    <strong>পুরাতন পণ্য বিক্রয়:</strong>
                    {{ $money($oldTotalSale) }}

                    |

                    <strong>এক্সচেঞ্জ ফী:</strong>
                    {{ $money($exchangeFee) }}

                    |

                    <strong>রিপ্লেসমেন্ট ফী:</strong>
                    {{ $money($replacementFee) }}

                    |

                    <strong>দৈনন্দিন খরচ:</strong>
                    {{ $money($dailyExpense) }}

                    |

                    <strong>Purchase Return পরিবহন খরচ:</strong>
                    {{ $money($purchaseReturnTransport) }}

                    |

                    <strong>মোট খরচ:</strong>
                    {{ $money($totalExpense) }}

                    |

                    <strong>নিট </strong>

                   <span class="{{ $profitClass($netProfit) }}">
                        @if($netProfit < 0)
                            ক্ষতি: {{ $money(abs($netProfit)) }}
                        @elseif($netProfit > 0)
                            লাভ: {{ $money($netProfit) }}
                        @else
                            সমতা: {{ $money(0) }}
                        @endif
                    </span>
                </div>

                {{-- ================================================= --}}
                {{-- NEW PRODUCTS --}}
                {{-- ================================================= --}}
                <h3 class="section-title">নতুন পণ্য বিক্রয়ের হিসাব</h3>

                <table>
                    <thead>
    <tr>
        <th style="width: 5%; text-align: center">ক্রমিক নং</th>
        <th style="width: auto">পণ্য</th>
        <th style="text-align: right">পরিমাণ</th>
        <th style="text-align: right">গড় ক্রয় মূল্য</th>
        <th style="text-align: right">মোট ক্রয়</th>
        <th style="text-align: right">গড় বিক্রয় মূল্য</th>
        <th style="text-align: right">মোট বিক্রয়</th>
        <th style="text-align: right">লাভ/ক্ষতি</th>
    </tr>
</thead>

<tbody>
    @forelse($newProducts as $product)
        @php
            $profit = (float) ($product->profit_loss ?? 0);
        @endphp

        <tr>
            <td style="text-align: center">
                {{ $bn($loop->iteration, 0) }}
            </td>
            <td style="text-align: left">{{ $product->product_name ?? '-' }}</td>
            <td style="text-align: right">{{ $money($product->total_qty ?? 0) }}</td>
            <td style="text-align: right">{{ $money($product->purchase_price ?? 0) }}</td>
            <td style="text-align: right">{{ $money($product->total_cost ?? 0) }}</td>
            <td style="text-align: right">{{ $money($product->sale_price ?? 0) }}</td>
            <td style="text-align: right">{{ $money($product->total_sale ?? 0) }}</td>
            <td style="text-align: right" class="{{ $profitClass($profit) }}">
                {{ $money($profit) }}
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="8" class="no-data">কোনো ডাটা নেই</td>
        </tr>
    @endforelse

    <tr class="total-row">
        <td></td>
        <td>মোট</td>
        <td style="text-align: right">{{ $money($newTotalQty) }}</td>
        <td>-</td>
        <td style="text-align: right">{{ $money($newTotalCost) }}</td>
        <td>-</td>
        <td style="text-align: right">{{ $money($newTotalSale) }}</td>
        <td style="text-align: right" class="{{ $profitClass($newProductProfitLoss) }}">
            {{ $money($newProductProfitLoss) }}
        </td>
    </tr>
</tbody>
                </table>


                {{-- ================================================= --}}
                {{-- NORMAL OLD PRODUCT SALES --}}
                {{-- ================================================= --}}
                <h3 class="section-title">পুরাতন পণ্য (সাধারণ বিক্রয়)</h3>

                <table>
                    <thead>
                        <tr>
                            <th style="width: auto">পণ্য</th>
                            <th style="text-align: right">পরিমাণ</th>
                            <th style="text-align: right">গড় ক্রয় মূল্য</th>
                            <th style="text-align: right">মোট ক্রয়</th>
                            <th style="text-align: right">গড় বিক্রয় মূল্য</th>
                            <th style="text-align: right">মোট বিক্রয়</th>
                            <th style="text-align: right">লাভ/ক্ষতি</th>
                        </tr>
                    </thead>

                    <tbody>
                    @forelse($oldProducts as $product)
                        @php
                            $profit = (float) ($product->profit_loss ?? 0);
                        @endphp

                        <tr>
                            <td>{{ $product->product_name ?? '-' }}</td>
                            <td>{{ $money($product->total_qty ?? 0) }}</td>
                            <td>{{ $money($product->purchase_price ?? 0) }}</td>
                            <td>{{ $money($product->total_cost ?? 0) }}</td>
                            <td>{{ $money($product->sale_price ?? 0) }}</td>
                            <td>{{ $money($product->total_sale ?? 0) }}</td>
                            <td class="{{ $profitClass($profit) }}">
                                {{ $money($profit) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="no-data">কোনো ডাটা নেই</td>
                        </tr>
                    @endforelse

                        <tr class="total-row">
                            <td>মোট</td>
                            <td>{{ $money($oldTotalQty) }}</td>
                            <td>-</td>
                            <td>{{ $money($oldTotalCost) }}</td>
                            <td>-</td>
                            <td>{{ $money($oldTotalSale) }}</td>
                            <td class="{{ $profitClass($normalOldProductProfitLoss) }}">
                                {{ $money($normalOldProductProfitLoss) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                {{-- ================================================= --}}
                {{-- FINAL PROFIT & LOSS --}}
                {{-- ================================================= --}}
                <h3 class="section-title">ব্যয় ও চূড়ান্ত লাভ/ক্ষতি</h3>

                <table>
                    <thead>
                        <tr>
                            <th class="text-left">বিবরণ</th>
                            <th>টাকা</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td class="text-left">
                                নতুন পণ্য হতে লাভ/ক্ষতি
                            </td>
                            {{-- <td class="{{ $profitClass($newProductProfitLoss) }}"> --}}
                            <td>
                                {{ $money($newProductProfitLoss) }}
                            </td>
                        </tr>

                        <tr>
                            <td class="text-left">
                                পুরাতন পণ্য সাধারণ বিক্রয় হতে লাভ/ক্ষতি
                            </td>
                            {{-- <td class="{{ $profitClass($normalOldProductProfitLoss) }}"> --}}
                            <td>
                                {{ $money($normalOldProductProfitLoss) }}
                            </td>
                        </tr>
                         @if ((float) $exchangePriceDifference != 0)
                        <tr>
                            <td class="text-left">
                                এক্সচেঞ্জের মূল্য পার্থক্যজনিত লাভ/ক্ষতি
                            </td>
                            {{-- <td class="{{ $profitClass($exchangePriceDifference) }}"> --}}
                            <td>
                                {{ $money($exchangePriceDifference) }}
                            </td>
                        </tr>
                        @endif

                        <tr>
                            <td class="text-left">
                                পুরাতন পণ্য পরিবর্তন হতে লাভ/ক্ষতি
                            </td>
                            {{-- <td class="{{ $profitClass($exchangeFee + $weightAdjustment) }}"> --}}
                            <td>
                                {{ $money($exchangeFee + $weightAdjustment) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-left">
                                নতুন পণ্য পরিবর্তন হতে লাভ/ক্ষতি
                            </td>
                            {{-- <td class="{{ $profitClass($replacementPriceAdjustment + $replacementFee) }}"> --}}
                            <td>{{ $money($replacementPriceAdjustment + $replacementFee) }}</td>
                        </tr>
                        <tr class="total-row">
                            <th class="text-left">
                                মোট পণ্য কার্যক্রমের লাভ/ক্ষতি
                            </th>
                            <th class="{{ $profitClass($totalIncome) }}">
                                {{ $money($totalIncome) }}
                            </th>
                        </tr>

                        <tr>
                            <td class="text-left">দৈনন্দিন খরচ</td>
                            <td>{{ $money($dailyExpense) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left">
                                Purchase Return পরিবহন খরচ
                            </td>
                            <td>{{ $money($purchaseReturnTransport) }}</td>
                        </tr>
                        

                        <tr class="total-row">
                            <th class="text-left profit-negative">মোট খরচ</th>
                            <th class="profit-negative">{{ $money($totalExpense) }}</th>
                        </tr>

                        @php
                            $profitColor = $netProfit < 0
                                ? 'text-danger'
                                : ($netProfit > 0 ? 'text-success' : 'text-warning');
                        @endphp

                        <tr class="grand-total">
                            <th class="text-left {{ $profitColor }}">
                                @if($netProfit < 0)
                                    নিট ক্ষতি
                                @elseif($netProfit > 0)
                                    নিট লাভ
                                @else
                                    নিট সমতা
                                @endif
                            </th>

                            <th class="{{ $profitColor }}">
                                {{ $money(abs($netProfit)) }}
                            </th>
                        </tr>
                    </tbody>
                </table>

                {{-- PURCHASE TRANSPORT INFORMATION --}}
                <p style="font-size:13px;color:#666;">
                    সাধারণ Purchase পরিবহন খরচ (ক্রয়মূল্যের সঙ্গে অন্তর্ভুক্ত):
                    {{ $money($transportExpense) }}
                    — এটি পুনরায় মোট খরচ থেকে বাদ দেওয়া হয়নি।
                </p>

                {{-- SIGNATURES --}}
                <div class="signatures">
                    <div>
                        <p>Prepared By</p>
                    </div>

                    <div>
                        <p>Authorized By</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
