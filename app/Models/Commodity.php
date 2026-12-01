<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Commodity extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'unit',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function harvestPlans()
    {
        return $this->hasMany(HarvestPlan::class);
    }

    public function buyerDemands()
    {
        return $this->hasMany(BuyerDemand::class);
    }

    public function productListings()
    {
        return $this->hasMany(ProductListing::class);
    }

    public function priceReferences()
    {
        return $this->hasMany(PriceReference::class);
    }
}
