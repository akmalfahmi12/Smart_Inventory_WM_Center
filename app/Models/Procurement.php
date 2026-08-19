<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Procurement extends Model
{
    protected $fillable = [
        'item_request_id',
        'user_id',
        'branch_id',
        'product_id',
        'jumlah',
        'status',
        'sumber',
        'tanggal_pengadaan',
        'tanggal_dikirim',
        'tanggal_diterima',
        'keterangan',
    ];

    public function itemRequest()
    {
        return $this->belongsTo(ItemRequest::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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