<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sales;
use App\Models\OldProductSale;
use App\Models\SalesReceived;
use Carbon\Carbon;
use DB;
use App\Models\OldProductSaleDetail;

class SalesReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $today = Carbon::today();
        $newSales = Sales::with(['customer', 'details.product', 'productReplacements.oldProduct', 'productReplacements.newProduct'])
            ->whereDate('sale_date', $today)->get();
        $oldSales = OldProductSale::with('customer')->whereDate('sale_date', $today)->get();
        return view('report.sales_report', ['newSales' => $newSales, 'oldSales' => $oldSales, 'type' => 'daily', 'date' => $today]);
    }

    public function filter(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:daily,monthly,yearly'],
            'date' => ['nullable', 'date'],
            'month' => ['nullable', 'date_format:Y-m'],
            'year' => ['nullable', 'integer', 'digits:4'],
        ]);
        $type = $data['type'];
        $query = Sales::with(['customer', 'details.product', 'productReplacements.oldProduct', 'productReplacements.newProduct']);
        $oldQuery = OldProductSale::with('customer');
        if ($type === 'daily') {
            $date = $data['date'] ?? Carbon::today()->toDateString();
            $query->whereDate('sale_date', $date);
            $oldQuery->whereDate('sale_date', $date);
        } elseif ($type === 'monthly') {
            $month = Carbon::createFromFormat('Y-m', $data['month'] ?? Carbon::now()->format('Y-m'));
            $query->whereYear('sale_date', $month->year)->whereMonth('sale_date', $month->month);
            $oldQuery->whereYear('sale_date', $month->year)->whereMonth('sale_date', $month->month);
        } else {
            $year = $data['year'] ?? Carbon::now()->year;
            $query->whereYear('sale_date', $year);
            $oldQuery->whereYear('sale_date', $year);
        }
        $newSales = $query->orderBy('sale_date')->get();
        $oldSales = $oldQuery->orderBy('sale_date')->get();
        return view('report.sales_report', compact('newSales', 'oldSales', 'type'));
    }

    public function dashboard()
    {
        
        // ======================
        // CURRENT DATE & MONTH
        // ======================
        $today = Carbon::today();
        $month = Carbon::now()->month;
        $year  = Carbon::now()->year;

        // ======================
        // DAILY REPORT
        // ======================
        $dailySales = Sales::whereDate('sale_date', $today)->sum('total_amount')
                    + OldProductSale::whereDate('sale_date', $today)->sum('total_amount');

        $dailyDue = Sales::whereDate('sale_date', $today)->sum('due_amount')
                + OldProductSale::whereDate('sale_date', $today)->sum('due_amount');

        $dailyReceived = SalesReceived::whereDate('received_date', $today)->sum('amount');

        $monthlySalesTotal = Sales::whereMonth('sale_date', $month)
                            ->whereYear('sale_date', $year)
                            ->sum('total_amount')
                            + OldProductSale::whereMonth('sale_date', $month)
                            ->whereYear('sale_date', $year)
                            ->sum('total_amount');

        $monthlyDue = Sales::whereMonth('sale_date', $month)
                        ->whereYear('sale_date', $year)
                        ->sum('due_amount')
                        + OldProductSale::whereMonth('sale_date', $month)
                        ->whereYear('sale_date', $year)
                        ->sum('due_amount');

        $monthlyReceived = SalesReceived::whereMonth('received_date', $month)
                            ->whereYear('received_date', $year)
                            ->sum('amount');

        $monthlySalesChart = Sales::selectRaw('MONTH(sale_date) as month, SUM(total_amount) as total')
                            ->groupBy('month')
                            ->pluck('total','month');

        return view('report.dashboard', compact(
            'dailySales',
            'dailyDue',
            'dailyReceived',
            'monthlySalesTotal',
            'monthlyDue',
            'monthlyReceived',
            'monthlySalesChart'
        ));
    }

    public function productSales()
    {
        $products = DB::table('sale_details')
        ->join('products','sale_details.product_id','=','products.id')
        ->select(
        'products.product_name',
        DB::raw('SUM(sale_details.qty) as total_qty'),
        DB::raw('SUM(sale_details.total) as total_sales')
        )
        ->groupBy('products.product_name')
        ->get();

        return view('report.product_sales',compact('products'));

    }


    /* =========================
    Profit Report
    ========================= */

    public function profitReport()
    {

    $totalOldProfit = OldProductSaleDetail::sum('profit');

    $totalSales = Sales::sum('total_amount');

    return view('report.profit',compact(
    'totalOldProfit',
    'totalSales'
    ));

    }

    public function exportPdf()
    {
        $sales = Sales::with('customer')->get();
        $pdf = PDF::loadView('report.sales_pdf',compact('sales'));
        return $pdf->download('sales_report.pdf');

    }
    
}
