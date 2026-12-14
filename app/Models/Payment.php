<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'user_id', 'promotion_id', 'amount', 'currency', 
        'method', 'status', 'providerRef', 'paidAt'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paidAt' => 'datetime',
    ];

    public function promotion()
    {
        return $this->belongsTo(Promotion::class, 'promotion_id');
    }
}
