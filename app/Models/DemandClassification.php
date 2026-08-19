<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandClassification extends Model
{
    protected $fillable = [
        'branch_id',
        'product_id',
        'period_start',
        'period_end',
        'total_periods',
        'demand_periods',
        'adi',
        'cv2',
        'demand_pattern',
        'forecast_method',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'adi' => 'decimal:4',
        'cv2' => 'decimal:4',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}