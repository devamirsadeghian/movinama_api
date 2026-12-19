<?php

namespace App\Actions\Watchlist;

use App\Models\Movie;
use App\Models\User;

class AddMovieToWatchlistAction
{
    public function execute(
        User $user,
        int $movieId
    ): Movie {
        $movie = Movie::query()
            ->published()
            ->findOrFail($movieId);

        $user->watchlist()->syncWithoutDetaching([
            $movie->id,
        ]);

        return $movie;
    }
}
