<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Apartment extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'title_ar',
        'title_en',
        'governorate',
        'city',
        'price',
        'rooms_count',
        'rating',
        'description_ar',
        'description_en',
        'image',
        'is_approved',
        
        'facilities',
        'type',
        
        'latitude',
        'longitude',
        'is_featured'
    ];

    protected $appends = ['title', 'description', 'is_favorited'];

    protected $hidden = [
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'created_at',
        'updated_at',
        'favorites'
    ];


    public function getTitleAttribute()
    {
        return $this->{'title_' . app()->getLocale()} ?? $this->title_en;
    }

    public function getDescriptionAttribute()
    {
        return $this->{'description_' . app()->getLocale()} ?? $this->description_en;
    }

    public function getIsFavoritedAttribute()
    {
        if (!auth('sanctum')->check()) {
            return false;
        }
        
        return $this->favorites()->where('user_id', auth('sanctum')->id())->exists();
    }


    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
}