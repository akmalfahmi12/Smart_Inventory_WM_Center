<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'nama_cabang',
        'alamat',
        'status',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function productStocks()
    {
        return $this->hasMany(BranchProductStock::class);
    }
}
