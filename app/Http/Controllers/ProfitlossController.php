<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class ProfitlossController extends Controller
{
    private const WEIGHT_PRODUCT_IDS = [1, 2];

    private function isWeightProduct(?int $productId): bool
    {
        return in_array((int) $productId, self::WEIGHT_PRODUCT_IDS, true);
    }

    private function getExchangeBasis(object $row, string $type): float
    {
        $productId = $type === 'given'
            ? (int) ($row->exchange_product_id ?? 0)
            : (int) ($row->old_product_id ?? 0);

        $qty = $type === 'given'
            ? (float) ($row->exchange_qty ?? 0)
            : (float) ($row->old_qty ?? 0);

        $weight = $type === 'given'
            ? (float) ($row->exchange_weight_kg ?? 0)
            : (float) ($row->old_weight_kg ?? 0);

        if ($this->isWeightProduct($productId)) {
            return $weight > 0 ? $weight : $qty;
        }

        return $qty > 0 ? $qty : $weight;
    }

    private function getReportDateRange(Request $request): array
    {
        $startDate = Carbon::parse(
            $request->input('start_date', now()->startOfMonth()->toDateString())
        )->startOfDay();

        $endDate = Carbon::parse(
            $request->input('end_date', now()->endOfMonth()->toDateString())
        )->endOfDay();

        if ($startDate->gt($endDate)) {
            abort(422, 'শুরুর তারিখ শেষ তারিখের পরে হতে পারবে না।');
        }

        return [$startDate, $endDate];
    }

    /*
    |--------------------------------------------------------------------------
    | BUILD REPORT
    |--------------------------------------------------------------------------
    */
    private function buildReport(Request $request): array
    {
        [$startDate, $endDate] = $this->getReportDateRange($request);

        $fromDate = $startDate->toDateString();
        $toDate = $endDate->toDateString();

        /*
        |--------------------------------------------------------------------------
        | 1. NEW PRODUCT SALES
        |--------------------------------------------------------------------------
        */
        $saleLines = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->join('products as p', 'p.id', '=', 'sd.product_id')
            ->whereBetween('s.sale_date', [$fromDate, $toDate])
            ->select(
                'sd.id',
                'sd.product_id',
                'p.product_name',
                'sd.qty',
                'sd.price as sale_price',
                'sd.total as line_total',
                's.id as sale_id',
                's.sale_date',
                's.subtotal as invoice_subtotal',
                's.discount_amount as invoice_discount'
            )
            ->orderBy('s.sale_date')
            ->orderBy('sd.id')
            ->get();

        $newProductCostCache = [];

        $newProducts = $saleLines
            ->groupBy('product_id')
            ->map(function ($lines) use (&$newProductCostCache) {
                $first = $lines->first();

                $qty = 0;
                $sale = 0;
                $cost = 0;
                $saleBeforeDiscount = 0;
                $discount = 0;

                foreach ($lines as $line) {
                    $lineQty = (float) $line->qty;

                    $lineGross = (float) (
                        $line->line_total > 0
                            ? $line->line_total
                            : ($lineQty * (float) $line->sale_price)
                    );

                    $invoiceSubtotal = (float) $line->invoice_subtotal;
                    $invoiceDiscount = (float) $line->invoice_discount;

                    $lineDiscount = $invoiceSubtotal > 0
                        ? $invoiceDiscount * ($lineGross / $invoiceSubtotal)
                        : 0;

                    $netLineSale = $lineGross - $lineDiscount;

                    $cacheKey = $line->product_id . '|' . $line->sale_date;

                    if (!array_key_exists($cacheKey, $newProductCostCache)) {
                        $newProductCostCache[$cacheKey] =
                            $this->latestPurchaseUnitCost(
                                (int) $line->product_id,
                                $line->sale_date
                            );
                    }

                    $unitCost = (float) $newProductCostCache[$cacheKey];

                    $qty += $lineQty;
                    $saleBeforeDiscount += $lineGross;
                    $discount += $lineDiscount;
                    $sale += $netLineSale;
                    $cost += $lineQty * $unitCost;
                }

                return (object) [
                    'product_id' => $first->product_id,
                    'product_name' => $first->product_name,
                    'total_qty' => $qty,
                    'purchase_price' => $qty > 0 ? $cost / $qty : 0,
                    'sale_price' => $qty > 0 ? $sale / $qty : 0,
                    'total_cost' => $cost,
                    'total_sale_without_discount' => $saleBeforeDiscount,
                    'product_discount' => 0,
                    'sale_discount' => $discount,
                    'total_sale' => $sale,
                    'profit_without_discount' => $saleBeforeDiscount - $cost,
                    'profit_loss' => $sale - $cost,
                ];
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | 2. NORMAL OLD PRODUCT SALES
        |--------------------------------------------------------------------------
        */
        $oldProducts = DB::table('old_product_sale_details as osd')
            ->join('old_product_sales as os', 'os.id', '=', 'osd.sale_id')
            ->join('old_products as op', 'op.id', '=', 'osd.old_product_id')
            ->whereBetween('os.sale_date', [$fromDate, $toDate])
            ->select(
                'osd.old_product_id',
                'op.product_name',
                DB::raw('SUM(osd.qty) as total_qty'),
                DB::raw('SUM(osd.qty * osd.buy_price) as total_cost'),
                DB::raw('SUM(osd.subtotal) as total_sale'),
                DB::raw('AVG(osd.buy_price) as purchase_price'),
                DB::raw('AVG(osd.price) as sale_price')
            )
            ->groupBy('osd.old_product_id', 'op.product_name')
            ->get()
            ->map(function ($row) {
                $row->total_sale_without_discount = (float) $row->total_sale;
                $row->product_discount = 0;
                $row->sale_discount = 0;

                $row->profit_without_discount =
                    (float) $row->total_sale - (float) $row->total_cost;

                $row->profit_loss = $row->profit_without_discount;

                return $row;
            });

        /*
        |--------------------------------------------------------------------------
        | 3. OLD PRODUCT EXCHANGE
        |--------------------------------------------------------------------------
        */
        $exchangeRows = DB::table('old_product_exchanges')
            ->whereBetween('exchange_date', [$fromDate, $toDate])
            ->where('status', 'completed')
            ->whereNull('cancelled_at')
            ->orderBy('exchange_date')
            ->orderBy('id')
            ->get();

        $exchangeCostCache = [];

        $exchangeGivenBasis = 0;
        $exchangeGivenCost = 0;
        $exchangeGivenValue = 0;
        $exchangeReceivedBasis = 0;
        $exchangeReceivedValue = 0;

        foreach ($exchangeRows as $row) {
            $givenProductId = (int) ($row->exchange_product_id ?? 0);
            $givenBasis = $this->getExchangeBasis($row, 'given');

            $cacheKey = $givenProductId . '|' . $row->exchange_date;

            if (!array_key_exists($cacheKey, $exchangeCostCache)) {
                $exchangeCostCache[$cacheKey] =
                    $this->latestOldProductPurchaseCost(
                        $givenProductId,
                        $row->exchange_date
                    );
            }

            $unitCost = (float) $exchangeCostCache[$cacheKey];

            $exchangeGivenBasis += $givenBasis;
            $exchangeGivenCost += $givenBasis * $unitCost;
            $exchangeGivenValue += (float) ($row->exchange_total ?? 0);

            $exchangeReceivedBasis += $this->getExchangeBasis($row, 'received');
            $exchangeReceivedValue += (float) ($row->old_total ?? 0);
        }

        $exchangeFee = (float) $exchangeRows->sum('exchange_fee');
        $weightAdjustment = (float) $exchangeRows->sum('weight_adjustment');

        $exchangeAveragePurchasePrice = $exchangeGivenBasis > 0
            ? $exchangeGivenCost / $exchangeGivenBasis
            : 0;

        $exchangeAverageSalePrice = $exchangeGivenBasis > 0
            ? $exchangeGivenValue / $exchangeGivenBasis
            : 0;

        $exchangePriceDifference = $exchangeGivenValue - $exchangeGivenCost;

        $exchangeProfit =
            $exchangePriceDifference
            + $exchangeFee
            + $weightAdjustment;

        $exchangeReceivedAveragePurchasePrice = $exchangeReceivedBasis > 0
            ? $exchangeReceivedValue / $exchangeReceivedBasis
            : 0;

        $totalExchangeCount = $exchangeRows->count();

        /*
        |--------------------------------------------------------------------------
        | 4. PRODUCT REPLACEMENTS
        |--------------------------------------------------------------------------
        */
        $replacementRows = DB::table('product_replacements as pr')
            ->join('sales as s', 's.id', '=', 'pr.sale_id')
            ->join('products as oldp', 'oldp.id', '=', 'pr.old_product_id')
            ->join('products as newp', 'newp.id', '=', 'pr.new_product_id')
            ->where('pr.is_active', 1)
            ->whereBetween('pr.replaceMent_date', [$fromDate, $toDate])
            ->select(
                'pr.*',
                's.sale_date',
                'oldp.product_name as old_product_name',
                'newp.product_name as new_product_name'
            )
            ->orderBy('pr.replaceMent_date')
            ->orderBy('pr.id')
            ->get()
            ->map(function ($replacement) {
                $saleDetails = DB::table('sale_details')
                    ->where('sale_id', $replacement->sale_id)
                    ->where('product_id', $replacement->old_product_id)
                    ->get();

                $oldQty = (float) $saleDetails->sum('qty');

                $oldGross = (float) $saleDetails->sum(function ($line) {
                    $lineTotal = (float) ($line->total ?? 0);

                    return $lineTotal > 0
                        ? $lineTotal
                        : ((float) $line->qty * (float) $line->price);
                });

                $oldUnitPrice = $oldQty > 0 ? $oldGross / $oldQty : 0;

                $saleHeader = DB::table('sales')
                    ->where('id', $replacement->sale_id)
                    ->select('subtotal', 'discount_amount')
                    ->first();

                $invoiceSubtotal = (float) ($saleHeader->subtotal ?? 0);
                $invoiceDiscount = (float) ($saleHeader->discount_amount ?? 0);

                $lineDiscount = $invoiceSubtotal > 0
                    ? $invoiceDiscount * ($oldGross / $invoiceSubtotal)
                    : 0;

                $originalSaleValue = max(0, $oldGross - $lineDiscount);

                $oldUnitCost = $this->latestPurchaseUnitCost(
                    (int) $replacement->old_product_id,
                    $replacement->sale_date
                );

                $newUnitCost = $this->latestPurchaseUnitCost(
                    (int) $replacement->new_product_id,
                    $replacement->replaceMent_date
                );

                $newQty = (float) ($replacement->qty ?? 0);
                $newUnitPrice = (float) ($replacement->price ?? 0);

                $newTotalValue = (float) (
                    $replacement->total ?? ($newQty * $newUnitPrice)
                );

                $fee = (float) ($replacement->replaceMent_fee ?? 0);

                $priceDifference = $newTotalValue - $oldGross;
                $receivedValue = $priceDifference + $fee;

                $oldCostReturn = $oldQty * $oldUnitCost;
                $newProductCost = $newQty * $newUnitCost;

                $replacementPriceAdjustment =
                    $newTotalValue
                    - $originalSaleValue
                    + $oldCostReturn
                    - $newProductCost;

                $profitAdjustment = $replacementPriceAdjustment + $fee;

                return (object) [
                    'id' => $replacement->id,
                    'replaceMent_date' => $replacement->replaceMent_date,
                    'sale_id' => $replacement->sale_id,
                    'old_product_name' => $replacement->old_product_name,
                    'old_qty' => $oldQty,
                    'old_unit_price' => $oldUnitPrice,
                    'old_total_value' => $oldGross,
                    'new_product_name' => $replacement->new_product_name,
                    'new_qty' => $newQty,
                    'new_unit_price' => $newUnitPrice,
                    'new_total_value' => $newTotalValue,
                    'unit' => $replacement->unit,
                    'replaceMent_fee' => $fee,
                    'price_difference' => $priceDifference,
                    'received_value' => $receivedValue,
                    'old_sale_value_reversed' => $originalSaleValue,
                    'replacement_price_adjustment' => $replacementPriceAdjustment,
                    'replacement_revenue_adjustment' =>
                        $newTotalValue + $fee - $originalSaleValue,
                    'old_cost_return' => $oldCostReturn,
                    'new_product_cost' => $newProductCost,
                    'profit_adjustment' => $profitAdjustment,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | 5. REPLACEMENT TOTALS
        |--------------------------------------------------------------------------
        */
        $replacementCount = $replacementRows->count();

        $replacementOldTotal = (float) $replacementRows->sum('old_total_value');
        $replacementNewTotal = (float) $replacementRows->sum('new_total_value');
        $replacementFeeTotal = (float) $replacementRows->sum('replaceMent_fee');

        $replacementPriceDifferenceTotal =
            (float) $replacementRows->sum('price_difference');

        $replacementReceivedTotal =
            (float) $replacementRows->sum('received_value');

        $replacementSaleReversal =
            (float) $replacementRows->sum('old_sale_value_reversed');

        $replacementRevenueAdjustment =
            (float) $replacementRows->sum('replacement_revenue_adjustment');

        $replacementPriceAdjustment =
            (float) $replacementRows->sum('replacement_price_adjustment');

        $replacementOldCostReturn =
            (float) $replacementRows->sum('old_cost_return');

        $replacementNewProductCost =
            (float) $replacementRows->sum('new_product_cost');

        $replacementProfitAdjustment =
            $replacementPriceAdjustment + $replacementFeeTotal;

        /*
        |--------------------------------------------------------------------------
        | 6. PURCHASE RETURNS
        |--------------------------------------------------------------------------
        | Return-এর পণ্যমূল্য আলাদা তথ্য।
        | transport_cost সরাসরি expense হিসেবে গণ্য হবে।
        */
        $purchaseReturns = DB::table('purchase_returns')
            ->whereBetween('return_date', [$fromDate, $toDate])
            ->orderBy('return_date')
            ->orderBy('id')
            ->get();

        $purchaseReturnCount = $purchaseReturns->count();

        // Header total_amount-কে return amount হিসেবে দেখানো হচ্ছে।
        // এটি সরাসরি profit থেকে বাদ দেওয়া হচ্ছে না।
        $purchaseReturnTotal = (float) $purchaseReturns->sum('total_amount');

        // এই পরিবহন খরচ দৈনন্দিন খরচের সঙ্গে যোগ হবে।
        $purchaseReturnTransport = (float) $purchaseReturns->sum('transport_cost');

        /*
        |--------------------------------------------------------------------------
        | 7. DAILY EXPENSES
        |--------------------------------------------------------------------------
        */
        $expenses = (float) DB::table('expenses')
            ->whereBetween('expense_date', [$fromDate, $toDate])
            ->sum('total');

        $dailyExpense = $expenses;

        /*
        |--------------------------------------------------------------------------
        | 8. PURCHASE TRANSPORT (INFORMATION ONLY)
        |--------------------------------------------------------------------------
        | latestPurchaseUnitCost()-এ shipping share যোগ হয়েছে।
        | তাই পুনরায় expense হিসেবে বাদ হবে না।
        */
        $transport = (float) DB::table('purchases')
            ->whereBetween('date', [$fromDate, $toDate])
            ->sum('shipping_amount');

        $transportExpense = $transport;

        /*
        |--------------------------------------------------------------------------
        | 9. PROFIT & LOSS
        |--------------------------------------------------------------------------
        */
        $newProductSale = (float) $newProducts->sum('total_sale');
        $normalOldProductSale = (float) $oldProducts->sum('total_sale');

        $newProductCost = (float) $newProducts->sum('total_cost');
        $normalOldProductCost = (float) $oldProducts->sum('total_cost');

        $newProductProfitLoss = $newProductSale - $newProductCost;

        $normalOldProductProfitLoss =
            $normalOldProductSale - $normalOldProductCost;

        $exchangeProfit =
            $exchangePriceDifference
            + $exchangeFee
            + $weightAdjustment;

        $replacementProfitAdjustment =
            $replacementPriceAdjustment + $replacementFeeTotal;

        $totalProductProfitLoss =
            $newProductProfitLoss
            + $normalOldProductProfitLoss
            + $exchangeProfit
            + $replacementProfitAdjustment;

        $totalIncome = $totalProductProfitLoss;

        // Purchase Return transport cost-সহ মোট খরচ।
        $totalExpense = $dailyExpense + $purchaseReturnTransport;

        $grossProfit = $totalProductProfitLoss;
        $netProfit = $grossProfit - $totalExpense;

        // পুরাতন Blade compatibility
        $exchangeIncome = 0.00;
        $replacementIncome = 0.00;

        $totalSale =
            $newProductSale
            + $normalOldProductSale
            + $exchangeGivenValue
            + $exchangeFee
            + $weightAdjustment
            + $replacementRevenueAdjustment;

        $totalSaleWithoutDiscount =
            (float) $newProducts->sum('total_sale_without_discount')
            + (float) $oldProducts->sum('total_sale_without_discount')
            + $exchangeGivenValue
            + $exchangeFee
            + $weightAdjustment
            + $replacementRevenueAdjustment;

        $totalDiscount = (float) $newProducts->sum('sale_discount');

        $totalCost =
            $newProductCost
            + $normalOldProductCost
            + $exchangeGivenCost
            - $replacementOldCostReturn
            + $replacementNewProductCost;

        $grossProfitWithoutDiscount =
            $totalSaleWithoutDiscount - $totalCost;

        /*
        |--------------------------------------------------------------------------
        | 10. RETURN DATA
        |--------------------------------------------------------------------------
        */
        return compact(
            'startDate',
            'endDate',

            'newProducts',
            'oldProducts',

            'exchangeRows',
            'exchangeGivenBasis',
            'exchangeGivenCost',
            'exchangeGivenValue',
            'exchangeAveragePurchasePrice',
            'exchangeAverageSalePrice',
            'exchangeReceivedBasis',
            'exchangeReceivedValue',
            'exchangeReceivedAveragePurchasePrice',
            'exchangeFee',
            'exchangePriceDifference',
            'exchangeProfit',
            'totalExchangeCount',
            'weightAdjustment',

            'newProductSale',
            'normalOldProductSale',
            'newProductCost',
            'normalOldProductCost',
            'newProductProfitLoss',
            'normalOldProductProfitLoss',

            'replacementRows',
            'replacementCount',
            'replacementOldTotal',
            'replacementNewTotal',
            'replacementFeeTotal',
            'replacementPriceDifferenceTotal',
            'replacementReceivedTotal',
            'replacementSaleReversal',
            'replacementRevenueAdjustment',
            'replacementPriceAdjustment',
            'replacementOldCostReturn',
            'replacementNewProductCost',
            'replacementProfitAdjustment',
            'replacementIncome',

            'purchaseReturns',
            'purchaseReturnCount',
            'purchaseReturnTotal',
            'purchaseReturnTransport',

            'totalProductProfitLoss',
            'expenses',
            'dailyExpense',
            'transport',
            'transportExpense',
            'totalExpense',
            'totalIncome',

            'totalSale',
            'totalSaleWithoutDiscount',
            'totalDiscount',
            'totalCost',
            'grossProfit',
            'grossProfitWithoutDiscount',
            'netProfit',
            'exchangeIncome'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LATEST NEW PRODUCT PURCHASE COST
    |--------------------------------------------------------------------------
    */
    private function latestPurchaseUnitCost(
        int $productId,
        string $asOfDate
    ): float {
        $purchase = DB::table('purchase_details as pd')
            ->join('purchases as p', 'p.id', '=', 'pd.purchase_id')
            ->where('pd.product_id', $productId)
            ->whereDate('p.date', '<=', $asOfDate)
            ->where('pd.qty', '>', 0)
            ->orderByDesc('p.date')
            ->orderByDesc('p.id')
            ->orderByDesc('pd.id')
            ->select(
                'pd.id',
                'pd.purchase_id',
                'pd.qty',
                'pd.price',
                'pd.total',
                'p.shipping_amount'
            )
            ->first();

        if (!$purchase) {
            return (float) (
                DB::table('products')
                    ->where('id', $productId)
                    ->value('purchase_price') ?? 0
            );
        }

        $qty = (float) $purchase->qty;

        if ($qty <= 0) {
            return 0;
        }

        $lineTotal = (float) ($purchase->total ?? 0);

        if ($lineTotal <= 0) {
            $lineTotal = $qty * (float) ($purchase->price ?? 0);
        }

        $invoiceSubtotal = (float) DB::table('purchase_details')
            ->where('purchase_id', $purchase->purchase_id)
            ->selectRaw(
                'COALESCE(
                    SUM(
                        CASE
                            WHEN total > 0 THEN total
                            ELSE qty * price
                        END
                    ), 0
                ) as calculated_subtotal'
            )
            ->value('calculated_subtotal');

        $shipping = (float) ($purchase->shipping_amount ?? 0);

        $shippingShare = ($invoiceSubtotal > 0 && $shipping != 0)
            ? $shipping * ($lineTotal / $invoiceSubtotal)
            : 0;

        return ($lineTotal + $shippingShare) / $qty;
    }

    /*
    |--------------------------------------------------------------------------
    | LATEST OLD PRODUCT PURCHASE COST
    |--------------------------------------------------------------------------
    */
    private function latestOldProductPurchaseCost(
        int $oldProductId,
        string $asOfDate
    ): float {
        $purchaseDetail = DB::table('old_product_purchase_details as opd')
            ->join(
                'old_product_purchases as op',
                'op.id',
                '=',
                'opd.old_product_purchase_id'
            )
            ->where('opd.old_product_id', $oldProductId)
            ->whereDate('op.purchase_date', '<=', $asOfDate)
            ->where('opd.qty', '>', 0)
            ->orderByDesc('op.purchase_date')
            ->orderByDesc('op.id')
            ->orderByDesc('opd.id')
            ->select('opd.qty', 'opd.total_amount')
            ->first();

        if ($purchaseDetail && (float) $purchaseDetail->qty > 0) {
            return (float) $purchaseDetail->total_amount
                / (float) $purchaseDetail->qty;
        }

        return (float) (
            DB::table('old_products')
                ->where('id', $oldProductId)
                ->value('price') ?? 0
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROFIT & LOSS REPORT
    |--------------------------------------------------------------------------
    */
    public function profitLossReport(Request $request)
    {
        return view(
            'reports.profit_loss',
            $this->buildReport($request)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROFIT & LOSS PDF
    |--------------------------------------------------------------------------
    */
    public function profitLossPdf(Request $request)
    {
        $data = $this->buildReport($request);

        $data['company'] = DB::table('company_info')->first();

        $config = (new ConfigVariables())->getDefaults();
        $fontConfig = (new FontVariables())->getDefaults();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',

            'fontDir' => array_merge(
                $config['fontDir'],
                [public_path('fonts')]
            ),

            'fontdata' => $fontConfig['fontdata'] + [
                'solaimanlipi' => [
                    'R' => 'SolaimanLipi.ttf',
                    'B' => 'SolaimanLipi.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],

            'default_font' => 'solaimanlipi',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => storage_path('temp'),
            'margin_top' => 10,
            'margin_bottom' => 10,
        ]);

        $html = view('reports.profit_loss_pdf', $data)->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('profit-loss-report.pdf', 'I');
    }
}
