<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sales;
use App\Models\SaleDetail;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use App\Models\OldProduct;
use App\Models\OldProductPurchase;
use App\Models\OldProductPurchaseDetail;
use App\Models\SalesReceived;
use Carbon\Carbon;
use App\Models\Unit;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use App\Models\Category;
use App\Models\CompanyInfo;
use Illuminate\Support\Facades\File;
use App\Models\OldProductExchange;
use App\Models\PaymentAllocation;


class SalesController extends Controller
{
    
public function index(Request $request)
{
    // ==========================================
    // 1. SALES QUERY
    // ==========================================
    $query = Sales::with([
        'customer',
        'details.product',
        'oldProductPurchases.details.oldProduct',
        'receivedPayments'
    ]);

    // ==========================================
    // 2. INVOICE SEARCH
    // ==========================================
    if ($request->filled('invoice')) {
        $query->where(
            'invoice_no',
            'like',
            '%' . $request->invoice . '%'
        );
    }

    // ==========================================
    // 3. CUSTOMER SEARCH
    // ==========================================
    if ($request->filled('customer')) {

        $query->whereHas('customer', function ($q) use ($request) {

            $q->where('customer_name', 'like', '%' . $request->customer . '%')
                ->orWhere('mobile', 'like', '%' . $request->customer . '%');
        });
    }

    if ($request->filled('customer_id')) {
        $query->where('customer_id', $request->customer_id);
    }

    // ==========================================
    // 4. DATE FILTER
    // ==========================================
    if ($request->filled('from_date') && $request->filled('to_date')) {

        $query->whereBetween('sale_date', [
            $request->from_date,
            $request->to_date
        ]);

    } elseif ($request->filled('from_date')) {

        $query->whereDate('sale_date', '>=', $request->from_date);

    } elseif ($request->filled('to_date')) {

        $query->whereDate('sale_date', '<=', $request->to_date);
    }

    // ==========================================
    // 5. PRODUCT FILTER
    // ==========================================
    if ($request->filled('product_id')) {

        $query->where(function ($q) use ($request) {

            $q->whereHas('details.product', function ($subQ) use ($request) {

                $subQ->where('id', $request->product_id);

            })->orWhereHas('oldProductPurchases.details.oldProduct', function ($subQ) use ($request) {

                $subQ->where('id', $request->product_id);
            });
        });
    }

    // ==========================================
    // 6. SALES PAGINATION
    // ==========================================
    $sales = $query
        ->orderBy('sale_date', 'desc')
        ->orderBy('id', 'desc')
        ->paginate(15)
        ->withQueryString();

    // ==========================================
    // 7. CUSTOMER IDS
    // ==========================================
    $customerIds = $sales->pluck('customer_id')
        ->filter()
        ->unique()
        ->values();

    $customerDueTotals = [];

    // ==========================================
    // 8. CUSTOMER TOTAL DUE
    // ==========================================
    if ($customerIds->isNotEmpty()) {

        // --------------------------------------
        // A. CUSTOMER ALL SALES
        // --------------------------------------
        $allSalesForCustomers = Sales::with('receivedPayments')
            ->whereIn('customer_id', $customerIds)
            ->get();

        // --------------------------------------
        // B. CUSTOMER INVOICE-WISE DUE
        // --------------------------------------
        foreach ($allSalesForCustomers as $sale) {

            $paidFromSale = (float) ($sale->paid_amount ?? 0);

            // Invoice-এর বিপরীতে জমা
            $paidFromReceived = (float) $sale->receivedPayments
                ->sum('amount');

            $totalPaid = $paidFromSale + $paidFromReceived;

            $due = (float) $sale->total_amount - $totalPaid;

            if (!isset($customerDueTotals[$sale->customer_id])) {
                $customerDueTotals[$sale->customer_id] = 0;
            }

            $customerDueTotals[$sale->customer_id] += $due;
        }

        // --------------------------------------
        // C. CUSTOMER ADVANCE PAYMENTS
        // --------------------------------------
        // শুধু Invoice ছাড়া জমা
        // অর্থাৎ sale_id IS NULL
        $customerAdvances = SalesReceived::whereIn(
                'customer_id',
                $customerIds
            )
            ->whereNull('sale_id')
            ->selectRaw('customer_id, SUM(amount) as total_advance')
            ->groupBy('customer_id')
            ->pluck('total_advance', 'customer_id');

        // --------------------------------------
        // D. SUBTRACT ADVANCE FROM CUSTOMER DUE
        // --------------------------------------
        foreach ($customerIds as $id) {

            $advanceAmount = (float) ($customerAdvances[$id] ?? 0);

            if (!isset($customerDueTotals[$id])) {
                $customerDueTotals[$id] = 0;
            }

            $customerDueTotals[$id] -= $advanceAmount;

            $customerDueTotals[$id] = round(
                $customerDueTotals[$id],
                2
            );
        }
    }

    // ==========================================
    // 9. OVERALL TOTAL DUE
    // ==========================================

    // Total Sales
    $overallSales = (float) Sales::sum('total_amount');

    // Initial Payment
    $overallInitialPaid = (float) Sales::sum('paid_amount');

    // Invoice-wise Received Payment
    $overallReceived = (float) SalesReceived::whereNotNull('sale_id')
        ->sum('amount');

    // Invoice-less Advance Payment
    $overallAdvance = (float) SalesReceived::whereNull('sale_id')
        ->sum('amount');

    // Total Received
    $overallTotalReceived = $overallInitialPaid
        + $overallReceived
        + $overallAdvance;

    // Final Overall Due
    $totalDue = round(
        $overallSales - $overallTotalReceived,
        2
    );

    // ==========================================
    // 10. DASHBOARD STATISTICS
    // ==========================================
    $totalCustomers = Customer::count();

    $totalSalesCount = Sales::count();

    // Today's Sales
    $todaySales = Sales::whereDate(
        'sale_date',
        Carbon::today()
    )->get();

    $todaySalesCount = $todaySales->count();

    $todaySalesAmount = $todaySales->sum('total_amount');

    // Today's Sale Items
    $todaySaleItems = \DB::table('sale_details')
        ->whereDate('created_at', Carbon::today())
        ->sum('qty');

    // Monthly Sales
    $monthlySales = Sales::whereMonth(
            'sale_date',
            Carbon::now()->month
        )
        ->whereYear(
            'sale_date',
            Carbon::now()->year
        )
        ->get();

    $monthlySalesCount = $monthlySales->count();

    $monthlySalesAmount = $monthlySales->sum('total_amount');

    // ==========================================
    // 11. FILTERED SALES COUNT
    // ==========================================
    $filteredSalesCount = (clone $query)->count();

    // ==========================================
    // 12. RETURN VIEW
    // ==========================================
    return view('sale.index', compact(
        'sales',
        'customerDueTotals',
        'totalDue',
        'totalCustomers',
        'totalSalesCount',
        'todaySaleItems',
        'todaySalesCount',
        'todaySalesAmount',
        'monthlySalesCount',
        'monthlySalesAmount',
        'filteredSalesCount'
    ));
}



    public function createForm()
    {
    $products = Product::with('lastPurchaseDetail')->get();
    $customers    = Customer::all();
    $units        = Unit::all();
    $categorys    = Category::all();
    $old_products = OldProduct::all();
    return view('sale.create', compact(
        'products',
        'customers',
        'units',
        'categorys',
        'old_products'
    ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_no'     => 'nullable|string|unique:sales,invoice_no',
            'sale_date'      => 'required|date',
            'customer_id'    => 'required|exists:customers,id',
            'products'       => 'required|array|min:1',
            'products.*.product_name' => 'required|string',
            'products.*.qty'          => 'required|numeric|min:0',
            'products.*.unit'         => 'required|string',
            'products.*.price'        => 'required|numeric|min:0',

            'note'            => 'nullable|string',
            'status'          => 'nullable|in:pending,completed,cancelled',
            'body_date'       => 'nullable|date',
            'warranty_period' => 'nullable|string|max:255',
            'payment_method'  => 'nullable|string',
            'received_type'   => 'nullable|string',
            ]);

        DB::transaction(function () use ($request) {
            $invoiceNo = $request->invoice_no;
            if (empty($invoiceNo)) {
                $lastInvoice = Sales::latest()->first();
                $invoiceNo = $lastInvoice
                    ? 'INV-' . str_pad($lastInvoice->id + 1, 6, '0', STR_PAD_LEFT)
                    : 'INV-000001';
            }

            $products = $request->products ?? [];
            $subtotal = 0;
            foreach ($products as $p) {
                if (empty($p['product_name'])) continue;
                $subtotal += ($p['qty'] * $p['price']);
            }

            $oldProducts = $request->old_products ?? [];
            $oldTotal = 0;
            foreach ($oldProducts as $op) {
                if (empty($op['product_name'])) continue;
                $oldTotal += ($op['qty'] * $op['price']);
            }

            $taxPercent = $request->tax_percentage ?? 0;
            $taxAmount  = ($subtotal * $taxPercent) / 100;
            $shipping   = $request->shipping_amount ?? 0;
            $discount   = $request->discount_amount ?? 0;
            $grandTotal = $subtotal + $taxAmount + $shipping - $oldTotal - $discount;
            $grandTotal = max($grandTotal, 0);
            $sale = Sales::create([
                'invoice_no'      => $invoiceNo,
                'sale_date'       => $request->sale_date,
                'customer_id'     => $request->customer_id,
                'subtotal'        => $subtotal,
                'tax_percentage'  => $taxPercent,
                'tax_amount'      => $taxAmount,
                'shipping_amount' => $shipping,
                'discount_amount' => $discount,
                'total_amount'    => $grandTotal,
                'received_type'   => $request->received_type ?? 'Sales Received',
                'payment_method'  => $request->payment_method,
                'due_amount'      => $grandTotal,
                'note'            => $request->note,
                'status'          => $request->status ?? 'pending',
                'body_date'       => $request->body_date ?: null,
                'warranty_period' => $request->warranty_period ?: null,
            ]);

            foreach ($products as $p) {
                if (empty($p['product_name'])) continue;
                $productId = $p['product_id'] ?? null;
                $isOthers  = !empty($p['is_others']) && $p['is_others'] == 1;
                if ($isOthers || empty($productId)) {
                    $lastProduct = Product::latest('id')->first();
                    $nextId      = $lastProduct ? $lastProduct->id + 1 : 1;
                    $productCode = 'PRD-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
                    while (Product::where('product_code', $productCode)->exists()) {
                        $nextId++;
                        $productCode = 'PRD-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
                    }

                    $newProduct = Product::create([
                        'product_code'     => $productCode,
                        'product_name'     => $p['product_name'],
                        'unit'             => $p['unit'] ?? null,
                        'purchase_price'   => 0,
                        'wholesale_price'  => $p['price'] ?? 0,
                        'selling_price'    => $p['price'] ?? 0,
                        'stock'            => 0,
                        'is_active'        => true,
                    ]);
                    $productId = $newProduct->id;
                }

                SaleDetail::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $productId,
                    'qty'        => $p['qty'],
                    'unit'       => $p['unit'],
                    'price'      => $p['price'],
                    'total'      => $p['qty'] * $p['price'],
                    'narration'  => $p['narration'] ?? null
                ]);

                if (!$isOthers && !empty($productId)) {
                    $product = Product::find($productId);
                    if ($product) {
                        $product->stock -= $p['qty'];
                        $product->save();
                    }
                }
            }

            if (!empty($oldProducts)) {
                $lastId = OldProductPurchase::max('id') ?? 0;
                $purchaseNo = 'OP-' . date('Ymd') . '-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);

                $purchase = OldProductPurchase::create([
                    'purchase_no'   => $purchaseNo,
                    'sale_id'       => $sale->id,
                    'total'         => $oldTotal,
                    'purchase_date' => $request->sale_date,
                ]);

                foreach ($oldProducts as $op) {
                    if (empty($op['product_name'])) continue;
                    $oldProduct = OldProduct::firstOrNew(['product_name' => $op['product_name']]);
                    $oldProduct->qty += $op['qty'] ?? 0;
                    $oldProduct->unit = $op['unit'] ?? null;
                    $oldProduct->price = $op['price'] ?? 0;
                    $oldProduct->total = $oldProduct->qty * ($op['price'] ?? 0);
                    $oldProduct->sale_id = $sale->id;
                    $oldProduct->save();
                    OldProductPurchaseDetail::create([
                        'old_product_purchase_id' => $purchase->id,
                        'old_product_id'          => $oldProduct->id,
                        'qty'                     => $op['qty'] ?? 0,
                        'unit'                    => $op['unit'] ?? null,
                        'price'                   => $op['price'] ?? 0,
                        'total_amount'            => ($op['qty'] ?? 0) * ($op['price'] ?? 0),
                        'narration'               => $op['narration'] ?? null,
                    ]);
                }
            }

           
                $paid = (float) ($request->paid_amount ?? 0);
                if ($paid > 0) {
                    $paymentType = ($paid >= $grandTotal)
                        ? 'Full'
                        : 'Partial Payment';
                    SalesReceived::create([
                        'sale_id'         => $sale->id,
                        'customer_id'     => $sale->customer_id,
                        'received_date'   => $request->sale_date,
                        'amount'          => $paid,
                        'received_method' => $request->payment_method,
                        'payment_type'    => $paymentType,
                        'tracking_no'     => $request->note,
                    ]);

                    $totalReceived = SalesReceived::where('sale_id', $sale->id) ->sum('amount');
                    $sale->update([ 'due_amount' => $sale->total_amount - $totalReceived, ]);
                }

        });
        return redirect()->route('sale.index')->with('success', 'Sale Created Successfully!');
    }

    

