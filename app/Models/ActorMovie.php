<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ActorMovie extends Pivot
{
    protected $table = 'actor_movie';

    public $incrementing = true;

    public $timestamps = true;

    protected $fillable = [
        'movie_id',
        'actor_id',
    ];

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }
}
