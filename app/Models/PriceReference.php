<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceReference extends Model
{
    use HasFactory;

    protected $fillable = [
        'commodity_id',
        'price',
        'market_location',
        'source',
        'recorded_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'recorded_at' => 'date',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }
}