// public function view($id)
//     {
//         $sale = Sales::with([
//             'customer',
//             'details.product',
//             'oldProductPurchases.details.oldProduct',
//             'receivedPayments',
//         ])->findOrFail($id);

//         $company = CompanyInfo::getInfo();
//         $receivedTotal = (float) $sale->receivedPayments->sum('amount');
//         $totalPaid = (float) ($sale->paid_amount ?? 0) + $receivedTotal;
//         $dueAmount = (float) $sale->total_amount - $totalPaid;
//         $previousSales = Sales::with('receivedPayments')
//             ->where('customer_id', $sale->customer_id)
//             ->where('id', '!=', $sale->id)
//             ->get();

//         $previousDue = 0;

//         foreach ($previousSales as $previousSale) {
//             $previousPaidFromSale = (float) ($previousSale->paid_amount ?? 0);
//             $previousPaidFromReceived = (float) $previousSale
//                 ->receivedPayments
//                 ->sum('amount');
//             $previousTotalPaid = $previousPaidFromSale + $previousPaidFromReceived;
//             $previousSaleDue = (float) $previousSale->total_amount - $previousTotalPaid;
//             $previousDue += $previousSaleDue;
//         }
//         $grandDue = $previousDue + $dueAmount;
//         return view('sale.view', compact(
//             'sale',
//             'company',
//             'totalPaid',
//             'dueAmount',
//             'previousDue',
//             'grandDue'
//         ));
//     }

    public function view($id)
    {
        // ==========================================
        // CURRENT SALE
        // ==========================================
        $sale = Sales::with([
            'customer',
            'details.product',
            'oldProductPurchases.details.oldProduct',
            'receivedPayments',
        ])->findOrFail($id);

        $company = CompanyInfo::getInfo();
        $customerId = $sale->customer_id;
        $directPaid = (float) SalesReceived::where(
            'sale_id',
            $sale->id
        )
            ->whereDoesntHave('allocations')
            ->sum('amount');
        $allocatedPaid = (float) PaymentAllocation::where(
            'sale_id',
            $sale->id
        )->sum('amount');

        $totalPaid = round(
            $directPaid + $allocatedPaid,
            2
        );

        $dueAmount = round(
            (float) $sale->total_amount - $totalPaid,
            2
        );

        $previousSales = Sales::where('customer_id', $customerId)
            ->where('id', '!=', $sale->id)
            ->get();

        $previousDue = 0;
        foreach ($previousSales as $previousSale) {
            $previousDirectPaid = (float) SalesReceived::where(
                'sale_id',
                $previousSale->id
            )
                ->whereDoesntHave('allocations')
                ->sum('amount');
            $previousAllocatedPaid = (float) PaymentAllocation::where(
                'sale_id',
                $previousSale->id
            )->sum('amount');
            $previousTotalPaid = round(
                $previousDirectPaid + $previousAllocatedPaid,
                2
            );
            $previousSaleDue = round(
                (float) $previousSale->total_amount - $previousTotalPaid,
                2
            );
            $previousDue += $previousSaleDue;
        }

        $previousDue = round($previousDue, 2);
        $advanceReceived = (float) SalesReceived::where(
            'customer_id',
            $customerId
        )
            ->whereNull('sale_id')
            ->sum('amount');
        $advanceAllocated = (float) PaymentAllocation::whereHas(
            'payment',
            function ($query) use ($customerId) {
                $query->where('customer_id', $customerId)
                    ->whereNull('sale_id');
            }
        )->sum('amount');
        $unallocatedAdvance = round(
            $advanceReceived - $advanceAllocated,
            2
        );

        $unallocatedAdvance = max(0, $unallocatedAdvance);
        $grandDue = round(
            $previousDue
            + $dueAmount
            - $unallocatedAdvance,
            2
        );
        return view('sale.view', compact(
            'sale',
            'company',
            'totalPaid',
            'dueAmount',
            'previousDue',
            'unallocatedAdvance',
            'grandDue'
        ));
    }
    
    public function edit($id)
    {
        $sale = Sales::with([
            'customer',
            'details.product',
            'oldProductPurchases.details.oldProduct',
            'receivedPayments',
        ])->findOrFail($id);

        $units = Unit::all();
        $old_products = OldProduct::all();
        return view('sale.edit', compact(
            'sale',
            'units',
            'old_products'
        ));
    }

    
