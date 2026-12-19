<?php

namespace App\Actions\Rating;

use App\Models\Movie;
use App\Models\User;

class DeleteMovieRatingAction
{
    public function execute(User $user, int $movieId): void
    {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        $rating = $user->ratings()
            ->where('movie_id', $movie->id)
            ->firstOrFail();

        $rating->delete();
    }
}
