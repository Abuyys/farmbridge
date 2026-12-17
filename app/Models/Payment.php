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

    public const ONLINE_METHODS = ['qris', 'bank_transfer', 'virtual_account', 'ewallet'];

    protected $fillable = [
        'buyer_demand_id',
        'order_id',
        'payment_reference',
        'amount',
        'payment_type',
        'payment_method',
        'status',
        'paid_at',
        'expires_at',
        'proof_image_path',
        'proof_uploaded_at',
        'proof_note',
    ];

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? strtoupper((string) $this->payment_method);
    }

    public function requiresPaymentPage(): bool
    {
        return in_array($this->payment_method, self::ONLINE_METHODS, true);
    }

    public function virtualPaymentCode(): string
    {
        $suffix = str_pad((string) ($this->id * 7919 % 100000000), 8, '0', STR_PAD_LEFT);
        return match ($this->payment_method) {
            'virtual_account' => '8808' . $suffix,
            'bank_transfer' => '13900' . $suffix,
            'ewallet' => '0812' . $suffix,
            default => $this->payment_reference,
        };
    }

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'proof_uploaded_at' => 'datetime',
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