public function update(Request $request, $id)
{
    $request->validate([
        'invoice_no'       => 'required|string|max:255|unique:sales,invoice_no,' . $id,
        'sale_date'        => 'required|date',
        'customer_id'      => 'required|exists:customers,id',
        'payment_method'   => 'required|string',
        'paid_amount'      => 'nullable|numeric|min:0',
        'tax_percentage'   => 'nullable|numeric|min:0',
        'shipping_amount'  => 'nullable|numeric|min:0',
        'discount_amount'  => 'nullable|numeric|min:0',
        'body_date'        => 'nullable|date',
        'note'             => 'nullable|string',
        'tracking_no'      => 'nullable|string',

        'products'                  => 'sometimes|array',
        'products.*.product_id'     => 'nullable|exists:products,id',
        'products.*.product_name'   => 'nullable|string|max:255',
        'products.*.is_others'      => 'nullable|boolean',
        'products.*.qty'            => 'nullable|numeric|min:0',
        'products.*.price'          => 'nullable|numeric|min:0',
        'products.*.unit'           => 'nullable|string|max:50',
        'products.*.narration'      => 'nullable|string',

        'old_products'              => 'sometimes|array',
        'old_products.*.product_name' => 'nullable|string',
        'old_products.*.qty'          => 'nullable|numeric|min:0',
        'old_products.*.price'        => 'nullable|numeric|min:0',
        'old_products.*.unit'         => 'nullable|string',
        'old_products.*.narration'    => 'nullable|string',
    ]);

    DB::transaction(function () use ($request, $id) {

        $sale = Sales::with([
            'details.product',
            'oldProductPurchases.details.oldProduct',
            'receivedPayments',
        ])
            ->lockForUpdate()
            ->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | Existing Products
        |--------------------------------------------------------------------------
        */

        $existingProducts = $sale->details->map(function ($detail) {
            return [
                'product_id'   => (int) $detail->product_id,
                'product_name' => (string) (
                    $detail->product->product_name ?? ''
                ),
                'is_others'    => 0,
                'qty'          => (float) $detail->qty,
                'unit'         => (string) ($detail->unit ?? 'pcs'),
                'price'        => (float) $detail->price,
                'narration'    => (string) ($detail->narration ?? ''),
            ];
        })->values()->all();

        $productsSubmitted = array_key_exists(
            'products',
            $request->all()
        );

        $products = $productsSubmitted
            ? $request->input('products', [])
            : $existingProducts;

        $products = array_values(array_filter(
            $products,
            function ($p) {
                $qty = (float) ($p['qty'] ?? 0);
                if ($qty <= 0) {
                    return false;
                }

                $isOthers = (int) ($p['is_others'] ?? 0) === 1;
                if ($isOthers) {
                    return trim(
                        (string) ($p['product_name'] ?? '')
                    ) !== '';
                }

                return !empty($p['product_id']);
            }
        ));

        /*
        |--------------------------------------------------------------------------
        | Normalize Products
        |--------------------------------------------------------------------------
        */

        $normalizeProducts = function ($items) {
            $normalized = [];
            foreach ($items as $item) {
                $normalized[] = [ 'product_id' => (int) ( $item['product_id'] ?? 0 ), 
                'product_name' => trim( (string) ($item['product_name'] ?? '') ), 
                'is_others' => (int) ( $item['is_others'] ?? 0 ), 
                'qty' => round( (float) ($item['qty'] ?? 0), 4 ), 
                'unit' => (string) ( $item['unit'] ?? 'pcs' ), 
                'price' => round( (float) ($item['price'] ?? 0), 2 ), 
                'narration' => trim( (string) ($item['narration'] ?? '') ), ];
            }

            usort($normalized, function ($a, $b) {
                return strcmp(
                    json_encode($a),
                    json_encode($b)
                );
            });

            return $normalized;
        };

        $productsChanged = $productsSubmitted
            && $normalizeProducts($existingProducts)
                !== $normalizeProducts($products);
        $existingOldProducts = [];
        foreach ($sale->oldProductPurchases as $purchase) {
            foreach ($purchase->details as $detail) {
                $existingOldProducts[] = [
                    'product_name' => (string) (
                        $detail->oldProduct->product_name ?? ''),
                    'qty' => (float) $detail->qty,
                    'unit' => (string) (
                        $detail->unit ?? 'pcs'
                    ),
                    'price' => (float) $detail->price,
                    'narration' => (string) (
                        $detail->narration ?? ''
                    ),
                ];
            }
        }

        $oldProductsSubmitted = array_key_exists(
            'old_products',
            $request->all()
        );

        $oldProducts = $oldProductsSubmitted
            ? $request->input('old_products', [])
            : $existingOldProducts;

        $oldProducts = array_values(array_filter(
            $oldProducts,
            function ($op) {
                return trim(
                    (string) ($op['product_name'] ?? '')
                ) !== '';
            }
        ));

        $normalizeOldProducts = function ($items) {
            $normalized = [];

            foreach ($items as $item) {
                $normalized[] = [
                    'product_name' => trim(
                        (string) ($item['product_name'] ?? '')
                    ),

                    'qty' => round(
                        (float) ($item['qty'] ?? 0),
                        4
                    ),

                    'unit' => (string) (
                        $item['unit'] ?? 'pcs'
                    ),

                    'price' => round(
                        (float) ($item['price'] ?? 0),
                        2
                    ),

                    'narration' => trim(
                        (string) ($item['narration'] ?? '')
                    ),
                ];
            }

            usort($normalized, function ($a, $b) {
                return strcmp(
                    json_encode($a),
                    json_encode($b)
                );
            });

            return $normalized;
        };

        $oldProductsChanged = $oldProductsSubmitted
            && $normalizeOldProducts($existingOldProducts)
                !== $normalizeOldProducts($oldProducts);

        /*
        |--------------------------------------------------------------------------
        | Restore Existing Product Stock
        |--------------------------------------------------------------------------
        */

        if ($productsChanged) {
            foreach ($sale->details as $detail) {
                if ($detail->product) {
                    $product = Product::whereKey(
                        $detail->product_id
                    )
                        ->lockForUpdate()
                        ->first();
                    if ($product) {
                        $product->increment(
                            'stock',
                            (float) $detail->qty
                        );
                    }
                }
            }

            $sale->details()->delete();
        }
        if ($oldProductsChanged) {
            foreach ($sale->oldProductPurchases as $purchase) {
                foreach ($purchase->details as $detail) {
                    if ($detail->oldProduct) {
                        $oldProduct = OldProduct::whereKey(
                            $detail->old_product_id
                        )
                            ->lockForUpdate()
                            ->first();
                        if ($oldProduct) {
                            $oldProduct->qty = max( 0, (float) $oldProduct->qty - (float) $detail->qty );
                            $oldProduct->total = round((float) $oldProduct->qty * (float) $oldProduct->price, 2);
                            $oldProduct->save();
                        }
                    }
                }
                $purchase->details()->delete();
                $purchase->delete();
            }
        }
        $subtotal = 0;
        foreach ($products as $p) {
            $qty = (float) ($p['qty'] ?? 0);
            $price = (float) ($p['price'] ?? 0);
            $subtotal += $qty * $price;
        }

        $subtotal = round($subtotal, 2);
        $oldTotal = 0;
        foreach ($oldProducts as $op) {
            $qty = (float) ($op['qty'] ?? 0);
            $price = (float) ($op['price'] ?? 0);
            $oldTotal += $qty * $price;
        }

        $oldTotal = round($oldTotal, 2);
        $taxPercent = (float) $request->input(
            'tax_percentage',
            $sale->tax_percentage ?? 0
        );

        $taxAmount = round(
            ($subtotal * $taxPercent) / 100,
            2
        );

        $shipping = (float) $request->input(
            'shipping_amount',
            $sale->shipping_amount ?? 0
        );

        $discount = (float) $request->input(
            'discount_amount',
            $sale->discount_amount ?? 0
        );

        $grandTotal = round(
            max(
                $subtotal
                    + $taxAmount
                    + $shipping
                    - $oldTotal
                    - $discount,
                0
            ),
            2
        );

        $sale->fill([
            'invoice_no' => $request->input(
                'invoice_no',
                $sale->invoice_no
            ),
            'sale_date' => $request->input(
                'sale_date',
                $sale->sale_date
            ),
            'customer_id' => $request->input(
                'customer_id',
                $sale->customer_id
            ),
            'subtotal'        => $subtotal,
            'tax_percentage'  => $taxPercent,
            'tax_amount'      => $taxAmount,
            'shipping_amount' => $shipping,
            'discount_amount' => $discount,
            'total_amount'    => $grandTotal,
            'note' => $request->input(
                'note',
                $sale->note
            ),

            'body_date' => $request->input(
                'body_date',
                $sale->body_date
            ),
        ]);

        if ($sale->isDirty()) {
            $sale->save();
        }
        if ($productsChanged) {
            foreach ($products as $p) {
                $qty = (float) ($p['qty'] ?? 0);
                $price = (float) ($p['price'] ?? 0);
                $unit = $p['unit'] ?? 'pcs';
                if ($qty <= 0) {
                    continue;
                }

                $isOthers = (int) (
                    $p['is_others'] ?? 0
                ) === 1;
                if ($isOthers) {

                    $productName = trim(
                        (string) ($p['product_name'] ?? '')
                    );

                    if ($productName === '') {
                        continue;
                    }
                    $product = Product::where(
                        'product_name',
                        $productName
                    )
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        $product = new Product();
                        $product->product_name = $productName;
                        $product->stock = 0;
                        $product->save();
                    }

                    $productId = $product->id;

                } else {

                    $product = Product::whereKey(
                        $p['product_id']
                    )
                        ->lockForUpdate()
                        ->firstOrFail();

                    $productId = $product->id;
                }

                /*
                |--------------------------------------------------------------------------
                | Save Sale Detail
                |--------------------------------------------------------------------------
                */

                SaleDetail::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $productId,
                    'qty'        => $qty,
                    'unit'       => $unit,
                    'price'      => $price,
                    'total'      => round(
                        $qty * $price,
                        2
                    ),
                    'narration'  => $p['narration'] ?? null,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Deduct Stock
                |--------------------------------------------------------------------------
                */

                $product->decrement('stock', $qty);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Save Old Products
        |--------------------------------------------------------------------------
        */

        if ($oldProductsChanged && count($oldProducts) > 0) {

            $purchase = OldProductPurchase::create([
                'purchase_no' => 'OP-'
                    . now()->format('YmdHis')
                    . '-'
                    . $sale->id,

                'sale_id'       => $sale->id,
                'total'         => $oldTotal,

                'purchase_date' => $request->input(
                    'sale_date',
                    $sale->sale_date
                ),
            ]);

            foreach ($oldProducts as $op) {

                $name = trim($op['product_name']);

                $qty = (float) ($op['qty'] ?? 0);
                $price = (float) ($op['price'] ?? 0);
                $unit = $op['unit'] ?? 'pcs';

                if ($qty <= 0) {
                    continue;
                }

                $oldProduct = OldProduct::firstOrCreate(
                    ['product_name' => $name],
                    [
                        'qty'   => 0,
                        'unit'  => $unit,
                        'price' => 0,
                        'total' => 0,
                    ]
                );

                $oldProduct->qty =
                    (float) $oldProduct->qty + $qty;

                $oldProduct->unit = $unit;
                $oldProduct->price = $price;

                $oldProduct->total = round(
                    (float) $oldProduct->qty * $price,
                    2
                );

                $oldProduct->save();

                OldProductPurchaseDetail::create([
                    'old_product_purchase_id' => $purchase->id,
                    'old_product_id'          => $oldProduct->id,
                    'qty'                     => $qty,
                    'unit'                    => $unit,
                    'price'                   => $price,

                    'total_amount' => round(
                        $qty * $price,
                        2
                    ),

                    'narration' => $op['narration'] ?? null,
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Payment Adjustment
        |--------------------------------------------------------------------------
        */

        if ($request->exists('paid_amount')) {

            $previousReceived = round(
                (float) SalesReceived::where(
                    'sale_id',
                    $sale->id
                )->sum('amount'),
                2
            );

            $newPaid = round(
                (float) $request->input('paid_amount', 0),
                2
            );

            $difference = round(
                $newPaid - $previousReceived,
                2
            );

            if (abs($difference) >= 0.01) {

                SalesReceived::create([
                    'sale_id'       => $sale->id,
                    'customer_id'   => $sale->customer_id,

                    'received_date' => $request->input(
                        'sale_date',
                        $sale->sale_date
                    ),

                    'amount' => $difference,

                    'received_method' => $request->input(
                        'payment_method'
                    ),

                    'payment_type' => $difference < 0
                        ? 'Refund Adjustment'
                        : (
                            $newPaid >= $grandTotal
                                ? 'Full'
                                : 'Partial Payment'
                        ),

                    'tracking_no' => $request->input(
                        'tracking_no'
                    ),
                ]);
            }
        }
    });

    return redirect()
        ->route('sale.index')
        ->with('success', 'Sale Updated Successfully');
}

    public function editPartial($id)
    {
        $sale = Sales::with([
            'customer',
            'details.product',
            'oldProductPurchases.details.oldProduct',
            'receivedPayments'
        ])->findOrFail($id);
        return view('sale.edit_partial', compact('sale'));
    }

    public function savePartialPayment(Request $request, $id)
    {
        $request->validate([
            'amount'          => 'required|numeric|min:1',
            'received_date'   => 'required|date',
            'received_method' => 'required|string',
            'tracking_no'     => 'nullable|string',
        ]);

        $sale = Sales::with('receivedPayments')->findOrFail($id);
        $method = $request->received_method;
        if ($method === 'other') {
            $method = $request->received_method_other;
        }

        SalesReceived::create([
            'sale_id'         => $sale->id,
            'customer_id'     => $sale->customer_id,
            'received_date'   => $request->received_date,
            'amount'          => $request->amount,
            'received_method' => $method,
            'tracking_no'     => $request->tracking_no,
            'received_type'   => 'Partial Payment',
        ]);

        $totalReceived = $sale->refresh()->receivedPayments->sum('amount');
        $sale->update(['due_amount' => $sale->total_amount - $totalReceived]);
        return redirect()->back()->with('success', 'Partial payment added successfully!');
    }

    public function updatePartialPayment(Request $request, $id)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'received_date' => 'required|date',
            'received_method' => 'required|string',
            'received_method_other' => 'nullable|string|max:255',
            'tracking_no' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated, $id) {
            $payment = SalesReceived::findOrFail($id);
            $payment->update([
                'amount' => $validated['amount'],
                'received_date' => $validated['received_date'],
                'received_method' => $validated['received_method'],
                'received_method_other' =>
                    $validated['received_method'] === 'other'
                        ? ($validated['received_method_other'] ?? null)
                        : null,
                'tracking_no' => $validated['tracking_no'] ?? null,
            ]);
            $sale = $payment->sale;
            if (!$sale) {
                throw new \Exception('Related sale not found.');
            }
            $totalReceived = $sale->receivedPayments()->sum('amount');
            $totalPaid = ($sale->paid_amount ?? 0) + $totalReceived;
            $dueAmount = max(0, $sale->total_amount - $totalPaid);
            $sale->update([
                'due_amount' => $dueAmount,
            ]);
        });

        return back()->with('success', 'Partial Payment updated successfully.');
    }


    public function deletePartialPayment($id)
    {
        $payment = SalesReceived::with('sale')->findOrFail($id);
        $sale = $payment->sale;
        $payment->delete();
        $sale->load('receivedPayments');
        $totalReceived = $sale->receivedPayments->sum('amount');
        $sale->update(['due_amount' => $sale->total_amount - $totalReceived]);
        return back()->with('success', 'Partial Payment deleted successfully.');
    }

    public function destroy($id)
    {
        $sale = Sales::with('details.product')->findOrFail($id);
        DB::transaction(function() use($sale) {
            foreach($sale->details as $item) {
                $product = $item->product;
                $product->stock += $item->qty;
                $product->save();
            }
            $sale->details()->delete();
            $sale->delete();
        });

        return redirect()->route('sale.index');
    }

    public function autocomplete(Request $request)
    {
        $term = $request->term;
        $customers = Customer::where('customer_name', 'LIKE', "%{$term}%")
            ->orWhere('mobile', 'LIKE', "%{$term}%")
            ->orWhere('address', 'LIKE', "%{$term}%")
            ->get(['id', 'customer_name', 'mobile', 'address']);
        $result = $customers->map(function($c) {
            return [
                'id' => $c->id,
                'name' => $c->customer_name,
                'mobile' => $c->mobile,
                'address' => $c->address,
            ];
        });
        return response()->json($result);
    }

    public function saleAutocomplete(Request $request)
    {
        $term = $request->term;
        $sales = Sales::with('customer')
            ->where(function ($query) use ($term) {
                $query->whereRaw("CAST(invoice_no AS CHAR) LIKE ?", ["%{$term}%"])
                    ->orWhereHas('customer', function ($q) use ($term) {
                        $q->where('customer_name', 'LIKE', "%{$term}%");
                    });
            })
            ->limit(10)
            ->get();

        return response()->json($sales->map(function ($sale) {
            return [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'sale_date' => $sale->sale_date,
                'customer_name' => $sale->customer->customer_name ?? '',
                'label' => "Invoice: {$sale->invoice_no} | Date: {$sale->sale_date} | Customer: " . ($sale->customer->customer_name ?? ''),
                'value' => $sale->invoice_no . ' - ' . ($sale->customer->customer_name ?? ''),
            ];
        }));
    }

    
    public function downloadPdf($id)
    {
        $sale = Sales::with([
            'customer',
            'details.product',
            'receivedPayments',
            'oldProductPurchases.details.oldProduct',
        ])->findOrFail($id);
        $companyInfo = DB::table('company_info')->first();
        $printBoth = request()->has('print_both') && request()->get('print_both') == 'true';
        // Previous Due
        $previousDue = 0;
        $previousSales = Sales::where('customer_id', $sale->customer_id)
            ->where('id', '!=', $sale->id)
            ->get();

        foreach ($previousSales as $prev) {
            $received = DB::table('sales_received')->where('sale_id', $prev->id)->sum('amount');
            $discount = $prev->discount_amount ?? 0;
            $net = ($prev->total_amount ?? 0) - $discount;
            $paid = ($prev->paid_amount ?? 0) + $received;
            $previousDue += max(0, $net - $paid);
        }
        $previousDue = (float) $previousDue;
        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => 'A4',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'fontDir'          => array_merge(
                (new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'],
                [public_path('fonts')]
            ),
            'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                'solaimanlipi' => [
                    'R'          => 'SolaimanLipi.ttf',
                    'useOTL'     => 0,
                    'useKashida' => 0,
                ]
            ],
            'default_font'  => 'solaimanlipi',
            'margin_top'    => 21,
            'margin_bottom' => 28,
            'margin_left'   => 15,
            'margin_right'  => 15,
            'margin_header' => 5,
            'margin_footer' => 5,
        ]);

        $mpdf->shrink_tables_to_fit   = 0;
        $mpdf->keep_table_proportions = true;
        $mpdf->autoPadding            = false;
        $mpdf->SetAutoPageBreak(true, 22);

        // Company Info
        $companyName    = $companyInfo->company_name_bangla ?? $companyInfo->company_name_english ?? 'কোম্পানির নাম';
        $companyAddress = $companyInfo->company_address_bangla ?? $companyInfo->company_address_english ?? '';
        $companyPhone   = $companyInfo->company_phone_bangla ?? $companyInfo->company_phone_english ?? '';
        $companyEmail   = $companyInfo->email ?? '';

        // Company Logo
        $logoPath = '';
        if (!empty($companyInfo->logo)) {
            $possiblePath = public_path('images/' . $companyInfo->logo);
            if (file_exists($possiblePath)) {
                $logoPath = $possiblePath;
            } else {
                $possiblePath = public_path($companyInfo->logo);
                if (file_exists($possiblePath)) {
                    $logoPath = $possiblePath;
                }
            }
        }

        // Header
        $headerHtml = '
            <table style="width:100%; border-collapse:collapse; border:none; font-family:solaimanlipi; border-bottom:2px solid #000; padding-bottom:4px;">
                <tr>
                    <td style="border:none; width:15%; text-align:left; vertical-align:middle; padding:0 6px 0 0;">';
                    if ($logoPath) {
                        $headerHtml .= '<img src="file://' . $logoPath . '" style="height: 35px;; max-width:100%;">';
                    }
                    $headerHtml .= '
                    </td>
                    <td style="border:none; width:85%; text-align:center; vertical-align:middle; padding:0;">
                        <h2 style="margin:0; font-size:19px; line-height:1.3; font-weight:bold;">' . e($companyName) . '</h2>
                        <p style="margin:2px 0; font-size:11px; line-height:1.4;">
                            ' . e($companyAddress) . '<br>
                            মোবাইল: ' . e($companyPhone) . ($companyEmail ? ' | ইমেইল: ' . e($companyEmail) : '') . '
                        </p>
                    </td>
                </tr>
            </table>
        ';
        $mpdf->SetHTMLHeader($headerHtml);

        // Footer
        $footerHtml = '
            <div style="text-align:center; border-top:1px solid #000; padding-top:4px; font-size:11px; font-family:solaimanlipi; line-height:1.5;">
                সফটওয়্যার দ্বারা জেনারেট করা রিপোর্ট | ' . e($companyName) . ' | মোবাইল: ' . e($companyPhone) . '
                <br>পৃষ্ঠা {PAGENO} / {nbpg}
            </div>';
        $mpdf->SetHTMLFooter($footerHtml);
        $mpdf->WriteHTML('
            <style>
                * { font-family: solaimanlipi, sans-serif !important; line-height: 1.12; }
                body {font-family: solaimanlipi, sans-serif !important; font-size: 14px; margin: 0; padding: 0; line-height: 1.12;}
                table { width: 100%; border-collapse: collapse; }
                th { border: 1px solid #999; padding: 2px 5px; font-size: 14px; background-color: #f0f0f0; font-weight: bold; line-height: 1.15; } td { border: 1px solid #999; padding: 2px 5px; font-size: 14px; line-height: 1.15; }
                h3 { font-size: 18px; margin: 4px 0 !important; line-height: 1.2; font-weight: bold; } h4 { font-size: 15px; margin: 3px 0 !important; line-height: 1.2; font-weight: bold; }
                p { margin: 1px 0 !important; font-size: 14px; line-height: 1.25; }
                thead { display: table-header-group; }
                tr { page-break-inside: avoid; }
            </style>
        ');

        // Challan Copy
        if ($printBoth) {
            $challanHtml = view('sale.pdf_challan_chunked', [
                'sale'          => $sale,
                'companyInfo'   => $companyInfo,
                'printBoth'     => $printBoth,
                'chunkSize'     => 38,
            ])->render();
            $challanHtml = rtrim($challanHtml);
            $mpdf->WriteHTML($challanHtml);
            $mpdf->WriteHTML('<pagebreak />');
        }

        // Bill Copy
        $billHtml = view('sale.pdf_bill_chunked', [
            'sale'          => $sale,
            'companyInfo'   => $companyInfo,
            'printBoth'     => $printBoth,
            'chunkSize'     => 38,
        ])->render();

        $billHtml = rtrim($billHtml);
        $mpdf->WriteHTML($billHtml);
        $invoice = $sale->invoice_no ?? $sale->id;
        $invoice = preg_replace('/[^A-Za-z0-9\-]/', '_', $invoice);
        return $mpdf->output('Sale_' . $invoice . '.pdf', 'D');
    }
    

public function partialPaymentPdf($id)
{
    // =========================================
    // 1. SALE, CUSTOMER & COMPANY
    // =========================================
    $sale = Sales::with([
        'customer',
        'details.product',
        'oldProductPurchases.details.oldProduct',
        'receivedPayments',
    ])->findOrFail($id);

    $companyInfo = DB::table('company_info')->first();

    // =========================================
    // 2. OLD PRODUCT TOTAL HELPER
    // =========================================
    $getOldProductTotal = function ($sale) {
        $total = 0;

        foreach ($sale->oldProductPurchases ?? [] as $purchase) {
            foreach ($purchase->details ?? [] as $item) {
                $qty = (float) ($item->qty ?? 0);
                $price = (float) ($item->price ?? 0);

                $total += $qty * $price;
            }
        }

        return round($total, 2);
    };

    // =========================================
    // 3. CUSTOMER ADVANCE & ALLOCATIONS
    // =========================================
    $advancePayments = SalesReceived::with('allocations')
        ->where('customer_id', $sale->customer_id)
        ->whereNull('sale_id')
        ->get();

    $advanceIds = $advancePayments->pluck('id');

    $totalAdvance = round(
        (float) $advancePayments->sum('amount'),
        2
    );

    $allocationBySale = collect();
    $totalAllocatedAdvance = 0;

    if ($advanceIds->isNotEmpty()) {
        $allocationQuery = PaymentAllocation::whereIn(
            'sales_received_id',
            $advanceIds
        );

        $allocationBySale = (clone $allocationQuery)
            ->selectRaw('sale_id, SUM(amount) as total')
            ->groupBy('sale_id')
            ->pluck('total', 'sale_id');

        $totalAllocatedAdvance = round(
            (float) (clone $allocationQuery)->sum('amount'),
            2
        );
    }

    // অবণ্টিত Advance
    $unallocatedAdvance = round(
        max(0, $totalAdvance - $totalAllocatedAdvance),
        2
    );

    // =========================================
    // 4. CURRENT INVOICE CALCULATION
    // =========================================
    $discount = (float) ($sale->discount_amount ?? 0);
    $oldTotal = $getOldProductTotal($sale);

    $netTotal = round(
        (float) ($sale->total_amount ?? 0),
        2
    );

    // সরাসরি এই ইনভয়েসে জমা
    $receivedTotal = round(
        (float) $sale->receivedPayments->sum('amount'),
        2
    );

    // Sales table-এর Paid Amount
    $salePaidAmount = (float) ($sale->paid_amount ?? 0);

    // পুরাতন পণ্যের মূল্য বাদ দিয়ে প্রকৃত Paid
    $actualSalePaid = max(
        0,
        $salePaidAmount - $oldTotal
    );

    // বর্তমান ইনভয়েসে Advance Allocation
    $currentAllocatedAdvance = round(
        (float) ($allocationBySale[$sale->id] ?? 0),
        2
    );

    $totalPaid = round(
        $actualSalePaid
        + $receivedTotal
        + $currentAllocatedAdvance,
        2
    );

    $currentDue = round(
        $netTotal - $totalPaid,
        2
    );

    // =========================================
    // 5. PREVIOUS INVOICE CALCULATION
    // =========================================
    $previousSales = Sales::with([
        'receivedPayments',
        'oldProductPurchases.details.oldProduct',
    ])
        ->where('customer_id', $sale->customer_id)
        ->where('id', '!=', $sale->id)
        ->get();

    $previousDue = 0;

    foreach ($previousSales as $prev) {
        $prevOldTotal = $getOldProductTotal($prev);

        $prevReceived = round(
            (float) $prev->receivedPayments->sum('amount'),
            2
        );

        $prevNet = round(
            (float) ($prev->total_amount ?? 0),
            2
        );

        $prevSalePaid = (float) ($prev->paid_amount ?? 0);

        $prevActualPaid = max(
            0,
            $prevSalePaid - $prevOldTotal
        );

        // আগের ইনভয়েসে Advance Allocation
        $prevAllocatedAdvance = round(
            (float) ($allocationBySale[$prev->id] ?? 0),
            2
        );

        $prevPaid = round(
            $prevActualPaid
            + $prevReceived
            + $prevAllocatedAdvance,
            2
        );

        $previousDue += ($prevNet - $prevPaid);
    }

    // অবণ্টিত Advance একবারই বাদ
    $previousDue = round(
        $previousDue - $unallocatedAdvance,
        2
    );

    // =========================================
    // 6. CUSTOMER TOTAL DUE
    // =========================================
    $previousDue = round($previousDue, 2);

    $customerTotalDue = round(
        $previousDue + $currentDue,
        2
    );

    $totalDue = $customerTotalDue;

    // =========================================
    // 7. OLD PRODUCTS
    // =========================================
    $oldProducts = collect();

    foreach ($sale->oldProductPurchases ?? [] as $purchase) {
        foreach ($purchase->details ?? [] as $item) {
            $qty = (float) ($item->qty ?? 0);
            $price = (float) ($item->price ?? 0);

            $line = round($qty * $price, 2);

            $oldProducts->push((object) [
                'product_name' => $item->oldProduct->product_name
                    ?? 'Old Product',
                'qty' => $qty,
                'price' => $price,
                'total' => $line,
            ]);
        }
    }

    // =========================================
    // 8. LOAD ALL CUSTOMER SALES
    // =========================================
    // এই অংশটি আগে অনুপস্থিত ছিল।
    // lastSalesData এবং lastTransactions উভয় জায়গায়
    // এই Collection ব্যবহার করা হবে।
    $allCustomerSales = Sales::with([
        'receivedPayments',
        'oldProductPurchases.details.oldProduct',
    ])
        ->where('customer_id', $sale->customer_id)
        ->get();

    // =========================================
    // 9. LAST 10 CUSTOMER SALES
    // =========================================
    $lastSalesData = $allCustomerSales
        ->sortByDesc('sale_date')
        ->take(10)
        ->map(function ($s) use (
            $getOldProductTotal,
            $allocationBySale,
            $sale
        ) {
            // পুরাতন পণ্যের মোট মূল্য
            $oldProductTotal = $getOldProductTotal($s);

            // ইনভয়েসের মোট
            $saleNet = round(
                (float) ($s->total_amount ?? 0),
                2
            );

            // প্রাথমিক জমা
            $initialPaid = max(
                0,
                (float) ($s->paid_amount ?? 0) - $oldProductTotal
            );

            // সরাসরি ইনভয়েসে পরবর্তী জমা
            $received = round(
                (float) $s->receivedPayments->sum('amount'),
                2
            );

            // Advance Allocation
            $allocatedAdvance = round(
                (float) ($allocationBySale[$s->id] ?? 0),
                2
            );

            // সর্বমোট পরিশোধিত
            $paid = round(
                $initialPaid
                + $received
                + $allocatedAdvance,
                2
            );

            // ইনভয়েসের বাকি
            $due = round(
                $saleNet - $paid,
                2
            );

            return [
                'invoice' => $s->invoice_no ?? '',
                'date' => $s->sale_date,
                'total' => $saleNet,
                'paid' => $paid,
                'due' => $due,
                'is_current' => ($s->id == $sale->id),
            ];
        })
        ->values();

    // =========================================
    // 10. CUSTOMER TRANSACTION HISTORY
    // =========================================
    $lastTransactions = collect();

    // -----------------------------------------
    // A. SALES + INITIAL PAYMENT + INVOICE PAYMENT
    // -----------------------------------------
    foreach ($allCustomerSales as $s) {
        $oldProductTotal = $getOldProductTotal($s);

        $saleNet = round(
            (float) ($s->total_amount ?? 0),
            2
        );

        // বিক্রয়
        $lastTransactions->push([
            'date' => $s->sale_date,
            'sort_id' => $s->id,
            'sort_order' => 1,
            'invoice' => $s->invoice_no ?? '',
            'description' => 'বিক্রয়',
            'payment_method' => $s->payment_method ?? '',
            'tracking_no' => '',
            'debit' => $saleNet,
            'credit' => 0,
        ]);

        // প্রাথমিক জমা
        $initialPaid = max(
            0,
            (float) ($s->paid_amount ?? 0) - $oldProductTotal
        );

        if ($initialPaid > 0) {
            $lastTransactions->push([
                'date' => $s->sale_date,
                'sort_id' => $s->id,
                'sort_order' => 2,
                'invoice' => $s->invoice_no ?? '',
                'description' => 'প্রাথমিক জমা',
                'payment_method' => $s->payment_method ?? '',
                'tracking_no' => '',
                'debit' => 0,
                'credit' => $initialPaid,
            ]);
        }

        // ইনভয়েসের বিপরীতে পরবর্তী জমা
        foreach ($s->receivedPayments as $payment) {
            $lastTransactions->push([
                'date' => $payment->received_date,
                'sort_id' => $payment->id,
                'sort_order' => 3,
                'invoice' => $s->invoice_no ?? '',
                'description' => 'ইনভয়েস জমা',
                'payment_method' => $payment->received_method ?? '',
                'tracking_no' => $payment->tracking_no ?? '',
                'debit' => 0,
                'credit' => (float) ($payment->amount ?? 0),
            ]);
        }
    }

    // -----------------------------------------
    // B. INVOICE-LESS ADVANCE PAYMENTS
    // -----------------------------------------
    foreach ($advancePayments as $payment) {
        $allocatedAmount = round(
            (float) $payment->allocations->sum('amount'),
            2
        );

        $description = 'অগ্রিম জমা';

        if ($allocatedAmount > 0) {
            $description .= ' (বরাদ্দ: '
                . number_format($allocatedAmount, 2)
                . ')';
        }

        $lastTransactions->push([
            'date' => $payment->received_date,
            'sort_id' => $payment->id,
            'sort_order' => 3,
            'invoice' => '',
            'description' => $description,
            'payment_method' => $payment->received_method ?? '',
            'tracking_no' => $payment->tracking_no ?? '',
            'debit' => 0,
            'credit' => (float) ($payment->amount ?? 0),
        ]);
    }

    // -----------------------------------------
    // C. SORT LATEST TRANSACTIONS FIRST
    // -----------------------------------------
    $lastTransactions = $lastTransactions
        ->sort(function ($a, $b) {
            $dateA = $a['date']
                ? (strtotime((string) $a['date']) ?: 0)
                : 0;

            $dateB = $b['date']
                ? (strtotime((string) $b['date']) ?: 0)
                : 0;

            if ($dateA !== $dateB) {
                return $dateB <=> $dateA;
            }

            if ($a['sort_order'] !== $b['sort_order']) {
                return $b['sort_order'] <=> $a['sort_order'];
            }

            return $b['sort_id'] <=> $a['sort_id'];
        })
        ->values();

    // -----------------------------------------
    // D. TRANSACTION TOTAL
    // -----------------------------------------
    $lastTransactionDebit = round(
        (float) $lastTransactions->sum('debit'),
        2
    );

    $lastTransactionCredit = round(
        (float) $lastTransactions->sum('credit'),
        2
    );

    $lastTransactionDue = round(
        $lastTransactionDebit - $lastTransactionCredit,
        2
    );

    // =========================================
    // 11. BLADE VIEW
    // =========================================
    $html = view('sale.partial_payment_pdf', [
        'sale' => $sale,
        'companyInfo' => $companyInfo,
        'discount' => $discount,
        'receivedTotal' => $receivedTotal,
        'netTotal' => $netTotal,
        'totalPaid' => $totalPaid,
        'currentDue' => $currentDue,
        'previousDue' => $previousDue,
        'totalDue' => $totalDue,
        'customerTotalDue' => $customerTotalDue,
        'oldProducts' => $oldProducts,
        'oldTotal' => $oldTotal,
        'lastSalesData' => $lastSalesData,
        'lastTransactions' => $lastTransactions,
        'lastTransactionDebit' => $lastTransactionDebit,
        'lastTransactionCredit' => $lastTransactionCredit,
        'lastTransactionDue' => $lastTransactionDue,
    ])->render();

    // =========================================
    // 12. BANGLA FONT CHECK
    // =========================================
    $fontPath = public_path('fonts');
    $fontFile = $fontPath . '/SolaimanLipi.ttf';

    if (!file_exists($fontFile)) {
        throw new \RuntimeException(
            'SolaimanLipi.ttf ফন্ট পাওয়া যায়নি: ' . $fontFile
        );
    }

    // =========================================
    // 13. MPDF CONFIGURATION
    // =========================================
    $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
    $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();

    $fontDirs = $defaultConfig['fontDir'];
    $fontData = $defaultFontConfig['fontdata'];

    $fontData['solaimanlipi'] = [
        'R' => 'SolaimanLipi.ttf',
        'useOTL' => 0xFF,
        'useKashida' => 75,
    ];

    $tempDir = storage_path('app/mpdf-temp');

    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true);
    }

    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'orientation' => 'P',
        'autoScriptToLang' => true,
        'autoLangToFont' => true,
        'fontDir' => array_merge(
            $fontDirs,
            [$fontPath]
        ),
        'fontdata' => $fontData,
        'default_font' => 'solaimanlipi',
        'default_font_size' => 11,
        'margin_top' => 10,
        'margin_bottom' => 10,
        'margin_left' => 10,
        'margin_right' => 10,
        'tempDir' => $tempDir,
    ]);

    $mpdf->SetTitle('আংশিক পেমেন্ট / লেজার বিবরণী');

    $mpdf->SetAuthor(
        $companyInfo->company_name_bangla
            ?? $companyInfo->company_name_english
            ?? 'NTC Inventory'
    );

    // =========================================
    // 14. WRITE HTML
    // =========================================
    $mpdf->WriteHTML($html);

    // =========================================
    // 15. OUTPUT PDF
    // =========================================
    $fileName = 'Partial_Payment_' . $sale->invoice_no . '.pdf';

    $pdfContent = $mpdf->Output($fileName, 'S');

    return response($pdfContent, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' =>
            'inline; filename="' . $fileName . '"',
    ]);
}


