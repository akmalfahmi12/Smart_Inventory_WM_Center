<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForecastResult extends Model
{
    protected $fillable = [
        'classification_id',
        'branch_id',
        'product_id',
        'periode',
        'metode',
        'alpha',
        'hasil_forecast',
        'mase',
    ];

    protected $casts = [
        'alpha' => 'decimal:2',
        'hasil_forecast' => 'decimal:2',
        'mase' => 'decimal:4',
    ];

    public function classification()
    {
        return $this->belongsTo(
            DemandClassification::class,
            'classification_id'
        );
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