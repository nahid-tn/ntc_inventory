<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductReplacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'old_product_id',
        'new_product_id',
        'qty',
        'unit',
        'price',
        'total',
        'body_date',
        'replaceMent_date',
        'replaceMent_fee',
        'is_active',
    ];

    // Sale Relationship
    public function sale()
    {
        return $this->belongsTo(Sales::class, 'sale_id');
    }

    // Customer Relationship through Sale
    public function customer()
    {
        return $this->hasOneThrough(
            Customer::class,
            Sales::class,
            'id',
            'id',
            'sale_id',
            'customer_id'
        );
    }

    // New Product Relationship
    public function newProduct()
    {
        return $this->belongsTo(Product::class, 'new_product_id');
    }

    // Old Product Relationship
    public function oldProduct()
    {
        return $this->belongsTo(Product::class, 'old_product_id');
    }

    // Company Info Relationship
    public function companyInfo()
    {
        return $this->belongsTo(CompanyInfo::class);
    }
}