// public function partialPaymentPdf($id)
// {
//     // =========================================
//     // 1. SALE, CUSTOMER & COMPANY
//     // =========================================
//     $sale = Sales::with([
//         'customer',
//         'details.product',
//         'oldProductPurchases.details.oldProduct',
//         'receivedPayments',
//     ])->findOrFail($id);

//     $companyInfo = DB::table('company_info')->first();

//     // =========================================
//     // 2. OLD PRODUCT TOTAL HELPER
//     // =========================================
//     $getOldProductTotal = function ($sale) {
//         $total = 0;

//         foreach ($sale->oldProductPurchases ?? [] as $purchase) {
//             foreach ($purchase->details ?? [] as $item) {
//                 $qty = (float) ($item->qty ?? 0);
//                 $price = (float) ($item->price ?? 0);

//                 $total += $qty * $price;
//             }
//         }

//         return round($total, 2);
//     };

//     // =========================================
//     // 3. CUSTOMER ADVANCE & ALLOCATIONS
//     // =========================================
//     $advancePayments = SalesReceived::with('allocations')
//         ->where('customer_id', $sale->customer_id)
//         ->whereNull('sale_id')
//         ->get();

//     $advanceIds = $advancePayments->pluck('id');

//     $totalAdvance = round(
//         (float) $advancePayments->sum('amount'),
//         2
//     );

