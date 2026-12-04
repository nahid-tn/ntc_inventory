<?php

namespace App\Http\Controllers;

use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\ProductReplacement;
use App\Models\SaleDetail;
use App\Models\Sales;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class ProductReplacementController extends Controller
{
    public function index()
    {
        $replacements = ProductReplacement::with([
            'sale',
            'customer',
            'oldProduct',
            'newProduct',
        ])
        ->orderBy('replaceMent_date', 'desc')
        ->paginate(10);

        return view('replacement.index', compact('replacements'));
    }

    public function view($id)
    {
        $replacement = ProductReplacement::with([
            'sale.customer',
            'oldProduct',
            'newProduct'
        ])->findOrFail($id);

        // Old Sale Detail
        $oldSaleDetail = null;

        if ($replacement->sale_id && $replacement->old_product_id) {

            $oldSaleDetail = SaleDetail::with('product')
                ->where('sale_id', $replacement->sale_id)
                ->where('product_id', $replacement->old_product_id)
                ->first();
        }

        return view('replacement.view', compact(
            'replacement',
            'oldSaleDetail'
        ));
    }

    public function create()
    {
        $sales = Sales::with(['details.product', 'customer'])->latest()->get();
        $units = Unit::all();
        return view('replacement.create', compact('sales', 'units'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);

        try {
            DB::transaction(function () use ($data) {
                $this->ensureSaleContainsProduct($data['sale_id'], $data['old_product_id'], (int)$data['qty']);

                $alreadyActive = ProductReplacement::where('sale_id', $data['sale_id'])
                    ->where('is_active', true)->exists();
                if ($alreadyActive) {
                    throw new \RuntimeException('এই Sales Invoice-এ একটি Active Replacement আছে। আগে সেটি Edit/Cancel করুন।');
                }

                $products = Product::whereIn('id', array_unique([$data['old_product_id'], $data['new_product_id']]))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                $old = $products->get($data['old_product_id']);
                $new = $products->get($data['new_product_id']);
                if (!$old || !$new) {
                    throw new \RuntimeException('নির্বাচিত পণ্য পাওয়া যায়নি।');
                }

                if ($old->id !== $new->id && (float)$new->stock < (float)$data['qty']) {
                    throw new \RuntimeException('Replacement পণ্যের পর্যাপ্ত Stock নেই।');
                }

                // Customer's returned product comes back; replacement product goes out.
                if ($old->id === $new->id) {
                    // Same product: incoming and outgoing quantity cancel each other.
                } else {
                    $old->stock = (float)$old->stock + (float)$data['qty'];
                    $new->stock = (float)$new->stock - (float)$data['qty'];
                    $old->save();
                    $new->save();
                }

                ProductReplacement::create([
                    'sale_id' => $data['sale_id'],
                    'old_product_id' => $data['old_product_id'],
                    'new_product_id' => $data['new_product_id'],
                    'qty' => $data['qty'],
                    'unit' => $data['unit'] ?? null,
                    'price' => $data['price'],
                    'total' => (float)$data['qty'] * (float)$data['price'],
                    'replaceMent_date' => $data['replaceMent_date'],
                    'body_date' => $data['body_date'],
                    'replaceMent_fee' => $data['replaceMent_fee'] ?? 0,
                    'is_active' => true,
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('replacement.index')->with('success', 'Replacement সফলভাবে সম্পন্ন হয়েছে।');
    }

    public function edit($id)
    {
        $replacement = ProductReplacement::findOrFail($id);
        $sales = Sales::with('customer')->latest()->get();
        $products = Product::orderBy('product_name')->get();
        $units = Unit::all();

        return view('replacement.edit', compact('replacement', 'sales', 'products', 'units'));
    }

    public function update(Request $request, $id)
    {
        $data = $this->validatedData($request);
        $replacement = ProductReplacement::findOrFail($id);

        try {
            DB::transaction(function () use ($data, $replacement) {
                $replacement = ProductReplacement::whereKey($replacement->id)->lockForUpdate()->firstOrFail();
                $this->ensureSaleContainsProduct($data['sale_id'], $data['old_product_id'], (int)$data['qty']);

                $duplicate = ProductReplacement::where('sale_id', $data['sale_id'])
                    ->where('is_active', true)->where('id', '<>', $replacement->id)->exists();
                if ($duplicate) {
                    throw new \RuntimeException('এই Sales Invoice-এ অন্য একটি Active Replacement রয়েছে।');
                }

                $ids = array_unique([
                    (int)$replacement->old_product_id,
                    (int)$replacement->new_product_id,
                    (int)$data['old_product_id'],
                    (int)$data['new_product_id'],
                ]);
                $products = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                // Reverse old replacement stock movement.
                $previousOld = $products->get($replacement->old_product_id);
                $previousNew = $products->get($replacement->new_product_id);
                if (!$previousOld || !$previousNew) {
                    throw new \RuntimeException('আগের Replacement-এর পণ্য পাওয়া যায়নি; Stock নিরাপদে Update করা যাচ্ছে না।');
                }
                if ($previousOld->id !== $previousNew->id) {
                    $previousOld->stock = (float)$previousOld->stock - (float)$replacement->qty;
                    $previousNew->stock = (float)$previousNew->stock + (float)$replacement->qty;
                    if ((float)$previousOld->stock < 0) {
                        throw new \RuntimeException('আগের Replacement Reverse করলে পুরাতন পণ্যের Stock ঋণাত্মক হবে। আগে Stock যাচাই করুন।');
                    }
                    $previousOld->save();
                    $previousNew->save();
                }

                // Apply new replacement movement.
                $newOld = $products->get($data['old_product_id']);
                $newProduct = $products->get($data['new_product_id']);
                if (!$newOld || !$newProduct) {
                    throw new \RuntimeException('নির্বাচিত পণ্য পাওয়া যায়নি।');
                }
                if ($newOld->id !== $newProduct->id) {
                    if ((float)$newProduct->stock < (float)$data['qty']) {
                        throw new \RuntimeException('Replacement পণ্যের পর্যাপ্ত Stock নেই।');
                    }
                    $newOld->stock = (float)$newOld->stock + (float)$data['qty'];
                    $newProduct->stock = (float)$newProduct->stock - (float)$data['qty'];
                    $newOld->save();
                    $newProduct->save();
                }

                $replacement->update([
                    'sale_id' => $data['sale_id'],
                    'old_product_id' => $data['old_product_id'],
                    'new_product_id' => $data['new_product_id'],
                    'qty' => $data['qty'],
                    'unit' => $data['unit'] ?? null,
                    'price' => $data['price'],
                    'total' => (float)$data['qty'] * (float)$data['price'],
                    'replaceMent_date' => $data['replaceMent_date'],
                    'body_date' => $data['body_date'],
                    'replaceMent_fee' => $data['replaceMent_fee'] ?? 0,
                    'is_active' => true,
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('replacement.index')->with('success', 'Replacement Update হয়েছে।');
    }

    public function destroy($id)
    {
        $replacement = ProductReplacement::findOrFail($id);

        try {
            DB::transaction(function () use ($replacement) {
                $row = ProductReplacement::whereKey($replacement->id)->lockForUpdate()->firstOrFail();
                if ($row->is_active) {
                    $products = Product::whereIn('id', array_unique([$row->old_product_id, $row->new_product_id]))
                        ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $old = $products->get($row->old_product_id);
                    $new = $products->get($row->new_product_id);
                    if (!$old || !$new) {
                        throw new \RuntimeException('Replacement-এর পণ্য পাওয়া যায়নি; Stock Reverse করা যায়নি।');
                    }
                    if ($old->id !== $new->id) {
                        $old->stock = (float)$old->stock - (float)$row->qty;
                        $new->stock = (float)$new->stock + (float)$row->qty;
                        if ((float)$old->stock < 0) {
                            throw new \RuntimeException('Replacement Reverse করলে Stock ঋণাত্মক হবে। আগে Stock যাচাই করুন।');
                        }
                        $old->save();
                        $new->save();
                    }
                }
                $row->delete();
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('replacement.index')->with('success', 'Replacement Delete এবং Stock Reverse হয়েছে।');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'old_product_id' => ['required', 'integer', 'exists:products,id'],
            'new_product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'replaceMent_date' => ['required', 'date'],
            'body_date' => ['required', 'date'],
            'replaceMent_fee' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function ensureSaleContainsProduct(int $saleId, int $productId, int $qty): void
    {
        $soldQty = (float)SaleDetail::where('sale_id', $saleId)
            ->where('product_id', $productId)->sum('qty');
        if ($soldQty <= 0) {
            throw new \RuntimeException('নির্বাচিত পুরাতন পণ্যটি এই Invoice-এ বিক্রি হয়নি।');
        }
        if ($qty > $soldQty) {
            throw new \RuntimeException('Replacement Quantity বিক্রিত Quantity-এর বেশি হতে পারবে না।');
        }
    }

    public function saleProducts(Sales $sale)
    {
        return response()->json($sale->details()->with('product')->get()->map(function ($detail) {
            if (!$detail->product) return null;
            return [
                'id' => $detail->product->id,
                'name' => $detail->product->product_name,
                'stock' => $detail->product->stock,
                'qty' => $detail->qty,
                'price' => $detail->price,
            ];
        })->filter()->values());
    }

    public function getOldProducts($sale_id)
    {
        $sale = Sales::with('details.product')->find($sale_id);
        if (!$sale) return response()->json([]);

        return response()->json($sale->details->map(function ($detail) {
            if (!$detail->product) return null;
            return [
                'id' => $detail->product->id,
                'name' => $detail->product->product_name,
                'qty' => $detail->qty,
                'stock' => $detail->product->stock,
                'price' => $detail->price,
            ];
        })->filter()->values());
    }

    public function autocomplete(Request $request)
    {
        $term = trim((string)$request->get('term', ''));
        $sales = Sales::with('customer')
            ->where(function ($q) use ($term) {
                $q->where('invoice_no', 'LIKE', "%{$term}%")
                    ->orWhereHas('customer', function ($customer) use ($term) {
                        $customer->where('customer_name', 'LIKE', "%{$term}%");
                    });
            })->limit(10)->get();

        return response()->json($sales->map(function ($sale) {
            return [
                'id' => $sale->id,
                'label' => 'Invoice: ' . $sale->invoice_no . ' | Date: ' . $sale->sale_date . ' | Customer: ' . ($sale->customer->customer_name ?? ''),
                'value' => $sale->invoice_no,
            ];
        }));
    }

    public function invoicePdf($id)
    {
        $replacement = ProductReplacement::with(['sale.customer', 'oldProduct', 'newProduct'])->findOrFail($id);
        $oldSaleDetail = SaleDetail::with('product')->where('sale_id', $replacement->sale_id)
            ->where('product_id', $replacement->old_product_id)->first();
        $companyInfo = CompanyInfo::first();

        $html = view('replacement.invoice_pdf', compact('replacement', 'oldSaleDetail', 'companyInfo'))->render();
        $mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans']);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('replacement_invoice_' . $replacement->id . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
    }
}
