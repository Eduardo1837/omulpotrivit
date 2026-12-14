<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatEvent extends Model
{
    public const EVENT_HOME_IMPRESSION = 'home_impression';
    public const EVENT_CLICK = 'click';
    public const EVENT_PROMOTION = 'promovare';

    protected $fillable = [
        'viewer_id', 'listing_id', 'request_id',
        'eventType', 'searchQuery', 'resultPosition',
    ];

    protected $casts = [
        'resultPosition' => 'integer',
    ];

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }
}