//     $allocationBySale = collect();
//     $totalAllocatedAdvance = 0;

//     if ($advanceIds->isNotEmpty()) {
//         $allocationQuery = PaymentAllocation::whereIn(
//             'sales_received_id',
//             $advanceIds
//         );

//         $allocationBySale = (clone $allocationQuery)
//             ->selectRaw('sale_id, SUM(amount) as total')
//             ->groupBy('sale_id')
//             ->pluck('total', 'sale_id');

//         $totalAllocatedAdvance = round(
//             (float) (clone $allocationQuery)->sum('amount'),
//             2
//         );
//     }

//     // অবণ্টিত Advance
//     $unallocatedAdvance = round(
//         max(0, $totalAdvance - $totalAllocatedAdvance),
//         2
//     );

//     // =========================================
//     // 4. CURRENT INVOICE CALCULATION
//     // =========================================
//     $discount = (float) ($sale->discount_amount ?? 0);

//     $oldTotal = $getOldProductTotal($sale);

//     $netTotal = round(
//         (float) ($sale->total_amount ?? 0),
//         2
//     );

//     // সরাসরি এই ইনভয়েসে জমা
//     $receivedTotal = round(
//         (float) $sale->receivedPayments->sum('amount'),
//         2
//     );

//     // Sales table-এর Paid Amount
//     $salePaidAmount = (float) ($sale->paid_amount ?? 0);

