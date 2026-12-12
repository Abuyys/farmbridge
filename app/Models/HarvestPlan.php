<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HarvestPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_id',
        'commodity_id',
        'estimated_quantity',
        'available_quantity',
        'target_price',
        'estimated_harvest_date',
        'grade',
        'notes',
        'status',
    ];

    protected $casts = [
        'estimated_quantity' => 'decimal:2',
        'available_quantity' => 'decimal:2',
        'target_price' => 'decimal:2',
        'estimated_harvest_date' => 'date',
    ];

    public function farmer()
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function collectiveBatchItems()
    {
        return $this->hasMany(CollectiveBatchItem::class);
    }

    public function productListing()
    {
        return $this->hasOne(ProductListing::class);
    }
}
