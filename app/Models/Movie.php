<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\MovieStatus;

class Movie extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title_fa',
        'title_en',
        'slug',
        'description',
        'poster',
        'backdrop',
        'trailer_url',
        'video_url',
        'release_year',
        'duration',
        'imdb_id',
        'imdb_rating',
        'age_rating',
        'status',
        'is_featured',
//        'views_count',
        'director_id',
    ];

    protected $casts = [
        'release_year' => 'integer',
        'duration' => 'integer',
        'imdb_rating' => 'decimal:1',
        'is_featured' => 'boolean',
        'views_count' => 'integer',
    ];


    // Query Scopes

    // فیلم‌های منتشرشده
    public function scopePublished(Builder $query): void
    {
        $query->where('status', MovieStatus::published->value);
    }

    // فیلم‌های ویژه
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    // فعال بودن ژانرها
    public function scopeIsActive(Builder $query): void
    {
        $query->where('is_active', true);
    }


    // Relationships

    public function director(): BelongsTo
    {
        return $this->belongsTo(Director::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'genre_movie')
            ->withTimestamps();
    }

    public function actors(): BelongsToMany
    {
        return $this->belongsToMany(Actor::class, 'actor_movie')
            ->using(ActorMovie::class)
            ->withTimestamps();
    }

    public function watchlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlists')
            ->withTimestamps();
    }

    public function watchHistories(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function sliders(): HasMany
    {
        return $this->hasMany(Slider::class);
    }
}
