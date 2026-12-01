<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollectiveBatchItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'collective_batch_id',
        'harvest_plan_id',
        'contributed_quantity',
        'accepted_quantity',
        'unit_price',
        'status',
        'accepted_at',
        'packed_at',
        'shipped_at',
        'cancelled_at',
    ];

    protected $casts = [
        'contributed_quantity' => 'decimal:2',
        'accepted_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'accepted_at' => 'datetime',
        'packed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function getDaysPassedAttribute()
    {
        if (!$this->accepted_at) {
            return 0;
        }
        return (int) $this->accepted_at->diffInDays(now());
    }

    public function isWarningPeriod()
    {
        if (!in_array($this->status, ['accepted', 'packing'])) {
            return false;
        }
        return $this->days_passed >= 10 && $this->days_passed < 14;
    }

    public function isAutoCancelPeriod()
    {
        if (!in_array($this->status, ['accepted', 'packing'])) {
            return false;
        }
        return $this->days_passed >= 14;
    }

    public function collectiveBatch()
    {
        return $this->belongsTo(CollectiveBatch::class);
    }

    public function harvestPlan()
    {
        return $this->belongsTo(HarvestPlan::class);
    }

    public function agreement()
    {
        return $this->hasOne(Agreement::class);
    }

    public function farmerPayout()
    {
        return $this->hasOne(FarmerPayout::class);
    }
}
