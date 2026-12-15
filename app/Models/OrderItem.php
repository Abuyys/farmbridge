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
        'packed_at',
        'shipped_at',
        'cancelled_at',
        'cancellation_reason',
        'farmer_seen_cancelled_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'packed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'farmer_seen_cancelled_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function productListing()
    {
        return $this->belongsTo(ProductListing::class)->withTrashed();
    }

    public function farmerPayout()
    {
        return $this->hasOne(FarmerPayout::class);
    }
}
