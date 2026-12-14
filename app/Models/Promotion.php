<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'plan_id', 'user_id', 'listing_id', 'request_id', 
        'startsAt', 'endsAt', 'status'
    ];

    protected $casts = [
        'startsAt' => 'datetime',
        'endsAt' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan()
    {
        return $this->belongsTo(PromotionPlan::class, 'plan_id');
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'promotion_id');
    }

    public function payment()
    {
        return $this->payments();
    }
}
