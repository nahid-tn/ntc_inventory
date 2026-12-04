<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sales;
use App\Models\SalesReceived;
use App\Models\PaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerPaymentController extends Controller
{
    /**
     * Customer Payment List
     */
    public function index(Request $request)
    {
        $query = SalesReceived::with([
            'customer',
            'sale',
            'allocations',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Search: Customer Name / Mobile Only
        |--------------------------------------------------------------------------
        */
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->whereHas('customer', function ($customerQuery) use ($search) {
                $customerQuery->where('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('mobile', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('received_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('received_date', '<=', $request->to_date);
        }

        /*
        |--------------------------------------------------------------------------
        | Payment List
        |--------------------------------------------------------------------------
        */
        $payments = (clone $query)
            ->latest('received_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Total Received
        |--------------------------------------------------------------------------
        */
        $totalReceived = (float) (clone $query)->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | Unallocated Customer Advance
        |--------------------------------------------------------------------------
        | sale_id NULL হলে সেটি Customer Advance।
        | Advance-এর কিছু অংশ Invoice-এ বরাদ্দ থাকলে শুধু অবশিষ্ট অংশ গণনা হবে।
        |--------------------------------------------------------------------------
        */
        $advancePayments = (clone $query)
            ->whereNull('sale_id')
            ->withSum('allocations as allocated_amount', 'amount')
            ->get();

        $unallocatedAdvance = $advancePayments->sum(function ($payment) {
            $allocated = (float) ($payment->allocated_amount ?? 0);

            return max(0, (float) $payment->amount - $allocated);
        });

        return view('customer_payment.index', compact(
            'payments',
            'totalReceived',
            'unallocatedAdvance'
        ));
    }


    /**
     * Create Payment Form
     */
    public function create()
    {
        return view('customer_payment.create');
    }


    /**
     * Store Payment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'sale_id'         => 'nullable|exists:sales,id',
            'amount'          => 'required|numeric|min:0.01',
            'received_date'   => 'required|date',
            'received_method' => 'required|in:Cash,Cheque,Bank,Mobile Banking',
            'tracking_no'     => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated) {

            $sale = null;

            /*
            |--------------------------------------------------------------------------
            | Validate Selected Invoice
            |--------------------------------------------------------------------------
            */
            if (!empty($validated['sale_id'])) {
                $sale = Sales::where('id', $validated['sale_id'])
                    ->where('customer_id', $validated['customer_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            /*
            |--------------------------------------------------------------------------
            | Save Payment
            |--------------------------------------------------------------------------
            | sale_id না থাকলে এটি Customer Advance হিসেবে থাকবে।
            |--------------------------------------------------------------------------
            */
            SalesReceived::create([
                'customer_id'     => $validated['customer_id'],
                'sale_id'         => $validated['sale_id'] ?? null,
                'received_date'   => $validated['received_date'],
                'amount'          => $validated['amount'],
                'received_method' => $validated['received_method'],
                'payment_type'    => 'Partial Payment',
                'tracking_no'     => $validated['tracking_no'] ?? null,
            ]);

            if ($sale) {
                $this->syncSaleDue($sale->id);
            }
        });

        return redirect()
            ->route('customer-payment.index')
            ->with('success', 'Customer payment received successfully.');
    }


    /**
     * Edit Payment
     */
    public function edit($id)
    {
        $payment = SalesReceived::with([
            'customer',
            'sale',
            'allocations.sale',
        ])->findOrFail($id);

        return view('customer_payment.edit', compact('payment'));
    }


    /**
     * Update Payment
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'sale_id'         => 'nullable|exists:sales,id',
            'amount'          => 'required|numeric|min:0.01',
            'received_date'   => 'required|date',
            'received_method' => 'required|in:Cash,Cheque,Bank,Mobile Banking',
            'tracking_no'     => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated, $id) {

            $payment = SalesReceived::with('allocations')
                ->lockForUpdate()
                ->findOrFail($id);

            $oldSaleId = $payment->sale_id;

            /*
            |--------------------------------------------------------------------------
            | Existing Allocation Check
            |--------------------------------------------------------------------------
            */
            $allocatedAmount = (float) $payment->allocations->sum('amount');

            if ($allocatedAmount > (float) $validated['amount']) {
                throw ValidationException::withMessages([
                    'amount' => 'এই জমার টাকার মধ্যে '
                        . number_format($allocatedAmount, 2)
                        . ' টাকা ইতোমধ্যে Invoice-এ বরাদ্দ করা আছে। এর চেয়ে কম Amount দেওয়া যাবে না।',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Allocation থাকা অবস্থায় Customer পরিবর্তন নিষিদ্ধ
            |--------------------------------------------------------------------------
            */
            if (
                $payment->allocations->isNotEmpty()
                && (int) $payment->customer_id !== (int) $validated['customer_id']
            ) {
                throw ValidationException::withMessages([
                    'customer_id' => 'এই Payment-এর টাকা Invoice-এ বরাদ্দ করা আছে। তাই Customer পরিবর্তন করা যাবে না।',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Allocation থাকা অবস্থায় সরাসরি Invoice Link নিষিদ্ধ
            |--------------------------------------------------------------------------
            */
            if (
                $payment->allocations->isNotEmpty()
                && !empty($validated['sale_id'])
            ) {
                throw ValidationException::withMessages([
                    'sale_id' => 'এই Payment ইতোমধ্যে এক বা একাধিক Invoice-এ বরাদ্দ করা আছে। সরাসরি অন্য Invoice নির্বাচন করা যাবে না।',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Validate New Invoice
            |--------------------------------------------------------------------------
            */
            $newSale = null;

            if (!empty($validated['sale_id'])) {
                $newSale = Sales::where('id', $validated['sale_id'])
                    ->where('customer_id', $validated['customer_id'])
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            /*
            |--------------------------------------------------------------------------
            | Update Payment
            |--------------------------------------------------------------------------
            */
            $payment->update([
                'customer_id'     => $validated['customer_id'],
                'sale_id'         => $validated['sale_id'] ?? null,
                'received_date'   => $validated['received_date'],
                'amount'          => $validated['amount'],
                'received_method' => $validated['received_method'],
                'tracking_no'     => $validated['tracking_no'] ?? null,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Recalculate Old and New Invoice
            |--------------------------------------------------------------------------
            */
            if ($oldSaleId) {
                $this->syncSaleDue($oldSaleId);
            }

            if ($newSale && $newSale->id != $oldSaleId) {
                $this->syncSaleDue($newSale->id);
            }
        });

        return redirect()
            ->route('customer-payment.index')
            ->with('success', 'Customer payment updated successfully.');
    }


    /**
     * Delete Payment
     */
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {

            $payment = SalesReceived::with('allocations')
                ->lockForUpdate()
                ->findOrFail($id);

            /*
            |--------------------------------------------------------------------------
            | Collect Affected Invoice IDs
            |--------------------------------------------------------------------------
            */
            $saleIds = $payment->allocations
                ->pluck('sale_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            if ($payment->sale_id) {
                $saleIds[] = $payment->sale_id;
            }

            $saleIds = array_unique($saleIds);

            /*
            |--------------------------------------------------------------------------
            | Delete Allocations
            |--------------------------------------------------------------------------
            */
            $payment->allocations()->delete();

            /*
            |--------------------------------------------------------------------------
            | Delete Payment
            |--------------------------------------------------------------------------
            */
            $payment->delete();

            /*
            |--------------------------------------------------------------------------
            | Recalculate All Affected Invoices
            |--------------------------------------------------------------------------
            */
            foreach ($saleIds as $saleId) {
                $this->syncSaleDue((int) $saleId);
            }
        });

        return redirect()
            ->route('customer-payment.index')
            ->with('success', 'Customer payment deleted successfully.');
    }


    /**
     * Customer Autocomplete
     */
    public function customerAutocomplete(Request $request)
    {
        $term = trim($request->get('term', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $customers = Customer::where(function ($query) use ($term) {
            $query->where('customer_name', 'LIKE', "%{$term}%")
                ->orWhere('mobile', 'LIKE', "%{$term}%");
        })
            ->limit(15)
            ->get(['id', 'customer_name', 'mobile']);

        return response()->json(
            $customers->map(function ($customer) {
                return [
                    'id'    => $customer->id,
                    'label' => $customer->customer_name . ' | ' . $customer->mobile,
                    'value' => $customer->customer_name,
                ];
            })
        );
    }


    /**
     * Customer's Sales Invoices
     */
    public function customerInvoices($customerId)
    {
        $sales = Sales::where('customer_id', $customerId)
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $results = $sales->map(function ($sale) {

            $paid = $this->getSalePaidAmount($sale->id);

            $total = (float) $sale->total_amount;

            return [
                'id'           => $sale->id,
                'invoice_no'   => $sale->invoice_no,
                'date'         => $sale->sale_date
                    ? $sale->sale_date->format('d-m-Y')
                    : '',
                'total_amount' => $total,
                'paid_amount'  => $paid,
                'due_amount'   => max(0, round($total - $paid, 2)),
            ];
        });

        return response()->json($results);
    }


    /**
     * Selected Invoice Information
     */
    public function invoiceInfo($id)
    {
        $sale = Sales::with('customer')->findOrFail($id);

        $paid = $this->getSalePaidAmount($sale->id);

        /*
        |--------------------------------------------------------------------------
        | Direct Payments Without Allocation
        |--------------------------------------------------------------------------
        */
        $directPayments = SalesReceived::where('sale_id', $sale->id)
            ->whereDoesntHave('allocations')
            ->orderBy('received_date')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Payments Allocated From Customer Advance
        |--------------------------------------------------------------------------
        */
        $allocatedPayments = PaymentAllocation::with('payment')
            ->where('sale_id', $sale->id)
            ->get()
            ->filter(function ($allocation) {
                return $allocation->payment !== null;
            });

        $paymentDetails = collect();

        foreach ($directPayments as $payment) {
            $paymentDetails->push([
                'date'   => $payment->received_date?->format('d-m-Y'),
                'amount' => (float) $payment->amount,
                'method' => $payment->received_method,
                'track'  => $payment->tracking_no,
            ]);
        }

        foreach ($allocatedPayments as $allocation) {
            $payment = $allocation->payment;

            $paymentDetails->push([
                'date'   => $payment->received_date?->format('d-m-Y'),
                'amount' => (float) $allocation->amount,
                'method' => $payment->received_method,
                'track'  => $payment->tracking_no,
            ]);
        }

        return response()->json([
            'id'           => $sale->id,
            'invoice_no'   => $sale->invoice_no,
            'date'         => $sale->sale_date?->format('d-m-Y'),
            'customer'     => $sale->customer->customer_name ?? '',
            'total_amount' => (float) $sale->total_amount,
            'paid_amount'  => $paid,
            'due_amount'   => max(
                0,
                round((float) $sale->total_amount - $paid, 2)
            ),
            'payments'     => $paymentDetails
                ->sortBy('date')
                ->values(),
        ]);
    }


    /**
     * Calculate Total Paid Against One Invoice
     *
     * 1. PaymentAllocation-এর বরাদ্দ টাকা গণনা হবে।
     * 2. যেসব সরাসরি Payment-এর Allocation নেই, সেগুলো গণনা হবে।
     * 3. একই Payment দুইবার গণনা হবে না।
     */
    private function getSalePaidAmount(int $saleId): float
    {
        $allocatedPaid = (float) PaymentAllocation::where('sale_id', $saleId)
            ->sum('amount');

        $directPaid = (float) SalesReceived::where('sale_id', $saleId)
            ->whereDoesntHave('allocations')
            ->sum('amount');

        return round($allocatedPaid + $directPaid, 2);
    }


    /**
     * Recalculate Sale Paid and Due
     */
    private function syncSaleDue(int $saleId): void
    {
        $sale = Sales::lockForUpdate()->find($saleId);

        if (!$sale) {
            return;
        }

        $totalAmount = (float) $sale->total_amount;

        $totalReceived = $this->getSalePaidAmount($saleId);

        $due = max(0, round($totalAmount - $totalReceived, 2));

        $sale->update([
            'paid_amount' => $totalReceived,
            'due_amount'  => $due,
            'received_type' => $totalReceived >= $totalAmount
                ? 'Full'
                : ($totalReceived > 0 ? 'Partial Payment' : null),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Update Payment Type For Direct Payments Only
        |--------------------------------------------------------------------------
        | Allocation-যুক্ত একটি Payment একাধিক Invoice-এ ভাগ হতে পারে।
        | তাই সেই Payment-এর payment_type-কে একটি Invoice-এর ভিত্তিতে পরিবর্তন
        | করা হবে না।
        |--------------------------------------------------------------------------
        */
        SalesReceived::where('sale_id', $saleId)
            ->whereDoesntHave('allocations')
            ->update([
                'payment_type' => $totalReceived >= $totalAmount
                    ? 'Full'
                    : 'Partial Payment',
            ]);
    }


    /**
     * Customer Name / Mobile Search Autocomplete
     *
     * Invoice Number, Tracking Number দিয়ে Search হবে না।
     */
    public function searchAutocomplete(Request $request)
    {
        $term = trim($request->get('term', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $customers = Customer::where(function ($query) use ($term) {
            $query->where('customer_name', 'LIKE', "%{$term}%")
                ->orWhere('mobile', 'LIKE', "%{$term}%");
        })
            ->limit(15)
            ->get(['id', 'customer_name', 'mobile']);

        return response()->json(
            $customers->map(function ($customer) {
                return [
                    'value' => $customer->customer_name . ' | ' . $customer->mobile,
                    'label' => $customer->customer_name . ' | ' . $customer->mobile,
                ];
            })->values()
        );
    }
}