//     // পুরাতন পণ্যের মূল্য বাদ দিয়ে প্রকৃত Paid
//     $actualSalePaid = max(
//         0,
//         $salePaidAmount - $oldTotal
//     );

//     // বর্তমান ইনভয়েসে Advance Allocation
//     $currentAllocatedAdvance = round(
//         (float) ($allocationBySale[$sale->id] ?? 0),
//         2
//     );

//     $totalPaid = round(
//         $actualSalePaid
//         + $receivedTotal
//         + $currentAllocatedAdvance,
//         2
//     );

//     $currentDue = round(
//         $netTotal - $totalPaid,
//         2
//     );

//     // =========================================
//     // 5. PREVIOUS INVOICE CALCULATION
//     // =========================================
//     $previousSales = Sales::with([
//         'receivedPayments',
//         'oldProductPurchases.details.oldProduct',
//     ])
//         ->where('customer_id', $sale->customer_id)
//         ->where('id', '!=', $sale->id)
//         ->get();

//     $previousDue = 0;

//     foreach ($previousSales as $prev) {
//         $prevOldTotal = $getOldProductTotal($prev);

//         $prevReceived = round(
//             (float) $prev->receivedPayments->sum('amount'),
//             2
//         );

//         $prevNet = round(
//             (float) ($prev->total_amount ?? 0),
//             2
//         );

//         $prevSalePaid = (float) ($prev->paid_amount ?? 0);

//         $prevActualPaid = max(
//             0,
//             $prevSalePaid - $prevOldTotal
//         );

//         $prevAllocatedAdvance = round(
//             (float) ($allocationBySale[$prev->id] ?? 0),
//             2
//         );

//         $prevPaid = round(
//             $prevActualPaid
//             + $prevReceived
//             + $prevAllocatedAdvance,
//             2
//         );

//         $previousDue += (
//             $prevNet - $prevPaid
//         );
//     }

//     // অবণ্টিত Advance একবারই বাদ
//     $previousDue = round(
//         $previousDue - $unallocatedAdvance,
//         2
//     );

//     // =========================================
//     // 6. CUSTOMER TOTAL DUE
//     // =========================================
//     $previousDue = round($previousDue, 2);

//     $customerTotalDue = round(
//         $previousDue + $currentDue,
//         2
//     );

//     $totalDue = $customerTotalDue;

//     // =========================================
//     // 7. OLD PRODUCTS
//     // =========================================
//     $oldProducts = collect();

//     foreach ($sale->oldProductPurchases ?? [] as $purchase) {
//         foreach ($purchase->details ?? [] as $item) {
//             $qty = (float) ($item->qty ?? 0);
//             $price = (float) ($item->price ?? 0);

//             $line = round($qty * $price, 2);

//             $oldProducts->push((object) [
//                 'product_name' => $item->oldProduct->product_name
//                     ?? 'Old Product',
//                 'qty' => $qty,
//                 'price' => $price,
//                 'total' => $line,
//             ]);
//         }
//     }

//     // =========================================
//     // 8. LAST 10 CUSTOMER TRANSACTIONS
//     // =========================================
//     $allCustomerSales = Sales::with([
//         'details.product',
//         'receivedPayments',
//         'oldProductPurchases.details.oldProduct',
//     ])
//         ->where('customer_id', $sale->customer_id)
//         ->get();

//     $lastTransactions = collect();

//     // -----------------------------------------
//     // A. SALES + INITIAL PAYMENT + INVOICE PAYMENT
//     // -----------------------------------------
//     foreach ($allCustomerSales as $s) {

//         $oldProductTotal = $getOldProductTotal($s);

//         $saleNet = round(
//             (float) ($s->total_amount ?? 0),
//             2
//         );

//         // বিক্রিত পণ্যের বিস্তারিত
//         $transactionProducts = collect();

//         foreach ($s->details ?? [] as $detail) {

//             $qty = (float) ($detail->qty ?? 0);
//             $price = (float) ($detail->price ?? 0);

//             $lineTotal = round($qty * $price, 2);

//             $transactionProducts->push([
//                 'product_name' => $detail->product->product_name
//                     ?? 'পণ্যের নাম পাওয়া যায়নি',

//                 'qty' => $qty,

//                 'unit' => $detail->unit ?? '',

//                 'price' => $price,

//                 'total' => $lineTotal,
//             ]);
//         }

//         // বিক্রয়
//         $lastTransactions->push([
//             'date' => $s->sale_date,
//             'sort_id' => $s->id,
//             'sort_order' => 1,
//             'invoice' => $s->invoice_no ?? '',
//             'description' => 'বিক্রয়',
//             'payment_method' => $s->payment_method ?? '',
//             'tracking_no' => '',
//             'debit' => $saleNet,
//             'credit' => 0,

//             // নতুন: বিক্রিত পণ্যের তালিকা
//             'products' => $transactionProducts,
//         ]);

//         // প্রাথমিক জমা
//         $initialPaid = max(
//             0,
//             (float) ($s->paid_amount ?? 0) - $oldProductTotal
//         );

//         if ($initialPaid > 0) {
//             $lastTransactions->push([
//                 'date' => $s->sale_date,
//                 'sort_id' => $s->id,
//                 'sort_order' => 2,
//                 'invoice' => $s->invoice_no ?? '',
//                 'description' => 'প্রাথমিক জমা',
//                 'payment_method' => $s->payment_method ?? '',
//                 'tracking_no' => '',
//                 'debit' => 0,
//                 'credit' => $initialPaid,
//                 'products' => collect(),
//             ]);
//         }

//         // ইনভয়েসের বিপরীতে পরবর্তী জমা
//         foreach ($s->receivedPayments as $payment) {
//             $lastTransactions->push([
//                 'date' => $payment->received_date,
//                 'sort_id' => $payment->id,
//                 'sort_order' => 3,
//                 'invoice' => $s->invoice_no ?? '',
//                 'description' => 'ইনভয়েস জমা',
//                 'payment_method' => $payment->received_method ?? '',
//                 'tracking_no' => $payment->tracking_no ?? '',
//                 'debit' => 0,
//                 'credit' => (float) ($payment->amount ?? 0),
//                 'products' => collect(),
//             ]);
//         }
//     }

//     // -----------------------------------------
//     // B. INVOICE-LESS ADVANCE PAYMENTS
//     // -----------------------------------------
//     foreach ($advancePayments as $payment) {

//         $allocatedAmount = round(
//             (float) $payment->allocations->sum('amount'),
//             2
//         );

//         $description = 'অগ্রিম জমা';

//         if ($allocatedAmount > 0) {
//             $description .= ' (বরাদ্দ: '
//                 . number_format($allocatedAmount, 2)
//                 . ')';
//         }

//         $lastTransactions->push([
//             'date' => $payment->received_date,
//             'sort_id' => $payment->id,
//             'sort_order' => 3,
//             'invoice' => '',
//             'description' => $description,
//             'payment_method' => $payment->received_method ?? '',
//             'tracking_no' => $payment->tracking_no ?? '',
//             'debit' => 0,
//             'credit' => (float) ($payment->amount ?? 0),
//             'products' => collect(),
//         ]);
//     }

//     // -----------------------------------------
//     // C. SORT LATEST TRANSACTIONS FIRST
//     // -----------------------------------------
//     $lastTransactions = $lastTransactions
//         ->sort(function ($a, $b) {

//             $dateA = $a['date']
//                 ? (strtotime((string) $a['date']) ?: 0)
//                 : 0;

//             $dateB = $b['date']
//                 ? (strtotime((string) $b['date']) ?: 0)
//                 : 0;

//             if ($dateA !== $dateB) {
//                 return $dateB <=> $dateA;
//             }

//             if ($a['sort_order'] !== $b['sort_order']) {
//                 return $b['sort_order'] <=> $a['sort_order'];
//             }

//             return $b['sort_id'] <=> $a['sort_id'];
//         })
//         ->take(10)
//         ->values();

//     // -----------------------------------------
//     // D. LAST 10 TRANSACTIONS TOTAL
//     // -----------------------------------------
//     $lastTransactionDebit = round(
//         (float) $lastTransactions->sum('debit'),
//         2
//     );

//     $lastTransactionCredit = round(
//         (float) $lastTransactions->sum('credit'),
//         2
//     );

//     $lastTransactionDue = round(
//         $lastTransactionDebit - $lastTransactionCredit,
//         2
//     );

//     // =========================================
//     // 9. BLADE VIEW
//     // =========================================
//     $html = view('sale.partial_payment_pdf', [
//         'sale' => $sale,
//         'companyInfo' => $companyInfo,
//         'discount' => $discount,
//         'receivedTotal' => $receivedTotal,
//         'netTotal' => $netTotal,
//         'totalPaid' => $totalPaid,
//         'currentDue' => $currentDue,
//         'previousDue' => $previousDue,
//         'totalDue' => $totalDue,
//         'customerTotalDue' => $customerTotalDue,
//         'oldProducts' => $oldProducts,
//         'oldTotal' => $oldTotal,
//         'lastTransactions' => $lastTransactions,
//         'lastTransactionDebit' => $lastTransactionDebit,
//         'lastTransactionCredit' => $lastTransactionCredit,
//         'lastTransactionDue' => $lastTransactionDue,
//     ])->render();

//     // =========================================
//     // 10. BANGLA FONT CHECK
//     // =========================================
//     $fontPath = public_path('fonts');
//     $fontFile = $fontPath . '/SolaimanLipi.ttf';

//     if (!file_exists($fontFile)) {
//         throw new \RuntimeException(
//             'SolaimanLipi.ttf ফন্ট পাওয়া যায়নি: ' . $fontFile
//         );
//     }

//     // =========================================
//     // 11. MPDF CONFIGURATION
//     // =========================================
//     $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();

//     $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();

//     $fontDirs = $defaultConfig['fontDir'];
//     $fontData = $defaultFontConfig['fontdata'];

//     $fontData['solaimanlipi'] = [
//         'R' => 'SolaimanLipi.ttf',
//         'useOTL' => 0xFF,
//         'useKashida' => 75,
//     ];

//     $tempDir = storage_path('app/mpdf-temp');

//     if (!is_dir($tempDir)) {
//         mkdir($tempDir, 0755, true);
//     }

