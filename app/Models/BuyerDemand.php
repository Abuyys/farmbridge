<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BuyerDemand extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'commodity_id',
        'required_quantity',
        'fulfilled_quantity',
        'buyer_price',
        'required_grade',
        'needed_date',
        'deadline_at',
        'delivery_location',
        'status',
    ];

    protected $casts = [
        'required_quantity' => 'decimal:2',
        'fulfilled_quantity' => 'decimal:2',
        'buyer_price' => 'decimal:2',
        'needed_date' => 'date',
        'deadline_at' => 'datetime',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function matchRecommendations()
    {
        return $this->hasMany(MatchRecommendation::class);
    }

    public function collectiveBatch()
    {
        return $this->hasOne(CollectiveBatch::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
