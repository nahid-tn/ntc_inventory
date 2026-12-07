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
            'allocations.sale',
        ]);

        // Customer Name / Mobile Search
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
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

        // Payment List
        $payments = (clone $query)
            ->latest('received_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Total Received
        $totalReceived = (float) (clone $query)->sum('amount');

        // Customer Advance Remaining
        $advancePayments = (clone $query)
            ->whereNull('sale_id')
            ->withSum('allocations as allocated_amount', 'amount')
            ->get();

        $unallocatedAdvance = $advancePayments->sum(function ($payment) {
            $allocated = (float) ($payment->allocated_amount ?? 0);

            return max(0, round(
                (float) $payment->amount - $allocated,
                2
            ));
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
     *
     * sale_id থাকলে Direct Invoice Payment
     * sale_id NULL থাকলে Customer Advance
     */
    public function store(Request $request)
    {
        // dd($request->all());
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'nullable|integer|exists:sales,id',
            'amount' => 'required|numeric|gt:0',
            'received_date' => 'required|date',
            'received_method' => 'required|in:Cash,Cheque,Bank,Bkash,Rocket,Nagad,Mobile Banking',
            'tracking_no' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated) {

            $saleId = $validated['sale_id'] ?? null;
            $sale = null;

            // Validate Invoice
            if ($saleId) {
                $sale = Sales::where('id', $saleId)
                    ->where('customer_id', $validated['customer_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$sale) {
                    throw ValidationException::withMessages([
                        'sale_id' => 'নির্বাচিত Invoice এই Customer-এর নয়।',
                    ]);
                }
            }

            // Create Payment
            SalesReceived::create([
                'customer_id' => $validated['customer_id'],
                'sale_id' => $saleId,
                'amount' => $validated['amount'],
                'received_date' => $validated['received_date'],
                'received_method' => $validated['received_method'],
                'payment_type' => $saleId
                    ? 'Partial Payment'
                    : 'Customer Advance',
                'tracking_no' => $validated['tracking_no'] ?? null,
            ]);

            // Only Direct Invoice Payment updates invoice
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

    public function show($id)
    {
        $payment = SalesReceived::with([
            'customer',
            'sale',
            'allocations.sale',
        ])->findOrFail($id);

        return view('customer_payment.show', compact('payment'));
    }

    /**
     * Update Payment
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'nullable|integer|exists:sales,id',
            'amount' => 'required|numeric|gt:0',
            'received_date' => 'required|date',
            'received_method' => 'required|in:Cash,Cheque,Bank,Bkash,Rocket,Nagad,Mobile Banking',
            'tracking_no' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated, $id) {

            $payment = SalesReceived::with('allocations')
                ->lockForUpdate()
                ->findOrFail($id);

            $oldSaleId = $payment->sale_id;
            $newSaleId = $validated['sale_id'] ?? null;

            $allocatedAmount = round(
                (float) $payment->allocations->sum('amount'),
                2
            );

            /*
             * Allocation থাকা অবস্থায় Amount কমানো যাবে না।
             */
            if ($allocatedAmount > (float) $validated['amount']) {
                throw ValidationException::withMessages([
                    'amount' => 'এই Payment থেকে '
                        . number_format($allocatedAmount, 2)
                        . ' টাকা Invoice-এ বরাদ্দ আছে। '
                        . 'Amount এর চেয়ে কম করা যাবে না।',
                ]);
            }

            /*
             * Allocation থাকা অবস্থায় Customer পরিবর্তন করা যাবে না।
             */
            if (
                $payment->allocations->isNotEmpty()
                && (int) $payment->customer_id !== (int) $validated['customer_id']
            ) {
                throw ValidationException::withMessages([
                    'customer_id' => 'এই Payment-এর টাকা Invoice-এ বরাদ্দ আছে। '
                        . 'তাই Customer পরিবর্তন করা যাবে না।',
                ]);
            }

            /*
             * Allocation থাকা অবস্থায় সরাসরি Invoice Link করা যাবে না।
             */
            if (
                $payment->allocations->isNotEmpty()
                && $newSaleId
            ) {
                throw ValidationException::withMessages([
                    'sale_id' => 'এই Payment ইতোমধ্যে Invoice-এ বরাদ্দ করা আছে। '
                        . 'সরাসরি অন্য Invoice নির্বাচন করা যাবে না।',
                ]);
            }

            /*
             * Validate New Invoice
             */
            $newSale = null;

            if ($newSaleId) {
                $newSale = Sales::where('id', $newSaleId)
                    ->where('customer_id', $validated['customer_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$newSale) {
                    throw ValidationException::withMessages([
                        'sale_id' => 'নির্বাচিত Invoice এই Customer-এর নয়।',
                    ]);
                }
            }

            /*
             * Update Payment
             */
            $payment->update([
                'customer_id' => $validated['customer_id'],
                'sale_id' => $newSaleId,
                'amount' => $validated['amount'],
                'received_date' => $validated['received_date'],
                'received_method' => $validated['received_method'],
                'payment_type' => $newSaleId
                    ? 'Partial Payment'
                    : 'Customer Advance',
                'tracking_no' => $validated['tracking_no'] ?? null,
            ]);

            /*
             * Recalculate Old Invoice
             */
            if ($oldSaleId) {
                $this->syncSaleDue($oldSaleId);
            }

            /*
             * Recalculate New Invoice
             */
            if ($newSaleId && (int) $newSaleId !== (int) $oldSaleId) {
                $this->syncSaleDue($newSaleId);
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
             * Collect all affected Invoice IDs.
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
             * Delete Allocations.
             */
            $payment->allocations()->delete();

            /*
             * Delete Payment.
             */
            $payment->delete();

            /*
             * Recalculate all affected Invoices.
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
     * Allocate Customer Advance to Invoice
     *
     * এই Method একটি Advance Payment থেকে একটি Invoice-এ
     * নির্দিষ্ট পরিমাণ টাকা বরাদ্দ করবে।
     */
    public function allocateAdvance(Request $request, $paymentId)
    {
        $validated = $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'amount' => 'required|numeric|gt:0',
        ]);

        DB::transaction(function () use ($validated, $paymentId) {

            $payment = SalesReceived::whereNull('sale_id')
                ->lockForUpdate()
                ->findOrFail($paymentId);

            $sale = Sales::where('id', $validated['sale_id'])
                ->lockForUpdate()
                ->findOrFail($validated['sale_id']);

            // Customer Match Check
            if ((int) $payment->customer_id !== (int) $sale->customer_id) {
                throw ValidationException::withMessages([
                    'sale_id' => 'এই Advance অন্য Customer-এর।',
                ]);
            }

            // Already Allocated Amount
            $allocatedAmount = (float) $payment->allocations()
                ->sum('amount');

            // Remaining Advance
            $remainingAdvance = round(
                (float) $payment->amount - $allocatedAmount,
                2
            );

            if ((float) $validated['amount'] > $remainingAdvance) {
                throw ValidationException::withMessages([
                    'amount' => 'অবশিষ্ট Advance মাত্র '
                        . number_format($remainingAdvance, 2)
                        . ' টাকা।',
                ]);
            }

            // Create Allocation
            PaymentAllocation::create([
                'sales_received_id' => $payment->id,
                'sale_id' => $sale->id,
                'amount' => $validated['amount'],
            ]);

            // Update Invoice
            $this->syncSaleDue($sale->id);
        });

        return back()->with(
            'success',
            'Customer Advance successfully allocated to Invoice.'
        );
    }


    /**
     * Delete One Allocation
     */
    public function deleteAllocation($allocationId)
    {
        DB::transaction(function () use ($allocationId) {

            $allocation = PaymentAllocation::lockForUpdate()
                ->findOrFail($allocationId);

            $saleId = $allocation->sale_id;

            $allocation->delete();

            $this->syncSaleDue($saleId);
        });

        return back()->with(
            'success',
            'Invoice allocation removed successfully.'
        );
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
                    'id' => $customer->id,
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
        $customer = Customer::findOrFail($customerId);

        $sales = Sales::where('customer_id', $customer->id)
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $results = $sales->map(function ($sale) {

            $paid = $this->getSalePaidAmount($sale->id);
            $total = (float) $sale->total_amount;

            return [
                'id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'date' => $sale->sale_date
                    ? \Illuminate\Support\Carbon::parse($sale->sale_date)->format('d-m-Y')
                    : '',
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_amount' => round($total - $paid, 2),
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

        // Direct Invoice Payments
        $directPayments = SalesReceived::where('sale_id', $sale->id)
            ->whereDoesntHave('allocations')
            ->orderBy('received_date')
            ->get();

        // Advance Allocations
        $allocatedPayments = PaymentAllocation::with('payment')
            ->where('sale_id', $sale->id)
            ->get()
            ->filter(function ($allocation) {
                return $allocation->payment !== null;
            });

        $paymentDetails = collect();

        foreach ($directPayments as $payment) {
            $paymentDetails->push([
                'sort_date' => $payment->received_date,
                'date' => $payment->received_date
                    ? \Illuminate\Support\Carbon::parse($payment->received_date)->format('d-m-Y')
                    : '',
                'amount' => (float) $payment->amount,
                'method' => $payment->received_method,
                'track' => $payment->tracking_no,
                'type' => 'Direct Payment',
            ]);
        }

        foreach ($allocatedPayments as $allocation) {
            $payment = $allocation->payment;

            $paymentDetails->push([
                'sort_date' => $payment->received_date,
                'date' => $payment->received_date
                    ? \Illuminate\Support\Carbon::parse($payment->received_date)->format('d-m-Y')
                    : '',
                'amount' => (float) $allocation->amount,
                'method' => $payment->received_method,
                'track' => $payment->tracking_no,
                'type' => 'Advance Allocation',
            ]);
        }

        $paymentDetails = $paymentDetails
            ->sortBy('sort_date')
            ->values()
            ->map(function ($item) {
                unset($item['sort_date']);
                return $item;
            });

        return response()->json([
            'id' => $sale->id,
            'invoice_no' => $sale->invoice_no,
            'date' => $sale->sale_date
                ? \Illuminate\Support\Carbon::parse($sale->sale_date)->format('d-m-Y')
                : '',
            'customer' => $sale->customer->customer_name ?? '',
            'total_amount' => (float) $sale->total_amount,
            'paid_amount' => $paid,
            'due_amount' => round(
                (float) $sale->total_amount - $paid,
                2
            ),
            'payments' => $paymentDetails,
        ]);
    }


    /**
     * Calculate Total Paid Against One Invoice
     *
     * Direct Payment + Advance Allocation
     * একই Payment যেন দুইবার গণনা না হয়।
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
     *
     * Negative Due allowed.
     */
    private function syncSaleDue(int $saleId): void
    {
        $sale = Sales::lockForUpdate()->find($saleId);

        if (!$sale) {
            return;
        }

        $totalAmount = (float) $sale->total_amount;
        $totalReceived = $this->getSalePaidAmount($saleId);

        $due = round($totalAmount - $totalReceived, 2);

        $sale->update([
            // 'paid_amount' => $totalReceived,
            'due_amount' => $due,
            'received_type' => $totalReceived >= $totalAmount
                ? 'Full'
                : ($totalReceived > 0 ? 'Partial Payment' : null),
        ]);

        /*
         * Direct Payments Only.
         * Advance Payment-এর payment_type পরিবর্তন হবে না।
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
