<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_id',
        'commodity_id',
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

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
