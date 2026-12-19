<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

class Genre extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_fa',
        'name_en',
        'slug',
        'description',
        'image',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];


    // Query Scopes

    // فعال بودن ژانرها
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }


    // Relationships

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class, 'genre_movie')
            ->withTimestamps();
    }
}
