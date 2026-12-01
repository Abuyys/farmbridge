<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_demand_id',
        'order_id',
        'payment_reference',
        'amount',
        'payment_type',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function buyerDemand()
    {
        return $this->belongsTo(BuyerDemand::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function farmerPayouts()
    {
        return $this->hasMany(FarmerPayout::class);
    }
}
