<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EoqCalculation extends Model
{
    protected $fillable = [
        'forecast_result_id',
        'branch_id',
        'product_id',
        'periode',
        'demand',
        'ordering_cost',
        'holding_cost',
        'eoq_result',
        'lead_time',
        'safety_stock',
        'reorder_point',
    ];

    protected $casts = [
        'demand' => 'integer',
        'ordering_cost' => 'decimal:2',
        'holding_cost' => 'decimal:2',
        'eoq_result' => 'integer',
        'lead_time' => 'integer',
        'safety_stock' => 'integer',
        'reorder_point' => 'integer',
    ];

    public function forecastResult()
    {
        return $this->belongsTo(ForecastResult::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}