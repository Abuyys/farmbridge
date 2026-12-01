<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FarmerPayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'collective_batch_item_id',
        'order_item_id',
        'farmer_id',
        'gross_amount',
        'deduction_amount',
        'net_amount',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'deduction_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function collectiveBatchItem()
    {
        return $this->belongsTo(CollectiveBatchItem::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function farmer()
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }
}