//     $mpdf = new \Mpdf\Mpdf([
//         'mode' => 'utf-8',
//         'format' => 'A4',
//         'orientation' => 'P',
//         'autoScriptToLang' => true,
//         'autoLangToFont' => true,
//         'fontDir' => array_merge(
//             $fontDirs,
//             [$fontPath]
//         ),
//         'fontdata' => $fontData,
//         'default_font' => 'solaimanlipi',
//         'default_font_size' => 11,
//         'margin_top' => 10,
//         'margin_bottom' => 10,
//         'margin_left' => 10,
//         'margin_right' => 10,
//         'tempDir' => $tempDir,
//     ]);

//     $mpdf->SetTitle('আংশিক পেমেন্ট / লেজার বিবরণী');

//     $mpdf->SetAuthor(
//         $companyInfo->company_name_bangla
//             ?? $companyInfo->company_name_english
//             ?? 'NTC Inventory'
//     );

//     // =========================================
//     // 12. WRITE HTML
//     // =========================================
//     $mpdf->WriteHTML($html);

//     // =========================================
//     // 13. OUTPUT PDF
//     // =========================================
//     $fileName = 'Partial_Payment_' . $sale->invoice_no . '.pdf';

//     $pdfContent = $mpdf->Output($fileName, 'S');

//     return response($pdfContent, 200, [
//         'Content-Type' => 'application/pdf',
//         'Content-Disposition' =>
//             'inline; filename="' . $fileName . '"',
//     ]);
// }


public function transactionHistory(Request $request)
{
    $search = trim($request->input('search', ''));
    $customerId = $request->input('customer_id');

    $customers = collect();
    $customer = null;
    $transactions = collect();

    // ==========================================
    // 1. CUSTOMER FIND
    // ==========================================
    if ($customerId) {

        $customer = Customer::find($customerId);

        if (!$customer) {
            return redirect()
                ->route('sale.transactionHistory', [
                    'search' => $search,
                ])
                ->with('error', 'নির্বাচিত কাস্টমার পাওয়া যায়নি।');
        }

    } elseif ($search !== '') {

        $customerQuery = Customer::query();

        $customerQuery->where(function ($query) use ($search) {

            $query->where('customer_name', 'LIKE', "%{$search}%")
                ->orWhere('mobile', 'LIKE', "%{$search}%");

            if (is_numeric($search)) {
                $query->orWhere('id', $search);
            }
        });

        $customers = $customerQuery
            ->orderBy('customer_name')
            ->limit(50)
            ->get();

        if ($customers->count() === 1) {
            $customer = $customers->first();
        }
    }

    // ==========================================
    // 2. CUSTOMER TRANSACTION HISTORY
    // ==========================================
    if ($customer) {

        $rows = [];

        // --------------------------------------
        // A. ALL SALES WITH INVOICE PAYMENTS
        // --------------------------------------
        $sales = Sales::with('receivedPayments')
            ->where('customer_id', $customer->id)
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        foreach ($sales as $sale) {

            // Sales Invoice
            $rows[] = [
                'date'           => $sale->sale_date,
                'sort_order'     => 1,
                'sort_id'        => $sale->id,
                'invoice_no'     => $sale->invoice_no,
                'description'    => 'বিক্রয় / Invoice',
                'payment_method' => $sale->payment_method ?? '',
                'tracking_no'    => '',
                'debit'          => (float) $sale->total_amount,
                'credit'         => 0,
            ];

            // Initial Payment
            if ((float) $sale->paid_amount > 0) {

                $rows[] = [
                    'date'           => $sale->sale_date,
                    'sort_order'     => 2,
                    'sort_id'        => $sale->id,
                    'invoice_no'     => $sale->invoice_no,
                    'description'    => 'প্রাথমিক জমা',
                    'payment_method' => $sale->payment_method ?? '',
                    'tracking_no'    => '',
                    'debit'          => 0,
                    'credit'         => (float) $sale->paid_amount,
                ];
            }

            // Invoice-wise Received Payments
            foreach ($sale->receivedPayments as $payment) {

                $rows[] = [
                    'date'           => $payment->received_date,
                    'sort_order'     => 3,
                    'sort_id'        => $payment->id,
                    'invoice_no'     => $sale->invoice_no,
                    'description'    => 'পরবর্তী জমা',
                    'payment_method' => $payment->received_method ?? '',
                    'tracking_no'    => $payment->tracking_no ?? '',
                    'debit'          => 0,
                    'credit'         => (float) $payment->amount,
                ];
            }
        }

        // --------------------------------------
        // B. ONLY INVOICE-LESS ADVANCE PAYMENTS
        // --------------------------------------
        // এখানে শুধু sale_id NULL এমন জমা নেওয়া হচ্ছে।
        // Invoice-wise payment আবার নেওয়া হচ্ছে না।
        $advancePayments = SalesReceived::where(
                'customer_id',
                $customer->id
            )
            ->whereNull('sale_id')
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        foreach ($advancePayments as $payment) {

            $rows[] = [
                'date'           => $payment->received_date,
                'sort_order'     => 3,
                'sort_id'        => $payment->id,
                'invoice_no'     => '',
                'description'    => 'অগ্রিম জমা (Invoice ছাড়া)',
                'payment_method' => $payment->received_method ?? '',
                'tracking_no'    => $payment->tracking_no ?? '',
                'debit'          => 0,
                'credit'         => (float) $payment->amount,
            ];
        }

        // --------------------------------------
        // C. SORT TRANSACTIONS BY DATE
        // --------------------------------------
        usort($rows, function ($a, $b) {

            $dateA = $a['date']
                ? strtotime($a['date'])
                : 0;

            $dateB = $b['date']
                ? strtotime($b['date'])
                : 0;

            if ($dateA !== $dateB) {
                return $dateA <=> $dateB;
            }

            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['sort_id'] <=> $b['sort_id'];
        });

        // --------------------------------------
        // D. RUNNING BALANCE
        // --------------------------------------
        $balance = 0;

        $transactions = collect($rows)->map(function ($row) use (&$balance) {

            $balance += (float) $row['debit'];
            $balance -= (float) $row['credit'];

            $row['balance'] = round($balance, 2);

            return $row;
        });
    }

    // ==========================================
    // 3. TOTAL SUMMARY
    // ==========================================
    $totalSales = round(
        (float) $transactions->sum('debit'),
        2
    );

    $totalReceived = round(
        (float) $transactions->sum('credit'),
        2
    );

    $dueAmount = round(
        $totalSales - $totalReceived,
        2
    );

    // ==========================================
    // 4. RETURN VIEW
    // ==========================================
    return view('sale.transaction-history', compact(
        'search',
        'customers',
        'customer',
        'transactions',
        'totalSales',
        'totalReceived',
        'dueAmount'
    ));
}

    
// public function transactionHistoryPdf($customerId)
// {
//     // ==========================================
//     // 1. COMPANY & CUSTOMER
//     // ==========================================
//     $company = DB::table('company_info')->first();
//     $customer = Customer::findOrFail($customerId);

//     // ==========================================
//     // 2. CUSTOMER ALL SALES
//     // ==========================================
//     $sales = Sales::with('receivedPayments')
//         ->where('customer_id', $customer->id)
//         ->orderBy('sale_date')
//         ->orderBy('id')
//         ->get();

//     $rows = [];

//     // ==========================================
//     // 3. SALES + INITIAL PAYMENT + INVOICE PAYMENT
//     // ==========================================
//     foreach ($sales as $sale) {
//         // --------------------------------------
//         // A. SALES INVOICE
//         // --------------------------------------
//         $rows[] = [
//             'date'           => $sale->sale_date,
//             'sort_order'     => 1,
//             'sort_id'        => $sale->id,
//             'invoice_no'     => $sale->invoice_no ?? '',
//             'description'    => 'বিক্রয়',
//             'payment_method' => $sale->payment_method ?? '',
//             'tracking_no'    => '',
//             'debit'          => (float) ($sale->total_amount ?? 0),
//             'credit'         => 0,
//         ];

//         // --------------------------------------
//         // B. INITIAL PAYMENT
//         // --------------------------------------
//         if ((float) ($sale->paid_amount ?? 0) > 0) {

//             $rows[] = [
//                 'date'           => $sale->sale_date,
//                 'sort_order'     => 2,
//                 'sort_id'        => $sale->id,
//                 'invoice_no'     => $sale->invoice_no ?? '',
//                 'description'    => 'প্রাথমিক জমা',
//                 'payment_method' => $sale->payment_method ?? '',
//                 'tracking_no'    => '',
//                 'debit'          => 0,
//                 'credit'         => (float) $sale->paid_amount,
//             ];
//         }

//         // --------------------------------------
//         // C. INVOICE-WISE RECEIVED PAYMENTS
//         // --------------------------------------
//         foreach ($sale->receivedPayments as $payment) {

//             $rows[] = [
//                 'date'           => $payment->received_date,
//                 'sort_order'     => 3,
//                 'sort_id'        => $payment->id,
//                 'invoice_no'     => $sale->invoice_no ?? '',
//                 'description'    => 'বিক্রয় উত্তর জমা',
//                 'payment_method' => $payment->received_method ?? '',
//                 'tracking_no'    => $payment->tracking_no ?? '',
//                 'debit'          => 0,
//                 'credit'         => (float) ($payment->amount ?? 0),
//             ];
//         }
//     }

//     // ==========================================
//     // 4. ONLY INVOICE-LESS ADVANCE PAYMENTS
//     // ==========================================
//     // Invoice-wise payment এখানে নেওয়া হবে না।
//     // শুধু sale_id NULL এমন জমা দেখানো হবে।

//     $advancePayments = SalesReceived::with('allocations')
//         ->where('customer_id', $customer->id)
//         ->whereNull('sale_id')
//         ->orderBy('received_date')
//         ->orderBy('id')
//         ->get();

//     foreach ($advancePayments as $payment) {

//         // Advance payment-এর কত টাকা Invoice-এ বরাদ্দ হয়েছে
//         $allocatedAmount = round(
//             (float) $payment->allocations->sum('amount'),
//             2
//         );

//         $description = 'পার্সিয়াল জমা';

//         if ($allocatedAmount > 0) {

//             $description .= ' (ইনভয়েসে বরাদ্দ: '
//                 . number_format($allocatedAmount, 2)
//                 . ')';
//         }

//         $rows[] = [
//             'date'           => $payment->received_date,
//             'sort_order'     => 3,
//             'sort_id'        => $payment->id,
//             'invoice_no'     => '',
//             'description'    => $description,
//             'payment_method' => $payment->received_method ?? '',
//             'tracking_no'    => $payment->tracking_no ?? '',
//             'debit'          => 0,
//             'credit'         => (float) ($payment->amount ?? 0),
//         ];
//     }

//     // ==========================================
//     // 5. SORT ALL TRANSACTIONS
//     // ==========================================
//     usort($rows, function ($a, $b) {

//         $dateA = $a['date']
//             ? (strtotime((string) $a['date']) ?: 0)
//             : 0;

//         $dateB = $b['date']
//             ? (strtotime((string) $b['date']) ?: 0)
//             : 0;

//         if ($dateA !== $dateB) {
//             return $dateA <=> $dateB;
//         }

//         if ($a['sort_order'] !== $b['sort_order']) {
//             return $a['sort_order'] <=> $b['sort_order'];
//         }

//         return $a['sort_id'] <=> $b['sort_id'];
//     });

