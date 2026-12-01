<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FarmerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'farm_name',
        'address',
        'village',
        'district',
        'city',
        'province',
        'latitude',
        'longitude',
        'phone',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
