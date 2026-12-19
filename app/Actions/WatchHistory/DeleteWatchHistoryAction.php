<?php

namespace App\Actions\WatchHistory;

use App\Models\User;

class DeleteWatchHistoryAction
{
    public function execute(
        User $user,
        int $movieId
    ): void {
        $user->watchHistories()
            ->where('movie_id', $movieId)
            ->firstOrFail()
            ->delete();
    }
}
