<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Customer;

class ProductReplacement extends Model
{
    protected $fillable = [
        'sale_id', 'sale_detail_id', 'old_product_id', 'new_product_id',
        'qty', 'old_qty', 'old_price', 'old_total', 'unit', 'price', 'total',
        'body_date', 'replaceMent_date', 'replaceMent_fee', 'price_difference',
        'adjustment_total', 'received_amount', 'due_amount', 'customer_credit',
        'due_date', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2', 'old_qty' => 'decimal:2',
            'old_price' => 'decimal:2', 'old_total' => 'decimal:2',
            'price' => 'decimal:2', 'total' => 'decimal:2',
            'replaceMent_fee' => 'decimal:2', 'price_difference' => 'decimal:2',
            'adjustment_total' => 'decimal:2', 'received_amount' => 'decimal:2',
            'due_amount' => 'decimal:2', 'customer_credit' => 'decimal:2',
            'replaceMent_date' => 'date', 'body_date' => 'date', 'due_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function sale(): BelongsTo { return $this->belongsTo(Sales::class, 'sale_id'); }
    public function saleDetail(): BelongsTo { return $this->belongsTo(SaleDetail::class, 'sale_detail_id'); }
    public function newProduct(): BelongsTo { return $this->belongsTo(Product::class, 'new_product_id'); }
    public function oldProduct(): BelongsTo { return $this->belongsTo(Product::class, 'old_product_id'); }

    public function customer()
    {
        return $this->hasOneThrough(
            Customer::class,
            Sales::class,
            'id',          // Sales table primary key
            'id',          // Customer table primary key
            'sale_id',     // ProductReplacement foreign key
            'customer_id'  // Sales foreign key
        );
    }
}
