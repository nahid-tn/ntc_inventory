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
    /*
    |--------------------------------------------------------------------------
    | Weight based old product IDs
    |--------------------------------------------------------------------------
    | Your exchange calculation uses product ID 1 and 2 as KG-based products.
    | If these IDs are different in your database, change this array.
    */
    private const WEIGHT_PRODUCT_IDS = [1, 2];

    private function isWeightProduct(?int $productId): bool
    {
        return in_array((int) $productId, self::WEIGHT_PRODUCT_IDS, true);
    }

    private function getExchangeBasis(object $row, string $type): float
    {
        $productId = $type === 'given'
            ? (int) $row->exchange_product_id
            : (int) $row->old_product_id;

        $qty = $type === 'given'
            ? (float) ($row->exchange_qty ?? 0)
            : (float) ($row->old_qty ?? 0);

        $weight = $type === 'given'
            ? (float) ($row->exchange_weight_kg ?? 0)
            : (float) ($row->old_weight_kg ?? 0);

        // Weight products: use KG as the costing/selling basis.
        if ($this->isWeightProduct($productId)) {
            return $weight > 0 ? $weight : $qty;
        }

        // Other products: use normal quantity.
        return $qty > 0 ? $qty : $weight;
    }

    private function buildReport(Request $request): array
    {
        $startDate = Carbon::parse(
            $request->input('start_date', now()->startOfMonth()->toDateString())
        )->startOfDay();

        $endDate = Carbon::parse(
            $request->input('end_date', now()->endOfMonth()->toDateString())
        )->endOfDay();

        /*
        |--------------------------------------------------------------------------
        | 1. NEW PRODUCT SALES
        |--------------------------------------------------------------------------
        */
        $saleLines = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->join('products as p', 'p.id', '=', 'sd.product_id')
            ->whereBetween('s.sale_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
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
                    $lineGross = (float) $line->line_total;
                    $invoiceSubtotal = (float) $line->invoice_subtotal;
                    $invoiceDiscount = (float) $line->invoice_discount;

                    $lineDiscount = $invoiceSubtotal > 0
                        ? $invoiceDiscount * ($lineGross / $invoiceSubtotal)
                        : 0;

                    $netLineSale = $lineGross - $lineDiscount;
                    $cacheKey = $line->product_id . '|' . $line->sale_date;

                    if (!array_key_exists($cacheKey, $newProductCostCache)) {
                        $newProductCostCache[$cacheKey] = $this->latestPurchaseUnitCost(
                            (int) $line->product_id,
                            $line->sale_date
                        );
                    }

                    $unitCost = $newProductCostCache[$cacheKey];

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
            ->whereBetween('os.sale_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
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
                $row->profit_without_discount = (float) $row->total_sale - (float) $row->total_cost;
                $row->profit_loss = $row->profit_without_discount;
                return $row;
            });

        /*
        |--------------------------------------------------------------------------
        | 3. OLD PRODUCT EXCHANGE
        |--------------------------------------------------------------------------
        */
        $exchangeRows = DB::table('old_product_exchanges')
            ->whereBetween('exchange_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->where('status', 'completed')
            ->whereNull('cancelled_at')
            ->orderBy('exchange_date')
            ->orderBy('id')
            ->get();

        $exchangeCostCache = [];

        /*
        | 3A. PRODUCTS GIVEN TO CUSTOMER
        | Quantity is zero for KG-based products in some exchange records.
        | For those products, exchange_weight_kg is the calculation basis.
        */
        $exchangeProducts = $exchangeRows
            ->groupBy('exchange_product_id')
            ->map(function ($rows) use (&$exchangeCostCache) {
                $first = $rows->first();
                $totalQty = 0;
                $totalWeight = 0;
                $totalBasis = 0;
                $totalSale = 0;
                $totalCost = 0;

                foreach ($rows as $row) {
                    $productId = (int) $row->exchange_product_id;
                    $qty = (float) ($row->exchange_qty ?? 0);
                    $weight = (float) ($row->exchange_weight_kg ?? 0);
                    $isWeight = $this->isWeightProduct($productId);
                    $basis = $isWeight ? ($weight > 0 ? $weight : $qty) : ($qty > 0 ? $qty : $weight);

                    $cacheKey = $productId . '|' . $row->exchange_date;

                    if (!array_key_exists($cacheKey, $exchangeCostCache)) {
                        $exchangeCostCache[$cacheKey] = $this->latestOldProductPurchaseCost(
                            $productId,
                            $row->exchange_date
                        );
                    }

                    $unitCost = $exchangeCostCache[$cacheKey];

                    $totalQty += $qty;
                    $totalWeight += $weight;
                    $totalBasis += $basis;
                    $totalSale += (float) ($row->exchange_total ?? 0);
                    $totalCost += $basis * $unitCost;
                }

                $isWeight = $this->isWeightProduct((int) $first->exchange_product_id);
                $displayQty = $isWeight ? $totalWeight : $totalQty;
                $displayUnit = $isWeight ? 'KG' : ($first->exchange_unit ?? 'টি');

                return (object) [
                    'product_id' => $first->exchange_product_id,
                    'product_name' => $first->exchange_product_name,
                    'total_qty' => $totalQty,
                    'total_weight_kg' => $totalWeight,
                    'display_qty' => $displayQty > 0 ? $displayQty : $totalBasis,
                    'display_unit' => $displayUnit,
                    'purchase_price' => $totalBasis > 0 ? $totalCost / $totalBasis : 0,
                    'sale_price' => $totalBasis > 0 ? $totalSale / $totalBasis : 0,
                    'total_sale' => $totalSale,
                    'total_cost' => $totalCost,
                    'profit_loss' => $totalSale - $totalCost,
                ];
            })
            ->values();

        /*
        | 3B. PRODUCTS RECEIVED FROM CUSTOMER
        | For KG-based products use old_weight_kg, not old_qty, as the basis.
        | old_total is stock acquisition value, not sales revenue.
        */
        $exchangeReceivedProducts = $exchangeRows
            ->groupBy('old_product_id')
            ->map(function ($rows) {
                $first = $rows->first();
                $totalQty = 0;
                $totalWeight = 0;
                $totalBasis = 0;
                $totalValue = 0;

                foreach ($rows as $row) {
                    $productId = (int) $row->old_product_id;
                    $qty = (float) ($row->old_qty ?? 0);
                    $weight = (float) ($row->old_weight_kg ?? 0);
                    $isWeight = $this->isWeightProduct($productId);
                    $basis = $isWeight ? ($weight > 0 ? $weight : $qty) : ($qty > 0 ? $qty : $weight);

                    $totalQty += $qty;
                    $totalWeight += $weight;
                    $totalBasis += $basis;
                    $totalValue += (float) ($row->old_total ?? 0);
                }

                $isWeight = $this->isWeightProduct((int) $first->old_product_id);
                $displayQty = $isWeight ? $totalWeight : $totalQty;
                $displayUnit = $isWeight ? 'KG' : ($first->old_unit ?? 'টি');

                return (object) [
                    'product_id' => $first->old_product_id,
                    'product_name' => $first->old_product_name,
                    'total_qty' => $totalQty,
                    'total_weight_kg' => $totalWeight,
                    'display_qty' => $displayQty > 0 ? $displayQty : $totalBasis,
                    'display_unit' => $displayUnit,
                    'total_cost' => $totalValue,
                    'purchase_price' => $totalBasis > 0 ? $totalValue / $totalBasis : 0,
                ];
            })
            ->values();

        $exchangeFee = (float) $exchangeRows->sum('exchange_fee');
        $weightAdjustment = (float) $exchangeRows->sum('weight_adjustment');
        $exchangeReceivedValue = (float) $exchangeRows->sum('old_total');
        $exchangeGivenValue = (float) $exchangeRows->sum('exchange_total');

        /*
        |--------------------------------------------------------------------------
        | 4. NEW PRODUCT REPLACEMENTS
        |--------------------------------------------------------------------------
        | Report layout follows the requested columns:
        | old sale qty/rate/value, new qty/rate/value, fee, price difference,
        | and final amount received (fee + price difference).
        |
        | The existing schema has one qty column for the replacement (new qty).
        | Old qty/value are read from the original sale_details line.
        */
        $replacementRows = DB::table('product_replacements as pr')
            ->join('sales as s', 's.id', '=', 'pr.sale_id')
            ->join('products as oldp', 'oldp.id', '=', 'pr.old_product_id')
            ->join('products as newp', 'newp.id', '=', 'pr.new_product_id')
            ->where('pr.is_active', 1)
            ->whereBetween('pr.replaceMent_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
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
                    return $lineTotal > 0 ? $lineTotal : ((float) $line->qty * (float) $line->price);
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

                // Old item quantity comes from the original sale line;
                // pr.qty is the quantity of the new replacement item.
                $newQty = (float) $replacement->qty;
                $newUnitPrice = (float) ($replacement->price ?? 0);
                $newTotalValue = (float) ($replacement->total ?? ($newQty * $newUnitPrice));
                $fee = (float) ($replacement->replaceMent_fee ?? 0);
                $priceDifference = $newTotalValue - $oldGross;
                $receivedValue = $fee + $priceDifference;

                $oldCostReturn = $oldQty * $oldUnitCost;
                $newProductCost = $newQty * $newUnitCost;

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
                    'old_cost_return' => $oldCostReturn,
                    'new_product_cost' => $newProductCost,
                    'profit_adjustment' => $receivedValue - $originalSaleValue + $oldCostReturn - $newProductCost,
                ];
            });

        $replacementCount = $replacementRows->count();
        $replacementFeeTotal = (float) $replacementRows->sum('replaceMent_fee');
        $replacementPriceDifferenceTotal = (float) $replacementRows->sum('price_difference');
        $replacementReceivedTotal = (float) $replacementRows->sum('received_value');
        $replacementSaleReversal = (float) $replacementRows->sum('old_sale_value_reversed');
        $replacementOldCostReturn = (float) $replacementRows->sum('old_cost_return');
        $replacementNewProductCost = (float) $replacementRows->sum('new_product_cost');
        $replacementProfitAdjustment = (float) $replacementRows->sum('profit_adjustment');

        /*
        |--------------------------------------------------------------------------
        | 5. DAILY EXPENSES
        |--------------------------------------------------------------------------
        */
        $expenses = (float) DB::table('expenses')
            ->whereBetween('expense_date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->sum('total');

        /*
        |--------------------------------------------------------------------------
        | 5. PURCHASE TRANSPORT
        |--------------------------------------------------------------------------
        | Informational only: already allocated into landed purchase cost.
        */
        $transport = (float) DB::table('purchases')
            ->whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->sum('shipping_amount');

        /*
        |--------------------------------------------------------------------------
        | 6. FINAL PROFIT & LOSS
        |--------------------------------------------------------------------------
        */
        $newProductSale = (float) $newProducts->sum('total_sale');
        $normalOldProductSale = (float) $oldProducts->sum('total_sale');

        $exchangeIncome = $exchangeGivenValue + $exchangeFee + $weightAdjustment;

        $totalSale = $newProductSale + $normalOldProductSale + $exchangeIncome
            + $replacementReceivedTotal - $replacementSaleReversal;

        $totalSaleWithoutDiscount =
            (float) $newProducts->sum('total_sale_without_discount')
            + (float) $oldProducts->sum('total_sale_without_discount')
            + $exchangeGivenValue
            + $exchangeFee
            + $weightAdjustment
            + $replacementReceivedTotal - $replacementSaleReversal;

        $totalDiscount = (float) $newProducts->sum('sale_discount');

        $newProductCost = (float) $newProducts->sum('total_cost');
        $normalOldProductCost = (float) $oldProducts->sum('total_cost');
        $exchangeProductCost = (float) $exchangeProducts->sum('total_cost');

        $totalCost = $newProductCost + $normalOldProductCost + $exchangeProductCost
            - $replacementOldCostReturn + $replacementNewProductCost;

        $grossProfit = $totalSale - $totalCost;
        $grossProfitWithoutDiscount = $totalSaleWithoutDiscount - $totalCost;
        $netProfit = $grossProfit - $expenses;

        $totalExchangeCount = $exchangeRows->count();

        return compact(
            'startDate',
            'endDate',
            'newProducts',
            'oldProducts',
            'exchangeProducts',
            'exchangeReceivedProducts',
            'exchangeFee',
            'weightAdjustment',
            'exchangeReceivedValue',
            'exchangeGivenValue',
            'exchangeIncome',
            'totalExchangeCount',
            'newProductSale',
            'normalOldProductSale',
            'exchangeProductCost',
            'replacementRows',
            'replacementCount',
            'replacementFeeTotal',
            'replacementPriceDifferenceTotal',
            'replacementReceivedTotal',
            'replacementSaleReversal',
            'replacementOldCostReturn',
            'replacementNewProductCost',
            'replacementProfitAdjustment',
            'expenses',
            'transport',
            'totalSale',
            'totalSaleWithoutDiscount',
            'totalDiscount',
            'totalCost',
            'grossProfit',
            'grossProfitWithoutDiscount',
            'netProfit'
        );
    }

    private function latestPurchaseUnitCost(int $productId, string $asOfDate): float
    {
        /*
        |--------------------------------------------------------------------------
        | Latest purchase of this product up to the sale date
        |--------------------------------------------------------------------------
        | Transport is allocated to each purchase line in proportion to that
        | line's purchase value. The invoice subtotal is recalculated from
        | purchase_details so allocation does not depend on purchases.subtotal.
        */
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

        // Use stored line total; if it is empty/zero, calculate qty × unit price.
        $lineTotal = (float) ($purchase->total ?? 0);

        if ($lineTotal <= 0) {
            $lineTotal = $qty * (float) ($purchase->price ?? 0);
        }

        // Recalculate this invoice's goods subtotal from all purchase detail rows.
        $invoiceSubtotal = (float) DB::table('purchase_details')
            ->where('purchase_id', $purchase->purchase_id)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN total > 0 THEN total ELSE qty * price END), 0) as calculated_subtotal'
            )
            ->value('calculated_subtotal');

        $shipping = (float) ($purchase->shipping_amount ?? 0);

        // Allocate invoice transport proportionally to this product line value.
        $shippingShare = ($invoiceSubtotal > 0 && $shipping != 0)
            ? $shipping * ($lineTotal / $invoiceSubtotal)
            : 0;

        // Landed unit cost = purchase unit cost + allocated transport per unit.
        return ($lineTotal + $shippingShare) / $qty;
    }

    private function latestOldProductPurchaseCost(int $oldProductId, string $asOfDate): float
    {
        $purchaseDetail = DB::table('old_product_purchase_details as opd')
            ->join('old_product_purchases as op', 'op.id', '=', 'opd.old_product_purchase_id')
            ->where('opd.old_product_id', $oldProductId)
            ->whereDate('op.purchase_date', '<=', $asOfDate)
            ->where('opd.qty', '>', 0)
            ->orderByDesc('op.purchase_date')
            ->orderByDesc('op.id')
            ->orderByDesc('opd.id')
            ->select('opd.qty', 'opd.total_amount')
            ->first();

        if ($purchaseDetail && (float) $purchaseDetail->qty > 0) {
            return (float) $purchaseDetail->total_amount / (float) $purchaseDetail->qty;
        }

        // For weight-based old products this fallback price must be stored per KG.
        return (float) (DB::table('old_products')->where('id', $oldProductId)->value('price') ?? 0);
    }

    public function profitLossReport(Request $request)
    {
        return view('reports.profit_loss', $this->buildReport($request));
    }

    public function profitLossPdf(Request $request)
    {
        $data = $this->buildReport($request);
        $data['company'] = DB::table('company_info')->first();

        $config = (new ConfigVariables())->getDefaults();
        $fontConfig = (new FontVariables())->getDefaults();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'fontDir' => array_merge($config['fontDir'], [public_path('fonts')]),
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
