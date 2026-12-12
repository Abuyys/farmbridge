<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    public const METHODS = [
        'qris' => 'QRIS',
        'bank_transfer' => 'Transfer Bank',
        'virtual_account' => 'Virtual Account (VA)',
        'ewallet' => 'E-Wallet (GoPay / OVO / DANA)',
        'cod' => 'Bayar di Tempat (COD)',
    ];

    protected $fillable = [
        'buyer_demand_id',
        'order_id',
        'payment_reference',
        'amount',
        'payment_type',
        'payment_method',
        'status',
        'paid_at',
    ];

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? strtoupper((string) $this->payment_method);
    }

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
