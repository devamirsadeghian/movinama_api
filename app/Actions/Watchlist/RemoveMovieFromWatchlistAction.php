<?php

namespace App\Actions\Watchlist;

use App\Models\User;

class RemoveMovieFromWatchlistAction
{
    public function execute(
        User $user,
        int $movieId
    ): void {
        $exists = $user->watchlist()
            ->whereKey($movieId)
            ->exists();

        if (! $exists) {
            abort(404);
        }

        $user->watchlist()->detach($movieId);
    }
}
