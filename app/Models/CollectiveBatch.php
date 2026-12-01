<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollectiveBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_demand_id',
        'batch_code',
        'total_quantity',
        'status',
    ];

    protected $casts = [
        'total_quantity' => 'decimal:2',
    ];

    public function buyerDemand()
    {
        return $this->belongsTo(BuyerDemand::class);
    }

    public function items()
    {
        return $this->hasMany(CollectiveBatchItem::class);
    }
}
