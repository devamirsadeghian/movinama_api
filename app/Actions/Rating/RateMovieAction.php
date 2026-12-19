<?php

namespace App\Actions\Rating;

use App\Models\Movie;
use App\Models\Rating;
use App\Models\User;

class RateMovieAction
{
    public function execute(
        User $user,
        int $movieId,
        int $rating
    ): Rating {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        return Rating::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'movie_id' => $movie->id,
            ],
            [
                'rating' => $rating,
            ]
        );
    }
}
