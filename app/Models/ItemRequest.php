<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemRequest extends Model
{
    protected $fillable = [
        'user_id',
        'branch_id',
        'product_id',
        'jumlah',
        'source',
        'recommendation_period',
        'tanggal_pengajuan',
        'status',
        'keterangan',
        'delivery_status',
        'catatan',
        'catatan_admin',
        'approved_by',
        'approved_at',
        'received_at',
        'escalated_by',
        'escalated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function procurement()
    {
        return $this->hasOne(\App\Models\Procurement::class);
    }

    public function escalator()
    {
        return $this->belongsTo(User::class, 'escalated_by');
    }
}