//     $transactions = collect($rows)->values();

//     // ==========================================
//     // 6. RUNNING BALANCE
//     // ==========================================
//     $balance = 0;

//     $transactions = $transactions->map(function ($row) use (&$balance) {

//         $balance += (float) $row['debit'];
//         $balance -= (float) $row['credit'];

//         $row['balance'] = round($balance, 2);

//         return $row;
//     });

//     // ==========================================
//     // 7. TOTAL SUMMARY
//     // ==========================================
//     $totalSales = round(
//         (float) $transactions->sum('debit'),
//         2
//     );

//     $totalReceived = round(
//         (float) $transactions->sum('credit'),
//         2
//     );

//     $dueAmount = round(
//         $totalSales - $totalReceived,
//         2
//     );

//     // ==========================================
//     // 8. REPORT GENERATED DATE
//     // ==========================================
//     $reportGeneratedAt = \Carbon\Carbon::now('Asia/Dhaka')
//         ->format('d-m-Y h:i A');

//     // ==========================================
//     // 9. MPDF TEMP DIRECTORY
//     // ==========================================
//     $tempDir = storage_path('app/mpdf-temp');

//     if (!is_dir($tempDir)) {
//         mkdir($tempDir, 0755, true);
//     }

//     // ==========================================
//     // 10. BANGLA FONT
//     // ==========================================
//     $fontPath = public_path('fonts');

//     $banglaFontPath = $fontPath . '/SolaimanLipi.ttf';

//     if (!file_exists($banglaFontPath)) {
//         throw new \RuntimeException(
//             'SolaimanLipi.ttf ফন্ট পাওয়া যায়নি: ' . $banglaFontPath
//         );
//     }

//     $configVariables = new \Mpdf\Config\ConfigVariables();
//     $fontVariables = new \Mpdf\Config\FontVariables();

//     $defaultConfig = $configVariables->getDefaults();
//     $defaultFontConfig = $fontVariables->getDefaults();

//     // ==========================================
//     // 11. MPDF CONFIGURATION
//     // ==========================================
//     $mpdf = new \Mpdf\Mpdf([
//         'mode' => 'utf-8',
//         'format' => 'A4',
//         'orientation' => 'P',
//         'margin_left' => 10,
//         'margin_right' => 10,
//         'margin_top' => 12,
//         'margin_bottom' => 15,
//         'tempDir' => $tempDir,
//         'fontDir' => array_merge(
//             $defaultConfig['fontDir'],
//             [$fontPath]
//         ),

//         'fontdata' => array_merge(
//             $defaultFontConfig['fontdata'],
//             [
//                 'solaimanlipi' => [
//                     'R' => 'SolaimanLipi.ttf',
//                     'useOTL' => 0xFF,
//                     'useKashida' => 75,
//                 ],
//             ]
//         ),

//         'default_font' => 'solaimanlipi',
//         'autoScriptToLang' => true,
//         'autoLangToFont' => true,
//         'default_font_size' => 11,
//     ]);

//     // ==========================================
//     // 12. PDF TITLE & AUTHOR
//     // ==========================================
//     $mpdf->SetTitle('Customer Transaction History');

//     $mpdf->SetAuthor(
//         $company->company_name_bangla
//             ?? $company->company_name_english
//             ?? 'NTC Inventory'
//     );

//     // ==========================================
//     // 13. RENDER PDF VIEW
//     // ==========================================
//     $html = view(
//         'sale.transaction-history-pdf',
//         compact(
//             'customer',
//             'company',
//             'transactions',
//             'totalSales',
//             'totalReceived',
//             'dueAmount',
//             'reportGeneratedAt'
//         )
//     )->render();

//     $mpdf->WriteHTML($html);

//     // ==========================================
//     // 14. OUTPUT PDF
//     // ==========================================
//     $fileName = 'customer-transaction-' . $customer->id . '.pdf';
//     $pdfContent = $mpdf->Output($fileName, 'S');
//     return response($pdfContent, 200, [
//         'Content-Type' => 'application/pdf',
//         'Content-Disposition' =>
//             'inline; filename="' . $fileName . '"',
//     ]);
// }

public function transactionHistoryPdf($customerId)
{
    // ==========================================
    // 1. COMPANY & CUSTOMER
    // ==========================================
    $company = DB::table('company_info')->first();

    $customer = Customer::findOrFail($customerId);

    // ==========================================
    // 2. CUSTOMER ALL SALES
    // ==========================================
    $sales = Sales::with('receivedPayments')
        ->where('customer_id', $customer->id)
        ->orderBy('sale_date')
        ->orderBy('id')
        ->get();

    $rows = [];

    // ==========================================
    // 3. SALES + INITIAL PAYMENT + INVOICE PAYMENT
    // ==========================================
    foreach ($sales as $sale) {

        // A. SALES INVOICE
        $rows[] = [
            'date'           => $sale->sale_date,
            'sort_order'     => 1,
            'sort_id'        => $sale->id,
            'invoice_no'     => $sale->invoice_no ?? '',
            'description'    => 'বিক্রয়',
            'payment_method' => $sale->payment_method ?? '',
            'tracking_no'    => '',
            'debit'          => (float) ($sale->total_amount ?? 0),
            'credit'         => 0,
        ];

        // B. INITIAL PAYMENT
        if ((float) ($sale->paid_amount ?? 0) > 0) {

            $rows[] = [
                'date'           => $sale->sale_date,
                'sort_order'     => 2,
                'sort_id'        => $sale->id,
                'invoice_no'     => $sale->invoice_no ?? '',
                'description'    => 'প্রাথমিক জমা',
                'payment_method' => $sale->payment_method ?? '',
                'tracking_no'    => '',
                'debit'          => 0,
                'credit'         => (float) $sale->paid_amount,
            ];
        }

        // C. INVOICE-WISE RECEIVED PAYMENTS
        foreach ($sale->receivedPayments as $payment) {

            $rows[] = [
                'date'           => $payment->received_date,
                'sort_order'     => 3,
                'sort_id'        => $payment->id,
                'invoice_no'     => $sale->invoice_no ?? '',
                'description'    => 'বিক্রয় উত্তর জমা',
                'payment_method' => $payment->received_method ?? '',
                'tracking_no'    => $payment->tracking_no ?? '',
                'debit'          => 0,
                'credit'         => (float) ($payment->amount ?? 0),
            ];
        }
    }

    // ==========================================
    // 4. INVOICE-LESS ADVANCE PAYMENTS
    // ==========================================
    $advancePayments = SalesReceived::with('allocations')
        ->where('customer_id', $customer->id)
        ->whereNull('sale_id')
        ->orderBy('received_date')
        ->orderBy('id')
        ->get();

    foreach ($advancePayments as $payment) {

        $allocatedAmount = round(
            (float) $payment->allocations->sum('amount'),
            2
        );

        $description = 'পার্সিয়াল জমা';

        if ($allocatedAmount > 0) {
            $description .= ' (ইনভয়েসে বরাদ্দ: '
                . number_format($allocatedAmount, 2)
                . ')';
        }

        $rows[] = [
            'date'           => $payment->received_date,
            'sort_order'     => 3,
            'sort_id'        => $payment->id,
            'invoice_no'     => '',
            'description'    => $description,
            'payment_method' => $payment->received_method ?? '',
            'tracking_no'    => $payment->tracking_no ?? '',
            'debit'          => 0,
            'credit'         => (float) ($payment->amount ?? 0),
        ];
    }

    // ==========================================
    // 5. SORT TRANSACTIONS
    // ==========================================
    usort($rows, function ($a, $b) {

        $dateA = $a['date']
            ? (strtotime((string) $a['date']) ?: 0)
            : 0;

        $dateB = $b['date']
            ? (strtotime((string) $b['date']) ?: 0)
            : 0;

        if ($dateA !== $dateB) {
            return $dateA <=> $dateB;
        }

        if ($a['sort_order'] !== $b['sort_order']) {
            return $a['sort_order'] <=> $b['sort_order'];
        }

        return $a['sort_id'] <=> $b['sort_id'];
    });

    $transactions = collect($rows)->values();

    // ==========================================
    // 6. RUNNING BALANCE
    // ==========================================
    $balance = 0;

    $transactions = $transactions->map(function ($row) use (&$balance) {

        $balance += (float) $row['debit'];
        $balance -= (float) $row['credit'];

        $row['balance'] = round($balance, 2);

        return $row;
    });

    // ==========================================
    // 7. TOTAL SUMMARY
    // ==========================================
    $totalSales = round(
        (float) $transactions->sum('debit'),
        2
    );

    $totalReceived = round(
        (float) $transactions->sum('credit'),
        2
    );

    $dueAmount = round(
        $totalSales - $totalReceived,
        2
    );

    // ==========================================
    // 8. REPORT GENERATED DATE
    // ==========================================
    $reportGeneratedAt = Carbon::now('Asia/Dhaka')
        ->format('d-m-Y h:i A');

    // ==========================================
    // 9. MPDF TEMP DIRECTORY
    // ==========================================
    $tempDir = storage_path('app/mpdf-temp');

    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true);
    }

    // ==========================================
    // 10. BANGLA FONT VALIDATION
    // ==========================================
    $fontPath = public_path('fonts');

    $banglaFontPath = $fontPath . '/SolaimanLipi.ttf';

    if (!file_exists($banglaFontPath)) {
        throw new \RuntimeException(
            'SolaimanLipi.ttf ফন্ট পাওয়া যায়নি: ' . $banglaFontPath
        );
    }

    // ==========================================
    // 11. MPDF FONT CONFIGURATION
    // ==========================================
    $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();

    $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();

    $fontDirs = $defaultConfig['fontDir'];

    $fontData = $defaultFontConfig['fontdata'];

    // বাংলা OpenType font configuration
    $fontData['solaimanlipi'] = [
        'R' => 'SolaimanLipi.ttf',
        'useOTL' => 0xFF,
        'useKashida' => 75,
    ];

    // ==========================================
    // 12. CREATE MPDF
    // ==========================================
    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'orientation' => 'P',

        'margin_left' => 10,
        'margin_right' => 10,
        'margin_top' => 12,
        'margin_bottom' => 15,

        'tempDir' => $tempDir,

        'fontDir' => array_merge(
            $fontDirs,
            [$fontPath]
        ),

        'fontdata' => $fontData,

        'default_font' => 'solaimanlipi',

        'autoScriptToLang' => true,
        'autoLangToFont' => true,

        'default_font_size' => 11,
    ]);

    // ==========================================
    // 13. PDF METADATA
    // ==========================================
    $mpdf->SetTitle('কাস্টমার লেনদেন বিবরণী');

    $mpdf->SetAuthor(
        $company->company_name_bangla
            ?? $company->company_name_english
            ?? 'NTC Inventory'
    );

    // ==========================================
    // 14. RENDER PDF VIEW
    // ==========================================
    $html = view(
        'sale.transaction-history-pdf',
        compact(
            'customer',
            'company',
            'transactions',
            'totalSales',
            'totalReceived',
            'dueAmount',
            'reportGeneratedAt'
        )
    )->render();

    $mpdf->WriteHTML($html);

    // ==========================================
    // 15. OUTPUT PDF
    // ==========================================
    $fileName = 'customer-transaction-' . $customer->id . '.pdf';

    $pdfContent = $mpdf->Output($fileName, 'S');

    return response($pdfContent, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' =>
            'inline; filename="' . $fileName . '"',
    ]);
}



}