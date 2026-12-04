<?php

namespace App\Http\Controllers;

use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\ProductReplacement;
use App\Models\SaleDetail;
use App\Models\Sales;
use App\Models\Unit;
use Illuminate\Http\Request;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class ProductReplacementController extends Controller
{
    public function index()
    {
        $replacements = ProductReplacement::with([
            'customer',
            'sale.customer',
            'saleDetail',
            'oldProduct',
            'newProduct',
        ])
        ->latest()
        ->paginate(15);

        return view('replacement.index', compact('replacements'));
    }

    public function create()
    {
        $units = Unit::all();
        return view('replacement.create', compact('units'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'sale_detail_id' => ['required', 'integer', 'exists:sale_details,id'],
            'new_product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'replaceMent_date' => ['required', 'date'],
            'body_date' => ['nullable', 'date'],
            'replaceMent_fee' => ['required', 'numeric', 'min:0'],
            'received_replacement_fee' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);

        try {
            $replacement = DB::transaction(function () use ($data) {
                $sale = Sales::whereKey($data['sale_id'])->lockForUpdate()->firstOrFail();
                $detail = SaleDetail::whereKey($data['sale_detail_id'])
                    ->where('sale_id', $sale->id)->lockForUpdate()->firstOrFail();

                $qty = (float) $data['qty'];
                $alreadyReplaced = (float) ProductReplacement::where('sale_detail_id', $detail->id)
                    ->where('is_active', true)->sum('old_qty');
                $availableSoldQty = (float) $detail->qty - $alreadyReplaced;
                if ($qty > $availableSoldQty) {
                    throw new \RuntimeException('এই Invoice Item-এর অবশিষ্ট Replacement Quantity মাত্র ' . $availableSoldQty . '।');
                }

                $oldId = (int) $detail->product_id;
                $newId = (int) $data['new_product_id'];
                $ids = array_values(array_unique([$oldId, $newId]));
                $products = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $old = $products->get($oldId);
                $new = $products->get($newId);
                if (!$old || !$new) throw new \RuntimeException('পুরাতন বা নতুন পণ্য পাওয়া যায়নি।');
                if ($newId !== $oldId && (float) $new->stock < $qty) {
                    throw new \RuntimeException('নতুন পণ্যের পর্যাপ্ত Stock নেই।');
                }

                $oldPrice = (float) $detail->price;
                $oldTotal = round($oldPrice * $qty, 2);
                $newPrice = (float) $data['price'];
                $newTotal = round($newPrice * $qty, 2);
                $priceDifference = round($newTotal - $oldTotal, 2);
                $fee = (float) $data['replaceMent_fee'];
                // Customer adjustment is price difference PLUS service fee.
                $adjustment = round($priceDifference + $fee, 2);
                $received = (float) ($data['received_replacement_fee'] ?? 0);
                if ($received > max($adjustment, 0)) {
                    throw new \RuntimeException('প্রাপ্ত টাকা মোট অতিরিক্ত প্রাপ্যের বেশি হতে পারবে না।');
                }
                $due = max(round($adjustment - $received, 2), 0);
                $credit = max(round(-$adjustment, 2), 0);

                // Inventory: returned old product in; replacement product out.
                if ($oldId !== $newId) {
                    $old->stock = (float) $old->stock + $qty;
                    $new->stock = (float) $new->stock - $qty;
                    $old->save();
                    $new->save();
                }

                return ProductReplacement::create([
                    'sale_id' => $sale->id,
                    'sale_detail_id' => $detail->id,
                    'old_product_id' => $oldId,
                    'new_product_id' => $newId,
                    'qty' => $qty,
                    'old_qty' => $qty,
                    'old_price' => $oldPrice,
                    'old_total' => $oldTotal,
                    'unit' => $data['unit'] ?? $detail->unit,
                    'price' => $newPrice,
                    'total' => $newTotal,
                    'replaceMent_date' => $data['replaceMent_date'],
                    'body_date' => $data['body_date'] ?? $data['replaceMent_date'],
                    'replaceMent_fee' => $fee,
                    'price_difference' => $priceDifference,
                    'adjustment_total' => $adjustment,
                    'received_amount' => $received,
                    'due_amount' => $due,
                    'customer_credit' => $credit,
                    'due_date' => $data['due_date'] ?? null,
                    'is_active' => true,
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('replacement.view', $replacement->id)
            ->with('success', 'Replacement সংরক্ষিত হয়েছে। মূল Sales Invoice অপরিবর্তিত আছে।');
    }

    // public function view($id)
    // {
    //     $replacement = ProductReplacement::with(['sale.customer', 'saleDetail', 'oldProduct', 'newProduct'])->findOrFail($id);
    //     $oldSaleDetail = $replacement->saleDetail ?: SaleDetail::with('product')->where('sale_id', $replacement->sale_id)->where('product_id', $replacement->old_product_id)->first();
    //     return view('replacement.view', compact('replacement', 'oldSaleDetail'));
    // }


    public function view($id)
    {
        $replacement = ProductReplacement::with([
            'sale.customer',
            'saleDetail',
            'oldProduct',
            'newProduct',
        ])->findOrFail($id);

        $oldSaleDetail = $replacement->saleDetail
            ?: SaleDetail::with('product')
                ->where('sale_id', $replacement->sale_id)
                ->where('product_id', $replacement->old_product_id)
                ->first();

        $companyInfo = CompanyInfo::first();

        return view('replacement.view', compact(
            'replacement',
            'oldSaleDetail',
            'companyInfo'
        ));
    }


    public function edit($id)
    {
        return redirect()->route('replacement.view', $id)
            ->with('error', 'Linked Replacement-এর হিসাব নিরাপদ রাখতে Edit সরাসরি বন্ধ রাখা হয়েছে। ভুল হলে আগে Delete/Reverse করে নতুন Replacement তৈরি করুন।');
    }

    public function update(Request $request, $id)
    {
        return back()->with('error', 'Linked Replacement Update এই সংস্করণে বন্ধ। Stock ও Adjustment নিরাপদ রাখতে Delete/Reverse করে নতুন Replacement তৈরি করুন।');
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $row = ProductReplacement::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($row->is_active) {
                    $products = Product::whereIn('id', [$row->old_product_id, $row->new_product_id])
                        ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $old = $products->get($row->old_product_id);
                    $new = $products->get($row->new_product_id);
                    if (!$old || !$new) throw new \RuntimeException('Replacement Product পাওয়া যায়নি।');
                    if ($old->id !== $new->id) {
                        if ((float) $old->stock < (float) $row->old_qty) {
                            throw new \RuntimeException('Reverse করার জন্য নতুন পণ্যের পর্যাপ্ত Stock নেই।');
                        }
                        $old->stock = (float) $old->stock - (float) $row->old_qty;
                        $new->stock = (float) $new->stock + (float) $row->qty;
                        $old->save(); $new->save();
                    }
                }
                $row->delete();
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('replacement.index')->with('success', 'Replacement মুছে Stock Reverse করা হয়েছে।');
    }

    public function getOldProducts($sale_id)
    {
        $sale = Sales::with('details.product')->find($sale_id);
        if (!$sale) return response()->json([]);
        $details = $sale->details->map(function ($detail) {
            $used = (float) ProductReplacement::where('sale_detail_id', $detail->id)
                ->where('is_active', true)->sum('old_qty');
            $available = max((float) $detail->qty - $used, 0);
            if (!$detail->product || $available <= 0) return null;
            return [
                'sale_detail_id' => $detail->id,
                'id' => $detail->product_id,
                'name' => $detail->product->product_name,
                'qty' => $detail->qty,
                'available_qty' => $available,
                'stock' => $detail->product->stock,
                'price' => $detail->price,
                'unit' => $detail->unit,
            ];
        })->filter()->values();
        return response()->json($details);
    }

    public function autocomplete(Request $request)
    {
        $term = trim((string) $request->get('term', ''));
        $sales = Sales::with('customer')->where('invoice_no', 'LIKE', "%{$term}%")
            ->orWhereHas('customer', fn($q) => $q->where('customer_name', 'LIKE', "%{$term}%"))
            ->latest()->limit(15)->get();
        return response()->json($sales->map(fn($sale) => [
            'id' => $sale->id,
            'label' => 'Invoice: '.$sale->invoice_no.' | Date: '.$sale->sale_date.' | Customer: '.($sale->customer->customer_name ?? ''),
            'value' => $sale->invoice_no,
            'invoice_no' => $sale->invoice_no,
            'sale_date' => (string) $sale->sale_date,
            'customer_name' => $sale->customer->customer_name ?? '',
        ]));
    }

    // public function invoicePdf($id)
    // {
    //     $replacement = ProductReplacement::with(['sale.customer', 'saleDetail', 'oldProduct', 'newProduct'])->findOrFail($id);
    //     $oldSaleDetail = $replacement->saleDetail ?: SaleDetail::with('product')->where('sale_id', $replacement->sale_id)->where('product_id', $replacement->old_product_id)->first();
    //     $companyInfo = CompanyInfo::first();
    //     $html = view('replacement.invoice_pdf', compact('replacement', 'oldSaleDetail', 'companyInfo'))->render();
    //     $mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans']);
    //     $mpdf->WriteHTML($html);
    //     return $mpdf->Output('replacement_invoice_'.$replacement->id.'.pdf', \Mpdf\Output\Destination::DOWNLOAD);
    // }

    

public function invoicePdf($id)
{
    $replacement = ProductReplacement::with([
        'sale.customer',
        'saleDetail.product',
        'oldProduct',
        'newProduct',
    ])->findOrFail($id);

    $oldSaleDetail = $replacement->saleDetail;

    if (!$oldSaleDetail && $replacement->sale_id && $replacement->old_product_id) {
        $oldSaleDetail = SaleDetail::with('product')
            ->where('sale_id', $replacement->sale_id)
            ->where('product_id', $replacement->old_product_id)
            ->first();
    }

    $companyInfo = CompanyInfo::first();

    $html = view('replacement.invoice_pdf', compact(
        'replacement',
        'oldSaleDetail',
        'companyInfo'
    ))->render();

    // mPDF-এর Default Font Configuration
    $defaultConfig = (new ConfigVariables())->getDefaults();
    $fontDirs = $defaultConfig['fontDir'];

    $defaultFontConfig = (new FontVariables())->getDefaults();
    $fontData = $defaultFontConfig['fontdata'];

    // Custom Bangla Font Configuration
    $mpdf = new Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',

        'fontDir' => array_merge($fontDirs, [
            storage_path('fonts'),
        ]),

        'fontdata' => $fontData + [
            'solaimanlipi' => [
                'R' => 'SolaimanLipi.ttf',
                'useOTL' => 0xFF,
                'useKashida' => 75,
            ],
        ],

        'default_font' => 'solaimanlipi',

        'margin_left' => 12,
        'margin_right' => 12,
        'margin_top' => 12,
        'margin_bottom' => 12,

        'tempDir' => storage_path('app/mpdf-temp'),
    ]);

    $mpdf->autoScriptToLang = true;
    $mpdf->autoLangToFont = true;

    $mpdf->WriteHTML($html);

    return $mpdf->Output(
        'replacement_invoice_' . $replacement->id . '.pdf',
        \Mpdf\Output\Destination::DOWNLOAD
    );
}


}
