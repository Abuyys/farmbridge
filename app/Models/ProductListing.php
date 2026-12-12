<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductListing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'farmer_id',
        'commodity_id',
        'harvest_plan_id',
        'title',
        'description',
        'price_per_unit',
        'initial_quantity',
        'available_quantity',
        'grade',
        'harvest_date',
        'image_path',
        'status',
    ];

    protected $casts = [
        'price_per_unit' => 'decimal:2',
        'initial_quantity' => 'decimal:2',
        'available_quantity' => 'decimal:2',
        'harvest_date' => 'date',
    ];

    public function farmer()
    {
        return $this->belongsTo(User::class, 'farmer_id');
    }

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function harvestPlan()
    {
        return $this->belongsTo(HarvestPlan::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
