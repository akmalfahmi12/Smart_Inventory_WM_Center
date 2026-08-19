<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'nama_barang',
        'sku',
        'jenis',
        'kategori',
        'satuan',
        'stok',
        'harga',
        'biaya_penyimpanan',
        'biaya_pemesanan',
    ];

    public function branchStocks()
    {
        return $this->hasMany(BranchProductStock::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }
}

