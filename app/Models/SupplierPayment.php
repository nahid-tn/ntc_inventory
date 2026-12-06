<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class SupplierPayment extends Model
{
    use HasFactory;

    protected $table = 'supplier_payments';

    protected $fillable = [
        'supplier_id',
        'purchase_id',
        'amount',
        'payment_date',
        'BankName',
        'account_number',
        'payment_method',
        'cheque_number',
        'transaction_number',
        'cheque_image',
        'deposit_slip',
        'note',
        'reason',
    ];

    protected $casts = [
        'payment_date' => 'date:Y-m-d',
        'amount' => 'decimal:2',
    ];

    protected $appends = ['due_after'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function paymentDetails()
    {
        return $this->hasManyThrough(
            PurchaseDetail::class,
            Purchase::class,
            'id',
            'purchase_id',
            'purchase_id',
            'id'
        );
    }

    public function getDueAfterAttribute()
    {
        if (!$this->purchase) {
            return 0;
        }

        $paidSoFar = $this->purchase->payments
            ->where('payment_date', '<=', $this->payment_date)
            ->sum('amount');

        return $this->purchase->total_amount - $paidSoFar;
    }
}
