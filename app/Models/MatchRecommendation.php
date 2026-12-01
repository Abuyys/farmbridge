<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchRecommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_demand_id',
        'match_score',
        'total_quantity',
        'status',
        'generated_at',
    ];

    protected $casts = [
        'match_score' => 'decimal:2',
        'total_quantity' => 'decimal:2',
        'generated_at' => 'datetime',
    ];

    public function buyerDemand()
    {
        return $this->belongsTo(BuyerDemand::class);
    }

    public function items()
    {
        return $this->hasMany(MatchItem::class);
    }
}
