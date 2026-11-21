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
    private function buildReport(Request $request): array
    {
        $startDate = Carbon::parse($request->input('start_date', now()->startOfMonth()->toDateString()))->startOfDay();
        $endDate = Carbon::parse($request->input('end_date', now()->endOfMonth()->toDateString()))->endOfDay();
        $saleLines = DB::table('sale_details as sd')
            ->join('sales as s', 's.id', '=', 'sd.sale_id')
            ->join('products as p', 'p.id', '=', 'sd.product_id')
            ->whereBetween('s.sale_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('sd.id', 'sd.product_id', 'p.product_name', 'sd.qty', 'sd.price as sale_price',
                'sd.total as line_total', 's.id as sale_id', 's.sale_date', 's.subtotal as invoice_subtotal',
                's.discount_amount as invoice_discount')
            ->orderBy('s.sale_date')->orderBy('sd.id')->get();

        $costCache = [];
        $newProducts = $saleLines->groupBy('product_id')->map(function ($lines) use (&$costCache) {
            $first = $lines->first();
            $qty = 0.0; $sale = 0.0; $cost = 0.0; $saleBeforeDiscount = 0.0; $discount = 0.0;

            foreach ($lines as $line) {
                $lineQty = (float) $line->qty;
                $lineGross = (float) $line->line_total;
                $invoiceSubtotal = (float) $line->invoice_subtotal;
                $invoiceDiscount = (float) $line->invoice_discount;
                $lineDiscount = $invoiceSubtotal > 0 ? $invoiceDiscount * ($lineGross / $invoiceSubtotal) : 0;
                $netLineSale = $lineGross - $lineDiscount;

                $cacheKey = $line->product_id . '|' . $line->sale_date;
                if (!array_key_exists($cacheKey, $costCache)) {
                    $costCache[$cacheKey] = $this->weightedAverageCost((int) $line->product_id, $line->sale_date);
                }
                $unitCost = $costCache[$cacheKey];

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
        })->values();

        $oldProducts = DB::table('old_product_sale_details as osd')
            ->join('old_product_sales as os', 'os.id', '=', 'osd.sale_id')
            ->join('old_products as op', 'op.id', '=', 'osd.old_product_id')
            ->whereBetween('os.sale_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select('osd.old_product_id', 'op.product_name',
                DB::raw('SUM(osd.qty) as total_qty'),
                DB::raw('SUM(osd.qty * osd.buy_price) as total_cost'),
                DB::raw('SUM(osd.subtotal) as total_sale'),
                DB::raw('AVG(osd.buy_price) as purchase_price'),
                DB::raw('AVG(osd.price) as sale_price'))
            ->groupBy('osd.old_product_id', 'op.product_name')->get()
            ->map(function ($row) {
                $row->total_sale_without_discount = (float) $row->total_sale;
                $row->product_discount = 0;
                $row->sale_discount = 0;
                $row->profit_without_discount = (float) $row->total_sale - (float) $row->total_cost;
                $row->profit_loss = $row->profit_without_discount;
                return $row;
            });

        $expenses = (float) DB::table('expenses')
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('total');

        // Informational only: purchase freight is already capitalized into product unit cost.
        $transport = (float) DB::table('purchases')
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->sum('shipping_amount');
        $totalSale = (float) $newProducts->sum('total_sale') + (float) $oldProducts->sum('total_sale');
        $totalSaleWithoutDiscount = (float) $newProducts->sum('total_sale_without_discount') + (float) $oldProducts->sum('total_sale_without_discount');
        $totalDiscount = (float) $newProducts->sum('sale_discount');
        $totalCost = (float) $newProducts->sum('total_cost') + (float) $oldProducts->sum('total_cost');
        $grossProfit = $totalSale - $totalCost;
        $grossProfitWithoutDiscount = $totalSaleWithoutDiscount - $totalCost;
        $netProfit = $grossProfit - $expenses;

        return compact('startDate', 'endDate', 'newProducts', 'oldProducts', 'expenses', 'transport',
            'totalSale', 'totalSaleWithoutDiscount', 'totalDiscount', 'totalCost', 'grossProfit',
            'grossProfitWithoutDiscount', 'netProfit');
    }

    private function weightedAverageCost(int $productId, string $asOfDate): float
    {
        $purchaseRows = DB::table('purchase_details as pd')
            ->join('purchases as pu', 'pu.id', '=', 'pd.purchase_id')
            ->where('pd.product_id', $productId)
            ->whereDate('pu.date', '<=', $asOfDate)
            ->select('pd.qty', 'pd.price', 'pd.total', 'pu.subtotal', 'pu.shipping_amount', 'pu.Invoice_no')
            ->get();
        $totalQty = 0.0;
        $totalLandedCost = 0.0;
        $invoiceInfo = [];
        foreach ($purchaseRows as $row) {
            $qty = (float) $row->qty;
            $lineValue = (float) $row->total;
            $invoiceSubtotal = (float) $row->subtotal;
            $freightShare = $invoiceSubtotal > 0
                ? (float) $row->shipping_amount * ($lineValue / $invoiceSubtotal)
                : 0;
            $totalQty += $qty;
            $totalLandedCost += $lineValue + $freightShare;
            $invoiceInfo[$row->Invoice_no] = [
                'subtotal' => $invoiceSubtotal,
                'shipping' => (float) $row->shipping_amount,
            ];
        }

        if (!empty($invoiceInfo)) {
            $returns = DB::table('purchase_return_items as pri')
                ->join('purchase_returns as pr', 'pr.id', '=', 'pri.purchase_return_id')
                ->where('pri.product_id', $productId)
                ->whereDate('pr.return_date', '<=', $asOfDate)
                ->select('pri.qty', 'pri.price', 'pri.total', 'pr.invoice_no')
                ->get();

            foreach ($returns as $return) {
                $invoice = $invoiceInfo[$return->invoice_no] ?? null;
                if (!$invoice) {
                    // Legacy return cannot be linked to an original purchase invoice; reverse goods value only.
                    $returnQty = (float) $return->qty;
                    $returnCost = (float) $return->total;
                } else {
                    $returnQty = (float) $return->qty;
                    $returnValue = (float) $return->total;
                    $freightReverse = $invoice['subtotal'] > 0
                        ? $invoice['shipping'] * ($returnValue / $invoice['subtotal'])
                        : 0;
                    $returnCost = $returnValue + $freightReverse;
                }
                $totalQty -= $returnQty;
                $totalLandedCost -= $returnCost;
            }
        }

        if ($totalQty > 0) {
            return max(0, $totalLandedCost / $totalQty);
        }
        return (float) (DB::table('products')->where('id', $productId)->value('purchase_price') ?? 0);
    }

    public function profitLossReport(Request $request)
    {
        $data = $this->buildReport($request);
        return view('reports.profit_loss', $data);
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
                'solaimanlipi' => ['R' => 'SolaimanLipi.ttf', 'B' => 'SolaimanLipi.ttf', 'useOTL' => 0xFF, 'useKashida' => 75],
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
