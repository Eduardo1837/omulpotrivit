<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    protected $fillable = [
        'provider_id', 
        'category_id', 
        'title', 
        'description', 
        'price', 
        'priceType', 
        'city', 
        'imageUrl', 
        'status',
        'views_count',
        'is_featured'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'views_count' => 'integer',
        'is_featured' => 'boolean',
    ];

   
    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'listing_skills');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'listing_id');
    }

    public function images()
    {
        return $this->hasMany(ListingImage::class, 'listing_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function promotions()
    {
        return $this->hasMany(Promotion::class, 'listing_id');
    }

    public function statEvents()
    {
        return $this->hasMany(StatEvent::class, 'listing_id');
    }
}
