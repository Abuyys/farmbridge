<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_listing_id',
        'quantity',
        'unit_price',
        'subtotal',
        'status',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function productListing()
    {
        return $this->belongsTo(ProductListing::class);
    }

    public function farmerPayout()
    {
        return $this->hasOne(FarmerPayout::class);
    }
}
