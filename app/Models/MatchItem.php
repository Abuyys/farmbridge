<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_recommendation_id',
        'harvest_plan_id',
        'matched_quantity',
        'match_score',
    ];

    protected $casts = [
        'matched_quantity' => 'decimal:2',
        'match_score' => 'decimal:2',
    ];

    public function recommendation()
    {
        return $this->belongsTo(MatchRecommendation::class, 'match_recommendation_id');
    }

    public function harvestPlan()
    {
        return $this->belongsTo(HarvestPlan::class);
    }
}
